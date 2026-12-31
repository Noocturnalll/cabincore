<div>
    <style>
        .rot-layout { display: grid; grid-template-columns: minmax(15rem, 19rem) minmax(0, 1fr); gap: 1.25rem; align-items: start; }
        @media (max-width: 960px) { .rot-layout { grid-template-columns: 1fr; } }
        .rot-list { display: flex; flex-direction: column; gap: .625rem; max-height: calc(100vh - 14rem); overflow-y: auto; padding-right: .25rem; }
        @media (max-width: 960px) { .rot-list { max-height: 18rem; } }
        .rot-item { text-align: left; width: 100%; background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-left: 3.5px solid transparent; border-radius: .875rem; padding: .875rem 1rem; cursor: pointer; font-family: inherit; transition: border-color .2s, background .2s, transform .2s, box-shadow .2s; }
        .rot-item:hover { transform: translateY(-1px); background: var(--cbm-nav-hover); }
        .rot-item.active { border-color: rgba(53, 91, 245, 0.35); border-left-color: var(--cbm-blue, #355BF5); background: rgba(53, 91, 245, 0.08); box-shadow: 0 4px 12px rgba(53, 91, 245, 0.08); }
        .rot-item.active .rot-title { color: var(--cbm-blue, #355BF5); }
        .rot-title { font-weight: 700; font-size: .875rem; color: var(--cbm-text); line-height: 1.3; word-break: break-word; }
        .rot-meta { font-size: .72rem; color: var(--cbm-text-muted); margin-top: .25rem; }
        .rot-actions { display: flex; gap: .375rem; margin-top: .625rem; }
        .rot-act { flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: .3rem; padding: .35rem .5rem; border-radius: .5rem; font-size: .72rem; font-weight: 700; border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg); color: var(--cbm-text); cursor: pointer; text-decoration: none; font-family: inherit; }
        .rot-act:hover { color: var(--cbm-text); background: var(--cbm-nav-hover); }
        .rot-act.danger { color: #ef4444; border-color: rgba(239,68,68,.35); }
        .rot-act svg { width: .9rem; height: .9rem; }
        .rot-viewer { padding: 0; overflow: hidden; height: calc(100vh - 14rem); min-height: 28rem; display: flex; flex-direction: column; }
        .rot-viewer-bar { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .625rem 1rem; border-bottom: 1px solid var(--cbm-divider); background: var(--cbm-nav-hover); }
        .rot-viewer iframe { flex: 1; width: 100%; border: 0; background: #fff; }
        .rot-clock-bar { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.65rem; padding:.65rem 1.25rem; border-bottom:1px solid var(--cbm-card-border); background:var(--cbm-bg-subtle); font-size:.76rem; }
        .rot-tl-grid { display:flex; flex-direction:column; gap:.65rem; padding:.85rem 1.25rem; border-bottom:1px solid var(--cbm-card-border); min-width:0; width:100%; max-width:100%; }
        .rot-tl-card { border:1px solid var(--cbm-card-border); border-radius:.85rem; padding:.75rem 1rem; background:var(--cbm-card-bg); min-width:0; width:100%; max-width:100%; overflow:hidden; }
        .rot-tl-head { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.5rem; margin-bottom:.65rem; }
        .rot-tl-head-right { display:flex; align-items:center; gap:.45rem; flex-wrap:wrap; }
        .rot-tl-scroll-btns { display:inline-flex; align-items:center; gap:.25rem; }
        .rot-tl-scroll-btn { width:1.65rem; height:1.65rem; border-radius:.45rem; border:1px solid var(--cbm-card-border); background:var(--cbm-bg-subtle); color:var(--cbm-text); font-size:.9rem; font-weight:700; line-height:1; display:inline-flex; align-items:center; justify-content:center; cursor:pointer; }
        .rot-tl-scroll-btn:hover { border-color:var(--cbm-blue); color:var(--cbm-blue); background:var(--cbm-nav-hover); }
        .rot-tl-strip { display:flex; align-items:stretch; gap:.5rem; width:100%; max-width:100%; min-width:0; overflow-x:auto !important; overflow-y:hidden; padding-bottom:.55rem; -webkit-overflow-scrolling:touch; scrollbar-width:thin !important; scrollbar-color:var(--cbm-border) transparent !important; -ms-overflow-style:auto !important; cursor:grab; scroll-behavior:smooth; }
        .rot-tl-strip:active { cursor:grabbing; }
        .rot-tl-strip::-webkit-scrollbar { display:block !important; height:7px !important; width:7px !important; }
        .rot-tl-strip::-webkit-scrollbar-track { background:transparent !important; }
        .rot-tl-strip::-webkit-scrollbar-thumb { background:var(--cbm-border, #34333C) !important; border-radius:999px !important; }
        .rot-tl-strip::-webkit-scrollbar-thumb:hover { background:var(--cbm-blue, #355BF5) !important; }
        .rot-tl-leg { min-width:12rem; flex:0 0 auto; border:1px solid var(--cbm-card-border); border-radius:.7rem; padding:.5rem .65rem; background:var(--cbm-bg-subtle); }
        .rot-tl-leg.is-matched { border-color:rgba(16,185,129,.65); box-shadow:inset 0 0 0 1px rgba(16,185,129,.25); }
        .rot-tl-leg.is-flying { border-color:rgba(53,91,245,.55); background:rgba(53,91,245,.07); }
        .rot-tl-times { display:flex; justify-content:space-between; align-items:baseline; gap:.5rem; font-size:.74rem; }
        .rot-track { position:relative; height:.45rem; background:var(--cbm-card-border); border-radius:999px; margin:.6rem 0 .4rem; overflow:visible; }
        .rot-track-fill { height:100%; background:#355BF5; border-radius:999px; transition:width .35s ease; }
        .rot-plane-marker { position:absolute; top:50%; transform:translate(-50%,-50%); width:1.35rem; height:1.35rem; border-radius:999px; background:#355BF5; color:#fff; display:inline-flex; align-items:center; justify-content:center; box-shadow:0 2px 8px rgba(53,91,245,.45); z-index:2; }
        .rot-plane-marker svg { width:.85rem; height:.85rem; transform:rotate(45deg); }
        .rot-gt-chip { flex:0 0 auto; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:.4rem .65rem; border-radius:.65rem; border:1px dashed var(--cbm-card-border); background:var(--cbm-card-bg); font-size:.7rem; color:var(--cbm-text-muted); white-space:nowrap; }
        .rot-gt-chip.is-ground-now { border-style:solid; border-color:#f59e0b; background:rgba(245,158,11,.12); color:var(--cbm-text); }
        .rot-mini-track { position:relative; width:8.5rem; height:.32rem; background:var(--cbm-card-border); border-radius:999px; margin:.35rem 0; }
        .rot-mini-plane { position:absolute; top:50%; transform:translate(-50%,-50%); width:1rem; height:1rem; border-radius:999px; background:#355BF5; color:#fff; display:inline-flex; align-items:center; justify-content:center; box-shadow:0 1px 4px rgba(53,91,245,.45); }
        .rot-mini-plane svg { width:.65rem; height:.65rem; transform:rotate(45deg); }
        .rot-item, .rot-act { touch-action: manipulation; }
        .rot-tl-strip { touch-action: pan-x pan-y; }
        .rot-mobile-pdf-card { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .75rem; padding: 1.5rem 1.25rem; text-align: center; background: var(--cbm-bg-subtle); }
        .rot-radar-toolbar { flex-direction: column; align-items: stretch; justify-content: flex-start; gap: .6rem; padding: .85rem 1.25rem; }
        .rot-live-toolbar { display: flex; align-items: center; flex-wrap: wrap; gap: .6rem; width: 100%; min-width: 0; flex: 0 0 auto; }
        .rot-live-search-wrap { flex: 1 1 16rem; max-width: 24rem; min-width: 0; }
        .rot-live-btn-group { display: flex; align-items: center; flex-wrap: wrap; gap: .45rem; }
        .rot-radar-zones { display: flex; align-items: center; gap: .35rem; flex-wrap: wrap; margin-top: 0; width: 100%; min-width: 0; }
        .rot-radar-shell { display: grid; grid-template-columns: minmax(0, 1.45fr) minmax(18.5rem, 1fr); gap: .9rem; padding: .95rem 1.25rem 1.25rem; min-width: 0; box-sizing: border-box; }
        .rot-radar-map-card { position: relative; isolation: isolate; z-index: 1; border: 1px solid var(--cbm-card-border); border-radius: .9rem; overflow: hidden; background: var(--cbm-bg-subtle); min-height: 26rem; height: 460px; transition: height .2s ease; }
        .rot-radar-map-card.is-expanded { position: fixed; inset: .75rem; z-index: 1200; height: auto !important; min-height: 0 !important; border-radius: 1rem; box-shadow: 0 24px 64px rgba(0,0,0,.55); }
        .rot-radar-map-canvas { width: 100%; height: 100%; position: relative; z-index: 1; }
        .rot-radar-hud-top { position: absolute; top: .6rem; right: .6rem; z-index: 500; display: flex; align-items: center; gap: .32rem; flex-wrap: wrap; justify-content: flex-end; max-width: calc(100% - 4rem); pointer-events: none; }
        .rot-radar-hud-top > * { pointer-events: auto; }
        .rot-radar-hud-group { display: inline-flex; align-items: center; background: rgba(23,22,27,.84); border: 1px solid rgba(255,255,255,.14); border-radius: .5rem; padding: 2px; backdrop-filter: blur(6px); }
        .cbm-light .rot-radar-hud-group { background: rgba(255,255,255,.92); border-color: rgba(23,22,27,.14); }
        .rot-radar-hud-btn { border: 0; background: transparent; color: rgba(255,255,255,.82); font-size: .66rem; font-weight: 700; padding: .22rem .48rem; border-radius: .38rem; cursor: pointer; font-family: inherit; white-space: nowrap; transition: background .14s, color .14s; }
        .cbm-light .rot-radar-hud-btn { color: #334155; }
        .rot-radar-hud-btn:hover { color: #fff; background: rgba(255,255,255,.12); }
        .cbm-light .rot-radar-hud-btn:hover { color: #0f172a; background: rgba(15,23,42,.08); }
        .rot-radar-hud-btn.on { background: #3F5FE0; color: #fff !important; }
        .rot-radar-legend { position: absolute; bottom: .6rem; left: .6rem; z-index: 500; display: flex; align-items: center; flex-wrap: wrap; gap: .45rem .65rem; background: rgba(23,22,27,.82); color: rgba(255,255,255,.86); border: 1px solid rgba(255,255,255,.12); border-radius: .5rem; padding: .28rem .58rem; font-size: .63rem; font-weight: 700; backdrop-filter: blur(6px); pointer-events: none; }
        .cbm-light .rot-radar-legend { background: rgba(255,255,255,.9); color: #334155; border-color: rgba(23,22,27,.14); }
        .rot-radar-legend-dot { width: 7px; height: 7px; border-radius: 999px; display: inline-block; margin-right: 3px; vertical-align: middle; }
        .rot-live-dot { width: 7px; height: 7px; border-radius: 999px; background: #10b981; display: inline-block; margin-right: 4px; animation: rotPulse 1.4s ease-in-out infinite; }
        @keyframes rotPulse { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: .4; transform: scale(.82); } }
        .rot-radar-filters { display: flex; align-items: center; flex-wrap: wrap; gap: .32rem; margin-top: 0; }
        .rot-radar-chip { border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg); color: var(--cbm-text-muted); border-radius: 999px; padding: .18rem .56rem; font-size: .68rem; font-weight: 700; cursor: pointer; font-family: inherit; transition: all .14s; white-space: nowrap; }
        .rot-radar-chip:hover { color: var(--cbm-text); border-color: var(--cbm-blue); }
        .rot-radar-chip.on { background: var(--cbm-blue, #3F5FE0); color: #fff; border-color: transparent; }
        .rot-radar-sched { border: 1px solid var(--cbm-card-border); border-radius: .7rem; background: var(--cbm-card-bg); padding: .55rem .7rem; display: flex; flex-direction: column; gap: .35rem; }
        .rot-radar-sched-row { display: flex; align-items: center; justify-content: space-between; gap: .4rem; font-size: .7rem; padding: .24rem 0; border-bottom: 1px solid var(--cbm-divider); }
        .rot-radar-sched-row:last-child { border-bottom: 0; padding-bottom: 0; }
        .rot-radar-alert { padding: .48rem .68rem; border-radius: .6rem; background: var(--cbm-status-danger-bg); color: var(--cbm-status-danger-text); font-size: .74rem; font-weight: 800; }
        .cbm-plane-reg-lbl { position: absolute; left: 50%; top: 100%; transform: translateX(-50%); margin-top: -2px; background: rgba(23,22,27,.84); color: #fff; padding: 1px 4px; border-radius: 3px; font-size: 8.5px; font-weight: 800; white-space: nowrap; line-height: 1.15; border: 1px solid rgba(255,255,255,.15); pointer-events: none; }
        .cbm-light .cbm-plane-reg-lbl { background: rgba(255,255,255,.92); color: #0f172a; border-color: rgba(15,23,42,.18); }
        .leaflet-container .leaflet-tile { max-width: none !important; max-height: none !important; }
        .cbm-airport-tooltip { background: transparent !important; border: 0 !important; box-shadow: none !important; padding: 0 !important; }
        .cbm-airport-tooltip::before { display: none !important; }
        .rot-radar-side { border: 1px solid var(--cbm-card-border); border-radius: .9rem; background: var(--cbm-bg-subtle); padding: .9rem; display: flex; flex-direction: column; gap: .65rem; min-width: 0; max-height: 460px; overflow-y: auto; }
        .rot-radar-route-box { border: 1px solid var(--cbm-card-border); border-radius: .75rem; background: var(--cbm-card-bg); padding: .75rem .85rem; }
        .rot-radar-route-row { display: flex; align-items: center; justify-content: space-between; gap: .65rem; }
        .rot-radar-iata { font-size: 1.28rem; font-weight: 800; color: var(--cbm-text); line-height: 1.05; letter-spacing: .02em; }
        .rot-radar-city { font-size: .68rem; color: var(--cbm-text-muted); margin-top: .15rem; max-width: 7rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .rot-radar-line { position: relative; flex: 1 1 auto; height: 3px; background: var(--cbm-card-border); border-radius: 999px; margin: 0 .35rem; }
        .rot-radar-line-fill { position: absolute; left: 0; top: 0; bottom: 0; background: var(--cbm-blue, #3F5FE0); border-radius: 999px; }
        .rot-radar-line-plane { position: absolute; top: 50%; transform: translate(-50%, -50%); width: 1.25rem; height: 1.25rem; border-radius: 999px; background: var(--cbm-blue, #3F5FE0); color: #fff; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(63, 95, 224, .45); }
        .rot-radar-line-plane svg { width: .78rem; height: .78rem; transform: rotate(90deg); }
        .rot-radar-route-meta { display: flex; justify-content: space-between; flex-wrap: wrap; gap: .35rem; margin-top: .55rem; font-size: .7rem; color: var(--cbm-text-muted); }
        .rot-live-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .55rem; }
        .rot-live-stat { border: 1px solid var(--cbm-card-border); border-radius: .7rem; padding: .55rem .7rem; background: var(--cbm-card-bg); min-width: 0; }
        .rot-live-stat-lbl { font-size: .64rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--cbm-text-muted); }
        .rot-live-stat-val { font-size: .9rem; font-weight: 800; color: var(--cbm-text); margin-top: .16rem; word-break: break-word; }
        .rot-live-stat-sub { font-size: .68rem; color: var(--cbm-text-muted); margin-top: .1rem; word-break: break-word; }
        .rot-radar-list { display: flex; flex-direction: column; gap: .45rem; }
        .rot-radar-row { width: 100%; text-align: left; border: 1px solid var(--cbm-card-border); border-radius: .68rem; background: var(--cbm-card-bg); padding: .55rem .7rem; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: .5rem; font-family: inherit; transition: border-color .15s, background .15s; }
        .rot-radar-row:hover { border-color: var(--cbm-blue, #3F5FE0); background: var(--cbm-nav-hover); }
        .rot-radar-empty { display: flex; flex-direction: column; justify-content: center; gap: .6rem; padding: .6rem .25rem; color: var(--cbm-text-muted); font-size: .8rem; line-height: 1.5; }
        .rot-radar-chips { display: flex; flex-wrap: wrap; gap: .38rem; }
        .rot-live-inline { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .45rem; margin: 0 0 .6rem; padding: .48rem .7rem; border-radius: .65rem; border: 1px solid rgba(53, 91, 245, .28); background: rgba(53, 91, 245, .06); font-size: .73rem; min-width: 0; max-width: 100%; box-sizing: border-box; }
        .rot-live-inline.is-ground { border-color: rgba(245, 158, 11, .38); background: rgba(245, 158, 11, .08); }
        .rot-live-inline.is-empty { border-color: var(--cbm-card-border); background: var(--cbm-bg-subtle); }
        .rot-live-map-btn { display: inline-flex; align-items: center; justify-content: center; }
        .rot-radar-btn { display: inline-flex; align-items: center; justify-content: center; gap: .25rem; padding: .2rem .5rem; border-radius: .45rem; border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg); color: var(--cbm-blue, #3F5FE0); font-size: .66rem; font-weight: 700; cursor: pointer; font-family: inherit; touch-action: manipulation; }
        .rot-radar-btn:hover { background: var(--cbm-nav-hover); border-color: var(--cbm-blue, #3F5FE0); }
        .cbm-plane-icon { background: transparent !important; border: 0 !important; }
        .cbm-plane-wrap { width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; filter: drop-shadow(0 2px 4px rgba(0,0,0,.45)); }
        .cbm-plane-wrap.is-active { width: 38px; height: 38px; filter: drop-shadow(0 0 8px rgba(63,95,224,.75)); }
        .cbm-airport-label { background: rgba(23,22,27,.82); color: #fff; padding: 1px 4px; border-radius: 4px; font-size: 9px; font-weight: 800; letter-spacing: .04em; border: 1px solid rgba(255,255,255,.16); white-space: nowrap; }
        .cbm-light .cbm-airport-label { background: rgba(255,255,255,.9); color: #17161B; border-color: rgba(23,22,27,.18); }
        @media (max-width: 1120px) {
            .rot-radar-shell { grid-template-columns: 1fr; }
            .rot-radar-map-card { height: 340px; min-height: 300px; }
            .rot-radar-side { max-height: 26rem; }
        }
        @media (max-width: 768px) {
            .rot-radar-toolbar { padding: .75rem; gap: .55rem; }
            .rot-radar-shell { padding: .75rem .75rem 1rem; gap: .7rem; }
            .rot-radar-map-card { height: 270px; min-height: 240px; }
            .rot-radar-zones { flex-wrap: nowrap; overflow-x: auto; -webkit-overflow-scrolling: touch; padding-bottom: .25rem; }
            .rot-radar-zones .cbm-tab { flex: 0 0 auto; white-space: nowrap; }
            .rot-live-inline { flex-direction: column; align-items: flex-start; gap: .45rem; }
            .rot-radar-btn { padding: .32rem .6rem; font-size: .72rem; }
            .rot-airline-tabs { flex-wrap: nowrap !important; overflow-x: auto !important; -webkit-overflow-scrolling: touch; max-width: 100%; padding-bottom: .25rem; }
            .rot-airline-tabs .cbm-tab { flex: 0 0 auto; white-space: nowrap; }
            .rot-search-input { font-size: 16px !important; }
            .rot-tl-grid { padding: .65rem .75rem; }
            .rot-tl-card { padding: .65rem .75rem; }
            .rot-tl-leg { min-width: 10.5rem; }
            .rot-viewer { height: 65dvh; min-height: 24rem; }
            .rot-viewer-bar { flex-wrap: wrap; align-items: flex-start; gap: .5rem; }
            .rot-viewer-actions { width: 100%; justify-content: space-between; flex-wrap: wrap; }
        }
        @media (max-width: 640px) {
            .rot-upload-form { padding: 1rem !important; gap: .85rem !important; }
            .rot-upload-label, .rot-upload-submit { width: 100%; justify-content: center; }
            .rot-live-search-wrap { flex: 1 1 100%; max-width: 100%; }
            .rot-live-btn-group { width: 100%; }
            .rot-live-btn-group > button { flex: 1 1 auto; justify-content: center; min-height: 2.4rem; }
            .rot-live-map-btn { width: 100%; min-height: 2.25rem; }
        }
        @media (max-width: 420px) {
            .rot-live-grid { grid-template-columns: 1fr; }
        }
    </style>

    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-lavender">Operations</div>
            <div class="mod-title">Aircraft Rotation</div>
            <div class="mod-subtitle">Cari flight per rute dan lihat jadwal rotasi dari file Excel.</div>
        </div>
    </div>

    <x-flash />
    @if (session()->has('message'))
        <div class="cbm-flash cbm-flash-success" role="status" x-data x-init="setTimeout(() => $el.remove(), 6000)" style="margin-bottom:1rem;">{{ session('message') }}</div>
    @endif
    @if ($errors->any())
        <div class="cbm-flash cbm-flash-error" role="alert" style="margin-bottom:1rem;">{{ $errors->first() }}</div>
    @endif

    {{-- Upload --}}
    <div class="mod-card mod-card-accent-purple" style="margin-bottom:1.25rem;"
         wire:key="aircraft-rotation-upload-card"
         wire:ignore
         x-data="window.cbmRotationChunkUploader($el)"
         data-chunk-url="{{ route('uploads.chunk') }}"
         data-import-url="{{ route('import.aircraft-rotation') }}"
         data-csrf="{{ csrf_token() }}">
        <form @submit.prevent="submitImport($wire)"
              class="rot-upload-form"
              style="padding:1.25rem 1.5rem;display:flex;gap:1.25rem;align-items:center;flex-wrap:wrap;">
            <div style="flex:1 1 16rem;min-width:0;">
                <h4 style="margin:0;font-size:1rem;color:var(--cbm-text);font-weight:700;">Upload file rotasi baru</h4>
                <p style="margin:.25rem 0 0;font-size:.8125rem;color:var(--cbm-text-muted);">
                    Format .xlsx / .xls / .xlsm / .csv (dirender identik Excel; PDF Landscape A3 dibuat otomatis saat dibuka/diunduh) atau upload .pdf langsung, maksimal 50 MB.
                </p>
            </div>
            <input x-ref="fileInput" id="rotImportFile" type="file" name="importFile" style="display:none;" @change="handleFileChange($event)">
            <button type="button" class="mod-btn-outline rot-upload-label" @click="pickFile()" :disabled="uploading || importing" style="margin:0;max-width:100%;touch-action:manipulation;">
                <span style="display:inline-flex;align-items:center;gap:.4rem;min-width:0;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:1rem;height:1rem;flex-shrink:0;"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                    <span x-text="readyName || 'Pilih Excel / PDF'" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:16rem;"></span>
                </span>
            </button>
            <button type="submit" class="mod-btn-primary rot-upload-submit" :disabled="uploading || importing || !ready" style="touch-action:manipulation;">
                <span x-show="!uploading && !importing">Upload &amp; Render</span>
                <span x-show="uploading" x-cloak style="display:inline-flex;align-items:center;gap:.4rem;"><span class="cbm-spinner"></span> Mengunggah <span x-text="progress + '%'"></span></span>
                <span x-show="importing && !uploading" x-cloak style="display:inline-flex;align-items:center;gap:.4rem;"><span class="cbm-spinner"></span> <span x-text="statusText || 'Merender...'"></span></span>
            </button>
        </form>
        <div x-show="uploading" x-cloak style="padding:0 1.5rem 1rem;">
            <div style="height:6px;border-radius:999px;background:var(--cbm-card-border);overflow:hidden;">
                <div :style="{ width: progress + '%' }" style="height:100%;background:var(--cbm-blue,#355BF5);transition:width .2s ease;"></div>
            </div>
            <div style="color:var(--cbm-blue,#355BF5);font-size:.75rem;font-weight:700;margin-top:.35rem;">
                Sedang mengunggah file ke server: <span x-text="progress + '%'"></span>
            </div>
        </div>
        <div x-show="ready && !uploading && !importing" x-cloak style="padding:0 1.5rem 1rem;color:var(--cbm-status-success,#10b981);font-size:.78rem;font-weight:700;">
            File siap dirender: <span x-text="readyName"></span>
        </div>
        <div x-show="uploadError" x-cloak role="alert" style="padding:0 1.5rem 1rem;color:#ef4444;font-size:.8rem;font-weight:600;" x-text="uploadError"></div>
        <div x-show="successMessage && !uploadError" x-cloak role="status" style="padding:0 1.5rem 1rem;color:var(--cbm-status-success,#10b981);font-size:.8rem;font-weight:700;" x-text="successMessage"></div>
    </div>

    {{-- Flight Radar --}}
    @php
        $radarActiveJs = $liveRadarResult ? \Illuminate\Support\Arr::only($liveRadarResult, [
            'lat', 'lon', 'heading_deg', 'status', 'altitude_band', 'altitude_ft', 'flight_level',
            'ground_speed_kt', 'vertical_rate_fpm', 'aircraft_type', 'airline_code',
            'origin_coords', 'destination_coords', 'origin', 'destination', 'registration',
            'flight_number', 'nearest_airport',
        ]) : null;
        $radarZoneJs = $radarZoneData ? [
            'center' => $radarZoneData['center'] ?? null,
            'aircraft' => $filteredRadarAircraft,
        ] : null;
        $radarTotalShown = (int) ($radarSummary['shown'] ?? 0);
        $radarAirborneShown = (int) ($radarSummary['airborne'] ?? 0);
        $radarGroundShown = (int) ($radarSummary['on_ground'] ?? 0);
    @endphp
    <div class="mod-card" style="margin-bottom:1.25rem;" @if($radarAutoRefresh) wire:poll.30s="refreshActiveRadar" @endif>
        <div class="mod-card-header" style="flex-wrap:wrap;gap:.75rem;">
            <div>
                <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
                    <h3 class="mod-card-title" style="margin:0;">Flight Radar</h3>
                    @if($radarZoneData !== null)
                        <span class="mod-badge-info" style="font-size:.66rem;">{{ $radarAirborneShown }} Airborne</span>
                        <span class="mod-badge-warning" style="font-size:.66rem;">{{ $radarGroundShown }} On Ground</span>
                    @endif
                    @if($radarAutoRefresh)
                        <span class="mod-badge-green" style="font-size:.66rem;"><span class="rot-live-dot"></span>Live 30s</span>
                    @endif
                </div>
                <p class="mod-card-subtitle">
                    Live aircraft positions, curved route arcs, altitude telemetry, and rotation schedules across Indonesia.
                </p>
            </div>
            <div style="display:flex;align-items:center;gap:.35rem;flex-wrap:wrap;">
                <button type="button"
                        wire:click="toggleRadarAutoRefresh"
                        class="rot-radar-chip {{ $radarAutoRefresh ? 'on' : '' }}"
                        title="Auto-refresh radar every 30 seconds">
                    @if($radarAutoRefresh)<span class="rot-live-dot" style="background:#fff;"></span>@endif
                    Auto 30s
                </button>
                <button type="button" wire:click="setRadarLionOnly(true)" class="cbm-tab {{ $radarLionOnly ? 'active' : '' }}" style="padding:.28rem .68rem;font-size:.72rem;">Lion Group</button>
                <button type="button" wire:click="setRadarLionOnly(false)" class="cbm-tab {{ ! $radarLionOnly ? 'active' : '' }}" style="padding:.28rem .68rem;font-size:.72rem;">All Traffic</button>
            </div>
        </div>

        <div class="mod-toolbar rot-radar-toolbar">
            <div class="rot-live-toolbar">
                <div class="mod-field mod-field-search rot-live-search-wrap">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model="liveRadarQuery"
                           class="mod-search-input rot-search-input"
                           style="width:100%;"
                           type="search"
                           enterkeyhint="search"
                           @keydown.enter.prevent="$wire.checkLiveRadar()"
                           placeholder="Track PK-LQP, JT610, or ID6510..."
                           aria-label="Track aircraft position">
                </div>
                <div class="rot-live-btn-group">
                    <button type="button" wire:click="checkLiveRadar" wire:loading.attr="disabled" wire:target="checkLiveRadar" class="mod-btn-primary" style="padding:.42rem .92rem;font-size:.78rem;">
                        <span wire:loading.remove wire:target="checkLiveRadar">Track</span>
                        <span wire:loading wire:target="checkLiveRadar"><span class="cbm-spinner"></span> Tracking...</span>
                    </button>
                    <button type="button" wire:click="loadRadarZone(null, true)" wire:loading.attr="disabled" wire:target="loadRadarZone" class="mod-btn-outline" style="padding:.4rem .82rem;font-size:.76rem;">
                        <span wire:loading.remove wire:target="loadRadarZone">Scan Area</span>
                        <span wire:loading wire:target="loadRadarZone"><span class="cbm-spinner"></span> Scanning...</span>
                    </button>
                    @if($liveRadarResult !== null || $radarZoneData !== null)
                        <button type="button" wire:click="refreshActiveRadar" wire:loading.attr="disabled" wire:target="refreshActiveRadar" class="mod-btn-outline" style="padding:.4rem .8rem;font-size:.76rem;">Refresh</button>
                        <button type="button" wire:click="clearLiveRadar" class="mod-btn-outline" style="padding:.4rem .8rem;font-size:.76rem;">Reset</button>
                    @endif
                </div>
            </div>

            <div class="rot-radar-zones">
                @foreach($radarZones as $zKey => $zCfg)
                    <button type="button"
                            wire:click="loadRadarZone('{{ $zKey }}')"
                            class="cbm-tab {{ $radarZoneData !== null && $radarZone === $zKey ? 'active' : '' }}"
                            style="padding:.28rem .68rem;font-size:.72rem;">
                        {{ $zCfg['label'] }}
                    </button>
                @endforeach
            </div>

            @if($radarZoneData !== null)
                <div class="rot-radar-filters">
                    <button type="button" wire:click="setRadarStatusFilter('')" class="rot-radar-chip {{ $radarStatusFilter === '' ? 'on' : '' }}">All Status ({{ $radarSummary['total'] ?? 0 }})</button>
                    <button type="button" wire:click="setRadarStatusFilter('airborne')" class="rot-radar-chip {{ $radarStatusFilter === 'airborne' ? 'on' : '' }}">Airborne</button>
                    <button type="button" wire:click="setRadarStatusFilter('on_ground')" class="rot-radar-chip {{ $radarStatusFilter === 'on_ground' ? 'on' : '' }}">On Ground</button>
                    @if(! empty($radarSummary['by_airline']))
                        <span style="width:1px;height:14px;background:var(--cbm-card-border);margin:0 .15rem;"></span>
                        @foreach(array_slice($radarSummary['by_airline'], 0, 7, true) as $alCode => $alCnt)
                            <button type="button" wire:click="setRadarAirlineFilter('{{ $alCode }}')" class="rot-radar-chip {{ $radarAirlineFilter === $alCode ? 'on' : '' }}">
                                {{ $alCode }} ({{ $alCnt }})
                            </button>
                        @endforeach
                    @endif
                    @if($radarStationFocus !== '')
                        <button type="button" wire:click="clearRadarStationFocus" class="rot-radar-chip on" title="Clear airport filter">
                            Near {{ $radarStationFocus }} &times;
                        </button>
                    @endif
                </div>
            @endif
        </div>

        <div class="rot-radar-shell">
            {{-- Embedded Interactive Map --}}
            <div class="rot-radar-map-card"
                 wire:ignore
                 x-data="cbmFlightRadar()"
                 :class="{ 'is-expanded': expanded }"
                 @keydown.escape.window="if (expanded) toggleExpand()"
                 data-airports="{{ e(json_encode($radarAirports)) }}"
                 data-active="{{ e(json_encode($radarActiveJs)) }}"
                 data-zone="{{ e(json_encode($radarZoneJs)) }}"
                 data-trail="{{ e(json_encode($liveRadarTrail)) }}"
                 data-station-focus="{{ e($radarStationFocus) }}">
                <div class="rot-radar-hud-top">
                    <div class="rot-radar-hud-group" role="group" aria-label="Map style">
                        <button type="button" class="rot-radar-hud-btn" :class="{ on: mapStyle === 'dark' }" @click="setMapStyle('dark')">Dark</button>
                        <button type="button" class="rot-radar-hud-btn" :class="{ on: mapStyle === 'street' }" @click="setMapStyle('street')">Street</button>
                        <button type="button" class="rot-radar-hud-btn" :class="{ on: mapStyle === 'satellite' }" @click="setMapStyle('satellite')">Satellite</button>
                    </div>
                    <div class="rot-radar-hud-group">
                        <button type="button" class="rot-radar-hud-btn" :class="{ on: showLabels }" @click="toggleLabels()" title="Toggle aircraft registration labels">Reg</button>
                        <button type="button" class="rot-radar-hud-btn" @click="resetView()" title="Reset Indonesia overview">Center</button>
                        <button type="button" class="rot-radar-hud-btn" :class="{ on: expanded }" @click="toggleExpand()" x-text="expanded ? 'Close' : 'Expand'"></button>
                    </div>
                </div>
                <div id="cbmFlightRadarMap" class="rot-radar-map-canvas"></div>
                <div class="rot-radar-legend">
                    <span><i class="rot-radar-legend-dot" style="background:#f59e0b;"></i>Ground</span>
                    <span><i class="rot-radar-legend-dot" style="background:#38bdf8;"></i>&lt;FL200</span>
                    <span><i class="rot-radar-legend-dot" style="background:#3F5FE0;"></i>FL200–340</span>
                    <span><i class="rot-radar-legend-dot" style="background:#a78bfa;"></i>&ge;FL350</span>
                    <span><i class="rot-radar-legend-dot" style="background:#D2FC59;"></i>Selected</span>
                </div>
            </div>

            {{-- Right Panel: Tracked Aircraft / Zone Traffic / Quick Start --}}
            <div class="rot-radar-side">
                @if($liveRadarResult !== null)
                    @php
                        $lr = $liveRadarResult;
                        $lrBadge = match ($lr['status'] ?? 'not_found') {
                            'airborne' => 'mod-badge-info',
                            'on_ground' => 'mod-badge-warning',
                            'invalid' => 'mod-badge-red',
                            default => 'mod-badge-neutral',
                        };
                    @endphp
                    @if(! empty($lr['emergency_alert']))
                        <div class="rot-radar-alert">Emergency Squawk Detected: {{ $lr['squawk'] ?? 'ALERT' }}</div>
                    @endif
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.4rem;">
                        <div style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;">
                            <span class="{{ $lrBadge }}" style="font-size:.7rem;">{{ $lr['status_label'] ?? '-' }}</span>
                            @if(! empty($lr['registration']))
                                <span class="mod-aircraft-name">{{ $lr['registration'] }}</span>
                            @endif
                            @if(! empty($lr['aircraft_type']))
                                <span class="mod-badge-neutral" style="font-size:.64rem;">{{ $lr['aircraft_type'] }}</span>
                            @endif
                            @if(! empty($lr['airline_code']))
                                <span class="mod-badge-neutral" style="font-size:.64rem;">{{ $lr['airline_code'] }}</span>
                            @endif
                        </div>
                        @if(! empty($lr['flight_number']))
                            <strong style="color:var(--cbm-blue);font-size:.9rem;">{{ $lr['flight_number'] }}</strong>
                        @endif
                    </div>

                    @if(! empty($lr['origin']) || ! empty($lr['destination']))
                        <div class="rot-radar-route-box">
                            <div class="rot-radar-route-row">
                                <div>
                                    <div class="rot-radar-iata">{{ ! empty($lr['origin']) ? $lr['origin'] : '?' }}</div>
                                    <div class="rot-radar-city">{{ $lr['origin_name'] ?? 'Origin' }}</div>
                                </div>
                                <div class="rot-radar-line">
                                    @if(($lr['route_progress_pct'] ?? null) !== null)
                                        <div class="rot-radar-line-fill" style="width:{{ $lr['route_progress_pct'] }}%;"></div>
                                        <span class="rot-radar-line-plane" style="left:{{ $lr['route_progress_pct'] }}%;">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 00-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>
                                        </span>
                                    @else
                                        <div class="rot-radar-line-fill" style="width:100%;opacity:.35;"></div>
                                        <span class="rot-radar-line-plane" style="left:50%;">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 00-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>
                                        </span>
                                    @endif
                                </div>
                                <div style="text-align:right;">
                                    <div class="rot-radar-iata">{{ ! empty($lr['destination']) ? $lr['destination'] : '?' }}</div>
                                    <div class="rot-radar-city">{{ $lr['destination_name'] ?? 'Destination' }}</div>
                                </div>
                            </div>
                            <div class="rot-radar-route-meta">
                                <span>{{ ($lr['route_progress_pct'] ?? null) !== null ? 'Progress '.$lr['route_progress_pct'].'%' : 'Active Route' }}</span>
                                <span>
                                    @if(($lr['distance_to_dest_km'] ?? null) !== null) {{ number_format($lr['distance_to_dest_km'], 0) }} km left @endif
                                    @if(($lr['eta_minutes'] ?? null) !== null) &middot; {{ $lr['eta_minutes'] }} min @endif
                                    @if(! empty($lr['eta_local_time'])) &middot; <strong>ETA {{ $lr['eta_local_time'] }}</strong> @endif
                                </span>
                            </div>
                        </div>
                    @endif

                    @if(in_array($lr['status'] ?? '', ['airborne', 'on_ground'], true))
                        <div class="rot-live-grid">
                            <div class="rot-live-stat">
                                <div class="rot-live-stat-lbl">Nearest Airport</div>
                                <div class="rot-live-stat-val">
                                    @if(! empty($lr['nearest_airport']))
                                        {{ $lr['nearest_airport']['code'] }} &middot; {{ $lr['nearest_airport']['distance_km'] }} km
                                    @else
                                        -
                                    @endif
                                </div>
                                <div class="rot-live-stat-sub">{{ $lr['nearest_airport']['name'] ?? '-' }}</div>
                            </div>
                            <div class="rot-live-stat">
                                <div class="rot-live-stat-lbl">Altitude / FL</div>
                                <div class="rot-live-stat-val">
                                    @if(($lr['status'] ?? '') === 'on_ground')
                                        On Ground
                                    @elseif(($lr['altitude_ft'] ?? null) !== null)
                                        {{ number_format($lr['altitude_ft']) }} ft @if(! empty($lr['flight_level'])) ({{ $lr['flight_level'] }}) @endif
                                    @else
                                        -
                                    @endif
                                </div>
                                <div class="rot-live-stat-sub">
                                    @if(! empty($lr['selected_altitude_ft'])) MCP {{ number_format($lr['selected_altitude_ft']) }} ft @elseif(! empty($lr['vertical_trend'])) {{ $lr['vertical_trend'] }}@if(($lr['vertical_rate_fpm'] ?? null) !== null) ({{ $lr['vertical_rate_fpm'] }} fpm)@endif @else Live barometric @endif
                                </div>
                            </div>
                            <div class="rot-live-stat">
                                <div class="rot-live-stat-lbl">Speed</div>
                                <div class="rot-live-stat-val">{{ ($lr['ground_speed_kt'] ?? null) !== null ? $lr['ground_speed_kt'].' kt' : '-' }}</div>
                                <div class="rot-live-stat-sub">
                                    {{ ($lr['ground_speed_kmh'] ?? null) !== null ? $lr['ground_speed_kmh'].' km/h' : '-' }}
                                    @if(! empty($lr['mach'])) &middot; M{{ number_format($lr['mach'], 2) }} @elseif(! empty($lr['ias_kt'])) &middot; IAS {{ $lr['ias_kt'] }} kt @endif
                                </div>
                            </div>
                            <div class="rot-live-stat">
                                <div class="rot-live-stat-lbl">Heading &amp; V/S</div>
                                <div class="rot-live-stat-val">{{ ($lr['heading_deg'] ?? null) !== null ? $lr['heading_deg'].'° '.($lr['heading_compass'] ?? '') : '-' }}</div>
                                <div class="rot-live-stat-sub">
                                    @php $lrVr = $lr['vertical_rate_fpm'] ?? null; @endphp
                                    @if($lrVr !== null)
                                        {{ $lrVr > 0 ? '↗ +' : ($lrVr < 0 ? '↘ ' : '→ ') }}{{ $lrVr }} fpm
                                    @else
                                        Level / Unknown
                                    @endif
                                </div>
                            </div>
                            <div class="rot-live-stat">
                                <div class="rot-live-stat-lbl">Squawk &amp; Signal</div>
                                <div class="rot-live-stat-val">{{ $lr['squawk'] ?? '-' }}</div>
                                <div class="rot-live-stat-sub">
                                    @if(($lr['seen_seconds'] ?? null) !== null) {{ $lr['seen_seconds'] }}s ago @else Live @endif
                                    @if(count($liveRadarTrail) > 1) &middot; {{ count($liveRadarTrail) }} trail pts @endif
                                </div>
                            </div>
                            <div class="rot-live-stat">
                                <div class="rot-live-stat-lbl">Coordinates</div>
                                <div class="rot-live-stat-val" style="font-size:.78rem;">
                                    @if(($lr['lat'] ?? null) !== null && ($lr['lon'] ?? null) !== null)
                                        {{ number_format($lr['lat'], 3) }}, {{ number_format($lr['lon'], 3) }}
                                    @else
                                        -
                                    @endif
                                </div>
                                <div class="rot-live-stat-sub">{{ $lr['airline_name'] ?? 'Aircraft' }}</div>
                            </div>
                        </div>
                    @endif

                    @if(! empty($lr['rotation_legs']))
                        <div class="rot-radar-sched">
                            <div style="font-size:.66rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:var(--cbm-text-muted);">
                                Scheduled Rotation Legs
                            </div>
                            @foreach($lr['rotation_legs'] as $rLeg)
                                <div class="rot-radar-sched-row">
                                    <div>
                                        <strong style="color:var(--cbm-text);">{{ $rLeg['full_flight_no'] }}</strong>
                                        <span style="color:var(--cbm-text-muted);margin-left:.25rem;">{{ $rLeg['origin'] }} &rarr; {{ $rLeg['destination'] }}</span>
                                    </div>
                                    <div style="text-align:right;color:var(--cbm-text-muted);white-space:nowrap;">
                                        {{ $rLeg['etd'] }}–{{ $rLeg['eta'] }}
                                        @if($rLeg['next_ground_label'] !== '')
                                            <span style="display:block;font-size:.62rem;">GT {{ $rLeg['next_ground_label'] }} @ {{ $rLeg['next_ground_station'] }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div style="font-size:.74rem;color:var(--cbm-text-muted);line-height:1.4;">
                        {{ $lr['message'] ?? '' }}
                    </div>

                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.45rem;margin-top:auto;padding-top:.45rem;border-top:1px solid var(--cbm-card-border);">
                        <span style="font-size:.67rem;color:var(--cbm-text-muted);">Updated {{ $lr['checked_at'] ?? '-' }}</span>
                        <div style="display:flex;align-items:center;gap:.35rem;flex-wrap:wrap;">
                            @if($radarZoneData !== null)
                                <button type="button" wire:click="backToRadarZone" class="mod-btn-outline" style="padding:.26rem .58rem;font-size:.7rem;">Zone List</button>
                            @endif
                            @if($rotations->isNotEmpty() && (! empty($lr['registration']) || ! empty($lr['flight_number'])))
                                @php $jumpQuery = $lr['registration'] ?: $lr['flight_number']; @endphp
                                <button type="button" wire:click="syncSearchFromRadar('{{ $jumpQuery }}')" class="mod-btn-outline" style="padding:.26rem .58rem;font-size:.7rem;">
                                    Find in Rotation
                                </button>
                            @endif
                            @if(! empty($lr['map_url']))
                                <a href="{{ $lr['map_url'] }}" target="_blank" rel="noopener noreferrer" class="mod-btn-outline rot-live-map-btn" style="padding:.26rem .58rem;font-size:.7rem;">Full Map</a>
                            @endif
                        </div>
                    </div>
                @elseif($radarZoneData !== null)
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:.45rem;flex-wrap:wrap;">
                        <div>
                            <strong style="font-size:.86rem;color:var(--cbm-text);">
                                {{ $radarZoneData['label'] ?? 'Radar Zone' }}
                                @if($radarStationFocus !== '') &middot; Near {{ $radarStationFocus }} @endif
                            </strong>
                            <div style="font-size:.7rem;color:var(--cbm-text-muted);">
                                {{ $radarTotalShown }} shown &middot; {{ $radarAirborneShown }} airborne &middot; {{ $radarGroundShown }} on ground
                            </div>
                        </div>
                        <span style="font-size:.66rem;color:var(--cbm-text-muted);">{{ $radarZoneData['checked_at'] ?? '' }}</span>
                    </div>

                    <input type="search"
                           wire:model.live.debounce.200ms="radarListSearch"
                           placeholder="Filter reg, flight, type, or airport..."
                           class="mod-search-input"
                           style="width:100%;font-size:.75rem;padding:.34rem .62rem;border-radius:.55rem;"
                           aria-label="Filter radar traffic list">

                    @if(! empty($filteredRadarAircraft))
                        <div class="rot-radar-list">
                            @foreach($filteredRadarAircraft as $ac)
                                @php
                                    $acId = $ac['identifier'] ?: ($ac['registration'] ?: $ac['callsign']);
                                    $vr = $ac['vertical_rate_fpm'] ?? null;
                                    $vrArrow = $vr === null ? '' : ($vr > 150 ? '↗' : ($vr < -150 ? '↘' : '→'));
                                @endphp
                                <button type="button" wire:click="selectRadarAircraft('{{ $acId }}')" class="rot-radar-row" wire:key="zr-{{ $ac['icao_hex'] ?? $acId }}">
                                    <div style="min-width:0;">
                                        <div style="display:flex;align-items:center;gap:.32rem;flex-wrap:wrap;">
                                            <strong style="font-size:.8rem;color:var(--cbm-text);">{{ $ac['registration'] ?: ($ac['flight_number'] ?: '-') }}</strong>
                                            @if(! empty($ac['flight_number']) && ! empty($ac['registration']))
                                                <span style="font-size:.71rem;color:var(--cbm-blue);font-weight:700;">{{ $ac['flight_number'] }}</span>
                                            @endif
                                            @if(! empty($ac['aircraft_type']))
                                                <span class="mod-badge-neutral" style="font-size:.59rem;padding:.04rem .3rem;">{{ $ac['aircraft_type'] }}</span>
                                            @endif
                                        </div>
                                        <div style="font-size:.67rem;color:var(--cbm-text-muted);margin-top:.12rem;">
                                            {{ ! empty($ac['nearest_code']) ? 'Near '.$ac['nearest_code'].' ('.$ac['nearest_km'].' km)' : 'Indonesia' }}
                                            @if(! empty($ac['airline_name'])) &middot; {{ $ac['airline_name'] }} @endif
                                        </div>
                                    </div>
                                    <div style="text-align:right;flex-shrink:0;">
                                        <span class="{{ $ac['status'] === 'airborne' ? 'mod-badge-info' : 'mod-badge-warning' }}" style="font-size:.62rem;">
                                            {{ $ac['status'] === 'airborne' ? ($ac['flight_level'] ?? number_format((int) $ac['altitude_ft']).' ft') : 'On Ground' }}
                                            @if($vrArrow !== '') {{ $vrArrow }} @endif
                                        </span>
                                        <div style="font-size:.65rem;color:var(--cbm-text-muted);margin-top:.12rem;">{{ ($ac['ground_speed_kt'] ?? null) !== null ? $ac['ground_speed_kt'].' kt' : '-' }}</div>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    @else
                        <div class="rot-radar-empty">
                            <span>No {{ $radarLionOnly ? 'Lion Group ' : '' }}aircraft match the current filter in {{ $radarZoneData['label'] ?? '' }}.</span>
                            @if($radarLionOnly && ($radarZoneData['total_regional'] ?? 0) > 0)
                                <button type="button" wire:click="setRadarLionOnly(false)" class="mod-btn-outline" style="width:fit-content;padding:.34rem .72rem;font-size:.74rem;">
                                    Show All Traffic ({{ $radarZoneData['total_regional'] }})
                                </button>
                            @endif
                        </div>
                    @endif
                @else
                    <div class="rot-radar-empty" style="margin:auto 0;">
                        <strong style="font-size:.9rem;color:var(--cbm-text);">Select a region or track an aircraft</strong>
                        <span>Scan live Indonesia-wide traffic or click a region pill to plot aircraft positions, curved route arcs, and schedules.</span>
                        <div class="rot-radar-chips">
                            <button type="button" wire:click="loadRadarZone('all')" class="rot-radar-btn" style="padding:.36rem .72rem;font-size:.74rem;">All Indonesia</button>
                            <button type="button" wire:click="loadRadarZone('java')" class="rot-radar-btn" style="padding:.36rem .72rem;font-size:.74rem;">Scan Java</button>
                            <button type="button" wire:click="loadRadarZone('sumatra')" class="rot-radar-btn" style="padding:.36rem .72rem;font-size:.74rem;">Scan Sumatra</button>
                            <button type="button" wire:click="loadRadarZone('bali')" class="rot-radar-btn" style="padding:.36rem .72rem;font-size:.74rem;">Scan Bali &amp; NT</button>
                            <button type="button" wire:click="loadRadarZone('sulawesi')" class="rot-radar-btn" style="padding:.36rem .72rem;font-size:.74rem;">Scan Sulawesi</button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if($rotations->isNotEmpty())
        {{-- Flight & Route Search Card --}}
        <div class="mod-card" style="margin-bottom:1.25rem;">
            <div class="mod-card-header">
                <div>
                    <h3 class="mod-card-title">Cari Flight &amp; Rute</h3>
                    <p class="mod-card-subtitle">
                        Sumber: <strong>{{ $selectedRotation?->title ?? '-' }}</strong> &middot; Contoh: <code>CGK SUB</code>, <code>798</code>, <code>JT798</code>, <code>PK-LHY</code>, <code>AOG</code>, atau <code>MAINTENANCE</code>
                    </p>
                </div>
                <div class="rot-airline-tabs" style="display:flex;gap:.35rem;flex-wrap:wrap;align-items:center;">
                    @foreach(['' => 'Semua', 'JT' => 'JT · Lion', 'ID' => 'ID · Batik', 'IU' => 'IU · SAJ', 'IW' => 'IW · Wings', 'OD' => 'OD', 'SL' => 'SL'] as $code => $label)
                        <button type="button"
                                wire:click="setAirlineFilter('{{ $code }}')"
                                class="cbm-tab {{ $airlineFilter === $code ? 'active' : '' }}"
                                style="padding:.32rem .75rem;font-size:.75rem;">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="mod-toolbar">
                <div class="mod-filters" style="flex:1 1 auto;">
                    <div class="mod-field mod-field-search" style="flex:1 1 20rem;max-width:34rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                        <input wire:model.live.debounce.300ms="flightSearch"
                               class="mod-search-input rot-search-input"
                               style="width:100%;"
                               type="search"
                               enterkeyhint="search"
                               @keydown.enter.prevent="$wire.$refresh()"
                               placeholder="Cari rute CGK SUB, flight 798, A/C Reg, AOG, atau Maintenance"
                               aria-label="Cari flight, rute, atau status AOG">
                    </div>
                    <button type="button"
                            wire:click="$refresh"
                            class="mod-btn-primary"
                            style="padding:.4rem .85rem;font-size:.76rem;">
                        Cari
                    </button>
                    <button type="button"
                            wire:click="$set('flightSearch', '{{ strtoupper(trim($flightSearch)) === 'AOG' ? '' : 'AOG' }}')"
                            class="cbm-tab {{ strtoupper(trim($flightSearch)) === 'AOG' ? 'active' : '' }}"
                            style="padding:.38rem .75rem;font-size:.75rem;">
                        AOG Only
                    </button>
                    <button type="button"
                            wire:click="$set('flightSearch', '{{ in_array(strtoupper(trim($flightSearch)), ['MAINTENANCE', 'MAINT'], true) ? '' : 'MAINTENANCE' }}')"
                            class="cbm-tab {{ in_array(strtoupper(trim($flightSearch)), ['MAINTENANCE', 'MAINT'], true) ? 'active' : '' }}"
                            style="padding:.38rem .75rem;font-size:.75rem;">
                        Maintenance
                    </button>
                    @if($searchResult && $searchResult['parsed_origin'] && $searchResult['parsed_dest'])
                        <button type="button" wire:click="swapRoute" class="mod-action-btn" title="Balik arah rute">
                            Balik {{ $searchResult['parsed_dest'] }} &rarr; {{ $searchResult['parsed_origin'] }}@if($searchResult['reverse_count'] > 0) &middot; {{ $searchResult['reverse_count'] }}@endif
                        </button>
                    @endif
                    @if($flightSearch !== '' || $airlineFilter !== '')
                        <button type="button" wire:click="clearFlightSearch" class="mod-btn-outline" style="padding:.4rem .8rem;font-size:.76rem;">Reset</button>
                    @endif
                    <span wire:loading wire:target="flightSearch, airlineFilter, selectRotation, swapRoute, clearFlightSearch" class="cbm-spinner" aria-label="Mencari"></span>
                </div>
                @if($searchResult !== null)
                    <div class="mod-meta">
                        <span class="mod-record-count">{{ count($searchResult['legs']) }} data ditemukan dari {{ number_format($searchResult['total_legs']) }} leg</span>
                    </div>
                @endif
            </div>

            @if($searchResult !== null)
                <div wire:key="rot-tracker-{{ $selectedRotation?->id ?? 0 }}-{{ $searchResult['work_date'] ?? $batikLgtDate }}"
                     x-data="rotationTracker(@js($searchResult['work_date'] ?? $batikLgtDate))"
                     x-effect="workDate = @js($searchResult['work_date'] ?? $batikLgtDate)"
                     style="min-width:0;width:100%;max-width:100%;">
                    <div class="rot-clock-bar">
                        <div style="display:flex;align-items:center;gap:.55rem;flex-wrap:wrap;">
                            <strong style="color:var(--cbm-text);">Radar Posisi Pesawat &amp; Ground Time</strong>
                            <span class="mod-badge-info" style="font-size:.68rem;" x-text="clockSummary()"></span>
                            <span class="mod-badge-neutral" style="font-size:.66rem;" x-text="modeLabel()"></span>
                        </div>
                        <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                            <label for="rotSimTime" style="color:var(--cbm-text-muted);font-weight:600;">Simulasi Jam WIB</label>
                            <input id="rotSimTime" type="time" x-model="simTime" class="cbm-input-control" style="padding:.25rem .5rem;font-size:.76rem;width:auto;">
                            <button type="button" x-show="simTime !== ''" x-cloak @click="simTime = ''" class="mod-btn-outline" style="padding:.25rem .6rem;font-size:.72rem;">Live</button>
                        </div>
                    </div>

                    @if(! empty($searchResult['aircraft_timelines']))
                        <div class="rot-tl-grid">
                            @foreach($searchResult['aircraft_timelines'] as $tl)
                                @php
                                    $tlLegsJson = \Illuminate\Support\Js::from($tl['legs']);
                                    $tlRegNorm = app(\App\Services\FlightTracking\LiveAircraftTrackerService::class)->extractRegistrationToken((string) $tl['registration']);
                                    $tlLive = $liveAircraftSnapshots[$tlRegNorm] ?? null;
                                @endphp
                                <div class="rot-tl-card" wire:key="rot-tl-{{ $selectedRotation?->id ?? 0 }}-{{ md5($tl['row_key'].'|'.json_encode($tl['legs'])) }}" x-data="{ legs: {{ $tlLegsJson }} }">
                                    <div class="rot-tl-head">
                                        <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
                                            <span class="mod-aircraft-name">{{ $tl['registration'] }}</span>
                                            <span class="mod-badge-neutral" style="font-size:.68rem;">{{ $tl['airline_code'] }} &middot; {{ $tl['airline_name'] }}</span>
                                            <span style="font-size:.74rem;color:var(--cbm-text-muted);">{{ $tl['sheet_name'] }} &middot; {{ count($tl['legs']) }} leg</span>
                                        </div>
                                        <div class="rot-tl-head-right">
                                            <button type="button"
                                                    wire:click="checkLiveAircraft('{{ $tlRegNorm }}')"
                                                    wire:loading.attr="disabled"
                                                    wire:target="checkLiveAircraft('{{ $tlRegNorm }}')"
                                                    class="rot-radar-btn"
                                                    title="Tampilkan posisi di peta radar">
                                                <span wire:loading.remove wire:target="checkLiveAircraft('{{ $tlRegNorm }}')">Lacak</span>
                                                <span wire:loading wire:target="checkLiveAircraft('{{ $tlRegNorm }}')">Melacak...</span>
                                            </button>
                                            <span :class="statusBadgeClass(aircraftLiveState(legs).tone)" style="font-size:.7rem;" x-text="'Jadwal · ' + aircraftLiveState(legs).text"></span>
                                            <div class="rot-tl-scroll-btns" title="Geser timeline rotasi ke kiri / kanan">
                                                <button type="button" class="rot-tl-scroll-btn" @click="$refs.strip.scrollBy({ left: -280, behavior: 'smooth' })" aria-label="Geser kiri">&lsaquo;</button>
                                                <button type="button" class="rot-tl-scroll-btn" @click="$refs.strip.scrollBy({ left: 280, behavior: 'smooth' })" aria-label="Geser kanan">&rsaquo;</button>
                                            </div>
                                        </div>
                                    </div>
                                    @if($tlLive !== null)
                                        @php
                                            $tlLiveCls = match ($tlLive['status'] ?? '') {
                                                'airborne' => '',
                                                'on_ground' => 'is-ground',
                                                default => 'is-empty',
                                            };
                                            $tlLiveBadge = match ($tlLive['status'] ?? '') {
                                                'airborne' => 'mod-badge-info',
                                                'on_ground' => 'mod-badge-warning',
                                                default => 'mod-badge-neutral',
                                            };
                                        @endphp
                                        <div class="rot-live-inline {{ $tlLiveCls }}">
                                            <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                                                <span class="{{ $tlLiveBadge }}" style="font-size:.66rem;">{{ $tlLive['status_label'] ?? '-' }}</span>
                                                @if(! empty($tlLive['flight_number']))
                                                    <strong style="color:var(--cbm-blue);">{{ $tlLive['flight_number'] }}</strong>
                                                @endif
                                                @if(! empty($tlLive['origin']) || ! empty($tlLive['destination']))
                                                    <span><strong>{{ $tlLive['origin'] ?: '?' }} &rarr; {{ $tlLive['destination'] ?: '?' }}</strong></span>
                                                @endif
                                                @if(($tlLive['status'] ?? '') === 'airborne' && $tlLive['altitude_ft'] !== null)
                                                    <span style="color:var(--cbm-text-muted);">{{ $tlLive['flight_level'] ?? number_format($tlLive['altitude_ft']).' ft' }} &middot; {{ $tlLive['ground_speed_kt'] ?? '-' }} kt</span>
                                                @endif
                                                @if(! empty($tlLive['nearest_airport']))
                                                    <span style="color:var(--cbm-text-muted);">Dekat {{ $tlLive['nearest_airport']['code'] }} ({{ $tlLive['nearest_airport']['distance_km'] }} km)</span>
                                                @endif
                                                @if(($tlLive['status'] ?? '') === 'not_found')
                                                    <span style="color:var(--cbm-text-muted);">{{ $tlLive['message'] ?? '' }}</span>
                                                @endif
                                            </div>
                                            <div style="display:flex;align-items:center;gap:.4rem;">
                                                <span style="font-size:.66rem;color:var(--cbm-text-muted);">{{ $tlLive['checked_at'] ?? '' }}</span>
                                                <button type="button" wire:click="checkLiveAircraft('{{ $tlRegNorm }}', true)" class="rot-radar-btn" style="padding:.12rem .4rem;">Refresh</button>
                                            </div>
                                        </div>
                                    @endif
                                    <div class="rot-tl-strip"
                                         x-ref="strip"
                                         x-data="{ dragging: false, startX: 0, startLeft: 0 }"
                                         @mousedown="dragging = true; startX = $event.pageX; startLeft = $el.scrollLeft"
                                         @mousemove="if (dragging) { $el.scrollLeft = startLeft - ($event.pageX - startX); }"
                                         @mouseup.window="dragging = false"
                                         @mouseleave="dragging = false">
                                        @php
                                            $needleSearch = strtoupper(trim($flightSearch));
                                        @endphp
                                        @foreach($tl['legs'] as $tIdx => $tLeg)
                                            @php
                                                $depTs = $tLeg['dep_ts'] ?? null;
                                                $arrTs = $tLeg['arr_ts'] ?? null;
                                                $gtStartTs = $tLeg['next_ground_start_ts'] ?? null;
                                                $gtEndTs = $tLeg['next_ground_end_ts'] ?? null;
                                                $isMatchedStation = $needleSearch !== '' && (
                                                    str_contains(strtoupper((string) ($tLeg['origin'] ?? '')), $needleSearch)
                                                    || str_contains(strtoupper((string) ($tLeg['destination'] ?? '')), $needleSearch)
                                                    || str_contains(strtoupper((string) ($tLeg['full_flight_no'] ?? '')), $needleSearch)
                                                );
                                            @endphp
                                            <div wire:key="rot-tl-leg-{{ $selectedRotation?->id ?? 0 }}-{{ md5($tl['row_key'].'|'.$tIdx.'|'.($tLeg['full_flight_no'] ?? '').'|'.($tLeg['dep_ts'] ?? '').'|'.($tLeg['arr_ts'] ?? '')) }}"
                                                 class="rot-tl-leg {{ $isMatchedStation ? 'is-matched' : '' }}" :class="{ 'is-flying': isInFlight(@js($depTs), @js($arrTs)) }">
                                                <div style="display:flex;justify-content:space-between;align-items:center;gap:.4rem;font-size:.72rem;margin-bottom:.25rem;">
                                                    <strong style="color:var(--cbm-blue);">{{ $tLeg['full_flight_no'] }}</strong>
                                                    @if(! empty($tLeg['flight_duration_label']))
                                                        <span style="color:var(--cbm-text-muted);font-weight:600;">{{ $tLeg['flight_duration_label'] }}</span>
                                                    @endif
                                                </div>
                                                <div class="rot-tl-times">
                                                    <div><strong>{{ $tLeg['origin'] }}</strong> <span style="color:var(--cbm-text-muted);">STD {{ $tLeg['etd'] ?? '-' }} {{ $tLeg['origin_tz'] ?? '' }}</span></div>
                                                    <div><strong>{{ $tLeg['destination'] }}</strong> <span style="color:var(--cbm-text-muted);">STA {{ $tLeg['eta'] ?? '-' }} {{ $tLeg['dest_tz'] ?? '' }}</span></div>
                                                </div>
                                                <div class="rot-track">
                                                    <div class="rot-track-fill" :style="{ width: barWidth(@js($depTs), @js($arrTs)) + '%' }"></div>
                                                    <span class="rot-plane-marker"
                                                          x-show="isInFlight(@js($depTs), @js($arrTs))"
                                                          x-cloak
                                                          :style="{ left: flightPct(@js($depTs), @js($arrTs)) + '%' }"
                                                          title="Pesawat sedang terbang di rute ini">
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 00-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>
                                                    </span>
                                                </div>
                                            </div>
                                            @if(! empty($tLeg['next_ground_label']))
                                                <div wire:key="rot-gt-{{ $selectedRotation?->id ?? 0 }}-{{ md5($tl['row_key'].'|'.$tIdx.'|'.($tLeg['next_ground_station'] ?? '').'|'.($gtStartTs ?? '').'|'.($gtEndTs ?? '')) }}"
                                                     class="rot-gt-chip" :class="{ 'is-ground-now': isOnGround(@js($gtStartTs), @js($gtEndTs)) }">
                                                    <strong style="color:var(--cbm-text);">{{ $tLeg['next_ground_station'] }} ({{ $tLeg['dest_tz'] ?? '' }}) &middot; {{ $tLeg['next_ground_label'] }}</strong>
                                                    <span>STA {{ $tLeg['eta'] ?? '-' }} &rarr; STD {{ $tLeg['next_etd'] ?? '-' }} {{ $tLeg['dest_tz'] ?? '' }}</span>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="mod-table-wrap" style="max-height:24rem;">
                        <table class="mod-table" style="white-space:nowrap;">
                            <thead>
                                <tr>
                                    <th>FLIGHT / STATUS</th>
                                    <th>MASKAPAI</th>
                                    <th>RUTE / POSISI</th>
                                    <th>STD / ETD</th>
                                    <th>STA / ETA</th>
                                    <th>POSISI &amp; GROUND TIME</th>
                                    <th>A/C REG</th>
                                    <th>SHEET / FLEET</th>
                                    <th>ROTASI HARIAN</th>
                                    <th>REMARKS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($searchResult['legs'] as $lIdx => $leg)
                                    @php $isStatusRow = ($leg['entry_type'] ?? 'flight') === 'status'; @endphp
                                    <tr wire:key="rot-leg-{{ $selectedRotation?->id ?? 0 }}-{{ md5(($leg['row_key'] ?? '').'|'.($leg['entry_type'] ?? '').'|'.($leg['full_flight_no'] ?? '').'|'.($leg['origin'] ?? '').'|'.($leg['destination'] ?? '').'|'.($leg['etd'] ?? '').'|'.($leg['eta'] ?? '').'|'.$lIdx) }}">
                                        <td>
                                            @if($isStatusRow)
                                                @php
                                                    $gs = $leg['ground_status'] ?? 'AOG';
                                                    $gsBadge = match ($gs) {
                                                        'AOG' => 'mod-badge-red',
                                                        'MAINTENANCE' => 'mod-badge-warning',
                                                        default => 'mod-badge-neutral',
                                                    };
                                                @endphp
                                                <span class="{{ $gsBadge }}" style="font-size:.74rem;">{{ $gs }}</span>
                                            @else
                                                <strong style="color:var(--cbm-blue);font-size:.92rem;">{{ $leg['full_flight_no'] }}</strong>
                                                @if(! empty($leg['flight_note']))
                                                    <span class="mod-badge-neutral" style="margin-left:.35rem;font-size:.68rem;">{{ $leg['flight_note'] }}</span>
                                                @endif
                                            @endif
                                        </td>
                                        <td><span class="mod-badge-neutral">{{ $leg['airline_code'] }} &middot; {{ $leg['airline_name'] }}</span></td>
                                        <td>
                                            @if($isStatusRow)
                                                <strong>{{ $leg['origin'] }}</strong> &middot; <span style="color:var(--cbm-text-muted);font-size:.78rem;">{{ $leg['ground_status'] }}</span>
                                            @else
                                                <strong>{{ $leg['origin'] }} &rarr; {{ $leg['destination'] }}</strong>
                                            @endif
                                        </td>
                                        <td>
                                            @if($isStatusRow)
                                                -
                                            @elseif(! empty($leg['original_etd']))
                                                <strong style="color:var(--cbm-blue);">{{ $leg['etd'] ?? '-' }}</strong>
                                                <span style="font-size:.66rem;color:var(--cbm-text-muted);">{{ $leg['origin_tz'] ?? '' }}</span>
                                                <div style="font-size:.66rem;color:var(--cbm-text-muted);text-decoration:line-through;">{{ $leg['original_etd'] }}</div>
                                            @else
                                                {{ $leg['etd'] ?? '-' }}
                                                @if(! empty($leg['etd']) && ! empty($leg['origin_tz']))
                                                    <span style="font-size:.66rem;color:var(--cbm-text-muted);">{{ $leg['origin_tz'] }}</span>
                                                @endif
                                            @endif
                                        </td>
                                        <td>
                                            @if($isStatusRow)
                                                -
                                            @elseif(! empty($leg['original_eta']))
                                                <strong style="color:var(--cbm-blue);">{{ $leg['eta'] ?? '-' }}</strong>
                                                <span style="font-size:.66rem;color:var(--cbm-text-muted);">{{ $leg['dest_tz'] ?? '' }}</span>
                                                <div style="font-size:.66rem;color:var(--cbm-text-muted);text-decoration:line-through;">{{ $leg['original_eta'] }}</div>
                                            @else
                                                {{ $leg['eta'] ?? '-' }}
                                                @if(! empty($leg['eta']) && ! empty($leg['dest_tz']))
                                                    <span style="font-size:.66rem;color:var(--cbm-text-muted);">{{ $leg['dest_tz'] }}</span>
                                                @endif
                                            @endif
                                        </td>
                                        <td style="white-space:normal;min-width:11rem;">
                                            @if($isStatusRow)
                                                <span style="font-size:.75rem;color:var(--cbm-text-muted);">Di darat &middot; {{ $leg['origin'] }}</span>
                                            @else
                                                @php
                                                    $rowDepTs = $leg['dep_ts'] ?? null;
                                                    $rowArrTs = $leg['arr_ts'] ?? null;
                                                    $rowGtStart = $leg['next_ground_start_ts'] ?? null;
                                                    $rowGtEnd = $leg['next_ground_end_ts'] ?? null;
                                                @endphp
                                                @if($rowDepTs && $rowArrTs)
                                                    <div x-show="isInFlight(@js($rowDepTs), @js($rowArrTs))" x-cloak>
                                                        <span class="mod-badge-info" style="font-size:.66rem;" x-text="'Terbang · ' + Math.round(flightPct(@js($rowDepTs), @js($rowArrTs))) + '%'"></span>
                                                        <div class="rot-mini-track">
                                                            <div class="rot-track-fill" :style="{ width: barWidth(@js($rowDepTs), @js($rowArrTs)) + '%' }"></div>
                                                            <span class="rot-mini-plane" :style="{ left: flightPct(@js($rowDepTs), @js($rowArrTs)) + '%' }">
                                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 00-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <div x-show="!isInFlight(@js($rowDepTs), @js($rowArrTs))" style="font-size:.72rem;color:var(--cbm-text-muted);">
                                                        <span x-text="legStatusText(@js($rowDepTs), @js($rowArrTs))"></span>
                                                        @if(! empty($leg['flight_duration_label']))
                                                            &middot; Tempuh {{ $leg['flight_duration_label'] }}
                                                        @endif
                                                    </div>
                                                @endif
                                                @if(! empty($leg['next_ground_label']))
                                                    <div style="font-size:.72rem;margin-top:.18rem;" :style="{ fontWeight: isOnGround(@js($rowGtStart), @js($rowGtEnd)) ? '700' : '500', color: isOnGround(@js($rowGtStart), @js($rowGtEnd)) ? '#b45309' : 'var(--cbm-text-muted)' }">
                                                        Ground {{ $leg['next_ground_station'] }} &middot; <strong>{{ $leg['next_ground_label'] }}</strong> &middot; STA {{ $leg['eta'] ?? '-' }} &rarr; STD {{ $leg['next_etd'] ?? '-' }} &middot; {{ $leg['next_flight_no'] }}
                                                    </div>
                                                @endif
                                            @endif
                                        </td>
                                        <td>
                                            @php
                                                $rowRegNorm = app(\App\Services\FlightTracking\LiveAircraftTrackerService::class)->extractRegistrationToken((string) $leg['registration']);
                                                $rowLive = $liveAircraftSnapshots[$rowRegNorm] ?? null;
                                            @endphp
                                            <div style="display:flex;align-items:center;gap:.35rem;flex-wrap:wrap;">
                                                <span class="mod-aircraft-name">{{ $leg['registration'] }}</span>
                                                @if($rowRegNorm !== '')
                                                    <button type="button"
                                                            wire:click="checkLiveAircraft('{{ $rowRegNorm }}')"
                                                            class="rot-radar-btn"
                                                            style="padding:.12rem .38rem;font-size:.62rem;"
                                                            title="Tampilkan di peta radar">
                                                        Lacak
                                                    </button>
                                                @endif
                                            </div>
                                            @if($rowLive !== null)
                                                @php
                                                    $rlBadge = match ($rowLive['status'] ?? '') {
                                                        'airborne' => 'mod-badge-info',
                                                        'on_ground' => 'mod-badge-warning',
                                                        default => 'mod-badge-neutral',
                                                    };
                                                @endphp
                                                <div style="margin-top:.2rem;">
                                                    <span class="{{ $rlBadge }}" style="font-size:.62rem;">
                                                        {{ ($rowLive['status'] ?? '') === 'airborne' ? 'Airborne' : (($rowLive['status'] ?? '') === 'on_ground' ? 'On Ground' : 'Offline') }}
                                                        @if(! empty($rowLive['nearest_airport'])) &middot; {{ $rowLive['nearest_airport']['code'] }} @endif
                                                    </span>
                                                </div>
                                            @endif
                                        </td>
                                        <td style="font-size:.78rem;color:var(--cbm-text-muted);">{{ $leg['sheet_name'] }}</td>
                                        <td style="font-size:.76rem;color:var(--cbm-text-muted);white-space:normal;min-width:14rem;">{{ $leg['rotation_chain'] }}</td>
                                        <td style="font-size:.76rem;color:var(--cbm-text-muted);white-space:normal;min-width:12rem;">{{ $leg['remarks'] ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" style="text-align:center;padding:1.75rem;color:var(--cbm-text-muted);">
                                            Tidak ada data yang cocok dengan pencarian <strong>"{{ $flightSearch }}"</strong>.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        {{-- Batik Air Long Ground Time (>= 1 jam 30 menit) Connection to LGT --}}
        <div class="mod-card" style="margin-bottom:1.25rem;">
            <div class="mod-card-header" style="flex-wrap:wrap;gap:.75rem;">
                <div>
                    <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                        <h3 class="mod-card-title" style="margin:0;">LGT Batik Air &middot; Ground Time &ge; 1j 30m</h3>
                        @if($selectedScopeLabel !== '')
                            @php
                                $scopeBadgeClass = match ($selectedScope) {
                                    \App\Services\Rotation\RotationLgtSyncService::SCOPE_BATIK_LGT => 'mod-badge-info',
                                    \App\Services\Rotation\RotationLgtSyncService::SCOPE_ALL_AOC => 'mod-badge-lavender',
                                    default => 'mod-badge-neutral',
                                };
                            @endphp
                            <span class="{{ $scopeBadgeClass }}" style="font-size:.68rem;">{{ $selectedScopeLabel }}</span>
                        @endif
                    </div>
                    <p class="mod-card-subtitle">
                        Deteksi otomatis turnaround Batik Air ID (domestik) minimal 1 jam 30 menit pada tanggal <strong>{{ \Carbon\Carbon::parse($batikLgtDate)->format('d M Y') }}</strong> &middot; {{ count($batikLgtCandidates) }} jadwal terdeteksi
                        @if($lgtExistingCount > 0)
                            &middot; Modul LGT: <strong>{{ $lgtExistingCount }}</strong> baris ({{ $lgtMatchedCount }} cocok)
                            @if($lgtStaleDraftCount > 0)
                                &middot; <span style="color:#d97706;font-weight:700;">{{ $lgtStaleDraftCount }} draft lama non-LGT akan dibersihkan saat Sinkron</span>
                            @endif
                        @endif
                    </p>
                </div>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
                    @if(auth()->user()?->canAny(['menu.capacity', 'menu.capacity.rotation', 'menu.production', 'lgt.plan', 'lgt.manage']) && ! \App\Services\Auth\RbacTierService::isViewOnly(auth()->user()))
                        <button type="button" wire:click="syncBatikLgt" wire:loading.attr="disabled" wire:target="syncBatikLgt" class="mod-btn-primary" style="padding:.42rem .9rem;font-size:.78rem;">
                            <span wire:loading.remove wire:target="syncBatikLgt">Sinkron ke LGT</span>
                            <span wire:loading wire:target="syncBatikLgt"><span class="cbm-spinner"></span> Menyinkronkan...</span>
                        </button>
                    @endif
                    @if(auth()->user()?->can('lgt.view'))
                        <a href="{{ route('modules.lgt', ['d' => $batikLgtDate]) }}" wire:navigate class="mod-btn-outline" style="padding:.42rem .85rem;font-size:.78rem;">
                            Buka Modul LGT
                        </a>
                    @endif
                </div>
            </div>

            @if($batikLgtCandidates !== [])
                <div class="mod-table-wrap" style="max-height:20rem;">
                    <table class="mod-table" style="white-space:nowrap;">
                        <thead>
                            <tr>
                                <th>A/C REG</th>
                                <th>STATION</th>
                                <th>INBOUND</th>
                                <th>STA</th>
                                <th>OUTBOUND</th>
                                <th>STD</th>
                                <th>GROUND TIME</th>
                                <th>STATUS LGT</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($batikLgtCandidates as $cand)
                                @php
                                    $candKey = $cand['station'].'|'.$cand['aircraft_registration'].'|'.$cand['sta_time'].'|'.$cand['std_time'];
                                    $statusInfo = $batikLgtStatuses[$candKey] ?? ['status' => 'pending', 'existing_sta' => null, 'existing_std' => null];
                                    $gtHours = intdiv($cand['ground_minutes'], 60);
                                    $gtMins = str_pad((string) ($cand['ground_minutes'] % 60), 2, '0', STR_PAD_LEFT);
                                @endphp
                                <tr wire:key="batik-lgt-{{ md5($candKey) }}">
                                    <td><span class="mod-aircraft-name">{{ $cand['aircraft_registration'] }}</span></td>
                                    <td><strong>{{ $cand['station'] }}</strong></td>
                                    <td>{{ $cand['flight_in'] ?: '-' }}</td>
                                    <td>{{ $cand['sta_time'] }}</td>
                                    <td>{{ $cand['flight_out'] ?: '-' }}</td>
                                    <td>{{ $cand['std_time'] }}</td>
                                    <td><strong style="color:var(--cbm-blue);">{{ $gtHours }}j {{ $gtMins }}m</strong></td>
                                    <td>
                                        @if($statusInfo['status'] === 'synced')
                                            <span class="mod-badge-green" style="font-size:.7rem;">Tersinkron ke LGT</span>
                                        @elseif($statusInfo['status'] === 'draft_revision')
                                            <span class="mod-badge-info" style="font-size:.7rem;">Revisi Draft &middot; Sebelumnya {{ $statusInfo['existing_sta'] }} - {{ $statusInfo['existing_std'] }}</span>
                                        @elseif($statusInfo['status'] === 'protected_revision')
                                            <span class="mod-badge-warning" style="font-size:.7rem;">Revisi Jam &middot; Task Terjaga</span>
                                            <div style="font-size:.68rem;color:var(--cbm-text-muted);margin-top:.15rem;">LGT aktif {{ $statusInfo['existing_sta'] }} - {{ $statusInfo['existing_std'] }}</div>
                                        @else
                                            <span class="mod-badge-neutral" style="font-size:.7rem;">Belum di LGT</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="mod-empty" style="padding:1.5rem 1rem;">
                    <div class="mod-empty-title" style="font-size:.9rem;">Tidak ada turnaround Batik Air &ge; 1j 30m</div>
                    <div class="mod-empty-sub">Rotasi yang dipilih belum memiliki jadwal antar-flight Batik Air ID dengan durasi ground time minimal 90 menit.</div>
                </div>
            @endif
        </div>

        <div class="rot-layout" x-data="{
                current: {{ $selectedRotation?->id ?? $rotations->first()->id }},
                mode: '{{ ($selectedRotation ?? $rotations->first())->html_path ? 'excel' : 'pdf' }}',
                isMobile: window.innerWidth < 768,
                src(id) { return '{{ url('/rotations') }}/' + id + (this.mode === 'pdf' ? '/pdf' : '/view'); },
                pdfUrl(id, download = false) { return '{{ url('/rotations') }}/' + id + '/pdf' + (download ? '?download=1' : ''); },
                pick(id, hasHtml) { this.current = id; this.mode = hasHtml ? 'excel' : 'pdf'; $wire.selectRotation(id); },
                item(id) { return document.querySelector('.rot-item[data-id=\'' + id + '\']'); },
                title() { return this.item(this.current)?.dataset.title || 'Pratinjau'; },
                hasHtml() { return this.item(this.current)?.dataset.html === '1'; },
                fallback() { this.$nextTick(() => { if (!this.item(this.current)) { this.current = Number(document.querySelector('.rot-item')?.dataset.id) || null; } }); }
             }"
             x-effect="if ($wire.selectedRotationId && $wire.selectedRotationId !== current) { current = Number($wire.selectedRotationId); $nextTick(() => { mode = hasHtml() ? 'excel' : 'pdf'; }); }"
             @resize.window="isMobile = window.innerWidth < 768"
             @rotation-deleted.window="fallback()">
            <div>
                <div style="font-size:.72rem;font-weight:800;text-transform:uppercase;letter-spacing:.08em;color:var(--cbm-text-muted);margin:0 0 .5rem .25rem;">
                    Riwayat upload <span class="cbm-tab-count">{{ $total }}</span>
                </div>
                <div class="rot-list">
                    @foreach($rotations as $rotation)
                        <div class="rot-item" data-id="{{ $rotation->id }}" data-title="{{ $rotation->title }}" data-html="{{ $rotation->html_path ? '1' : '0' }}" :class="{ 'active': current === {{ $rotation->id }} }" wire:key="rot-{{ $rotation->id }}"
                             role="button" tabindex="0" @click="pick({{ $rotation->id }}, {{ $rotation->html_path ? 'true' : 'false' }})" @keydown.enter.prevent="pick({{ $rotation->id }}, {{ $rotation->html_path ? 'true' : 'false' }})">
                            <div class="rot-title">{{ $rotation->title }}</div>
                            <div class="rot-meta" style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;">
                                @php
                                    $histScopeClass = match ($rotation->scope ?? '') {
                                        \App\Services\Rotation\RotationLgtSyncService::SCOPE_BATIK_LGT => 'mod-badge-info',
                                        \App\Services\Rotation\RotationLgtSyncService::SCOPE_ALL_AOC => 'mod-badge-lavender',
                                        default => 'mod-badge-neutral',
                                    };
                                @endphp
                                <span class="{{ $histScopeClass }}" style="font-size:.64rem;padding:.08rem .42rem;">{{ $rotation->scope_label ?? 'Rotasi' }}</span>
                                <span>
                                    {{ $rotation->created_at->format('d M Y, H:i') }}
                                    @if($rotation->size_bytes) &middot; {{ number_format($rotation->size_bytes / 1048576, 1) }} MB @endif
                                </span>
                            </div>
                            <div class="rot-actions" @click.stop>
                                <a class="rot-act" href="{{ route('rotations.view', $rotation->id) }}" target="_blank" rel="noopener" title="Buka tampilan identik Excel di tab baru">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                                    Buka
                                </a>
                                <a class="rot-act" href="{{ route('rotations.pdf', ['rotation' => $rotation->id, 'download' => 1]) }}" title="Unduh versi PDF Landscape A3">
                                    PDF
                                </a>
                                <a class="rot-act" href="{{ route('rotations.download', $rotation->id) }}" title="Unduh file asli">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                                    Asli
                                </a>
                                <button type="button" class="rot-act danger" wire:click="deleteRotation({{ $rotation->id }})" wire:confirm="Hapus file rotasi &quot;{{ $rotation->title }}&quot; secara permanen?" title="Hapus">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                </button>
                            </div>
                        </div>
                    @endforeach
                    @if($total > $rotations->count())
                        <button type="button" class="mod-btn-outline" style="justify-content:center;" wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore">
                            <span wire:loading.remove wire:target="loadMore">Muat lebih banyak ({{ $total - $rotations->count() }})</span>
                            <span wire:loading wire:target="loadMore"><span class="cbm-spinner"></span> Memuat...</span>
                        </button>
                    @endif
                </div>
            </div>

            <div class="mod-card rot-viewer" wire:ignore.self>
                <div class="rot-viewer-bar">
                    <span style="font-size:.8125rem;font-weight:700;color:var(--cbm-text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" x-text="title()"></span>
                    <div class="rot-viewer-actions" style="display:flex;align-items:center;gap:.4rem;flex-shrink:0;">
                        <div style="display:inline-flex;gap:.15rem;background:var(--cbm-bg-subtle);padding:.15rem;border-radius:.45rem;border:1px solid var(--cbm-card-border);">
                            <button type="button" x-show="hasHtml()" @click="mode = 'excel'" :style="{ background: mode === 'excel' ? '#2563eb' : 'transparent', color: mode === 'excel' ? '#fff' : 'var(--cbm-text-muted)' }" style="border:0;border-radius:.32rem;padding:.25rem .6rem;font-size:.72rem;font-weight:700;cursor:pointer;touch-action:manipulation;">Tampilan Excel</button>
                            <button type="button" @click="mode = 'pdf'" :style="{ background: mode === 'pdf' ? '#dc2626' : 'transparent', color: mode === 'pdf' ? '#fff' : 'var(--cbm-text-muted)' }" style="border:0;border-radius:.32rem;padding:.25rem .6rem;font-size:.72rem;font-weight:700;cursor:pointer;touch-action:manipulation;">Tampilan PDF</button>
                        </div>
                        <a :href="current ? src(current) : '#'" target="_blank" rel="noopener" class="rot-act" style="flex:none;padding:.3rem .625rem;">Layar penuh</a>
                    </div>
                </div>
                <template x-if="current && (!isMobile || mode === 'excel')">
                    <iframe :src="src(current)" :key="current + '-' + mode" title="Pratinjau rotasi"></iframe>
                </template>
                <template x-if="current && isMobile && mode === 'pdf'">
                    <div class="rot-mobile-pdf-card">
                        <strong style="color:var(--cbm-text);font-size:.95rem;" x-text="title()"></strong>
                        <p style="margin:0;color:var(--cbm-text-muted);font-size:.8rem;max-width:22rem;line-height:1.45;">
                            Pratinjau PDF di dalam frame sering tampil kosong di browser HP. Gunakan tombol di bawah untuk membuka atau mengunduh PDF langsung.
                        </p>
                        <div style="display:flex;flex-direction:column;gap:.5rem;width:100%;max-width:18rem;margin-top:.25rem;">
                            <a :href="pdfUrl(current, false)" target="_blank" rel="noopener" class="mod-btn-primary" style="justify-content:center;width:100%;">Buka PDF (Layar Penuh)</a>
                            <a :href="pdfUrl(current, true)" class="mod-btn-outline" style="justify-content:center;width:100%;">Unduh PDF</a>
                            <button type="button" x-show="hasHtml()" @click="mode = 'excel'" class="mod-btn-outline" style="justify-content:center;width:100%;">Kembali ke Tampilan Excel</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    @else
        <div class="mod-card">
            <div class="mod-empty">
                <div class="mod-empty-title">Belum ada data rotasi pesawat</div>
                <div class="mod-empty-sub">Upload file Excel (.xls atau .xlsx) jadwal Aircraft Rotation di atas.</div>
            </div>
        </div>
    @endif

    <script>
        if (!window.rotationTracker) {
            window.rotationTracker = function(initialWorkDate) {
                return {
                    workDate: initialWorkDate || '',
                    simTime: '',
                    tick: Date.now(),
                    timer: null,
                    morphHandler: null,
                    init() {
                        if (this.timer) clearInterval(this.timer);
                        this.tick = Date.now();
                        this.timer = setInterval(() => { this.tick = Date.now(); }, 5000);
                        this.morphHandler = () => { this.tick = Date.now(); };
                        document.addEventListener('livewire:morphed', this.morphHandler);
                        window.addEventListener('rotation-tick-sync', this.morphHandler);
                    },
                    destroy() {
                        if (this.timer) { clearInterval(this.timer); this.timer = null; }
                        if (this.morphHandler) {
                            document.removeEventListener('livewire:morphed', this.morphHandler);
                            window.removeEventListener('rotation-tick-sync', this.morphHandler);
                            this.morphHandler = null;
                        }
                    },
                    fmtTz(ms, tz) {
                        try {
                            return new Intl.DateTimeFormat('en-GB', {
                                timeZone: tz,
                                hour: '2-digit',
                                minute: '2-digit',
                                hour12: false,
                            }).format(new Date(ms));
                        } catch (e) {
                            return '--:--';
                        }
                    },
                    wibDateStr(ms) {
                        try {
                            return new Intl.DateTimeFormat('en-CA', {
                                timeZone: 'Asia/Jakarta',
                                year: 'numeric',
                                month: '2-digit',
                                day: '2-digit',
                            }).format(new Date(ms));
                        } catch (e) {
                            return '';
                        }
                    },
                    nowMs() {
                        const realMs = this.tick;
                        if (this.simTime && /^\d{2}:\d{2}$/.test(this.simTime) && this.workDate) {
                            const parsed = Date.parse(this.workDate + 'T' + this.simTime + ':00+07:00');
                            if (!Number.isNaN(parsed)) return parsed;
                        }
                        if (!this.workDate || this.wibDateStr(realMs) === this.workDate) {
                            return realMs;
                        }
                        try {
                            const hms = new Intl.DateTimeFormat('en-GB', {
                                timeZone: 'Asia/Jakarta',
                                hour: '2-digit',
                                minute: '2-digit',
                                second: '2-digit',
                                hour12: false,
                            }).format(new Date(realMs));
                            const mapped = Date.parse(this.workDate + 'T' + hms + '+07:00');
                            return Number.isNaN(mapped) ? realMs : mapped;
                        } catch (e) {
                            return realMs;
                        }
                    },
                    clockSummary() {
                        const ms = this.nowMs();
                        return 'WIB ' + this.fmtTz(ms, 'Asia/Jakarta')
                            + ' · WITA ' + this.fmtTz(ms, 'Asia/Makassar')
                            + ' · WIT ' + this.fmtTz(ms, 'Asia/Jayapura');
                    },
                    modeLabel() {
                        if (this.simTime) return 'Simulasi Manual';
                        return (!this.workDate || this.wibDateStr(this.tick) === this.workDate)
                            ? 'Live Real-Time'
                            : 'Pratinjau Jam Sekarang';
                    },
                    flightPct(depTs, arrTs) {
                        if (!depTs || !arrTs || arrTs <= depTs) return -1;
                        const t = this.nowMs();
                        const d = depTs * 1000;
                        const a = arrTs * 1000;
                        if (t < d) return -1;
                        if (t > a) return 101;
                        const raw = ((t - d) / (a - d)) * 100;
                        return Math.max(4, Math.min(96, Math.round(raw * 10) / 10));
                    },
                    barWidth(depTs, arrTs) {
                        const pct = this.flightPct(depTs, arrTs);
                        if (pct < 0) return 0;
                        if (pct > 100) return 100;
                        return pct;
                    },
                    isInFlight(depTs, arrTs) {
                        const pct = this.flightPct(depTs, arrTs);
                        return pct >= 0 && pct <= 100;
                    },
                    isOnGround(startTs, endTs) {
                        if (!startTs || !endTs || endTs <= startTs) return false;
                        const t = this.nowMs();
                        return t >= startTs * 1000 && t < endTs * 1000;
                    },
                    legStatusText(depTs, arrTs) {
                        const pct = this.flightPct(depTs, arrTs);
                        if (pct < 0) return 'Dijadwalkan';
                        if (pct > 100) return 'Mendarat';
                        return 'Terbang ' + Math.round(pct) + '%';
                    },
                    aircraftLiveState(legs) {
                        if (!Array.isArray(legs) || legs.length === 0) {
                            return { tone: 'neutral', text: 'Dijadwalkan' };
                        }
                        for (let i = 0; i < legs.length; i++) {
                            const l = legs[i];
                            if (this.isInFlight(l.dep_ts, l.arr_ts)) {
                                const p = Math.round(this.flightPct(l.dep_ts, l.arr_ts));
                                return { tone: 'info', text: 'Terbang · ' + l.origin + ' → ' + l.destination + ' · ' + p + '%' };
                            }
                            if (this.isOnGround(l.next_ground_start_ts, l.next_ground_end_ts)) {
                                return { tone: 'warning', text: 'On Ground · ' + l.next_ground_station + ' · ' + (l.next_ground_label || '-') };
                            }
                        }
                        const t = this.nowMs();
                        const firstDep = legs[0] && legs[0].dep_ts ? legs[0].dep_ts * 1000 : null;
                        if (firstDep && t < firstDep) {
                            return { tone: 'neutral', text: 'Dijadwalkan · ETD ' + (legs[0].etd || '-') };
                        }
                        return { tone: 'green', text: 'Rute Selesai' };
                    },
                    statusBadgeClass(tone) {
                        if (tone === 'info') return 'mod-badge-info';
                        if (tone === 'warning') return 'mod-badge-warning';
                        if (tone === 'green') return 'mod-badge-green';
                        return 'mod-badge-neutral';
                    }
                };
            };
        }

        if (!window.ensureCbmLeaflet) {
            window._cbmLeafletQueue = [];
            window._cbmLeafletLoading = false;
            window.ensureCbmLeaflet = function(cb) {
                const cssEl = document.getElementById('cbm-leaflet-css');
                const cssReady = !!(cssEl && cssEl.sheet);
                const jsReady = !!(window.L && typeof window.L.map === 'function');
                if (cssReady && jsReady) {
                    cb(window.L);
                    return;
                }
                window._cbmLeafletQueue.push(cb);
                if (window._cbmLeafletLoading) return;
                window._cbmLeafletLoading = true;

                let waitCss = !cssReady;
                let waitJs = !jsReady;
                const finish = () => {
                    if (waitCss || waitJs) return;
                    if (!(window.L && typeof window.L.map === 'function')) return;
                    window._cbmLeafletLoading = false;
                    const q = window._cbmLeafletQueue.splice(0);
                    q.forEach((fn) => fn(window.L));
                };

                if (waitCss) {
                    const link = cssEl || document.createElement('link');
                    if (!cssEl) {
                        link.id = 'cbm-leaflet-css';
                        link.rel = 'stylesheet';
                        link.href = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css';
                    }
                    const onCssDone = () => { waitCss = false; finish(); };
                    link.addEventListener('load', onCssDone, { once: true });
                    link.addEventListener('error', onCssDone, { once: true });
                    if (!cssEl) document.head.appendChild(link);
                }

                if (waitJs) {
                    const existingJs = document.getElementById('cbm-leaflet-js');
                    const script = existingJs || document.createElement('script');
                    if (!existingJs) {
                        script.id = 'cbm-leaflet-js';
                        script.src = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js';
                        script.async = true;
                    }
                    const onJsDone = () => { waitJs = false; finish(); };
                    script.addEventListener('load', onJsDone, { once: true });
                    script.addEventListener('error', () => {
                        window._cbmLeafletLoading = false;
                        window._cbmLeafletQueue = [];
                    }, { once: true });
                    if (!existingJs) document.head.appendChild(script);
                }

                finish();
            };
        }

        if (!window.cbmPlaneDivIcon) {
            window.cbmPlaneDivIcon = function(L, headingDeg, status, isActive, altBand, labelText) {
                let color = '#3F5FE0';
                if (isActive) {
                    color = '#D2FC59';
                } else if (status === 'on_ground' || altBand === 'ground') {
                    color = '#f59e0b';
                } else if (altBand === 'low') {
                    color = '#38bdf8';
                } else if (altBand === 'high') {
                    color = '#a78bfa';
                }
                const stroke = (status === 'on_ground' || isActive) ? '#17161B' : '#ffffff';
                const sz = isActive ? 38 : 26;
                const rot = Number(headingDeg || 0);
                const svg = '<svg viewBox="0 0 24 24" width="' + (isActive ? 28 : 20) + '" height="' + (isActive ? 28 : 20) + '" style="transform:rotate(' + rot + 'deg);display:block;" fill="' + color + '" stroke="' + stroke + '" stroke-width="1.2">'
                    + '<path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 00-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>';
                const lblHtml = labelText ? '<span class="cbm-plane-reg-lbl">' + labelText + '</span>' : '';
                return L.divIcon({
                    className: 'cbm-plane-icon',
                    html: '<div class="cbm-plane-wrap ' + (isActive ? 'is-active' : '') + '" style="position:relative;">' + svg + lblHtml + '</div>',
                    iconSize: [sz, sz],
                    iconAnchor: [sz / 2, sz / 2]
                });
            };
        }

        if (!window.cbmGreatCirclePoints) {
            window.cbmGreatCirclePoints = function(a, b, steps) {
                const n = steps || 32;
                const toRad = (d) => d * Math.PI / 180;
                const toDeg = (r) => r * 180 / Math.PI;
                const lat1 = toRad(a[0]), lon1 = toRad(a[1]);
                const lat2 = toRad(b[0]), lon2 = toRad(b[1]);
                const sinD = Math.sin(Math.sqrt(
                    Math.pow(Math.sin((lat2 - lat1) / 2), 2) +
                    Math.cos(lat1) * Math.cos(lat2) * Math.pow(Math.sin((lon2 - lon1) / 2), 2)
                ));
                const d = 2 * Math.asin(Math.min(1, sinD));
                if (!d || d < 0.0005) return [a, b];
                const pts = [];
                for (let i = 0; i <= n; i++) {
                    const f = i / n;
                    const A = Math.sin((1 - f) * d) / Math.sin(d);
                    const B = Math.sin(f * d) / Math.sin(d);
                    const x = A * Math.cos(lat1) * Math.cos(lon1) + B * Math.cos(lat2) * Math.cos(lon2);
                    const y = A * Math.cos(lat1) * Math.sin(lon1) + B * Math.cos(lat2) * Math.sin(lon2);
                    const z = A * Math.sin(lat1) + B * Math.sin(lat2);
                    const lat = toDeg(Math.atan2(z, Math.sqrt(x * x + y * y)));
                    const lon = toDeg(Math.atan2(y, x));
                    pts.push([lat, lon]);
                }
                return pts;
            };
        }

        if (!window.cbmFlightRadar) {
            window.cbmFlightRadar = function() {
                // Keep Leaflet instances outside Alpine's reactive Proxy to prevent desktop zoom/pan/click bugs
                const state = {
                    map: null,
                    tileLayer: null,
                    refLayer: null,
                    airportLayer: null,
                    aircraftLayer: null,
                    routeLayer: null,
                    observer: null,
                    resizeObserver: null,
                    eventHandler: null,
                    airports: [],
                    active: null,
                    zone: null,
                    trail: [],
                    stationFocus: '',
                    wire: null,
                    style: document.documentElement.classList.contains('cbm-light') ? 'street' : 'dark',
                    showLabels: false,
                    userPickedStyle: false,
                };

                const parseJson = (raw, fallback) => {
                    if (!raw) return fallback;
                    try { return JSON.parse(raw); } catch (e) { return fallback; }
                };
                const isLightMode = () => document.documentElement.classList.contains('cbm-light');
                const tileUrlFor = (mode) => {
                    if (mode === 'satellite') {
                        return 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
                    }
                    if (mode === 'street') {
                        return 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}';
                    }
                    return 'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Base/MapServer/tile/{z}/{y}/{x}';
                };

                const escHtml = (val) => String(val ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');

                const formatTooltip = (ac) => {
                    const head = escHtml((ac.registration || ac.flight_number || '-') + (ac.flight_number && ac.registration ? ' · ' + ac.flight_number : '') + (ac.aircraft_type ? ' (' + ac.aircraft_type + ')' : ''));
                    const parts = [];
                    if (ac.status === 'on_ground') {
                        parts.push('On Ground');
                    } else if (ac.flight_level) {
                        parts.push(escHtml(ac.flight_level));
                    } else if (ac.altitude_ft != null) {
                        parts.push(Number(ac.altitude_ft).toLocaleString() + ' ft');
                    }
                    if (ac.ground_speed_kt != null) parts.push(ac.ground_speed_kt + ' kt');
                    if (ac.vertical_rate_fpm != null) {
                        const vr = Number(ac.vertical_rate_fpm);
                        parts.push((vr > 150 ? '↗ +' : (vr < -150 ? '↘ ' : '→ ')) + vr + ' fpm');
                    }
                    const near = ac.nearest_code ? ('Near ' + escHtml(ac.nearest_code) + (ac.nearest_km != null ? ' (' + ac.nearest_km + ' km)' : '')) : (ac.nearest_airport && ac.nearest_airport.code ? ('Near ' + escHtml(ac.nearest_airport.code)) : '');
                    if (near) parts.push(near);
                    return '<div style="font-size:11px;line-height:1.3;"><strong>' + head + '</strong>' + (parts.length ? '<br><span style="opacity:.85;">' + parts.join(' · ') + '</span>' : '') + '</div>';
                };

                const syncThemeTiles = (L) => {
                    if (!state.map) return;
                    if (state.tileLayer) {
                        state.tileLayer.setUrl(tileUrlFor(state.style));
                    }
                    if (state.style === 'dark') {
                        if (!state.refLayer) {
                            state.refLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Reference/MapServer/tile/{z}/{y}/{x}', { maxZoom: 16 });
                        }
                        if (!state.map.hasLayer(state.refLayer)) {
                            state.refLayer.addTo(state.map);
                        }
                    } else if (state.refLayer && state.map.hasLayer(state.refLayer)) {
                        state.map.removeLayer(state.refLayer);
                    }
                };

                const renderAirports = (L) => {
                    if (!state.airportLayer) return;
                    state.airportLayer.clearLayers();
                    state.airports.forEach((ap) => {
                        const isFocused = state.stationFocus && state.stationFocus === ap.code;
                        const pin = L.circleMarker([ap.lat, ap.lon], {
                            radius: isFocused ? 6 : 3.8,
                            color: isFocused ? '#D2FC59' : '#3F5FE0',
                            fillColor: isFocused ? '#D2FC59' : '#3F5FE0',
                            fillOpacity: isFocused ? 0.95 : 0.85,
                            weight: isFocused ? 2 : 1
                        });
                        pin.bindTooltip('<span class="cbm-airport-label">' + escHtml(ap.code) + '</span>', { permanent: true, direction: 'top', offset: [0, -4], className: 'cbm-airport-tooltip' });
                        pin.on('click', () => {
                            if (state.wire) state.wire.focusRadarAirport(ap.code);
                        });
                        pin.addTo(state.airportLayer);
                    });
                };

                const renderLayers = (L, shouldPan) => {
                    if (!state.map || !state.aircraftLayer || !state.routeLayer) return;
                    state.aircraftLayer.clearLayers();
                    state.routeLayer.clearLayers();

                    const bounds = [];

                    if (state.zone && Array.isArray(state.zone.aircraft)) {
                        state.zone.aircraft.forEach((ac) => {
                            if (ac.lat == null || ac.lon == null) return;
                            const isSel = state.active && state.active.registration && ac.registration === state.active.registration;
                            const lblText = state.showLabels ? escHtml(ac.registration || ac.flight_number || '') : '';
                            const marker = L.marker([ac.lat, ac.lon], {
                                icon: window.cbmPlaneDivIcon(L, ac.heading_deg, ac.status, isSel, ac.altitude_band, lblText)
                            });
                            marker.bindTooltip(formatTooltip(ac), { direction: 'top', offset: [0, -10] });
                            marker.on('click', () => {
                                const id = ac.identifier || ac.registration || ac.callsign;
                                if (id && state.wire) state.wire.selectRadarAircraft(id);
                            });
                            marker.addTo(state.aircraftLayer);
                        });
                        if (shouldPan && !state.active && state.zone.center) {
                            state.map.setView([state.zone.center.lat, state.zone.center.lon], state.zone.center.zoom || 6, { animate: true });
                        }
                    }

                    if (Array.isArray(state.trail) && state.trail.length >= 2) {
                        const trailPts = state.trail.filter((p) => p && p.lat != null && p.lon != null).map((p) => [p.lat, p.lon]);
                        if (trailPts.length >= 2) {
                            L.polyline(trailPts, { color: '#D2FC59', weight: 2.5, opacity: 0.9 }).addTo(state.routeLayer);
                        }
                    }

                    if (state.active && state.active.lat != null && state.active.lon != null) {
                        const pt = [state.active.lat, state.active.lon];
                        bounds.push(pt);
                        if (state.active.origin_coords) {
                            const oPt = [state.active.origin_coords.lat, state.active.origin_coords.lon];
                            bounds.push(oPt);
                            const flownArc = window.cbmGreatCirclePoints(oPt, pt, 28);
                            L.polyline(flownArc, { color: '#3F5FE0', weight: 2.5, opacity: 0.95 }).addTo(state.routeLayer);
                            L.circleMarker(oPt, { radius: 5, color: '#10B981', fillColor: '#10B981', fillOpacity: 1, weight: 2 }).bindTooltip(escHtml(state.active.origin || 'ORG')).addTo(state.routeLayer);
                        }
                        if (state.active.destination_coords) {
                            const dPt = [state.active.destination_coords.lat, state.active.destination_coords.lon];
                            bounds.push(dPt);
                            const remArc = window.cbmGreatCirclePoints(pt, dPt, 28);
                            L.polyline(remArc, { color: '#94A3B8', weight: 2, dashArray: '6, 6', opacity: 0.85 }).addTo(state.routeLayer);
                            L.circleMarker(dPt, { radius: 5, color: '#F59E0B', fillColor: '#F59E0B', fillOpacity: 1, weight: 2 }).bindTooltip(escHtml(state.active.destination || 'DST')).addTo(state.routeLayer);
                        }
                        const activeLbl = state.showLabels ? escHtml(state.active.registration || state.active.flight_number || '') : '';
                        L.marker(pt, {
                            icon: window.cbmPlaneDivIcon(L, state.active.heading_deg, state.active.status, true, state.active.altitude_band, activeLbl),
                            zIndexOffset: 1000
                        })
                            .bindTooltip(formatTooltip(state.active), { direction: 'top', offset: [0, -14] })
                            .addTo(state.aircraftLayer);

                        if (shouldPan) {
                            if (bounds.length >= 2) {
                                state.map.fitBounds(bounds, { padding: [38, 38], maxZoom: 9 });
                            } else {
                                state.map.setView(pt, 8, { animate: true });
                            }
                        }
                    }

                    renderAirports(L);
                };

                const mountMap = (L) => {
                    const el = document.getElementById('cbmFlightRadarMap');
                    if (!el) return;
                    if (state.map) {
                        state.map.remove();
                        state.map = null;
                    }
                    if (el._leaflet_id) {
                        delete el._leaflet_id;
                        el.innerHTML = '';
                    }

                    state.map = L.map(el, { zoomControl: true, attributionControl: false }).setView([-2.5, 114.5], 5);
                    state.tileLayer = L.tileLayer(tileUrlFor(state.style), { maxZoom: 16 }).addTo(state.map);
                    state.refLayer = null;
                    syncThemeTiles(L);
                    state.airportLayer = L.layerGroup().addTo(state.map);
                    state.routeLayer = L.layerGroup().addTo(state.map);
                    state.aircraftLayer = L.layerGroup().addTo(state.map);

                    renderAirports(L);

                    state.observer = new MutationObserver(() => {
                        if (!state.userPickedStyle) {
                            state.style = isLightMode() ? 'street' : 'dark';
                            syncThemeTiles(L);
                        }
                    });
                    state.observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

                    if (typeof ResizeObserver === 'function') {
                        state.resizeObserver = new ResizeObserver(() => {
                            if (state.map) state.map.invalidateSize({ animate: false });
                        });
                        state.resizeObserver.observe(el);
                    }

                    setTimeout(() => { if (state.map) state.map.invalidateSize({ animate: false }); }, 150);
                    setTimeout(() => { if (state.map) state.map.invalidateSize({ animate: false }); }, 420);
                    renderLayers(L, false);
                };

                return {
                    mapStyle: document.documentElement.classList.contains('cbm-light') ? 'street' : 'dark',
                    showLabels: false,
                    expanded: false,
                    setMapStyle(mode) {
                        this.mapStyle = mode;
                        state.style = mode;
                        state.userPickedStyle = true;
                        window.ensureCbmLeaflet((L) => syncThemeTiles(L));
                    },
                    toggleLabels() {
                        this.showLabels = !this.showLabels;
                        state.showLabels = this.showLabels;
                        window.ensureCbmLeaflet((L) => renderLayers(L, false));
                    },
                    resetView() {
                        if (state.map) state.map.setView([-2.5, 114.5], 5, { animate: true });
                    },
                    toggleExpand() {
                        this.expanded = !this.expanded;
                        setTimeout(() => { if (state.map) state.map.invalidateSize({ animate: false }); }, 220);
                    },
                    init() {
                        state.wire = this.$wire;
                        state.airports = parseJson(this.$el.dataset.airports, []);
                        state.active = parseJson(this.$el.dataset.active, null);
                        state.zone = parseJson(this.$el.dataset.zone, null);
                        state.trail = parseJson(this.$el.dataset.trail, []);
                        state.stationFocus = this.$el.dataset.stationFocus || '';

                        state.eventHandler = (e) => {
                            const p = e.detail && e.detail.payload ? e.detail.payload : (e.detail || {});
                            state.active = p.active || null;
                            state.zone = p.zone || null;
                            state.trail = Array.isArray(p.trail) ? p.trail : [];
                            state.stationFocus = p.station_focus || '';
                            window.ensureCbmLeaflet((L) => renderLayers(L, true));
                        };
                        window.addEventListener('radar-map-updated', state.eventHandler);

                        window.ensureCbmLeaflet((L) => {
                            this.$nextTick(() => mountMap(L));
                        });
                    },
                    destroy() {
                        if (state.eventHandler) {
                            window.removeEventListener('radar-map-updated', state.eventHandler);
                            state.eventHandler = null;
                        }
                        if (state.observer) {
                            state.observer.disconnect();
                            state.observer = null;
                        }
                        if (state.resizeObserver) {
                            state.resizeObserver.disconnect();
                            state.resizeObserver = null;
                        }
                        if (state.map) {
                            state.map.remove();
                            state.map = null;
                        }
                    }
                };
            };
        }
    </script>
</div>
