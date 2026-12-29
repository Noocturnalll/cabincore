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
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&display=swap" rel="stylesheet"></noscript>

    <!-- Chart.js -->
    <script src="{{ asset('vendor/chartjs/chart.umd.js') }}" defer></script>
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
                    if (!this.$refs.canvas) return;
                    if (!window.Chart) {
                        window.addEventListener('load', () => this.init(), { once: true });
                        return;
                    }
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
            if (sessionStorage.getItem('cbm-login-launch') === '1') {
                sessionStorage.removeItem('cbm-login-launch');
                document.documentElement.classList.add('cbm-from-login');
                setTimeout(function () {
                    document.documentElement.classList.remove('cbm-from-login');
                }, 750);
            }
        } catch (e) {}
    </script>

    <!-- Vite Assets -->
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    @livewireStyles
    @stack('styles')

    <link rel="stylesheet" href="{{ asset('css/cbm-layout.css') }}?v={{ filemtime(public_path('css/cbm-layout.css')) }}">
    <!-- SweetAlert2 fallback when Vite bundle is unavailable -->
    @if (! file_exists(public_path('build/manifest.json')) && ! file_exists(public_path('hot')))
        <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}" defer></script>
    @endif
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
                    $unreadNotifCount = auth()->check()
                        ? \Illuminate\Support\Facades\Cache::remember('user:'.auth()->id().':unread_notif_cnt', 30, static fn () => auth()->user()->unreadNotifications()->count())
                        : 0;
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
