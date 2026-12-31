<div
    class="cbm-page-container"
    x-data
    x-on:la-scroll-to-table.window="$nextTick(() => { const el = document.getElementById('la-attendance-table-section'); if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' }); })"
>
    <style>
        .la-summary { display:grid; grid-template-columns:repeat(auto-fit, minmax(112px, 1fr)); gap:.6rem; margin-bottom:1rem; }
        .la-stat { background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:.95rem; padding:.8rem .95rem; color:var(--cbm-text); }
        .la-stat-label { font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:var(--cbm-text-muted); }
        .la-stat-val { font-size:1.35rem; font-weight:900; margin-top:.15rem; color:var(--cbm-text); }
        .la-stat-blue { background:var(--cbm-status-info-bg); border-color:rgba(59,130,246,.28); color:var(--cbm-status-info-text); }
        .la-stat-blue .la-stat-label, .la-stat-blue .la-stat-val { color:var(--cbm-status-info-text); }
        .la-stat-lime { background:var(--cbm-status-success-bg); border-color:rgba(16,185,129,.28); color:var(--cbm-status-success-text); }
        .la-stat-lime .la-stat-label, .la-stat-lime .la-stat-val { color:var(--cbm-status-success-text); }
        .la-stat-navy { background:var(--cbm-status-danger-bg); border-color:rgba(239,68,68,.28); color:var(--cbm-status-danger-text); }
        .la-stat-navy .la-stat-label, .la-stat-navy .la-stat-val { color:var(--cbm-status-danger-text); }
        .la-stat-porcelain { background:var(--cbm-status-warning-bg); border-color:rgba(245,158,11,.28); color:var(--cbm-status-warning-text); }
        .la-stat-porcelain .la-stat-label, .la-stat-porcelain .la-stat-val { color:var(--cbm-status-warning-text); }
        .la-toolbar { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.65rem; padding:.85rem 1rem; border-radius:.9rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); margin-bottom:1rem; scroll-margin-top:4.5rem; }
        .la-filter-group { display:flex; flex-wrap:wrap; align-items:center; gap:.5rem; }
        .la-pill { border:1px solid var(--cbm-card-border); background:var(--cbm-card-bg-subtle, var(--cbm-card-bg)); color:var(--cbm-text-muted); border-radius:999px; padding:.34rem .78rem; font-size:.78rem; font-weight:700; cursor:pointer; transition:all .15s; white-space:nowrap; }
        .la-pill:hover { color:var(--cbm-text); border-color:var(--cbm-blue, #365CF5); }
        .la-pill.on { background:var(--cbm-primary); color:var(--cbm-primary-text); border-color:var(--cbm-primary); font-weight:800; }
        .cbm-light .la-pill.on { background:var(--cbm-primary); color:var(--cbm-primary-text); border-color:var(--cbm-primary); }

        .la-radios { display:flex; flex-wrap:wrap; gap:.35rem; align-items:center; }
        .la-radio { position:relative; display:inline-flex; align-items:center; justify-content:center; min-width:3rem; padding:.32rem .62rem; border-radius:.55rem; border:1.5px solid var(--cbm-card-border); background:var(--cbm-card-bg-subtle, var(--cbm-input-bg)); color:var(--cbm-text-muted); font-family:inherit; font-size:.76rem; font-weight:800; line-height:1.2; cursor:pointer; transition:all .14s; user-select:none; }
        .la-radio input { position:absolute; opacity:0; width:1px; height:1px; pointer-events:none; }
        .la-radio:hover { border-color:var(--cbm-blue); color:var(--cbm-text); }
        .la-radio.is-active-H { background:var(--cbm-status-success-bg); border-color:var(--cbm-status-success); color:var(--cbm-status-success-text); }
        .la-radio.is-active-S { background:var(--cbm-status-warning-bg); border-color:var(--cbm-status-warning); color:var(--cbm-status-warning-text); }
        .la-radio.is-active-SPD { background:var(--cbm-status-info-bg); border-color:var(--cbm-blue); color:var(--cbm-status-info-text); }
        .la-radio.is-active-ASM { background:var(--cbm-lavender-surface); border-color:var(--cbm-lavender-border); color:var(--cbm-lavender-text); }
        .la-radio.is-active-C { background:var(--cbm-status-danger-bg); border-color:var(--cbm-status-danger); color:var(--cbm-status-danger-text); }
        .la-radio-clear { min-width:2rem; padding:.32rem .48rem; color:var(--cbm-text-muted); background:transparent; }
        .la-radio-clear:hover { border-color:var(--cbm-status-danger); color:var(--cbm-status-danger-text); background:var(--cbm-status-danger-bg); }
        .la-uncheck-all-btn { display:inline-flex; align-items:center; justify-content:center; gap:.35rem; padding:.45rem .85rem; border-radius:.65rem; font-size:.78rem; font-weight:700; background:var(--cbm-status-danger-bg); color:var(--cbm-status-danger-text); border:1px solid rgba(248, 113, 113, .35); cursor:pointer; transition:filter .14s ease, border-color .14s ease; white-space:nowrap; }
        .la-uncheck-all-btn:hover { filter:brightness(1.06); border-color:var(--cbm-status-danger); }
        .la-uncheck-all-btn:disabled { opacity:.6; cursor:not-allowed; }
        .la-mcard-uncheck { padding:.2rem .55rem; border-radius:999px; font-size:.7rem; font-weight:700; background:var(--cbm-status-danger-bg); color:var(--cbm-status-danger-text); border:1px solid rgba(248, 113, 113, .35); cursor:pointer; white-space:nowrap; }
        .la-mcard-uncheck:hover { border-color:var(--cbm-status-danger); }

        .la-shift-badge { display:inline-flex; align-items:center; gap:.3rem; padding:.18rem .52rem; border-radius:999px; font-size:.7rem; font-weight:800; }
        .la-shift-PAGI { background:var(--cbm-status-warning-bg); color:var(--cbm-status-warning-text); }
        .la-shift-SIANG { background:var(--cbm-status-info-bg); color:var(--cbm-status-info-text); }
        .la-shift-MALAM { background:var(--cbm-lavender-surface); color:var(--cbm-lavender-text); }
        .la-unit-badge { display:inline-block; padding:.14rem .48rem; border-radius:.4rem; font-size:.69rem; font-weight:800; letter-spacing:.03em; background:var(--cbm-bg-subtle, rgba(148,163,184,.16)); color:var(--cbm-text); }

        .la-mobile-cards { display:none; }
        .la-compliance { background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:.9rem; margin-bottom:1rem; overflow:hidden; }
        .la-compliance summary { list-style:none; cursor:pointer; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.5rem; padding:.72rem 1rem; font-size:.82rem; font-weight:800; color:var(--cbm-text); }
        .la-compliance summary::-webkit-details-marker { display:none; }
        .la-comp-badge { display:inline-flex; align-items:center; gap:.25rem; padding:.16rem .56rem; border-radius:999px; font-size:.69rem; font-weight:800; white-space:nowrap; }
        .la-comp-success { background:var(--cbm-status-success-bg, rgba(16,185,129,.16)); color:var(--cbm-status-success-text, #065f46); }
        .la-comp-warning { background:var(--cbm-status-warning-bg, rgba(245,158,11,.16)); color:var(--cbm-status-warning-text, #92400e); }
        .la-comp-danger { background:var(--cbm-status-danger-bg, rgba(239,68,68,.16)); color:var(--cbm-status-danger-text, #991b1b); }
        .la-comp-row { cursor:pointer; transition:background .12s; }
        .la-comp-row:hover { background:var(--cbm-nav-hover, rgba(148,163,184,.08)); }
        .la-comp-row.is-selected { background:var(--cbm-status-info-bg, rgba(59,130,246,.12)); }
        .la-comp-bar { width:72px; height:6px; border-radius:999px; background:var(--cbm-card-border); overflow:hidden; display:inline-block; vertical-align:middle; margin-right:.4rem; }
        .la-comp-bar > span { display:block; height:100%; border-radius:999px; }

        .la-sta-panel { background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:.9rem; padding:1rem 1.15rem; margin-bottom:1rem; }
        .la-sta-head { display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:.75rem; margin-bottom:.85rem; }
        .la-sta-title { font-weight:800; font-size:.94rem; color:var(--cbm-text); display:flex; align-items:center; gap:.45rem; flex-wrap:wrap; }
        .la-sta-sub { font-size:.75rem; color:var(--cbm-text-muted); margin-top:.18rem; }
        .la-sta-filters { display:flex; align-items:center; gap:.42rem; flex-wrap:wrap; }
        .la-sta-filter-btn { display:inline-flex; align-items:center; gap:.35rem; border:1px solid var(--cbm-card-border); background:transparent; color:var(--cbm-text); border-radius:999px; padding:.28rem .72rem; font-size:.74rem; font-weight:700; cursor:pointer; transition:all .14s ease; white-space:nowrap; }
        .la-sta-filter-btn:hover { border-color:var(--cbm-blue, #365CF5); }
        .la-sta-filter-btn.is-active-all { border-color:var(--cbm-primary); background:var(--cbm-primary); color:var(--cbm-primary-text); }
        .la-sta-filter-btn.is-active-complete,
        .la-sta-filter-btn.is-active-reported { border-color:var(--cbm-status-success); background:var(--cbm-status-success-bg); color:var(--cbm-status-success-text); }
        .la-sta-filter-btn.is-active-partial { border-color:var(--cbm-status-warning); background:var(--cbm-status-warning-bg); color:var(--cbm-status-warning-text); }
        .la-sta-filter-btn.is-active-missing { border-color:var(--cbm-status-danger); background:var(--cbm-status-danger-bg); color:var(--cbm-status-danger-text); }
        .la-sta-dot-sm { width:.54rem; height:.54rem; border-radius:999px; display:inline-block; flex-shrink:0; }
        .la-dot-complete { background:#10b981; }
        .la-dot-partial { background:#f59e0b; }
        .la-dot-missing { background:#ef4444; }
        .la-dot-no_roster { background:var(--cbm-text-disabled, #6E7596); }
        .la-sta-legend { display:flex; flex-wrap:wrap; align-items:center; gap:.4rem .9rem; margin-top:.32rem; font-size:.73rem; color:var(--cbm-text-muted); }
        .la-sta-legend-item { display:inline-flex; align-items:center; gap:.32rem; font-weight:600; }
        .la-sta-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(190px, 1fr)); gap:.65rem; }
        .la-sta-chip {
            border-radius:.75rem;
            padding:.68rem .78rem;
            text-align:left;
            cursor:pointer;
            display:flex;
            flex-direction:column;
            gap:.42rem;
            background:var(--cbm-card-bg);
            border:1px solid var(--cbm-card-border);
            color:var(--cbm-text);
            box-shadow:none;
            font-family:inherit;
            will-change:transform;
            transition:transform .2s cubic-bezier(.16,1,.3,1), border-color .2s ease, box-shadow .22s ease, background-color .2s ease;
        }
        .la-sta-chip:hover {
            transform:translateY(-4px) scale(1.015);
            border-color:var(--cbm-blue);
            background:var(--cbm-card-bg-elevated, #252943);
            box-shadow:0 14px 28px -10px rgba(0,0,0,.5), 0 0 0 1px var(--cbm-blue-glow);
        }
        .cbm-light .la-sta-chip:hover {
            background:var(--cbm-card-bg);
            border-color:var(--cbm-blue);
            box-shadow:0 14px 26px -10px rgba(37,41,67,.2), 0 4px 10px -4px rgba(46,75,224,.15);
        }
        .la-sta-chip:focus-visible { outline:2px solid var(--cbm-blue); outline-offset:2px; }
        .la-sta-chip:active { transform:translateY(-1px) scale(.995); }
        .la-sta-chip.is-selected { box-shadow:0 0 0 2px var(--cbm-blue); border-color:var(--cbm-blue); }
        .la-sta-chip-top { display:flex; align-items:center; justify-content:space-between; gap:.35rem; width:100%; }
        .la-sta-code { display:inline-flex; align-items:center; gap:.4rem; font-family:'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif; font-weight:800; font-size:.9rem; color:var(--cbm-text); }
        .la-sta-dot { width:.6rem; height:.6rem; border-radius:999px; display:inline-block; flex-shrink:0; }
        .la-sta-mp { font-size:.7rem; font-weight:700; color:var(--cbm-text-muted); white-space:nowrap; }
        .la-sta-units { display:flex; flex-wrap:wrap; gap:.3rem; }
        .la-sta-unit-pill { display:inline-flex; align-items:center; gap:.3rem; padding:.14rem .46rem; border-radius:999px; font-size:.69rem; font-weight:700; color:var(--cbm-text); background:var(--cbm-card-bg-subtle); border:1px solid var(--cbm-card-border); }
        .la-sta-status { font-size:.72rem; font-weight:600; line-height:1.3; color:var(--cbm-text-sub); }
        .la-sta-empty { padding:.95rem; text-align:center; color:var(--cbm-text-muted); font-size:.81rem; border:1px dashed var(--cbm-card-border); border-radius:.55rem; }

        .la-sd-alert { padding:.7rem .9rem; border-radius:.75rem; background:var(--cbm-status-warning-bg); border:1px solid var(--cbm-status-warning); color:var(--cbm-status-warning-text); font-size:.8rem; line-height:1.45; }
        .la-sd-ok { padding:.7rem .9rem; border-radius:.75rem; background:var(--cbm-status-success-bg); border:1px solid var(--cbm-status-success); color:var(--cbm-status-success-text); font-size:.8rem; font-weight:700; }
        .la-sd-badge { display:inline-flex; align-items:center; gap:.3rem; padding:.16rem .56rem; border-radius:999px; font-size:.7rem; font-weight:800; white-space:nowrap; }
        .la-sd-badge-complete { background:var(--cbm-status-success-bg); color:var(--cbm-status-success-text); }
        .la-sd-badge-partial { background:var(--cbm-status-warning-bg); color:var(--cbm-status-warning-text); }
        .la-sd-badge-missing { background:var(--cbm-status-danger-bg); color:var(--cbm-status-danger-text); }
        .la-sd-badge-no_roster { background:var(--cbm-status-neutral-bg); color:var(--cbm-status-neutral-text); }
        .la-sd-table-scroll { max-height:46vh; overflow-y:auto; border:1px solid var(--cbm-card-border); border-radius:.7rem; }
        .la-sd-table-scroll thead th { position:sticky; top:0; z-index:2; background:var(--cbm-card-bg-elevated, #252943); border-bottom:1px solid var(--cbm-card-border); }
        .cbm-light .la-sd-table-scroll thead th { background:var(--cbm-card-bg-subtle); }

        .la-export-btn { background:var(--cbm-card-bg); color:var(--cbm-text); border:1px solid var(--cbm-card-border); border-radius:.65rem; padding:.48rem .9rem; font-size:.8rem; font-weight:700; cursor:pointer; transition:filter .15s, transform .14s; white-space:nowrap; }
        .la-export-btn:hover { filter:brightness(1.06); }
        .la-export-btn:disabled { opacity:.6; cursor:not-allowed; }
        .la-wa-btn { display:inline-flex; align-items:center; justify-content:center; gap:.38rem; color:#FFFFFF; border-color:transparent; background:#16a34a; padding:.48rem .9rem; border-radius:.65rem; font-size:.8rem; font-weight:700; cursor:pointer; white-space:nowrap; }
        .la-wa-btn:hover { filter:brightness(1.06); color:#FFFFFF; border-color:transparent; }
        .la-mobile-sticky-bar { display:none; }
        .la-loading-overlay { position:relative; }
        .la-loading-bar { position:absolute; inset:0; z-index:20; display:flex; align-items:center; justify-content:center; gap:.55rem; background:rgba(15,23,42,.38); backdrop-filter:blur(2px); font-size:.82rem; font-weight:700; color:#fff; }
        .cbm-light .la-loading-bar { background:rgba(255,255,255,.76); color:#1E2238; }
        .la-card-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.6rem .9rem; padding:.72rem 1rem; border-bottom:1px solid var(--cbm-card-border); background:var(--cbm-card-bg-subtle, transparent); }
        .la-legend { display:flex; flex-wrap:wrap; align-items:center; gap:.45rem .9rem; font-size:.74rem; color:var(--cbm-text-muted); }
        @media (max-width: 768px) {
            .la-desktop-table { display:none; }
            .la-mobile-cards { display:grid; gap:.65rem; padding:.75rem; padding-bottom:5.25rem; }
            .la-mcard { border:1px solid var(--cbm-card-border); border-radius:.85rem; padding:.85rem; background:var(--cbm-card-bg-subtle, var(--cbm-card-bg)); display:grid; gap:.6rem; }
            .la-radios { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:.32rem; width:100%; }
            .la-radio { min-width:0; min-height:44px; padding:.5rem .2rem; font-size:.78rem; }
            .la-toolbar { padding:.7rem; }
            .la-filter-group { width:100%; }
            .la-filter-group input, .la-filter-group select { flex:1 1 8rem; min-width:0; min-height:44px; }
            .la-card-head { padding:.7rem .75rem; }
            .la-card-head .la-mark-all-btn { width:100%; justify-content:center; min-height:44px; }
            .la-mobile-sticky-bar {
                position:fixed;
                left:0;
                right:0;
                bottom:0;
                z-index:45;
                display:flex;
                gap:.5rem;
                padding:.65rem .85rem calc(.65rem + env(safe-area-inset-bottom, 0px));
                background:var(--cbm-card-bg);
                border-top:1px solid var(--cbm-card-border);
                box-shadow:0 -8px 24px rgba(0,0,0,.18);
            }
            .la-mobile-sticky-bar > button { flex:1 1 0; min-height:46px; justify-content:center; }
        }
    </style>

    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-blue">
                {{ $scopeUnitLabel }} &bull; {{ $scopeStaLabel }}
                @if(!empty($lockedAoc))
                    &bull; AOC {{ $lockedAoc }}
                @endif
                @if(!empty($leaderShiftScope['scoped']))
                    &bull; Your Shift: {{ $leaderShiftScope['leader_code'] }} &middot; {{ $leaderShiftScope['group_label'] }}@if(!empty($leaderShiftScope['leader_time_range'])) &middot; {{ $leaderShiftScope['leader_time_range'] }}@endif
                @endif
            </div>
            <div class="mod-title">Daily Attendance</div>
            <div class="mod-subtitle">
                {{ $dateDisplay }} &mdash; showing only staff scheduled to work on the roster (<strong>OFF / Leave / Sick</strong> entries are excluded).
            </div>
        </div>
        <div class="mod-actions" style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
            <div style="display:inline-flex;align-items:center;gap:.4rem;">
                <label for="la-work-date" style="font-size:.74rem;font-weight:700;color:var(--cbm-text-muted);white-space:nowrap;">Tanggal:</label>
                <input id="la-work-date" type="date" wire:model.live="workDate" class="mod-input" aria-label="Select Date" style="font-size:.82rem;padding:.4rem .65rem;">
            </div>
            @if($hasAnyRows)
                <button
                    type="button"
                    wire:click="openWhatsappModal"
                    wire:loading.attr="disabled"
                    wire:target="openWhatsappModal"
                    class="mod-btn-outline la-wa-btn"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M2 5a2 2 0 012-2h8a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V5zm3 1a1 1 0 000 2h6a1 1 0 100-2H5zm0 4a1 1 0 100 2h6a1 1 0 100-2H5zm0 4a1 1 0 100 2h4a1 1 0 100-2H5z" clip-rule="evenodd"/></svg>
                    <span wire:loading.remove wire:target="openWhatsappModal">Format WhatsApp</span>
                    <span wire:loading wire:target="openWhatsappModal">Menyiapkan...</span>
                </button>
                <button
                    type="button"
                    wire:click="exportExcel"
                    wire:loading.attr="disabled"
                    wire:target="exportExcel"
                    class="la-export-btn"
                >
                    <span wire:loading.remove wire:target="exportExcel">Export Excel</span>
                    <span wire:loading wire:target="exportExcel">Exporting...</span>
                </button>
            @endif
        </div>
    </div>

    {{-- Summary Strip --}}
    <div class="la-summary">
        <div class="la-stat">
            <div class="la-stat-label">Scheduled</div>
            <div class="la-stat-val">{{ $summary['scheduled'] }}</div>
        </div>
        <div class="la-stat la-stat-blue">
            <div class="la-stat-label">Recorded</div>
            <div class="la-stat-val">{{ $summary['filled'] }} / {{ $summary['scheduled'] }}</div>
        </div>
        <div class="la-stat la-stat-navy">
            <div class="la-stat-label">Pending</div>
            <div class="la-stat-val">{{ $summary['unfilled'] }}</div>
        </div>
        <div class="la-stat la-stat-lime">
            <div class="la-stat-label">H · Present</div>
            <div class="la-stat-val">{{ $summary['H'] }}</div>
        </div>
        <div class="la-stat la-stat-porcelain">
            <div class="la-stat-label">S · Sick</div>
            <div class="la-stat-val">{{ $summary['S'] }}</div>
        </div>
        <div class="la-stat la-stat-porcelain">
            <div class="la-stat-label">SPD</div>
            <div class="la-stat-val">{{ $summary['SPD'] }}</div>
        </div>
        <div class="la-stat la-stat-porcelain">
            <div class="la-stat-label">ASM · Assess</div>
            <div class="la-stat-val">{{ $summary['ASM'] }}</div>
        </div>
        <div class="la-stat la-stat-porcelain">
            <div class="la-stat-label">C · Leave</div>
            <div class="la-stat-val">{{ $summary['C'] }}</div>
        </div>
    </div>

    {{-- Station Report Status (White/Neutral Cards + Per-Unit Legend Dots — Oversight Only) --}}
    @if($showStationStatusPanel && !empty($stationStatus) && $stationStatus['total_stations'] > 0)
        <div class="la-sta-panel">
            <div class="la-sta-head">
                <div>
                    <div class="la-sta-title">
                        <span>Station Report Status</span>
                        <span class="la-unit-badge">{{ $scopeUnitLabel }}</span>
                        <span style="font-size:.74rem; font-weight:700; color:var(--cbm-text-muted);">({{ $workDate }})</span>
                    </div>
                    <div class="la-sta-legend">
                        <span class="la-sta-legend-item"><span class="la-sta-dot-sm la-dot-complete"></span>Hijau = Lengkap semua shift</span>
                        <span class="la-sta-legend-item"><span class="la-sta-dot-sm la-dot-partial"></span>Kuning = Sebagian</span>
                        <span class="la-sta-legend-item"><span class="la-sta-dot-sm la-dot-missing"></span>Merah = Belum input (0%)</span>
                        <span>&middot; Klik kartu STA untuk cek shift yang belum input &amp; kirim peringatan.</span>
                    </div>
                </div>
                <div class="la-sta-filters">
                    <button
                        type="button"
                        wire:click="setStationStatusFilter('all')"
                        class="la-sta-filter-btn {{ $stationStatusFilter === 'all' ? 'is-active-all' : '' }}"
                    >
                        All ({{ $stationStatus['total_stations'] }})
                    </button>
                    <button
                        type="button"
                        wire:click="setStationStatusFilter('complete')"
                        class="la-sta-filter-btn {{ $stationStatusFilter === 'complete' ? 'is-active-complete' : '' }}"
                    >
                        <span class="la-sta-dot-sm la-dot-complete"></span>
                        Lengkap ({{ $stationStatus['complete_count'] }})
                    </button>
                    <button
                        type="button"
                        wire:click="setStationStatusFilter('partial')"
                        class="la-sta-filter-btn {{ $stationStatusFilter === 'partial' ? 'is-active-partial' : '' }}"
                    >
                        <span class="la-sta-dot-sm la-dot-partial"></span>
                        Sebagian ({{ $stationStatus['partial_count'] }})
                    </button>
                    <button
                        type="button"
                        wire:click="setStationStatusFilter('missing')"
                        class="la-sta-filter-btn {{ $stationStatusFilter === 'missing' ? 'is-active-missing' : '' }}"
                    >
                        <span class="la-sta-dot-sm la-dot-missing"></span>
                        Belum Input ({{ $stationStatus['missing_count'] }})
                    </button>
                </div>
            </div>

            @if(empty($stationStatus['filtered_stations']))
                <div class="la-sta-empty">
                    No stations match the selected status filter.
                </div>
            @else
                <div class="la-sta-grid">
                    @foreach($stationStatus['filtered_stations'] as $staRow)
                        @php
                            $isStaSelected = strtoupper($stationFilter) === $staRow['code'];
                            $pendingSlotCnt = count($staRow['pending_slots'] ?? []);
                        @endphp
                        <button
                            type="button"
                            wire:key="la-sta-chip-{{ $staRow['code'] }}"
                            wire:click="openStationDetailModal('{{ $staRow['code'] }}')"
                            title="{{ $staRow['summary_title'] }}"
                            data-sta-code="{{ $staRow['code'] }}"
                            data-sta-status="{{ $staRow['overall_status'] }}"
                            class="la-sta-chip {{ $isStaSelected ? 'is-selected' : '' }}"
                        >
                            <div class="la-sta-chip-top">
                                <span class="la-sta-code">
                                    <span class="la-sta-dot la-dot-{{ $staRow['overall_status'] }}"></span>
                                    {{ $staRow['code'] }}
                                </span>
                                @if($staRow['scheduled'] > 0)
                                    <span class="la-sta-mp">{{ $staRow['recorded'] }}/{{ $staRow['scheduled'] }}</span>
                                @else
                                    <span class="la-sta-mp">No roster</span>
                                @endif
                            </div>

                            @if(!empty($staRow['units']))
                                <div class="la-sta-units">
                                    @foreach($staRow['units'] as $unitInfo)
                                        <span
                                            class="la-sta-unit-pill"
                                            data-unit="{{ $unitInfo['unit'] }}" data-unit-status="{{ $unitInfo['status'] }}"
                                            title="{{ $unitInfo['label'] }}: {{ $unitInfo['recorded'] }}/{{ $unitInfo['scheduled'] }} ({{ $unitInfo['status_label'] }})"
                                        >
                                            <span class="la-sta-dot-sm la-dot-{{ $unitInfo['status'] }}"></span>
                                            {{ $unitInfo['label'] }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            <div class="la-sta-status">
                                @if($staRow['overall_status'] === 'complete')
                                    &#10003; Semua shift lengkap
                                @elseif($staRow['overall_status'] === 'partial')
                                    {{ $pendingSlotCnt }} shift belum lengkap ({{ $staRow['pending'] }} staff)
                                @elseif($staRow['scheduled'] > 0)
                                    {{ $pendingSlotCnt }} shift belum input ({{ $staRow['pending'] }} staff)
                                @else
                                    Belum ada jadwal roster
                                @endif
                            </div>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- Station & Unit Compliance Monitoring --}}
    @if($showCompliancePanel && count($complianceRows) > 0)
        @php
            $compComplete = collect($complianceRows)->where('status_label', 'Complete')->count();
            $compPastCutoff = collect($complianceRows)->where('status_label', 'Past Cutoff')->count();
        @endphp
        <details class="la-compliance">
            <summary>
                <div style="display:flex; align-items:center; gap:.55rem; flex-wrap:wrap;">
                    <span>Station &amp; Unit Compliance</span>
                    <span class="la-comp-badge la-comp-success">{{ $compComplete }}/{{ count($complianceRows) }} Complete</span>
                    @if($compPastCutoff > 0)
                        <span class="la-comp-badge la-comp-danger">{{ $compPastCutoff }} Past Cutoff</span>
                    @endif
                </div>
                <span style="font-size:.72rem; font-weight:600; color:var(--cbm-text-muted);">
                    Cutoffs: Morning 09:00 &middot; Afternoon 15:00 &middot; Night 21:00 (click row to filter)
                </span>
            </summary>
            <div style="overflow-x:auto; border-top:1px solid var(--cbm-card-border);">
                <table class="mod-table" style="width:100%; border-collapse:collapse; font-size:.79rem;">
                    <thead>
                        <tr>
                            <th>Station</th>
                            <th>Unit</th>
                            <th style="text-align:right;">Scheduled</th>
                            <th style="text-align:right;">Recorded</th>
                            <th style="text-align:right;">Pending</th>
                            <th>Completion</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($complianceRows as $comp)
                            @php
                                $isSelectedRow = strtoupper($stationFilter) === $comp['station'] && strtolower($divisionFilter) === $comp['unit'];
                                $barColor = $comp['status_tone'] === 'success' ? '#10b981' : ($comp['status_tone'] === 'danger' ? '#ef4444' : '#f59e0b');
                            @endphp
                            <tr
                                wire:key="la-comp-{{ $comp['station'] }}-{{ $comp['unit'] }}"
                                wire:click="filterByStationAndUnit('{{ $comp['station'] }}', '{{ $comp['unit'] }}')"
                                class="la-comp-row {{ $isSelectedRow ? 'is-selected' : '' }}"
                            >
                                <td style="font-weight:800;">{{ $comp['station'] }}</td>
                                <td><span class="la-unit-badge">{{ $comp['unit_label'] }}</span></td>
                                <td style="text-align:right; font-weight:700;">{{ $comp['scheduled'] }}</td>
                                <td style="text-align:right; color:var(--cbm-text); font-weight:800;">{{ $comp['recorded'] }}</td>
                                <td style="text-align:right; font-weight:800; color:var(--cbm-text);">{{ $comp['pending'] }}</td>
                                <td style="white-space:nowrap;">
                                    <span class="la-comp-bar"><span style="width:{{ min(100, max(0, $comp['completion_pct'])) }}%; background:{{ $barColor }};"></span></span>
                                    <span style="font-weight:700;">{{ number_format($comp['completion_pct'], 1) }}%</span>
                                </td>
                                <td>
                                    <span class="la-comp-badge la-comp-{{ $comp['status_tone'] }}">{{ $comp['status_label'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif

    {{-- Filter Toolbar --}}
    <div class="la-toolbar" id="la-attendance-table-section">
        <div class="la-filter-group">
            @if($allowedStations === null || count($allowedStations) > 1)
                <select wire:model.live="stationFilter" class="mod-input" aria-label="Filter Station" style="font-size:.82rem; padding:.4rem .65rem;">
                    <option value="">All Stations</option>
                    @foreach($stationOptions as $staOpt)
                        <option value="{{ $staOpt }}">{{ $staOpt }}</option>
                    @endforeach
                </select>
            @else
                <span class="la-unit-badge">{{ $scopeStaLabel }}</span>
            @endif

            @if(count($allowedDivisions) > 1)
                <div style="display:inline-flex; gap:.3rem; flex-wrap:wrap;">
                    <button type="button" wire:click="$set('divisionFilter', '')" class="la-pill {{ $divisionFilter === '' ? 'on' : '' }}">All Units</button>
                    @foreach($allowedDivisions as $divKey)
                        <button type="button" wire:click="$set('divisionFilter', '{{ $divKey }}')" class="la-pill {{ $divisionFilter === $divKey ? 'on' : '' }}">{{ $divisionLabels[$divKey] ?? strtoupper($divKey) }}</button>
                    @endforeach
                </div>
            @else
                <span class="la-unit-badge">{{ $scopeUnitLabel }}</span>
            @endif

            @if(!empty($lockedAoc))
                <span class="la-unit-badge">AOC {{ $lockedAoc }}</span>
            @elseif(!empty($showAocFilter))
                <select wire:model.live="aocFilter" class="mod-input" aria-label="Filter AOC AIEC CGK" style="font-size:.82rem; padding:.4rem .65rem;">
                    <option value="">All AOC</option>
                    @foreach($aocOptions as $aocCode)
                        <option value="{{ $aocCode }}">AOC {{ $aocCode }}</option>
                    @endforeach
                    <option value="{{ \App\Livewire\Modules\Attendance\LeaderDailyCheckin::AOC_NONE }}">Tanpa AOC</option>
                </select>
            @endif
        </div>

        <div class="la-filter-group">
            @if(($leaderShiftScope['status'] ?? '') === 'working_day')
                <div style="display:inline-flex; gap:.25rem; flex-wrap:wrap;">
                    @foreach(['' => 'All Morning-Afternoon', 'PAGI' => 'Morning', 'SIANG' => 'Afternoon'] as $shVal => $shLbl)
                        <button type="button" wire:click="$set('shiftFilter', '{{ $shVal }}')" class="la-pill {{ $shiftFilter === $shVal ? 'on' : '' }}">{{ $shLbl }}</button>
                    @endforeach
                </div>
            @elseif(($leaderShiftScope['status'] ?? '') === 'working_night')
                <span class="la-shift-badge la-shift-MALAM">Night Shift &bull; {{ $leaderShiftScope['leader_code'] }}</span>
            @elseif(($leaderShiftScope['status'] ?? '') === 'off_duty')
                <span class="la-unit-badge">Off Duty &bull; {{ $leaderShiftScope['leader_code'] }}</span>
            @else
                <div style="display:inline-flex; gap:.25rem; flex-wrap:wrap;">
                    @foreach(['' => 'All Shifts', 'DAY' => 'Morning-Afternoon', 'PAGI' => 'Morning', 'SIANG' => 'Afternoon', 'MALAM' => 'Night'] as $shVal => $shLbl)
                        <button type="button" wire:click="$set('shiftFilter', '{{ $shVal }}')" class="la-pill {{ $shiftFilter === $shVal ? 'on' : '' }}">{{ $shLbl }}</button>
                    @endforeach
                </div>
            @endif
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search name, ID, shift code..." class="mod-input" style="font-size:.82rem; padding:.4rem .7rem; min-width:190px;">
        </div>
    </div>

    {{-- Main Roster Check-in Card --}}
    <div class="mod-card la-loading-overlay" style="overflow:hidden;">
        <div wire:loading.flex wire:target="workDate, stationFilter, divisionFilter, shiftFilter, search, setStationStatusFilter, selectStationCard, openStationDetailModal, applyStationModalFilter, resetFilters" class="la-loading-bar" aria-live="polite">
            <span>Memuat data kehadiran...</span>
        </div>
        @if($rows->isEmpty())
            <div class="cbm-state-box cbm-state-empty">
                <div class="cbm-state-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/></svg>
                </div>
                <div class="cbm-state-title">
                    @if(is_array($allowedStations) && $allowedStations === [])
                        Account station is not assigned
                    @elseif(($leaderShiftScope['status'] ?? '') === 'off_duty')
                        You are scheduled {{ $leaderShiftScope['leader_code'] }} (Off Duty) on {{ $workDate }}
                    @else
                        No scheduled working staff found
                    @endif
                </div>
                <div class="cbm-state-desc">
                    @if(is_array($allowedStations) && $allowedStations === [])
                        Contact an Administrator to assign a Station (STA) code to your account so your roster list can load.
                    @elseif(($leaderShiftScope['status'] ?? '') === 'off_duty')
                        Daily attendance check-in is only required for shifts where you are scheduled on duty.
                    @else
                        Ensure roster data for <strong>{{ $workDate }}</strong> has been imported, or adjust the shift / unit filter.
                    @endif
                </div>
                @if($search !== '' || $divisionFilter !== '' || $shiftFilter !== '' || ($stationFilter !== '' && ($allowedStations === null || count($allowedStations) > 1)))
                    <div class="cbm-state-actions">
                        <button type="button" wire:click="resetFilters" class="mod-btn-outline">Reset Filter</button>
                    </div>
                @endif
            </div>
        @else
            <div class="la-card-head">
                <div class="la-legend">
                    <span><strong>H</strong> = Present</span>
                    <span><strong>S</strong> = Sick</span>
                    <span><strong>SPD</strong> = Business Trip</span>
                    <span><strong>ASM</strong> = Assessment</span>
                    <span><strong>C</strong> = Leave</span>
                    <span style="opacity:.85;">&middot; Klik status aktif lagi atau &times; untuk uncheck</span>
                </div>
                <div style="display:flex; flex-wrap:wrap; align-items:center; gap:.45rem;">
                    @if($summary['unfilled'] > 0)
                        <button
                            type="button"
                            wire:click="markVisiblePresent"
                            wire:loading.attr="disabled"
                            wire:target="markVisiblePresent"
                            class="mod-btn-primary la-mark-all-btn"
                        >
                            <span wire:loading.remove wire:target="markVisiblePresent">Mark All Present ({{ $summary['unfilled'] }})</span>
                            <span wire:loading wire:target="markVisiblePresent">Saving...</span>
                        </button>
                    @endif
                    @if($summary['filled'] > 0)
                        <button
                            type="button"
                            wire:click="clearVisibleAttendance"
                            wire:confirm="Hapus status kehadiran untuk semua personel yang tampil pada filter saat ini?"
                            wire:loading.attr="disabled"
                            wire:target="clearVisibleAttendance"
                            class="la-uncheck-all-btn"
                        >
                            <span wire:loading.remove wire:target="clearVisibleAttendance">Uncheck All ({{ $summary['filled'] }})</span>
                            <span wire:loading wire:target="clearVisibleAttendance">Clearing...</span>
                        </button>
                    @endif
                </div>
            </div>

            {{-- Desktop Table --}}
            <div class="la-desktop-table" style="overflow-x:auto;">
                <table class="mod-table" style="width:100%; border-collapse:collapse;">
                    <thead>
                        <tr>
                            <th style="width:44px; text-align:center;">No</th>
                            <th>Employee</th>
                            <th style="width:118px;">Unit / STA</th>
                            <th style="width:195px;">Shift &amp; Code</th>
                            <th style="width:310px;">Attendance Status</th>
                            <th style="min-width:210px;">Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $idx => $row)
                            <tr wire:key="la-row-{{ $row['id'] }}">
                                <td style="text-align:center; color:var(--cbm-text-muted); font-size:.78rem;">{{ $idx + 1 }}</td>
                                <td>
                                    <div style="font-weight:700; font-size:.86rem; color:var(--cbm-text);">{{ $row['name'] }}</div>
                                    <div style="font-size:.73rem; color:var(--cbm-text-muted);">{{ $row['nik'] }} &middot; {{ $row['position'] }}</div>
                                </td>
                                <td>
                                    <div style="display:flex; flex-direction:column; gap:.2rem; align-items:flex-start;">
                                        <div style="display:flex; flex-wrap:wrap; gap:.22rem; align-items:center;">
                                            <span class="la-unit-badge">{{ $row['unit_label'] }}</span>
                                            @if(!empty($row['aoc']))
                                                <span class="la-unit-badge">{{ $row['aoc'] }}</span>
                                            @endif
                                        </div>
                                        <span style="font-size:.72rem; font-weight:700; color:var(--cbm-text-muted);">{{ $row['station'] }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="la-shift-badge la-shift-{{ $row['shift'] }}">{{ $row['shift'] }}</span>
                                    <span style="font-weight:800; font-size:.82rem; margin-left:.3rem;">{{ $row['shift_code'] }}</span>
                                    @if($row['time_range'] !== '')
                                        <div style="font-size:.71rem; color:var(--cbm-text-muted); margin-top:.18rem;">{{ $row['time_range'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="la-radios" role="radiogroup" aria-label="Attendance status {{ $row['name'] }}">
                                        @foreach($statusOptions as $code => $meta)
                                            <button
                                                type="button"
                                                role="radio"
                                                aria-checked="{{ $row['status_code'] === $code ? 'true' : 'false' }}"
                                                wire:click="toggleAttendance({{ $row['id'] }}, '{{ $code }}')"
                                                class="la-radio {{ $row['status_code'] === $code ? 'is-active-'.$code : '' }}"
                                                title="{{ $row['status_code'] === $code ? 'Klik lagi untuk uncheck ('.$meta['full'].')' : $meta['full'] }}"
                                            >
                                                <span>{{ $meta['label'] }}</span>
                                            </button>
                                        @endforeach
                                        @if($row['status_code'] !== '')
                                            <button
                                                type="button"
                                                wire:click="clearAttendance({{ $row['id'] }})"
                                                class="la-radio la-radio-clear"
                                                title="Uncheck / Hapus status {{ $row['name'] }}"
                                                aria-label="Uncheck {{ $row['name'] }}"
                                            >&times;</button>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div style="display:flex; gap:.35rem; align-items:center;">
                                        <input
                                            type="text"
                                            wire:model.defer="notes.{{ $row['id'] }}"
                                            wire:keydown.enter="saveNote({{ $row['id'] }})"
                                            placeholder="Optional notes..."
                                            class="mod-input"
                                            style="font-size:.78rem; padding:.3rem .55rem; width:100%;"
                                        >
                                        <button
                                            type="button"
                                            wire:click="saveNote({{ $row['id'] }})"
                                            class="mod-btn-outline"
                                            style="padding:.28rem .55rem; font-size:.72rem; white-space:nowrap;"
                                            title="Save Notes"
                                        >Save</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="la-mobile-cards">
                @foreach($rows as $idx => $row)
                    <div class="la-mcard" wire:key="la-mcard-{{ $row['id'] }}">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:.5rem;">
                            <div>
                                <div style="font-weight:800; font-size:.9rem; color:var(--cbm-text);">{{ $idx + 1 }}. {{ $row['name'] }}</div>
                                <div style="font-size:.74rem; color:var(--cbm-text-muted);">{{ $row['nik'] }} &middot; {{ $row['unit_label'] }}@if(!empty($row['aoc'])) ({{ $row['aoc'] }})@endif &middot; {{ $row['station'] }}</div>
                            </div>
                            <div style="text-align:right; flex-shrink:0;">
                                <span class="la-shift-badge la-shift-{{ $row['shift'] }}">{{ $row['shift'] }}</span>
                                <div style="font-size:.72rem; font-weight:800; margin-top:.15rem;">{{ $row['shift_code'] }} {{ $row['time_range'] ? '· '.$row['time_range'] : '' }}</div>
                            </div>
                        </div>

                        <div class="la-radios" role="radiogroup" aria-label="Attendance status {{ $row['name'] }}">
                            @foreach($statusOptions as $code => $meta)
                                <button
                                    type="button"
                                    role="radio"
                                    aria-checked="{{ $row['status_code'] === $code ? 'true' : 'false' }}"
                                    wire:click="toggleAttendance({{ $row['id'] }}, '{{ $code }}')"
                                    class="la-radio {{ $row['status_code'] === $code ? 'is-active-'.$code : '' }}"
                                    title="{{ $row['status_code'] === $code ? 'Klik lagi untuk uncheck ('.$meta['full'].')' : $meta['full'] }}"
                                >
                                    <span>{{ $meta['label'] }}</span>
                                </button>
                            @endforeach
                        </div>

                        @if($row['status_code'] !== '')
                            <div style="display:flex; justify-content:flex-end;">
                                <button
                                    type="button"
                                    wire:click="clearAttendance({{ $row['id'] }})"
                                    class="la-mcard-uncheck"
                                    aria-label="Uncheck {{ $row['name'] }}"
                                >Uncheck &times;</button>
                            </div>
                        @endif

                        <div style="display:flex; gap:.35rem; align-items:center;">
                            <input
                                type="text"
                                wire:model.defer="notes.{{ $row['id'] }}"
                                wire:keydown.enter="saveNote({{ $row['id'] }})"
                                placeholder="Optional notes..."
                                class="mod-input"
                                style="font-size:.78rem; padding:.35rem .55rem; width:100%;"
                            >
                            <button
                                type="button"
                                wire:click="saveNote({{ $row['id'] }})"
                                class="mod-btn-outline"
                                style="padding:.34rem .6rem; font-size:.72rem; white-space:nowrap;"
                            >Save</button>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($rows->hasPages())
                <div class="mod-pagination" style="padding:.75rem 1rem;">
                    {{ $rows->links() }}
                </div>
            @endif
        @endif
    </div>

    {{-- Sticky Mobile Action Bar (Thumb-Friendly) --}}
    @if($hasAnyRows)
        <div class="la-mobile-sticky-bar">
            <button type="button" wire:click="openWhatsappModal" class="mod-btn-outline la-wa-btn">
                Format WhatsApp
            </button>
            @if($summary['unfilled'] > 0)
                <button
                    type="button"
                    wire:click="markVisiblePresent"
                    wire:loading.attr="disabled"
                    wire:target="markVisiblePresent"
                    class="mod-btn-primary"
                >
                    <span wire:loading.remove wire:target="markVisiblePresent">Hadir Semua ({{ $summary['unfilled'] }})</span>
                    <span wire:loading wire:target="markVisiblePresent">Menyimpan...</span>
                </button>
            @endif
            @if($summary['filled'] > 0)
                <button
                    type="button"
                    wire:click="clearVisibleAttendance"
                    wire:confirm="Hapus status kehadiran untuk semua personel yang tampil pada filter saat ini?"
                    wire:loading.attr="disabled"
                    wire:target="clearVisibleAttendance"
                    class="la-uncheck-all-btn"
                >
                    <span wire:loading.remove wire:target="clearVisibleAttendance">Batal Semua ({{ $summary['filled'] }})</span>
                    <span wire:loading wire:target="clearVisibleAttendance">Menghapus...</span>
                </button>
            @endif
        </div>
    @endif

    {{-- STA Shift Detail & Warning Modal (Oversight Only) --}}
    @if($showStationStatusPanel && !empty($detailModalData))
        @php
            $dm = $detailModalData;
            $dmPending = $dm['pending_slots'] ?? [];
            $dmHasAoc = (bool) ($dm['has_aoc_breakdown'] ?? false);
        @endphp
        <div
            class="cbm-modal-overlay"
            x-data="{
                copied: false,
                copyError: '',
                copyReminder() {
                    const box = this.$refs.reminderBox;
                    if (!box) return;
                    const text = box.value;
                    this.copyError = '';
                    const done = () => {
                        this.copied = true;
                        setTimeout(() => this.copied = false, 2200);
                    };
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(text).then(done).catch(() => {
                            try {
                                box.focus();
                                box.select();
                                document.execCommand('copy');
                                done();
                            } catch (e) {
                                this.copyError = 'Gagal menyalin otomatis.';
                            }
                        });
                    } else {
                        try {
                            box.focus();
                            box.select();
                            document.execCommand('copy');
                            done();
                        } catch (e) {
                            this.copyError = 'Gagal menyalin otomatis.';
                        }
                    }
                }
            }"
            wire:keydown.escape="closeStationDetailModal"
            @click.self="$wire.closeStationDetailModal()"
        >
            <div class="cbm-modal-panel" style="max-width:780px;" role="dialog" aria-modal="true" aria-labelledby="la-sd-modal-title">
                <div class="cbm-modal-header">
                    <div>
                        <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
                            <h3 id="la-sd-modal-title" class="cbm-modal-title">Status Input Daily Attendance — STA {{ $dm['code'] }}</h3>
                            <span class="la-sd-badge la-sd-badge-{{ $dm['overall_status'] }}">
                                <span class="la-sta-dot-sm la-dot-{{ $dm['overall_status'] }}"></span>
                                {{ $dm['overall_label'] }}
                            </span>
                        </div>
                        <p class="cbm-modal-subtitle">
                            {{ $dm['name'] }} &middot; {{ $dateDisplay }} &middot; {{ $dm['recorded'] }}/{{ $dm['scheduled'] }} staff tercatat
                        </p>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeStationDetailModal" aria-label="Tutup modal">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="cbm-modal-body" style="display:grid;gap:.85rem;">
                    @if(!empty($dmPending))
                        <div class="la-sd-alert">
                            <strong>Perlu Peringatan ({{ count($dmPending) }} Shift):</strong>
                            {{ collect($dmPending)->map(fn (array $ps): string => $ps['unit_label'].($ps['aoc'] ? " [{$ps['aoc']}]" : '')." {$ps['shift_short']} ({$ps['pending']} belum input)")->implode(' · ') }}
                        </div>
                    @elseif($dm['scheduled'] > 0)
                        <div class="la-sd-ok">
                            Semua unit &amp; shift terjadwal di STA {{ $dm['code'] }} sudah lengkap 100%.
                        </div>
                    @else
                        <div style="padding:.7rem .9rem;border-radius:.75rem;background:var(--cbm-card-bg-subtle);border:1px solid var(--cbm-card-border);color:var(--cbm-text-muted);font-size:.8rem;">
                            Belum ada jadwal roster kerja aktif di STA {{ $dm['code'] }} pada tanggal {{ $workDate }}.
                        </div>
                    @endif

                    <div class="la-sd-table-scroll">
                        <table class="mod-table" style="width:100%;border-collapse:collapse;font-size:.8rem;">
                            <thead>
                                <tr>
                                    <th>UNIT</th>
                                    @if($dmHasAoc)
                                        <th>AOC</th>
                                    @endif
                                    <th>SHIFT</th>
                                    <th style="text-align:right;">PROGRES</th>
                                    <th>STATUS</th>
                                    <th style="text-align:right;">AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($dm['units'] as $uRow)
                                    @if(!empty($uRow['slots']))
                                        @foreach($uRow['slots'] as $slIdx => $slot)
                                            @php
                                                $aocArg = $slot['aoc'] === 'TANPA AOC'
                                                    ? \App\Livewire\Modules\Attendance\LeaderDailyCheckin::AOC_NONE
                                                    : ($slot['aoc'] ?? '');
                                            @endphp
                                            <tr wire:key="la-sd-{{ $dm['code'] }}-{{ $slot['unit'] }}-{{ $slot['aoc'] ?? 'all' }}-{{ $slot['shift_key'] }}-{{ $slIdx }}">
                                                <td><span class="la-unit-badge">{{ $slot['unit_label'] }}</span></td>
                                                @if($dmHasAoc)
                                                    <td style="font-weight:700;">{{ $slot['aoc'] ?? '-' }}</td>
                                                @endif
                                                <td>
                                                    <div style="font-weight:700;color:var(--cbm-text);">{{ $slot['shift_label'] }}</div>
                                                    @if($slot['codes_label'] !== '')
                                                        <div style="font-size:.71rem;color:var(--cbm-text-sub);">{{ $slot['codes_label'] }}</div>
                                                    @endif
                                                </td>
                                                <td style="text-align:right;font-weight:700;white-space:nowrap;">
                                                    {{ $slot['recorded'] }}/{{ $slot['scheduled'] }}
                                                    @if($slot['pending'] > 0)
                                                        <div style="font-size:.71rem;color:var(--cbm-text-sub);">{{ $slot['pending'] }} belum input</div>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="la-sd-badge la-sd-badge-{{ $slot['status'] }}">
                                                        <span class="la-sta-dot-sm la-dot-{{ $slot['status'] }}"></span>
                                                        {{ $slot['status_label'] }}
                                                    </span>
                                                </td>
                                                <td style="text-align:right;white-space:nowrap;">
                                                    <button
                                                        type="button"
                                                        wire:click="applyStationModalFilter('{{ $dm['code'] }}', '{{ $slot['unit'] }}', '{{ $slot['shift_key'] }}', '{{ $aocArg }}')"
                                                        class="mod-btn-outline"
                                                        style="padding:.24rem .58rem;font-size:.72rem;"
                                                    >
                                                        Lihat di Tabel
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr wire:key="la-sd-{{ $dm['code'] }}-{{ $uRow['unit'] }}-noroster">
                                            <td><span class="la-unit-badge">{{ $uRow['label'] }}</span></td>
                                            @if($dmHasAoc)
                                                <td>-</td>
                                            @endif
                                            <td style="color:var(--cbm-text-sub);">Tidak ada jadwal roster</td>
                                            <td style="text-align:right;color:var(--cbm-text-sub);">0/0</td>
                                            <td>
                                                <span class="la-sd-badge la-sd-badge-no_roster">
                                                    <span class="la-sta-dot-sm la-dot-no_roster"></span>
                                                    No Roster
                                                </span>
                                            </td>
                                            <td></td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr>
                                        <td colspan="{{ $dmHasAoc ? 6 : 5 }}" style="text-align:center;padding:1.25rem;color:var(--cbm-text-muted);">
                                            Belum ada unit terjadwal di STA ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if(!empty($dm['reminder_text']))
                        <textarea x-ref="reminderBox" readonly aria-hidden="true" style="position:fixed;left:-9999px;top:0;width:1px;height:1px;opacity:0;">{{ $dm['reminder_text'] }}</textarea>
                        <div x-show="copyError" x-cloak style="font-size:.76rem;color:var(--cbm-status-danger-text);font-weight:700;" x-text="copyError"></div>
                    @endif
                </div>

                <div class="cbm-modal-footer" style="justify-content:space-between;flex-wrap:wrap;gap:.5rem;">
                    <button
                        type="button"
                        wire:click="applyStationModalFilter('{{ $dm['code'] }}')"
                        class="mod-btn-outline"
                    >
                        Filter Tabel ke STA {{ $dm['code'] }}
                    </button>
                    <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                        @if(!empty($dmPending))
                            <button
                                type="button"
                                class="la-wa-btn"
                                x-on:click="copyReminder()"
                            >
                                <span x-show="!copied">Salin Peringatan WA</span>
                                <span x-show="copied" x-cloak>Tersalin &#10003;</span>
                            </button>
                        @endif
                        <button type="button" wire:click="closeStationDetailModal" class="mod-btn-outline">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- WhatsApp Format Preview & Copy Modal --}}
    @if($isWhatsappModalOpen)
        <div
            class="cbm-modal-overlay"
            x-data="{
                copied: false,
                copyError: '',
                copyText() {
                    const box = this.$refs.waBox;
                    if (!box) return;
                    const text = box.value;
                    this.copyError = '';
                    const done = () => {
                        this.copied = true;
                        setTimeout(() => this.copied = false, 2200);
                    };
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(text).then(done).catch(() => {
                            try {
                                box.focus();
                                box.select();
                                document.execCommand('copy');
                                done();
                            } catch (e) {
                                this.copyError = 'Gagal menyalin otomatis. Tekan lama teks di atas lalu pilih Salin.';
                            }
                        });
                    } else {
                        try {
                            box.focus();
                            box.select();
                            document.execCommand('copy');
                            done();
                        } catch (e) {
                            this.copyError = 'Gagal menyalin otomatis. Tekan lama teks di atas lalu pilih Salin.';
                        }
                    }
                }
            }"
            wire:keydown.escape="closeWhatsappModal"
            @click.self="$wire.closeWhatsappModal()"
        >
            <div class="cbm-modal-panel" style="max-width:560px;">
                <div class="cbm-modal-header">
                    <div>
                        <h3 class="cbm-modal-title">Salin Format WhatsApp</h3>
                        <p class="cbm-modal-subtitle">Siap ditempel ke grup WhatsApp untuk laporan kehadiran harian.</p>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeWhatsappModal" aria-label="Tutup">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="cbm-modal-body" style="display:grid; gap:.65rem;">
                    @if($whatsappPendingCount > 0)
                        <div style="padding:.6rem .8rem; border-radius:.65rem; background:var(--cbm-status-warning-bg, rgba(245,158,11,.14)); border:1px solid rgba(245,158,11,.35); color:var(--cbm-status-warning-text, #92400e); font-size:.78rem; font-weight:600;">
                            Masih ada <strong>{{ $whatsappPendingCount }}</strong> personel yang belum diisi status kehadirannya. Isi statusnya terlebih dahulu agar daftar lengkap.
                        </div>
                    @endif
                    <textarea
                        x-ref="waBox"
                        readonly
                        rows="15"
                        class="mod-input"
                        style="width:100%; font-family:monospace; font-size:.82rem; line-height:1.5; resize:vertical;"
                    >{{ $whatsappText }}</textarea>
                    <div x-show="copyError" x-cloak style="font-size:.76rem; color:var(--cbm-text); font-weight:700;" x-text="copyError"></div>
                </div>
                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeWhatsappModal" class="mod-btn-outline">Tutup</button>
                    <button type="button" class="mod-btn-primary" x-on:click="copyText()" style="background:var(--cbm-blue, #365CF5); border-color:transparent; color:#FFFFFF;">
                        <span x-show="!copied">Salin Teks WhatsApp</span>
                        <span x-show="copied" x-cloak>Tersalin ke Clipboard &#10003;</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
