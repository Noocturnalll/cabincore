<div class="ros-wrap">
    @include('livewire.modules.workforce.partials.styles')

    <style>
        .ros-wrap { display:flex; flex-direction:column; gap:1rem; }
        .ros-toolbar { display:flex; flex-wrap:wrap; gap:.65rem; align-items:center; justify-content:space-between; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:12px; padding:.85rem 1rem; }
        .ros-group { display:flex; flex-wrap:wrap; gap:.5rem; align-items:center; }
        .ros-tabs { display:flex; flex-wrap:wrap; gap:.4rem; border-bottom:1px solid var(--cbm-divider); padding-bottom:.65rem; margin-bottom:.35rem; }
        .ros-tab { position:relative; flex:0 0 auto; border:1px solid var(--cbm-card-border); background:var(--cbm-card-bg); color:var(--cbm-text-muted); border-radius:999px; padding:.42rem .95rem; font-size:.8rem; font-weight:700; cursor:pointer; transition:all .18s ease; white-space:nowrap; text-decoration:none; }
        .ros-tab:hover { color:var(--cbm-text); border-color:var(--cbm-blue, #365CF5); }
        .ros-tab.on { background:var(--cbm-lime, #D2FC59); color:#17161B; border-color:transparent; font-weight:800; box-shadow:0 4px 12px rgba(210,252,89,.22); }
        .cbm-light .ros-tab.on { background:#17161B; color:#FFFFFF; border-color:#17161B; box-shadow:0 4px 12px rgba(23,22,27,.14); }
        .ros-kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%, 10.5rem),1fr)); gap:.8rem; }
        @media (max-width: 639px) {
            .ros-toolbar { padding:.7rem .8rem; gap:.5rem; }
            .ros-group { width:100%; }
            .ros-group > select,
            .ros-group > input { flex:1 1 8.5rem; min-width:0; max-width:100%; }
            .ros-kpis { grid-template-columns:repeat(2, minmax(0, 1fr)); gap:.6rem; }
            .ros-kpi { padding:.85rem .9rem; }
            .ros-kpi-v { font-size:1.35rem; }
        }
        .ros-kpi {
            position:relative;
            overflow:hidden;
            background:var(--cbm-card-bg);
            border:1px solid var(--cbm-card-border);
            border-radius:1.15rem;
            padding:1.05rem 1.15rem;
            display:flex;
            flex-direction:column;
            justify-content:space-between;
            gap:.35rem;
            box-shadow:var(--cbm-card-shadow);
            transition:transform .24s cubic-bezier(.22, 1, .36, 1), border-color .2s ease, box-shadow .24s ease;
        }
        .ros-kpi:hover { transform:translateY(-2px); border-color:var(--cbm-blue, #365CF5); }
        .ros-kpi-hero {
            background:linear-gradient(135deg, var(--cbm-blue-strong, #3F5FE0) 0%, var(--cbm-blue, #5B7FFF) 100%) !important;
            border-color:transparent !important;
            color:#FFFFFF !important;
            box-shadow:0 10px 26px -6px rgba(63, 95, 224, .34);
        }
        .ros-kpi-hero::before {
            content:'';
            position:absolute;
            width:6.2rem;
            height:6.2rem;
            right:-1.5rem;
            bottom:-1.9rem;
            border-radius:50%;
            background:radial-gradient(circle, rgba(255,255,255,.18) 0%, rgba(255,255,255,.04) 70%, transparent 100%);
            pointer-events:none;
        }
        .ros-kpi-hero .ros-kpi-t,
        .ros-kpi-hero .ros-kpi-s {
            color:rgba(255,255,255,.88) !important;
            position:relative;
            z-index:1;
        }
        .ros-kpi-hero .ros-kpi-v {
            color:#FFFFFF !important;
            position:relative;
            z-index:1;
        }
        .ros-kpi-t { font-size:.76rem; font-weight:700; color:var(--cbm-text-muted); text-transform:none; letter-spacing:0; }
        .ros-kpi-v { font-size:1.65rem; font-weight:800; color:var(--cbm-text); letter-spacing:-.025em; margin:.2rem 0; line-height:1.15; display:flex; align-items:baseline; gap:.45rem; }
        .ros-kpi-s { font-size:.72rem; color:var(--cbm-text-muted); display:flex; align-items:center; justify-content:space-between; gap:.4rem; }
        .ros-badge-lime { background:#D2FC59; color:#17161B; font-size:.72rem; font-weight:800; padding:.14rem .5rem; border-radius:999px; }
        .ros-btn { display:inline-flex; align-items:center; gap:.35rem; border:1px solid var(--cbm-input-border); background:var(--cbm-input-bg); color:var(--cbm-text); padding:.42rem .85rem; border-radius:999px; font-size:.8rem; font-weight:600; cursor:pointer; transition:all .15s; text-decoration:none; }
        .ros-btn:hover { border-color:var(--cbm-blue, #365CF5); background:var(--cbm-nav-hover); color:var(--cbm-blue, #365CF5); }
        .ros-btn-primary { background:var(--cbm-lime, #D2FC59); color:#17161B !important; border-color:transparent; font-weight:800; box-shadow:0 4px 12px rgba(210,252,89,.22); }
        .cbm-light .ros-btn-primary { background:#17161B; color:#FFFFFF !important; box-shadow:0 4px 12px rgba(23,22,27,.15); }
        .ros-btn-primary:hover { filter:brightness(0.96); }
        .ros-btn-outline-blue { border-color:rgba(54,92,245,.32); color:var(--cbm-blue, #365CF5); background:rgba(54,92,245,.06); font-weight:700; }
        .ros-btn-outline-blue:hover { background:var(--cbm-blue, #365CF5); color:#FFFFFF; border-color:var(--cbm-blue, #365CF5); }
        .ros-badge { display:inline-flex; align-items:center; gap:.25rem; padding:.14rem .5rem; border-radius:999px; font-size:.72rem; font-weight:700; white-space:nowrap; }
        /* Shift codes clean neutral style - NO rainbow / warna-warni */
        .ros-cat-WORKING,
        .ros-cat-PAGI,
        .ros-cat-SIANG,
        .ros-cat-MALAM {
            background: rgba(255,255,255,.08);
            color: var(--cbm-text);
            border: 1px solid var(--cbm-card-border);
        }
        .cbm-light .ros-cat-WORKING,
        .cbm-light .ros-cat-PAGI,
        .cbm-light .ros-cat-SIANG,
        .cbm-light .ros-cat-MALAM {
            background: #F1F5F9;
            color: #1E293B;
            border: 1px solid #CBD5E1;
        }
        .ros-cat-TRAINING { background:var(--cbm-status-info-bg); color:var(--cbm-status-info-text); border:1px solid rgba(91,127,255,.32); }
        .ros-cat-SPD { background:var(--cbm-status-success-bg); color:var(--cbm-status-success-text); border:1px solid rgba(61,220,151,.32); }
        .ros-cat-ASSESSMENT { background:var(--cbm-lavender-surface); color:var(--cbm-lavender-text); border:1px solid var(--cbm-lavender-border); }
        .ros-cat-OFF { background:transparent; color:var(--cbm-text-muted); border:1px solid transparent; }
        .ros-cat-CUTI { background:var(--cbm-status-warning-bg); color:var(--cbm-status-warning-text); border:1px solid rgba(255,184,77,.32); }
        .ros-cat-SAKIT { background:var(--cbm-status-danger-bg); color:var(--cbm-status-danger-text); border:1px solid rgba(255,107,107,.32); }
        .ros-cat-MISMATCH { background:var(--cbm-status-danger-bg); color:var(--cbm-status-danger-text); border:1px solid var(--cbm-status-danger); }

        /* Monthly Matrix Scroll & Dual Kehadiran Styling (aligned with DESEMBER 2026 Roster CBM header) */
        .ros-monthly-scroll {
            max-height: 72vh;
            overflow-y: auto;
            overflow-x: auto;
            position: relative;
            scrollbar-width: none;
            border: 1px solid var(--cbm-divider);
            border-radius: 10px;
            background: var(--cbm-card-bg);
        }
        .ros-monthly-scroll::-webkit-scrollbar { display: none; }
        .ros-monthly-scroll table {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
        }
        /* Header Row 1: Weekday strip (SEL, RAB, KAM, JUM, SAB, MIN, SEN) */
        .ros-monthly-scroll thead tr.ros-th-row-1 th {
            position: sticky;
            top: 0 !important;
            z-index: 22 !important;
            height: 24px;
            line-height: 1;
            padding: .2rem .22rem !important;
            font-size: .64rem;
            font-weight: 800;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: .02em;
            box-sizing: border-box;
            box-shadow: none !important;
        }
        .ros-monthly-scroll thead tr.ros-th-row-1 th.ros-th-day-blank {
            background: var(--cbm-card-bg) !important;
            border-bottom: 1px solid var(--cbm-divider);
            border-left: none;
            border-right: none;
        }
        .cbm-light .ros-monthly-scroll thead tr.ros-th-row-1 th.ros-th-day-blank {
            background: #FFFFFF !important;
            border-bottom-color: #CBD5E1;
        }
        .ros-monthly-scroll thead tr.ros-th-row-1 th.ros-th-day {
            background: #232530 !important;
            color: #E2E8F0 !important;
            border-top: 1px solid rgba(148, 163, 184, .28);
            border-bottom: 1px solid rgba(148, 163, 184, .28);
            border-left: 1px solid rgba(148, 163, 184, .28);
        }
        .cbm-light .ros-monthly-scroll thead tr.ros-th-row-1 th.ros-th-day {
            background: #FFFFFF !important;
            color: #0F172A !important;
            border-top: 1px solid #CBD5E1;
            border-bottom: 1px solid #CBD5E1;
            border-left: 1px solid #CBD5E1;
        }
        .ros-monthly-scroll thead tr.ros-th-row-1 th.ros-th-day-weekend,
        .cbm-light .ros-monthly-scroll thead tr.ros-th-row-1 th.ros-th-day-weekend {
            background: #FF0000 !important;
            color: #FFFFFF !important;
            border-color: rgba(255, 255, 255, .28) !important;
        }

        /* Header Row 2: Main Header Bar (No, Nama, No. Id, Sta, Jabatan, Under, R.1, 1, ...) */
        .ros-monthly-scroll thead tr.ros-th-row-2 th {
            position: sticky;
            top: 23px !important;
            z-index: 21 !important;
            height: 29px;
            padding: .28rem .42rem !important;
            font-size: .72rem;
            font-weight: 800;
            text-transform: none;
            letter-spacing: .01em;
            box-sizing: border-box;
            background: #1F3864 !important;
            color: #FFFFFF !important;
            border-top: 1px solid rgba(255, 255, 255, .22);
            border-bottom: 2px solid #0F172A;
            border-left: 1px solid rgba(255, 255, 255, .18);
            box-shadow: inset 0 -1px 0 rgba(15, 23, 42, .4) !important;
        }
        .cbm-light .ros-monthly-scroll thead tr.ros-th-row-2 th {
            background: #1F3864 !important;
            color: #FFFFFF !important;
            border-bottom-color: #0F172A;
        }
        .ros-monthly-scroll thead tr.ros-th-row-2 th.ros-th-sub {
            padding: .22rem .18rem !important;
            font-size: .7rem;
            min-width: 2.55rem;
            text-align: center;
        }
        .ros-monthly-scroll thead tr.ros-th-row-2 th.ros-th-weekend,
        .cbm-light .ros-monthly-scroll thead tr.ros-th-row-2 th.ros-th-weekend {
            background: #FF0000 !important;
            color: #FFFFFF !important;
            border-left-color: rgba(255, 255, 255, .28);
        }

        /* Sticky Leading Columns (No & Nama) */
        .ros-sticky-col,
        .ros-sticky-col-2 { box-sizing: border-box; }
        .ros-sticky-col {
            position: sticky;
            left: 0;
            width: 3.2rem;
            min-width: 3.2rem;
            max-width: 3.2rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .ros-sticky-col-2 {
            position: sticky;
            left: 3.2rem;
            width: 13.5rem;
            min-width: 13.5rem;
            max-width: 13.5rem;
            white-space: normal;
            overflow-wrap: anywhere;
            box-shadow: 4px 0 10px -4px rgba(15, 23, 42, .45);
        }
        .ros-monthly-scroll thead tr.ros-th-row-1 th.ros-sticky-col,
        .ros-monthly-scroll thead tr.ros-th-row-1 th.ros-sticky-col-2 {
            z-index: 42 !important;
        }
        .ros-monthly-scroll thead tr.ros-th-row-2 th.ros-sticky-col,
        .ros-monthly-scroll thead tr.ros-th-row-2 th.ros-sticky-col-2 {
            z-index: 41 !important;
            background: #1F3864 !important;
            color: #FFFFFF !important;
        }
        .ros-monthly-scroll thead tr.ros-th-row-2 th.ros-sticky-col-2 {
            box-shadow: 4px 0 10px -4px rgba(15, 23, 42, .55) !important;
        }
        .ros-monthly-scroll tbody td.ros-sticky-col,
        .ros-monthly-scroll tfoot td.ros-sticky-col {
            z-index: 10;
            background: var(--cbm-card-bg);
        }
        .ros-monthly-scroll tbody td.ros-sticky-col-2,
        .ros-monthly-scroll tfoot td.ros-sticky-col-2 {
            z-index: 10;
            background: var(--cbm-card-bg);
        }
        .cbm-light .ros-monthly-scroll tbody td.ros-sticky-col,
        .cbm-light .ros-monthly-scroll tbody td.ros-sticky-col-2,
        .cbm-light .ros-monthly-scroll tfoot td.ros-sticky-col,
        .cbm-light .ros-monthly-scroll tfoot td.ros-sticky-col-2 {
            background: #ffffff;
        }
        .ros-monthly-scroll tbody tr:hover td.ros-sticky-col,
        .ros-monthly-scroll tbody tr:hover td.ros-sticky-col-2 {
            background: var(--cbm-row-hover) !important;
        }
        .cbm-light .ros-monthly-scroll tbody tr:hover td.ros-sticky-col,
        .cbm-light .ros-monthly-scroll tbody tr:hover td.ros-sticky-col-2 {
            background: #f1f5f9 !important;
        }

        .ros-cell-r { padding:.18rem .12rem !important; text-align:center; border-left:1px solid var(--cbm-card-border); }
        .ros-cell-h { padding:.18rem .12rem !important; text-align:center; background:rgba(0,0,0,.02); }
        .ros-cell-single { padding:.18rem .12rem !important; text-align:center; border-left:1px solid var(--cbm-card-border); }
        .ros-cell-weekend { background: rgba(239, 68, 68, .12) !important; }
        .cbm-light .ros-cell-weekend { background: #F5D5D5 !important; }
        .ros-cell-mismatch { border-color:#ef4444 !important; }
        .ros-matrix-cell { width:100%; min-width:2.3rem; text-align:center; padding:.2rem .1rem !important; font-size:.72rem; font-weight:700; cursor:pointer; border-radius:5px; transition:all .12s; border:1px solid transparent; }
        .ros-matrix-cell:hover { outline:2px solid var(--cbm-blue, #365CF5); }
        .ros-dual-cell { display:flex; flex-direction:column; align-items:center; gap:2px; }
        .ros-dual-r { font-size:.72rem; font-weight:700; line-height:1.1; }
        .ros-dual-h { display:flex; align-items:center; justify-content:center; }
        .ros-h-badge { font-size:.68rem; font-weight:800; padding:2px 5px; border-radius:3px; line-height:1; letter-spacing:.02em; display:inline-block; }
        .ros-h-h { background:rgba(16,185,129,.18); color:#10b981; }
        .ros-h-s { background:rgba(239,68,68,.18); color:#ef4444; }
        .ros-h-c { background:rgba(245,158,11,.18); color:#f59e0b; }
        .ros-h-i { background:rgba(59,130,246,.18); color:#3b82f6; }
        .ros-h-a { background:rgba(220,38,38,.25); color:#dc2626; font-weight:900; }
        .ros-h-off { background:rgba(148,163,184,.15); color:#94a3b8; }
        .ros-h-spd { background:rgba(6,182,212,.18); color:#06b6d4; }
        .ros-h-tr { background:rgba(99,102,241,.18); color:#6366f1; }
        .ros-h-asm { background:rgba(139,92,246,.18); color:#8b5cf6; }
        .ros-h-none { color:var(--cbm-text-muted); font-size:.62rem; opacity:.4; }
        .ros-modal-backdrop { position:fixed; inset:0; background:rgba(2,6,23,.72); z-index:60; display:flex; align-items:center; justify-content:center; padding:1rem; }
        .ros-modal { width:100%; max-width:34rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:14px; padding:1.25rem; box-shadow:0 20px 50px rgba(0,0,0,.45); max-height:90vh; overflow-y:auto; }
        .ros-modal-lg { max-width:56rem; }
        .ros-pill-grid { display:flex; flex-wrap:wrap; gap:.35rem; margin:.4rem 0 .8rem; }
        .ros-pill-pick { border:1px solid var(--cbm-input-border); background:var(--cbm-input-bg); color:var(--cbm-text); padding:.3rem .65rem; border-radius:999px; font-size:.75rem; font-weight:700; cursor:pointer; }
        .ros-pill-pick.active { background:#2563eb; border-color:#2563eb; color:#fff; }
    </style>

    <x-master.page-header
        title="Roster & Manpower"
        subtitle="Daily, weekly, and monthly manpower calculations, schedule updates (Training, SPD, Assessment), monthly workbook import/export, and Daily Report linkage (CBM / Painting / AIEC)."
        accent="blue"
        eyebrow="Development & Operations"
    />

    <x-flash />

    @if($lastImportStats)
        <div class="mod-card" style="padding:.75rem 1rem;font-size:.82rem;">
            <strong>Roster Import Summary:</strong>
            {{ $lastImportStats['stations'] }} stations, {{ number_format($lastImportStats['entries']) }} entries ({{ $lastImportStats['from'] ?? '-' }} to {{ $lastImportStats['to'] ?? '-' }}), duplicates skipped: {{ $lastImportStats['duplicates'] }}.
            @if(!empty($lastImportStats['unknown_codes']))
                <span style="color:#f59e0b;margin-left:.5rem;">Unknown codes: {{ implode(', ', array_keys($lastImportStats['unknown_codes'])) }}</span>
            @endif
        </div>
    @endif

    {{-- Global Toolbar --}}
    <div class="ros-toolbar">
        <div class="ros-group">
            @if($tab === 'monthly' || ($tab === 'daily_report' && $drScope === 'month'))
                <button type="button" wire:click="moveMonth(-1)" class="ros-btn" title="Previous month">‹</button>
                <input type="month" wire:model.live="month" class="cbm-form-input" style="width:auto;" aria-label="Select month">
                <button type="button" wire:click="moveMonth(1)" class="ros-btn" title="Next month">›</button>
            @else
                <button type="button" wire:click="moveDate({{ $tab === 'weekly' ? -7 : -1 }})" class="ros-btn" title="Previous">‹</button>
                <input type="date" wire:model.live="date" class="cbm-form-input" style="width:auto;" aria-label="Select date">
                <button type="button" wire:click="moveDate({{ $tab === 'weekly' ? 7 : 1 }})" class="ros-btn" title="Next">›</button>
            @endif

            @if($seesAllStations || count($stationOptions) > 1)
                <select wire:model.live="station" class="cbm-form-select" style="width:auto;" aria-label="Filter Station">
                    <option value="">{{ $seesAllStations ? 'All Stations' : 'All Scope Stations' }}</option>
                    @foreach($stationOptions as $sta)
                        <option value="{{ $sta }}">{{ $sta }}</option>
                    @endforeach
                </select>
            @endif

            <select wire:model.live="team" class="cbm-form-select" style="width:auto;" aria-label="Filter Team / Division">
                <option value="">All Teams</option>
                @foreach($teamOptions as $tm)
                    <option value="{{ $tm }}">{{ $tm }}</option>
                @endforeach
            </select>

            <select wire:model.live="aoc" class="cbm-form-select" style="width:auto;" aria-label="Filter AOC AIEC CGK">
                <option value="">All AOC (AIEC CGK)</option>
                @foreach($aocOptions as $aocCode)
                    <option value="{{ $aocCode }}">AOC {{ $aocCode }}</option>
                @endforeach
                <option value="UNASSIGNED">AOC Belum Diisi</option>
            </select>

            <select wire:model.live="supervisor" class="cbm-form-select" style="width:auto;" aria-label="Filter Atasan Langsung">
                <option value="">All Atasan Langsung</option>
                @foreach($supervisorOptions as $spv)
                    <option value="{{ $spv }}">{{ $spv }}</option>
                @endforeach
            </select>

            <select wire:model.live="categoryFilter" class="cbm-form-select" style="width:auto;" aria-label="Filter Schedule Status">
                <option value="">All Statuses</option>
                <option value="WORKING">Working Shift</option>
                <option value="TRAINING">Training — TR / TRN / P00</option>
                <option value="SPD">Official Travel — SPD</option>
                <option value="ASSESSMENT">Assessment — ASM</option>
                <option value="OFF">OFF / Rest</option>
                <option value="CUTI">Leave — C</option>
                <option value="SAKIT">Sick Leave — S</option>
                <option value="MISMATCH">Mismatch — Active in DR while Non-Working</option>
            </select>

            <input type="search" wire:model.live.debounce.250ms="search" class="cbm-form-input" style="min-width:11rem;width:auto;" placeholder="Search ID / Name / Position..." aria-label="Search employee">

            @if($station || $team || $aoc || $supervisor || $categoryFilter || $search)
                <button type="button" wire:click="resetFilters" class="ros-btn">Reset</button>
            @endif
        </div>

        <div class="ros-group">
            @if($canManage)
                <button type="button" wire:click="openBulkModal()" class="ros-btn ros-btn-outline-blue">
                    + Bulk Schedule Update
                </button>
                <button type="button" wire:click="openImportModal" class="ros-btn ros-btn-primary">
                    Import Monthly Excel
                </button>
            @endif
            @php
                $exportLabel = match ($tab) {
                    'daily' => "Export Daily ({$activeDate})",
                    'weekly' => 'Export Weekly',
                    'daily_report' => 'Export DR Linkage',
                    default => "Export Excel ({$month})",
                };
            @endphp
            @if($tab === 'monthly')
                @if(\App\Livewire\Modules\Attendance\LeaderDailyCheckin::canAccess(auth()->user()))
                <a href="{{ route('modules.leader-attendance') }}" wire:navigate class="ros-btn ros-btn-outline-blue" style="text-decoration:none;" title="Record daily attendance directly from working roster">
                    Daily Attendance — Roster
                </a>
            @endif
            <button type="button" wire:click="exportMonthlyDual" class="ros-btn" style="background:#107c41;color:#fff;border-color:#107c41;" title="Export Excel format Dual (R.1 & 1, R.2 & 2...)">
                    Export Dual Matrix — Excel
                </button>
            @endif
            <button type="button" wire:click="exportActiveTab" class="ros-btn ros-btn-outline-blue">
                {{ $exportLabel }}
            </button>
        </div>
    </div>

    {{-- Main Tabs --}}
    <nav class="ros-tabs" role="tablist" aria-label="Roster View Mode">
        <button type="button" role="tab" wire:click="setTab('dashboard')" class="ros-tab {{ $tab === 'dashboard' ? 'on' : '' }}">
            Dashboard
        </button>
        <button type="button" role="tab" wire:click="setTab('daily')" class="ros-tab {{ $tab === 'daily' ? 'on' : '' }}">
            Daily
        </button>
        <button type="button" role="tab" wire:click="setTab('weekly')" class="ros-tab {{ $tab === 'weekly' ? 'on' : '' }}">
            Weekly — 7 Days
        </button>
        <button type="button" role="tab" wire:click="setTab('monthly')" class="ros-tab {{ $tab === 'monthly' ? 'on' : '' }}">
            Monthly — Matrix
        </button>
        <button type="button" role="tab" wire:click="setTab('daily_report')" class="ros-tab {{ $tab === 'daily_report' ? 'on' : '' }}">
            Daily Report Linkage — CBM / Painting / AIEC
        </button>
    </nav>

    {{-- TAB 0: DASHBOARD --}}
    @if($tab === 'dashboard')
        @include('livewire.modules.workforce.partials.sibling-modules', [
            'currentModule' => 'roster',
            'crossSummary' => $crossSummary,
            'unresolvedAlertsCount' => $alerts['summary']['unresolved'] ?? 0,
            'leaveCount' => $leaveSummary['cuti_count'] ?? 0,
            'sickCount' => $leaveSummary['sakit_count'] ?? 0,
        ])

        @if($daily)
            <div class="ros-kpis">
                <div class="ros-kpi ros-kpi-hero">
                    <div class="ros-kpi-t">Active Working MP</div>
                    <div class="ros-kpi-v">{{ number_format($daily['kpis']['working']) }}</div>
                    <div class="ros-kpi-s">P:{{ $daily['kpis']['pagi'] }} · S:{{ $daily['kpis']['siang'] }} · M:{{ $daily['kpis']['malam'] }}</div>
                </div>
                <div class="ros-kpi">
                    <div class="ros-kpi-t">Training (TR)</div>
                    <div class="ros-kpi-v">{{ number_format($daily['kpis']['training']) }}</div>
                    <div class="ros-kpi-s">Approved active: {{ $crossSummary['training']['active_today'] ?? 0 }}</div>
                </div>
                <div class="ros-kpi">
                    <div class="ros-kpi-t">Official Travel (SPD)</div>
                    <div class="ros-kpi-v">{{ number_format($daily['kpis']['spd']) }}</div>
                    <div class="ros-kpi-s">Approved active: {{ $crossSummary['spd']['active_today'] ?? 0 }}</div>
                </div>
                <div class="ros-kpi">
                    <div class="ros-kpi-t">Assessment (ASM)</div>
                    <div class="ros-kpi-v">{{ number_format($daily['kpis']['assessment']) }}</div>
                    <div class="ros-kpi-s">Approved active: {{ $crossSummary['assessment']['active_today'] ?? 0 }}</div>
                </div>
                <div class="ros-kpi">
                    <div class="ros-kpi-t">Pending Approvals</div>
                    <div class="ros-kpi-v">{{ number_format($crossSummary['total_pending'] ?? 0) }}</div>
                    <div class="ros-kpi-s">TR / SPD / ASM requests</div>
                </div>
            </div>
        @endif

        <div class="mod-card mod-card-accent-blue">
            <div class="mod-toolbar">
                <div>
                    <strong>Approved Schedule Assignments Active on {{ $activeDate }} ({{ $approvedRequestsToday->count() }})</strong>
                    <div class="mod-subtitle">Synced automatically from Training (TR), Official Travel (SPD), and Assessment (ASM) approvals.</div>
                </div>
                @if(Route::has('modules.workforce-dashboard'))
                    <a href="{{ route('modules.workforce-dashboard', ['tab' => 'requests']) }}" wire:navigate class="ros-btn ros-btn-primary">
                        Manage Requests ({{ $crossSummary['total_pending'] ?? 0 }} Pending)
                    </a>
                @endif
            </div>
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>REQUEST NO</th>
                            <th>MODULE</th>
                            <th>ID</th>
                            <th>NAME</th>
                            <th>DIVISION</th>
                            <th>STATION</th>
                            <th>TEAM</th>
                            <th>TITLE / DESTINATION</th>
                            <th>PERIOD</th>
                            <th>APPROVED BY</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($approvedRequestsToday as $req)
                            @php
                                $reqNikKey = strtoupper(trim((string) $req->employee_nik));
                                $reqDiv = $req->employee?->division?->name ?? ($approvedProfiles[$reqNikKey]['division'] ?? '-');
                            @endphp
                            <tr wire:key="ros-app-req-{{ $req->id }}">
                                <td><code>{{ $req->request_no }}</code></td>
                                <td>
                                    <span class="wf-badge {{ $req->module_type === 'training' ? 'wf-badge-tr' : ($req->module_type === 'spd' ? 'wf-badge-spd' : 'wf-badge-asm') }}">
                                        {{ $req->target_code }}
                                    </span>
                                </td>
                                <td><code>{{ $req->employee_nik ?: '-' }}</code></td>
                                <td><div style="font-weight:700;">{{ $req->employee_name }}</div></td>
                                <td>{{ $reqDiv }}</td>
                                <td><strong>{{ $req->station ?: '-' }}</strong></td>
                                <td>{{ $req->team ?: '-' }}</td>
                                <td>
                                    <div>{{ $req->title }}</div>
                                    @if($req->location)<div class="mod-subtitle">{{ $req->location }}</div>@endif
                                </td>
                                <td style="white-space:nowrap;">{{ $req->start_date->toDateString() }} – {{ $req->end_date->toDateString() }}</td>
                                <td class="mod-subtitle">{{ $req->approver?->name ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="mod-subtitle" style="text-align:center;padding:1rem;">
                                    No approved TR / SPD / ASM requests active on {{ $activeDate }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @include('livewire.modules.workforce.partials.notifications-leave-panel', [
            'alerts' => $alerts,
            'leaveSummary' => $leaveSummary,
            'canResolve' => $canResolve,
            'exportFrom' => $activeDate,
            'exportTo' => $activeDate,
            'exportStation' => $station,
            'exportTeam' => $team,
        ])
    @endif

    {{-- TAB 1: DAILY --}}
    @if($tab === 'daily' && $daily)
        <div class="ros-kpis">
            <div class="ros-kpi ros-kpi-hero">
                <div class="ros-kpi-t">Active Working MP</div>
                <div class="ros-kpi-v">{{ number_format($daily['kpis']['working']) }}</div>
                <div class="ros-kpi-s">P:{{ $daily['kpis']['pagi'] }} · S:{{ $daily['kpis']['siang'] }} · M:{{ $daily['kpis']['malam'] }}</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">Total Roster</div>
                <div class="ros-kpi-v">{{ number_format($daily['kpis']['employees']) }}</div>
                <div class="ros-kpi-s">{{ \Carbon\Carbon::parse($daily['date'])->format('d M Y') }}</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">Training (TR / TRN / P00)</div>
                <div class="ros-kpi-v">{{ number_format($daily['kpis']['training']) }}</div>
                <div class="ros-kpi-s">excluded from working MP</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">Official Travel (SPD)</div>
                <div class="ros-kpi-v">{{ number_format($daily['kpis']['spd']) }}</div>
                <div class="ros-kpi-s">official business travel</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">Assessment (ASM)</div>
                <div class="ros-kpi-v">{{ number_format($daily['kpis']['assessment']) }}</div>
                <div class="ros-kpi-s">competency assessment</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">OFF / Leave / Sick</div>
                <div class="ros-kpi-v">{{ number_format($daily['kpis']['off'] + $daily['kpis']['cuti'] + $daily['kpis']['sakit']) }}</div>
                <div class="ros-kpi-s">OFF:{{ $daily['kpis']['off'] }} · C:{{ $daily['kpis']['cuti'] }} · S:{{ $daily['kpis']['sakit'] }}</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">Linked to DR</div>
                <div class="ros-kpi-v">{{ number_format($daily['kpis']['linked_dr']) }}</div>
                <div class="ros-kpi-s">CBM / Painting / AIEC</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">Schedule Mismatch</div>
                <div class="ros-kpi-v">
                    {{ number_format($daily['kpis']['mismatch']) }}
                    @if($daily['kpis']['mismatch'] > 0)
                        <span class="ros-badge-lime" style="background:rgba(239,68,68,.16);color:#ef4444;">{{ $daily['kpis']['mismatch'] }} Alert</span>
                    @endif
                </div>
                <div class="ros-kpi-s">DR activity on non-working day</div>
            </div>
        </div>

        {{-- AIEC CGK AOC Recap Card (Daily) --}}
        @if(! empty($daily['aiec_cgk_aoc_summary']['has_data']))
            <div class="mod-card">
                <div class="mod-toolbar" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;">
                    <div>
                        <strong>Rekap MP AIEC CGK per AOC (JT · ID · IU · DCE)</strong>
                        <div class="mod-subtitle">Khusus personel AIEC/AIC station CGK. Klik chip AOC untuk memfilter daftar roster.</div>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:.35rem;align-items:center;">
                        @foreach($daily['aiec_cgk_aoc_summary']['rows'] as $ar)
                            <button
                                type="button"
                                wire:click="setAocFilter('{{ $ar['aoc'] }}')"
                                class="ros-btn {{ strtoupper($aoc) === $ar['aoc'] ? 'ros-btn-primary' : '' }}"
                                style="padding:.22rem .6rem;font-size:.74rem;"
                            >
                                {{ $ar['label'] }}: {{ $ar['working'] }}/{{ $ar['headcount'] }}
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="mod-table-wrap">
                    <table class="mod-table">
                        <thead>
                            <tr>
                                <th>AOC</th>
                                <th style="text-align:right;">HEADCOUNT</th>
                                <th style="text-align:right;">WORKING MP</th>
                                <th style="text-align:right;">MORNING</th>
                                <th style="text-align:right;">AFTERNOON</th>
                                <th style="text-align:right;">NIGHT</th>
                                <th style="text-align:right;">TR</th>
                                <th style="text-align:right;">SPD</th>
                                <th style="text-align:right;">ASM</th>
                                <th style="text-align:right;">OFF/C/S</th>
                                <th style="text-align:right;">DR ACTIVE</th>
                                <th style="text-align:right;">MISMATCH</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($daily['aiec_cgk_aoc_summary']['rows'] as $ar)
                                <tr wire:key="daily-aoc-{{ $ar['aoc'] }}">
                                    <td><strong>{{ $ar['label'] }}</strong></td>
                                    <td style="text-align:right;">{{ $ar['headcount'] }}</td>
                                    <td style="text-align:right;font-weight:700;">{{ $ar['working'] }}</td>
                                    <td style="text-align:right;">{{ $ar['pagi'] }}</td>
                                    <td style="text-align:right;">{{ $ar['siang'] }}</td>
                                    <td style="text-align:right;">{{ $ar['malam'] }}</td>
                                    <td style="text-align:right;">{{ $ar['training'] }}</td>
                                    <td style="text-align:right;">{{ $ar['spd'] }}</td>
                                    <td style="text-align:right;">{{ $ar['assessment'] }}</td>
                                    <td style="text-align:right;">{{ $ar['off'] + $ar['cuti'] + $ar['sakit'] }}</td>
                                    <td style="text-align:right;">{{ $ar['dr_active'] }}</td>
                                    <td style="text-align:right;">{{ $ar['mismatch'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- Station Breakdown Table --}}
        <div class="mod-card mod-card-accent-blue">
            <div class="mod-toolbar">
                <strong>Daily Manpower Summary by Station ({{ \Carbon\Carbon::parse($daily['date'])->format('D, d M Y') }})</strong>
            </div>
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>STATION</th>
                            @foreach($daily['teams'] as $tm)
                                <th style="text-align:right;">{{ $tm }}</th>
                            @endforeach
                            <th style="text-align:right;">MORNING</th>
                            <th style="text-align:right;">AFTERNOON</th>
                            <th style="text-align:right;">NIGHT</th>
                            <th style="text-align:right;">WORKING MP</th>
                            <th style="text-align:right;">TR</th>
                            <th style="text-align:right;">SPD</th>
                            <th style="text-align:right;">ASM</th>
                            <th style="text-align:right;">OFF/C/S</th>
                            <th style="text-align:right;">DR ACTIVE</th>
                            <th style="text-align:right;">MISMATCH</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($daily['stations'] as $s)
                            <tr wire:key="ros-sta-{{ $s['station'] }}">
                                <td><strong>{{ $s['station'] }}</strong></td>
                                @foreach($daily['teams'] as $tm)
                                    @php $tmTotal = $s['teams'][$tm]['total'] ?? 0; @endphp
                                    <td style="text-align:right;{{ $tmTotal ? '' : 'opacity:.35;' }}">{{ $tmTotal }}</td>
                                @endforeach
                                <td style="text-align:right;">{{ $s['pagi'] }}</td>
                                <td style="text-align:right;">{{ $s['siang'] }}</td>
                                <td style="text-align:right;">{{ $s['malam'] }}</td>
                                <td style="text-align:right;"><strong>{{ $s['working_total'] }}</strong></td>
                                <td style="text-align:right;">{{ $s['training'] }}</td>
                                <td style="text-align:right;">{{ $s['spd'] }}</td>
                                <td style="text-align:right;">{{ $s['assessment'] }}</td>
                                <td style="text-align:right;" class="mod-subtitle">{{ $s['off'] + $s['cuti'] + $s['sakit'] }}</td>
                                <td style="text-align:right;">{{ $s['dr_active'] }}</td>
                                <td style="text-align:right;{{ $s['mismatch'] > 0 ? 'color:#ef4444;font-weight:800;' : 'opacity:.4;' }}">{{ $s['mismatch'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="20"><div class="mod-empty"><div class="mod-empty-title">No roster entries found for this date</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Supervisor Breakdown Table --}}
        @if(!empty($daily['supervisors']))
            <div class="mod-card mod-card-accent-blue" style="margin-top:.85rem;">
                <div class="mod-toolbar">
                    <div>
                        <strong>Daily Manpower &amp; Kehadiran by Atasan Langsung ({{ \Carbon\Carbon::parse($daily['date'])->format('D, d M Y') }})</strong>
                        <div class="mod-subtitle">Tracking manpower shift, kehadiran, dan ketidakhadiran (Sakit, Cuti, OFF, TR, SPD, ASM) tim per Atasan Langsung.</div>
                    </div>
                </div>
                <div class="mod-table-wrap" style="padding-bottom: 8px;">
                    <table class="mod-table">
                        <thead>
                            <tr>
                                <th>ATASAN LANGSUNG</th>
                                <th style="text-align:right;">TOTAL MP</th>
                                <th style="text-align:right;">PAGI</th>
                                <th style="text-align:right;">SIANG</th>
                                <th style="text-align:right;">MALAM</th>
                                <th style="text-align:right;">WORKING MP</th>
                                <th style="text-align:right;">TR</th>
                                <th style="text-align:right;">SPD</th>
                                <th style="text-align:right;">ASM</th>
                                <th style="text-align:right;">SAKIT</th>
                                <th style="text-align:right;">CUTI</th>
                                <th style="text-align:right;">LIBUR / OFF</th>
                                <th style="text-align:right;">TIDAK HADIR</th>
                                <th style="text-align:right;">DR ACTIVE</th>
                                <th style="text-align:center;">FILTER</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($daily['supervisors'] as $sp)
                                <tr wire:key="ros-spv-{{ md5($sp['supervisor']) }}" style="{{ $supervisor === $sp['supervisor'] ? 'background:rgba(59,130,246,.08);' : '' }}">
                                    <td><strong>{{ $sp['supervisor'] === 'TANPA ATASAN' ? 'TANPA ATASAN' : 'Under ' . $sp['supervisor'] }}</strong></td>
                                    <td style="text-align:right;"><strong>{{ $sp['total_mp'] ?? ($sp['total'] ?? 0) }}</strong></td>
                                    <td style="text-align:right;">{{ $sp['pagi'] ?? 0 }}</td>
                                    <td style="text-align:right;">{{ $sp['siang'] ?? 0 }}</td>
                                    <td style="text-align:right;">{{ $sp['malam'] ?? 0 }}</td>
                                    <td style="text-align:right;color:#059669;font-weight:700;">{{ $sp['working_total'] ?? 0 }}</td>
                                    <td style="text-align:right;color:{{ ($sp['training'] ?? 0) > 0 ? '#2563eb' : 'inherit' }};font-weight:{{ ($sp['training'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $sp['training'] ?? 0 }}</td>
                                    <td style="text-align:right;color:{{ ($sp['spd'] ?? 0) > 0 ? '#0891b2' : 'inherit' }};">{{ $sp['spd'] ?? 0 }}</td>
                                    <td style="text-align:right;color:{{ ($sp['assessment'] ?? 0) > 0 ? '#7c3aed' : 'inherit' }};font-weight:{{ ($sp['assessment'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $sp['assessment'] ?? 0 }}</td>
                                    <td style="text-align:right;color:{{ ($sp['sakit'] ?? 0) > 0 ? '#ef4444' : 'inherit' }};font-weight:{{ ($sp['sakit'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $sp['sakit'] ?? 0 }}</td>
                                    <td style="text-align:right;color:{{ ($sp['cuti'] ?? 0) > 0 ? '#d97706' : 'inherit' }};font-weight:{{ ($sp['cuti'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $sp['cuti'] ?? 0 }}</td>
                                    <td style="text-align:right;color:var(--cbm-text-muted);">{{ $sp['off'] ?? 0 }}</td>
                                    <td style="text-align:right;font-weight:700;color:{{ ($sp['tidak_hadir'] ?? 0) > 0 ? '#ef4444' : '#64748b' }};">
                                        {{ $sp['tidak_hadir'] ?? 0 }}
                                    </td>
                                    <td style="text-align:right;">{{ $sp['dr_active'] ?? 0 }}</td>
                                    <td style="text-align:center;">
                                        @if($supervisor === $sp['supervisor'])
                                            <button type="button" wire:click="$set('supervisor', '')" class="ros-btn" style="padding:.2rem .5rem;font-size:.72rem;background:#ef4444;color:#fff;border-color:#ef4444;">
                                                ✕ Reset
                                            </button>
                                        @else
                                            <button type="button" wire:click="$set('supervisor', '{{ $sp['supervisor'] === 'TANPA ATASAN' ? '' : $sp['supervisor'] }}')" class="ros-btn" style="padding:.2rem .5rem;font-size:.72rem;">
                                                Filter
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot style="position:sticky;bottom:0;z-index:4;">
                            <tr style="font-weight:800;background:var(--cbm-input-bg);border-top:2px solid var(--cbm-card-border);box-shadow:0 -3px 8px rgba(0,0,0,0.08);">
                                <td style="padding:1rem .875rem 1.45rem;line-height:1.5;position:sticky;left:0;z-index:5;background:inherit;">TOTAL</td>
                                <td style="padding:1rem .875rem 1.45rem;line-height:1.5;text-align:right;">{{ collect($daily['supervisors'])->sum(fn ($sp) => $sp['total_mp'] ?? ($sp['total'] ?? 0)) }}</td>
                                <td style="padding:1rem .875rem 1.45rem;line-height:1.5;text-align:right;">{{ collect($daily['supervisors'])->sum('pagi') }}</td>
                                <td style="padding:1rem .875rem 1.45rem;line-height:1.5;text-align:right;">{{ collect($daily['supervisors'])->sum('siang') }}</td>
                                <td style="padding:1rem .875rem 1.45rem;line-height:1.5;text-align:right;">{{ collect($daily['supervisors'])->sum('malam') }}</td>
                                <td style="padding:1rem .875rem 1.45rem;line-height:1.5;text-align:right;color:#059669;">{{ collect($daily['supervisors'])->sum('working_total') }}</td>
                                <td style="padding:1rem .875rem 1.45rem;line-height:1.5;text-align:right;">{{ collect($daily['supervisors'])->sum('training') }}</td>
                                <td style="padding:1rem .875rem 1.45rem;line-height:1.5;text-align:right;">{{ collect($daily['supervisors'])->sum('spd') }}</td>
                                <td style="padding:1rem .875rem 1.45rem;line-height:1.5;text-align:right;">{{ collect($daily['supervisors'])->sum('assessment') }}</td>
                                <td style="padding:1rem .875rem 1.45rem;line-height:1.5;text-align:right;">{{ collect($daily['supervisors'])->sum('sakit') }}</td>
                                <td style="padding:1rem .875rem 1.45rem;line-height:1.5;text-align:right;">{{ collect($daily['supervisors'])->sum('cuti') }}</td>
                                <td style="padding:1rem .875rem 1.45rem;line-height:1.5;text-align:right;">{{ collect($daily['supervisors'])->sum('off') }}</td>
                                <td style="padding:1rem .875rem 1.45rem;line-height:1.5;text-align:right;color:{{ collect($daily['supervisors'])->sum('tidak_hadir') > 0 ? '#ef4444' : 'inherit' }};">{{ collect($daily['supervisors'])->sum('tidak_hadir') }}</td>
                                <td style="padding:1rem .875rem 1.45rem;line-height:1.5;text-align:right;">{{ collect($daily['supervisors'])->sum('dr_active') }}</td>
                                <td style="padding:1rem .875rem 1.45rem;line-height:1.5;"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @endif

        {{-- Employee Daily Roster & DR Linkage Table --}}
        <div class="mod-card">
            <div class="mod-toolbar">
                <strong>Employee Schedule &amp; Activity List ({{ count($daily['employees']) }} rows)</strong>
                @if($canManage)
                    <span class="mod-subtitle">Click Edit to update a single cell, or submit TR / SPD / ASM requests for approval.</span>
                @endif
            </div>
            <div class="mod-table-wrap" style="max-height: 38rem; overflow: auto;">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>NAME</th>
                            <th>ATASAN LANGSUNG</th>
                            <th>DIVISION</th>
                            <th>STATION</th>
                            <th>AOC</th>
                            <th>POSITION</th>
                            <th>TEAM</th>
                            <th>CODE</th>
                            <th>SCHEDULE STATUS</th>
                            <th>DAILY REPORT LINKAGE — CBM / PAINTING / AIEC</th>
                            <th>NOTES</th>
                            @if($canManage)<th style="text-align:right;">ACTION</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($daily['employees'] as $emp)
                            @php
                                $badgeClass = $emp['shift'] ? 'ros-cat-'.$emp['shift'] : 'ros-cat-'.$emp['category'];
                            @endphp
                            <tr wire:key="ros-emp-{{ $emp['id'] }}">
                                <td><code>{{ $emp['employee_id'] }}</code></td>
                                <td><div class="mod-aircraft-name">{{ $emp['employee_name'] }}</div></td>
                                <td><span style="font-weight:600;font-size:.78rem;color:var(--cbm-text);">{{ $emp['supervisor'] ?? '-' }}</span></td>
                                <td>{{ $emp['division'] ?? '-' }}</td>
                                <td><strong>{{ $emp['station'] }}</strong></td>
                                <td>
                                    @if(! empty($emp['aoc']))
                                        <span class="mod-badge mod-badge-neutral">{{ $emp['aoc'] }}</span>
                                    @else
                                        <span class="mod-subtitle">-</span>
                                    @endif
                                </td>
                                <td class="mod-subtitle">{{ $emp['position'] }}</td>
                                <td>{{ $emp['team'] }}</td>
                                <td><strong>{{ $emp['shift_code'] }}</strong></td>
                                <td>
                                    <span class="ros-badge {{ $badgeClass }}">
                                        {{ $emp['shift'] ?: $emp['category'] }}
                                    </span>
                                    @if($emp['mismatch'])
                                        <span class="ros-badge ros-cat-MISMATCH" title="Scheduled non-working but recorded in Daily Report">MISMATCH</span>
                                    @endif
                                </td>
                                <td>
                                    @if($emp['has_dr'])
                                        <div style="display:flex;flex-wrap:wrap;gap:.3rem;align-items:center;">
                                             @if($emp['dr']['cbm'] > 0)<span class="ros-badge ros-cat-PAGI">CBM: {{ $emp['dr']['cbm'] }}</span>@endif
                                            @if($emp['dr']['painting'] > 0)<span class="ros-badge ros-cat-TRAINING">Paint: {{ $emp['dr']['painting'] }}</span>@endif
                                            @if($emp['dr']['aiec'] > 0)<span class="ros-badge ros-cat-SPD">AIEC: {{ $emp['dr']['aiec'] }}</span>@endif
                                            <button type="button" wire:click="openDrDetail('{{ $emp['employee_id'] }}', @js($emp['employee_name']), '{{ $daily['date'] }}', '{{ $daily['date'] }}')" class="ros-btn" style="padding:.15rem .45rem;font-size:.7rem;">
                                                Details ({{ round($emp['dr']['man_hour'], 1) }} MH)
                                            </button>
                                        </div>
                                    @else
                                        <span class="mod-subtitle">-</span>
                                    @endif
                                </td>
                                <td class="mod-subtitle">{{ $emp['notes'] ?: '-' }}</td>
                                @if($canManage)
                                    <td style="text-align:right;white-space:nowrap;">
                                        <button type="button" wire:click="openEditCell('{{ $emp['employee_id'] }}', '{{ $emp['station'] }}', '{{ $emp['work_date'] }}', '{{ $emp['shift_code'] }}', @js($emp['notes']), @js($emp['employee_name']), @js($emp['position']), @js($emp['team']))" class="ros-btn" style="padding:.25rem .6rem;font-size:.75rem;">
                                            Edit
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canManage ? 13 : 12 }}"><div class="mod-empty"><div class="mod-empty-title">No employees match the current filters</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 2: WEEKLY --}}
    @if($tab === 'weekly' && $weekly)
        <div class="ros-kpis">
            <div class="ros-kpi ros-kpi-hero">
                <div class="ros-kpi-t">Total Working Man-Days</div>
                <div class="ros-kpi-v">{{ number_format($weekly['kpis']['working']) }}</div>
                <div class="ros-kpi-s">Average {{ $weekly['kpis']['avg_working_per_day'] }} MP/day</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">Week {{ $weekly['week_number'] }}</div>
                <div class="ros-kpi-v">{{ number_format($weekly['kpis']['employees']) }} MP</div>
                <div class="ros-kpi-s">{{ $weekly['from'] }} to {{ $weekly['to'] }}</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">Training / SPD / ASM</div>
                <div class="ros-kpi-v">{{ $weekly['kpis']['training'] + $weekly['kpis']['spd'] + $weekly['kpis']['assessment'] }}</div>
                <div class="ros-kpi-s">TR:{{ $weekly['kpis']['training'] }} · SPD:{{ $weekly['kpis']['spd'] }} · ASM:{{ $weekly['kpis']['assessment'] }}</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">OFF / Leave / Sick</div>
                <div class="ros-kpi-v">{{ number_format($weekly['kpis']['off'] + $weekly['kpis']['cuti'] + $weekly['kpis']['sakit']) }}</div>
                <div class="ros-kpi-s">OFF:{{ $weekly['kpis']['off'] }} · C:{{ $weekly['kpis']['cuti'] }} · S:{{ $weekly['kpis']['sakit'] }}</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">DR Linked / Mismatch</div>
                <div class="ros-kpi-v">{{ $weekly['kpis']['linked_dr'] }} / <span style="{{ $weekly['kpis']['mismatch'] > 0 ? 'color:#ef4444;' : '' }}">{{ $weekly['kpis']['mismatch'] }}</span></div>
                <div class="ros-kpi-s">DR active man-days vs mismatch</div>
            </div>
        </div>

        {{-- AIEC CGK AOC Recap Card (Weekly) --}}
        @if(! empty($weekly['aiec_cgk_aoc_summary']['has_data']))
            <div class="mod-card">
                <div class="mod-toolbar" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;">
                    <div>
                        <strong>Rekap MP AIEC CGK per AOC — Week {{ $weekly['week_number'] }} (JT · ID · IU · DCE)</strong>
                        <div class="mod-subtitle">Klik chip AOC untuk memfilter data mingguan.</div>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:.35rem;align-items:center;">
                        @foreach($weekly['aiec_cgk_aoc_summary']['rows'] as $ar)
                            <button
                                type="button"
                                wire:click="setAocFilter('{{ $ar['aoc'] }}')"
                                class="ros-btn {{ strtoupper($aoc) === $ar['aoc'] ? 'ros-btn-primary' : '' }}"
                                style="padding:.22rem .6rem;font-size:.74rem;"
                            >
                                {{ $ar['label'] }}: {{ $ar['working'] }} md ({{ $ar['headcount'] }} MP)
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="mod-table-wrap">
                    <table class="mod-table">
                        <thead>
                            <tr>
                                <th>AOC</th>
                                <th style="text-align:right;">HEADCOUNT</th>
                                <th style="text-align:right;">WORKING MAN-DAYS</th>
                                <th style="text-align:right;">MORNING</th>
                                <th style="text-align:right;">AFTERNOON</th>
                                <th style="text-align:right;">NIGHT</th>
                                <th style="text-align:right;">TR</th>
                                <th style="text-align:right;">SPD</th>
                                <th style="text-align:right;">ASM</th>
                                <th style="text-align:right;">OFF/C/S</th>
                                <th style="text-align:right;">DR ACTIVE</th>
                                <th style="text-align:right;">MISMATCH</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($weekly['aiec_cgk_aoc_summary']['rows'] as $ar)
                                <tr wire:key="weekly-aoc-{{ $ar['aoc'] }}">
                                    <td><strong>{{ $ar['label'] }}</strong></td>
                                    <td style="text-align:right;">{{ $ar['headcount'] }}</td>
                                    <td style="text-align:right;font-weight:700;">{{ $ar['working'] }}</td>
                                    <td style="text-align:right;">{{ $ar['pagi'] }}</td>
                                    <td style="text-align:right;">{{ $ar['siang'] }}</td>
                                    <td style="text-align:right;">{{ $ar['malam'] }}</td>
                                    <td style="text-align:right;">{{ $ar['training'] }}</td>
                                    <td style="text-align:right;">{{ $ar['spd'] }}</td>
                                    <td style="text-align:right;">{{ $ar['assessment'] }}</td>
                                    <td style="text-align:right;">{{ $ar['off'] + $ar['cuti'] + $ar['sakit'] }}</td>
                                    <td style="text-align:right;">{{ $ar['dr_active'] }}</td>
                                    <td style="text-align:right;">{{ $ar['mismatch'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="mod-card mod-card-accent-blue">
            <div class="mod-toolbar"><strong>Daily Breakdown ({{ $weekly['from'] }} to {{ $weekly['to'] }})</strong></div>
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>DATE</th>
                            <th style="text-align:right;">WORKING MP</th>
                            <th style="text-align:right;">MORNING</th>
                            <th style="text-align:right;">AFTERNOON</th>
                            <th style="text-align:right;">NIGHT</th>
                            <th style="text-align:right;">TR</th>
                            <th style="text-align:right;">SPD</th>
                            <th style="text-align:right;">ASM</th>
                            <th style="text-align:right;">OFF/C/S</th>
                            <th style="text-align:right;">DR CBM</th>
                            <th style="text-align:right;">DR PAINT</th>
                            <th style="text-align:right;">DR AIEC</th>
                            <th style="text-align:right;">MISMATCH</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($weekly['days'] as $day)
                            <tr wire:key="wk-day-{{ $day['date'] }}">
                                <td><strong>{{ $day['label'] }}</strong> <span class="mod-subtitle">({{ $day['date'] }})</span></td>
                                <td style="text-align:right;"><strong>{{ $day['working'] }}</strong></td>
                                <td style="text-align:right;">{{ $day['pagi'] }}</td>
                                <td style="text-align:right;">{{ $day['siang'] }}</td>
                                <td style="text-align:right;">{{ $day['malam'] }}</td>
                                <td style="text-align:right;">{{ $day['training'] }}</td>
                                <td style="text-align:right;">{{ $day['spd'] }}</td>
                                <td style="text-align:right;">{{ $day['assessment'] }}</td>
                                <td style="text-align:right;" class="mod-subtitle">{{ $day['off'] + $day['cuti'] + $day['sakit'] }}</td>
                                <td style="text-align:right;">{{ $day['cbm_dr'] }}</td>
                                <td style="text-align:right;">{{ $day['painting_dr'] }}</td>
                                <td style="text-align:right;">{{ $day['aiec_dr'] }}</td>
                                <td style="text-align:right;{{ $day['mismatch'] > 0 ? 'color:#ef4444;font-weight:800;' : 'opacity:.4;' }}">{{ $day['mismatch'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mod-card">
            <div class="mod-toolbar"><strong>Weekly Summary by Station</strong></div>
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>STATION</th>
                            <th style="text-align:right;">HEADCOUNT</th>
                            <th style="text-align:right;">WORKING MAN-DAYS</th>
                            <th style="text-align:right;">AVG MP/DAY</th>
                            <th style="text-align:right;">TR</th>
                            <th style="text-align:right;">SPD</th>
                            <th style="text-align:right;">ASM</th>
                            <th style="text-align:right;">OFF/C/S</th>
                            <th style="text-align:right;">DR ACTIVE</th>
                            <th style="text-align:right;">MISMATCH</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($weekly['stations'] as $s)
                            <tr wire:key="wk-sta-{{ $s['station'] }}">
                                <td><strong>{{ $s['station'] }}</strong></td>
                                <td style="text-align:right;">{{ $s['headcount'] }}</td>
                                <td style="text-align:right;"><strong>{{ $s['working'] }}</strong></td>
                                <td style="text-align:right;">{{ $s['avg_working_per_day'] }}</td>
                                <td style="text-align:right;">{{ $s['training'] }}</td>
                                <td style="text-align:right;">{{ $s['spd'] }}</td>
                                <td style="text-align:right;">{{ $s['assessment'] }}</td>
                                <td style="text-align:right;" class="mod-subtitle">{{ $s['off'] + $s['cuti'] + $s['sakit'] }}</td>
                                <td style="text-align:right;">{{ $s['linked_dr'] }}</td>
                                <td style="text-align:right;{{ $s['mismatch'] > 0 ? 'color:#ef4444;font-weight:800;' : 'opacity:.4;' }}">{{ $s['mismatch'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="10"><div class="mod-empty"><div class="mod-empty-title">No weekly data available</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 3: MONTHLY MATRIX --}}
    @if($tab === 'monthly' && $monthly)
        <div class="ros-kpis">
            <div class="ros-kpi ros-kpi-hero">
                <div class="ros-kpi-t">Total Working Man-Days</div>
                <div class="ros-kpi-v">{{ number_format($monthly['kpis']['working']) }}</div>
                <div class="ros-kpi-s">Average {{ $monthly['kpis']['avg_working_per_day'] }} MP/day</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">Period {{ $monthly['month'] }}</div>
                <div class="ros-kpi-v">{{ count($monthly['rows']) }} MP</div>
                <div class="ros-kpi-s">{{ $monthly['kpis']['days_count'] }} calendar days</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">Training (TR / TRN / P00)</div>
                <div class="ros-kpi-v">{{ number_format($monthly['kpis']['training']) }}</div>
                <div class="ros-kpi-s">total training days</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">Official Travel (SPD)</div>
                <div class="ros-kpi-v">{{ number_format($monthly['kpis']['spd']) }}</div>
                <div class="ros-kpi-s">total SPD days</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">Assessment (ASM)</div>
                <div class="ros-kpi-v">{{ number_format($monthly['kpis']['assessment']) }}</div>
                <div class="ros-kpi-s">total assessment days</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">Monthly Mismatch</div>
                <div class="ros-kpi-v" style="color:{{ $monthly['kpis']['mismatch'] > 0 ? '#ef4444' : 'inherit' }};">{{ number_format($monthly['kpis']['mismatch']) }}</div>
                <div class="ros-kpi-s">DR activity on non-working days</div>
            </div>
        </div>

        {{-- AIEC CGK AOC Recap Card (Monthly) --}}
        @if(! empty($monthly['aiec_cgk_aoc_summary']['has_data']))
            <div class="mod-card">
                <div class="mod-toolbar" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;">
                    <div>
                        <strong>Rekap MP AIEC CGK per AOC — {{ $monthly['month'] }} (JT · ID · IU · DCE)</strong>
                        <div class="mod-subtitle">Klik chip AOC untuk memfilter matriks bulanan.</div>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:.35rem;align-items:center;">
                        @foreach($monthly['aiec_cgk_aoc_summary']['rows'] as $ar)
                            <button
                                type="button"
                                wire:click="setAocFilter('{{ $ar['aoc'] }}')"
                                class="ros-btn {{ strtoupper($aoc) === $ar['aoc'] ? 'ros-btn-primary' : '' }}"
                                style="padding:.22rem .6rem;font-size:.74rem;"
                            >
                                {{ $ar['label'] }}: {{ $ar['headcount'] }} MP ({{ $ar['working'] }} md)
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="mod-table-wrap">
                    <table class="mod-table">
                        <thead>
                            <tr>
                                <th>AOC</th>
                                <th style="text-align:right;">HEADCOUNT</th>
                                <th style="text-align:right;">WORKING MAN-DAYS</th>
                                <th style="text-align:right;">MORNING</th>
                                <th style="text-align:right;">AFTERNOON</th>
                                <th style="text-align:right;">NIGHT</th>
                                <th style="text-align:right;">TR</th>
                                <th style="text-align:right;">SPD</th>
                                <th style="text-align:right;">ASM</th>
                                <th style="text-align:right;">OFF/C/S</th>
                                <th style="text-align:right;">DR ACTIVE</th>
                                <th style="text-align:right;">MISMATCH</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($monthly['aiec_cgk_aoc_summary']['rows'] as $ar)
                                <tr wire:key="monthly-aoc-{{ $ar['aoc'] }}">
                                    <td><strong>{{ $ar['label'] }}</strong></td>
                                    <td style="text-align:right;">{{ $ar['headcount'] }}</td>
                                    <td style="text-align:right;font-weight:700;">{{ $ar['working'] }}</td>
                                    <td style="text-align:right;">{{ $ar['pagi'] }}</td>
                                    <td style="text-align:right;">{{ $ar['siang'] }}</td>
                                    <td style="text-align:right;">{{ $ar['malam'] }}</td>
                                    <td style="text-align:right;">{{ $ar['training'] }}</td>
                                    <td style="text-align:right;">{{ $ar['spd'] }}</td>
                                    <td style="text-align:right;">{{ $ar['assessment'] }}</td>
                                    <td style="text-align:right;">{{ $ar['off'] + $ar['cuti'] + $ar['sakit'] }}</td>
                                    <td style="text-align:right;">{{ $ar['dr_active'] }}</td>
                                    <td style="text-align:right;">{{ $ar['mismatch'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- Ringkasan Bulanan Manpower: Atasan Langsung & Station --}}
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(28rem,1fr));gap:1rem;">
            {{-- Tabel 1: Per Atasan Langsung --}}
            <div class="mod-card mod-card-accent-purple">
                <div class="mod-toolbar">
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;width:100%;">
                        <div>
                            <strong>Monthly Manpower &amp; Kehadiran by Atasan Langsung ({{ $monthly['month'] }})</strong>
                            <div class="mod-subtitle">Summary agregat per Atasan Langsung (Under {nama}): MP, Work man-days, dan ketidakhadiran tim.</div>
                        </div>
                        <span class="mod-badge mod-badge-neutral">{{ count($monthly['supervisor_breakdown'] ?? []) }} Atasan</span>
                    </div>
                </div>
                <div class="mod-table-wrap" style="max-height:22rem;">
                    <table class="mod-table">
                        <thead>
                            <tr>
                                <th>ATASAN LANGSUNG</th>
                                <th style="text-align:right;">TOTAL MP</th>
                                <th style="text-align:right;">WORK — DAYS</th>
                                <th style="text-align:right;">TR</th>
                                <th style="text-align:right;">SPD</th>
                                <th style="text-align:right;">ASM</th>
                                <th style="text-align:right;">CUTI</th>
                                <th style="text-align:right;">SAKIT</th>
                                <th style="text-align:right;">OFF</th>
                                <th style="text-align:right;">TIDAK HADIR</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $totSpvMp = 0; $totSpvWork = 0; $totSpvTr = 0; $totSpvSpd = 0; $totSpvAsm = 0;
                                $totSpvCuti = 0; $totSpvSakit = 0; $totSpvOff = 0; $totSpvTh = 0;
                            @endphp
                            @forelse($monthly['supervisor_breakdown'] ?? [] as $sp)
                                @php
                                    $totSpvMp += $sp['employees_count'];
                                    $totSpvWork += $sp['working'];
                                    $totSpvTr += $sp['training'];
                                    $totSpvSpd += $sp['spd'];
                                    $totSpvAsm += $sp['assessment'];
                                    $totSpvCuti += $sp['cuti'];
                                    $totSpvSakit += $sp['sakit'];
                                    $totSpvOff += $sp['off'];
                                    $totSpvTh += $sp['tidak_hadir'];
                                    $spvName = $sp['supervisor'] === 'TANPA ATASAN' ? 'Tanpa Atasan' : 'Under ' . ucwords(strtolower($sp['supervisor']));
                                @endphp
                                <tr wire:key="spv-m-{{ md5($sp['supervisor']) }}">
                                    <td>
                                        <div style="font-weight:700;color:var(--cbm-text);">{{ $spvName }}</div>
                                        <div style="font-size:.66rem;color:var(--cbm-text-muted);">{{ $sp['supervisor'] }}</div>
                                    </td>
                                    <td style="text-align:right;font-weight:700;">{{ $sp['employees_count'] }}</td>
                                    <td style="text-align:right;font-weight:700;color:#10b981;">{{ number_format($sp['working']) }}</td>
                                    <td style="text-align:right;">{{ $sp['training'] ?: '-' }}</td>
                                    <td style="text-align:right;">{{ $sp['spd'] ?: '-' }}</td>
                                    <td style="text-align:right;">{{ $sp['assessment'] ?: '-' }}</td>
                                    <td style="text-align:right;color:#f59e0b;">{{ $sp['cuti'] ?: '-' }}</td>
                                    <td style="text-align:right;color:#ef4444;">{{ $sp['sakit'] ?: '-' }}</td>
                                    <td style="text-align:right;color:var(--cbm-text-muted);">{{ number_format($sp['off']) }}</td>
                                    <td style="text-align:right;font-weight:700;{{ $sp['tidak_hadir'] > 0 ? 'color:#ef4444;' : 'color:var(--cbm-text-muted);' }}">
                                        {{ number_format($sp['tidak_hadir']) }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="10"><div class="mod-empty"><div class="mod-empty-title">Tidak ada data Atasan Langsung</div></div></td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr style="font-weight:800;background:var(--cbm-nav-hover);border-top:2px solid var(--cbm-divider);">
                                <td>TOTAL SUMMARY</td>
                                <td style="text-align:right;">{{ number_format($totSpvMp) }}</td>
                                <td style="text-align:right;color:#10b981;">{{ number_format($totSpvWork) }}</td>
                                <td style="text-align:right;">{{ number_format($totSpvTr) }}</td>
                                <td style="text-align:right;">{{ number_format($totSpvSpd) }}</td>
                                <td style="text-align:right;">{{ number_format($totSpvAsm) }}</td>
                                <td style="text-align:right;color:#f59e0b;">{{ number_format($totSpvCuti) }}</td>
                                <td style="text-align:right;color:#ef4444;">{{ number_format($totSpvSakit) }}</td>
                                <td style="text-align:right;color:var(--cbm-text-muted);">{{ number_format($totSpvOff) }}</td>
                                <td style="text-align:right;color:#ef4444;">{{ number_format($totSpvTh) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Tabel 2: Per Station --}}
            <div class="mod-card mod-card-accent-blue">
                <div class="mod-toolbar">
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;width:100%;">
                        <div>
                            <strong>Monthly Manpower &amp; Kehadiran by Station ({{ $monthly['month'] }})</strong>
                            <div class="mod-subtitle">Summary agregat per Station (STA): MP, Work man-days, dan ketidakhadiran tim.</div>
                        </div>
                        <span class="mod-badge mod-badge-neutral">{{ count($monthly['station_breakdown'] ?? []) }} Station</span>
                    </div>
                </div>
                <div class="mod-table-wrap" style="max-height:22rem;">
                    <table class="mod-table">
                        <thead>
                            <tr>
                                <th>STATION</th>
                                <th style="text-align:right;">TOTAL MP</th>
                                <th style="text-align:right;">WORK — DAYS</th>
                                <th style="text-align:right;">TR</th>
                                <th style="text-align:right;">SPD</th>
                                <th style="text-align:right;">ASM</th>
                                <th style="text-align:right;">CUTI</th>
                                <th style="text-align:right;">SAKIT</th>
                                <th style="text-align:right;">OFF</th>
                                <th style="text-align:right;">TIDAK HADIR</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $totStaMp = 0; $totStaWork = 0; $totStaTr = 0; $totStaSpd = 0; $totStaAsm = 0;
                                $totStaCuti = 0; $totStaSakit = 0; $totStaOff = 0; $totStaTh = 0;
                            @endphp
                            @forelse($monthly['station_breakdown'] ?? [] as $st)
                                @php
                                    $totStaMp += $st['employees_count'];
                                    $totStaWork += $st['working'];
                                    $totStaTr += $st['training'];
                                    $totStaSpd += $st['spd'];
                                    $totStaAsm += $st['assessment'];
                                    $totStaCuti += $st['cuti'];
                                    $totStaSakit += $st['sakit'];
                                    $totStaOff += $st['off'];
                                    $totStaTh += $st['tidak_hadir'];
                                @endphp
                                <tr wire:key="sta-m-{{ md5($st['station']) }}">
                                    <td>
                                        <span class="mod-badge mod-badge-primary" style="font-weight:800;font-size:.76rem;">{{ $st['station'] }}</span>
                                    </td>
                                    <td style="text-align:right;font-weight:700;">{{ $st['employees_count'] }}</td>
                                    <td style="text-align:right;font-weight:700;color:#10b981;">{{ number_format($st['working']) }}</td>
                                    <td style="text-align:right;">{{ $st['training'] ?: '-' }}</td>
                                    <td style="text-align:right;">{{ $st['spd'] ?: '-' }}</td>
                                    <td style="text-align:right;">{{ $st['assessment'] ?: '-' }}</td>
                                    <td style="text-align:right;color:#f59e0b;">{{ $st['cuti'] ?: '-' }}</td>
                                    <td style="text-align:right;color:#ef4444;">{{ $st['sakit'] ?: '-' }}</td>
                                    <td style="text-align:right;color:var(--cbm-text-muted);">{{ number_format($st['off']) }}</td>
                                    <td style="text-align:right;font-weight:700;{{ $st['tidak_hadir'] > 0 ? 'color:#ef4444;' : 'color:var(--cbm-text-muted);' }}">
                                        {{ number_format($st['tidak_hadir']) }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="10"><div class="mod-empty"><div class="mod-empty-title">Tidak ada data Station</div></div></td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr style="font-weight:800;background:var(--cbm-nav-hover);border-top:2px solid var(--cbm-divider);">
                                <td>TOTAL SUMMARY</td>
                                <td style="text-align:right;">{{ number_format($totStaMp) }}</td>
                                <td style="text-align:right;color:#10b981;">{{ number_format($totStaWork) }}</td>
                                <td style="text-align:right;">{{ number_format($totStaTr) }}</td>
                                <td style="text-align:right;">{{ number_format($totStaSpd) }}</td>
                                <td style="text-align:right;">{{ number_format($totStaAsm) }}</td>
                                <td style="text-align:right;color:#f59e0b;">{{ number_format($totStaCuti) }}</td>
                                <td style="text-align:right;color:#ef4444;">{{ number_format($totStaSakit) }}</td>
                                <td style="text-align:right;color:var(--cbm-text-muted);">{{ number_format($totStaOff) }}</td>
                                <td style="text-align:right;color:#ef4444;">{{ number_format($totStaTh) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="mod-card mod-card-accent-blue">
            <div class="mod-toolbar">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.65rem;width:100%;">
                    <div>
                        <strong style="letter-spacing:.01em;">ROSTER KERJA {{ $monthly['month_label_id'] ?? strtoupper($monthly['month']) }} - CLUSTER CABIN MAINTENANCE</strong>
                        <span class="mod-subtitle" style="display:block;margin-top:.15rem;">
                            @if($canManage) Klik sel untuk edit jadwal shift, TR, SPD, ASM, OFF, Cuti, Sakit. @endif
                            Tanda merah (!) = Catatan mismatch Daily Report.
                        </span>
                    </div>
                    <div class="ros-group" role="group" aria-label="Tampilan Kolom">
                        <span class="mod-subtitle" style="font-weight:700;">Tampilan:</span>
                        <button type="button" wire:click="setMatrixViewMode('dual')" class="ros-btn {{ $matrixViewMode === 'dual' ? 'ros-btn-primary' : '' }}" style="padding:.22rem .65rem;font-size:.74rem;">
                            Dual (R & Kehadiran)
                        </button>
                        <button type="button" wire:click="setMatrixViewMode('roster')" class="ros-btn {{ $matrixViewMode === 'roster' ? 'ros-btn-primary' : '' }}" style="padding:.22rem .65rem;font-size:.74rem;">
                            Roster Shift — R
                        </button>
                        <button type="button" wire:click="setMatrixViewMode('kehadiran')" class="ros-btn {{ $matrixViewMode === 'kehadiran' ? 'ros-btn-primary' : '' }}" style="padding:.22rem .65rem;font-size:.74rem;">
                            Kehadiran — H
                        </button>
                        <button type="button" wire:click="exportMonthlyDual" class="ros-btn" style="padding:.22rem .65rem;font-size:.74rem;background:#107c41;color:#fff;border-color:#107c41;" title="Export Excel Format Dual (R.1 & 1, R.2 & 2...)">
                            Export Dual — Excel
                        </button>
                    </div>
                </div>
            </div>
            @php
                $matrixTotalCols = 7 + ($matrixViewMode === 'dual' ? count($monthly['days']) * 2 : count($monthly['days'])) + 9;
            @endphp
            <div class="ros-monthly-scroll" tabindex="0" role="region" aria-label="Monthly roster matrix table">
                <table class="mod-table mod-table-nosticky" style="font-size:.76rem;">
                    <thead>
                        {{-- Row 1: Indonesian Weekday Strip (matches DESEMBER 2026 Row 3: SEL, RAB, KAM, JUM, SAB, MIN, SEN) --}}
                        <tr class="ros-th-row-1">
                            <th class="ros-sticky-col ros-th-day-blank" aria-hidden="true"></th>
                            <th class="ros-sticky-col-2 ros-th-day-blank" aria-hidden="true"></th>
                            <th colspan="5" class="ros-th-day-blank" aria-hidden="true"></th>
                            @foreach($monthly['days'] as $d)
                                @php $dayLabelId = $d['weekday_id'] ?? strtoupper($d['weekday']); @endphp
                                @if($matrixViewMode === 'dual')
                                    <th class="ros-th-day {{ $d['is_weekend'] ? 'ros-th-day-weekend' : '' }}">{{ $dayLabelId }}</th>
                                    <th class="ros-th-day {{ $d['is_weekend'] ? 'ros-th-day-weekend' : '' }}">{{ $dayLabelId }}</th>
                                @else
                                    <th class="ros-th-day {{ $d['is_weekend'] ? 'ros-th-day-weekend' : '' }}">{{ $dayLabelId }}</th>
                                @endif
                            @endforeach
                            <th colspan="9" class="ros-th-day-blank" aria-hidden="true"></th>
                        </tr>
                        {{-- Row 2: Main Header Bar (matches DESEMBER 2026 Row 4: No, Nama, No. Id, Sta, Jabatan, Under, R.1, 1, ...) --}}
                        <tr class="ros-th-row-2">
                            <th class="ros-sticky-col" style="text-align:center;">No</th>
                            <th class="ros-sticky-col-2" style="text-align:center;">Nama</th>
                            <th style="text-align:center;">No. Id</th>
                            <th style="text-align:center;">Sta</th>
                            <th style="text-align:center;">AOC</th>
                            <th style="text-align:center;">Jabatan</th>
                            <th style="text-align:center;">Under</th>
                            @foreach($monthly['days'] as $d)
                                @if($matrixViewMode === 'dual')
                                    <th class="ros-th-sub {{ $d['is_weekend'] ? 'ros-th-weekend' : '' }}" title="Roster Shift Tanggal {{ $d['day'] }}">R.{{ $d['day'] }}</th>
                                    <th class="ros-th-sub {{ $d['is_weekend'] ? 'ros-th-weekend' : '' }}" title="Kehadiran Tanggal {{ $d['day'] }}">{{ $d['day'] }}</th>
                                @elseif($matrixViewMode === 'kehadiran')
                                    <th class="ros-th-sub {{ $d['is_weekend'] ? 'ros-th-weekend' : '' }}" title="Kehadiran Tanggal {{ $d['day'] }}">{{ $d['day'] }}</th>
                                @else
                                    <th class="ros-th-sub {{ $d['is_weekend'] ? 'ros-th-weekend' : '' }}" title="Roster Shift Tanggal {{ $d['day'] }}">R.{{ $d['day'] }}</th>
                                @endif
                            @endforeach
                            <th style="text-align:right;">WORK</th>
                            <th style="text-align:right;">TR</th>
                            <th style="text-align:right;">SPD</th>
                            <th style="text-align:right;">ASM</th>
                            <th style="text-align:right;">OFF/C/S</th>
                            <th style="text-align:right;">CBM</th>
                            <th style="text-align:right;">PAINT</th>
                            <th style="text-align:right;">AIEC</th>
                            <th style="text-align:right;">MISM</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($monthly['rows'] as $row)
                            @php
                                $underName = (string) ($row['supervisor'] ?? '');
                                $underDisplay = $underName !== '' && $underName !== 'TANPA ATASAN' ? $underName : '-';
                            @endphp
                            <tr wire:key="mx-{{ $row['station'] }}-{{ $row['employee_id'] }}">
                                <td class="ros-sticky-col" style="text-align:center;">{{ $loop->iteration }}</td>
                                <td class="ros-sticky-col-2">
                                    <div style="font-weight:700;">{{ $row['employee_name'] }}</div>
                                </td>
                                <td style="text-align:center;white-space:nowrap;"><code>{{ $row['employee_id'] }}</code></td>
                                <td style="text-align:center;white-space:nowrap;"><strong>{{ $row['station'] }}</strong></td>
                                <td style="text-align:center;white-space:nowrap;">
                                    @if(! empty($row['aoc']))
                                        <span class="mod-badge mod-badge-neutral">{{ $row['aoc'] }}</span>
                                    @else
                                        <span class="mod-subtitle">-</span>
                                    @endif
                                </td>
                                <td class="mod-subtitle">{{ $row['position'] }}</td>
                                <td style="white-space:nowrap;">{{ $underDisplay }}</td>
                                @foreach($monthly['days'] as $d)
                                    @php
                                        $cell = $row['cells'][$d['date']] ?? null;
                                        $cat = $cell ? $cell['category'] : 'OFF';
                                        $code = $cell ? $cell['code'] : '·';
                                        $attCode = $cell['att_code'] ?? null;
                                        $attNotes = $cell['att_notes'] ?? null;
                                        $cls = $cell ? ($cell['shift'] ? 'ros-cat-'.$cell['shift'] : 'ros-cat-'.$cell['category']) : '';
                                        $wkCellCls = $d['is_weekend'] ? 'ros-cell-weekend' : '';
                                    @endphp
                                    @if($matrixViewMode === 'dual')
                                        {{-- Column 1: R.{d} (Roster Shift Code) --}}
                                        <td class="ros-cell-r {{ $wkCellCls }}">
                                            @if($canManage)
                                                <button type="button"
                                                    wire:click="openEditCell('{{ $row['employee_id'] }}', '{{ $row['station'] }}', '{{ $d['date'] }}', '{{ $code ?? 'OFF' }}')"
                                                    class="ros-matrix-cell {{ $cls }} {{ $cell && $cell['mismatch'] ? 'ros-cell-mismatch' : '' }}"
                                                    title="{{ $code }}{{ !empty($cell['notes']) ? ' ('.$cell['notes'].')' : '' }}">
                                                    {{ $code }}@if($cell && $cell['mismatch'])<span style="color:#ef4444;">!</span>@endif
                                                </button>
                                            @else
                                                <span class="ros-badge {{ $cls }}" style="font-size:.68rem;padding:.1rem .3rem;">{{ $code }}</span>
                                            @endif
                                        </td>
                                        {{-- Column 2: {d} (Kehadiran Status) --}}
                                        <td class="ros-cell-h {{ $wkCellCls }}">
                                            @if(!empty($attCode))
                                                <span class="ros-h-badge ros-h-{{ strtolower($attCode) }}" title="{{ $attCode }}{{ !empty($attNotes) ? ' ('.$attNotes.')' : '' }}">
                                                    {{ $attCode }}
                                                </span>
                                            @else
                                                <span class="ros-h-none">-</span>
                                            @endif
                                        </td>
                                    @elseif($matrixViewMode === 'kehadiran')
                                        <td class="ros-cell-single {{ $wkCellCls }}">
                                            @if(!empty($attCode))
                                                <span class="ros-h-badge ros-h-{{ strtolower($attCode) }}">{{ $attCode }}</span>
                                            @else
                                                <span class="ros-h-none">-</span>
                                            @endif
                                        </td>
                                    @else
                                        <td class="ros-cell-single {{ $wkCellCls }}">
                                            @if($canManage)
                                                <button type="button"
                                                    wire:click="openEditCell('{{ $row['employee_id'] }}', '{{ $row['station'] }}', '{{ $d['date'] }}', '{{ $code ?? 'OFF' }}')"
                                                    class="ros-matrix-cell {{ $cls }} {{ $cell && $cell['mismatch'] ? 'ros-cell-mismatch' : '' }}"
                                                    title="{{ $code }}">
                                                    {{ $code }}@if($cell && $cell['mismatch'])<span style="color:#ef4444;">!</span>@endif
                                                </button>
                                            @else
                                                <span class="ros-badge {{ $cls }}">{{ $code }}</span>
                                            @endif
                                        </td>
                                    @endif
                                @endforeach
                                <td style="text-align:right;"><strong>{{ $row['counts']['WORKING'] }}</strong></td>
                                <td style="text-align:right;">{{ $row['counts']['TRAINING'] }}</td>
                                <td style="text-align:right;">{{ $row['counts']['SPD'] }}</td>
                                <td style="text-align:right;">{{ $row['counts']['ASSESSMENT'] }}</td>
                                <td style="text-align:right;" class="mod-subtitle">{{ $row['counts']['OFF'] + $row['counts']['CUTI'] + $row['counts']['SAKIT'] }}</td>
                                <td style="text-align:right;">{{ $row['dr']['cbm_jobs'] }}</td>
                                <td style="text-align:right;">{{ $row['dr']['painting_jobs'] }}</td>
                                <td style="text-align:right;">{{ $row['dr']['aiec_jobs'] }}</td>
                                <td style="text-align:right;{{ $row['dr']['mismatch_days'] > 0 ? 'color:#ef4444;font-weight:800;' : 'opacity:.4;' }}">{{ $row['dr']['mismatch_days'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $matrixTotalCols }}"><div class="mod-empty"><div class="mod-empty-title">No roster entries found for this month</div></div></td></tr>
                        @endforelse
                    </tbody>
                    @if(count($monthly['rows']) > 0)
                        <tfoot>
                            <tr style="font-weight:700;">
                                <td class="ros-sticky-col" style="text-align:center;">Σ</td>
                                <td class="ros-sticky-col-2">TOTAL WORKING MP ({{ count($monthly['rows']) }} MP)</td>
                                <td colspan="5"></td>
                                @foreach($monthly['days'] as $d)
                                    @php $t = $monthly['daily_totals'][$d['date']] ?? ['working' => 0]; @endphp
                                    @if($matrixViewMode === 'dual')
                                        <td class="{{ $d['is_weekend'] ? 'ros-cell-weekend' : '' }}" style="text-align:center;font-size:.7rem;border-left:1px solid var(--cbm-card-border);" title="Total Shift R.{{ $d['day'] }}">{{ $t['working'] }}</td>
                                        <td class="{{ $d['is_weekend'] ? 'ros-cell-weekend' : '' }}" style="text-align:center;font-size:.7rem;color:#10b981;" title="Total Hadir Tgl {{ $d['day'] }}">{{ $monthly['att_daily_counts'][$d['date']]['H'] ?? '-' }}</td>
                                    @else
                                        <td class="{{ $d['is_weekend'] ? 'ros-cell-weekend' : '' }}" style="text-align:center;">{{ $matrixViewMode === 'kehadiran' ? ($monthly['att_daily_counts'][$d['date']]['H'] ?? '-') : $t['working'] }}</td>
                                    @endif
                                @endforeach
                                <td colspan="9"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.65rem;padding:.65rem 1rem;border-top:1px solid var(--cbm-divider);font-size:.78rem;">
                <div class="ros-group">
                    <span class="mod-subtitle">
                        Menampilkan seluruh <strong>{{ number_format(count($monthly['rows'])) }}</strong> karyawan (Scroll vertikal &amp; horizontal aktif).
                    </span>
                </div>
                <div class="ros-group" style="font-size:.74rem;gap:.65rem;">
                    <span style="display:inline-flex;align-items:center;gap:.3rem;"><span class="ros-h-badge ros-h-h">H</span> Hadir</span>
                    <span style="display:inline-flex;align-items:center;gap:.3rem;"><span class="ros-h-badge ros-h-s">S</span> Sakit</span>
                    <span style="display:inline-flex;align-items:center;gap:.3rem;"><span class="ros-h-badge ros-h-c">C</span> Cuti</span>
                    <span style="display:inline-flex;align-items:center;gap:.3rem;"><span class="ros-h-badge ros-h-a">A</span> Alpa</span>
                    <span style="display:inline-flex;align-items:center;gap:.3rem;"><span class="ros-h-badge ros-h-tr">TR</span> Training</span>
                    <span style="display:inline-flex;align-items:center;gap:.3rem;"><span class="ros-h-badge ros-h-spd">SPD</span> Dinas</span>
                    <span style="display:inline-flex;align-items:center;gap:.3rem;"><span class="ros-h-badge ros-h-asm">ASM</span> Assessment</span>
                    <span style="display:inline-flex;align-items:center;gap:.3rem;"><span class="ros-h-badge ros-h-off">OFF</span> Libur</span>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 4: DAILY REPORT LINKAGE (CBM / PAINTING / AIEC) --}}
    @if($tab === 'daily_report' && $drView)
        <div class="ros-toolbar" style="padding:.6rem .9rem;">
            <div class="ros-group">
                <strong style="font-size:.82rem;">Linkage Range:</strong>
                <button type="button" wire:click="setDrScope('date')" class="ros-btn {{ $drScope === 'date' ? 'ros-btn-primary' : '' }}">Daily ({{ $date }})</button>
                <button type="button" wire:click="setDrScope('week')" class="ros-btn {{ $drScope === 'week' ? 'ros-btn-primary' : '' }}">Weekly</button>
                <button type="button" wire:click="setDrScope('month')" class="ros-btn {{ $drScope === 'month' ? 'ros-btn-primary' : '' }}">Monthly ({{ $month }})</button>
            </div>
            <div class="mod-subtitle">Active period: {{ $drView['from'] }} to {{ $drView['to'] }} · Matched by Employee ID &amp; Name</div>
        </div>

        <div class="ros-kpis">
            <div class="ros-kpi ros-kpi-hero">
                <div class="ros-kpi-t">DR Linked MP</div>
                <div class="ros-kpi-v">{{ number_format($drView['stats']['matched_people']) }}</div>
                <div class="ros-kpi-s">matched via ID / Name</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">CBM Jobs</div>
                <div class="ros-kpi-v">{{ number_format($drView['stats']['cbm_rows']) }}</div>
                <div class="ros-kpi-s">WO / DMI / NSRDI / CML</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">Painting Jobs</div>
                <div class="ros-kpi-v">{{ number_format($drView['stats']['painting_rows']) }}</div>
                <div class="ros-kpi-s">NSRDI / PPO Painting</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">AIEC Jobs</div>
                <div class="ros-kpi-v">{{ number_format($drView['stats']['aiec_rows']) }}</div>
                <div class="ros-kpi-s">Aircraft Cleaning / AIEC</div>
            </div>
            <div class="ros-kpi">
                <div class="ros-kpi-t">Unmatched DR Crew</div>
                <div class="ros-kpi-v">{{ number_format($drView['stats']['unmatched_refs']) }}</div>
                <div class="ros-kpi-s">DR crew missing from Roster</div>
            </div>
        </div>

        <div class="mod-card mod-card-accent-blue">
            <div class="mod-toolbar"><strong>Roster vs Daily Report Synchronization by Employee ({{ count($drView['rows']) }})</strong></div>
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>NAME</th>
                            <th>DIVISION</th>
                            <th>STATION</th>
                            <th>TEAM</th>
                            <th style="text-align:right;">WORK</th>
                            <th style="text-align:right;">TR</th>
                            <th style="text-align:right;">SPD</th>
                            <th style="text-align:right;">ASM</th>
                            <th style="text-align:right;">OFF/C/S</th>
                            <th style="text-align:right;">DR CBM</th>
                            <th style="text-align:right;">DR PAINT</th>
                            <th style="text-align:right;">DR AIEC</th>
                            <th style="text-align:right;">MAN HOUR</th>
                            <th style="text-align:right;">MISMATCH</th>
                            <th style="text-align:right;">DETAILS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($drPg['items'] ?? $drView['rows']) as $r)
                            <tr wire:key="dr-row-{{ $r['employee_id'] }}">
                                <td><code>{{ $r['employee_id'] }}</code></td>
                                <td><div class="mod-aircraft-name">{{ $r['employee_name'] }}</div></td>
                                <td>{{ $r['division'] ?? '-' }}</td>
                                <td><strong>{{ $r['station'] }}</strong></td>
                                <td>{{ $r['team'] }}</td>
                                <td style="text-align:right;"><strong>{{ $r['working_days'] }}</strong></td>
                                <td style="text-align:right;">{{ $r['training_days'] }}</td>
                                <td style="text-align:right;">{{ $r['spd_days'] }}</td>
                                <td style="text-align:right;">{{ $r['assessment_days'] }}</td>
                                <td style="text-align:right;" class="mod-subtitle">{{ $r['off_leave_days'] }}</td>
                                <td style="text-align:right;"><strong>{{ $r['cbm_jobs'] }}</strong></td>
                                <td style="text-align:right;"><strong>{{ $r['painting_jobs'] }}</strong></td>
                                <td style="text-align:right;"><strong>{{ $r['aiec_jobs'] }}</strong></td>
                                <td style="text-align:right;">{{ number_format($r['total_hours'], 1) }}</td>
                                <td style="text-align:right;">
                                    @if($r['mismatch_days'] > 0)
                                        <span class="ros-badge ros-cat-MISMATCH">{{ $r['mismatch_days'] }} d</span>
                                    @else
                                        <span class="mod-subtitle">0</span>
                                    @endif
                                </td>
                                <td style="text-align:right;">
                                    @if(($r['cbm_jobs'] + $r['painting_jobs'] + $r['aiec_jobs']) > 0)
                                        <button type="button" wire:click="openDrDetail('{{ $r['employee_id'] }}', @js($r['employee_name']), '{{ $drView['from'] }}', '{{ $drView['to'] }}')" class="ros-btn" style="padding:.22rem .55rem;font-size:.74rem;">
                                            View Jobs
                                        </button>
                                    @else
                                        <span class="mod-subtitle">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="16"><div class="mod-empty"><div class="mod-empty-title">No records found in this date range</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(!empty($drPg['meta']['total']))
                @php $drMeta = $drPg['meta']; @endphp
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.65rem;padding:.55rem 1rem;border-top:1px solid var(--cbm-divider);font-size:.78rem;">
                    <span class="mod-subtitle">Menampilkan <strong>{{ number_format($drMeta['to']) }}</strong> dari <strong>{{ number_format($drMeta['total']) }}</strong> data</span>
                </div>
                @if(!empty($drMeta['has_more']))
                    <div
                        class="cbm-scroll-sentinel"
                        data-cbm-scroll-sentinel
                        data-scroll-method="setDrPage"
                        data-scroll-arg="{{ $drMeta['page'] + 1 }}"
                        data-loaded="{{ $drMeta['to'] }}"
                        data-total="{{ $drMeta['total'] }}"
                        wire:key="cbm-scroll-dr-{{ $drMeta['to'] }}-{{ $drMeta['total'] }}"
                    >
                        <span class="cbm-scroll-status">Scroll ke bawah untuk memuat data berikutnya</span>
                        <span class="cbm-scroll-loading" aria-live="polite">
                            <span class="cbm-scroll-spinner" aria-hidden="true"></span>
                            Memuat data lainnya...
                        </span>
                        <button type="button" class="cbm-scroll-btn" onclick="window.cbmTriggerScrollLoad(this)">Muat data lainnya</button>
                    </div>
                @endif
            @endif
        </div>

        @if(!empty($drView['unmatched']))
            <div class="mod-card">
                <div class="mod-toolbar">
                    <strong>Unmatched Daily Report Crew (Sample {{ count($drView['unmatched']) }})</strong>
                    <span class="mod-subtitle">Check whether employee ID or name spelling differs from the monthly Roster.</span>
                </div>
                <div class="mod-table-wrap" style="padding-bottom: 8px;">
                    <table class="mod-table">
                        <thead>
                            <tr><th>REF ID / NAME</th><th>DATE</th><th>STATION</th><th>MODULE</th><th>DOCUMENT</th></tr>
                        </thead>
                        <tbody>
                            @foreach(array_slice($drView['unmatched'], 0, 50) as $u)
                                <tr>
                                    <td><code>{{ $u['ref'] }}</code></td>
                                    <td>{{ $u['date'] }}</td>
                                    <td>{{ $u['station'] ?: '-' }}</td>
                                    <td><span class="ros-badge ros-cat-OFF">{{ $u['module'] }}</span></td>
                                    <td>{{ $u['doc_no'] ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

    {{-- MODAL: EDIT SINGLE CELL --}}
    @if($showEditModal)
        <div class="ros-modal-backdrop" wire:click.self="$set('showEditModal', false)">
            <div class="ros-modal">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
                    <div>
                        <h3 style="margin:0;font-size:1.05rem;font-weight:800;">Edit Roster Schedule</h3>
                        <div class="mod-subtitle">{{ $editEmployeeName }} ({{ $editEmployeeId }}) · {{ $editStation }} · {{ $editDate }}</div>
                    </div>
                    <button type="button" wire:click="$set('showEditModal', false)" class="ros-btn">&times;</button>
                </div>

                <form wire:submit="saveCellEdit">
                    <div style="font-size:.76rem;font-weight:700;color:var(--cbm-text-muted);">NON-WORKING STATUS QUICK PICKS (EXCLUDED FROM WORKING MP):</div>
                    <div class="ros-pill-grid">
                        @foreach($codeOptions['non_working'] as $opt)
                            <button type="button" wire:click="pickEditCode('{{ $opt['code'] }}')" class="ros-pill-pick {{ strtoupper($editShiftCode) === $opt['code'] ? 'active' : '' }}">
                                {{ $opt['code'] }} · {{ $opt['label'] }}
                            </button>
                        @endforeach
                    </div>

                    <div style="font-size:.76rem;font-weight:700;color:var(--cbm-text-muted);">ACTIVE SHIFT QUICK PICKS:</div>
                    <div class="ros-pill-grid">
                        @foreach(['P40' => 'MORNING 08-17', 'P33' => 'MORNING 07-19', 'S10' => 'AFTERNOON 12-21', 'M11' => 'NIGHT 19-07', 'M21' => 'NIGHT 20-08'] as $wkCode => $wkLbl)
                            <button type="button" wire:click="pickEditCode('{{ $wkCode }}')" class="ros-pill-pick {{ strtoupper($editShiftCode) === $wkCode ? 'active' : '' }}">
                                {{ $wkCode }} ({{ $wkLbl }})
                            </button>
                        @endforeach
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;margin-bottom:.75rem;">
                        <div>
                            <label class="cbm-form-label">Shift / Status Code</label>
                            <input type="text" wire:model="editShiftCode" class="cbm-form-input" list="roster-shift-codes-list" required>
                            @error('editShiftCode') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="cbm-form-label">Notes — optional</label>
                            <input type="text" wire:model="editNotes" class="cbm-form-input" placeholder="e.g. Human Factor Training / SPD to SUB">
                            @error('editNotes') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div style="display:flex;justify-content:flex-end;gap:.5rem;margin-top:.75rem;">
                        <button type="button" wire:click="$set('showEditModal', false)" class="ros-btn">Cancel</button>
                        <button type="submit" class="ros-btn ros-btn-primary">Save Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL: BULK DATE RANGE UPDATE --}}
    @if($showBulkModal)
        <div class="ros-modal-backdrop" wire:click.self="$set('showBulkModal', false)">
            <div class="ros-modal">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
                    <div>
                        <h3 style="margin:0;font-size:1.05rem;font-weight:800;">Bulk Schedule / Date Range Update</h3>
                        <div class="mod-subtitle">Apply Training, SPD, Assessment, Leave, Sick Leave, or shift changes across a date range.</div>
                    </div>
                    <button type="button" wire:click="$set('showBulkModal', false)" class="ros-btn">&times;</button>
                </div>

                <form wire:submit="saveBulkEdit" style="display:flex;flex-direction:column;gap:.75rem;">
                    <div>
                        <label class="cbm-form-label">Employee — ID</label>
                        <select wire:model.live="bulkEmployeeId" class="cbm-form-select" required>
                            <option value="">-- Select Employee --</option>
                            @foreach($employeeDirectory as $dirEmp)
                                <option value="{{ $dirEmp->employee_id }}">{{ $dirEmp->employee_name }} ({{ $dirEmp->employee_id }} - {{ $dirEmp->station }} {{ $dirEmp->team }})</option>
                            @endforeach
                        </select>
                        @error('bulkEmployeeId') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;">
                        <div>
                            <label class="cbm-form-label">Station</label>
                            @if(! $seesAllStations && count($stationOptions) > 1)
                                <select wire:model="bulkStation" class="cbm-form-select" required>
                                    @foreach($stationOptions as $staOpt)
                                        <option value="{{ $staOpt }}">{{ $staOpt }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="text" wire:model="bulkStation" class="cbm-form-input" placeholder="CGK" {{ $seesAllStations ? '' : 'readonly' }} required>
                            @endif
                            @error('bulkStation') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="cbm-form-label">Status / Shift Code</label>
                            <select wire:model="bulkShiftCode" class="cbm-form-select" required>
                                @foreach($codeOptions['non_working'] as $opt)
                                    <option value="{{ $opt['code'] }}">{{ $opt['code'] }} - {{ $opt['label'] }}</option>
                                @endforeach
                                @foreach($codeOptions['working'] as $wOpt)
                                    <option value="{{ $wOpt['code'] }}">{{ $wOpt['code'] }} ({{ $wOpt['shift'] }}{{ $wOpt['time_range'] ? ' '.$wOpt['time_range'] : '' }})</option>
                                @endforeach
                            </select>
                            @error('bulkShiftCode') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;">
                        <div>
                            <label class="cbm-form-label">Start Date</label>
                            <input type="date" wire:model="bulkFromDate" class="cbm-form-input" required>
                        </div>
                        <div>
                            <label class="cbm-form-label">End Date</label>
                            <input type="date" wire:model="bulkToDate" class="cbm-form-input" required>
                        </div>
                    </div>

                    <div>
                        <label class="cbm-form-label">Notes — optional</label>
                        <input type="text" wire:model="bulkNotes" class="cbm-form-input" placeholder="e.g. Type Rating B737 / SPD Support SUB">
                    </div>

                    <div style="display:flex;justify-content:flex-end;gap:.5rem;">
                        <button type="button" wire:click="$set('showBulkModal', false)" class="ros-btn">Cancel</button>
                        <button type="submit" class="ros-btn ros-btn-primary">Apply to Date Range</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL: IMPORT MONTHLY EXCEL --}}
    @if($showImportModal)
        <div class="ros-modal-backdrop" wire:click.self="$set('showImportModal', false)">
            <div class="ros-modal">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
                    <div>
                        <h3 style="margin:0;font-size:1.05rem;font-weight:800;">Import Monthly Roster — .xlsx</h3>
                        <div class="mod-subtitle">Supports Monthly Cluster Dual workbooks (<code>NOVEMBER 2026</code>, <code>DESEMBER 2026</code>, <code>R.1 / 1</code> headers, and Dual/Monthly Export files) as well as legacy per-station workbooks.</div>
                    </div>
                    <button type="button" wire:click="$set('showImportModal', false)" class="ros-btn">&times;</button>
                </div>
                <form wire:submit="importWorkbook" style="display:flex;flex-direction:column;gap:.8rem;">
                    <input type="file" wire:model="importFile" accept=".xlsx,.xls" class="cbm-form-input" required>
                    @error('importFile') <span class="mod-field-error">{{ $message }}</span> @enderror
                    <div class="mod-subtitle">
                        Status codes <code>TR</code>, <code>TRN</code>, <code>P00</code> (Training), <code>SPD</code> (Official Travel), <code>ASM</code> (Assessment), <code>OFF</code>, <code>C</code> (Leave), and <code>S</code> (Sick Leave) are recorded as Non-Working and excluded from active working manpower.
                    </div>
                    <div style="display:flex;justify-content:flex-end;gap:.5rem;">
                        <button type="button" wire:click="$set('showImportModal', false)" class="ros-btn">Cancel</button>
                        <button type="submit" class="ros-btn ros-btn-primary" wire:loading.attr="disabled" wire:target="importWorkbook,importFile">
                            <span wire:loading.remove wire:target="importWorkbook">Run Import</span>
                            <span wire:loading wire:target="importWorkbook">Importing...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL: DAILY REPORT DRILLDOWN --}}
    @if($showDrModal)
        <div class="ros-modal-backdrop" wire:click.self="$set('showDrModal', false)">
            <div class="ros-modal ros-modal-lg">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
                    <div>
                        <h3 style="margin:0;font-size:1.05rem;font-weight:800;">Daily Report Jobs: {{ $drEmployeeName }}</h3>
                        <div class="mod-subtitle">ID: {{ $drEmployeeId }} · Period {{ $drFrom }} to {{ $drTo }} ({{ count($drDetails) }} jobs)</div>
                    </div>
                    <button type="button" wire:click="$set('showDrModal', false)" class="ros-btn">&times;</button>
                </div>
                <div class="mod-table-wrap" style="padding-bottom: 8px;">
                    <table class="mod-table">
                        <thead>
                            <tr>
                                <th>DATE</th>
                                <th>ROSTER SCHEDULE</th>
                                <th>MODULE</th>
                                <th>DOCUMENT / TASK</th>
                                <th>A/C REG</th>
                                <th>STATION</th>
                                <th style="text-align:right;">MAN HOUR</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($drDetails as $d)
                                <tr>
                                    <td>{{ $d['date'] }}</td>
                                    <td>
                                        <code>{{ $d['roster_code'] }}</code>
                                        <span class="ros-badge {{ $d['mismatch'] ? 'ros-cat-MISMATCH' : 'ros-cat-'.$d['roster_category'] }}">
                                            {{ $d['mismatch'] ? 'MISMATCH ('.$d['roster_category'].')' : $d['roster_category'] }}
                                        </span>
                                    </td>
                                    <td><strong>{{ $d['module'] }}</strong></td>
                                    <td>{{ $d['doc_no'] }}</td>
                                    <td>{{ $d['ac_reg'] ?: '-' }}</td>
                                    <td>{{ $d['station'] ?: '-' }}</td>
                                    <td style="text-align:right;">{{ number_format($d['man_hour'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7"><div class="mod-empty"><div class="mod-empty-title">No Daily Report entries found</div></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <datalist id="roster-shift-codes-list">
        @foreach($codeOptions['non_working'] as $opt)
            <option value="{{ $opt['code'] }}">{{ $opt['label'] }}</option>
        @endforeach
        @foreach($codeOptions['working'] as $wOpt)
            <option value="{{ $wOpt['code'] }}">{{ $wOpt['shift'] }} {{ $wOpt['time_range'] }}</option>
        @endforeach
    </datalist>
</div>
