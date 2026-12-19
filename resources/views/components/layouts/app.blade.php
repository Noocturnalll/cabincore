<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" id="cbm-html">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Cluster Cabin Maintenance Dashboard - Batam Aero Technic">
    <title>{{ $title ?? 'Dashboard' }} — Cluster Cabin Maintenance - Batam Aero Technic</title>
    <link rel="icon" type="image/png" href="{{ asset('images/lion-logo.png') }}">

    <!-- Fonts: Montserrat (Headers) & Helvetica (Body/Paragraphs) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&display=swap" rel="stylesheet">

    <!-- Chart.js -->
    <script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
    <script>
        /* Alpine factory for the kd-chart component: builds one Chart.js chart from a plain config (see App\Services\Kpi\OperationalCharts). */
        window.kdChart = function (cfg) {
            // Keep Chart.js instance and listeners outside Alpine's reactive Proxy to avoid recursive Proxy traps and stack overflows.
            let chartInstance = null;
            let onTheme = null;
            let onNavigating = null;

            const teardown = () => {
                if (onTheme) {
                    window.removeEventListener('cbm-theme-changed', onTheme);
                    onTheme = null;
                }
                if (onNavigating) {
                    document.removeEventListener('livewire:navigating', onNavigating);
                    onNavigating = null;
                }
                if (chartInstance) {
                    try {
                        chartInstance.destroy();
                    } catch (e) {}
                    chartInstance = null;
                }
            };

            return {
                init() {
                    if (!window.Chart || !this.$refs.canvas) return;
                    const existing = typeof Chart.getChart === 'function' ? Chart.getChart(this.$refs.canvas) : null;
                    if (existing) {
                        try { existing.destroy(); } catch (e) {}
                    }
                    teardown();

                    const css = getComputedStyle(document.documentElement);
                    const muted = (css.getPropertyValue('--cbm-text-muted') || '#A09FAB').trim() || '#A09FAB';
                    const grid = (css.getPropertyValue('--cbm-border') || '#34333C').trim() || '#34333C';
                    const pct = cfg.percent !== false;
                    const horizontal = !!cfg.horizontal;
                    const doughnut = cfg.type === 'doughnut';
                    const line = cfg.type === 'line';

                    const datasets = doughnut
                        ? [{ data: cfg.datasets[0].data, extra: cfg.datasets[0].extra, backgroundColor: cfg.datasets[0].colors, borderWidth: 0, hoverOffset: 6 }]
                        : cfg.datasets.map((d) => {
                            const asLine = line || d.type === 'line';
                            return {
                                type: d.type || undefined, label: d.label, data: d.data, extra: d.extra || [],
                                backgroundColor: asLine ? d.color : (d.colors || d.color), borderColor: d.color,
                                borderWidth: asLine ? 2 : 0, borderRadius: asLine ? 0 : 6, maxBarThickness: 36,
                                tension: .35, pointRadius: asLine ? 3 : 0, pointHoverRadius: 5, spanGaps: true, fill: false,
                            };
                        });

                    const valueAxis = {
                        stacked: !!cfg.stacked, beginAtZero: true, max: cfg.max ?? undefined, suggestedMax: cfg.max ?? (pct ? 100 : undefined),
                        grid: { color: grid }, border: { display: false },
                        ticks: { color: muted, callback: (v) => pct ? v + '%' : v },
                    };
                    const categoryAxis = { stacked: !!cfg.stacked, grid: { display: false }, border: { display: false }, ticks: { color: muted, maxRotation: horizontal ? 0 : 40, autoSkip: cfg.labels.length > 12, font: { size: 11 } } };

                    chartInstance = new Chart(this.$refs.canvas, {
                        type: cfg.type,
                        data: { labels: cfg.labels, datasets },
                        options: {
                            responsive: true, maintainAspectRatio: false, indexAxis: horizontal ? 'y' : 'x',
                            cutout: doughnut ? '62%' : undefined,
                            interaction: { mode: doughnut ? 'nearest' : 'index', intersect: false },
                            plugins: {
                                legend: { display: cfg.legend !== false, position: 'bottom', labels: { color: muted, boxWidth: 10, usePointStyle: true, padding: 14 } },
                                tooltip: {
                                    callbacks: {
                                        label: (ctx) => {
                                            const raw = doughnut ? ctx.parsed : (horizontal ? ctx.parsed.x : ctx.parsed.y);
                                            if (raw === null || raw === undefined) return null;
                                            const extra = ctx.dataset.extra && ctx.dataset.extra[ctx.dataIndex];
                                            const name = doughnut ? ctx.label : ctx.dataset.label;
                                            return name + ': ' + raw + (pct ? '%' : '') + (extra ? '  (' + extra + ')' : '');
                                        },
                                    },
                                },
                            },
                            scales: doughnut ? {} : (horizontal ? { x: valueAxis, y: categoryAxis } : { x: categoryAxis, y: valueAxis }),
                        },
                    });

                    onTheme = () => {
                        if (!chartInstance) return;
                        if (!chartInstance.canvas || !chartInstance.canvas.isConnected) {
                            teardown();
                            return;
                        }
                        const c = getComputedStyle(document.documentElement);
                        const m = (c.getPropertyValue('--cbm-text-muted') || '#A09FAB').trim() || '#A09FAB';
                        const g = (c.getPropertyValue('--cbm-border') || '#34333C').trim() || '#34333C';
                        try {
                            if (chartInstance.options && chartInstance.options.scales) {
                                Object.values(chartInstance.options.scales).forEach((s) => {
                                    if (s && s.ticks) s.ticks.color = m;
                                    if (s && s.grid) s.grid.color = g;
                                });
                            }
                            if (chartInstance.options?.plugins?.legend?.labels) {
                                chartInstance.options.plugins.legend.labels.color = m;
                            }
                            chartInstance.update('none');
                        } catch (e) {}
                    };
                    onNavigating = () => teardown();
                    window.addEventListener('cbm-theme-changed', onTheme);
                    document.addEventListener('livewire:navigating', onNavigating);
                },
                destroy() {
                    teardown();
                },
            };
        };

        /* Alpine factory for Aircraft Rotation live tracker (global so wire:navigate always finds it on mobile/desktop). */
        window.rotationTracker = window.rotationTracker || function (initialWorkDate) {
            return {
                workDate: initialWorkDate || '',
                simTime: '',
                tick: Date.now(),
                timer: null,
                init() {
                    if (this.timer) {
                        clearInterval(this.timer);
                    }
                    this.timer = setInterval(() => {
                        this.tick = Date.now();
                    }, 15000);
                },
                destroy() {
                    if (this.timer) {
                        clearInterval(this.timer);
                        this.timer = null;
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
                        if (!Number.isNaN(parsed)) {
                            return parsed;
                        }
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
                    if (this.simTime) {
                        return 'Simulasi Manual';
                    }
                    return (!this.workDate || this.wibDateStr(this.tick) === this.workDate)
                        ? 'Live Real-Time'
                        : 'Pratinjau Jam Sekarang';
                },
                flightPct(depTs, arrTs) {
                    if (!depTs || !arrTs || arrTs <= depTs) {
                        return -1;
                    }
                    const t = this.nowMs();
                    const d = depTs * 1000;
                    const a = arrTs * 1000;
                    if (t < d) {
                        return -1;
                    }
                    if (t > a) {
                        return 101;
                    }
                    const raw = ((t - d) / (a - d)) * 100;
                    return Math.max(4, Math.min(96, Math.round(raw * 10) / 10));
                },
                barWidth(depTs, arrTs) {
                    const pct = this.flightPct(depTs, arrTs);
                    if (pct < 0) {
                        return 0;
                    }
                    if (pct > 100) {
                        return 100;
                    }
                    return pct;
                },
                isInFlight(depTs, arrTs) {
                    const pct = this.flightPct(depTs, arrTs);
                    return pct >= 0 && pct <= 100;
                },
                isOnGround(startTs, endTs) {
                    if (!startTs || !endTs || endTs <= startTs) {
                        return false;
                    }
                    const t = this.nowMs();
                    return t >= startTs * 1000 && t < endTs * 1000;
                },
                legStatusText(depTs, arrTs) {
                    const pct = this.flightPct(depTs, arrTs);
                    if (pct < 0) {
                        return 'Dijadwalkan';
                    }
                    if (pct > 100) {
                        return 'Mendarat';
                    }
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
                    if (tone === 'info') {
                        return 'mod-badge-info';
                    }
                    if (tone === 'warning') {
                        return 'mod-badge-warning';
                    }
                    if (tone === 'green') {
                        return 'mod-badge-green';
                    }
                    return 'mod-badge-neutral';
                },
            };
        };

        if (!window.__cbmRotationTrackerRegistered) {
            window.__cbmRotationTrackerRegistered = true;
            document.addEventListener('alpine:init', function () {
                if (window.Alpine && typeof window.Alpine.data === 'function') {
                    window.Alpine.data('rotationTracker', window.rotationTracker);
                }
            });
            if (window.Alpine && typeof window.Alpine.data === 'function') {
                window.Alpine.data('rotationTracker', window.rotationTracker);
            }
        }
    </script>

    <script>
        try {
            var theme = localStorage.getItem('cbm-theme');
            if (theme === 'light' || (!theme && window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches)) {
                document.documentElement.classList.add('cbm-light');
            }
            if (localStorage.getItem('cbm-sidebar-collapsed') === 'true' && window.innerWidth >= 1024) {
                document.documentElement.classList.add('cbm-sidebar-collapsed');
            }
        } catch (e) {}
    </script>

    <!-- Vite Assets -->
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    @livewireStyles
    @stack('styles')

    <style>
    input[type="file"] {
        font-family: inherit;
        color: var(--cbm-text-muted);
        cursor: pointer;
    }
    input[type="file"]::-webkit-file-upload-button,
    .cbm-file-input::-webkit-file-upload-button {
        background: var(--cbm-lavender-surface, #2E2D4D);
        border: 1px solid var(--cbm-lavender-border, #423F73);
        color: var(--cbm-lavender-text, #DAD9FB);
        padding: 0.36rem 0.9rem;
        border-radius: 999px;
        margin-right: 0.75rem;
        cursor: pointer;
        font-family: inherit;
        font-size: 0.75rem;
        font-weight: 700;
        transition: background 0.18s ease, border-color 0.18s ease, color 0.18s ease, transform 0.15s ease;
    }
    input[type="file"]::-webkit-file-upload-button:hover,
    .cbm-file-input::-webkit-file-upload-button:hover {
        background: var(--cbm-blue, #355BF5);
        border-color: var(--cbm-blue, #355BF5);
        color: #FFFFFF;
    }
    input[type="file"]::file-selector-button,
    .cbm-file-input::file-selector-button {
        background: var(--cbm-lavender-surface, #2E2D4D);
        border: 1px solid var(--cbm-lavender-border, #423F73);
        color: var(--cbm-lavender-text, #DAD9FB);
        padding: 0.36rem 0.9rem;
        border-radius: 999px;
        margin-right: 0.75rem;
        cursor: pointer;
        font-family: inherit;
        font-size: 0.75rem;
        font-weight: 700;
        transition: background 0.18s ease, border-color 0.18s ease, color 0.18s ease, transform 0.15s ease;
    }
    input[type="file"]::file-selector-button:hover,
    .cbm-file-input::file-selector-button:hover {
        background: var(--cbm-blue, #355BF5);
        border-color: var(--cbm-blue, #355BF5);
        color: #FFFFFF;
    }

    /* Tables */
    .cbm-table-wrapper {
        overflow-x: auto;
        border-radius: 0.75rem;
        border: 1px solid var(--cbm-card-border);
        margin: 1rem;
        background: var(--cbm-sidebar-bg);
        box-shadow: inset 0 2px 4px rgba(0,0,0,0.02);
    }
    .cbm-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }
    .cbm-table thead tr {
        background: var(--cbm-nav-hover);
        border-bottom: 2px solid var(--cbm-card-border);
    }
    .cbm-table th {
        padding: 1rem 1.5rem;
        font-size: 0.75rem;
        font-weight: 700;
        color: var(--cbm-text-muted);
        text-transform: uppercase;
        letter-spacing: 0.05em;
        white-space: nowrap;
    }
    .cbm-table tbody tr {
        border-bottom: 1px solid var(--cbm-card-border);
        transition: background 0.2s, transform 0.2s;
    }
    .cbm-table tbody tr:hover {
        background: var(--cbm-nav-hover);
    }
    .cbm-table td {
        padding: 1rem 1.5rem;
        color: var(--cbm-text-sub);
        vertical-align: middle;
    }
    .cbm-table td.fw-bold {
        color: var(--cbm-text);
        font-weight: 600;
    }
    .cbm-empty-state {
        padding: 4rem 2rem;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 1rem;
    }
    .cbm-empty-state svg {
        width: 3rem;
        height: 3rem;
        color: var(--cbm-text-muted);
        opacity: 0.5;
    }
    .cbm-empty-state h4 {
        font-size: 1.125rem;
        font-weight: 700;
        color: var(--cbm-text);
        margin: 0;
    }
    .cbm-empty-state p {
        font-size: 0.875rem;
        color: var(--cbm-text-sub);
        margin: 0;
    }

    /* ═══════════════════════════════════════════════════
       CSS VARIABLES — Dark (default) & Light
    ═══════════════════════════════════════════════════ */
    /* ═══════════════════════════════════════════════════
       DARK MODE (default) — Clean slate, calm & balanced
    ═══════════════════════════════════════════════════ */
    html {
        font-size: clamp(14px, 0.25vw + 13px, 16px);
        -webkit-text-size-adjust: 100%;
        text-size-adjust: 100%;
        overflow-x: clip;
    }
    :root {
        color-scheme: dark;
        /* Core Palette (Charcoal Dark + Refined Accents):
           - Background utama: #17161B
           - Surface / Card: #222127
           - Surface tinggi (modal, dropdown, bottom sheet): #2C2B33
           - Border / divider: #34333C
           - Lime (Highlight, Active, Primary): #D2FC59 (text: #17161B)
           - Biru terang: #5B7FFF / Biru kartu: #3F5FE0
           - Lavender gelap: #38366B / Lavender surface: #2E2D4D / Lavender terang (teks/ikon): #DAD9FB
           - Teks utama: #F5F5F7, Teks sekunder: #A09FAB, Teks disabled: #6B6A75
        */
        --cbm-blue:          #5B7FFF;
        --cbm-blue-strong:   #3F5FE0;
        --cbm-blue-light:    #6C8CFF;
        --cbm-blue-card:     #3F5FE0;
        --cbm-lime:          #D2FC59;
        --cbm-lime-text:     #17161B;
        --cbm-navy:          #222127;
        --cbm-charcoal:      #17161B;
        --cbm-surface:       #222127;
        --cbm-surface-high:  #2C2B33;
        --cbm-mist:          #DAD9FB;

        /* Lavender Accent System */
        --cbm-lavender:         #DAD9FB;
        --cbm-lavender-dark:    #38366B;
        --cbm-lavender-surface: #2E2D4D;
        --cbm-lavender-border:  #423F73;
        --cbm-lavender-text:    #DAD9FB;

        /* Status Colors (WCAG AA Compliant) */
        --cbm-status-success:      #3DDC97;
        --cbm-status-success-bg:   #123326;
        --cbm-status-success-text: #7BEBB8;

        --cbm-status-warning:      #FFB84D;
        --cbm-status-warning-bg:   #3A2A0E;
        --cbm-status-warning-text: #FFD08A;

        --cbm-status-danger:       #FF6B6B;
        --cbm-status-danger-bg:    #3A1A1C;
        --cbm-status-danger-text:  #FF9E9E;

        --cbm-status-info:         #5B7FFF;
        --cbm-status-info-bg:      #1E2447;
        --cbm-status-info-text:    #9DB2FF;

        --cbm-status-neutral:      #6B6A75;
        --cbm-status-neutral-bg:   #2C2B33;
        --cbm-status-neutral-text: #A09FAB;

        /* Backgrounds — True Charcoal Dark & Layered Surfaces */
        --cbm-bg:            #17161B;
        --cbm-sidebar-bg:    #17161B;
        --cbm-sidebar-w:     16.25rem;
        --cbm-topbar-bg:     rgba(23, 22, 27, .94);
        --cbm-card-bg:       #222127;
        --cbm-card-bg-elevated: #2C2B33;
        --cbm-card-bg-subtle:   rgba(245, 245, 247, .04);
        --cbm-card-border:   #34333C;
        --cbm-border:        #34333C;
        --cbm-border-subtle: rgba(52, 51, 60, .6);
        --cbm-card-shadow:   0 4px 16px rgba(0, 0, 0, .35);

        /* Text — High Contrast Crisp Hierarchy */
        --cbm-text:          #F5F5F7;
        --cbm-text-muted:    #A09FAB;
        --cbm-text-sub:      #6B6A75;
        --cbm-text-disabled: #6B6A75;

        /* Dividers / Hover */
        --cbm-divider:       #34333C;
        --cbm-nav-hover:     rgba(245, 245, 247, .06);
        --cbm-row-hover:     rgba(91, 127, 255, .08);
        --cbm-nav-active:    #2C2B33;
        --cbm-nav-active-t:  #F5F5F7;

        /* Inputs */
        --cbm-input-bg:      #17161B;
        --cbm-input-border:  #34333C;

        /* Overlays */
        --cbm-overlay-bg:    rgba(10, 10, 14, .75);

        /* Unified accents */
        --cbm-blue-glow:     rgba(91, 127, 255, .25);
        --cbm-indigo:        #5B7FFF;
        --cbm-green:         #3DDC97;
        --cbm-red:           #FF6B6B;
        --cbm-yellow:        #FFB84D;
        --cbm-purple:        #38366B;
        --cbm-cyan:          #5B7FFF;
        --cbm-teal:          #3DDC97;

        /* Stat accents */
        --cbm-stat-1:        #5B7FFF;
        --cbm-stat-2:        #D2FC59;
        --cbm-stat-3:        #38366B;
        --cbm-stat-4:        #6B6A75;

        /* Aliases & Fallbacks */
        --cbm-primary:          #D2FC59;
        --cbm-primary-text:     #17161B;
        --cbm-accent:           #5B7FFF;
        --cbm-text-accent:      #5B7FFF;
        --cbm-accent-purple:    #38366B;
        --cbm-text-main:        var(--cbm-text);
        --cbm-color-text:       var(--cbm-text);
        --cbm-color-text-muted: var(--cbm-text-muted);
        --cbm-color-border:     var(--cbm-border);
        --cbm-color-surface:    var(--cbm-card-bg);
        --cbm-color-primary:    #D2FC59;
        --cbm-bg-subtle:        rgba(245, 245, 247, .04);
        --cbm-bg-sub:           #222127;
        --cbm-bg-main:          var(--cbm-input-bg);

        --cbm-transition:    background .22s ease, color .22s ease, border-color .22s ease, box-shadow .22s ease;
    }

    /* ═══════════════════════════════════════════════════
       LIGHT MODE — Clean Airy Porcelain Canvas & Calibrated Bento Cards
    ═══════════════════════════════════════════════════ */
    .cbm-light {
        color-scheme: light;
        --cbm-bg:            #F6F7FB;
        --cbm-surface:       #FFFFFF;
        --cbm-surface-high:  #FFFFFF;
        --cbm-sidebar-bg:    #FFFFFF;
        --cbm-topbar-bg:     rgba(255, 255, 255, .92);
        --cbm-card-bg:       #FFFFFF;
        --cbm-card-bg-elevated: #FFFFFF;
        --cbm-card-bg-subtle:   #F4F6FC;
        --cbm-card-border:   #E5E8F4;
        --cbm-border:        #D8DDEC;
        --cbm-border-subtle: #EAEFF8;
        --cbm-card-shadow:   0 1px 2px rgba(23, 22, 27, .03), 0 8px 24px -4px rgba(37, 41, 67, .05);

        /* Text — Deep Charcoal / Navy #17161B & #252943 */
        --cbm-text:          #17161B;
        --cbm-text-muted:    #5E6484;
        --cbm-text-sub:      #848AA8;
        --cbm-text-disabled: #A09FAB;

        /* Dividers / Hover */
        --cbm-divider:       #E8ECF6;
        --cbm-nav-hover:     #F2F4FA;
        --cbm-row-hover:     #F5F7FC;
        --cbm-nav-active:    #17161B;
        --cbm-nav-active-t:  #FFFFFF;

        /* Inputs */
        --cbm-input-bg:      #F7F8FC;
        --cbm-input-border:  #E1E5F2;

        /* Overlays */
        --cbm-overlay-bg:    rgba(23, 22, 27, .42);

        /* Unified accents */
        --cbm-blue:          #365CF5;
        --cbm-blue-strong:   #2D50E6;
        --cbm-blue-light:    #5B7FFF;
        --cbm-blue-card:     #365CF5;
        --cbm-lime:          #CCF952;
        --cbm-lime-text:     #17161B;
        --cbm-navy:          #17161B;
        --cbm-mist:          #E5E8F4;
        --cbm-blue-glow:     rgba(54, 92, 245, .14);
        --cbm-indigo:        #365CF5;
        --cbm-green:         #15803d;
        --cbm-red:           #dc2626;
        --cbm-yellow:        #d97706;
        --cbm-purple:        #38366B;
        --cbm-cyan:          #365CF5;
        --cbm-teal:          #15803d;

        /* Lavender Accent System (FocusFlow Airy Periwinkle) */
        --cbm-lavender:         #DAD9FB;
        --cbm-lavender-dark:    #38366B;
        --cbm-lavender-surface: #E1E3FA;
        --cbm-lavender-border:  #CED1F7;
        --cbm-lavender-text:    #323062;

        /* Status Colors */
        --cbm-status-success:      #15803d;
        --cbm-status-success-bg:   rgba(22, 163, 74, .10);
        --cbm-status-success-text: #15803d;

        --cbm-status-warning:      #b45309;
        --cbm-status-warning-bg:   rgba(217, 119, 6, .10);
        --cbm-status-warning-text: #b45309;

        --cbm-status-danger:       #b91c1c;
        --cbm-status-danger-bg:    rgba(220, 38, 38, .08);
        --cbm-status-danger-text:  #b91c1c;

        --cbm-status-info:         #1d4ed8;
        --cbm-status-info-bg:      rgba(37, 99, 235, .10);
        --cbm-status-info-text:    #1d4ed8;

        --cbm-status-neutral:      #64748b;
        --cbm-status-neutral-bg:   #f1f5f9;
        --cbm-status-neutral-text: #475569;

        /* Aliases & Fallbacks */
        --cbm-primary:          #17161B;
        --cbm-primary-text:     #FFFFFF;
        --cbm-accent:           #3760F9;
        --cbm-text-accent:      #3760F9;
        --cbm-accent-purple:    #38366B;
        --cbm-text-main:        var(--cbm-text);
        --cbm-color-text:       var(--cbm-text);
        --cbm-color-text-muted: var(--cbm-text-muted);
        --cbm-color-border:     var(--cbm-border);
        --cbm-color-surface:    var(--cbm-card-bg);
        --cbm-color-primary:    #17161B;
        --cbm-bg-subtle:        #F4F5FB;
        --cbm-bg-sub:           #E8EBF5;
        --cbm-bg-main:          var(--cbm-input-bg);
    }

    /* ═══════════════════════════════════════════════════
       RESET & BASE
    ═══════════════════════════════════════════════════ */
    *, *::before, *::after {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
        scrollbar-width: none !important;
        -ms-overflow-style: none !important;
    }
    *::-webkit-scrollbar {
        display: none !important;
        width: 0 !important;
        height: 0 !important;
    }

    body {
        font-family: 'Helvetica Neue', Helvetica, Arial, -apple-system, BlinkMacSystemFont, sans-serif;
        font-size: 0.9rem;
        line-height: 1.55;
        letter-spacing: 0.004em;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
        background: var(--cbm-bg) !important;
        color: var(--cbm-text) !important;
        transition: var(--cbm-transition);
        overflow-x: clip;
    }
    body.cbm-sidebar-open {
        overflow: hidden;
        touch-action: none;
    }

    h1, h2, h3, h4, h5, h6,
    .mod-title,
    .mod-card-title,
    .cbm-modal-title,
    .cbm-sidebar-brand-name,
    .cbm-greeting,
    .cbm-section-label,
    .cbm-kpi-value,
    .mod-stat-value,
    .stat-value,
    .sa-stat-num,
    .cbm-card-title,
    .wf-kpi-v {
        font-family: 'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif;
        letter-spacing: -0.02em;
    }

    h1, .mod-title {
        font-weight: 700;
        line-height: 1.24;
    }
    h2, h3, .mod-card-title, .cbm-modal-title {
        font-weight: 700;
        line-height: 1.3;
    }
    p, .mod-subtitle, .mod-card-subtitle, .cbm-modal-subtitle, .stat-label, .stat-sub {
        font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
        line-height: 1.58;
    }

    /* ═══════════════════════════════════════════════════
       APP SHELL
    ═══════════════════════════════════════════════════ */
    .cbm-app { display: flex; min-height: 100vh; min-height: 100dvh; width: 100%; }

    /* ═══════════════════════════════════════════════════
       OVERLAY (mobile)
    ═══════════════════════════════════════════════════ */
    .cbm-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: var(--cbm-overlay-bg);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        z-index: 90;
        opacity: 0;
        transition: opacity .28s ease;
    }
    .cbm-overlay.cbm-visible {
        display: block;
        opacity: 1;
    }

    /* ═══════════════════════════════════════════════════
       SIDEBAR
    ═══════════════════════════════════════════════════ */
    .cbm-sidebar {
        position: fixed;
        top: 0; left: 0; bottom: 0;
        width: var(--cbm-sidebar-w);
        max-width: 84vw;
        background: var(--cbm-sidebar-bg);
        border-right: 1px solid var(--cbm-divider);
        display: flex;
        flex-direction: column;
        z-index: 100;
        padding-top: env(safe-area-inset-top, 0px);
        padding-bottom: env(safe-area-inset-bottom, 0px);
        transition: transform .3s cubic-bezier(.16,1,.3,1), background .3s ease, border-color .3s ease;
    }
    @media (max-width: 1023px) {
        .cbm-sidebar {
            width: min(var(--cbm-sidebar-w), 84vw);
            transform: translateX(-100%);
            box-shadow: 4px 0 2.5rem rgba(0,0,0,.35);
        }
        .cbm-sidebar.cbm-open { transform: translateX(0); }
    }
    @media (min-width: 1024px) {
        html.cbm-sidebar-collapsed .cbm-sidebar,
        body.cbm-sidebar-collapsed .cbm-sidebar {
            transform: translateX(-100%);
            box-shadow: none;
        }
        html.cbm-sidebar-collapsed .cbm-main,
        body.cbm-sidebar-collapsed .cbm-main {
            margin-left: 0;
        }
    }

    /* Sidebar header */
    .cbm-sidebar-header {
        display: flex;
        align-items: center;
        gap: .7rem;
        padding: 1.1rem 1rem 1rem;
        border-bottom: 1px solid var(--cbm-divider);
        flex-shrink: 0;
        position: relative;
    }
    .cbm-sidebar-toggle-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 2rem;
        height: 2rem;
        border-radius: 0.5rem;
        border: 1px solid var(--cbm-card-border);
        background: var(--cbm-input-bg);
        color: var(--cbm-text-muted);
        cursor: pointer;
        transition: all 0.15s ease;
        flex-shrink: 0;
        margin-left: auto;
    }
    .cbm-sidebar-toggle-btn:hover {
        background: var(--cbm-nav-hover);
        color: var(--cbm-text);
        border-color: var(--cbm-blue);
    }
    /* The logo sits on a quiet tile; no coloured glow behind a transparent mark */
    .cbm-sidebar-logo {
        width: 2.75rem; height: 2.75rem;
        padding: .3rem;
        background: var(--cbm-input-bg, rgba(255,255,255,.06));
        border: 1px solid var(--cbm-divider);
        border-radius: .85rem;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
        transition: transform .15s ease, border-color .15s ease;
    }
    .cbm-sidebar-logo:hover { transform: scale(1.04); border-color: var(--cbm-blue); }
    .cbm-sidebar-logo img { width: 100%; height: 100%; object-fit: contain; display: block; }
    .cbm-sidebar-brand { line-height: 1.2; min-width: 0; flex: 1; }
    .cbm-sidebar-brand-name {
        display: flex; flex-direction: column;
        font-size: .875rem;
        font-weight: 800;
        color: var(--cbm-text);
        letter-spacing: -.01em;
        line-height: 1.15;
    }
    .cbm-sidebar-brand-name .accent { color: var(--cbm-blue); }
    .cbm-sidebar-brand-sub {
        margin-top: .25rem;
        font-size: .625rem;
        color: var(--cbm-text-muted);
        font-weight: 700;
        letter-spacing: .08em;
        text-transform: uppercase;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Sidebar nav */
    .cbm-sidebar-nav {
        flex: 1;
        overflow-y: auto;
        padding: 1rem 1rem;
        display: flex;
        flex-direction: column;
        gap: .25rem;
        scrollbar-width: none;
    }
    .cbm-sidebar-nav::-webkit-scrollbar { display: none; }

    .cbm-nav-section-label {
        font-size: .6875rem;
        font-weight: 700;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: var(--cbm-text-sub);
        padding: .875rem .5rem .375rem;
    }

    .cbm-nav-item {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding: .625rem .5rem;
        border-radius: .75rem;
        color: var(--cbm-text-muted);
        text-decoration: none;
        font-size: .875rem;
        font-weight: 600;
        transition: background .15s ease, color .15s ease;
        position: relative;
        cursor: pointer;
        touch-action: manipulation;
    }
    button.cbm-nav-item {
        width: 100%;
        border: none;
        background: transparent;
        text-align: left;
        font-family: inherit;
        font-size: .875rem;
        color: inherit;
        line-height: inherit;
    }
    .cbm-nav-item svg {
        width: 1.125rem;
        height: 1.125rem;
        flex-shrink: 0;
        opacity: .82;
        transition: transform .2s cubic-bezier(0.34, 1.56, 0.64, 1), opacity .15s ease, color .15s ease;
    }
    .cbm-nav-item:hover {
        background: var(--cbm-nav-hover);
        color: var(--cbm-text);
    }
    .cbm-nav-item:hover svg {
        opacity: 1;
        transform: translateX(2px) scale(1.12);
        color: var(--cbm-blue, #5B7FFF);
    }
    .cbm-nav-item.cbm-active {
        background: var(--cbm-card-bg-elevated, #2C2B33);
        color: var(--cbm-text, #F5F5F7);
        border: 1px solid var(--cbm-card-border);
    }
    .cbm-nav-item.cbm-active svg {
        opacity: 1;
        transform: scale(1.05);
        color: var(--cbm-lime, #D2FC59);
    }
    .cbm-nav-item.cbm-active::before {
        content: '';
        position: absolute;
        left: 0; top: 20%; bottom: 20%;
        width: 3px;
        background: var(--cbm-lime, #D2FC59);
        border-radius: 0 2px 2px 0;
    }
    .cbm-light .cbm-nav-item.cbm-active {
        background: #EEF0F8;
        color: #17161B;
        border-color: #DEE0ED;
    }
    .cbm-light .cbm-nav-item.cbm-active svg {
        color: #3760F9;
    }
    .cbm-light .cbm-nav-item.cbm-active::before {
        background: #3760F9;
    }
    .cbm-nav-badge {
        margin-left: auto;
        background: var(--cbm-blue);
        color: white;
        font-size: .6875rem;
        font-weight: 700;
        padding: .1rem .4rem;
        border-radius: 62.4375rem;
        line-height: 1.4;
    }

    /* Sidebar footer */
    .cbm-sidebar-footer {
        padding: 1rem .875rem;
        border-top: 1px solid var(--cbm-divider);
        flex-shrink: 0;
    }
    .cbm-user-card {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding: .625rem .75rem;
        border-radius: .875rem;
        background: var(--cbm-nav-hover);
        cursor: pointer;
        transition: background .15s;
    }
    .cbm-user-card:hover { background: var(--cbm-nav-hover); }
    .cbm-user-avatar {
        width: 2.25rem; height: 2.25rem;
        border-radius: .65rem;
        background: var(--cbm-nav-active);
        border: 1px solid var(--cbm-border);
        display: flex; align-items: center; justify-content: center;
        color: var(--cbm-nav-active-t);
        font-weight: 800;
        font-size: .8125rem;
        flex-shrink: 0;
    }
    .cbm-user-name {
        font-size: .875rem;
        font-weight: 700;
        color: var(--cbm-text);
        line-height: 1.2;
    }
    .cbm-user-role {
        font-size: .6875rem;
        color: var(--cbm-text-muted);
        font-weight: 500;
    }
    .cbm-user-card svg { width: 1rem; height: 1rem; color: var(--cbm-text-sub); margin-left: auto; }

    /* ═══════════════════════════════════════════════════
       MAIN AREA
    ═══════════════════════════════════════════════════ */
    .cbm-main {
        flex: 1;
        min-width: 0;   /* lets wide tables scroll inside their card instead of stretching the whole page on phones */
        margin-left: var(--cbm-sidebar-w);
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        min-height: 100dvh;
        transition: margin-left .3s cubic-bezier(.16,1,.3,1);
    }
    @media (max-width: 1023px) { .cbm-main { margin-left: 0; } }

    /* ═══════════════════════════════════════════════════
       TOPBAR
    ═══════════════════════════════════════════════════ */
    .cbm-topbar {
        position: sticky;
        top: 0;
        z-index: 80;
        min-height: 4rem;
        background: var(--cbm-topbar-bg);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border-bottom: 1px solid var(--cbm-divider);
        display: flex;
        align-items: center;
        padding: env(safe-area-inset-top, 0px) clamp(.875rem, 2.2vw, 1.5rem) 0;
        gap: clamp(.45rem, 1.2vw, .75rem);
        transition: var(--cbm-transition);
    }
    @media (max-width: 639px) {
        .cbm-topbar { min-height: 3.5rem; }
    }

    /* Hamburger / Sidebar Toggle */
    .cbm-hamburger {
        display: flex;
        width: 2.25rem; height: 2.25rem;
        align-items: center; justify-content: center;
        border: 1px solid var(--cbm-card-border);
        background: var(--cbm-input-bg);
        border-radius: .5rem;
        cursor: pointer;
        color: var(--cbm-text-muted);
        transition: background .15s, color .15s, border-color .15s;
        flex-shrink: 0;
    }
    .cbm-hamburger:hover { background: var(--cbm-nav-hover); color: var(--cbm-text); border-color: var(--cbm-blue); }
    .cbm-hamburger svg { width: 1.25rem; height: 1.25rem; }

    /* Search */
    .cbm-search {
        flex: 1;
        max-width: 22rem;
        position: relative;
    }
    .cbm-search-icon {
        position: absolute;
        left: .75rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--cbm-text-sub);
        pointer-events: none;
    }
    .cbm-search-icon svg { width: 1rem; height: 1rem; }
    .cbm-search input {
        width: 100%;
        background: var(--cbm-input-bg);
        border: 1px solid var(--cbm-input-border);
        border-radius: .625rem;
        padding: .5rem .75rem .5rem 2.25rem;
        font-family: inherit;
        font-size: .875rem;
        color: var(--cbm-text);
        outline: none;
        transition: var(--cbm-transition);
    }
    .cbm-search input::placeholder { color: var(--cbm-text-sub); }
    .cbm-search input:focus {
        border-color: var(--cbm-blue);
        background: var(--cbm-card-bg);
        box-shadow: 0 0 0 3px var(--cbm-blue-glow);
    }
    @media (max-width: 640px) { .cbm-search { display: none; } }

    .cbm-topbar-spacer { flex: 1; }

    /* Topbar actions */
    .cbm-topbar-actions {
        display: flex;
        align-items: center;
        gap: .5rem;
    }
    .cbm-icon-btn {
        width: 2.25rem; height: 2.25rem;
        display: flex; align-items: center; justify-content: center;
        border: none;
        background: var(--cbm-input-bg);
        border-radius: .625rem;
        cursor: pointer;
        color: var(--cbm-text-muted);
        transition: background .15s, color .15s;
        position: relative;
    }
    .cbm-icon-btn:hover { background: var(--cbm-nav-hover); color: var(--cbm-text); }
    .cbm-icon-btn svg { width: 1.125rem; height: 1.125rem; }
    .cbm-notif-badge {
        position: absolute;
        top: -0.125rem; right: -0.125rem;
        min-width: 1.125rem;
        height: 1.125rem;
        padding: 0 0.25rem;
        background: #f43f5e;
        color: white;
        border-radius: 624.9375rem;
        font-size: 0.65rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid var(--cbm-topbar-bg);
    }

    /* Topbar user */
    .cbm-topbar-user {
        display: flex;
        align-items: center;
        gap: .625rem;
        padding: .375rem .75rem .375rem .375rem;
        border-radius: .75rem;
        cursor: pointer;
        background: var(--cbm-input-bg);
        border: 1px solid var(--cbm-input-border);
        transition: var(--cbm-transition);
        margin-left: .25rem;
    }
    .cbm-topbar-user:hover { background: var(--cbm-nav-hover); }
    .cbm-topbar-avatar {
        width: 1.875rem; height: 1.875rem;
        border-radius: .5rem;
        background: var(--cbm-nav-active);
        border: 1px solid var(--cbm-border);
        display: flex; align-items: center; justify-content: center;
        color: var(--cbm-nav-active-t);
        font-weight: 800;
        font-size: .6875rem;
        flex-shrink: 0;
    }
    .cbm-topbar-uname {
        font-size: .8125rem;
        font-weight: 700;
        color: var(--cbm-text);
        white-space: nowrap;
    }
    @media (max-width: 480px) { .cbm-topbar-uname { display: none; } }
    .cbm-topbar-user svg { width: 1rem; height: 1rem; color: var(--cbm-text-sub); }

    /* Dropdowns */
    .cbm-dropdown-container {
        position: relative;
    }
    .cbm-dropdown-menu {
        position: absolute;
        top: calc(100% + 0.5rem);
        right: 0;
        background: var(--cbm-sidebar-bg); /* Use solid background */
        border: 1px solid var(--cbm-card-border);
        box-shadow: var(--cbm-card-shadow);
        border-radius: 1rem;
        min-width: 14rem;
        max-width: min(20rem, calc(100vw - 1.5rem));
        padding: 0.5rem;
        z-index: 9999;
        /* backdrop-filter: blur(12px); not needed with solid bg */
    }
    .cbm-dropdown-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.625rem 0.75rem;
        border-radius: 0.5rem;
        color: var(--cbm-text);
        text-decoration: none;
        font-size: 0.875rem;
        font-weight: 500;
        transition: var(--cbm-transition);
        cursor: pointer;
        width: 100%;
        text-align: left;
        border: none;
        background: transparent;
    }
    .cbm-dropdown-item:hover {
        background: var(--cbm-nav-hover);
        color: var(--cbm-blue);
    }
    .cbm-dropdown-item svg { width: 1.125rem; height: 1.125rem; color: var(--cbm-text-sub); }
    .cbm-dropdown-item:hover svg { color: var(--cbm-blue); }
    .cbm-dropdown-divider {
        height: 1px;
        background: var(--cbm-divider);
        margin: 0.25rem 0;
    }
    .cbm-dropdown-header {
        padding: 0.5rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 700;
        color: var(--cbm-text-muted);
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    /* ═══════════════════════════════════════════════════
       PAGE CONTENT WRAPPER (Fluid All-Device Measure)
    ═══════════════════════════════════════════════════ */
    .cbm-content {
        flex: 1;
        display: flex;
        flex-direction: column;
        padding: clamp(1rem, 2.2vw, 1.75rem) clamp(.875rem, 2.2vw, 1.75rem) clamp(1.75rem, 3vw, 2.5rem);
        max-width: 1720px;
        width: 100%;
        margin-inline: auto;
        position: relative;
        min-width: 0;
    }
    .cbm-content > div {
        min-width: 0;
        max-width: 100%;
        width: 100%;
    }

    /* ═══════════════════════════════════════════════════
       CABIN MAINTENANCE MODULE — Shared Styles (v2 Colorful)
    ═══════════════════════════════════════════════════ */

    /* ── Page Header ── */
    .mod-header {
        display: flex; align-items: center; justify-content: space-between;
        gap: clamp(.75rem, 1.6vw, 1.25rem); margin-bottom: clamp(1rem, 2vw, 1.5rem); flex-wrap: wrap;
    }
    .mod-title-block { min-width: 0; flex: 1 1 16rem; }
    .mod-title-accent {
        display: inline-flex;
        align-items: center;
        gap: .42rem;
        font-size: .6875rem; font-weight: 800; letter-spacing: .09em; text-transform: uppercase;
        padding: .26rem .75rem; border-radius: 999px; margin-bottom: .5rem;
    }
    .mod-title-accent::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: var(--cbm-lime, #D2FC59);
        box-shadow: 0 0 8px rgba(210, 252, 89, .7);
        flex-shrink: 0;
    }
    .mod-title-accent-blue,
    .mod-title-accent-green,
    .mod-title-accent-orange,
    .mod-title-accent-purple,
    .mod-title-accent-lavender {
        background: rgba(218, 217, 251, .08);
        color: var(--cbm-lavender, #DAD9FB);
        border: 1px solid rgba(218, 217, 251, .16);
        font-weight: 800;
    }
    .cbm-light .mod-title-accent-blue,
    .cbm-light .mod-title-accent-green,
    .cbm-light .mod-title-accent-orange,
    .cbm-light .mod-title-accent-purple,
    .cbm-light .mod-title-accent-lavender {
        background: #E8EAF8;
        color: #2E2D4D;
        border-color: #D2D5F3;
    }
    .cbm-light .mod-title-accent::before {
        background: #365CF5;
        box-shadow: 0 0 0 3px rgba(54, 92, 245, .15);
    }
    .mod-title {
        font-family: 'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif;
        font-size: clamp(1.35rem, 2.2vw, 1.65rem);
        font-weight: 700; color: var(--cbm-text);
        letter-spacing: -.02em; line-height: 1.25;
    }
    .mod-subtitle {
        font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
        font-size: .85rem; color: var(--cbm-text-muted); margin-top: .25rem; font-weight: 400; line-height: 1.55;
    }
    .mod-actions { display: flex; gap: .5rem; align-items: center; flex-shrink: 0; flex-wrap: wrap; }

    /* ── Pill Tabs (.ch-tabs, .ch-tab, .cbm-tabs, .cbm-tab) ── */
    .ch-tabs, .cbm-tabs {
        display: flex; gap: .5rem; overflow-x: auto;
        padding-bottom: .35rem; margin-bottom: 1.25rem;
        -webkit-overflow-scrolling: touch; scrollbar-width: none;
        align-items: center;
    }
    .ch-tabs::-webkit-scrollbar, .cbm-tabs::-webkit-scrollbar { display: none; }
    .ch-tab, .cbm-tab {
        flex: 0 0 auto; display: inline-flex; align-items: center; gap: .45rem;
        border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg);
        color: var(--cbm-text-muted); border-radius: 999px;
        padding: .5rem 1.15rem; font-size: .8125rem; font-weight: 700;
        cursor: pointer; font-family: inherit;
        transition: all .2s cubic-bezier(.4,0,.2,1);
        white-space: nowrap; text-decoration: none;
    }
    .ch-tab:hover, .cbm-tab:hover {
        color: var(--cbm-text); background: var(--cbm-nav-hover);
        border-color: var(--cbm-border);
    }
    .ch-tab.on, .ch-tab.active, .cbm-tab.on, .cbm-tab.active {
        background: var(--cbm-lime, #D2FC59);
        color: var(--cbm-lime-text, #17161B);
        border-color: transparent;
        font-weight: 800;
        box-shadow: 0 4px 12px rgba(210, 252, 89, .25);
    }
    .cbm-light .ch-tab.on, .cbm-light .ch-tab.active, .cbm-light .cbm-tab.on, .cbm-light .cbm-tab.active {
        background: #17161B;
        color: #FFFFFF;
        border-color: #17161B;
        box-shadow: 0 2px 8px rgba(23, 22, 27, .15);
    }
    .ch-tab svg, .cbm-tab svg { width: 1rem; height: 1rem; flex-shrink: 0; }

    /* When placed directly inside a mod-card, give proper inset padding and border */
    .mod-card > .cbm-tabs, .mod-card > .ch-tabs {
        padding: .85rem 1.25rem;
        margin-bottom: 0;
        border-bottom: 1px solid var(--cbm-card-border);
        background: var(--cbm-bg-subtle);
    }

    /* ── Shared Workflow / Module Tabs, Buttons & Badges (.wf-*) ── */
    .wf-tabs { display: flex; flex-wrap: wrap; gap: .45rem; border-bottom: 1px solid var(--cbm-divider); padding-bottom: .65rem; align-items: center; }
    .wf-tab {
        position: relative; display: inline-flex; align-items: center; gap: .45rem;
        border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg);
        color: var(--cbm-text-muted); padding: .5rem 1.05rem; border-radius: 999px;
        font-size: .82rem; font-weight: 700; cursor: pointer; font-family: inherit;
        transition: all .15s ease; text-decoration: none; white-space: nowrap;
    }
    .wf-tab:hover { color: var(--cbm-text); background: var(--cbm-nav-hover); border-color: var(--cbm-blue); }
    .wf-tab.on, .wf-tab.active {
        background: var(--cbm-lime, #D2FC59); color: #17161B;
        border-color: transparent; font-weight: 800;
        box-shadow: 0 2px 10px rgba(210, 252, 89, .22);
    }
    .cbm-light .wf-tab.on, .cbm-light .wf-tab.active {
        background: #17161B; color: #FFFFFF; border-color: #17161B;
        box-shadow: 0 2px 8px rgba(23, 22, 27, .15);
    }
    .wf-tab-count {
        display: inline-flex; align-items: center; justify-content: center;
        font-size: .7rem; font-weight: 800; line-height: 1.2;
        background: var(--cbm-bg-subtle); color: var(--cbm-text);
        padding: .12rem .48rem; border-radius: 999px;
        font-variant-numeric: tabular-nums;
    }
    .wf-tab.on .wf-tab-count { background: #17161B; color: #D2FC59; }
    .cbm-light .wf-tab.on .wf-tab-count { background: #D2FC59; color: #17161B; }

    .wf-badge {
        display: inline-flex; align-items: center; gap: .25rem;
        padding: .2rem .6rem; border-radius: 999px;
        font-size: .72rem; font-weight: 700; white-space: nowrap; line-height: 1.25;
    }
    .wf-badge-neutral, .wf-badge-cancelled { background: var(--cbm-status-neutral-bg, #2C2B33); color: var(--cbm-status-neutral-text, #A09FAB); border: 1px solid var(--cbm-border, #34333C); }
    .wf-badge-success, .wf-badge-approved, .wf-badge-tr, .wf-badge-spd { background: var(--cbm-status-success-bg, #123326); color: var(--cbm-status-success-text, #7BEBB8); border: 1px solid rgba(61, 220, 151, .3); }
    .wf-badge-warning, .wf-badge-pending, .wf-badge-asm, .wf-badge-cuti { background: var(--cbm-status-warning-bg, #3A2A0E); color: var(--cbm-status-warning-text, #FFD08A); border: 1px solid rgba(255, 184, 77, .3); }
    .wf-badge-danger, .wf-badge-rejected, .wf-badge-sakit { background: var(--cbm-status-danger-bg, #3A1A1C); color: var(--cbm-status-danger-text, #FF9E9E); border: 1px solid rgba(255, 107, 107, .3); }
    .wf-badge-info { background: var(--cbm-status-info-bg, #1E2447); color: var(--cbm-status-info-text, #9DB2FF); border: 1px solid rgba(91, 127, 255, .3); }

    .wf-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: .35rem;
        border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg);
        color: var(--cbm-text); padding: .45rem .9rem; border-radius: .65rem;
        font-size: .8rem; font-weight: 600; cursor: pointer; font-family: inherit;
        transition: all .15s ease; text-decoration: none; white-space: nowrap;
    }
    .wf-btn:hover { border-color: var(--cbm-blue); background: var(--cbm-nav-hover); }
    .wf-btn-xs { padding: .28rem .65rem; font-size: .73rem; border-radius: .5rem; }
    .wf-btn-primary { background: var(--cbm-lime, #D2FC59); color: #17161B; border-color: transparent; font-weight: 800; }
    .cbm-light .wf-btn-primary { background: #17161B; color: #FFFFFF; border-color: #17161B; }
    .wf-btn-success { background: var(--cbm-status-success-bg, #123326); color: var(--cbm-status-success-text, #7BEBB8); border: 1px solid rgba(61, 220, 151, .3); font-weight: 700; }
    .wf-btn-warn { background: var(--cbm-status-warning-bg, #3A2A0E); color: var(--cbm-status-warning-text, #FFD08A); border: 1px solid rgba(255, 184, 77, .3); font-weight: 700; }
    .wf-btn-danger { background: var(--cbm-status-danger-bg, #3A1A1C); color: var(--cbm-status-danger-text, #FF9E9E); border: 1px solid rgba(255, 107, 107, .3); font-weight: 700; }

    /* ── KPI Summary Cards (.cbm-kpi-card) — Clean Bento Style ── */
    .cbm-kpi-card {
        background: var(--cbm-card-bg);
        border: 1px solid var(--cbm-card-border);
        border-radius: 1.125rem;
        padding: 1.15rem 1.25rem;
        box-shadow: var(--cbm-card-shadow);
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
    }
    .cbm-kpi-card:hover {
        transform: translateY(-2px);
        border-color: var(--cbm-blue);
    }
    .cbm-kpi-blue,
    .cbm-kpi-green,
    .cbm-kpi-orange,
    .cbm-kpi-red,
    .cbm-kpi-purple,
    .cbm-kpi-pink,
    .cbm-kpi-cyan { border-left: 1px solid var(--cbm-card-border); }
    .cbm-kpi-icon-badge {
        width: 2.25rem; height: 2.25rem; border-radius: .75rem;
        display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        background: var(--cbm-bg-subtle); color: var(--cbm-blue);
    }

    /* ── Buttons ── */
    .mod-btn-outline,
    .mod-btn-secondary {
        display: inline-flex; align-items: center; justify-content: center; gap: .4rem;
        background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border);
        color: var(--cbm-text); padding: .525rem 1rem;
        border-radius: .75rem; font-size: .8125rem; font-weight: 600;
        text-decoration: none; cursor: pointer; font-family: inherit;
        transition: all .18s ease;
        white-space: nowrap;
    }
    .mod-btn-outline:hover,
    .mod-btn-secondary:hover {
        border-color: var(--cbm-blue); color: var(--cbm-blue);
        background: var(--cbm-nav-hover);
    }
    .mod-btn-outline:active,
    .mod-btn-secondary:active { transform: translateY(0); box-shadow: none; }
    .mod-btn-outline:disabled,
    .mod-btn-secondary:disabled {
        opacity: .6;
        cursor: not-allowed;
        transform: none !important;
        box-shadow: none !important;
    }
    .mod-btn-outline svg,
    .mod-btn-secondary svg { width: 1rem; height: 1rem; flex-shrink: 0; }

    .mod-btn-primary,
    .cbm-btn-primary {
        display: inline-flex; align-items: center; justify-content: center; gap: .4rem;
        background: var(--cbm-lime, #D2FC59);
        color: var(--cbm-lime-text, #17161B); border: 1px solid transparent;
        padding: .525rem 1.1rem; border-radius: .75rem;
        font-size: .8125rem; font-weight: 800; cursor: pointer; font-family: inherit;
        box-shadow: 0 2px 10px rgba(210, 252, 89, .25);
        transition: all .18s ease;
        white-space: nowrap;
    }
    .mod-btn-primary:hover,
    .cbm-btn-primary:hover { filter: brightness(0.95); transform: translateY(-1px); box-shadow: 0 4px 14px rgba(210, 252, 89, .35); }
    .cbm-light .mod-btn-primary,
    .cbm-light .cbm-btn-primary {
        background: #17161B;
        color: #FFFFFF;
        border-color: #17161B;
        box-shadow: 0 2px 8px rgba(23, 22, 27, .15);
    }
    .cbm-light .mod-btn-primary:hover,
    .cbm-light .cbm-btn-primary:hover { filter: brightness(1.1); }
    .mod-btn-primary:active,
    .cbm-btn-primary:active { transform: translateY(0); }
    .mod-btn-primary:disabled,
    .cbm-btn-primary:disabled { opacity: .6; cursor: not-allowed; transform: none !important; box-shadow: none !important; }
    .mod-btn-primary svg,
    .cbm-btn-primary svg { width: 1rem; height: 1rem; flex-shrink: 0; }

    /* ── Card ── */
    .mod-card,
    .cbm-card {
        background: var(--cbm-card-bg);
        border: 1px solid var(--cbm-card-border);
        border-radius: 1.125rem;
        box-shadow: var(--cbm-card-shadow);
        overflow: hidden;
        min-width: 0;
        max-width: 100%;
        transition: box-shadow .22s ease, border-color .22s ease;
    }
    .mod-card:hover,
    .cbm-card:hover { box-shadow: 0 6px 20px rgba(10, 12, 24, .22); }
    .cbm-light .mod-card:hover,
    .cbm-light .cbm-card:hover { box-shadow: 0 6px 20px rgba(37, 41, 67, .06); }

    /* Card inner padding helpers */
    .mod-card-pad { padding: 1.25rem 1.5rem; }
    .mod-card-header {
        padding: 1.1rem 1.35rem 0.85rem;
        border-bottom: 1px solid var(--cbm-divider);
        display: flex; align-items: center; justify-content: space-between;
        flex-wrap: wrap; gap: .5rem;
    }
    .mod-card-title { font-size: 1.025rem; font-weight: 700; color: var(--cbm-text); margin: 0; letter-spacing: -.01em; }
    .mod-card-subtitle { font-size: .8rem; color: var(--cbm-text-muted); margin: .2rem 0 0; font-weight: 500; }

    /* Clean uniform cards without rainbow top borders */
    .mod-card-accent-blue,
    .mod-card-accent-green,
    .mod-card-accent-orange,
    .mod-card-accent-purple { border-top: 1px solid var(--cbm-card-border); }
    .cbm-light .mod-card-accent-blue,
    .cbm-light .mod-card-accent-green,
    .cbm-light .mod-card-accent-orange,
    .cbm-light .mod-card-accent-purple { border-top-color: var(--cbm-card-border); }

    /* ── Toolbar ── */
    .mod-toolbar {
        display: flex; align-items: center; justify-content: space-between;
        gap: .75rem; padding: 1rem 1.25rem;
        border-bottom: 1px solid var(--cbm-divider);
        flex-wrap: wrap;
    }
    .mod-search-wrap { position: relative; }
    .mod-search-wrap svg {
        position: absolute; left: .75rem; top: 50%; transform: translateY(-50%);
        width: .875rem; height: .875rem; color: var(--cbm-text-sub); pointer-events: none;
    }
    .mod-search-input {
        background: var(--cbm-input-bg); border: 1px solid var(--cbm-input-border);
        color: var(--cbm-text); padding: .5rem .875rem .5rem 2.25rem;
        border-radius: .75rem; font-size: .875rem; font-family: inherit;
        width: clamp(180px, 30vw, 260px);
        outline: none; transition: border-color .2s, box-shadow .2s;
    }
    .mod-search-input:focus { border-color: var(--cbm-blue); box-shadow: 0 0 0 3px var(--cbm-blue-glow); }
    .mod-search-input::placeholder { color: var(--cbm-text-sub); }

    .mod-record-count {
        font-size: .75rem; font-weight: 700; color: var(--cbm-text-muted);
        background: var(--cbm-input-bg); border: 1px solid var(--cbm-input-border);
        padding: .35rem .75rem; border-radius: 62.4375rem;
        white-space: nowrap;
    }

    /* ── Form Controls & Search Inputs ── */
    .cbm-input-control,
    .cbm-select-control,
    .cbm-search-input {
        background-color: var(--cbm-input-bg);
        border: 1px solid var(--cbm-input-border);
        border-radius: 0.65rem;
        padding: 0.45rem 0.75rem;
        font-size: 0.8125rem;
        font-family: inherit;
        color: var(--cbm-text);
        outline: none;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .cbm-select-control {
        padding-right: 2.25rem;
        font-weight: 600;
        appearance: none;
        -webkit-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23A6ABC8' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 0.75rem center;
    }
    .cbm-select-control:focus,
    .cbm-input-control:focus,
    .cbm-search-input:focus {
        border-color: var(--cbm-blue);
        box-shadow: 0 0 0 3px var(--cbm-blue-glow);
    }
    .cbm-select-control option,
    .cbm-form-select option,
    select.mod-search-input option,
    select.mod-input-plain option,
    select option {
        background-color: var(--cbm-card-bg);
        color: var(--cbm-text);
    }
    .cbm-light .cbm-select-control,
    .cbm-light .cbm-input-control,
    .cbm-light .cbm-search-input,
    .cbm-light .mod-search-input,
    .cbm-light .cbm-form-input,
    .cbm-light .cbm-form-select,
    .cbm-light .cbm-form-textarea {
        background-color: #ffffff !important;
        border-color: #DEE0ED !important;
        color: #252943 !important;
    }
    .cbm-light .cbm-select-control,
    .cbm-light .cbm-form-select {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23252943' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat !important;
        background-position: right 0.75rem center !important;
        background-size: 12px 12px !important;
    }
    .cbm-select-wrap .cbm-form-select,
    .cbm-light .cbm-select-wrap .cbm-form-select {
        background-image: none !important;
    }
    .cbm-light .cbm-select-control option,
    .cbm-light .cbm-form-select option,
    .cbm-light select.mod-search-input option,
    .cbm-light select.mod-input-plain option,
    .cbm-light select option {
        background-color: #ffffff !important;
        color: #252943 !important;
    }
    .cbm-light .cbm-input-control::placeholder,
    .cbm-light .cbm-search-input::placeholder,
    .cbm-light .mod-search-input::placeholder,
    .cbm-light .cbm-form-input::placeholder,
    .cbm-light .cbm-form-textarea::placeholder {
        color: #848AA8 !important;
    }

    /* ── SweetAlert Dark & Light Support ── */
    .swal2-popup {
        background: var(--cbm-card-bg, #222127) !important;
        color: var(--cbm-text, #F5F5F7) !important;
        border: 1px solid var(--cbm-card-border, #34333C) !important;
        box-shadow: 0 1.25rem 3.5rem rgba(0, 0, 0, .5) !important;
        border-radius: 1.15rem !important;
    }
    .swal2-title {
        color: var(--cbm-text, #F5F5F7) !important;
        font-family: 'Montserrat', 'Helvetica Neue', Helvetica, Arial, sans-serif !important;
        font-weight: 700 !important;
    }
    .swal2-html-container {
        color: var(--cbm-text-muted, #A09FAB) !important;
    }
    .swal2-toast {
        background: var(--cbm-card-bg, #222127) !important;
        color: var(--cbm-text, #F5F5F7) !important;
        border: 1px solid var(--cbm-card-border, #34333C) !important;
        box-shadow: 0 12px 32px rgba(0, 0, 0, .38) !important;
        border-radius: 1rem !important;
    }
    .cbm-light .swal2-popup,
    .cbm-light .swal2-toast {
        background: #FFFFFF !important;
        color: #17161B !important;
        border: 1px solid #DEE2F2 !important;
        box-shadow: 0 16px 40px -8px rgba(37, 41, 67, 0.16), 0 4px 12px -2px rgba(37, 41, 67, 0.06) !important;
    }
    .cbm-light .swal2-title {
        color: #17161B !important;
    }
    .cbm-light .swal2-html-container {
        color: #5E6484 !important;
    }
    .cbm-light .swal2-timer-progress-bar {
        background: #355BF5 !important;
    }

    /* ── Theme Toggle Button Sun/Moon Display ── */
    #cbm-app-sun { display: block; }
    #cbm-app-moon { display: none; }
    .cbm-light #cbm-app-sun { display: none !important; }
    .cbm-light #cbm-app-moon { display: block !important; }

    /* ── Stat Cards (Unified Minimalist Bento Palette) ── */
    .cbm-stat-card-green,
    .cbm-stat-card-blue,
    .cbm-stat-card-amber,
    .cbm-stat-card-red {
        background: var(--cbm-card-bg);
        border: 1px solid var(--cbm-card-border);
        border-radius: 1.125rem;
    }
    .cbm-stat-card-green .stat-label,
    .cbm-stat-card-blue .stat-label,
    .cbm-stat-card-amber .stat-label,
    .cbm-stat-card-red .stat-label { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--cbm-text-muted); }
    .cbm-stat-card-green .stat-value,
    .cbm-stat-card-blue .stat-value,
    .cbm-stat-card-amber .stat-value,
    .cbm-stat-card-red .stat-value { font-size: 1.75rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.25rem; }
    .cbm-stat-card-green .stat-sub,
    .cbm-stat-card-blue .stat-sub,
    .cbm-stat-card-amber .stat-sub,
    .cbm-stat-card-red .stat-sub { font-size: 0.75rem; color: var(--cbm-text-muted); margin-top: 0.35rem; }

    .cbm-light .cbm-stat-card-green,
    .cbm-light .cbm-stat-card-blue,
    .cbm-light .cbm-stat-card-amber,
    .cbm-light .cbm-stat-card-red {
        background: #FFFFFF;
        border: 1px solid #DEE0ED;
        box-shadow: var(--cbm-card-shadow);
    }
    .cbm-light .cbm-stat-card-green .stat-label,
    .cbm-light .cbm-stat-card-blue .stat-label,
    .cbm-light .cbm-stat-card-amber .stat-label,
    .cbm-light .cbm-stat-card-red .stat-label { color: #5E6484; }
    .cbm-light .cbm-stat-card-green .stat-value,
    .cbm-light .cbm-stat-card-blue .stat-value,
    .cbm-light .cbm-stat-card-amber .stat-value,
    .cbm-light .cbm-stat-card-red .stat-value { color: #252943; }
    .cbm-light .cbm-stat-card-green .stat-sub,
    .cbm-light .cbm-stat-card-blue .stat-sub,
    .cbm-light .cbm-stat-card-amber .stat-sub,
    .cbm-light .cbm-stat-card-red .stat-sub { color: #848AA8; }

    /* ── Table (Always Scrollable Vertically & Horizontally — No Page Buttons) ── */
    .mod-table-wrap,
    .cbm-table-wrapper,
    .cbm-table-scroll,
    .kd-wrap {
        overflow-x: auto;
        overflow-y: auto;
        max-height: 68vh;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin !important;
        scrollbar-color: var(--cbm-border) transparent !important;
        -ms-overflow-style: auto !important;
        position: relative;
    }
    nav[aria-label="Pagination Navigation"],
    nav[role="navigation"][aria-label*="Pagination"] {
        display: none !important;
    }
    .mod-pagination {
        display: block;
        width: 100%;
    }
    .cbm-scroll-sentinel {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: .65rem;
        padding: .75rem 1rem;
        border-top: 1px solid var(--cbm-divider);
        font-size: .78rem;
        color: var(--cbm-text-muted);
    }
    .cbm-scroll-sentinel.cbm-scroll-cap {
        justify-content: center;
        text-align: center;
    }
    .cbm-scroll-loading {
        display: none;
        align-items: center;
        gap: .45rem;
        font-weight: 600;
        color: var(--cbm-blue);
    }
    .cbm-scroll-sentinel.is-loading .cbm-scroll-loading {
        display: inline-flex;
    }
    .cbm-scroll-sentinel.is-loading .cbm-scroll-btn {
        display: none;
    }
    .cbm-scroll-spinner {
        width: .9rem;
        height: .9rem;
        border-radius: 999px;
        border: 2px solid var(--cbm-divider);
        border-top-color: var(--cbm-blue);
        animation: cbmScrollSpin .7s linear infinite;
    }
    @keyframes cbmScrollSpin {
        to { transform: rotate(360deg); }
    }
    .cbm-scroll-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: .35rem .8rem;
        border-radius: .6rem;
        border: 1px solid var(--cbm-card-border);
        background: var(--cbm-input-bg);
        color: var(--cbm-text);
        font-size: .76rem;
        font-weight: 700;
        cursor: pointer;
        transition: border-color .15s ease, color .15s ease;
    }
    .cbm-scroll-btn:hover {
        border-color: var(--cbm-blue);
        color: var(--cbm-blue);
    }
    .mod-table-wrap::-webkit-scrollbar,
    .cbm-table-wrapper::-webkit-scrollbar,
    .cbm-table-scroll::-webkit-scrollbar,
    .kd-wrap::-webkit-scrollbar {
        display: block !important;
        height: 6px !important;
        width: 6px !important;
    }
    .mod-table-wrap::-webkit-scrollbar-track,
    .cbm-table-wrapper::-webkit-scrollbar-track,
    .cbm-table-scroll::-webkit-scrollbar-track,
    .kd-wrap::-webkit-scrollbar-track {
        background: transparent !important;
    }
    .mod-table-wrap::-webkit-scrollbar-thumb,
    .cbm-table-wrapper::-webkit-scrollbar-thumb,
    .cbm-table-scroll::-webkit-scrollbar-thumb,
    .kd-wrap::-webkit-scrollbar-thumb {
        background: var(--cbm-border, #34333C) !important;
        border-radius: 999px !important;
    }
    .mod-table-wrap::-webkit-scrollbar-thumb:hover,
    .cbm-table-wrapper::-webkit-scrollbar-thumb:hover,
    .cbm-table-scroll::-webkit-scrollbar-thumb:hover,
    .kd-wrap::-webkit-scrollbar-thumb:hover {
        background: var(--cbm-blue, #355BF5) !important;
    }
    .mod-table { width: 100%; border-collapse: separate; border-spacing: 0; min-width: max-content; font-size: .75rem; }
    .mod-table thead tr { background: var(--cbm-nav-hover); }
    .mod-table thead th {
        padding: .48rem .55rem; font-size: .62rem; font-weight: 800;
        text-transform: uppercase; letter-spacing: .05em; color: var(--cbm-text-muted);
        text-align: left; white-space: nowrap;
        position: sticky; top: 0; z-index: 2; background: var(--cbm-card-bg);
        box-shadow: inset 0 -2px 0 var(--cbm-divider);
    }
    .mod-table thead th:last-child {
        position: sticky; right: 0; top: 0; z-index: 3;
        background: var(--cbm-card-bg);
        border-left: 1px solid var(--cbm-divider);
        padding-left: .65rem;
        box-shadow: inset 0 -2px 0 var(--cbm-divider), -6px 0 12px -6px rgba(0,0,0,0.18);
    }
    .cbm-light .mod-table thead th { background: #F4F5FB; color: #5E6484; }
    .cbm-light .mod-table thead th:last-child {
        background: #F4F5FB;
        box-shadow: inset 0 -2px 0 var(--cbm-divider), -6px 0 12px -6px rgba(37,41,67,0.07);
    }
    .mod-table tbody tr { border-bottom: 1px solid var(--cbm-divider); transition: background .15s ease; }
    .mod-table tbody tr:last-child { border-bottom: none; }
    .mod-table tbody tr:hover { background: var(--cbm-row-hover); }
    .mod-table tbody td {
        padding: .42rem .55rem; color: var(--cbm-text); font-weight: 500;
        vertical-align: middle; white-space: nowrap; line-height: 1.3; font-size: .75rem;
        border-bottom: 1px solid var(--cbm-divider);
        font-variant-numeric: tabular-nums;
    }
    .mod-table tbody td:last-child {
        position: sticky; right: 0; z-index: 1;
        background: var(--cbm-card-bg);
        border-left: 1px solid var(--cbm-divider);
        padding-left: .65rem;
        box-shadow: -6px 0 12px -6px rgba(0,0,0,0.18);
    }
    .mod-table-compact { min-width: 100%; width: 100%; }
    .mod-table-compact thead th { padding: .42rem .45rem; font-size: .6rem; }
    .mod-table-compact tbody td { padding: .38rem .45rem; font-size: .73rem; vertical-align: top; }
    .mod-cell-stack { display: flex; flex-direction: column; gap: .12rem; line-height: 1.25; }
    .mod-cell-meta { font-size: .66rem; color: var(--cbm-text-muted); font-weight: 500; }
    .cbm-light .mod-table tbody td:last-child {
        background: #ffffff;
        box-shadow: -6px 0 12px -6px rgba(37,41,67,0.07);
    }
    .mod-table tbody tr:hover td:last-child { background: var(--cbm-row-hover); }
    .cbm-light .mod-table tbody tr:hover td:last-child { background: var(--cbm-row-hover); }
    .mod-table tfoot td,
    .mod-table tfoot th {
        padding: .9rem .875rem 1.25rem;
        color: var(--cbm-text);
        font-weight: 800;
        vertical-align: middle;
        white-space: nowrap;
        border-top: 2px solid var(--cbm-divider);
        background: var(--cbm-card-bg);
        font-variant-numeric: tabular-nums;
    }
    .cbm-light .mod-table tfoot td,
    .cbm-light .mod-table tfoot th {
        background: #F4F5FB;
        color: #17161B;
    }

    /* Reset sticky right-edge on tables where last column is data or full-width scroll */
    .mod-table-pivot thead th:last-child,
    .mod-table-nosticky thead th:last-child {
        position: sticky !important;
        right: auto !important;
        top: 0;
        z-index: 2 !important;
        box-shadow: inset 0 -2px 0 var(--cbm-divider) !important;
    }
    .mod-table-pivot tbody td:last-child,
    .mod-table-pivot tfoot th:last-child,
    .mod-table-pivot tfoot td:last-child,
    .mod-table-nosticky tbody td:last-child,
    .mod-table-nosticky tfoot th:last-child,
    .mod-table-nosticky tfoot td:last-child {
        position: static !important;
        right: auto !important;
        background: transparent !important;
        box-shadow: none !important;
    }

    .mod-aircraft-name { font-weight: 700; color: var(--cbm-text); letter-spacing: -.01em; }
    .mod-aircraft-sub  { font-size: .7rem; color: var(--cbm-text-muted); margin-top: .15rem; }

    /* ── Badges — WCAG AA High Contrast Status System ── */
    @keyframes cbm-pulse { 0%,100%{opacity:1;} 50%{opacity:.5;} }

    .mod-badge-dot {
        width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0;
    }

    /* 1. Selesai / Sukses */
    .mod-badge-closed,
    .mod-badge-success,
    .cbm-badge-closed,
    .cbm-badge-success {
        display: inline-flex; align-items: center; gap: .35rem;
        background: #123326; color: #7BEBB8;
        padding: .25rem .7rem; border-radius: 62.4375rem; font-size: .7rem; font-weight: 800;
        white-space: nowrap; border: 1px solid rgba(61, 220, 151, .3);
    }
    .mod-badge-closed .mod-badge-dot,
    .mod-badge-success .mod-badge-dot,
    .cbm-badge-closed .mod-badge-dot,
    .cbm-badge-success .mod-badge-dot {
        background: #3DDC97;
    }

    /* 2. Bahaya / Gagal / Open */
    .mod-badge-open,
    .mod-badge-danger,
    .cbm-badge-open,
    .cbm-badge-danger {
        display: inline-flex; align-items: center; gap: .35rem;
        background: #3A1A1C; color: #FF9E9E;
        padding: .25rem .7rem; border-radius: 62.4375rem; font-size: .7rem; font-weight: 800;
        white-space: nowrap; border: 1px solid rgba(255, 107, 107, .3);
    }
    .mod-badge-open .mod-badge-dot,
    .mod-badge-danger .mod-badge-dot,
    .cbm-badge-open .mod-badge-dot,
    .cbm-badge-danger .mod-badge-dot {
        background: #FF6B6B;
        animation: cbm-pulse 2s ease-in-out infinite;
    }

    /* 3. Peringatan / Perhatian / Progress */
    .mod-badge-progress,
    .mod-badge-warning,
    .cbm-badge-progress,
    .cbm-badge-warning {
        display: inline-flex; align-items: center; gap: .35rem;
        background: #3A2A0E; color: #FFD08A;
        padding: .25rem .7rem; border-radius: 62.4375rem; font-size: .7rem; font-weight: 800;
        white-space: nowrap; border: 1px solid rgba(255, 184, 77, .3);
    }
    .mod-badge-progress .mod-badge-dot,
    .mod-badge-warning .mod-badge-dot,
    .cbm-badge-progress .mod-badge-dot,
    .cbm-badge-warning .mod-badge-dot {
        background: #FFB84D;
    }

    /* 4. Info */
    .mod-badge-info,
    .cbm-badge-info {
        display: inline-flex; align-items: center; gap: .35rem;
        background: #1E2447; color: #9DB2FF;
        padding: .25rem .7rem; border-radius: 62.4375rem; font-size: .7rem; font-weight: 800;
        white-space: nowrap; border: 1px solid rgba(91, 127, 255, .3);
    }
    .mod-badge-info .mod-badge-dot,
    .cbm-badge-info .mod-badge-dot {
        background: #5B7FFF;
    }

    /* 5. Menunggu / Netral / Inactive */
    .mod-badge-inactive,
    .mod-badge-neutral,
    .mod-badge-pending,
    .cbm-badge-inactive,
    .cbm-badge-neutral {
        display: inline-flex; align-items: center; gap: .35rem;
        background: #2C2B33; color: #A09FAB;
        padding: .25rem .7rem; border-radius: 62.4375rem; font-size: .7rem; font-weight: 800;
        white-space: nowrap; border: 1px solid #34333C;
    }
    .mod-badge-inactive .mod-badge-dot,
    .mod-badge-neutral .mod-badge-dot,
    .mod-badge-pending .mod-badge-dot,
    .cbm-badge-inactive .mod-badge-dot,
    .cbm-badge-neutral .mod-badge-dot {
        background: #6B6A75;
    }

    /* 6. Lavender Badge */
    .mod-badge-lavender,
    .cbm-badge-lavender {
        display: inline-flex; align-items: center; gap: .35rem;
        background: #2E2D4D; color: #DAD9FB;
        padding: .25rem .7rem; border-radius: 62.4375rem; font-size: .7rem; font-weight: 800;
        white-space: nowrap; border: 1px solid #38366B;
    }
    .mod-badge-lavender .mod-badge-dot,
    .cbm-badge-lavender .mod-badge-dot {
        background: #DAD9FB;
    }

    /* Light mode badges */
    .cbm-light .mod-badge-closed,
    .cbm-light .mod-badge-success,
    .cbm-light .cbm-badge-closed,
    .cbm-light .cbm-badge-success {
        background: rgba(22,163,74,.10); color: #15803d;
        border-color: rgba(22,163,74,.30);
    }
    .cbm-light .mod-badge-open,
    .cbm-light .mod-badge-danger,
    .cbm-light .cbm-badge-open,
    .cbm-light .cbm-badge-danger {
        background: rgba(220,38,38,.08); color: #b91c1c;
        border-color: rgba(220,38,38,.25);
    }
    .cbm-light .mod-badge-progress,
    .cbm-light .mod-badge-warning,
    .cbm-light .cbm-badge-progress,
    .cbm-light .cbm-badge-warning {
        background: rgba(217,119,6,.10); color: #b45309;
        border-color: rgba(217,119,6,.30);
    }
    .cbm-light .mod-badge-info,
    .cbm-light .cbm-badge-info {
        background: rgba(37,99,235,.10); color: #1d4ed8;
        border-color: rgba(37,99,235,.30);
    }
    .cbm-light .mod-badge-inactive,
    .cbm-light .mod-badge-neutral,
    .cbm-light .mod-badge-pending,
    .cbm-light .cbm-badge-inactive,
    .cbm-light .cbm-badge-neutral {
        background: #F1F5F9; color: #64748B;
        border-color: #CBD5E1;
    }
    .cbm-light .mod-badge-lavender,
    .cbm-light .cbm-badge-lavender {
        background: #F0F0FF; color: #38366B;
        border-color: #DAD9FB;
    }

    /* ── Lavender Accent Cards & Surfaces ── */
    .mod-card-lavender,
    .cbm-card-lavender {
        background: var(--cbm-lavender-surface, #2E2D4D);
        border: 1px solid var(--cbm-lavender-border, #423F73);
        border-radius: 1.125rem;
        box-shadow: var(--cbm-card-shadow);
        color: var(--cbm-text);
        overflow: hidden;
        transition: box-shadow .22s ease, border-color .22s ease;
    }
    .mod-card-lavender:hover,
    .cbm-card-lavender:hover {
        border-color: var(--cbm-lavender, #DAD9FB);
        box-shadow: 0 6px 20px rgba(46, 45, 77, .4);
    }
    .cbm-kpi-lavender {
        background: var(--cbm-lavender-surface, #2E2D4D);
        border: 1px solid var(--cbm-lavender-border, #423F73);
        border-radius: 1.125rem;
        padding: 1.15rem 1.25rem;
        position: relative;
        overflow: hidden;
        transition: transform .2s ease, box-shadow .2s ease;
    }
    .cbm-kpi-lavender:hover {
        transform: translateY(-2px);
        border-color: var(--cbm-lavender, #DAD9FB);
    }
    .cbm-text-lavender, .lavender-text {
        color: var(--cbm-lavender-text, #DAD9FB) !important;
    }
    .cbm-bg-lavender-dark, .lavender-dark-bg {
        background: var(--cbm-lavender-dark, #38366B) !important;
        color: #F5F5F7 !important;
    }
    .cbm-light .mod-card-lavender,
    .cbm-light .cbm-card-lavender,
    .cbm-light .cbm-kpi-lavender {
        background: #E4E3FC;
        border-color: #C6C4F7;
        color: #17161B;
    }

    /* ── Dampened Blue Card (Image 1 Bento: "Number of tasks performed") ── */
    .mod-card-blue,
    .cbm-card-blue {
        position: relative;
        background: linear-gradient(135deg, #355BF5 0%, #4C73FF 100%);
        border: 1px solid rgba(114, 144, 255, .38);
        border-radius: 1.15rem;
        box-shadow: 0 10px 26px -6px rgba(53, 91, 245, .34);
        color: #FFFFFF;
        overflow: hidden;
        transition: transform .28s cubic-bezier(.22, 1, .36, 1), box-shadow .28s cubic-bezier(.22, 1, .36, 1);
    }
    .mod-card-blue::before,
    .cbm-card-blue::before,
    .mod-card-blue::after,
    .cbm-card-blue::after {
        content: '';
        position: absolute;
        border-radius: 50%;
        pointer-events: none;
        transition: transform .45s cubic-bezier(.22, 1, .36, 1);
    }
    .mod-card-blue::before,
    .cbm-card-blue::before {
        width: 7.5rem;
        height: 7.5rem;
        right: -1.75rem;
        bottom: -2.25rem;
        background: radial-gradient(circle, rgba(255, 255, 255, .17) 0%, rgba(255, 255, 255, .04) 70%, transparent 100%);
    }
    .mod-card-blue::after,
    .cbm-card-blue::after {
        width: 4.4rem;
        height: 4.4rem;
        right: 2.2rem;
        bottom: -1.15rem;
        background: rgba(255, 255, 255, .10);
    }
    .mod-card-blue:hover,
    .cbm-card-blue:hover {
        transform: translateY(-3px);
        box-shadow: 0 14px 32px -6px rgba(53, 91, 245, .44);
    }
    .mod-card-blue:hover::before,
    .cbm-card-blue:hover::before { transform: scale(1.08) translate(-3px, -3px); }
    .mod-card-blue:hover::after,
    .cbm-card-blue:hover::after  { transform: scale(1.12) translate(3px, -2px); }
    .cbm-card-blue .mod-card-title,
    .cbm-card-blue .cbm-card-title,
    .mod-card-blue .mod-card-title {
        color: #FFFFFF;
    }
    .cbm-card-blue .mod-card-subtitle,
    .cbm-card-blue .cbm-card-sub,
    .mod-card-blue .mod-card-subtitle {
        color: rgba(255, 255, 255, .84);
    }

    /* ── Calendar Task Classes & Legenda ── */
    .cbm-cal-important {
        background: #5B7FFF !important;
        color: #FFFFFF !important;
        font-weight: 700;
    }
    .cbm-cal-everyday {
        background: #D2FC59 !important;
        color: #17161B !important;
        font-weight: 800;
    }
    .cbm-cal-team {
        background: #38366B !important;
        color: #F5F5F7 !important;
        border: 1px solid #4A4878;
        font-weight: 700;
    }
    .cbm-cal-unfulfilled {
        background: repeating-linear-gradient(45deg, #222127, #222127 6px, #6B6A75 6px, #6B6A75 8px) !important;
        color: #F5F5F7 !important;
        border: 1px solid #6B6A75;
        font-weight: 700;
    }
    .cbm-light .cbm-cal-important {
        background: #3760F9 !important;
        color: #FFFFFF !important;
    }
    .cbm-light .cbm-cal-everyday {
        background: #D2FC59 !important;
        color: #17161B !important;
    }
    .cbm-light .cbm-cal-team {
        background: #DAD9FB !important;
        color: #2E2D4D !important;
        border: 1px solid #B5B3E8 !important;
    }
    .cbm-light .cbm-cal-unfulfilled {
        background: repeating-linear-gradient(45deg, #EEF0F8, #EEF0F8 6px, #A09FAB 6px, #A09FAB 8px) !important;
        color: #17161B !important;
        border: 1px solid #CFD3E6 !important;
    }
    .cbm-cal-legend {
        display: flex;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
        font-size: 0.75rem;
        color: var(--cbm-text-muted);
    }
    .cbm-cal-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-weight: 600;
    }
    .cbm-cal-legend-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }
    .cbm-cal-legend-stripe {
        width: 12px;
        height: 8px;
        border-radius: 2px;
        display: inline-block;
        flex-shrink: 0;
        background: repeating-linear-gradient(45deg, #222127, #222127 2px, #6B6A75 2px, #6B6A75 4px);
        border: 1px solid #6B6A75;
    }
    .cbm-light .cbm-cal-legend-stripe {
        background: repeating-linear-gradient(45deg, #EEF0F8, #EEF0F8 2px, #A09FAB 2px, #A09FAB 4px);
        border-color: #CFD3E6;
    }

    .mod-type-planned   { color: var(--cbm-blue); font-weight: 700; font-size: .8rem; }
    .mod-type-unplanned { color: var(--cbm-text-muted); font-size: .8rem; font-weight: 600; }

    /* ── Action button in table ── */
    .mod-action-btn {
        background: transparent; border: 1px solid var(--cbm-card-border);
        color: var(--cbm-text-muted); cursor: pointer;
        padding: .375rem .625rem; border-radius: .625rem;
        font-size: .75rem; font-weight: 700; font-family: inherit;
        transition: all .18s cubic-bezier(.4,0,.2,1); line-height: 1;
        display: inline-flex; align-items: center; gap: .3rem;
    }
    .mod-action-btn:hover {
        background: rgba(91,127,255,.1);
        border-color: rgba(91,127,255,.35);
        color: var(--cbm-blue);
        transform: translateY(-1px);
    }
    .mod-action-btn:active { transform: translateY(0); }
    .mod-action-btn svg { width: .875rem; height: .875rem; }

    /* ── Empty state ── */
    .mod-empty { padding: 4rem 1.5rem; text-align: center; }
    .mod-empty-icon {
        width: 4rem; height: 4rem; margin: 0 auto 1.25rem;
        display: flex; align-items: center; justify-content: center;
        background: var(--cbm-input-bg); border-radius: 1.125rem;
        color: var(--cbm-text-sub);
    }
    .mod-empty-icon svg { width: 2rem; height: 2rem; }
    .mod-empty-title { font-size: 1rem; font-weight: 800; color: var(--cbm-text); }
    .mod-empty-sub   { font-size: .8125rem; color: var(--cbm-text-muted); margin-top: .375rem; font-weight: 500; }

    /* ── Pagination ── */
    .mod-pagination { padding: .875rem 1.25rem; border-top: 1px solid var(--cbm-divider); }
    nav[role="navigation"] p {
        color: var(--cbm-text-muted) !important;
        font-size: .8rem !important;
    }
    nav[role="navigation"] p span.font-medium {
        color: var(--cbm-text) !important;
        font-weight: 700 !important;
    }
    nav[role="navigation"] a,
    nav[role="navigation"] button,
    nav[role="navigation"] span[aria-disabled="true"] > span,
    nav[role="navigation"] span[aria-current="page"] > span {
        background: var(--cbm-card-bg) !important;
        border-color: var(--cbm-card-border) !important;
        color: var(--cbm-text-muted) !important;
        font-weight: 700 !important;
        transition: all .15s ease !important;
    }
    nav[role="navigation"] a:hover,
    nav[role="navigation"] button:hover {
        background: var(--cbm-nav-hover) !important;
        color: var(--cbm-text) !important;
        border-color: var(--cbm-blue) !important;
    }
    nav[role="navigation"] span[aria-current="page"] > span {
        background: var(--cbm-lime, #D2FC59) !important;
        border-color: var(--cbm-lime, #D2FC59) !important;
        color: var(--cbm-lime-text, #17161B) !important;
        font-weight: 800 !important;
    }
    .cbm-light nav[role="navigation"] span[aria-current="page"] > span {
        background: #17161B !important;
        border-color: #17161B !important;
        color: #FFFFFF !important;
    }

    /* ── Summary stat cards (shared) ── */
    .mod-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr)); gap: .875rem; margin-bottom: 1rem; }
    .mod-stat { background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 1rem; padding: .875rem 1.125rem; box-shadow: var(--cbm-card-shadow); }
    .mod-stat-label { font-size: .65rem; font-weight: 800; text-transform: uppercase; letter-spacing: .07em; color: var(--cbm-text-muted); }
    .mod-stat-value { font-size: 1.5rem; font-weight: 800; color: var(--cbm-text); line-height: 1.2; margin-top: .15rem; letter-spacing: -.015em; }
    .mod-stat-sub { font-size: .72rem; color: var(--cbm-text-muted); margin-top: .1rem; font-weight: 500; }
    /* ── Form helpers ── */
    .mod-field-error { display: block; margin-top: .25rem; color: #f87171; font-size: .75rem; font-weight: 600; }
    .mod-readonly { padding: .625rem .875rem; border-radius: .75rem; background: var(--cbm-nav-hover); border: 1px solid var(--cbm-input-border); color: var(--cbm-text); font-weight: 800; }
    .mod-hint { padding: .68rem 1rem; border-radius: .75rem; font-size: .8125rem; font-weight: 600; margin-bottom: 1rem; border: 1px solid transparent; line-height: 1.5; }
    .mod-card > .mod-hint { margin: .85rem 1.25rem !important; }
    .mod-hint-ok { background: var(--cbm-status-success-bg, #123326); color: var(--cbm-status-success-text, #7BEBB8); border-color: rgba(61,220,151,.35); }
    .mod-hint-warn { background: var(--cbm-status-warning-bg, #3A2A0E); color: var(--cbm-status-warning-text, #FFD08A); border-color: rgba(255,184,77,.35); }
    .cbm-light .mod-hint-ok { border-color: rgba(22,163,74,.25); }
    .cbm-light .mod-hint-warn { border-color: rgba(217,119,6,.25); }
    .mod-hint-inline { font-size: .75rem; color: var(--cbm-text-muted); margin-top: .25rem; }
    /* ── Segmented switch + tab counters ── */
    .cbm-seg { display: inline-flex; gap: .25rem; padding: .25rem; margin-bottom: 1.25rem; background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: .875rem; }
    .cbm-seg-btn { padding: .5rem 1.125rem; font-size: .8125rem; font-weight: 700; color: var(--cbm-text-muted); border: 1px solid transparent; border-radius: .625rem; background: transparent; cursor: pointer; font-family: inherit; transition: all .2s ease; }
    .cbm-seg-btn:hover { color: var(--cbm-text); background: rgba(148,163,184,.1); }
    .cbm-seg-btn.active { background: var(--cbm-nav-active); color: var(--cbm-nav-active-t); border-color: var(--cbm-card-border); }
    .cbm-tab-count { display: inline-block; margin-left: .35rem; padding: .05rem .45rem; font-size: .65rem; font-weight: 800; border-radius: 62.4375rem; background: var(--cbm-input-bg); border: 1px solid var(--cbm-input-border); color: var(--cbm-text-muted); }
    /* ── Log toolbar (shared by WO / DMI / NSRDI / CML) ── */
    .mod-filters { display: flex; flex-wrap: wrap; align-items: flex-end; gap: .625rem; min-width: 0; flex: 1 1 24rem; }
    .mod-meta { display: flex; align-items: center; gap: .75rem; flex-wrap: wrap; }
    .mod-field { position: relative; display: flex; align-items: center; }
    .mod-field-search { flex: 1 1 14rem; max-width: 22rem; }
    .mod-field-search svg { position: absolute; left: .75rem; width: 1rem; height: 1rem; color: var(--cbm-text-sub); pointer-events: none; }
    .mod-field-search .mod-search-input { width: 100%; padding-right: 2rem; }
    .mod-clear-btn { position: absolute; right: .5rem; background: none; border: 0; color: var(--cbm-text-muted); font-size: 1.125rem; line-height: 1; cursor: pointer; padding: .125rem .375rem; border-radius: .5rem; }
    .mod-clear-btn:hover { color: var(--cbm-text); background: var(--cbm-nav-hover); }
    .mod-field-labelled, .mod-perpage { flex-direction: column; align-items: flex-start; gap: .2rem; }
    .mod-field-labelled > span, .mod-perpage > span { font-size: .625rem; font-weight: 800; text-transform: uppercase; letter-spacing: .07em; color: var(--cbm-text-muted); }
    .mod-input-plain { padding-left: .875rem; width: auto; min-width: 8.5rem; }
    .mod-btn-sm { padding: .4rem .75rem; font-size: .75rem; align-self: flex-end; }
    @media (max-width: 640px) { .mod-field-search { max-width: none; flex-basis: 100%; } .mod-input-plain { min-width: 0; } }

    /* Charts must shrink with their card (a canvas is 300px wide until Chart.js measures it), and tab rows scroll instead of widening the page */
    canvas { max-width: 100%; }
    .cbm-chart-container { min-width: 0; max-width: 100%; overflow: hidden; }
    .cbm-truncate { display: inline-block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: bottom; }
    .cbm-period-tabs { max-width: 100%; overflow-x: auto; scrollbar-width: none; }
    .cbm-period-tabs::-webkit-scrollbar { display: none; }
    .cbm-period-btn { flex: 0 0 auto; }

    /* ── Responsive ── */
    @media (max-width: 768px) {
        .mod-header { gap: .875rem; }
        .mod-actions { gap: .375rem; }
        .mod-btn-outline, .mod-btn-primary { padding: .5rem .75rem; font-size: .75rem; }
        .mod-toolbar { padding: .75rem 1rem; flex-direction: column; align-items: stretch; gap: .75rem; }
        .mod-filters { flex: 1 1 auto; width: 100%; align-items: stretch; gap: .5rem; }
        .mod-field-search { max-width: none; flex: 1 1 100%; width: 100%; }
        .mod-search-input { width: 100%; }
        .mod-field-labelled { width: 100%; }
        .mod-field-labelled .mod-input-plain,
        .mod-field-labelled input[type="date"],
        .mod-field-labelled select {
            width: 100% !important;
            min-width: 0 !important;
            box-sizing: border-box;
        }
        .mod-meta { width: 100%; justify-content: space-between; margin-top: .25rem; }
        .mod-table { font-size: .75rem; }
        .mod-table thead th { padding: .5rem .5rem; font-size: .6rem; }
        .mod-table tbody td { padding: .5rem .5rem; font-size: .75rem; }
        .mod-stats { grid-template-columns: repeat(2, 1fr) !important; gap: .5rem !important; }
        .mod-stat { padding: .65rem .75rem !important; border-radius: .75rem !important; }
        .mod-stat-label { font-size: .6rem !important; }
        .mod-stat-value { font-size: 1.25rem !important; }
        .mod-stat-sub { font-size: .65rem !important; }
    }
    @media (max-width: 480px) {
        .mod-title { font-size: 1.25rem; }
        .mod-actions { width: 100%; justify-content: flex-start; }
        .mod-table thead th { padding: .375rem .4rem; font-size: .5625rem; }
        .mod-table tbody td { padding: .4rem .4rem; font-size: .6875rem; }
    }


    /* ═══════════════════════════════════════════════════
       ENTERPRISE MODAL SYSTEM
    ═══════════════════════════════════════════════════ */
    @keyframes cbmModalFade {
        from { opacity: 0; }
        to   { opacity: 1; }
    }
    @keyframes cbmModalPop {
        from { opacity: 0; transform: translateY(12px) scale(0.975); }
        to   { opacity: 1; transform: translateY(0) scale(1); }
    }
    .cbm-modal-overlay {
        position: fixed;
        inset: 0;
        background: var(--cbm-overlay-bg);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1200;
        padding: 1.25rem 1rem;
        overflow-y: auto;
        overscroll-behavior: contain;
        animation: cbmModalFade .2s ease-out both;
    }
    .cbm-modal-panel {
        background: var(--cbm-card-bg-elevated, #2C2B33);
        border: 1px solid var(--cbm-card-border);
        box-shadow: 0 1.5625rem 3.75rem rgba(0,0,0,.6);
        border-radius: 1.25rem;
        width: 100%;
        max-width: 30rem;
        max-height: calc(100vh - 2.5rem);
        max-height: calc(100dvh - 2.5rem);
        margin: auto;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        animation: cbmModalPop .26s cubic-bezier(.16, 1, .3, 1) both;
    }
    .mod-btn-primary:active,
    .mod-btn-outline:active,
    .wf-btn:active,
    .wf-tab:active,
    .cbm-tab:active,
    .mod-action-btn:active {
        transform: scale(0.975);
    }
    .cbm-light .cbm-modal-panel {
        background: #FFFFFF;
        border-color: #DEE2F2;
        box-shadow: 0 24px 60px -12px rgba(37, 41, 67, 0.20), 0 4px 16px -4px rgba(37, 41, 67, 0.08);
    }
    .cbm-modal-panel > form {
        display: flex;
        flex-direction: column;
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
    }
    .cbm-modal-panel > form:has(> .cbm-modal-body) {
        overflow: hidden;
    }
    .cbm-modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1.125rem 1.5rem;
        border-bottom: 1px solid var(--cbm-divider);
        flex-shrink: 0;
    }
    .cbm-modal-title {
        font-size: 1rem;
        font-weight: 800;
        color: var(--cbm-text);
        letter-spacing: -.01em;
    }
    .cbm-modal-subtitle {
        font-size: .75rem;
        color: var(--cbm-text-muted);
        font-weight: 500;
        margin-top: .125rem;
    }
    .cbm-modal-close {
        width: 2rem; height: 2rem;
        display: flex; align-items: center; justify-content: center;
        border: none; background: var(--cbm-input-bg);
        border-radius: .5rem; cursor: pointer;
        color: var(--cbm-text-muted);
        transition: background .15s, color .15s;
        flex-shrink: 0;
    }
    .cbm-modal-close:hover { background: var(--cbm-nav-hover); color: var(--cbm-text); }
    .cbm-modal-close svg { width: 1rem; height: 1rem; }
    .cbm-modal-body {
        padding: 1.25rem 1.5rem;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
    }
    .cbm-modal-overlay,
    .cbm-modal-body,
    .cbm-modal-body * {
        scrollbar-width: none;
        -ms-overflow-style: none;
    }
    .cbm-modal-overlay::-webkit-scrollbar,
    .cbm-modal-body::-webkit-scrollbar,
    .cbm-modal-body *::-webkit-scrollbar { display: none; width: 0; height: 0; }
    .cbm-modal-panel > form > .cbm-modal-body,
    .cbm-modal-panel > .cbm-modal-body:last-child,
    .cbm-modal-panel > .cbm-modal-body:has(+ .cbm-modal-footer) {
        flex: 1 1 auto;
        min-height: 0;
    }
    .cbm-modal-panel > .cbm-modal-body:has(+ form) {
        flex: 0 0 auto;
        overflow-y: visible;
    }
    .cbm-modal-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: .75rem;
        padding: .875rem 1.5rem 1.125rem;
        border-top: 1px solid var(--cbm-divider);
        flex-shrink: 0;
    }
    @media (max-width: 640px) {
        .cbm-modal-overlay { padding: .75rem; }
        .cbm-modal-panel {
            max-height: calc(100vh - 1.5rem);
            max-height: calc(100dvh - 1.5rem);
            border-radius: 1rem;
        }
        .cbm-modal-header { padding: 1rem 1.125rem; }
        .cbm-modal-body { padding: 1rem 1.125rem; }
        .cbm-modal-footer { padding: .875rem 1.125rem; }
    }

    /* ═══════════════════════════════════════════════════
       SHARED FORM ELEMENTS
    ═══════════════════════════════════════════════════ */
    .cbm-form-group { margin-bottom: 1.125rem; }
    .cbm-form-label {
        display: block;
        font-size: .8125rem;
        font-weight: 700;
        color: var(--cbm-text-muted);
        margin-bottom: .4rem;
        letter-spacing: .01em;
    }
    .cbm-form-select,
    .cbm-form-textarea,
    .cbm-form-input,
    .cbm-input,
    .mod-input,
    .mod-select,
    .cbm-form-control {
        width: 100%;
        background: var(--cbm-input-bg);
        border: 1px solid var(--cbm-input-border);
        border-radius: .625rem;
        padding: .5625rem .875rem;
        font-size: .875rem;
        font-family: inherit;
        color: var(--cbm-text);
        outline: none;
        transition: border-color .2s, box-shadow .2s;
        appearance: none;
        -webkit-appearance: none;
        box-sizing: border-box;
    }
    .cbm-form-select,
    .mod-select,
    select.cbm-input,
    select.cbm-form-control {
        padding-right: 2.25rem;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        cursor: pointer;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23A6ABC8' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 0.75rem center;
        background-size: 12px 12px;
    }
    .cbm-form-select:focus,
    .cbm-form-textarea:focus,
    .cbm-form-input:focus,
    .cbm-input:focus,
    .mod-input:focus,
    .mod-select:focus,
    .cbm-form-control:focus {
        border-color: var(--cbm-blue);
        box-shadow: 0 0 0 3px var(--cbm-blue-glow);
    }
    .cbm-form-select option,
    .mod-select option,
    select.cbm-input option,
    select.cbm-form-control option {
        background: var(--cbm-sidebar-bg);
        color: var(--cbm-text);
    }
    .cbm-form-textarea,
    textarea.cbm-input,
    textarea.mod-input,
    textarea.cbm-form-control { resize: vertical; min-height: 5rem; line-height: 1.5; }
    input[type="file"].cbm-input,
    input[type="file"].cbm-form-input {
        padding: .34rem .55rem;
        font-size: .8rem;
        cursor: pointer;
    }
    input[type="file"].cbm-input::file-selector-button,
    input[type="file"].cbm-form-input::file-selector-button {
        margin-right: .65rem;
        padding: .32rem .75rem;
        border-radius: .45rem;
        border: 1px solid rgba(53, 91, 245, .3);
        background: rgba(53, 91, 245, .12);
        color: var(--cbm-blue, #5B7FFF);
        font-weight: 700;
        font-size: .75rem;
        cursor: pointer;
    }
    .cbm-form-error {
        display: block;
        margin-top: .28rem;
        font-size: .76rem;
        font-weight: 600;
        color: #ef4444;
    }
    .cbm-table-wrap,
    .cbm-table-container {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .mod-card-accent-red,
    .mod-card-accent-yellow { border-top: 1px solid var(--cbm-card-border); }
    .mod-empty-state {
        text-align: center;
        padding: 2.5rem 1.25rem;
        color: var(--cbm-text-muted);
        font-size: .86rem;
    }
    .mod-ac-badge {
        display: inline-flex;
        align-items: center;
        padding: .18rem .55rem;
        border-radius: .45rem;
        font-family: monospace;
        font-size: .78rem;
        font-weight: 800;
        background: rgba(53, 91, 245, .14);
        color: var(--cbm-blue, #5B7FFF);
        border: 1px solid rgba(53, 91, 245, .28);
        white-space: nowrap;
    }
    .cbm-badge,
    .mod-badge,
    .mod-status-badge {
        display: inline-flex;
        align-items: center;
        gap: .3rem;
        padding: .2rem .6rem;
        border-radius: 999px;
        font-size: .7rem;
        font-weight: 800;
        white-space: nowrap;
        border: 1px solid var(--cbm-card-border);
        background: var(--cbm-bg-subtle, rgba(148, 163, 184, .14));
        color: var(--cbm-text);
    }
    .cbm-badge-emerald,
    .mod-badge-green,
    .mod-status-success {
        background: #123326;
        color: #7BEBB8;
        border-color: rgba(61, 220, 151, .32);
    }
    .mod-badge-red {
        background: #3A1A1C;
        color: #FF9E9E;
        border-color: rgba(255, 107, 107, .35);
    }
    .mod-status-warning {
        background: #38280E;
        color: #FCD34D;
        border-color: rgba(245, 158, 11, .35);
    }
    .mod-badge-primary {
        background: rgba(53, 91, 245, .18);
        color: #93B4FF;
        border-color: rgba(53, 91, 245, .38);
    }
    .cbm-light .cbm-badge-emerald,
    .cbm-light .mod-badge-green,
    .cbm-light .mod-status-success {
        background: rgba(22, 163, 74, .1);
        color: #15803d;
        border-color: rgba(22, 163, 74, .28);
    }
    .cbm-light .mod-badge-red {
        background: rgba(220, 38, 38, .09);
        color: #b91c1c;
        border-color: rgba(220, 38, 38, .26);
    }
    .cbm-light .mod-status-warning {
        background: rgba(217, 119, 6, .1);
        color: #b45309;
        border-color: rgba(217, 119, 6, .28);
    }
    .cbm-light .mod-badge-primary {
        background: rgba(37, 99, 235, .1);
        color: #1d4ed8;
        border-color: rgba(37, 99, 235, .28);
    }
    .cbm-tier-badge {
        display: inline-flex;
        align-items: center;
        padding: .16rem .5rem;
        border-radius: 999px;
        font-size: .68rem;
        font-weight: 800;
        white-space: nowrap;
        border: 1px solid transparent;
    }
    .cbm-tier-expired { background: rgba(239, 68, 68, .18); color: #f87171; border-color: rgba(239, 68, 68, .35); }
    .cbm-tier-critical { background: rgba(249, 115, 22, .18); color: #fb923c; border-color: rgba(249, 115, 22, .35); }
    .cbm-tier-attention { background: rgba(245, 158, 11, .18); color: #fbbf24; border-color: rgba(245, 158, 11, .35); }
    .cbm-tier-early_notice { background: rgba(59, 130, 246, .18); color: #60a5fa; border-color: rgba(59, 130, 246, .35); }
    .cbm-tier-safe { background: rgba(16, 185, 129, .18); color: #34d399; border-color: rgba(16, 185, 129, .35); }
    .cbm-light .cbm-tier-expired { background: rgba(220, 38, 38, .1); color: #b91c1c; border-color: rgba(220, 38, 38, .28); }
    .cbm-light .cbm-tier-critical { background: rgba(234, 88, 12, .1); color: #c2410c; border-color: rgba(234, 88, 12, .28); }
    .cbm-light .cbm-tier-attention { background: rgba(217, 119, 6, .1); color: #b45309; border-color: rgba(217, 119, 6, .28); }
    .cbm-light .cbm-tier-early_notice { background: rgba(37, 99, 235, .1); color: #1d4ed8; border-color: rgba(37, 99, 235, .28); }
    .cbm-light .cbm-tier-safe { background: rgba(22, 163, 74, .1); color: #15803d; border-color: rgba(22, 163, 74, .28); }
    .cbm-select-wrap { position: relative; }
    .cbm-select-wrap::after {
        content: '';
        position: absolute;
        right: .875rem; top: 50%;
        transform: translateY(-50%);
        pointer-events: none;
        width: 0; height: 0;
        border-left: 4px solid transparent;
        border-right: 4px solid transparent;
        border-top: 5px solid var(--cbm-text-muted);
    }

    /* ═══════════════════════════════════════════════════
       STATUS SELECT — colour-coded
    ═══════════════════════════════════════════════════ */
    /* Dark mode (default) */
    .cbm-status-open  { border-color: rgba(255,107,107,.5) !important; background: #3A1A1C !important; color: #FF9E9E !important; }
    .cbm-status-closed{ border-color: rgba(61,220,151,.5)  !important; background: #123326 !important; color: #7BEBB8 !important; }
    /* Light mode */
    .cbm-light .cbm-status-open  { border-color: rgba(220,38,38,.4) !important; background: rgba(220,38,38,.05) !important; color: #b91c1c !important; }
    .cbm-light .cbm-status-closed{ border-color: rgba(22,163,74,.4) !important; background: rgba(22,163,74,.05) !important; color: #15803d !important; }

    /* ═══════════════════════════════════════════════════
       UPLOAD ZONE
    ═══════════════════════════════════════════════════ */
    .cbm-upload-zone {
        border: 2px dashed var(--cbm-input-border);
        border-radius: .875rem;
        padding: 1.75rem 1.25rem;
        text-align: center;
        cursor: pointer;
        transition: border-color .2s, background .2s;
        position: relative;
        overflow: hidden;
    }
    .cbm-upload-zone:hover {
        border-color: var(--cbm-blue);
        background: rgba(91,127,255,.05);
    }
    .cbm-upload-zone input[type="file"] {
        position: absolute;
        inset: 0;
        opacity: 0;
        cursor: pointer;
        width: 100%;
        height: 100%;
    }
    .cbm-upload-icon {
        width: 2.5rem; height: 2.5rem;
        background: var(--cbm-card-bg-elevated);
        border-radius: .75rem;
        display: flex; align-items: center; justify-content: center;
        margin: 0 auto .875rem;
        color: var(--cbm-blue);
    }
    .cbm-upload-icon svg { width: 1.25rem; height: 1.25rem; }
    .cbm-upload-title { font-size: .875rem; font-weight: 700; color: var(--cbm-text); }
    .cbm-upload-sub   { font-size: .75rem; color: var(--cbm-text-muted); margin-top: .25rem; font-weight: 500; }
    .cbm-upload-badge {
        display: inline-flex; gap: .25rem; flex-wrap: wrap; justify-content: center;
        margin-top: .625rem;
    }
    .cbm-upload-badge span {
        font-size: .6875rem; font-weight: 700;
        background: var(--cbm-card-bg-elevated);
        color: var(--cbm-text-muted);
        padding: .15rem .5rem; border-radius: 62.4375rem;
        border: 1px solid var(--cbm-input-border);
    }

    /* ═══════════════════════════════════════════════════
       FLASH BANNERS (inside modals)
    ═══════════════════════════════════════════════════ */
    .cbm-flash {
        display: flex; align-items: flex-start; gap: .625rem;
        padding: .75rem 1rem;
        border-radius: .625rem;
        font-size: .8125rem;
        font-weight: 600;
        margin-bottom: 1rem;
        line-height: 1.4;
    }
    .cbm-flash svg { width: 1rem; height: 1rem; flex-shrink: 0; margin-top: .05rem; }
    /* Dark mode flash */
    .cbm-flash-success { background: #123326; color: #7BEBB8; border: 1px solid rgba(61,220,151,.35); }
    .cbm-flash-error   { background: #3A1A1C; color: #FF9E9E; border: 1px solid rgba(255,107,107,.35); }
    /* Light mode flash */
    .cbm-light .cbm-flash-success { background: rgba(22,163,74,.08); color: #15803d; border-color: rgba(22,163,74,.3); }
    .cbm-light .cbm-flash-error   { background: rgba(220,38,38,.07); color: #b91c1c; border-color: rgba(220,38,38,.2); }

    /* ═══════════════════════════════════════════════════
       SKELETON MASK LOADING SYSTEM (Dark & Light)
    ═══════════════════════════════════════════════════ */
    @keyframes cbm-spin { to { transform: rotate(360deg); } }
    @keyframes cbm-skeleton-shimmer {
        0%   { background-position: -200% 0; }
        100% { background-position: 200% 0; }
    }
    .cbm-spinner {
        display: inline-block;
        width: 2.25rem; height: .65rem;
        border-radius: 999px;
        background: linear-gradient(90deg, var(--cbm-card-border) 25%, rgba(218, 217, 251, .22) 50%, var(--cbm-card-border) 75%);
        background-size: 200% 100%;
        animation: cbm-skeleton-shimmer 1.35s ease-in-out infinite;
        flex-shrink: 0;
        vertical-align: middle;
    }
    .cbm-light .cbm-spinner {
        background: linear-gradient(90deg, #E2E5F2 25%, #FFFFFF 50%, #E2E5F2 75%);
        background-size: 200% 100%;
    }
    .cbm-skel {
        position: relative;
        overflow: hidden;
        border-radius: .6rem;
        background: linear-gradient(90deg, #28272F 25%, #34333F 50%, #28272F 75%);
        background-size: 200% 100%;
        animation: cbm-skeleton-shimmer 1.45s ease-in-out infinite;
    }
    .cbm-light .cbm-skel {
        background: linear-gradient(90deg, #E4E7F4 25%, #F6F7FC 50%, #E4E7F4 75%);
        background-size: 200% 100%;
    }
    .cbm-skeleton-mask-overlay {
        display: none;
        position: absolute;
        inset: 0;
        z-index: 60;
        padding: 1.75rem 1.5rem 2.5rem;
        background: var(--cbm-bg);
        opacity: 0;
        transition: opacity .18s ease;
        pointer-events: none;
    }
    .cbm-skeleton-mask-overlay.is-active {
        display: block;
        opacity: 1;
    }
    .cbm-skel-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 1rem;
        margin: 1.25rem 0;
    }
    .cbm-skel-card {
        background: var(--cbm-card-bg);
        border: 1px solid var(--cbm-card-border);
        border-radius: 1.125rem;
        padding: 1.15rem 1.25rem;
        display: flex;
        flex-direction: column;
        gap: .65rem;
    }
    .cbm-skel-table {
        background: var(--cbm-card-bg);
        border: 1px solid var(--cbm-card-border);
        border-radius: 1.125rem;
        padding: 1.15rem 1.25rem;
        display: flex;
        flex-direction: column;
        gap: .85rem;
    }
    .cbm-skel-row {
        display: grid;
        grid-template-columns: 1.5fr 1fr 1fr .8fr .8fr;
        gap: 1rem;
        align-items: center;
    }
    @media (max-width: 640px) {
        .cbm-skeleton-mask-overlay { padding: 1.25rem 1rem 2rem; }
        .cbm-skel-row { grid-template-columns: 1.5fr 1fr .8fr; }
    }

    /* ═══════════════════════════════════════════════════
       HOLD REASON ANIMATED SECTION
    ═══════════════════════════════════════════════════ */
    .cbm-hold-section {
        border-top: 1px solid var(--cbm-divider);
        padding-top: 1.125rem;
        margin-top: .5rem;
    }
    .cbm-hold-label {
        display: flex; align-items: center; gap: .4rem;
        font-size: .6875rem; font-weight: 700; text-transform: uppercase;
        letter-spacing: .07em; color: #f87171; margin-bottom: .875rem;
    }
    .cbm-hold-label::before {
        content: '';
        display: inline-block; width: .375rem; height: .375rem;
        background: #f87171; border-radius: 50%;
    }

    /* ═══════════════════════════════════════════════════
       FLATPICKR DATEPICKER THEME (Dark & Light)
    ═══════════════════════════════════════════════════ */
    .flatpickr-calendar {
        background: var(--cbm-surface-high, #2C2B33) !important;
        border: 1px solid var(--cbm-card-border, #34333C) !important;
        box-shadow: 0 12px 36px rgba(0, 0, 0, 0.5) !important;
        border-radius: 0.875rem !important;
        color: var(--cbm-text, #F5F5F7) !important;
        overflow: hidden;
    }
    .flatpickr-months {
        background: var(--cbm-surface-high, #2C2B33) !important;
        border-bottom: 1px solid var(--cbm-divider, #34333C);
    }
    .flatpickr-months .flatpickr-month {
        color: var(--cbm-text, #F5F5F7) !important;
        fill: var(--cbm-text, #F5F5F7) !important;
    }
    .flatpickr-current-month .flatpickr-monthDropdown-months,
    .flatpickr-current-month input.cur-year {
        color: var(--cbm-text, #F5F5F7) !important;
        font-weight: 700 !important;
    }
    .flatpickr-months .flatpickr-prev-month,
    .flatpickr-months .flatpickr-next-month {
        color: var(--cbm-text-muted, #A09FAB) !important;
        fill: var(--cbm-text-muted, #A09FAB) !important;
    }
    .flatpickr-months .flatpickr-prev-month:hover,
    .flatpickr-months .flatpickr-next-month:hover {
        color: var(--cbm-lime, #D2FC59) !important;
    }
    span.flatpickr-weekday {
        color: var(--cbm-text-muted, #A09FAB) !important;
        font-weight: 700 !important;
    }
    .flatpickr-day {
        color: var(--cbm-text, #F5F5F7) !important;
        border-radius: 0.5rem !important;
    }
    .flatpickr-day:hover {
        background: var(--cbm-divider, #34333C) !important;
        border-color: var(--cbm-divider, #34333C) !important;
    }
    .flatpickr-day.today {
        border-color: var(--cbm-blue, #5B7FFF) !important;
        background: transparent !important;
        color: var(--cbm-blue, #5B7FFF) !important;
    }
    .flatpickr-day.selected,
    .flatpickr-day.startRange,
    .flatpickr-day.endRange {
        background: var(--cbm-lime, #D2FC59) !important;
        border-color: var(--cbm-lime, #D2FC59) !important;
        color: var(--cbm-lime-text, #17161B) !important;
        font-weight: 800 !important;
    }
    .flatpickr-day.flatpickr-disabled,
    .flatpickr-day.flatpickr-disabled:hover,
    .flatpickr-day.prevMonthDay,
    .flatpickr-day.nextMonthDay {
        color: var(--cbm-text-disabled, #6B6A75) !important;
    }
    .cbm-light .flatpickr-calendar {
        background: #FFFFFF !important;
        border-color: #DEE0ED !important;
        box-shadow: 0 10px 30px rgba(37, 41, 67, 0.12) !important;
        color: #17161B !important;
    }
    .cbm-light .flatpickr-months {
        background: #FFFFFF !important;
        border-bottom-color: #E4E6F1 !important;
    }
    .cbm-light .flatpickr-months .flatpickr-month {
        color: #17161B !important;
        fill: #17161B !important;
    }
    .cbm-light .flatpickr-current-month .flatpickr-monthDropdown-months,
    .cbm-light .flatpickr-current-month input.cur-year {
        color: #17161B !important;
    }
    .cbm-light span.flatpickr-weekday {
        color: #5E6484 !important;
    }
    .cbm-light .flatpickr-day {
        color: #17161B !important;
    }
    .cbm-light .flatpickr-day:hover {
        background: #EEF0F8 !important;
        border-color: #EEF0F8 !important;
    }
    .cbm-light .flatpickr-day.selected {
        background: #17161B !important;
        border-color: #17161B !important;
        color: #FFFFFF !important;
    }

    /* ═══════════════════════════════════════════════════
       ALPINE TRANSITIONS (global helpers)
    ═══════════════════════════════════════════════════ */
    [x-cloak] { display: none !important; }

    /* ═══════════════════════════════════════════════════
       ALL-DEVICE FLUID RESPONSIVE & UI/UX POLISH SYSTEM
       Mobile (360–639px) · Tablet (640–1023px) · Desktop (1024px+)
    ═══════════════════════════════════════════════════ */

    /* 1. Reusable Fluid Responsive Grid Primitives */
    .cbm-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: clamp(.65rem, 1.4vw, 1rem);
    }
    .cbm-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: clamp(.65rem, 1.4vw, 1rem);
    }
    .cbm-grid-4 {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: clamp(.65rem, 1.4vw, 1rem);
    }
    @media (max-width: 1023px) {
        .cbm-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 767px) {
        .cbm-grid-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 639px) {
        .cbm-grid-2,
        .cbm-grid-3 { grid-template-columns: minmax(0, 1fr); }
    }

    /* 2. Keyboard Focus Accessibility (WCAG 2.1 AA — never ugly on mouse click) */
    a:focus-visible,
    button:focus-visible,
    [tabindex]:focus-visible,
    select:focus-visible,
    input:focus-visible,
    textarea:focus-visible {
        outline: 2px solid var(--cbm-blue);
        outline-offset: 2px;
    }

    /* 3. Fluid Card, Table & Media Safety Across Every Module */
    .cbm-content img,
    .cbm-content svg,
    .cbm-content video {
        max-width: 100%;
    }
    .cbm-table-wrapper,
    .mod-table-wrap,
    .cbm-table-scroll,
    .kd-wrap {
        max-width: 100%;
        overscroll-behavior-x: contain;
        -webkit-overflow-scrolling: touch;
    }
    .cbm-card,
    .mod-card,
    .cbm-kpi-card {
        min-width: 0;
        max-width: 100%;
    }

    /* 4. Tablet Breakpoint (640px – 1023px) */
    @media (max-width: 1023px) {
        .cbm-table-wrapper { margin: .75rem; }
        .cbm-table th,
        .cbm-table td { padding: .75rem 1rem; }
        .mod-card-pad { padding: 1rem 1.15rem; }
    }

    /* 5. Mobile & Small Tablet Horizontal Swipeable Tabs (< 768px) */
    @media (max-width: 767px) {
        .ch-tabs,
        .cbm-tabs,
        .wf-tabs,
        .emp-tabs,
        .ros-tabs {
            flex-wrap: nowrap !important;
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch;
            scroll-snap-type: x proximity;
            padding-bottom: .45rem;
            max-width: 100%;
        }
        .ch-tab,
        .cbm-tab,
        .wf-tab,
        .emp-tab,
        .ros-tab {
            flex: 0 0 auto;
            scroll-snap-align: start;
        }
        .cbm-seg {
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .cbm-seg-btn {
            white-space: nowrap;
            flex: 0 0 auto;
        }
    }

    /* 6. Mobile Phone Ergonomics (< 640px) — Native Bottom-Sheet Modals, Table Relief & Grid Rescue */
    @media (max-width: 639px) {
        .cbm-table-wrapper { margin: .5rem; border-radius: .65rem; }
        .cbm-table th,
        .cbm-table td { padding: .6rem .75rem; font-size: .8rem; }
        .mod-card-header { padding: .85rem 1rem .7rem; }
        .mod-card-pad { padding: .9rem 1rem; }
        .mod-card > .cbm-tabs,
        .mod-card > .ch-tabs { padding: .65rem .85rem; }

        /* Release sticky right-edge action column on phones so wide data tables remain legible */
        .mod-table thead th:last-child,
        .mod-table tbody td:last-child {
            position: static !important;
            right: auto !important;
            box-shadow: none !important;
        }

        /* Ergonomic Mobile Bottom-Sheet Modals */
        .cbm-modal-overlay,
        .wf-modal-backdrop {
            align-items: flex-end !important;
            padding: 0 !important;
        }
        .cbm-modal-panel,
        .wf-modal {
            max-width: 100% !important;
            width: 100% !important;
            margin: 0 !important;
            border-radius: 1.25rem 1.25rem 0 0 !important;
            max-height: 92dvh !important;
            border-bottom: none !important;
            padding-bottom: env(safe-area-inset-bottom, 0px);
        }
        .cbm-modal-footer {
            flex-wrap: wrap;
            gap: .5rem;
            padding: .85rem 1rem calc(.9rem + env(safe-area-inset-bottom, 0px));
        }
        .cbm-modal-footer > button,
        .cbm-modal-footer > a {
            flex: 1 1 auto;
            min-height: 2.5rem;
            justify-content: center;
        }

        /* Responsive Pagination Wrapping on Mobile */
        nav[role="navigation"] {
            display: flex;
            flex-direction: column;
            gap: .6rem;
        }
        nav[role="navigation"] > div {
            flex-wrap: wrap;
            justify-content: center !important;
            gap: .5rem;
        }

        /* Defensive Rescue: Collapse hardcoded inline multi-column form/detail grids cleanly on phones */
        .cbm-modal-body [style*="grid-template-columns: 1fr 1fr"],
        .cbm-modal-body [style*="grid-template-columns:1fr 1fr"],
        .cbm-modal-body [style*="grid-template-columns: repeat(2"],
        .cbm-modal-body [style*="grid-template-columns:repeat(2"],
        .cbm-modal-body [style*="grid-template-columns: repeat(3"],
        .cbm-modal-body [style*="grid-template-columns:repeat(3"],
        .cbm-modal-body [style*="grid-template-columns: repeat(4"],
        .cbm-modal-body [style*="grid-template-columns:repeat(4"],
        .wf-modal [style*="grid-template-columns: 1fr 1fr"],
        .wf-modal [style*="grid-template-columns:1fr 1fr"],
        .wf-modal [style*="grid-template-columns: repeat(3"],
        .wf-modal [style*="grid-template-columns:repeat(3"],
        .wf-modal [style*="grid-template-columns: repeat(4"],
        .wf-modal [style*="grid-template-columns:repeat(4"] {
            grid-template-columns: minmax(0, 1fr) !important;
        }

        .cbm-content [style*="grid-template-columns: repeat(4,"],
        .cbm-content [style*="grid-template-columns:repeat(4,"],
        .cbm-content [style*="grid-template-columns: 1fr 1fr 1fr 1fr"],
        .cbm-content [style*="grid-template-columns:1fr 1fr 1fr 1fr"] {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }
        .cbm-content [style*="grid-template-columns: repeat(3,"],
        .cbm-content [style*="grid-template-columns:repeat(3,"],
        .cbm-content [style*="grid-template-columns: 1fr 1fr 1fr"],
        .cbm-content [style*="grid-template-columns:1fr 1fr 1fr"] {
            grid-template-columns: minmax(0, 1fr) !important;
        }
        .cbm-content [style*="grid-template-columns: 2fr 1fr"],
        .cbm-content [style*="grid-template-columns:2fr 1fr"],
        .cbm-content [style*="grid-template-columns: 1.5fr 1fr"],
        .cbm-content [style*="grid-template-columns:1.5fr 1fr"] {
            grid-template-columns: minmax(0, 1fr) !important;
        }

        /* Universal All-Module Grid Rescue: clamp hardcoded inline minmax(240px..420px) grids on phones */
        .cbm-content [style*="minmax(240px"],
        .cbm-content [style*="minmax(250px"],
        .cbm-content [style*="minmax(260px"],
        .cbm-content [style*="minmax(280px"],
        .cbm-content [style*="minmax(300px"],
        .cbm-content [style*="minmax(320px"],
        .cbm-content [style*="minmax(340px"],
        .cbm-content [style*="minmax(360px"],
        .cbm-content [style*="minmax(380px"],
        .cbm-content [style*="minmax(400px"],
        .cbm-content [style*="minmax(420px"],
        .cbm-modal-body [style*="minmax(200px"],
        .cbm-modal-body [style*="minmax(220px"],
        .cbm-modal-body [style*="minmax(240px"],
        .cbm-modal-body [style*="minmax(280px"] {
            grid-template-columns: minmax(0, 1fr) !important;
        }

        /* Compact 2-column Bento KPI grids for minmax(200px..220px) on standard phones (400px-639px) */
        .cbm-content [style*="minmax(200px"],
        .cbm-content [style*="minmax(210px"],
        .cbm-content [style*="minmax(220px"] {
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 9.5rem), 1fr)) !important;
            gap: .65rem !important;
        }

        /* Universal All-Module Input & Filter Bar Rescue: prevent inline min-width/width inputs from overflowing phones */
        .cbm-content input.cbm-input-control:not(table input),
        .cbm-content select.cbm-select-control:not(table select),
        .cbm-content .mod-search-input:not(table input),
        .cbm-content input[type="search"]:not(table input) {
            min-width: 0 !important;
            max-width: 100% !important;
            width: 100% !important;
            flex: 1 1 100%;
        }
        .cbm-content [style*="min-width: 280px"],
        .cbm-content [style*="min-width:280px"],
        .cbm-content [style*="min-width: 260px"],
        .cbm-content [style*="min-width:260px"],
        .cbm-content [style*="min-width: 250px"],
        .cbm-content [style*="min-width:250px"],
        .cbm-content [style*="min-width: 220px"],
        .cbm-content [style*="min-width:220px"],
        .cbm-content [style*="min-width: 210px"],
        .cbm-content [style*="min-width: 200px"] {
            min-width: 0 !important;
            max-width: 100% !important;
        }

        /* Universal All-Module Custom Modal Cards Rescue */
        .mod-modal,
        .cbm-modal-card {
            max-width: 100% !important;
            width: 100% !important;
            max-height: 92dvh !important;
            border-radius: 1.15rem 1.15rem 0 0 !important;
            margin: 0 !important;
        }

        /* Ensure inline toolbar selects & inputs never overflow phone width */
        .mod-toolbar input,
        .mod-toolbar select {
            max-width: 100%;
        }
    }

    /* 7. Very Small Phones (< 400px) */
    @media (max-width: 399px) {
        .mod-stats { grid-template-columns: minmax(0, 1fr) !important; }
        .cbm-topbar-user { padding: .3rem .45rem; }
        .cbm-topbar-user svg { display: none; }
    }

    /* 8. Touch Device Ergonomics (iOS Safari Anti-Zoom + WCAG Tap Targets) */
    @media (hover: none) and (pointer: coarse) {
        .cbm-hamburger,
        .cbm-icon-btn,
        .cbm-modal-close {
            min-width: 2.5rem;
            min-height: 2.5rem;
        }
        .cbm-nav-item {
            min-height: 2.625rem;
        }
        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="number"],
        input[type="date"],
        input[type="search"],
        input[type="tel"],
        select,
        textarea {
            font-size: max(1rem, 16px);
        }
    }

    /* 9. Fluid Motion System, Instant Theme Flip & Approval Checkmark Animation */
    :root {
        --cbm-ease-out: cubic-bezier(.16, 1, .3, 1);
        --cbm-ease-spring: cubic-bezier(.34, 1.56, .64, 1);
    }

    /* Zero-delay Theme Switch: freeze all transitions during the 1-frame class flip */
    html.cbm-theme-switching *,
    html.cbm-theme-switching *::before,
    html.cbm-theme-switching *::after {
        transition: none !important;
        transition-duration: 0s !important;
    }

    @keyframes cbmThemeIconPop {
        0%   { opacity: 0; transform: scale(.6) rotate(-42deg); }
        65%  { opacity: 1; transform: scale(1.1) rotate(6deg); }
        100% { opacity: 1; transform: scale(1) rotate(0deg); }
    }
    .cbm-theme-icon-pop {
        animation: cbmThemeIconPop .26s var(--cbm-ease-out) both !important;
    }

    /* Staggered Fluid Page & Card Entrance (GPU-composited) */
    @keyframes cbmEnterUp {
        from {
            opacity: 0;
            transform: translate3d(0, 10px, 0);
        }
        to {
            opacity: 1;
            transform: none;
        }
    }
    .cbm-content > div > .mod-header,
    .cbm-content > div > .cbm-page-header {
        animation: cbmEnterUp .28s var(--cbm-ease-out) both;
    }
    .cbm-content > div > .mod-stats,
    .cbm-content > div > .cbm-grid-4,
    .cbm-content > div > .cbm-grid-3 {
        animation: cbmEnterUp .32s var(--cbm-ease-out) .04s both;
    }
    .cbm-content > div > .mod-card,
    .cbm-content > div > .cbm-card {
        animation: cbmEnterUp .34s var(--cbm-ease-out) .07s both;
    }
    .cbm-content > div > .mod-card + .mod-card,
    .cbm-content > div > .cbm-card + .cbm-card {
        animation-delay: .11s;
    }

    /* Dropdown Spring Entrance */
    @keyframes cbmDropIn {
        from {
            opacity: 0;
            transform: translate3d(0, -6px, 0) scale(.97);
        }
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
        }
    }
    .cbm-dropdown-menu {
        transform-origin: top right;
        animation: cbmDropIn .18s var(--cbm-ease-out) both;
    }

    /* Mobile Bottom-Sheet Modal Slide-Up */
    @keyframes cbmSheetUp {
        from {
            opacity: 0;
            transform: translate3d(0, 28px, 0);
        }
        to {
            opacity: 1;
            transform: none;
        }
    }
    @media (max-width: 639px) {
        .cbm-modal-panel,
        .wf-modal,
        .mod-modal,
        .cbm-modal-card {
            animation: cbmSheetUp .28s var(--cbm-ease-out) both !important;
        }
    }

    /* Tactile Interactive Micro-Physics */
    .cbm-btn,
    .mod-btn,
    .cbm-icon-btn,
    .cbm-hamburger,
    .mod-tab,
    .ach-inspect-btn,
    .cbm-topbar-user {
        transition: background-color .16s ease, color .16s ease, border-color .16s ease, box-shadow .18s ease, transform .14s var(--cbm-ease-out);
    }
    .cbm-btn:active:not(:disabled),
    .mod-btn:active:not(:disabled),
    .cbm-icon-btn:active,
    .cbm-hamburger:active,
    .mod-tab:active,
    .ach-inspect-btn:active,
    .cbm-topbar-user:active {
        transform: scale(.97);
    }
    .cbm-nav-item {
        transition: background-color .15s ease, color .15s ease, transform .15s var(--cbm-ease-out);
    }
    .cbm-nav-item:active {
        transform: scale(.985);
    }
    @media (hover: hover) and (pointer: fine) {
        .mod-stat,
        .cbm-kpi-card {
            transition: transform .2s var(--cbm-ease-out), box-shadow .2s ease, border-color .2s ease;
        }
        .mod-stat:hover,
        .cbm-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 26px rgba(15, 23, 42, .08);
        }
        html:not(.cbm-light) .mod-stat:hover,
        html:not(.cbm-light) .cbm-kpi-card:hover {
            box-shadow: 0 12px 28px rgba(0, 0, 0, .28);
        }
    }

    /* Smooth Progress Bars & Flash Banners */
    @keyframes cbmFlashIn {
        from { opacity: 0; transform: translate3d(0, -6px, 0); }
        to   { opacity: 1; transform: translate3d(0, 0, 0); }
    }
    .cbm-flash {
        animation: cbmFlashIn .24s var(--cbm-ease-out) both;
    }
    [style*="border-radius: 999px"] > div[style*="width:"],
    [style*="border-radius:999px"] > div[style*="width:"] {
        transition: width .6s var(--cbm-ease-out);
    }

    /* Smooth SweetAlert2 Toast Entrance */
    @keyframes cbmToastIn {
        from { opacity: 0; transform: translate3d(14px, 0, 0) scale(.97); }
        to   { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
    }
    .swal2-toast.swal2-show {
        animation: cbmToastIn .24s var(--cbm-ease-out) both !important;
    }

    /* ═══════════════════════════════════════════════════
       ANIMATED SVG APPROVAL CHECKMARK OVERLAY
    ═══════════════════════════════════════════════════ */
    @keyframes cbmApproveCardIn {
        0%   { opacity: 0; transform: translate3d(-50%, -18px, 0) scale(.92); }
        100% { opacity: 1; transform: translate3d(-50%, 0, 0) scale(1); }
    }
    @keyframes cbmApproveCardOut {
        0%   { opacity: 1; transform: translate3d(-50%, 0, 0) scale(1); }
        100% { opacity: 0; transform: translate3d(-50%, -14px, 0) scale(.95); }
    }
    @keyframes cbmApproveCircle {
        0%   { stroke-dashoffset: 166; }
        100% { stroke-dashoffset: 0; }
    }
    @keyframes cbmApproveFill {
        0%   { opacity: 0; transform: scale(.86); }
        100% { opacity: 1; transform: scale(1); }
    }
    @keyframes cbmApproveCheck {
        0%   { stroke-dashoffset: 48; }
        100% { stroke-dashoffset: 0; }
    }
    @keyframes cbmApprovePop {
        0%   { transform: scale(1); }
        45%  { transform: scale(1.1); }
        100% { transform: scale(1); }
    }
    @keyframes cbmApproveHalo {
        0%   { opacity: .55; transform: scale(.75); }
        100% { opacity: 0;   transform: scale(1.65); }
    }
    @keyframes cbmApproveBar {
        from { transform: scaleX(1); }
        to   { transform: scaleX(0); }
    }

    .cbm-approve-toast {
        position: fixed;
        top: 1.35rem;
        left: 50%;
        transform: translate3d(-50%, -18px, 0) scale(.92);
        z-index: 12000;
        display: none;
        align-items: center;
        gap: .95rem;
        min-width: 17.5rem;
        max-width: min(29rem, calc(100vw - 2rem));
        padding: .85rem 1.25rem .9rem 1rem;
        border-radius: 1.25rem;
        background: rgba(26, 25, 32, .94);
        backdrop-filter: blur(18px);
        -webkit-backdrop-filter: blur(18px);
        border: 1px solid rgba(52, 211, 153, .36);
        box-shadow: 0 20px 50px rgba(0, 0, 0, .42), 0 0 0 1px rgba(52, 211, 153, .12) inset;
        color: #F5F5F7;
        pointer-events: none;
        overflow: hidden;
        will-change: transform, opacity;
    }
    .cbm-light .cbm-approve-toast {
        background: rgba(255, 255, 255, .96);
        border-color: rgba(16, 185, 129, .34);
        box-shadow: 0 18px 44px rgba(15, 23, 42, .14), 0 0 0 1px rgba(16, 185, 129, .08) inset;
        color: #0F172A;
    }
    .cbm-approve-toast.is-visible {
        display: flex;
        animation: cbmApproveCardIn .32s var(--cbm-ease-out) forwards;
    }
    .cbm-approve-toast.is-leaving {
        display: flex;
        animation: cbmApproveCardOut .24s ease-in forwards;
    }
    .cbm-approve-icon-wrap {
        position: relative;
        width: 2.75rem;
        height: 2.75rem;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .cbm-approve-halo {
        position: absolute;
        inset: 0;
        border-radius: 999px;
        background: radial-gradient(circle, rgba(16, 185, 129, .42) 0%, rgba(16, 185, 129, 0) 70%);
        opacity: 0;
    }
    .cbm-approve-toast.is-visible .cbm-approve-halo {
        animation: cbmApproveHalo .68s var(--cbm-ease-out) .18s both;
    }
    .cbm-approve-svg {
        width: 2.75rem;
        height: 2.75rem;
        display: block;
        transform-origin: center;
    }
    .cbm-approve-toast.is-visible .cbm-approve-svg {
        animation: cbmApprovePop .36s var(--cbm-ease-spring) .44s both;
    }
    .cbm-approve-fill {
        fill: rgba(16, 185, 129, .16);
        transform-origin: center;
        opacity: 0;
    }
    .cbm-light .cbm-approve-fill {
        fill: rgba(16, 185, 129, .13);
    }
    .cbm-approve-toast.is-visible .cbm-approve-fill {
        animation: cbmApproveFill .34s var(--cbm-ease-out) .14s forwards;
    }
    .cbm-approve-circle {
        fill: none;
        stroke: #10B981;
        stroke-width: 3;
        stroke-linecap: round;
        stroke-dasharray: 166;
        stroke-dashoffset: 166;
    }
    .cbm-approve-toast.is-visible .cbm-approve-circle {
        animation: cbmApproveCircle .4s cubic-bezier(.65, 0, .45, 1) .04s forwards;
    }
    .cbm-approve-check {
        fill: none;
        stroke: #34D399;
        stroke-width: 3.4;
        stroke-linecap: round;
        stroke-linejoin: round;
        stroke-dasharray: 48;
        stroke-dashoffset: 48;
    }
    .cbm-light .cbm-approve-check {
        stroke: #059669;
    }
    .cbm-approve-toast.is-visible .cbm-approve-check {
        animation: cbmApproveCheck .28s cubic-bezier(.65, 0, .45, 1) .24s forwards;
    }
    .cbm-approve-copy {
        min-width: 0;
        flex: 1;
    }
    .cbm-approve-title {
        font-size: .88rem;
        font-weight: 800;
        letter-spacing: -.01em;
        color: #34D399;
        line-height: 1.25;
    }
    .cbm-light .cbm-approve-title {
        color: #059669;
    }
    .cbm-approve-msg {
        font-size: .78rem;
        font-weight: 500;
        color: rgba(245, 245, 247, .86);
        margin-top: .18rem;
        line-height: 1.4;
        overflow-wrap: anywhere;
    }
    .cbm-light .cbm-approve-msg {
        color: #334155;
    }
    .cbm-approve-bar {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 2.5px;
        background: linear-gradient(90deg, #10B981, #34D399);
        transform-origin: left center;
        transform: scaleX(1);
    }
    .cbm-approve-toast.is-visible .cbm-approve-bar {
        animation: cbmApproveBar var(--cbm-approve-dur, 2600ms) linear forwards;
    }

    /* ═══════════════════════════════════════════════════
       RESPONSIVE MOBILE CARDS, STICKY SEARCH & BOTTOM-SHEET FILTER
       (Desktop >= 768px keeps original table/inline layout untouched)
    ═══════════════════════════════════════════════════ */
    .mcard-mobile-list,
    .mcard-filter-btn,
    .mcard-sheet-backdrop,
    .mcard-sheet-header,
    .mcard-sheet-footer,
    .mcard-sheet-label {
        display: none;
    }

    @media (min-width: 768px) {
        .mcard-search-row,
        .mcard-sheet,
        .mcard-sheet-body,
        .mcard-sheet-field {
            display: contents;
        }
    }

    @keyframes mcardSheetUp {
        from { transform: translateY(100%); opacity: .7; }
        to   { transform: translateY(0); opacity: 1; }
    }
    @keyframes mcardFadeIn {
        from { opacity: 0; }
        to   { opacity: 1; }
    }

    @media (max-width: 767px) {
        /* Allow position:sticky inside cards/panels on mobile */
        .mod-card.mcard-host,
        .cbm-card.mcard-host,
        .kd-panel.mcard-host {
            overflow: visible !important;
        }

        /* Hide desktop table; show flexible CSS Grid card list */
        .mcard-desktop-table {
            display: none !important;
        }
        .mcard-mobile-list {
            display: grid !important;
            grid-template-columns: repeat(auto-fill, minmax(min(100%, 20rem), 1fr));
            gap: .75rem;
            padding: .8rem;
        }
        .mcard-mobile-list.mcard-compact {
            padding: .65rem;
            gap: .6rem;
        }

        /* Unwrap toolbar & filters on mobile so .mcard-search-row sticks directly inside .mcard-host */
        .mcard-toolbar-wrap,
        .mcard-filters-wrap {
            display: contents !important;
        }

        /* Sticky search + filter trigger bar right below .cbm-topbar (no backdrop-filter so fixed sheet stays viewport-anchored) */
        .mcard-search-row {
            position: sticky !important;
            top: 3.5rem;
            z-index: 45;
            display: flex;
            align-items: center;
            gap: .5rem;
            width: 100%;
            background: var(--cbm-card-bg);
            border-bottom: 1px solid var(--cbm-divider);
            border-radius: 1.05rem 1.05rem 0 0;
            box-shadow: 0 4px 14px rgba(0, 0, 0, .14);
            padding: .65rem .75rem;
            box-sizing: border-box;
        }
        .cbm-light .mcard-search-row {
            box-shadow: 0 4px 14px rgba(37, 41, 67, .06);
        }
        .mcard-search-row.mcard-bar-standalone {
            border-radius: .95rem;
            border: 1px solid var(--cbm-card-border);
            margin-bottom: .65rem;
        }
        .mcard-search-row .mod-field-search,
        .mcard-search-row > input[type="search"] {
            flex: 1 1 auto !important;
            min-width: 0 !important;
            max-width: none !important;
            width: 100% !important;
        }
        .mcard-search-row .mod-search-input,
        .mcard-search-row > input[type="search"] {
            width: 100% !important;
            min-height: 2.5rem;
            font-size: .875rem;
        }
        .mcard-search-row > input[type="search"] {
            background: var(--cbm-input-bg);
            color: var(--cbm-text);
            border: 1px solid var(--cbm-input-border);
            border-radius: .75rem;
            padding: .5rem .8rem;
            box-sizing: border-box;
        }
        .mcard-search-row .cbm-kbd-hint {
            display: none !important;
        }
        .mcard-meta-row {
            display: flex !important;
            align-items: center;
            gap: .4rem;
            width: 100%;
            padding: .55rem .75rem;
            border-bottom: 1px solid var(--cbm-divider);
            overflow-x: auto;
            flex-wrap: nowrap !important;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            box-sizing: border-box;
        }
        .mcard-meta-row::-webkit-scrollbar { display: none; }
        .mcard-meta-row > * { flex-shrink: 0; }
        .mcard-desktop-reset {
            display: none !important;
        }

        /* Mobile Filter Trigger Button */
        .mcard-filter-btn {
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            gap: .38rem;
            flex-shrink: 0;
            min-height: 2.5rem;
            padding: 0 .85rem;
            border-radius: .75rem;
            border: 1px solid var(--cbm-input-border);
            background: var(--cbm-input-bg);
            color: var(--cbm-text);
            font-size: .82rem;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: border-color .15s, background .15s, color .15s;
        }
        .mcard-filter-btn:active {
            transform: scale(.97);
        }
        .mcard-filter-btn.has-active {
            border-color: var(--cbm-blue);
            background: rgba(91, 127, 255, .14);
            color: var(--cbm-blue);
        }
        .cbm-light .mcard-filter-btn.has-active {
            background: rgba(53, 91, 245, .1);
            color: #2648D6;
        }
        .mcard-filter-btn svg {
            width: 1rem;
            height: 1rem;
            flex-shrink: 0;
        }
        .mcard-filter-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 1.25rem;
            height: 1.25rem;
            padding: 0 .35rem;
            border-radius: 999px;
            background: var(--cbm-blue);
            color: #FFFFFF;
            font-size: .68rem;
            font-weight: 800;
            line-height: 1;
        }

        /* Secondary toolbar actions strip (non-sticky below search) */
        .mcard-meta-strip {
            display: flex;
            align-items: center;
            gap: .4rem;
            padding: .55rem .8rem;
            border-bottom: 1px solid var(--cbm-divider);
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            background: var(--cbm-card-bg);
        }
        .mcard-meta-strip::-webkit-scrollbar { display: none; }
        .mcard-meta-strip > * { flex-shrink: 0; }
        .mcard-toolbar-sticky .mod-meta {
            width: 100%;
            overflow-x: auto;
            flex-wrap: nowrap !important;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            padding-bottom: .1rem;
        }
        .mcard-toolbar-sticky .mod-meta::-webkit-scrollbar { display: none; }
        .mcard-toolbar-sticky .mod-meta > * { flex-shrink: 0; }

        /* Bottom-Sheet Backdrop & Drawer */
        .mcard-sheet-backdrop.is-open {
            display: block !important;
            position: fixed;
            inset: 0;
            z-index: 1050;
            background: rgba(10, 10, 18, .62);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            animation: mcardFadeIn .18s ease-out;
        }
        .mcard-sheet {
            display: none;
        }
        .mcard-sheet.is-open {
            display: flex !important;
            flex-direction: column;
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 1060;
            max-height: 82dvh;
            background: var(--cbm-card-bg);
            border-top: 1px solid var(--cbm-card-border);
            border-radius: 1.35rem 1.35rem 0 0;
            box-shadow: 0 -16px 48px rgba(0, 0, 0, .48);
            animation: mcardSheetUp .24s cubic-bezier(.16, 1, .3, 1);
            padding-bottom: env(safe-area-inset-bottom, 0px);
        }
        .cbm-light .mcard-sheet.is-open {
            box-shadow: 0 -14px 42px rgba(23, 22, 27, .16);
        }
        .mcard-sheet-header {
            display: flex !important;
            flex-direction: column;
            align-items: center;
            padding: .55rem 1rem .75rem;
            border-bottom: 1px solid var(--cbm-divider);
            flex-shrink: 0;
        }
        .mcard-sheet-handle {
            width: 2.5rem;
            height: .28rem;
            border-radius: 999px;
            background: var(--cbm-card-border);
            margin-bottom: .6rem;
        }
        .mcard-sheet-head-row {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .5rem;
        }
        .mcard-sheet-title {
            font-size: .95rem;
            font-weight: 800;
            color: var(--cbm-text);
            display: inline-flex;
            align-items: center;
            gap: .45rem;
        }
        .mcard-sheet-close {
            width: 2rem;
            height: 2rem;
            border-radius: 999px;
            border: 1px solid var(--cbm-card-border);
            background: var(--cbm-input-bg);
            color: var(--cbm-text-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            line-height: 1;
            cursor: pointer;
        }
        .mcard-sheet-body {
            display: grid !important;
            grid-template-columns: 1fr;
            gap: .75rem;
            padding: .9rem 1rem 1.1rem;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            flex: 1 1 auto;
        }
        .mcard-sheet-body .cbm-select-wrap,
        .mcard-sheet-body select,
        .mcard-sheet-body input[type="date"],
        .mcard-sheet-body input[type="month"],
        .mcard-sheet-body input[type="text"] {
            width: 100% !important;
            min-width: 0 !important;
            max-width: 100% !important;
        }
        .mcard-sheet-body select,
        .mcard-sheet-body input[type="date"],
        .mcard-sheet-body input[type="month"] {
            min-height: 2.6rem;
            font-size: .875rem;
        }
        .mcard-sheet-label {
            display: block !important;
            font-size: .72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--cbm-text-muted);
            margin-bottom: .3rem;
        }
        .mcard-sheet-footer {
            display: flex !important;
            align-items: center;
            gap: .6rem;
            padding: .75rem 1rem;
            border-top: 1px solid var(--cbm-divider);
            background: var(--cbm-card-bg);
            flex-shrink: 0;
        }
        .mcard-sheet-footer .mcard-sheet-apply {
            flex: 1 1 auto;
            min-height: 2.6rem;
            border-radius: .75rem;
            border: 0;
            background: var(--cbm-blue);
            color: #FFFFFF;
            font-size: .88rem;
            font-weight: 700;
            cursor: pointer;
        }
        .mcard-sheet-footer .mcard-sheet-reset {
            min-height: 2.6rem;
            padding: 0 1rem;
            border-radius: .75rem;
            border: 1px solid var(--cbm-card-border);
            background: var(--cbm-input-bg);
            color: var(--cbm-text);
            font-size: .84rem;
            font-weight: 700;
            cursor: pointer;
        }

        /* Expandable Mobile Card (.mcard — Clean Minimalist Bento) */
        .mcard {
            background: var(--cbm-card-bg);
            border: 1px solid var(--cbm-card-border);
            border-radius: 1.125rem;
            box-shadow: var(--cbm-card-shadow);
            overflow: hidden;
            transition: border-color .18s ease, box-shadow .18s ease;
            position: relative;
        }
        .cbm-light .mcard {
            background: #FFFFFF;
            border-color: #DEE0ED;
            box-shadow: var(--cbm-card-shadow);
        }
        .mcard.is-open {
            border-color: var(--cbm-border);
            box-shadow: var(--cbm-card-shadow);
        }
        .mcard-tone-danger,
        .mcard-tone-warn,
        .mcard-tone-info,
        .mcard-tone-ok {
            border-left: 1px solid var(--cbm-card-border);
        }
        .cbm-light .mcard-tone-danger,
        .cbm-light .mcard-tone-warn,
        .cbm-light .mcard-tone-info,
        .cbm-light .mcard-tone-ok {
            border-left: 1px solid #DEE0ED;
        }

        .mcard-head {
            display: flex;
            flex-direction: column;
            gap: .55rem;
            padding: .85rem .95rem;
            cursor: pointer;
            user-select: none;
            -webkit-tap-highlight-color: transparent;
        }
        .mcard-head:active {
            background: var(--cbm-row-hover);
        }
        .mcard-head-top {
            display: flex;
            align-items: flex-start;
            gap: .6rem;
            width: 100%;
        }
        .mcard-leading {
            padding-top: .15rem;
            flex-shrink: 0;
        }
        .mcard-leading input[type="checkbox"] {
            width: 1.1rem;
            height: 1.1rem;
            cursor: pointer;
            accent-color: var(--cbm-blue);
        }
        .mcard-head-main {
            flex: 1 1 auto;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: .2rem;
        }
        .mcard-eyebrow {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: .35rem;
            font-size: .72rem;
            color: var(--cbm-text-muted);
        }
        .mcard-eyebrow code {
            font-size: .72rem;
            font-weight: 700;
            padding: .08rem .38rem;
            border-radius: .35rem;
            background: var(--cbm-input-bg);
            border: 1px solid var(--cbm-card-border);
            color: var(--cbm-text);
        }
        .mcard-chip {
            display: inline-flex;
            align-items: center;
            padding: .08rem .42rem;
            border-radius: 999px;
            font-size: .68rem;
            font-weight: 700;
            background: var(--cbm-input-bg);
            border: 1px solid var(--cbm-card-border);
            color: var(--cbm-text-muted);
        }
        .mcard-title {
            font-size: .95rem;
            font-weight: 800;
            color: var(--cbm-text);
            line-height: 1.3;
            word-break: break-word;
        }
        .mcard-sub {
            font-size: .77rem;
            color: var(--cbm-text-muted);
            line-height: 1.35;
            word-break: break-word;
        }
        .mcard-head-right {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: .35rem;
            flex-shrink: 0;
        }
        .mcard-chevron {
            width: 1.7rem;
            height: 1.7rem;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--cbm-input-bg);
            border: 1px solid var(--cbm-card-border);
            color: var(--cbm-text-muted);
            transition: transform .2s ease, background .15s ease, color .15s ease;
        }
        .mcard-chevron svg {
            width: .95rem;
            height: .95rem;
        }
        .mcard.is-open .mcard-chevron {
            transform: rotate(180deg);
            background: var(--cbm-nav-hover);
            border-color: var(--cbm-border);
            color: var(--cbm-text);
        }

        /* Summary Grid inside collapsed header */
        .mcard-summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(5.6rem, 1fr));
            gap: .4rem;
            padding-top: .5rem;
            border-top: 1px dashed var(--cbm-divider);
        }
        .mcard-stat {
            background: var(--cbm-input-bg);
            border: 1px solid var(--cbm-divider);
            border-radius: .6rem;
            padding: .4rem .55rem;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: .1rem;
        }
        .mcard-stat-k {
            font-size: .64rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--cbm-text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .mcard-stat-v {
            font-size: .78rem;
            font-weight: 700;
            color: var(--cbm-text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Expanded Detail Body */
        .mcard-body {
            border-top: 1px solid var(--cbm-divider);
            padding: .8rem .95rem .95rem;
            background: rgba(255, 255, 255, .02);
        }
        .cbm-light .mcard-body {
            background: #F8F9FC;
        }
        .mcard-dl {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .65rem .75rem;
        }
        .mcard-dl-full {
            grid-column: 1 / -1;
        }
        .mcard-kv {
            display: flex;
            flex-direction: column;
            gap: .15rem;
            min-width: 0;
        }
        .mcard-k {
            font-size: .66rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--cbm-text-muted);
        }
        .mcard-v {
            font-size: .81rem;
            font-weight: 600;
            color: var(--cbm-text);
            line-height: 1.38;
            word-break: break-word;
        }
        .mcard-actions {
            display: flex;
            flex-wrap: wrap;
            gap: .45rem;
            margin-top: .85rem;
            padding-top: .75rem;
            border-top: 1px solid var(--cbm-divider);
        }
        .mcard-actions > button,
        .mcard-actions > a {
            flex: 1 1 auto;
            min-height: 2.25rem;
            justify-content: center;
            text-align: center;
            font-size: .78rem !important;
            padding: .35rem .75rem !important;
        }
        .mcard-quick-actions {
            display: flex;
            flex-wrap: wrap;
            gap: .45rem;
            padding: .55rem .95rem;
            border-top: 1px solid var(--cbm-divider);
            background: rgba(255, 255, 255, .015);
        }
        .cbm-light .mcard-quick-actions {
            background: #FAFBFE;
        }
        .mcard-quick-actions > button,
        .mcard-quick-actions > a {
            flex: 1 1 auto;
            min-height: 2.25rem;
            justify-content: center;
            text-align: center;
            font-size: .78rem !important;
            padding: .35rem .75rem !important;
        }
        .mcard-empty {
            grid-column: 1 / -1;
            text-align: center;
            padding: 1.75rem 1rem;
            color: var(--cbm-text-muted);
            font-size: .85rem;
        }
        .mcard-sublist {
            display: grid;
            grid-template-columns: 1fr;
            gap: .5rem;
            margin-top: .65rem;
        }
        .mcard-subitem {
            background: var(--cbm-card-bg);
            border: 1px solid var(--cbm-card-border);
            border-radius: .75rem;
            padding: .65rem .75rem;
            display: flex;
            flex-direction: column;
            gap: .35rem;
        }

        /* Automatic Responsive Table-to-Card (Clean Minimalist Bento for any module table on mobile) */
        .cbm-auto-card-wrap {
            overflow: visible !important;
            max-height: none !important;
            padding: .75rem;
            background: transparent;
        }
        .cbm-auto-card-table {
            display: block !important;
            width: 100% !important;
            min-width: 0 !important;
        }
        .cbm-auto-card-table thead {
            display: none !important;
        }
        .cbm-auto-card-table tbody {
            display: flex !important;
            flex-direction: column;
            gap: .75rem;
            width: 100%;
        }
        .cbm-auto-card-table tbody tr {
            display: flex !important;
            flex-direction: column;
            gap: .15rem;
            background: var(--cbm-card-bg);
            border: 1px solid var(--cbm-card-border);
            border-radius: 1.125rem;
            padding: .85rem .95rem;
            box-shadow: var(--cbm-card-shadow);
        }
        .cbm-light .cbm-auto-card-table tbody tr {
            background: #FFFFFF;
            border-color: #DEE0ED;
            box-shadow: var(--cbm-card-shadow);
        }
        .cbm-auto-card-table tbody tr:hover {
            background: var(--cbm-card-bg);
        }
        .cbm-light .cbm-auto-card-table tbody tr:hover {
            background: #FFFFFF;
        }
        .cbm-auto-card-table tbody td {
            display: block !important;
            padding: .46rem 0 !important;
            border-bottom: 1px solid var(--cbm-divider) !important;
            white-space: normal !important;
            word-break: break-word;
            text-align: left !important;
            position: static !important;
            background: transparent !important;
            box-shadow: none !important;
            border-left: none !important;
            max-width: none !important;
            min-width: 0 !important;
        }
        .cbm-auto-card-table tbody td::before {
            content: attr(data-label);
            display: block;
            font-size: .66rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--cbm-text-muted);
            text-align: left;
            margin-bottom: .18rem;
        }
        .cbm-auto-card-table tbody td[data-label=""]::before {
            display: none;
        }
        .cbm-auto-card-table tbody td:last-child {
            border-bottom: none !important;
        }
        .cbm-auto-card-table tbody td.cbm-tcard-actions {
            display: flex !important;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: .4rem;
            padding-top: .65rem !important;
            border-top: 1px solid var(--cbm-divider);
            border-bottom: none !important;
        }
        .cbm-auto-card-table tbody td.cbm-tcard-actions::before {
            display: none;
        }
        .cbm-auto-card-table tbody td.cbm-tcard-check {
            display: flex !important;
            justify-content: flex-start;
        }
        .cbm-auto-card-table tbody td.cbm-tcard-check::before {
            display: none;
        }
        .cbm-auto-card-table tbody tr.cbm-tcard-span-row td {
            display: block !important;
            text-align: center;
            border-bottom: none !important;
        }
        .cbm-auto-card-table tbody tr.cbm-tcard-span-row td::before {
            display: none;
        }
    }

    @media (min-width: 640px) and (max-width: 767px) {
        .mcard-search-row {
            top: 4rem;
        }
    }

    /* 10. Respect Reduced Motion Accessibility Preference */
    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after {
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.01ms !important;
            scroll-behavior: auto !important;
        }
    }

    /* 11. Per-module Read-Only UI Guard (paired with server-side LivewireSecurityGuard & EnsureModuleAccess) */
    .cbm-readonly-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        flex-wrap: wrap;
        padding: .65rem 1rem;
        margin-bottom: 1rem;
        border-radius: .75rem;
        border: 1px solid rgba(245, 158, 11, .35);
        background: rgba(245, 158, 11, .1);
        color: var(--cbm-text);
        font-size: .8125rem;
        font-weight: 600;
    }
    .cbm-readonly-mode [wire\:click*="create"],
    .cbm-readonly-mode [wire\:click*="edit"],
    .cbm-readonly-mode [wire\:click*="delete"],
    .cbm-readonly-mode [wire\:click*="remove"],
    .cbm-readonly-mode [wire\:click*="save"],
    .cbm-readonly-mode [wire\:click*="store"],
    .cbm-readonly-mode [wire\:click*="update"],
    .cbm-readonly-mode [wire\:click*="import"],
    .cbm-readonly-mode [wire\:click*="syncNow"],
    .cbm-readonly-mode [wire\:click*="accept"],
    .cbm-readonly-mode [wire\:click*="reject"],
    .cbm-readonly-mode [wire\:click*="bulkRemove"],
    .cbm-readonly-mode [wire\:click*="collectAndPush"],
    .cbm-readonly-mode [wire\:click*="collectSelected"],
    .cbm-readonly-mode [wire\:click*="applyQuickFilter"],
    .cbm-readonly-mode [wire\:click*="submit"],
    .cbm-readonly-mode [wire\:click*="openUpload"],
    .cbm-readonly-mode [wire\:click*="openCreate"],
    .cbm-readonly-mode [wire\:click*="openEdit"],
    .cbm-readonly-mode [wire\:click*="openEvidence"],
    .cbm-readonly-mode [wire\:click*="openStatusOpen"],
    .cbm-readonly-mode [wire\:click*="openUnplanned"],
    .cbm-readonly-mode form[wire\:submit] button[type="submit"],
    .cbm-readonly-mode form[x-on\:submit\.prevent] button[type="submit"] {
        display: none !important;
    }

    </style>
    <!-- SweetAlert2 for popups -->
    <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
</head>
<body>
<div id="cbm-app" class="cbm-app">

    {{-- Mobile overlay --}}
    <div id="cbm-overlay" class="cbm-overlay" onclick="cbmCloseSidebar()"></div>

    {{-- ══════════ SIDEBAR ══════════ --}}
    @include('components.layouts.partials.sidebar')

    {{-- ══════════ MAIN ══════════ --}}
    <div class="cbm-main">

        {{-- Topbar --}}
        <header class="cbm-topbar">

            {{-- Hamburger / Toggle Sidebar --}}
            <button class="cbm-hamburger" onclick="cbmToggleSidebar()" aria-label="Toggle sidebar" title="Buka / Tutup Sidebar">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>

            {{-- Search --}}
            <div class="cbm-search">
                <div class="cbm-search-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                </div>
                <input type="text" placeholder="Cari laporan, station...">
            </div>

            <div class="cbm-topbar-spacer"></div>

            {{-- Actions --}}
            <div class="cbm-topbar-actions">

                {{-- Theme Toggle --}}
                <button id="cbm-theme-btn" class="cbm-icon-btn" onclick="cbmToggleTheme()" aria-label="Toggle theme">
                    <svg id="cbm-app-sun" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 2.25a.75.75 0 01.75.75v2.25a.75.75 0 01-1.5 0V3a.75.75 0 01.75-.75zM7.5 12a4.5 4.5 0 119 0 4.5 4.5 0 01-9 0zM18.894 6.166a.75.75 0 00-1.06-1.06l-1.591 1.59a.75.75 0 101.06 1.061l1.591-1.59zM21.75 12a.75.75 0 01-.75.75h-2.25a.75.75 0 010-1.5H21a.75.75 0 01.75.75zM17.834 18.894a.75.75 0 001.06-1.06l-1.59-1.591a.75.75 0 10-1.061 1.06l1.59 1.591zM12 18a.75.75 0 01.75.75V21a.75.75 0 01-1.5 0v-2.25A.75.75 0 0112 18zM7.772 17.303a.75.75 0 00-1.06 1.06l1.59 1.591a.75.75 0 001.061-1.06l-1.59-1.591zM6 12a.75.75 0 01-.75.75H3a.75.75 0 010-1.5h2.25A.75.75 0 016 12zM6.166 5.106a.75.75 0 011.06 1.06L5.636 7.756a.75.75 0 01-1.061-1.06l1.59-1.59z" />
                    </svg>
                    <svg id="cbm-app-moon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="display:none;">
                        <path fill-rule="evenodd" d="M9.528 1.718a.75.75 0 01.162.819A8.97 8.97 0 009 6a9 9 0 009 9 8.97 8.97 0 003.463-.69.75.75 0 01.981.98 10.503 10.503 0 01-9.694 6.46c-5.799 0-10.5-4.701-10.5-10.5 0-4.368 2.667-8.112 6.46-9.694a.75.75 0 01.818.162z" clip-rule="evenodd" />
                    </svg>
                </button>

                {{-- Notifications --}}
                @php
                    $unreadNotifCount = auth()->check() ? auth()->user()->unreadNotifications()->count() : 0;
                @endphp
                <div class="cbm-dropdown-container" x-data="{ open: false }">
                    <button class="cbm-icon-btn" @click="open = !open" @click.outside="open = false" style="position: relative;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.25 9a6.75 6.75 0 0113.5 0v.75c0 2.123.8 4.057 2.118 5.52a.75.75 0 01-.297 1.206c-1.544.57-3.16.99-4.831 1.243a3.75 3.75 0 11-7.48 0 24.585 24.585 0 01-4.831-1.244.75.75 0 01-.298-1.205A8.217 8.217 0 005.25 9.75V9zm4.502 8.9a2.25 2.25 0 104.496 0 25.057 25.057 0 01-4.496 0z" clip-rule="evenodd" />
                        </svg>
                        @if($unreadNotifCount > 0)
                        <span class="cbm-notif-badge">{{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}</span>
                        @endif
                    </button>
                    <div class="cbm-dropdown-menu" x-show="open" style="display: none;" x-transition>
                        <div class="cbm-dropdown-header">Notifikasi Terbaru</div>
                        <div class="cbm-dropdown-divider"></div>
                        @if($unreadNotifCount > 0)
                        <div style="padding: 1rem 0.5rem; text-align: center; color: var(--cbm-text); font-size: 0.8125rem;">
                            Anda memiliki <strong>{{ $unreadNotifCount }}</strong> notifikasi baru.
                        </div>
                        @else
                        <div style="padding: 1rem 0.5rem; text-align: center; color: var(--cbm-text-muted); font-size: 0.8125rem;">
                            Tidak ada notifikasi baru
                        </div>
                        @endif
                        <div class="cbm-dropdown-divider"></div>
                        <a href="{{ route('notifications.index') }}" class="cbm-dropdown-item" style="justify-content: center; color: var(--cbm-blue);">
                            Lihat Semua Notifikasi
                        </a>
                    </div>
                </div>

                {{-- User --}}
                <div class="cbm-dropdown-container" x-data="{ open: false }">
                    <div class="cbm-topbar-user" @click="open = !open" @click.outside="open = false" style="cursor:pointer;">
                        <div class="cbm-topbar-avatar">
                            {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 2)) }}
                        </div>
                        <span class="cbm-topbar-uname">{{ explode(' ', auth()->user()->name ?? 'User')[0] }}</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd" d="M12.53 16.28a.75.75 0 01-1.06 0l-7.5-7.5a.75.75 0 011.06-1.06L12 14.69l6.97-6.97a.75.75 0 111.06 1.06l-7.5 7.5z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="cbm-dropdown-menu" x-show="open" style="display: none;" x-transition>
                        <div class="cbm-dropdown-header">Akun Saya</div>
                        <div class="cbm-dropdown-divider"></div>
                        <a href="{{ route('profile.index') }}" class="cbm-dropdown-item">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                            </svg>
                            Profil & Pengaturan
                        </a>
                        <button onclick="event.preventDefault(); document.getElementById('cbm-logout-form').submit();" class="cbm-dropdown-item" style="color: var(--cbm-red);">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="color: var(--cbm-red);">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                            </svg>
                            Log Out
                        </button>
                    </div>
                </div>
            </div>
        </header>

        {{-- Page content --}}
        @php
            $activeModuleKey = \App\Support\Security\ModuleAccessRegistry::moduleKeyForRoute(request()->route()?->getName());
            $activeModuleMeta = $activeModuleKey ? \App\Support\Security\ModuleAccessRegistry::get($activeModuleKey) : null;
            $isModuleReadOnly = auth()->check()
                && $activeModuleKey !== null
                && ! empty($activeModuleMeta['supports_crud'])
                && ! \App\Services\Auth\ModulePermissionService::canManage(auth()->user(), $activeModuleKey);
        @endphp
        <main class="cbm-content {{ $isModuleReadOnly ? 'cbm-readonly-mode' : '' }}">
            @if($isModuleReadOnly)
                <div class="cbm-readonly-banner" role="status">
                    <div style="display:flex;align-items:center;gap:.55rem;">
                        <span style="display:inline-flex;align-items:center;padding:.18rem .55rem;border-radius:999px;background:#f59e0b;color:#17161B;font-size:.7rem;font-weight:800;letter-spacing:.03em;text-transform:uppercase;">Read-Only</span>
                        <span>Mode Read-Only aktif untuk modul <strong>{{ $activeModuleMeta['label'] ?? $activeModuleKey }}</strong>. Anda dapat melihat, memfilter, dan mengunduh data tanpa melakukan perubahan.</span>
                    </div>
                </div>
            @endif
            {{-- Global Skeleton Mask Overlay (Active on Livewire Navigation & Heavy Loads) --}}
            <div id="cbm-page-skeleton" class="cbm-skeleton-mask-overlay" aria-hidden="true">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem;">
                    <div style="display:flex; flex-direction:column; gap:.55rem;">
                        <div class="cbm-skel" style="width:8.5rem; height:1.1rem; border-radius:999px;"></div>
                        <div class="cbm-skel" style="width:18rem; height:1.85rem;"></div>
                        <div class="cbm-skel" style="width:24rem; max-width:80vw; height:.9rem;"></div>
                    </div>
                    <div style="display:flex; gap:.5rem;">
                        <div class="cbm-skel" style="width:7.5rem; height:2.25rem; border-radius:.75rem;"></div>
                        <div class="cbm-skel" style="width:7.5rem; height:2.25rem; border-radius:.75rem;"></div>
                    </div>
                </div>

                <div class="cbm-skel-grid">
                    @for($sk = 0; $sk < 4; $sk++)
                        <div class="cbm-skel-card">
                            <div class="cbm-skel" style="width:45%; height:.75rem;"></div>
                            <div class="cbm-skel" style="width:62%; height:1.8rem;"></div>
                            <div class="cbm-skel" style="width:78%; height:.7rem;"></div>
                        </div>
                    @endfor
                </div>

                <div class="cbm-skel-table">
                    <div style="display:flex; justify-content:space-between; gap:.75rem; flex-wrap:wrap; padding-bottom:.75rem; border-bottom:1px solid var(--cbm-divider);">
                        <div class="cbm-skel" style="width:14rem; height:2rem; border-radius:.65rem;"></div>
                        <div style="display:flex; gap:.5rem;">
                            <div class="cbm-skel" style="width:6.5rem; height:2rem; border-radius:.65rem;"></div>
                            <div class="cbm-skel" style="width:6.5rem; height:2rem; border-radius:.65rem;"></div>
                        </div>
                    </div>
                    @for($sr = 0; $sr < 6; $sr++)
                        <div class="cbm-skel-row">
                            <div class="cbm-skel" style="height:1rem; width:85%;"></div>
                            <div class="cbm-skel" style="height:1rem; width:70%;"></div>
                            <div class="cbm-skel" style="height:1rem; width:60%;"></div>
                            <div class="cbm-skel" style="height:1.35rem; width:75%; border-radius:999px;"></div>
                            <div class="cbm-skel" style="height:1rem; width:55%;"></div>
                        </div>
                    @endfor
                </div>
            </div>

            {{ $slot }}
            
            {{-- Footer --}}
            <footer style="text-align: center; padding: 3rem 0 1rem; margin-top: auto; color: var(--cbm-text-muted); font-size: 0.8125rem; font-weight: 500;">
                &copy; {{ date('Y') }} copyright by chairul anwar
            </footer>
        </main>

    </div>
</div>

{{-- Global Animated SVG Approval Checkmark Overlay --}}
<div id="cbm-approve-anim" class="cbm-approve-toast" role="status" aria-live="polite" aria-atomic="true">
    <div class="cbm-approve-icon-wrap" aria-hidden="true">
        <span class="cbm-approve-halo"></span>
        <svg class="cbm-approve-svg" viewBox="0 0 52 52" xmlns="http://www.w3.org/2000/svg">
            <circle class="cbm-approve-fill" cx="26" cy="26" r="24" />
            <circle class="cbm-approve-circle" cx="26" cy="26" r="24" />
            <path class="cbm-approve-check" d="M15.5 26.8l7.2 7.2 14.3-15.2" />
        </svg>
    </div>
    <div class="cbm-approve-copy">
        <div id="cbm-approve-title" class="cbm-approve-title">Approved</div>
        <div id="cbm-approve-msg" class="cbm-approve-msg"></div>
    </div>
    <span class="cbm-approve-bar" aria-hidden="true"></span>
</div>

{{-- Global WhatsApp Report Dispatcher & QR Modal --}}
@livewire('components.whats-app-report-modal')

@livewireScripts

@include('components.layouts.partials.scripts')
</body>
</html>
