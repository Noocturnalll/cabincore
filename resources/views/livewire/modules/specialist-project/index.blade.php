@use('App\Exports\SpecialistProjectExport')
@use('App\Models\SpecialistProject')
<div class="cbm-page-container">
    <style>
        .sp-stat-card,
        .sp-prod-card {
            background: var(--cbm-card-bg);
            border: 1px solid var(--cbm-card-border);
            transition: transform .18s cubic-bezier(.22, 1, .36, 1), box-shadow .18s ease, border-color .18s ease;
            will-change: transform;
        }
        .sp-stat-card:hover,
        .sp-prod-card:hover {
            transform: translateY(-4px) scale(1.015);
            box-shadow: 0 14px 28px -10px rgba(0, 0, 0, .42), 0 4px 10px -2px rgba(0, 0, 0, .25);
            border-color: var(--cbm-blue);
        }
        .cbm-light .sp-stat-card:hover,
        .cbm-light .sp-prod-card:hover {
            box-shadow: 0 14px 28px -10px rgba(30, 34, 56, .16), 0 4px 10px -2px rgba(30, 34, 56, .08);
        }
        .sp-stat-card.is-active {
            border-color: var(--cbm-blue);
            box-shadow: 0 0 0 1px var(--cbm-blue-glow);
        }
        .sp-stat-label,
        .sp-prod-title {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--cbm-text-muted);
        }
        .sp-stat-value,
        .sp-prod-value {
            font-family: 'Montserrat', sans-serif;
            font-weight: 800;
            color: var(--cbm-text);
            font-variant-numeric: tabular-nums;
        }
        .sp-metric-chip {
            padding: 0.18rem 0.55rem;
            border-radius: 999px;
            background: var(--cbm-status-neutral-bg);
            color: var(--cbm-status-neutral-text);
            border: 1px solid var(--cbm-card-border);
            font-weight: 700;
        }
        .sp-status-dot {
            display: inline-block;
            width: 7px;
            height: 7px;
            border-radius: 999px;
            margin-right: 0.35rem;
            vertical-align: middle;
        }
        .sp-flow-panel {
            background: var(--cbm-card-bg);
            border: 1px solid var(--cbm-card-border);
            border-radius: 14px;
            padding: 1rem 1.15rem;
            margin-bottom: 1.25rem;
        }
        .sp-flow-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            flex-wrap: wrap;
        }
        .sp-flow-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 0.78rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--cbm-text);
        }
        .sp-flow-sub {
            font-size: 0.76rem;
            color: var(--cbm-text-muted);
            margin-top: 0.15rem;
        }
        .sp-flow-toggle {
            padding: 0.35rem 0.75rem;
            border-radius: 8px;
            border: 1px solid var(--cbm-card-border);
            background: var(--cbm-card-bg-subtle);
            color: var(--cbm-text-muted);
            font-size: 0.74rem;
            font-weight: 700;
            cursor: pointer;
            transition: color .16s ease, border-color .16s ease, background .16s ease;
        }
        .sp-flow-toggle:hover {
            color: var(--cbm-text);
            border-color: var(--cbm-blue);
        }
        .sp-flow-toggle.is-active {
            border-color: var(--cbm-blue);
            color: var(--cbm-text);
            box-shadow: 0 0 0 1px var(--cbm-blue-glow);
        }
        .sp-flow-steps {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.85rem;
            margin-top: 0.85rem;
        }
        .sp-flow-step {
            position: relative;
            text-align: left;
            width: 100%;
            background: var(--cbm-card-bg-subtle);
            border: 1px solid var(--cbm-card-border);
            border-radius: 12px;
            padding: 0.85rem 0.95rem;
            cursor: pointer;
            transition: transform .18s cubic-bezier(.22, 1, .36, 1), box-shadow .18s ease, border-color .18s ease, background .18s ease;
        }
        .sp-flow-step:hover {
            transform: translateY(-3px);
            border-color: var(--cbm-blue);
            background: var(--cbm-card-bg-elevated);
            box-shadow: 0 10px 22px -10px rgba(0, 0, 0, .35);
        }
        .cbm-light .sp-flow-step:hover {
            box-shadow: 0 10px 22px -10px rgba(30, 34, 56, .14);
        }
        .sp-flow-step.is-active {
            border-color: var(--cbm-blue);
            box-shadow: 0 0 0 1px var(--cbm-blue-glow);
            background: var(--cbm-card-bg-elevated);
        }
        .sp-flow-step-top {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .sp-flow-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.5rem;
            height: 1.5rem;
            border-radius: 999px;
            font-family: 'Montserrat', sans-serif;
            font-size: 0.72rem;
            font-weight: 800;
            background: var(--cbm-status-neutral-bg);
            color: var(--cbm-text);
            border: 1px solid var(--cbm-card-border);
            flex-shrink: 0;
        }
        .sp-flow-step.is-active .sp-flow-num {
            background: var(--cbm-blue-strong);
            color: #FFFFFF;
            border-color: var(--cbm-blue-strong);
        }
        .sp-flow-step-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 0.8rem;
            font-weight: 800;
            color: var(--cbm-text);
            line-height: 1.3;
        }
        .sp-flow-step-desc {
            font-size: 0.74rem;
            color: var(--cbm-text-muted);
            line-height: 1.45;
            margin-top: 0.45rem;
        }
        .sp-flow-count {
            margin-left: auto;
            font-family: 'Montserrat', sans-serif;
            font-size: 0.7rem;
            font-weight: 800;
            padding: 0.12rem 0.48rem;
            border-radius: 999px;
            background: var(--cbm-card-bg);
            color: var(--cbm-text);
            border: 1px solid var(--cbm-card-border);
            font-variant-numeric: tabular-nums;
            flex-shrink: 0;
        }
        .sp-flow-special {
            margin-top: 0.85rem;
            padding-top: 0.8rem;
            border-top: 1px solid var(--cbm-card-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .sp-flow-special-badge {
            padding: 0.18rem 0.55rem;
            border-radius: 999px;
            background: var(--cbm-status-neutral-bg);
            color: var(--cbm-status-neutral-text);
            border: 1px solid var(--cbm-card-border);
            font-size: 0.66rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            white-space: nowrap;
        }
        @media (min-width: 1101px) {
            .sp-flow-step:not(:last-child)::after {
                content: '→';
                position: absolute;
                right: -0.72rem;
                top: 50%;
                transform: translateY(-50%);
                font-size: 0.85rem;
                font-weight: 800;
                color: var(--cbm-text-muted);
                pointer-events: none;
                z-index: 2;
            }
        }
        @media (max-width: 1100px) {
            .sp-flow-steps {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 640px) {
            .sp-flow-steps {
                grid-template-columns: 1fr;
            }
        }
        .sp-mobile-cards { display: none; }
        .sp-header-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            align-items: center;
        }
        .sp-top-scroll {
            width: 100%;
            overflow-x: auto;
            overflow-y: hidden;
            border-bottom: 1px solid var(--cbm-card-border, rgba(255,255,255,.08));
            scrollbar-width: thin;
        }
        .sp-top-scroll-inner { height: 1px; }
        .sp-table-wrap {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .sp-table {
            width: max-content !important;
            min-width: 100% !important;
            table-layout: auto;
            font-size: .8rem;
        }
        .sp-table th {
            white-space: nowrap;
        }
        .sp-table td {
            vertical-align: top;
        }
        .sp-cell-wrap {
            white-space: normal;
            min-width: 11rem;
            max-width: 18rem;
            line-height: 1.38;
        }
        @media (max-width: 768px) {
            .sp-top-scroll,
            .sp-desktop-table { display: none; }
            .sp-mobile-cards { display: grid; gap: .65rem; padding: .75rem; }
            .sp-mcard {
                border: 1px solid var(--cbm-card-border, rgba(255,255,255,.08));
                border-radius: .7rem;
                padding: .8rem .9rem;
                background: var(--cbm-nav-hover, rgba(255,255,255,.02));
            }
            .sp-mcard-head {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: .5rem;
                margin-bottom: .45rem;
            }
            .sp-mcard-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: .35rem .65rem;
                font-size: .76rem;
                margin-bottom: .5rem;
            }
        }
        @media (max-width: 640px) {
            .sp-header-actions {
                width: 100%;
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: .45rem;
            }
            .sp-header-actions button,
            .sp-header-actions a {
                width: 100%;
                justify-content: center;
                text-align: center;
            }
        }
    </style>
    {{-- Autocomplete Datalist for Aircraft Registrations --}}
    <datalist id="aircraft-reg-list">
        @foreach($aircraftList as $reg)
            <option value="{{ $reg }}"></option>
        @endforeach
    </datalist>

    {{-- Page Header --}}
    <div class="mod-header" style="margin-bottom: 1.25rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-blue">
                PRODUCTION &bull; SPECIALIST WORKSHOP
            </span>
            <h1 class="mod-title">
                Specialist Project &bull; Workshop Component Repair
            </h1>
            <p class="mod-subtitle">
                Repair Order, antrean barang U/S, workshop repair, part robbing, ready stock, dan cek harian U/S.
            </p>
        </div>
        <div class="mod-actions sp-header-actions">
            <button type="button" wire:click="openIncomingModal" class="mod-btn-primary">
                <svg style="width:1rem;height:1rem;" viewBox="0 0 20 20" fill="currentColor"><path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/></svg>
                Incoming Repair
            </button>
            <button type="button" wire:click="openRobbingModal" class="mod-btn-outline">
                <svg style="width:1rem;height:1rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M13.2 2.24a.75.75 0 00.04 1.06l2.1 1.95H6.75a.75.75 0 000 1.5h8.59l-2.1 1.95a.75.75 0 101.02 1.1l3.5-3.25a.75.75 0 000-1.1l-3.5-3.25a.75.75 0 00-1.06.04zm-6.4 8a.75.75 0 00-1.06-.04l-3.5 3.25a.75.75 0 000 1.1l3.5 3.25a.75.75 0 101.02-1.1l-2.1-1.95h8.59a.75.75 0 000-1.5H4.66l2.1-1.95a.75.75 0 00.04-1.06z" clip-rule="evenodd"/></svg>
                Part Robbing
            </button>
            @php
                $exportBaseParams = [
                    'tab' => $activeTab,
                    'search' => $search,
                    'station' => $stationFilter,
                    'priority' => $priorityFilter,
                    'check_date' => $dailyCheckDate,
                    'check_filter' => $dailyCheckFilter,
                ];
            @endphp
            <a href="{{ route('modules.specialist.export', array_merge($exportBaseParams, ['scope' => 'current'])) }}" class="mod-btn-outline" style="text-decoration:none;display:inline-flex;align-items:center;" title="Ekspor tabel tab aktif ke Excel">
                Export Excel
            </a>
            <a href="{{ route('modules.specialist.export', array_merge($exportBaseParams, ['scope' => 'all'])) }}" class="mod-btn-outline" style="text-decoration:none;display:inline-flex;align-items:center;" title="Ekspor seluruh 4 tab dan Pivot Rekapitulasi ke Excel">
                Export Semua Tab
            </a>
        </div>
    </div>

    <div
        class="sp-flow-panel"
        x-data="{ openFlow: (function(){ try { return localStorage.getItem('cbm_sp_flow_collapsed') !== '1'; } catch(e){ return true; } })() }"
    >
        <div class="sp-flow-head">
            <div>
                <div class="sp-flow-title">Alur Specialist Project</div>
                <div class="sp-flow-sub">Ikuti urutan 1 &rarr; 4 untuk perbaikan komponen reguler. Klik salah satu tahap untuk langsung membuka tab terkait.</div>
            </div>
            <button
                type="button"
                class="sp-flow-toggle"
                @click="openFlow = !openFlow; try { localStorage.setItem('cbm_sp_flow_collapsed', openFlow ? '0' : '1'); } catch(e){}"
                x-text="openFlow ? 'Sembunyikan Alur' : 'Tampilkan Alur'"
            >
                Sembunyikan Alur
            </button>
        </div>

        <div x-show="openFlow" x-cloak>
            <div class="sp-flow-steps">
                <button type="button" wire:click="setTab('incoming')" class="sp-flow-step {{ $activeTab === 'incoming' ? 'is-active' : '' }}">
                    <div class="sp-flow-step-top">
                        <span class="sp-flow-num">1</span>
                        <span class="sp-flow-step-title">Catat Incoming Repair</span>
                        <span class="sp-flow-count">{{ $stats['incoming'] }}</span>
                    </div>
                    <div class="sp-flow-step-desc">
                        Klik + Incoming Repair untuk input part rusak (U/S). Nomor RO &amp; Tag U/S dibuat otomatis, lalu cetak &amp; tempel label fisik di part.
                    </div>
                </button>

                <button type="button" wire:click="setTab('in_repair')" class="sp-flow-step {{ $activeTab === 'in_repair' ? 'is-active' : '' }}">
                    <div class="sp-flow-step-top">
                        <span class="sp-flow-num">2</span>
                        <span class="sp-flow-step-title">Pengerjaan Workshop Repair</span>
                        <span class="sp-flow-count">{{ $stats['in_repair'] }}</span>
                    </div>
                    <div class="sp-flow-step-desc">
                        Klik Mulai Repair dari antrean, lalu Update Progress hingga 100% / Completed (atau klik + IMS Repair jika dikirim ke antrean IMS).
                    </div>
                </button>

                <button type="button" wire:click="setTab('daily_us')" class="sp-flow-step {{ $activeTab === 'daily_us' ? 'is-active' : '' }}">
                    <div class="sp-flow-step-top">
                        <span class="sp-flow-num">3</span>
                        <span class="sp-flow-step-title">Kontrol Harian Barang U/S</span>
                        <span class="sp-flow-count">{{ $stats['us_checked_today'] }}/{{ $stats['us_total'] }}</span>
                    </div>
                    <div class="sp-flow-step-desc">
                        Selama part berstatus U/S atau In Repair, lakukan Cek OK / Catat Temuan per shift agar label fisik &amp; rak karantina tetap terkontrol.
                    </div>
                </button>

                <button type="button" wire:click="setTab('ready')" class="sp-flow-step {{ $activeTab === 'ready' ? 'is-active' : '' }}">
                    <div class="sp-flow-step-top">
                        <span class="sp-flow-num">4</span>
                        <span class="sp-flow-step-title">Ready Stock &amp; Alokasi</span>
                        <span class="sp-flow-count">{{ $stats['ready'] }}</span>
                    </div>
                    <div class="sp-flow-step-desc">
                        Progress 100% otomatis jadi Serviceable + Release Cert. Klik Alokasi Part untuk Pasang ke Pesawat atau masuk Warehouse Stock (auto-sync Asset).
                    </div>
                </button>
            </div>

            <div class="sp-flow-special">
                <div style="display:flex; align-items:flex-start; gap:0.65rem; flex-wrap:wrap; flex:1; min-width:220px;">
                    <span class="sp-flow-special-badge">Jalur Khusus AOG</span>
                    <div>
                        <div style="font-family:'Montserrat',sans-serif; font-size:0.78rem; font-weight:800; color:var(--cbm-text);">
                            Part Robbing (Kanibal Pesawat Donor → Penerima)
                        </div>
                        <div style="font-size:0.73rem; color:var(--cbm-text-muted); margin-top:0.15rem; line-height:1.4;">
                            Untuk kebutuhan darurat AOG tanpa antrean repair: klik Part Robbing, isi No. WO serta Donor A/C → Recipient A/C untuk pencatatan transfer langsung.
                        </div>
                    </div>
                </div>
                <button type="button" wire:click="setTab('robbing')" class="sp-flow-toggle {{ $activeTab === 'robbing' ? 'is-active' : '' }}">
                    Buka Tab Part Robbing ({{ $stats['robbing'] }})
                </button>
            </div>
        </div>
    </div>

    {{-- Stats Cards Banner (Uniform Neutral Hover-Lift, Ordered 1→4 + Part Robbing + AOG) --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 195px), 1fr)); gap: 0.95rem; margin-bottom: 1.25rem;">
        {{-- Stat 1: Incoming Queue --}}
        <div wire:click="setTab('incoming')" class="mod-card sp-stat-card {{ $activeTab === 'incoming' ? 'is-active' : '' }}" style="cursor: pointer; padding: 1.1rem 1.2rem;">
            <div class="sp-stat-label">
                Incoming Queue
            </div>
            <div class="sp-stat-value" style="font-size: 1.75rem; margin-top: 0.3rem;">
                {{ $stats['incoming'] }} <span style="font-size: 0.8rem; font-weight: 600; color: var(--cbm-text-muted); font-family: inherit;">Items</span>
            </div>
            <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">
                Unserviceable waiting repair
            </div>
        </div>

        {{-- Stat 2: Workshop Repair --}}
        <div wire:click="setTab('in_repair')" class="mod-card sp-stat-card {{ $activeTab === 'in_repair' ? 'is-active' : '' }}" style="cursor: pointer; padding: 1.1rem 1.2rem;">
            <div class="sp-stat-label">
                Workshop Repair
            </div>
            <div class="sp-stat-value" style="font-size: 1.75rem; margin-top: 0.3rem;">
                {{ $stats['in_repair'] }} <span style="font-size: 0.8rem; font-weight: 600; color: var(--cbm-text-muted); font-family: inherit;">Projects</span>
            </div>
            <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">
                Active workshop repair
            </div>
        </div>

        {{-- Stat 3: Daily U/S Control --}}
        <div wire:click="setTab('daily_us')" class="mod-card sp-stat-card {{ $activeTab === 'daily_us' ? 'is-active' : '' }}" style="cursor: pointer; padding: 1.1rem 1.2rem;">
            <div class="sp-stat-label">
                Daily U/S Control
            </div>
            <div class="sp-stat-value" style="font-size: 1.75rem; margin-top: 0.3rem;">
                {{ $stats['us_checked_today'] }}/{{ $stats['us_total'] }} <span style="font-size: 0.78rem; font-weight: 600; color: var(--cbm-text-muted); font-family: inherit;">Checked</span>
            </div>
            <div style="font-size: 0.72rem; color: {{ $stats['us_issues'] > 0 ? 'var(--cbm-status-danger-text)' : 'var(--cbm-text-muted)' }}; font-weight: {{ $stats['us_issues'] > 0 ? '700' : '400' }}; margin-top: 0.25rem;">
                @if($stats['us_issues'] > 0)
                    <span class="sp-status-dot" style="background: var(--cbm-status-danger);"></span>{{ $stats['us_issues'] }} Tanpa Label / Temuan
                @else
                    Semua label &amp; rak terkontrol
                @endif
            </div>
        </div>

        {{-- Stat 4: Ready Stock --}}
        <div wire:click="setTab('ready')" class="mod-card sp-stat-card {{ $activeTab === 'ready' ? 'is-active' : '' }}" style="cursor: pointer; padding: 1.1rem 1.2rem;">
            <div class="sp-stat-label">
                Ready Stock
            </div>
            <div class="sp-stat-value" style="font-size: 1.75rem; margin-top: 0.3rem;">
                {{ $stats['ready'] }} <span style="font-size: 0.8rem; font-weight: 600; color: var(--cbm-text-muted); font-family: inherit;">Serviceable</span>
            </div>
            <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">
                Ready to install / warehouse
            </div>
        </div>

        {{-- Stat 5: Part Robbing --}}
        <div wire:click="setTab('robbing')" class="mod-card sp-stat-card {{ $activeTab === 'robbing' ? 'is-active' : '' }}" style="cursor: pointer; padding: 1.1rem 1.2rem;">
            <div class="sp-stat-label">
                Part Robbing
            </div>
            <div class="sp-stat-value" style="font-size: 1.75rem; margin-top: 0.3rem;">
                {{ $stats['robbing'] }} <span style="font-size: 0.8rem; font-weight: 600; color: var(--cbm-text-muted); font-family: inherit;">Parts</span>
            </div>
            <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">
                Donor &rarr; recipient transfer
            </div>
        </div>

        {{-- Stat 6: AOG Priority --}}
        <div class="mod-card sp-stat-card" style="padding: 1.1rem 1.2rem;">
            <div class="sp-stat-label">
                AOG / Urgent
            </div>
            <div class="sp-stat-value" style="font-size: 1.75rem; margin-top: 0.3rem;">
                {{ $stats['aog_active'] }} <span style="font-size: 0.8rem; font-weight: 600; color: var(--cbm-text-muted); font-family: inherit;">Active</span>
            </div>
            <div style="font-size: 0.72rem; color: {{ $stats['aog_active'] > 0 ? 'var(--cbm-status-danger-text)' : 'var(--cbm-text-muted)' }}; font-weight: {{ $stats['aog_active'] > 0 ? '700' : '400' }}; margin-top: 0.25rem;">
                @if($stats['aog_active'] > 0)
                    <span class="sp-status-dot" style="background: var(--cbm-status-danger);"></span>High priority queue
                @else
                    High priority queue
                @endif
            </div>
        </div>
    </div>

    {{-- Ringkasan Produksi (Harian · Mingguan · Bulanan) --}}
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:0.85rem; margin-bottom:1.25rem;">
        @foreach([
            'daily' => ['title' => 'Produksi Harian'],
            'weekly' => ['title' => 'Produksi Mingguan'],
            'monthly' => ['title' => 'Produksi Bulanan'],
        ] as $horizonKey => $meta)
            @php
                $hp = $productionSummary[$horizonKey] ?? ['from' => now()->toDateString(), 'to' => now()->toDateString(), 'incoming' => 0, 'completed' => 0, 'robbing' => 0, 'output' => 0, 'daily_checks' => 0];
                $rangeText = $hp['from'] === $hp['to']
                    ? \Carbon\Carbon::parse($hp['from'])->format('d M Y')
                    : \Carbon\Carbon::parse($hp['from'])->format('d M').' - '.\Carbon\Carbon::parse($hp['to'])->format('d M Y');
            @endphp
            <div class="mod-card sp-prod-card" style="padding:0.95rem 1.15rem;">
                <div style="display:flex; justify-content:space-between; align-items:baseline; gap:0.5rem; margin-bottom:0.5rem;">
                    <span class="sp-prod-title">{{ $meta['title'] }}</span>
                    <span style="font-size:0.68rem; color:var(--cbm-text-muted);">{{ $rangeText }}</span>
                </div>
                <div style="display:flex; align-items:baseline; justify-content:space-between; gap:0.5rem; margin-bottom:0.55rem;">
                    <div>
                        <span class="sp-prod-value" style="font-size:1.5rem;">{{ number_format($hp['output'] ?? 0) }}</span>
                        <span style="font-size:0.72rem; font-weight:600; color:var(--cbm-text-muted);">Total Produksi</span>
                    </div>
                    <span style="font-size:0.72rem; font-weight:700; color:var(--cbm-text-muted);">Cek U/S: {{ number_format($hp['daily_checks'] ?? 0) }}</span>
                </div>
                <div style="display:flex; gap:0.4rem; flex-wrap:wrap; font-size:0.7rem;">
                    <span class="sp-metric-chip">Masuk: {{ number_format($hp['incoming'] ?? 0) }}</span>
                    <span class="sp-metric-chip">Selesai: {{ number_format($hp['completed'] ?? 0) }}</span>
                    <span class="sp-metric-chip">Robbing: {{ number_format($hp['robbing'] ?? 0) }}</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Tabs Navigation (Ordered 1→4 + Part Robbing) --}}
    <div class="wf-tabs" role="tablist" style="margin-bottom: 1.25rem; flex-wrap: wrap;">
        <button type="button" role="tab" wire:click="setTab('incoming')" class="wf-tab {{ $activeTab === 'incoming' ? 'on' : '' }}">
            1. Incoming Queue
            @if($stats['incoming'] > 0)
                <span class="wf-tab-count">{{ $stats['incoming'] }}</span>
            @endif
        </button>
        <button type="button" role="tab" wire:click="setTab('in_repair')" class="wf-tab {{ $activeTab === 'in_repair' ? 'on' : '' }}">
            2. Workshop Repair
            @if($stats['in_repair'] > 0)
                <span class="wf-tab-count">{{ $stats['in_repair'] }}</span>
            @endif
        </button>
        <button type="button" role="tab" wire:click="setTab('daily_us')" class="wf-tab {{ $activeTab === 'daily_us' ? 'on' : '' }}">
            3. Daily Control U/S
            @if($stats['us_issues'] > 0)
                <span class="wf-tab-count" style="background: var(--cbm-status-danger-bg); color: var(--cbm-status-danger-text);">{{ $stats['us_issues'] }}</span>
            @elseif($stats['us_total'] > 0)
                <span class="wf-tab-count">{{ $stats['us_total'] }}</span>
            @endif
        </button>
        <button type="button" role="tab" wire:click="setTab('ready')" class="wf-tab {{ $activeTab === 'ready' ? 'on' : '' }}">
            4. Ready Stock
            @if($stats['ready'] > 0)
                <span class="wf-tab-count">{{ $stats['ready'] }}</span>
            @endif
        </button>
        <button type="button" role="tab" wire:click="setTab('robbing')" class="wf-tab {{ $activeTab === 'robbing' ? 'on' : '' }}">
            Part Robbing
            @if($stats['robbing'] > 0)
                <span class="wf-tab-count">{{ $stats['robbing'] }}</span>
            @endif
        </button>
    </div>

    {{-- Main Table Container --}}
    <div class="mod-card">
        {{-- Toolbar Filters --}}
        <div class="mod-toolbar">
            <div style="display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center;">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari part, P/N, S/N, A/C Reg, kode..." class="cbm-input-control" style="min-width: 240px;">
                <select wire:model.live="stationFilter" class="cbm-select-control">
                    <option value="">All Station / Hangar</option>
                    @foreach(\App\Models\Airport::where('status', 'Aktif')->orderBy('kode')->get(['kode', 'nama']) as $ap)
                        <option value="{{ $ap->kode }}">{{ $ap->kode }} &mdash; {{ $ap->nama }}</option>
                    @endforeach
                </select>
                <select wire:model.live="priorityFilter" class="cbm-select-control">
                    <option value="">All Priority</option>
                    <option value="AOG">AOG</option>
                    <option value="URGENT">URGENT</option>
                    <option value="NORMAL">NORMAL</option>
                </select>
                @if($activeTab === 'daily_us')
                    <input type="date" wire:model.live="dailyCheckDate" class="cbm-input-control" title="Tanggal Cek Harian">
                    <select wire:model.live="dailyCheckShift" class="cbm-select-control" aria-label="Shift">
                        <option value="Pagi">Shift Pagi</option>
                        <option value="Malam">Shift Malam</option>
                    </select>
                    <select wire:model.live="dailyCheckFilter" class="cbm-select-control" aria-label="Filter Daily Control">
                        <option value="all">Semua Barang U/S</option>
                        <option value="unchecked">Belum Dicek Hari Ini</option>
                        <option value="issue">Temuan: Tanpa Label / Salah Rak</option>
                        <option value="ok">Terkontrol OK</option>
                    </select>
                @endif
            </div>
            <div style="font-size: 0.78rem; color: var(--cbm-text-muted);">
                @if($activeTab === 'incoming')
                    Antrean part unserviceable masuk workshop beserta nomor RO dan tag U/S.
                @elseif($activeTab === 'in_repair')
                    Part kabin <strong>Sedang di-Repair</strong> di workshop.
                @elseif($activeTab === 'robbing')
                    Pencatatan transfer part robbing donor &rarr; recipient.
                @elseif($activeTab === 'daily_us')
                    Kontrol harian fisik barang U/S: <strong>wajib berlabel &amp; berada di rak terkontrol</strong>.
                @else
                    Part hasil perbaikan berstatus <strong>SERVICEABLE</strong> siap alokasi.
                @endif
            </div>
        </div>

        @if($activeTab === 'daily_us')
            <div class="mod-table-wrap sp-table-wrap">
                <table class="mod-table sp-table">
                    <thead>
                        <tr>
                            <th style="text-align:center;">NO</th>
                            <th>RO &amp; TAG U/S</th>
                            <th>PART / P/N / S/N</th>
                            <th style="text-align:center;">QTY</th>
                            <th>ASAL A/C &amp; STATION</th>
                            <th>ZONA &amp; RAK TERDAFTAR</th>
                            <th>LABEL FISIK</th>
                            <th>STATUS CEK &middot; {{ \Carbon\Carbon::parse($dailyCheckDate ?: now()->toDateString())->format('d M Y') }}</th>
                            <th style="text-align:right;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $index => $item)
                            @php
                                $todayCheck = $item->dailyChecks->first();
                                $dcBadge = $item->dailyCheckBadge();
                            @endphp
                            <tr wire:key="sp-daily-{{ $item->id }}">
                                <td style="text-align:center; font-weight:700; color:var(--cbm-text-muted);">{{ $items->firstItem() + $index }}</td>
                                <td style="white-space:nowrap;">
                                    <div style="font-family:monospace; font-weight:800; color:var(--cbm-blue);">{{ $item->ro_number ?: '-' }}</div>
                                    <div style="font-family:monospace; font-size:0.72rem; color:{{ $item->us_tag_number ? 'var(--cbm-text-muted)' : 'var(--cbm-status-danger-text)' }}; font-weight:700;">{{ $item->us_tag_number ?: 'BELUM ADA TAG' }}</div>
                                </td>
                                <td class="sp-cell-wrap">
                                    <strong style="color:var(--cbm-text);">{{ $item->part_name ?: $item->title }}</strong>
                                    <div style="font-family:monospace; font-size:0.72rem; color:var(--cbm-text-muted);">
                                        P/N: {{ $item->part_number ?: '-' }} &bull; S/N: {{ $item->serial_number ?: '-' }}
                                    </div>
                                </td>
                                <td style="text-align:center; font-weight:700;">{{ (int) ($item->quantity ?: 1) }}</td>
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:700;">{{ $item->donor_reg ?: ($item->reg ?: '-') }}</div>
                                    <div style="font-size:0.72rem; color:var(--cbm-text-muted);">{{ $item->station ?: '-' }}</div>
                                </td>
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:700;">{{ $item->storage_zone ?: 'Quarantine U/S Rack' }}</div>
                                    <div style="font-size:0.72rem; color:var(--cbm-text-muted);">{{ $item->rack_location ?: 'Belum ditentukan' }}</div>
                                </td>
                                <td style="white-space:nowrap;">
                                    @if($item->has_physical_label)
                                        <span class="wf-badge" style="font-size:0.68rem; background:var(--cbm-status-success-bg); color:var(--cbm-status-success-text); border:1px solid var(--cbm-card-border);">
                                            Label Terpasang
                                        </span>
                                    @else
                                        <span class="wf-badge" style="font-size:0.68rem; background:var(--cbm-status-danger-bg); color:var(--cbm-status-danger-text); border:1px solid var(--cbm-card-border); font-weight:800;">
                                            TANPA LABEL
                                        </span>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    @if($todayCheck)
                                        <span class="wf-badge" style="font-size:0.68rem; {{ $dcBadge['style'] }}">
                                            {{ $todayCheck->statusLabel() }}
                                        </span>
                                        <div style="font-size:0.68rem; color:var(--cbm-text-muted); margin-top:0.15rem;">
                                            {{ $todayCheck->shift }} &bull; {{ $todayCheck->checked_by_name }}
                                        </div>
                                        @if($todayCheck->remarks)
                                            <div style="font-size:0.68rem; color:var(--cbm-text-muted); max-width:16rem; white-space:normal;">{{ $todayCheck->remarks }}</div>
                                        @endif
                                    @else
                                        <span class="wf-badge" style="font-size:0.68rem; background:var(--cbm-status-neutral-bg); color:var(--cbm-status-neutral-text); border:1px solid var(--cbm-card-border);">
                                            Belum Dicek Hari Ini
                                        </span>
                                    @endif
                                </td>
                                <td style="text-align:right; white-space:nowrap;">
                                    <div style="display:inline-flex; align-items:center; gap:.32rem; justify-content:flex-end;">
                                        <button type="button" wire:click="quickCheckUsItem({{ $item->id }})" class="wf-btn wf-btn-xs wf-btn-primary">
                                            Cek OK
                                        </button>
                                        <button type="button" wire:click="openDailyCheckModal({{ $item->id }})" class="wf-btn wf-btn-xs">
                                            Catat Temuan
                                        </button>
                                        @if($item->ims_repair_code)
                                            @php $imsMeta = $imsRepairMap[$item->ims_repair_code] ?? null; @endphp
                                            <a href="{{ route('ims.repairs') }}" wire:navigate class="wf-btn wf-btn-xs" style="color:var(--cbm-blue);border-color:var(--cbm-card-border);" title="Lihat di IMS Repair">
                                                {{ $item->ims_repair_code }}@if($imsMeta) &middot; {{ $imsMeta['stage'] }}@endif
                                            </a>
                                        @else
                                            <button type="button" wire:click="sendToImsRepair({{ $item->id }})" class="wf-btn wf-btn-xs" title="Kirim ke Antrean IMS Repair">
                                                + IMS Repair
                                            </button>
                                        @endif
                                        <a href="{{ route('modules.specialist.ro-print', $item->id) }}" target="_blank" class="wf-btn wf-btn-xs" title="Cetak Form RO">
                                            RO
                                        </a>
                                        <a href="{{ route('modules.specialist.us-tag-print', $item->id) }}" target="_blank" class="wf-btn wf-btn-xs" title="Cetak Label Tag U/S">
                                            Label U/S
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9">
                                    <div class="mod-empty">
                                        <div class="mod-empty-title">Tidak ada barang U/S sesuai filter</div>
                                        <div class="mod-empty-sub">Catat barang U/S baru lewat tombol Incoming Repair atau ubah filter tanggal/status.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
        {{-- Table Content (Unified 20 Columns Matching Excel Export 1-to-1) --}}
        <div
            x-data="{
                trackW: 0,
                syncing: false,
                syncWidth() {
                    this.trackW = this.$refs.spTable ? this.$refs.spTable.scrollWidth : 0;
                },
                init() {
                    this.$nextTick(() => this.syncWidth());
                    if (typeof ResizeObserver !== 'undefined' && this.$refs.spWrap) {
                        new ResizeObserver(() => this.syncWidth()).observe(this.$refs.spWrap);
                    }
                },
                fromTop() {
                    if (this.syncing || !this.$refs.spWrap || !this.$refs.spTop) return;
                    this.syncing = true;
                    this.$refs.spWrap.scrollLeft = this.$refs.spTop.scrollLeft;
                    requestAnimationFrame(() => { this.syncing = false; });
                },
                fromWrap() {
                    if (this.syncing || !this.$refs.spWrap || !this.$refs.spTop) return;
                    this.syncing = true;
                    this.$refs.spTop.scrollLeft = this.$refs.spWrap.scrollLeft;
                    requestAnimationFrame(() => { this.syncing = false; });
                }
            }"
        >
            @if($items->isNotEmpty())
                <div class="sp-top-scroll" x-ref="spTop" x-on:scroll="fromTop()" aria-hidden="true">
                    <div class="sp-top-scroll-inner" :style="'width:' + trackW + 'px'"></div>
                </div>
            @endif

            <div class="mod-table-wrap sp-desktop-table sp-table-wrap" x-ref="spWrap" x-on:scroll="fromWrap()">
                <table class="mod-table sp-table" x-ref="spTable">
                    <thead>
                        <tr>
                            @foreach($tableHeadings as $hdr)
                                <th style="{{ in_array($hdr, ['NO', 'QTY', 'PROGRESS'], true) ? 'text-align:center;' : '' }}">{{ $hdr }}</th>
                            @endforeach
                            <th style="text-align: right;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $index => $item)
                            @php
                                $pBadge = $item->priorityBadge();
                                $cBadge = $item->conditionBadge();
                                $partDisplay = $item->part_name ?: ($item->title ?: '-');
                                $notesDisplay = SpecialistProjectExport::displayNotes($item);
                            @endphp
                            <tr wire:key="sp-item-{{ $item->id }}">
                                <td style="text-align: center; font-weight: 700; color: var(--cbm-text-muted);">{{ $items->firstItem() + $index }}</td>
                                <td style="font-weight: 800; font-family: monospace; color: var(--cbm-blue); white-space: nowrap;">
                                    {{ $item->code ?: '-' }}
                                    @if($item->ro_number)
                                        <div style="font-size: 0.66rem; color: var(--cbm-text-muted); font-weight: 700;">{{ $item->ro_number }}</div>
                                    @endif
                                    @if($item->us_tag_number && in_array($item->condition, [SpecialistProject::COND_UNSERVICEABLE, SpecialistProject::COND_IN_REPAIR], true))
                                        <div style="font-size: 0.65rem; color: {{ $item->has_physical_label ? 'var(--cbm-status-success-text)' : 'var(--cbm-status-danger-text)' }}; font-weight: 700;">
                                            {{ $item->us_tag_number }}{{ $item->has_physical_label ? '' : ' · Tanpa Label' }}
                                        </div>
                                    @endif
                                    @if($item->ims_repair_code)
                                        @php $imsMeta = $imsRepairMap[$item->ims_repair_code] ?? null; @endphp
                                        <div style="margin-top: 2px;">
                                            <a href="{{ route('ims.repairs') }}" wire:navigate style="font-size: 0.64rem; color: var(--cbm-blue); font-weight: 800; text-decoration: none;">
                                                IMS: {{ $item->ims_repair_code }}@if($imsMeta) &middot; {{ $imsMeta['stage'] }}@endif
                                            </a>
                                        </div>
                                    @endif
                                </td>
                                <td style="font-family: monospace; white-space: nowrap;">{{ $item->wo_number ?: '-' }}</td>
                                <td class="sp-cell-wrap" style="font-weight: 700; color: var(--cbm-text);">
                                    {{ $partDisplay }}
                                    @if($item->title && $item->part_name && mb_strtolower(trim($item->title)) !== mb_strtolower(trim($item->part_name)))
                                        <div style="font-size: 0.72rem; font-weight: 500; color: var(--cbm-text-muted); margin-top: 0.12rem;">{{ $item->title }}</div>
                                    @endif
                                </td>
                                <td style="font-family: monospace; white-space: nowrap; color: var(--cbm-blue); font-weight: 700;">{{ $item->part_number ?: '-' }}</td>
                                <td style="font-family: monospace; white-space: nowrap;">{{ $item->serial_number ?: '-' }}</td>
                                <td style="text-align: center; font-weight: 700;">{{ (int) ($item->quantity ?: 1) }}</td>
                                <td style="font-weight: 700; color: var(--cbm-blue); white-space: nowrap;">{{ $item->donor_reg ?: ($item->reg ?: '-') }}</td>
                                <td style="font-weight: 700; white-space: nowrap;">{{ $item->recipient_reg ?: '-' }}</td>
                                <td style="white-space: nowrap;">{{ $item->station ?: '-' }}</td>
                                <td style="white-space: nowrap;">
                                    {{ $item->rack_location ?: '-' }}
                                    @if($item->asset)
                                        <div style="font-size: 0.68rem; color: var(--cbm-blue);">Asset: {{ $item->asset->code }}</div>
                                    @endif
                                </td>
                                <td style="white-space: nowrap;">
                                    <span class="wf-badge" style="font-size: 0.68rem; {{ $pBadge['style'] }}">{{ $item->priority ?: '-' }}</span>
                                </td>
                                <td style="white-space: nowrap;">
                                    <span class="wf-badge" style="font-size: 0.68rem; {{ $cBadge['style'] }}">{{ $item->condition ?: '-' }}</span>
                                </td>
                                <td style="white-space: nowrap; font-weight: 700;">{{ $item->status ?: '-' }}</td>
                                <td style="text-align: center; white-space: nowrap; font-weight: 700;">{{ (int) ($item->progress ?? 0) }}%</td>
                                <td style="white-space: nowrap;">{{ $item->start_date?->format('Y-m-d') ?? '-' }}</td>
                                <td style="white-space: nowrap;">{{ $item->completed_at?->format('Y-m-d') ?? ($item->target_date?->format('Y-m-d') ?? '-') }}</td>
                                <td style="white-space: nowrap;">{{ $item->lead ?: '-' }}</td>
                                <td class="sp-cell-wrap" style="color: var(--cbm-text);">{{ $item->damage_description ?: '-' }}</td>
                                <td class="sp-cell-wrap" style="color: var(--cbm-text-muted);">{{ $notesDisplay }}</td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div style="display:inline-flex;align-items:center;gap:.35rem;justify-content:flex-end;">
                                        @if($activeTab === 'incoming')
                                            <button type="button" wire:click="startRepair({{ $item->id }})" class="wf-btn wf-btn-xs wf-btn-primary">
                                                Mulai Repair
                                            </button>
                                        @elseif($activeTab === 'in_repair')
                                            <button type="button" wire:click="openProgressModal({{ $item->id }})" class="wf-btn wf-btn-xs">
                                                Update Progress
                                            </button>
                                        @elseif($activeTab === 'ready')
                                            <button type="button" wire:click="openDispatchModal({{ $item->id }})" class="wf-btn wf-btn-xs wf-btn-primary">
                                                Alokasi Part
                                            </button>
                                        @endif
                                        @if(in_array($activeTab, ['incoming', 'in_repair'], true) && empty($item->ims_repair_code))
                                            <button type="button" wire:click="sendToImsRepair({{ $item->id }})" class="wf-btn wf-btn-xs" title="Kirim ke Antrean IMS Repair">
                                                + IMS Repair
                                            </button>
                                        @endif
                                        <a href="{{ route('modules.specialist.ro-print', $item->id) }}" target="_blank" class="wf-btn wf-btn-xs" title="Cetak Form RO">
                                            RO
                                        </a>
                                        <a href="{{ route('modules.specialist.us-tag-print', $item->id) }}" target="_blank" class="wf-btn wf-btn-xs" title="Cetak Label Tag U/S">
                                            Label U/S
                                        </a>
                                        <button type="button" wire:click="openEditModal({{ $item->id }})" class="wf-btn wf-btn-xs" title="Edit item">
                                            Edit
                                        </button>
                                        <button type="button"
                                                wire:click="deleteItem({{ $item->id }})"
                                                wire:confirm="Hapus data {{ $item->code }}? Tindakan ini tidak dapat dibatalkan."
                                                class="wf-btn wf-btn-xs"
                                                style="color:var(--cbm-status-danger-text);border-color:var(--cbm-card-border);"
                                                title="Hapus item">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($tableHeadings) + 1 }}">
                                    <div class="mod-empty">
                                        <div class="mod-empty-icon">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
                                        </div>
                                        <div class="mod-empty-title">Belum ada data pada tab ini</div>
                                        <div class="mod-empty-sub">Tambahkan catatan baru melalui tombol di kanan atas atau ubah filter pencarian.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards (HP) --}}
            <div class="sp-mobile-cards">
                @forelse($items as $item)
                    @php
                        $pBadge = $item->priorityBadge();
                        $cBadge = $item->conditionBadge();
                        $partDisplay = $item->part_name ?: ($item->title ?: '-');
                    @endphp
                    <div class="sp-mcard" wire:key="sp-mcard-{{ $item->id }}">
                        <div class="sp-mcard-head">
                            <div>
                                <div style="font-weight: 800; font-family: monospace; font-size: 0.78rem; color: var(--cbm-blue);">{{ $item->code }}</div>
                                <strong style="font-size: 0.86rem;">{{ $partDisplay }}</strong>
                            </div>
                            <span class="wf-badge" style="font-size: 0.66rem; {{ $pBadge['style'] }}">{{ $item->priority }}</span>
                        </div>
                        <div class="sp-mcard-grid">
                            <div>WO: <strong>{{ $item->wo_number ?: '-' }}</strong></div>
                            <div>Qty: <strong>{{ (int) ($item->quantity ?: 1) }}</strong></div>
                            <div>P/N: <strong>{{ $item->part_number ?: '-' }}</strong></div>
                            <div>S/N: <strong>{{ $item->serial_number ?: '-' }}</strong></div>
                            <div>Donor A/C: <strong>{{ $item->donor_reg ?: ($item->reg ?: '-') }}</strong></div>
                            <div>Recipient: <strong>{{ $item->recipient_reg ?: '-' }}</strong></div>
                            <div>Station: <strong>{{ $item->station ?: '-' }}</strong></div>
                            <div>Rack: <strong>{{ $item->rack_location ?: '-' }}</strong></div>
                            <div>Status: <strong>{{ $item->status }} &bull; {{ (int) $item->progress }}%</strong></div>
                            <div>PIC: <strong>{{ $item->lead ?: '-' }}</strong></div>
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;">
                            <span class="wf-badge" style="font-size: 0.66rem; {{ $cBadge['style'] }}">{{ $item->condition }}</span>
                            <div style="display:flex;gap:.35rem;flex-wrap:wrap;">
                                @if($activeTab === 'incoming')
                                    <button type="button" wire:click="startRepair({{ $item->id }})" class="wf-btn wf-btn-xs wf-btn-primary">Mulai Repair</button>
                                @elseif($activeTab === 'in_repair')
                                    <button type="button" wire:click="openProgressModal({{ $item->id }})" class="wf-btn wf-btn-xs">Update Progress</button>
                                @elseif($activeTab === 'ready')
                                    <button type="button" wire:click="openDispatchModal({{ $item->id }})" class="wf-btn wf-btn-xs wf-btn-primary">Alokasi Part</button>
                                @endif
                                @if(in_array($activeTab, ['incoming', 'in_repair'], true) && empty($item->ims_repair_code))
                                    <button type="button" wire:click="sendToImsRepair({{ $item->id }})" class="wf-btn wf-btn-xs">+ IMS Repair</button>
                                @endif
                                <button type="button" wire:click="openEditModal({{ $item->id }})" class="wf-btn wf-btn-xs">Edit</button>
                                <a href="{{ route('modules.specialist.ro-print', $item->id) }}" target="_blank" class="wf-btn wf-btn-xs">RO</a>
                                <a href="{{ route('modules.specialist.us-tag-print', $item->id) }}" target="_blank" class="wf-btn wf-btn-xs">Label U/S</a>
                                <button type="button" wire:click="deleteItem({{ $item->id }})" wire:confirm="Hapus data {{ $item->code }}?" class="wf-btn wf-btn-xs" style="color:var(--cbm-status-danger-text);border-color:var(--cbm-card-border);">Hapus</button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="mod-empty">
                        <div class="mod-empty-title">Belum ada data pada tab ini</div>
                    </div>
                @endforelse
            </div>
        </div>
        @endif

        {{-- Pagination --}}
        @if($items->hasPages())
            <div class="mod-pagination">
                {{ $items->links() }}
            </div>
        @endif
    </div>

    {{-- ========================================================== --}}
    {{-- MODAL 1: INCOMING REPAIR                                   --}}
    {{-- ========================================================== --}}
    @if($showIncomingModal)
        <div class="cbm-modal-overlay" wire:click.self="closeIncomingModal">
            <div class="cbm-modal-panel" style="max-width: 39rem;">
                <div class="cbm-modal-header">
                    <div>
                        <div class="cbm-modal-title">Catat Incoming Repair</div>
                        <div class="cbm-modal-subtitle">Input part unserviceable ke antrean perbaikan workshop</div>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeIncomingModal" aria-label="Close">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z"/></svg>
                    </button>
                </div>

                <form wire:submit.prevent="saveIncomingItem">
                    <div class="cbm-modal-body" style="display: flex; flex-direction: column; gap: 0.9rem;">
                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Project Title *</label>
                                <input type="text" wire:model="m_title" placeholder="Overhaul Passenger Triple Seat Row 12" class="cbm-form-input" required>
                                @error('m_title') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="cbm-form-label">WO Number — Optional</label>
                                <input type="text" wire:model="m_wo_number" data-nodoc-input placeholder="WO-2026-1180" class="cbm-form-input" style="text-transform: uppercase;">
                            </div>
                        </div>

                        <div style="background: var(--cbm-card-bg-subtle); border: 1px solid var(--cbm-card-border); border-radius: 0.85rem; padding: 0.8rem;">
                            <label class="cbm-form-label" style="color: var(--cbm-text-muted);">Master Component Catalog (Auto-Fill)</label>
                            <select wire:model.live="selected_catalog_id" class="cbm-form-select">
                                <option value="">Pilih dari Master Katalog — atau isi manual</option>
                                @foreach($catalogItems->groupBy('category') as $category => $itemsInCat)
                                    <optgroup label="{{ $category }}">
                                        @foreach($itemsInCat as $cItem)
                                            <option value="{{ $cItem->id }}">
                                                [{{ $cItem->ata_chapter }}] {{ $cItem->part_name }} &bull; P/N: {{ $cItem->part_number ?: '-' }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Part Name *</label>
                                <input type="text" wire:model="m_part_name" placeholder="Triple Passenger Seat" class="cbm-form-input" required>
                                @error('m_part_name') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="cbm-form-label">Qty *</label>
                                <input type="number" wire:model="m_quantity" min="1" max="500" class="cbm-form-input" required>
                                @error('m_quantity') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Part Number — P/N</label>
                                <input type="text" wire:model="m_part_number" placeholder="184500-11" class="cbm-form-input">
                            </div>
                            <div>
                                <label class="cbm-form-label">Serial Number — S/N</label>
                                <input type="text" wire:model="m_serial_number" placeholder="SN-88291" class="cbm-form-input">
                            </div>
                        </div>

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Source A/C Reg *</label>
                                <input type="text" wire:model="m_donor_reg" list="aircraft-reg-list" placeholder="PK-LFF" class="cbm-form-input" style="text-transform: uppercase;" required>
                                @error('m_donor_reg') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="cbm-form-label">Hangar / Station *</label>
                                <select wire:model="m_station" class="cbm-form-select" required>
                                    <option value="">-- Pilih Station --</option>
                                    @if($m_station && ! $stationOptions->contains('kode', $m_station))
                                        <option value="{{ $m_station }}">{{ $m_station }}</option>
                                    @endif
                                    @foreach($stationOptions as $sta)
                                        <option value="{{ $sta->kode }}">{{ $sta->kode }} &mdash; {{ $sta->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Staging Rack *</label>
                                <select wire:model="m_rack_location" class="cbm-form-select">
                                    <option value="">Pilih Rak / Staging Area</option>
                                    @foreach($workshopRacks->groupBy('zone') as $zone => $racksInZone)
                                        <optgroup label="{{ $zone }}">
                                            @foreach($racksInZone as $rack)
                                                <option value="{{ $rack->rack_name }} ({{ $rack->rack_code }})">
                                                    [{{ $rack->station }}] {{ $rack->rack_code }} - {{ $rack->rack_name }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="cbm-form-label">Priority *</label>
                                <select wire:model="m_priority" class="cbm-form-select" required>
                                    <option value="NORMAL">NORMAL</option>
                                    <option value="URGENT">URGENT</option>
                                    <option value="AOG">AOG</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="cbm-form-label">Defect Description *</label>
                            <textarea wire:model="m_damage_description" rows="3" placeholder="Detail kerusakan komponen..." class="cbm-form-textarea" required></textarea>
                            @error('m_damage_description') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>

                        <div style="border-top: 1px dashed var(--cbm-card-border); padding-top: 0.75rem; display: flex; flex-direction: column; gap: 0.7rem;">
                            <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-blue);">
                                Repair Order &amp; Label Barang U/S
                            </div>
                            <div class="cbm-grid-2">
                                <div>
                                    <label class="cbm-form-label">Storage Zone</label>
                                    <select wire:model="m_storage_zone" class="cbm-form-select">
                                        @foreach($storageZones as $zone)
                                            <option value="{{ $zone }}">{{ $zone }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="cbm-form-label">Removal Date</label>
                                    <input type="date" wire:model="m_removed_date" class="cbm-form-input">
                                </div>
                            </div>
                            <div class="cbm-grid-2">
                                <div>
                                    <label class="cbm-form-label">Removal Reason</label>
                                    <select wire:model="m_removal_reason" class="cbm-form-select">
                                        @foreach($removalReasons as $reason)
                                            <option value="{{ $reason }}">{{ $reason }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="cbm-form-label">Referensi WO / CML / NSRDI</label>
                                    <input type="text" wire:model="m_source_doc_ref" data-nodoc-input placeholder="CML-B10221 / NSRDI-..." class="cbm-form-input" style="text-transform: uppercase;">
                                </div>
                            </div>
                            <div class="cbm-grid-2">
                                <div>
                                    <label class="cbm-form-label">Diserahkan Oleh</label>
                                    <input type="text" wire:model="m_handed_over_by" placeholder="Nama teknisi eksekutor" class="cbm-form-input">
                                </div>
                                <div>
                                    <label class="cbm-form-label">Diterima Oleh</label>
                                    <input type="text" wire:model="m_received_by" placeholder="Nama penerima specialist" class="cbm-form-input">
                                </div>
                            </div>
                            <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.8rem; font-weight:700; cursor:pointer;">
                                <input type="checkbox" wire:model="m_has_physical_label">
                                Label fisik U/S sudah ditempel di part
                            </label>
                        </div>
                    </div>

                    <div class="cbm-modal-footer">
                        <button type="button" wire:click="closeIncomingModal" class="mod-btn-outline">Batal</button>
                        <button type="submit" class="mod-btn-primary">Simpan ke Antrean</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- MODAL 2: PART ROBBING                                      --}}
    {{-- ========================================================== --}}
    @if($showRobbingModal)
        <div class="cbm-modal-overlay" wire:click.self="closeRobbingModal">
            <div class="cbm-modal-panel" style="max-width: 39rem;">
                <div class="cbm-modal-header">
                    <div>
                        <div class="cbm-modal-title">Catat Part Robbing</div>
                        <div class="cbm-modal-subtitle">Transfer komponen serviceable dari pesawat donor ke penerima</div>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeRobbingModal" aria-label="Close">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z"/></svg>
                    </button>
                </div>

                <form wire:submit.prevent="saveRobbingProject">
                    <div class="cbm-modal-body" style="display: flex; flex-direction: column; gap: 0.9rem;">
                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">WO Number *</label>
                                <input type="text" wire:model="m_wo_number" data-nodoc-input placeholder="WO-ROB-2026-098" class="cbm-form-input" style="text-transform: uppercase;" required>
                                @error('m_wo_number') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="cbm-form-label">Project Title *</label>
                                <input type="text" wire:model="m_title" placeholder="Robbing Pax Oxygen Box untuk PK-LGF" class="cbm-form-input" required>
                                @error('m_title') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div style="background: var(--cbm-card-bg-subtle); border: 1px solid var(--cbm-card-border); border-radius: 0.85rem; padding: 0.8rem;">
                            <label class="cbm-form-label" style="color: var(--cbm-text-muted);">Master Component Catalog</label>
                            <select wire:model.live="selected_catalog_id" class="cbm-form-select">
                                <option value="">Pilih dari Master Komponen</option>
                                @foreach($catalogItems->groupBy('category') as $category => $itemsInCat)
                                    <optgroup label="{{ $category }}">
                                        @foreach($itemsInCat as $cItem)
                                            <option value="{{ $cItem->id }}">
                                                [{{ $cItem->ata_chapter }}] {{ $cItem->part_name }} &bull; P/N: {{ $cItem->part_number ?: '-' }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Part Name *</label>
                                <input type="text" wire:model="m_part_name" placeholder="Overhead Bin Latch Assembly" class="cbm-form-input" required>
                                @error('m_part_name') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="cbm-form-label">Qty *</label>
                                <input type="number" wire:model="m_quantity" min="1" max="100" class="cbm-form-input" required>
                            </div>
                        </div>

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Part Number — P/N</label>
                                <input type="text" wire:model="m_part_number" placeholder="C-8841-01" class="cbm-form-input">
                            </div>
                            <div>
                                <label class="cbm-form-label">Serial Number — S/N</label>
                                <input type="text" wire:model="m_serial_number" placeholder="SN-4991" class="cbm-form-input">
                            </div>
                        </div>

                        <div style="background: var(--cbm-bg-subtle); border: 1px solid var(--cbm-card-border); border-radius: 0.85rem; padding: 0.85rem;">
                            <div style="font-size: 0.72rem; font-weight: 800; color: var(--cbm-blue); margin-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 0.05em;">
                                Aircraft Transfer Flow
                            </div>
                            <div class="cbm-grid-2">
                                <div>
                                    <label class="cbm-form-label">Donor A/C Reg *</label>
                                    <input type="text" wire:model="m_donor_reg" list="aircraft-reg-list" placeholder="PK-LFH" class="cbm-form-input" style="text-transform: uppercase;" required>
                                    @error('m_donor_reg') <span class="mod-field-error">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="cbm-form-label">Recipient A/C Reg *</label>
                                    <input type="text" wire:model="m_recipient_reg" list="aircraft-reg-list" placeholder="PK-LGI" class="cbm-form-input" style="text-transform: uppercase;" required>
                                    @error('m_recipient_reg') <span class="mod-field-error">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Station *</label>
                                <select wire:model="m_station" class="cbm-form-select" required>
                                    <option value="">-- Pilih Station --</option>
                                    @if($m_station && ! $stationOptions->contains('kode', $m_station))
                                        <option value="{{ $m_station }}">{{ $m_station }}</option>
                                    @endif
                                    @foreach($stationOptions as $sta)
                                        <option value="{{ $sta->kode }}">{{ $sta->kode }} &mdash; {{ $sta->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="cbm-form-label">Status *</label>
                                <select wire:model="m_status" class="cbm-form-select" required>
                                    <option value="Installed">Installed</option>
                                    <option value="In Progress">In Progress</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="cbm-form-label">Justification &amp; Remarks *</label>
                            <textarea wire:model="m_description" rows="3" placeholder="Alasan robbing / justifikasi AOG..." class="cbm-form-textarea" required></textarea>
                            @error('m_description') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="cbm-modal-footer">
                        <button type="button" wire:click="closeRobbingModal" class="mod-btn-outline">Batal</button>
                        <button type="submit" class="mod-btn-primary">Simpan Part Robbing</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- MODAL 3: UPDATE PROGRESS WORKSHOP REPAIR                   --}}
    {{-- ========================================================== --}}
    @if($showProgressModal)
        <div class="cbm-modal-overlay" wire:click.self="closeProgressModal">
            <div class="cbm-modal-panel" style="max-width: 34rem;">
                <div class="cbm-modal-header">
                    <div>
                        <div class="cbm-modal-title">Update Progress Repair</div>
                        <div class="cbm-modal-subtitle">{{ $m_part_name }}</div>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeProgressModal" aria-label="Close">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z"/></svg>
                    </button>
                </div>

                <form wire:submit.prevent="saveProgress">
                    <div class="cbm-modal-body" style="display: flex; flex-direction: column; gap: 0.9rem;">
                        <div>
                            <label class="cbm-form-label">Progress — % *</label>
                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                <input type="range" wire:model.live="m_progress" min="0" max="100" step="5" style="flex: 1; accent-color: var(--cbm-blue);">
                                <div style="font-size: 1.05rem; font-weight: 800; color: {{ $m_progress == 100 ? 'var(--cbm-status-success-text)' : 'var(--cbm-blue)' }}; width: 52px; text-align: right;">
                                    {{ $m_progress }}%
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="cbm-form-label">Status *</label>
                            <select wire:model="m_status" class="cbm-form-select" required>
                                <option value="In Progress">In Progress</option>
                                <option value="QC Inspection">QC Inspection</option>
                                <option value="Awaiting Parts">Awaiting Parts</option>
                                <option value="Completed">Completed — Serviceable</option>
                            </select>
                        </div>

                        <div>
                            <label class="cbm-form-label">Repair Action</label>
                            <textarea wire:model="m_repair_action" rows="3" placeholder="Rincian tindakan perbaikan..." class="cbm-form-textarea"></textarea>
                        </div>

                        @if($m_progress == 100 || $m_status === 'Completed')
                            <div class="mod-hint mod-hint-ok" style="margin-bottom: 0;">
                                <div style="font-weight: 800; margin-bottom: 0.35rem;">Ready Stock &mdash; Serviceable</div>
                                <div style="font-size: 0.74rem; margin-bottom: 0.5rem;">Pilih rak penyimpanan untuk part yang telah selesai:</div>
                                <select wire:model="m_rack_location" class="cbm-form-select">
                                    <option value="">Pilih Rak Penyimpanan</option>
                                    @foreach($workshopRacks->whereIn('zone', [\App\Models\WorkshopRack::ZONE_READY_SERVICEABLE, \App\Models\WorkshopRack::ZONE_MAIN_WAREHOUSE]) as $rack)
                                        <option value="{{ $rack->rack_name }} ({{ $rack->rack_code }})">
                                            [{{ $rack->station }}] {{ $rack->rack_code }} - {{ $rack->rack_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>

                    <div class="cbm-modal-footer">
                        <button type="button" wire:click="closeProgressModal" class="mod-btn-outline">Batal</button>
                        <button type="submit" class="mod-btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- MODAL 4: ALOKASI / DISPATCH KOMPONEN SERVICEABLE           --}}
    {{-- ========================================================== --}}
    @if($showDispatchModal)
        <div class="cbm-modal-overlay" wire:click.self="closeDispatchModal">
            <div class="cbm-modal-panel" style="max-width: 34rem;">
                <div class="cbm-modal-header">
                    <div>
                        <div class="cbm-modal-title">Alokasi Komponen Serviceable</div>
                        <div class="cbm-modal-subtitle">{{ $m_part_name }}</div>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeDispatchModal" aria-label="Close">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z"/></svg>
                    </button>
                </div>

                <form wire:submit.prevent="saveDispatch">
                    <div class="cbm-modal-body" style="display: flex; flex-direction: column; gap: 0.9rem;">
                        <div>
                            <label class="cbm-form-label">Tujuan Alokasi *</label>
                            <div class="cbm-grid-2">
                                <label style="cursor: pointer; display: flex; align-items: center; gap: 0.55rem; padding: 0.7rem; border-radius: 0.75rem; border: 1.5px solid {{ $dispatch_action === 'INSTALL' ? 'var(--cbm-blue)' : 'var(--cbm-card-border)' }}; background: {{ $dispatch_action === 'INSTALL' ? 'rgba(53, 91, 245, 0.08)' : 'var(--cbm-input-bg)' }};">
                                    <input type="radio" wire:model.live="dispatch_action" value="INSTALL" style="accent-color: var(--cbm-blue);">
                                    <div>
                                        <div style="font-size: 0.82rem; font-weight: 700; color: var(--cbm-text);">Pasang ke Pesawat</div>
                                        <div style="font-size: 0.7rem; color: var(--cbm-text-muted);">Line / Hangar installation</div>
                                    </div>
                                </label>
                                <label style="cursor: pointer; display: flex; align-items: center; gap: 0.55rem; padding: 0.7rem; border-radius: 0.75rem; border: 1.5px solid {{ $dispatch_action === 'WAREHOUSE' ? 'var(--cbm-blue)' : 'var(--cbm-card-border)' }}; background: {{ $dispatch_action === 'WAREHOUSE' ? 'var(--cbm-blue-glow)' : 'var(--cbm-input-bg)' }};">
                                    <input type="radio" wire:model.live="dispatch_action" value="WAREHOUSE" style="accent-color: var(--cbm-blue);">
                                    <div>
                                        <div style="font-size: 0.82rem; font-weight: 700; color: var(--cbm-text);">Warehouse Stock</div>
                                        <div style="font-size: 0.7rem; color: var(--cbm-text-muted);">Simpan di rak inventory</div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        @if($dispatch_action === 'INSTALL')
                            <div>
                                <label class="cbm-form-label">Target A/C Reg *</label>
                                <input type="text" wire:model="dispatch_target_reg" list="aircraft-reg-list" placeholder="PK-LGH" class="cbm-form-input" style="text-transform: uppercase;" required>
                                @error('dispatch_target_reg') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>
                        @else
                            <div>
                                <label class="cbm-form-label">Warehouse Rack *</label>
                                <select wire:model="dispatch_rack" class="cbm-form-select" required>
                                    <option value="">Pilih Rak Gudang</option>
                                    @foreach($workshopRacks->where('zone', \App\Models\WorkshopRack::ZONE_MAIN_WAREHOUSE) as $rack)
                                        <option value="{{ $rack->rack_name }} ({{ $rack->rack_code }})">
                                            [{{ $rack->station }}] {{ $rack->rack_code }} - {{ $rack->rack_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div>
                            <label class="cbm-form-label">WO Number / Remarks</label>
                            <input type="text" wire:model="dispatch_notes" placeholder="WO-2026-0981 serah terima ke CGK..." class="cbm-form-input">
                        </div>
                    </div>

                    <div class="cbm-modal-footer">
                        <button type="button" wire:click="closeDispatchModal" class="mod-btn-outline">Batal</button>
                        <button type="submit" class="mod-btn-primary">Konfirmasi Alokasi</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- MODAL 5: FULL EDIT SPECIALIST PROJECT                      --}}
    {{-- ========================================================== --}}
    @if($showEditModal)
        <div class="cbm-modal-overlay" wire:click.self="closeEditModal">
            <div class="cbm-modal-panel" style="max-width: 44rem; max-height: 90vh; overflow-y: auto;">
                <div class="cbm-modal-header">
                    <div>
                        <div class="cbm-modal-title">Edit Data Specialist Project</div>
                        <div class="cbm-modal-subtitle">Kode: <strong style="font-family:monospace;">{{ $m_code }}</strong></div>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeEditModal" aria-label="Close">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z"/></svg>
                    </button>
                </div>

                <form wire:submit.prevent="saveEditItem">
                    <div class="cbm-modal-body" style="display: flex; flex-direction: column; gap: 0.85rem;">
                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Project Title *</label>
                                <input type="text" wire:model="m_title" class="cbm-form-input" required>
                                @error('m_title') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="cbm-form-label">WO Number</label>
                                <input type="text" wire:model="m_wo_number" data-nodoc-input class="cbm-form-input" style="text-transform: uppercase;">
                                @error('m_wo_number') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Part Name *</label>
                                <input type="text" wire:model="m_part_name" class="cbm-form-input" required>
                                @error('m_part_name') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="cbm-form-label">Qty *</label>
                                <input type="number" wire:model="m_quantity" min="1" max="500" class="cbm-form-input" required>
                                @error('m_quantity') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Part Number</label>
                                <input type="text" wire:model="m_part_number" class="cbm-form-input">
                            </div>
                            <div>
                                <label class="cbm-form-label">Serial Number</label>
                                <input type="text" wire:model="m_serial_number" class="cbm-form-input">
                            </div>
                        </div>

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Donor / A/C Reg</label>
                                <input type="text" wire:model="m_donor_reg" list="aircraft-reg-list" class="cbm-form-input" style="text-transform: uppercase;">
                            </div>
                            <div>
                                <label class="cbm-form-label">Recipient A/C</label>
                                <input type="text" wire:model="m_recipient_reg" list="aircraft-reg-list" class="cbm-form-input" style="text-transform: uppercase;">
                            </div>
                        </div>

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Station *</label>
                                <select wire:model="m_station" class="cbm-form-select" required>
                                    @if($m_station && ! $stationOptions->contains('kode', $m_station))
                                        <option value="{{ $m_station }}">{{ $m_station }}</option>
                                    @endif
                                    @foreach($stationOptions as $sta)
                                        <option value="{{ $sta->kode }}">{{ $sta->kode }} &mdash; {{ $sta->nama }}</option>
                                    @endforeach
                                </select>
                                @error('m_station') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="cbm-form-label">Rack Location</label>
                                <input type="text" wire:model="m_rack_location" list="edit-rack-list" class="cbm-form-input">
                                <datalist id="edit-rack-list">
                                    @foreach($workshopRacks as $rack)
                                        <option value="{{ $rack->rack_name }} ({{ $rack->rack_code }})"></option>
                                    @endforeach
                                </datalist>
                            </div>
                        </div>

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Tab / Stage *</label>
                                <select wire:model="m_category" class="cbm-form-select" required>
                                    <option value="{{ SpecialistProject::CAT_INCOMING }}">Incoming Queue</option>
                                    <option value="{{ SpecialistProject::CAT_REPAIR }}">Workshop Repair</option>
                                    <option value="{{ SpecialistProject::CAT_ROBBING }}">Part Robbing</option>
                                    <option value="{{ SpecialistProject::CAT_READY }}">Ready Stock</option>
                                </select>
                            </div>
                            <div>
                                <label class="cbm-form-label">Condition *</label>
                                <select wire:model="m_condition" class="cbm-form-select" required>
                                    <option value="{{ SpecialistProject::COND_UNSERVICEABLE }}">UNSERVICEABLE</option>
                                    <option value="{{ SpecialistProject::COND_IN_REPAIR }}">IN_REPAIR</option>
                                    <option value="{{ SpecialistProject::COND_SERVICEABLE }}">SERVICEABLE</option>
                                    <option value="{{ SpecialistProject::COND_INSTALLED }}">INSTALLED</option>
                                </select>
                            </div>
                        </div>

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Priority *</label>
                                <select wire:model="m_priority" class="cbm-form-select" required>
                                    <option value="{{ SpecialistProject::PRIORITY_NORMAL }}">NORMAL</option>
                                    <option value="{{ SpecialistProject::PRIORITY_URGENT }}">URGENT</option>
                                    <option value="{{ SpecialistProject::PRIORITY_AOG }}">AOG</option>
                                </select>
                            </div>
                            <div>
                                <label class="cbm-form-label">Status *</label>
                                <select wire:model="m_status" class="cbm-form-select" required>
                                    <option value="{{ SpecialistProject::STATUS_QUEUED }}">Queued</option>
                                    <option value="{{ SpecialistProject::STATUS_IN_PROGRESS }}">In Progress</option>
                                    <option value="{{ SpecialistProject::STATUS_AWAITING_PARTS }}">Awaiting Parts</option>
                                    <option value="{{ SpecialistProject::STATUS_QC_INSPECTION }}">QC Inspection</option>
                                    <option value="{{ SpecialistProject::STATUS_COMPLETED }}">Completed</option>
                                    <option value="{{ SpecialistProject::STATUS_INSTALLED }}">Installed</option>
                                </select>
                            </div>
                        </div>

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Progress — % *</label>
                                <input type="number" wire:model="m_progress" min="0" max="100" class="cbm-form-input" required>
                            </div>
                            <div>
                                <label class="cbm-form-label">PIC *</label>
                                <input type="text" wire:model="m_lead" class="cbm-form-input" required>
                                @error('m_lead') <span class="mod-field-error">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="cbm-grid-2">
                            <div>
                                <label class="cbm-form-label">Start Date</label>
                                <input type="date" wire:model="m_start_date" class="cbm-form-input">
                            </div>
                            <div>
                                <label class="cbm-form-label">Target Date</label>
                                <input type="date" wire:model="m_target_date" class="cbm-form-input">
                            </div>
                        </div>

                        <div>
                            <label class="cbm-form-label">Damage / Findings</label>
                            <textarea wire:model="m_damage_description" rows="2" class="cbm-form-textarea"></textarea>
                        </div>

                        <div>
                            <label class="cbm-form-label">Repair Action</label>
                            <textarea wire:model="m_repair_action" rows="2" class="cbm-form-textarea"></textarea>
                        </div>

                        <div>
                            <label class="cbm-form-label">Additional Notes</label>
                            <textarea wire:model="m_description" rows="2" class="cbm-form-textarea"></textarea>
                        </div>
                    </div>

                    <div class="cbm-modal-footer">
                        <button type="button" wire:click="closeEditModal" class="mod-btn-outline">Batal</button>
                        <button type="submit" class="mod-btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- MODAL 6: DAILY CONTROL BARANG U/S                          --}}
    {{-- ========================================================== --}}
    @if($showDailyCheckModal)
        <div class="cbm-modal-overlay" wire:click.self="closeDailyCheckModal">
            <div class="cbm-modal-panel" style="max-width: 34rem;">
                <div class="cbm-modal-header">
                    <div>
                        <div class="cbm-modal-title">Cek Harian Barang U/S</div>
                        <div class="cbm-modal-subtitle">{{ $m_part_name }} &bull; Tag: <strong style="font-family:monospace;">{{ $m_us_tag_number ?: '-' }}</strong></div>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeDailyCheckModal" aria-label="Close">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z"/></svg>
                    </button>
                </div>

                <form wire:submit.prevent="saveDailyCheck">
                    <div class="cbm-modal-body" style="display:flex; flex-direction:column; gap:0.85rem;">
                        <div>
                            <label class="cbm-form-label">Status Fisik Barang U/S *</label>
                            <select wire:model="dc_physical_status" class="cbm-form-select" required>
                                @foreach($dailyCheckStatuses as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div style="display:flex; flex-direction:column; gap:0.45rem;">
                            <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.82rem; font-weight:700; cursor:pointer;">
                                <input type="checkbox" wire:model="dc_label_attached">
                                Label / Tag U/S fisik terpasang jelas
                            </label>
                            <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.82rem; font-weight:700; cursor:pointer;">
                                <input type="checkbox" wire:model="dc_location_verified">
                                Lokasi penyimpanan sesuai rak yang ditentukan
                            </label>
                        </div>

                        <div>
                            <label class="cbm-form-label">Lokasi Rak Aktual</label>
                            <input type="text" wire:model="dc_actual_rack_location" list="dc-rack-list" placeholder="Quarantine U/S Rack A-01" class="cbm-form-input">
                            <datalist id="dc-rack-list">
                                @foreach($workshopRacks as $rack)
                                    <option value="{{ $rack->rack_name }} ({{ $rack->rack_code }})"></option>
                                @endforeach
                            </datalist>
                        </div>

                        <div>
                            <label class="cbm-form-label">Catatan / Temuan / Tindak Lanjut</label>
                            <textarea wire:model="dc_remarks" rows="3" placeholder="Contoh: label lepas, sudah ditempel ulang" class="cbm-form-textarea"></textarea>
                        </div>
                    </div>

                    <div class="cbm-modal-footer">
                        <button type="button" wire:click="closeDailyCheckModal" class="mod-btn-outline">Batal</button>
                        <button type="submit" class="mod-btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
