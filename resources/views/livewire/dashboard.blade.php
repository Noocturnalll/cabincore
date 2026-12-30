<div>
@push('styles')
    @include('livewire.partials.dashboard-styles')
@endpush

@php
    $period = $this->effectivePeriod();
    $has = fn (string $module): bool => in_array($module, $scope->modules, true);
    $periodNow = match ($period) { 'weekly' => 'This Week', 'monthly' => 'This Month', default => 'Today' };
    $periodLabels = ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly'];
    $stationScope = $scope->stations
        ? (! empty($userKorhubs) && ! ($isGeneralScope ?? false)
            ? implode(' + ', $userKorhubs).' · '.implode(', ', $scope->stations)
            : ($selectedArea ? $selectedArea.' · ' : '').implode(', ', $scope->stations))
        : 'General (All Stations)';
    $dja        = $stats['dja']       ?? [];
    $unplanned  = $stats['unplanned'] ?? [];
    $cmlData    = $stats['cml']       ?? [];
    $ictData    = $stats['ict']       ?? [];
    $acData     = $stats['ac']        ?? [];
    $pw         = $stats['planning_workload'] ?? [];
    $pwWo       = $pw['wo']           ?? [];
    $pwDmi      = $pw['dmi']          ?? [];
    $pwNsrdi    = $pw['nsrdi']        ?? [];

    $djaTotal        = $dja['total']      ?? 0;
    $djaClosed       = $dja['closed']     ?? 0;
    $djaOpen         = $dja['open']       ?? 0;
    $djaCloseRate    = $dja['close_rate'] ?? 0;

    $cmlClosed       = $stats['cml_closed']   ?? 0;
    $unplannedTotal  = $unplanned['total']     ?? 0;
    $unplannedClosed = $unplanned['closed']    ?? 0;
    $unplannedOpen   = $unplanned['open']      ?? 0;
    $unplannedRate   = $unplanned['all_rate']  ?? 0;

    $acTotal      = $acData['total']       ?? 0;
    $acClosed     = $acData['closed']      ?? 0;
    $acOpen       = $acData['open']        ?? 0;
    $acCloseRate  = $acData['close_rate']  ?? 0;

    $rangeFrom = \Carbon\Carbon::parse($stats['range'][0] ?? now()->format('Y-m-d'))->locale('id');
    $rangeTo   = \Carbon\Carbon::parse($stats['range'][1] ?? now()->format('Y-m-d'))->locale('id');
    $numDays   = max(1, (int) $rangeFrom->diffInDays($rangeTo) + 1);
    $displayToday = now()->locale('id');
    $targetDateFormatted = match ($period) {
        'weekly' => $displayToday->copy()->startOfWeek()->isoFormat('D MMM').' – '.$displayToday->isoFormat('D MMM YYYY'),
        'monthly' => $displayToday->copy()->startOfMonth()->isoFormat('D MMM').' – '.$displayToday->isoFormat('D MMM YYYY'),
        default => $displayToday->isoFormat('dddd, D MMMM YYYY'),
    };

    $renderSpark = function(array $pts, string $color) {
        if (empty($pts)) return '';
        $min = min($pts);
        $max = max($pts);
        $range = max(1, $max - $min);
        $w = 64;
        $h = 22;
        $count = count($pts);
        $step = $count > 1 ? $w / ($count - 1) : $w;
        $coords = [];
        $lastX = 0; $lastY = 0;
        foreach ($pts as $i => $val) {
            $x = round($i * $step, 1);
            $y = round($h - (($val - $min) / $range * ($h - 6)) - 3, 1);
            $coords[] = "{$x},{$y}";
            $lastX = $x; $lastY = $y;
        }
        $points = implode(' ', $coords);
        return "<svg width='{$w}' height='{$h}' style='overflow:visible;flex-shrink:0;'><polyline fill='none' stroke='{$color}' stroke-width='2' stroke-linecap='round' stroke-linejoin='round' points='{$points}'/><circle cx='{$lastX}' cy='{$lastY}' r='3' fill='{$color}'/></svg>";
    };
@endphp

{{-- ════ PAGE HEADER ════ --}}
<div class="cbm-page-header">
    <div style="display:flex; align-items:flex-start; justify-content:space-between; flex-wrap:wrap; gap:.75rem;">
        <div>
            <span class="cbm-eyebrow-lime">Cabin Maintenance &middot; Operations</span>
            <div class="cbm-greeting">
                Welcome back, <span>{{ auth()->user()->name }}</span>
            </div>
            <div class="cbm-greeting-sub">Cabin Maintenance Operations &middot; {{ $stationScope }}</div>
        </div>
        <div class="cbm-range-pill">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;color:var(--cbm-blue);"><path fill-rule="evenodd" d="M5.75 2a.75.75 0 01.75.75V4h7V2.75a.75.75 0 011.5 0V4h.25A2.75 2.75 0 0118 6.75v8.5A2.75 2.75 0 0115.25 18H4.75A2.75 2.75 0 012 15.25v-8.5A2.75 2.75 0 014.75 4H5V2.75A.75.75 0 015.75 2zm-1 5.5c-.69 0-1.25.56-1.25 1.25v6.5c0 .69.56 1.25 1.25 1.25h10.5c.69 0 1.25-.56 1.25-1.25v-6.5c0-.69-.56-1.25-1.25-1.25H4.75z" clip-rule="evenodd" /></svg>
            Data: {{ $targetDateFormatted }}
        </div>
    </div>
</div>

{{-- ════ PERIOD & STATION SELECTION ════ --}}
<div class="cbm-dash-controls">
    {{-- Period Tabs --}}
    @if(count($scope->periods) > 1)
    <div class="cbm-period-tabs" role="tablist" aria-label="Data period" style="margin-bottom:0;">
        @foreach($scope->periods as $p)
            <button type="button" wire:click="$set('period','{{ $p }}')" wire:loading.attr="disabled" wire:target="period"
                    class="cbm-period-btn cbm-tab-btn {{ $period === $p ? 'active' : '' }}" aria-pressed="{{ $period === $p ? 'true' : 'false' }}">{{ $periodLabels[$p] }}</button>
        @endforeach
    </div>
    @else
    <div></div>
    @endif

    {{-- General vs Per-KORHUB & Station Filter --}}
    @if(isset($availableStations) && ($availableStations->count() > 1 || !empty($availableKorhubs)))
    <div class="cbm-dash-filter-bar">
        @if(($isGeneralScope ?? false) || count($availableKorhubs ?? []) > 1)
        <div class="cbm-dash-filter-item">
            <label for="dashboard-area-select" style="font-size:.7rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; white-space:nowrap;">Korhub:</label>
            <select id="dashboard-area-select" wire:model.live="selectedArea" class="cbm-filter-select" style="padding:.28rem 1.85rem .28rem .55rem; font-size:.8rem; height:auto;">
                <option value="">{{ ($isGeneralScope ?? false) ? 'General (All Stations)' : 'All My Korhubs' }}</option>
                @foreach(($availableKorhubs ?? []) as $khName => $khStations)
                    <option value="{{ $khName }}">{{ $khName }} ({{ implode(', ', $khStations) }})</option>
                @endforeach
            </select>
        </div>
        @elseif(! empty($userKorhubs))
        <span class="mod-badge-lavender" style="font-size:.72rem;">
            {{ $userKorhubs[0] }}
        </span>
        @endif

        <div class="cbm-dash-filter-item">
            <label for="dashboard-sta-select" style="font-size:.7rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; white-space:nowrap;">Station:</label>
            <select id="dashboard-sta-select" wire:model.live="selectedStation" class="cbm-filter-select" style="padding:.28rem 1.85rem .28rem .55rem; font-size:.8rem; height:auto;">
                <option value="">
                    @if($selectedArea)
                        All ({{ $selectedArea }})
                    @elseif(! ($isGeneralScope ?? false) && ! empty($userKorhubs))
                        All ({{ implode(', ', $userKorhubs) }})
                    @else
                        All Stations
                    @endif
                </option>
                @foreach($availableStations as $sta)
                    @if(! $selectedKorhubStations || in_array(strtoupper($sta->station_code), $selectedKorhubStations, true))
                        <option value="{{ $sta->station_code }}">{{ $sta->station_code }} - {{ $sta->station_name }}</option>
                    @endif
                @endforeach
            </select>
        </div>

        <button type="button" wire:click="refreshDashboard" wire:loading.attr="disabled" class="mod-btn-outline" style="padding:.25rem .55rem; font-size:.75rem; border-radius:.375rem; display:inline-flex; align-items:center; gap:.35rem;" title="Refresh Data">
            <svg wire:loading.class="cbm-spin" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:.85rem;height:.85rem;"><path fill-rule="evenodd" d="M15.312 11.424a5.5 5.5 0 01-9.201 2.466l-.312-.311h2.433a.75.75 0 000-1.5H3.75a.75.75 0 00-.75.75v4.482a.75.75 0 001.5 0v-2.146l.463.463a7 7 0 0011.712-3.138.75.75 0 00-1.363-.606zM4.688 8.576a5.5 5.5 0 019.201-2.466l.312.311H11.77a.75.75 0 000 1.5h4.482a.75.75 0 00.75-.75V2.689a.75.75 0 00-1.5 0v2.146l-.463-.463a7 7 0 00-11.712 3.138.75.75 0 001.363.606z" clip-rule="evenodd"/></svg>
            <span wire:loading.remove wire:target="refreshDashboard">Refresh</span>
            <span wire:loading wire:target="refreshDashboard">Memuat...</span>
        </button>

        @if($selectedStation || $selectedArea)
            <button type="button" wire:click="$set('selectedStation', ''); $set('selectedArea', '');" class="mod-btn-outline" style="padding:.2rem .5rem; font-size:.75rem; border-radius:.375rem; color:var(--cbm-status-danger); border-color:rgba(255,107,107,.3);" title="Reset Filter">
                ✕ Reset
            </button>
        @endif
    </div>
    @elseif(isset($availableStations) && $availableStations->count() === 1)
    <div class="mod-badge-lavender" style="padding:.35rem .85rem; font-size:.8rem;">
        Station: {{ $availableStations->first()->station_code }}@if(! empty($userKorhubs)) &middot; {{ $userKorhubs[0] }}@endif
    </div>
    @endif
</div>

@include('livewire.partials.korhub-sta-reporting-card')

{{-- ════ TABS NAVIGATION ════ --}}
<div class="cbm-tabs-container cbm-tabs-nav">
    <button type="button" class="cbm-tab-btn active" data-target="sec-overview">Overview &amp; Insights</button>
    @if(!empty($stats['recurring_ns']))
        <button type="button" class="cbm-tab-btn" data-target="sec-recurring-ns" style="color: #ef4444;">Recurring NS</button>
    @endif
    <button type="button" class="cbm-tab-btn" data-target="sec-dja">DJA &amp; Unplanned</button>
    @if($has('cml') || $has('ict'))
        <button type="button" class="cbm-tab-btn" data-target="sec-cml-ict">{{ $has('cml') && $has('ict') ? 'CML & ICT' : ($has('cml') ? 'CML' : 'ICT') }}</button>
    @endif
    @if($has('ac'))
        <button type="button" class="cbm-tab-btn" data-target="sec-ac">Aircraft Cleaning</button>
    @endif
    @if($has('ims'))
        <button type="button" class="cbm-tab-btn" data-target="sec-ims">Inventory &amp; Repair</button>
    @endif
    <button type="button" class="cbm-tab-btn" data-target="sec-support-projects">Projects &amp; Support</button>
    <button type="button" class="cbm-tab-btn" data-target="sec-charts">Analytics &amp; Trends</button>
    @if($has('kpi'))
        <button type="button" class="cbm-tab-btn" data-target="sec-kpi">KPI &amp; Performance</button>
    @endif
</div>

{{-- ════ FLUID CONTENT WRAPPER ════ --}}
<div wire:loading.class="cbm-loading-state" wire:target="period, selectedStation, selectedArea" class="cbm-fluid-wrapper">

{{-- ════ MAN POWER & MAN HOURS ════ --}}
<div id="sec-overview" class="cbm-section" style="scroll-margin-top: 8.125rem;"></div>

{{-- Quick Action Shortcuts for Eksekutor & Supporting --}}
@php
    $quickUser = auth()->user();
    $quickLinks = array_values(array_filter([
        \App\Livewire\Modules\Attendance\LeaderDailyCheckin::canAccess($quickUser) ? ['label' => 'Absensi Harian', 'sub' => 'Eksekutor · Check-in shift', 'url' => route('modules.leader-attendance'), 'tone' => 'is-lime'] : null,
        \App\Services\Auth\ModulePermissionService::canView($quickUser, 'jobs') ? ['label' => 'Tugas Hari Ini', 'sub' => 'Eksekutor · Job dan bukti', 'url' => route('modules.jobs'), 'tone' => ''] : null,
        \App\Services\Auth\ModulePermissionService::canView($quickUser, 'ac_surveillance') ? ['label' => 'AC Surveillance', 'sub' => 'Eksekutor · Temuan kabin', 'url' => route('modules.inspection.ac-surveillance'), 'tone' => 'is-navy'] : null,
        \App\Services\Auth\ModulePermissionService::canView($quickUser, 'aircraft_rotation') ? ['label' => 'Rotasi Pesawat', 'sub' => 'Supporting · Status armada', 'url' => route('modules.aircraft-rotation'), 'tone' => ''] : null,
        \App\Services\Auth\ModulePermissionService::canView($quickUser, 'nsrdi_overdue') ? ['label' => 'NSRDI Overdue', 'sub' => 'Supporting · Pantau jatuh tempo', 'url' => route('modules.nsrdi-overdue'), 'tone' => 'is-navy'] : null,
    ]));
@endphp
@if(!empty($quickLinks))
<div class="cbm-quick-grid">
    @foreach($quickLinks as $ql)
        <a href="{{ $ql['url'] }}" wire:navigate class="cbm-quick-card {{ $ql['tone'] }}">
            <span class="cbm-quick-card-label">{{ $ql['label'] }}</span>
            <span class="cbm-quick-card-sub">{{ $ql['sub'] }}</span>
        </a>
    @endforeach
</div>
@endif

{{-- ════ EXECUTIVE SUMMARY & ACTION PLAN ════ --}}
@if(!empty($executiveInsights))
<div class="cbm-insight-box">
    <div class="cbm-insight-header">
        <div>
            <div class="cbm-insight-title">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:1.35rem;height:1.35rem;color:#3b82f6;">
                    <path d="M12 .75a8.25 8.25 0 00-4.135 15.39c.686.398 1.115 1.008 1.134 1.623a.75.75 0 00.75.737h4.5a.75.75 0 00.75-.737c.019-.615.448-1.225 1.134-1.623A8.25 8.25 0 0012 .75zM9 19.5a.75.75 0 01.75-.75h4.5a.75.75 0 010 1.5h-4.5A.75.75 0 019 19.5zm.75 2.25a.75.75 0 000 1.5h4.5a.75.75 0 000-1.5h-4.5z"/>
                </svg>
                <span>Daily Summary</span>
            </div>
            <div class="cbm-insight-sub">
                {{ $executiveInsights['headline'] }}
            </div>
        </div>
        <div style="display:flex; align-items:center; gap:.5rem;">
            <div class="cbm-insight-badge {{ $executiveInsights['status_badge_class'] }}">
                <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:{{ $executiveInsights['status_color'] }};box-shadow:0 0 8px {{ $executiveInsights['status_color'] }};"></span>
                {{ $executiveInsights['status_label'] }}
            </div>
        </div>
    </div>

    <div class="cbm-insight-grid">
        {{-- Column 1: Workload & Performance --}}
        <div class="cbm-insight-col">
            <div class="cbm-insight-col-title" style="color:var(--cbm-text);">
                <span>Performance</span>
            </div>
            <div class="cbm-insight-list">
                @foreach($executiveInsights['observations'] as $obs)
                    <div class="cbm-insight-list-item"><div>{{ strip_tags($obs) }}</div></div>
                @endforeach
            </div>
        </div>

        {{-- Column 2: Bottlenecks & Holding Items --}}
        <div class="cbm-insight-col">
            <div class="cbm-insight-col-title" style="color:var(--cbm-text);">
                <span>Holding Items</span>
            </div>
            <div class="cbm-insight-list">
                @foreach($executiveInsights['bottlenecks'] as $bot)
                    <div class="cbm-insight-list-item"><div>{{ strip_tags($bot) }}</div></div>
                @endforeach
            </div>
        </div>

        {{-- Column 3: Operational Shift Actions --}}
        <div class="cbm-insight-col">
            <div class="cbm-insight-col-title" style="color:var(--cbm-text);">
                <span>Follow-up</span>
            </div>
            <div>
                @forelse($executiveInsights['recommendations'] as $rec)
                    <div class="cbm-rec-card" style="border-left: 3px solid {{ $rec['tone'] }};">
                        <div class="cbm-rec-header">
                            <span style="font-weight:700;font-size:.78rem;color:var(--cbm-text);">{{ $rec['title'] }}</span>
                            <span class="cbm-rec-badge" style="background:var(--cbm-blue);color:#FFFFFF;border:none;">{{ $rec['badge'] }}</span>
                        </div>
                        <p style="font-size:.73rem;color:var(--cbm-text-muted);margin:0;line-height:1.4;">{{ $rec['description'] }}</p>
                    </div>
                @empty
                    <p style="font-size:.78rem;color:var(--cbm-text-muted);margin:0;line-height:1.5;">Tidak ada follow-up.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endif

@if(!empty($stats['recurring_ns']) && count($stats['recurring_ns']) > 0)
{{-- ════ SECTION: RECURRING NO SPARE (WARNING) ════ --}}
<div id="sec-recurring-ns" class="cbm-section-title cbm-section" style="scroll-margin-top: 8.125rem; color: #ef4444; margin-top: 0; margin-bottom: 1rem;">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:1.125rem;height:1.125rem;"><path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" /></svg>
    Recurring "No Spare" Warning
</div>
<div style="background: rgba(239, 68, 68, 0.05); border: 1px solid rgba(239, 68, 68, 0.2); border-radius: 1rem; padding: 1.25rem; margin-bottom: 1.5rem; display: flex; flex-direction: column; gap: 1rem;">
    <div style="font-size: 0.8rem; color: #ef4444; font-weight: 600;">Terdapat NSRDI yang dirilis kembali namun sebelumnya berstatus NO SPARE dalam 30 hari terakhir.</div>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 280px), 1fr)); gap: 1rem;">
        @foreach($stats['recurring_ns'] as $ns)
            <div style="background: var(--cbm-card-bg); border: 1px solid rgba(239,68,68,0.3); border-radius: 0.75rem; padding: 1rem; box-shadow: 0 4px 0.75rem rgba(0,0,0,0.05); border-left: 4px solid #ef4444;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                    <span style="font-weight: 800; font-size: 0.9rem; color: var(--cbm-text);">{{ $ns->nsrdi_number }}</span>
                    <span style="font-size: 0.7rem; font-weight: 700; background: rgba(239,68,68,0.1); color: #ef4444; padding: 0.2rem 0.5rem; border-radius: 6.1875rem;">{{ $ns->aircraft_registration ?? 'N/A' }}</span>
                </div>
                <div style="font-size: 0.75rem; color: var(--cbm-text-muted); margin-bottom: 0.75rem; line-height: 1.4;"><x-text-popup :text="$ns->description" /></div>
                <div style="font-size: 0.7rem; color: var(--cbm-text); background: rgba(0,0,0,0.1); padding: 0.5rem; border-radius: 0.5rem;">
                    <div style="margin-bottom: 0.25rem;"><strong>Previous Status ({{ \Carbon\Carbon::parse($ns->past_ns_date)->format('d M') }}):</strong> <span style="color:#ef4444;">{{ $ns->past_ns_reason }}</span></div>
                    <div><strong>Current Release:</strong> {{ \Carbon\Carbon::parse($ns->plan_date ?? $ns->report_date)->format('d M') }} ({{ $ns->status }})</div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

<div class="cbm-kpi-row" style="margin-bottom: 1rem;">
    {{-- 1. DCI (Card Biru Bersih) --}}
    <div class="cbm-kpi-card cbm-kpi-blue-hero">
        <div class="cbm-kpi-icon">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd" /></svg>
        </div>
        <div style="flex:1;min-width:0;">
            <div class="cbm-kpi-label">DCI Production</div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;">
                <div class="cbm-kpi-value" style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;">
                    {{ $acData['dci_total'] ?? 0 }} <span style="font-size:.82rem;">A/C</span>
                    <span class="cbm-hero-pill">{{ $acData['dci_close_rate'] ?? 0 }}%</span>
                </div>
                @if(!empty($advancedAnalytics['sparklines']['ac']))
                    {!! $renderSpark($advancedAnalytics['sparklines']['ac'], '#365CF5') !!}
                @endif
            </div>
            <div class="cbm-kpi-sub">{{ $acData['dci_closed'] ?? 0 }} Closed @if($numDays > 1) &middot; Avg {{ round(($acData['dci_closed'] ?? 0) / $numDays, 1) }}/hari @endif</div>
        </div>
    </div>

    {{-- 2. DCE (Card Hijau Lime Bersih) --}}
    <div class="cbm-kpi-card cbm-kpi-lime-hero">
        <div class="cbm-kpi-icon">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12.516 2.17a.75.75 0 00-1.032 0 11.209 11.209 0 01-7.877 3.08.75.75 0 00-.722.515A12.74 12.74 0 002.25 9.75c0 5.942 4.064 10.933 9.563 12.348a.749.749 0 00.374 0c5.499-1.415 9.563-6.406 9.563-12.348 0-1.39-.223-2.73-.635-3.985a.75.75 0 00-.722-.516l-.143.001c-2.996 0-5.717-1.17-7.734-3.08zm3.094 8.016a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd"/></svg>
        </div>
        <div style="flex:1;min-width:0;">
            <div class="cbm-kpi-label">DCE Production</div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;">
                <div class="cbm-kpi-value" style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;">
                    {{ $acData['dce_total'] ?? 0 }} <span style="font-size:.82rem;">A/C</span>
                    <span class="cbm-hero-pill">{{ $acData['dce_close_rate'] ?? 0 }}%</span>
                </div>
                @if(!empty($advancedAnalytics['sparklines']['ac']))
                    {!! $renderSpark($advancedAnalytics['sparklines']['ac'], '#365CF5') !!}
                @endif
            </div>
            <div class="cbm-kpi-sub">{{ $acData['dce_closed'] ?? 0 }} Closed @if($numDays > 1) &middot; Avg {{ round(($acData['dce_closed'] ?? 0) / $numDays, 1) }}/hari @endif</div>
        </div>
    </div>

    {{-- 3. WO (Card Lavender Bersih) --}}
    <div class="cbm-kpi-card cbm-kpi-lavender">
        <div class="cbm-kpi-icon cbm-si-lavender">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25zM12.75 6a.75.75 0 00-1.5 0v6c0 .414.336.75.75.75h4.5a.75.75 0 000-1.5h-3.75V6z" clip-rule="evenodd"/></svg>
        </div>
        <div style="flex:1;min-width:0;">
            <div class="cbm-kpi-label">WO Production</div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;">
                <div class="cbm-kpi-value">{{ number_format($pwWo['total'] ?? 0) }} <span style="font-size:.82rem;color:var(--cbm-text-muted);">tasks</span></div>
                @if(!empty($advancedAnalytics['sparklines']['hours']))
                    {!! $renderSpark($advancedAnalytics['sparklines']['hours'], '#365CF5') !!}
                @endif
            </div>
            <div class="cbm-kpi-sub">{{ number_format($pwWo['closed'] ?? 0) }} Closed &middot; {{ $pwWo['rate'] ?? 0 }}% rate @if($numDays > 1) &middot; Avg {{ round(($pwWo['closed'] ?? 0) / $numDays, 1) }}/hari @endif</div>
        </div>
    </div>

    {{-- 4. DMI (Card Netral) --}}
    <div class="cbm-kpi-card cbm-kpi-amber">
        <div class="cbm-kpi-icon cbm-si-orange">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd"/></svg>
        </div>
        <div style="flex:1;min-width:0;">
            <div class="cbm-kpi-label">DMI Production</div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;">
                <div class="cbm-kpi-value">{{ number_format($pwDmi['total'] ?? 0) }} <span style="font-size:.82rem;color:var(--cbm-text-muted);">tasks</span></div>
                @if(!empty($advancedAnalytics['sparklines']['unplanned']))
                    {!! $renderSpark($advancedAnalytics['sparklines']['unplanned'], '#365CF5') !!}
                @endif
            </div>
            <div class="cbm-kpi-sub">{{ number_format($pwDmi['closed'] ?? 0) }} Closed &middot; {{ $pwDmi['rate'] ?? 0 }}% rate @if($numDays > 1) &middot; Avg {{ round(($pwDmi['closed'] ?? 0) / $numDays, 1) }}/hari @endif</div>
        </div>
    </div>

    {{-- 5. NSRDI (Card Netral) --}}
    <div class="cbm-kpi-card cbm-kpi-emerald">
        <div class="cbm-kpi-icon cbm-si-green">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M5.625 1.5c-1.036 0-1.875.84-1.875 1.875v17.25c0 1.035.84 1.875 1.875 1.875h12.75c1.035 0 1.875-.84 1.875-1.875V12.75A3.75 3.75 0 0016.5 9h-1.875a1.875 1.875 0 01-1.875-1.875V5.25A3.75 3.75 0 009 1.5H5.625zM7.5 15a.75.75 0 01.75-.75h7.5a.75.75 0 010 1.5h-7.5A.75.75 0 017.5 15zm.75 2.25a.75.75 0 000 1.5H12a.75.75 0 000-1.5H8.25z" clip-rule="evenodd" /><path d="M12.971 1.816A5.23 5.23 0 0114.25 5.25v1.875c0 .207.168.375.375.375H16.5a5.23 5.23 0 013.434 1.279 9.768 9.768 0 00-6.963-6.963z" /></svg>
        </div>
        <div style="flex:1;min-width:0;">
            <div class="cbm-kpi-label">NSRDI Production</div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;">
                <div class="cbm-kpi-value">{{ number_format($pwNsrdi['total'] ?? 0) }} <span style="font-size:.82rem;color:var(--cbm-text-muted);">tasks</span></div>
                @if(!empty($advancedAnalytics['sparklines']['dja']))
                    {!! $renderSpark($advancedAnalytics['sparklines']['dja'], '#365CF5') !!}
                @endif
            </div>
            <div class="cbm-kpi-sub">{{ number_format($pwNsrdi['closed'] ?? 0) }} Closed &middot; {{ $pwNsrdi['rate'] ?? 0 }}% rate @if($numDays > 1) &middot; Avg {{ round(($pwNsrdi['closed'] ?? 0) / $numDays, 1) }}/hari @endif</div>
        </div>
    </div>

    {{-- 6. CML (Card Lavender Bersih) --}}
    <div class="cbm-kpi-card cbm-kpi-lavender">
        <div class="cbm-kpi-icon cbm-si-lavender">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25zm-1.72 6.97a.75.75 0 10-1.06 1.06L10.94 12l-1.72 1.72a.75.75 0 101.06 1.06L12 13.06l1.72 1.72a.75.75 0 101.06-1.06L13.06 12l1.72-1.72a.75.75 0 10-1.06-1.06L12 10.94l-1.72-1.72z" clip-rule="evenodd"/></svg>
        </div>
        <div style="flex:1;min-width:0;">
            <div class="cbm-kpi-label">CML Defect</div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;">
                <div class="cbm-kpi-value">{{ number_format($cmlData['total'] ?? 0) }} <span style="font-size:.82rem;color:var(--cbm-text-muted);">reports</span></div>
                @if(!empty($advancedAnalytics['sparklines']['dja']))
                    {!! $renderSpark($advancedAnalytics['sparklines']['dja'], '#365CF5') !!}
                @endif
            </div>
            <div class="cbm-kpi-sub">{{ number_format($cmlData['closed'] ?? 0) }} Closed &middot; {{ $cmlData['rate'] ?? 0 }}% rate @if($numDays > 1) &middot; Avg {{ round(($cmlData['closed'] ?? 0) / $numDays, 1) }}/hari @endif</div>
        </div>
    </div>

    {{-- 7. Specialist Production (Card Lavender Bersih) --}}
    @php
        $spDashKey = match ($period ?? 'daily') {
            'weekly' => 'weekly',
            'monthly' => 'monthly',
            default => 'daily',
        };
        $spDash = $supportSummary['specialist'] ?? [];
        $spDashProd = $spDash['production'][$spDashKey] ?? ['output' => 0, 'incoming' => 0, 'completed' => 0, 'robbing' => 0];
    @endphp
    <div class="cbm-kpi-card cbm-kpi-lavender">
        <div class="cbm-kpi-icon cbm-si-lavender">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12 6.75a5.25 5.25 0 016.775-5.025.75.75 0 01.313 1.248l-3.32 3.319c.063.475.276.934.641 1.299.365.365.824.578 1.3.64l3.318-3.319a.75.75 0 011.248.313 5.25 5.25 0 01-5.472 6.756c-1.018-.086-1.87.1-2.309.634L7.344 21.3A3.298 3.298 0 112.7 16.657l8.684-7.151c.533-.44.72-1.291.634-2.309A5.342 5.342 0 0112 6.75z" clip-rule="evenodd"/></svg>
        </div>
        <div style="flex:1;min-width:0;">
            <div class="cbm-kpi-label">Specialist Production</div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;">
                <div class="cbm-kpi-value">{{ number_format($spDashProd['output'] ?? 0) }} <span style="font-size:.82rem;color:var(--cbm-text-muted);">output</span></div>
                <span class="cbm-hero-pill" style="font-size:.66rem;">{{ $spDashProd['label'] ?? ucfirst($spDashKey) }}</span>
            </div>
            <div class="cbm-kpi-sub">In {{ number_format($spDashProd['incoming'] ?? 0) }} &middot; Repair Done {{ number_format($spDashProd['completed'] ?? 0) }} &middot; Robbing {{ number_format($spDashProd['robbing'] ?? 0) }} &middot; Aktif {{ number_format($spDash['in_repair'] ?? 0) }}</div>
        </div>
    </div>
</div>

{{-- ════ SECTION: DJA & UNPLANNED ════ --}}
<div id="sec-dja" class="cbm-section-title cbm-section" style="scroll-margin-top: 8.125rem;">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:0.875rem;height:0.875rem;"><path fill-rule="evenodd" d="M2 3.5A1.5 1.5 0 013.5 2h1.148a1.5 1.5 0 011.465 1.175l.716 3.223a1.5 1.5 0 01-1.052 1.767l-.933.267c-.41.117-.643.555-.48.95a11.542 11.542 0 006.254 6.254c.395.163.833-.07.95-.48l.267-.933a1.5 1.5 0 011.767-1.052l3.223.716A1.5 1.5 0 0118 16.352V17.5a1.5 1.5 0 01-1.5 1.5H15c-1.149 0-2.263-.15-3.326-.43A13.022 13.022 0 012.43 8.326 13.019 13.019 0 012 5V3.5z" clip-rule="evenodd"/></svg>
    DJA &amp; Unplanned Operations
</div>

@php
    $pw = $stats['planning_workload'] ?? [];
    $pwWo = $pw['wo'] ?? [];
    $pwDmi = $pw['dmi'] ?? [];
    $pwNsrdi = $pw['nsrdi'] ?? [];
    $pwDja = $pw['total_dja'] ?? ['deploy' => $djaTotal, 'closed' => $djaClosed, 'open' => $djaOpen, 'rate' => $djaCloseRate];
    $pwUnp = $pw['total_unplanned'] ?? [
        'total' => ($unplanned['wo_total'] ?? 0) + ($unplanned['dmi_total'] ?? 0) + ($unplanned['nsrdi_total'] ?? 0),
        'closed' => ($unplanned['wo_closed'] ?? 0) + ($unplanned['dmi_closed'] ?? 0) + ($unplanned['nsrdi_closed'] ?? 0),
        'open' => ($unplanned['wo_open'] ?? 0) + ($unplanned['dmi_open'] ?? 0) + ($unplanned['nsrdi_open'] ?? 0),
        'rate' => $unplanned['all_rate'] ?? 0,
    ];
    $pwCons = $pw['total_consolidated'] ?? [
        'total' => ($pwDja['deploy'] ?? 0) + ($pwUnp['total'] ?? 0),
        'closed' => ($pwDja['closed'] ?? 0) + ($pwUnp['closed'] ?? 0),
        'open' => ($pwDja['open'] ?? 0) + ($pwUnp['open'] ?? 0),
        'rate' => (($pwDja['deploy'] ?? 0) + ($pwUnp['total'] ?? 0)) > 0 ? round(((($pwDja['closed'] ?? 0) + ($pwUnp['closed'] ?? 0)) / (($pwDja['deploy'] ?? 0) + ($pwUnp['total'] ?? 0))) * 100) : 0,
    ];
@endphp

<div class="cbm-stats-grid" style="margin-bottom: 1.25rem;">
    {{-- Card 1: DJA Workload --}}
    <div class="cbm-stat-card cbm-sc-blue-card">
        <div class="cbm-stat-top">
            <div class="cbm-stat-label">Total DJA</div>
            <div class="cbm-stat-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M5.625 1.5c-1.036 0-1.875.84-1.875 1.875v17.25c0 1.035.84 1.875 1.875 1.875h12.75c1.035 0 1.875-.84 1.875-1.875V12.75A3.75 3.75 0 0016.5 9h-1.875a1.875 1.875 0 01-1.875-1.875V5.25A3.75 3.75 0 009 1.5H5.625z"/><path d="M12.971 1.816A5.23 5.23 0 0114.25 5.25v1.875c0 .207.168.375.375.375H16.5a5.23 5.23 0 013.434 1.279 9.768 9.768 0 00-6.963-6.963z"/></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ $pwDja['deploy'] ?? 0 }}</div>
        <div class="cbm-stat-sub-row" style="margin-bottom: 0.5rem;">
            <span class="cbm-stat-chip">WO: {{ $pwWo['dja_deploy'] ?? 0 }}</span>
            <span class="cbm-stat-chip">DMI: {{ $pwDmi['dja_deploy'] ?? 0 }}</span>
            <span class="cbm-stat-chip">NSRDI: {{ $pwNsrdi['dja_deploy'] ?? 0 }}</span>
        </div>
        <div class="cbm-progress-bar-wrap">
            <div class="cbm-progress-label">
                <span>Closed: {{ $pwDja['closed'] ?? 0 }} | Open: {{ $pwDja['open'] ?? 0 }}</span>
                <span style="font-weight:700; color:#FFFFFF;">{{ $pwDja['rate'] ?? 0 }}%</span>
            </div>
            <div class="cbm-progress-track">
                <div class="cbm-progress-fill" style="width:{{ $pwDja['rate'] ?? 0 }}%;background:#FFFFFF;"></div>
            </div>
        </div>
    </div>

    {{-- Card 2: Unplanned Workload --}}
    <div class="cbm-stat-card cbm-sc-lavender">
        <div class="cbm-stat-top">
            <div class="cbm-stat-label">Total Unplanned (Closed)</div>
            <div class="cbm-stat-icon cbm-si-lavender">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd"/></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ $pwUnp['total'] ?? 0 }}</div>
        <div class="cbm-stat-sub-row" style="margin-bottom: 0.5rem;">
            <span class="cbm-stat-chip">WO: {{ $pwWo['unplanned_total'] ?? 0 }}</span>
            <span class="cbm-stat-chip">DMI: {{ $pwDmi['unplanned_total'] ?? 0 }}</span>
            <span class="cbm-stat-chip">NSRDI: {{ $pwNsrdi['unplanned_total'] ?? 0 }}</span>
        </div>
        <div class="cbm-progress-bar-wrap">
            <div class="cbm-progress-label">
                <span>Unplanned Completed: {{ $pwUnp['total'] ?? 0 }}</span>
                <span style="font-weight:700; color:#10b981;">100%</span>
            </div>
            <div class="cbm-progress-track">
                <div class="cbm-progress-fill" style="width:{{ ($pwUnp['total'] ?? 0) > 0 ? 100 : 0 }}%;background:var(--cbm-status-success);"></div>
            </div>
        </div>
    </div>

    {{-- Card 3: Total Workload --}}
    <div class="cbm-stat-card cbm-sc-teal">
        <div class="cbm-stat-top">
            <div class="cbm-stat-label">Total Workload</div>
            <div class="cbm-stat-icon cbm-si-teal">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd"/></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ $pwCons['total'] ?? 0 }}</div>
        <div class="cbm-stat-sub-row" style="margin-bottom: 0.5rem;">
            <span class="cbm-stat-chip">WO: {{ $pwWo['total'] ?? 0 }}</span>
            <span class="cbm-stat-chip">DMI: {{ $pwDmi['total'] ?? 0 }}</span>
            <span class="cbm-stat-chip">NSRDI: {{ $pwNsrdi['total'] ?? 0 }}</span>
        </div>
        <div class="cbm-progress-bar-wrap">
            <div class="cbm-progress-label">
                <span>Closed: {{ $pwCons['closed'] ?? 0 }} | Open: {{ $pwCons['open'] ?? 0 }}</span>
                <span style="font-weight:700; color:{{ ($pwCons['rate'] ?? 0) >= 80 ? '#10b981' : (($pwCons['rate'] ?? 0) >= 50 ? '#f59e0b' : '#ef4444') }};">{{ $pwCons['rate'] ?? 0 }}%</span>
            </div>
            <div class="cbm-progress-track">
                <div class="cbm-progress-fill" style="width:{{ $pwCons['rate'] ?? 0 }}%;background:{{ ($pwCons['rate'] ?? 0) >= 80 ? 'var(--cbm-status-success)' : (($pwCons['rate'] ?? 0) >= 50 ? 'var(--cbm-status-warning)' : 'var(--cbm-status-danger)') }};"></div>
            </div>
        </div>
    </div>
</div>

{{-- Workload Consolidation Matrix Table --}}
<div class="cbm-bottom-table" style="margin-bottom: 1.25rem;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;flex-wrap:wrap;gap:0.5rem;">
        <div>
            <div style="font-size:0.95rem;font-weight:800;color:var(--cbm-text);display:flex;align-items:center;gap:0.5rem;">
                <span style="display:inline-block;width:0.5rem;height:0.5rem;border-radius:9999px;background:#3b82f6;"></span>
                Workload Consolidation Matrix
            </div>
            <div style="font-size:0.75rem;color:var(--cbm-text-muted);margin-top:0.15rem;">DJA &amp; Unplanned workload consolidation per task</div>
        </div>
        <div style="display:flex;align-items:gap:0.5rem;font-size:0.75rem;">
            <span class="cbm-stat-chip" style="background:rgba(59,130,246,0.15);color:#3b82f6;border-color:rgba(59,130,246,0.3);">DJA: {{ $pwDja['deploy'] ?? 0 }}</span>
            <span class="cbm-stat-chip" style="background:rgba(245,158,11,0.15);color:#f59e0b;border-color:rgba(245,158,11,0.3);">Unplanned: {{ $pwUnp['total'] ?? 0 }}</span>
            <span class="cbm-stat-chip" style="background:rgba(16,185,129,0.15);color:#10b981;border-color:rgba(16,185,129,0.3);">Total: {{ $pwCons['total'] ?? 0 }}</span>
        </div>
    </div>

    <div class="cbm-table-scroll-fluid" style="overflow-x:auto;">
        <table class="cbm-matrix-table" style="width:100%;border-collapse:separate;border-spacing:0;font-size:0.8rem;text-align:left;">
            <thead>
                <tr style="border-bottom:1px solid var(--cbm-card-border);color:var(--cbm-text-muted);font-size:0.7rem;text-transform:uppercase;letter-spacing:0.05em;">
                    <th style="padding:0.75rem 0.875rem;font-weight:700;">Task</th>
                    <th style="padding:0.75rem 0.875rem;font-weight:700;text-align:center;">DJA Deploy</th>
                    <th style="padding:0.75rem 0.875rem;font-weight:700;text-align:center;">DJA Closed</th>
                    <th style="padding:0.75rem 0.875rem;font-weight:700;text-align:center;">DJA Open</th>
                    <th style="padding:0.75rem 0.875rem;font-weight:700;text-align:center;border-left:1px solid var(--cbm-card-border);">Unplanned</th>
                    <th style="padding:0.75rem 0.875rem;font-weight:700;text-align:center;border-left:1px solid var(--cbm-card-border);background:var(--cbm-bg-subtle);">Total Workload</th>
                    <th style="padding:0.75rem 0.875rem;font-weight:700;text-align:center;background:var(--cbm-bg-subtle);">Total Closed</th>
                    <th style="padding:0.75rem 0.875rem;font-weight:700;text-align:center;background:var(--cbm-bg-subtle);">Total Open</th>
                    <th style="padding:0.75rem 0.875rem;font-weight:700;text-align:right;">Close Rate</th>
                </tr>
            </thead>
            <tbody>
                {{-- WO Row --}}
                <tr class="cbm-row-hover" style="border-bottom:1px solid var(--cbm-divider);">
                    <td style="padding:0.75rem 0.875rem;font-weight:700;color:var(--cbm-text);display:flex;align-items:center;gap:0.5rem;">
                        <span style="display:inline-block;width:0.5rem;height:0.5rem;border-radius:2px;background:#3b82f6;"></span>
                        WO
                    </td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:700;">{{ $pwWo['dja_deploy'] ?? 0 }}</td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;color:#10b981;font-weight:600;">{{ $pwWo['dja_closed'] ?? 0 }}</td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;color:{{ ($pwWo['dja_open'] ?? 0) > 0 ? '#f59e0b' : 'var(--cbm-text-muted)' }};font-weight:600;">{{ $pwWo['dja_open'] ?? 0 }}</td>
                    
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:700;color:#10b981;border-left:1px solid var(--cbm-card-border);">{{ $pwWo['unplanned_total'] ?? 0 }}</td>
                    
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:800;color:#3b82f6;border-left:1px solid var(--cbm-card-border);background:rgba(59,130,246,0.04);">{{ $pwWo['total'] ?? 0 }}</td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:700;color:#10b981;background:rgba(59,130,246,0.04);">{{ $pwWo['closed'] ?? 0 }}</td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:700;color:{{ ($pwWo['dja_open'] ?? 0) > 0 ? '#ef4444' : 'var(--cbm-text-muted)' }};background:rgba(59,130,246,0.04);">{{ $pwWo['dja_open'] ?? 0 }}</td>
                    
                    <td style="padding:0.75rem 0.875rem;text-align:right;">
                        <div style="display:flex;align-items:center;justify-content:flex-end;gap:0.5rem;">
                            <span style="font-weight:700;font-size:0.75rem;color:{{ ($pwWo['rate'] ?? 0) >= 80 ? '#10b981' : (($pwWo['rate'] ?? 0) >= 50 ? '#f59e0b' : '#ef4444') }};">{{ $pwWo['rate'] ?? 0 }}%</span>
                            <div style="width:3.5rem;height:4px;border-radius:9999px;background:var(--cbm-divider);overflow:hidden;">
                                <div style="height:100%;width:{{ $pwWo['rate'] ?? 0 }}%;transition:width .5s cubic-bezier(.22,1,.36,1);background:{{ ($pwWo['rate'] ?? 0) >= 80 ? '#10b981' : (($pwWo['rate'] ?? 0) >= 50 ? '#f59e0b' : '#ef4444') }};"></div>
                            </div>
                        </div>
                    </td>
                </tr>

                {{-- DMI Row --}}
                <tr class="cbm-row-hover" style="border-bottom:1px solid var(--cbm-divider);">
                    <td style="padding:0.75rem 0.875rem;font-weight:700;color:var(--cbm-text);display:flex;align-items:center;gap:0.5rem;">
                        <span style="display:inline-block;width:0.5rem;height:0.5rem;border-radius:2px;background:#f59e0b;"></span>
                        DMI
                    </td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:700;">{{ $pwDmi['dja_deploy'] ?? 0 }}</td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;color:#10b981;font-weight:600;">{{ $pwDmi['dja_closed'] ?? 0 }}</td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;color:{{ ($pwDmi['dja_open'] ?? 0) > 0 ? '#f59e0b' : 'var(--cbm-text-muted)' }};font-weight:600;">{{ $pwDmi['dja_open'] ?? 0 }}</td>
                    
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:700;color:#10b981;border-left:1px solid var(--cbm-card-border);">{{ $pwDmi['unplanned_total'] ?? 0 }}</td>
                    
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:800;color:#f59e0b;border-left:1px solid var(--cbm-card-border);background:rgba(245,158,11,0.04);">{{ $pwDmi['total'] ?? 0 }}</td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:700;color:#10b981;background:rgba(245,158,11,0.04);">{{ $pwDmi['closed'] ?? 0 }}</td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:700;color:{{ ($pwDmi['dja_open'] ?? 0) > 0 ? '#ef4444' : 'var(--cbm-text-muted)' }};background:rgba(245,158,11,0.04);">{{ $pwDmi['dja_open'] ?? 0 }}</td>
                    
                    <td style="padding:0.75rem 0.875rem;text-align:right;">
                        <div style="display:flex;align-items:center;justify-content:flex-end;gap:0.5rem;">
                            <span style="font-weight:700;font-size:0.75rem;color:{{ ($pwDmi['rate'] ?? 0) >= 80 ? '#10b981' : (($pwDmi['rate'] ?? 0) >= 50 ? '#f59e0b' : '#ef4444') }};">{{ $pwDmi['rate'] ?? 0 }}%</span>
                            <div style="width:3.5rem;height:4px;border-radius:9999px;background:var(--cbm-divider);overflow:hidden;">
                                <div style="height:100%;width:{{ $pwDmi['rate'] ?? 0 }}%;transition:width .5s cubic-bezier(.22,1,.36,1);background:{{ ($pwDmi['rate'] ?? 0) >= 80 ? '#10b981' : (($pwDmi['rate'] ?? 0) >= 50 ? '#f59e0b' : '#ef4444') }};"></div>
                            </div>
                        </div>
                    </td>
                </tr>

                {{-- NSRDI Row --}}
                <tr class="cbm-row-hover" style="border-bottom:1px solid var(--cbm-card-border);">
                    <td style="padding:0.75rem 0.875rem;font-weight:700;color:var(--cbm-text);display:flex;align-items:center;gap:0.5rem;">
                        <span style="display:inline-block;width:0.5rem;height:0.5rem;border-radius:2px;background:#6366f1;"></span>
                        NSRDI
                    </td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:700;">{{ $pwNsrdi['dja_deploy'] ?? 0 }}</td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;color:#10b981;font-weight:600;">{{ $pwNsrdi['dja_closed'] ?? 0 }}</td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;color:{{ ($pwNsrdi['dja_open'] ?? 0) > 0 ? '#f59e0b' : 'var(--cbm-text-muted)' }};font-weight:600;">{{ $pwNsrdi['dja_open'] ?? 0 }}</td>
                    
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:700;color:#10b981;border-left:1px solid var(--cbm-card-border);">{{ $pwNsrdi['unplanned_total'] ?? 0 }}</td>
                    
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:800;color:#6366f1;border-left:1px solid var(--cbm-card-border);background:rgba(99,102,241,0.04);">{{ $pwNsrdi['total'] ?? 0 }}</td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:700;color:#10b981;background:rgba(99,102,241,0.04);">{{ $pwNsrdi['closed'] ?? 0 }}</td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:700;color:{{ ($pwNsrdi['dja_open'] ?? 0) > 0 ? '#ef4444' : 'var(--cbm-text-muted)' }};background:rgba(99,102,241,0.04);">{{ $pwNsrdi['dja_open'] ?? 0 }}</td>
                    
                    <td style="padding:0.75rem 0.875rem;text-align:right;">
                        <div style="display:flex;align-items:center;justify-content:flex-end;gap:0.5rem;">
                            <span style="font-weight:700;font-size:0.75rem;color:{{ ($pwNsrdi['rate'] ?? 0) >= 80 ? '#10b981' : (($pwNsrdi['rate'] ?? 0) >= 50 ? '#f59e0b' : '#ef4444') }};">{{ $pwNsrdi['rate'] ?? 0 }}%</span>
                            <div style="width:3.5rem;height:4px;border-radius:9999px;background:var(--cbm-divider);overflow:hidden;">
                                <div style="height:100%;width:{{ $pwNsrdi['rate'] ?? 0 }}%;transition:width .5s cubic-bezier(.22,1,.36,1);background:{{ ($pwNsrdi['rate'] ?? 0) >= 80 ? '#10b981' : (($pwNsrdi['rate'] ?? 0) >= 50 ? '#f59e0b' : '#ef4444') }};"></div>
                            </div>
                        </div>
                    </td>
                </tr>

                {{-- TOTAL DJA Row --}}
                <tr style="background:var(--cbm-bg-subtle);border-bottom:1px solid var(--cbm-card-border);font-weight:700;">
                    <td style="padding:0.75rem 0.875rem;color:var(--cbm-text);font-weight:800;">
                        TOTAL DJA
                    </td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:800;color:#3b82f6;">{{ $pwDja['deploy'] ?? 0 }}</td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;color:#10b981;font-weight:700;">{{ $pwDja['closed'] ?? 0 }}</td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;color:{{ ($pwDja['open'] ?? 0) > 0 ? '#f59e0b' : 'var(--cbm-text-muted)' }};font-weight:700;">{{ $pwDja['open'] ?? 0 }}</td>
                    
                    <td style="padding:0.75rem 0.875rem;text-align:center;color:var(--cbm-text-muted);border-left:1px solid var(--cbm-card-border);">
                        -
                    </td>
                    
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:800;border-left:1px solid var(--cbm-card-border);">{{ $pwDja['deploy'] ?? 0 }}</td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:700;color:#10b981;">{{ $pwDja['closed'] ?? 0 }}</td>
                    <td style="padding:0.75rem 0.875rem;text-align:center;font-weight:700;color:{{ ($pwDja['open'] ?? 0) > 0 ? '#ef4444' : 'var(--cbm-text-muted)' }};">{{ $pwDja['open'] ?? 0 }}</td>
                    
                    <td style="padding:0.75rem 0.875rem;text-align:right;">
                        <span style="font-weight:800;color:{{ ($pwDja['rate'] ?? 0) >= 80 ? '#10b981' : (($pwDja['rate'] ?? 0) >= 50 ? '#f59e0b' : '#ef4444') }};">{{ $pwDja['rate'] ?? 0 }}%</span>
                    </td>
                </tr>

                {{-- GRAND TOTAL --}}
                <tr style="background:var(--cbm-bg-subtle);font-weight:800;">
                    <td style="padding:0.875rem;color:var(--cbm-text);font-size:0.85rem;">
                        GRAND TOTAL
                    </td>
                    <td style="padding:0.875rem;text-align:center;color:#3b82f6;">{{ $pwDja['deploy'] ?? 0 }}</td>
                    <td style="padding:0.875rem;text-align:center;color:#10b981;">{{ $pwDja['closed'] ?? 0 }}</td>
                    <td style="padding:0.875rem;text-align:center;color:{{ ($pwDja['open'] ?? 0) > 0 ? '#f59e0b' : 'var(--cbm-text-muted)' }};">{{ $pwDja['open'] ?? 0 }}</td>
                    
                    <td style="padding:0.875rem;text-align:center;border-left:1px solid var(--cbm-card-border);color:#10b981;">{{ $pwUnp['total'] ?? 0 }}</td>
                    
                    <td style="padding:0.875rem;text-align:center;border-left:1px solid var(--cbm-card-border);font-size:0.95rem;color:#10b981;">{{ $pwCons['total'] ?? 0 }}</td>
                    <td style="padding:0.875rem;text-align:center;font-size:0.95rem;color:#10b981;">{{ $pwCons['closed'] ?? 0 }}</td>
                    <td style="padding:0.875rem;text-align:center;font-size:0.95rem;color:{{ ($pwDja['open'] ?? 0) > 0 ? '#ef4444' : 'var(--cbm-text-muted)' }};">{{ $pwDja['open'] ?? 0 }}</td>
                    
                    <td style="padding:0.875rem;text-align:right;">
                        <span style="font-size:0.95rem;font-weight:800;color:{{ ($pwCons['rate'] ?? 0) >= 80 ? '#10b981' : (($pwCons['rate'] ?? 0) >= 50 ? '#f59e0b' : '#ef4444') }};">{{ $pwCons['rate'] ?? 0 }}%</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

{{-- ════ DJA R01 CABIN ON-DUTY: NSRDI / WO / DMI ════ --}}
@php
    $r01Streams = ['NSRDI', 'WO', 'DMI'];
@endphp
<div x-data="{ activeStream: 'NSRDI' }" style="margin-bottom: 1.25rem;">
    <div style="display:flex; align-items:center; gap:0.75rem; margin-bottom:0.75rem; flex-wrap:wrap;">
        <div style="font-size:0.95rem; font-weight:800; color:var(--cbm-text);">DJA R01 Cabin On-Duty</div>
        <div class="cbm-aoc-tabs" role="tablist" aria-label="Dokumen">
            @foreach($r01Streams as $sk)
                <button type="button" role="tab" @click="activeStream = '{{ $sk }}'" class="cbm-aoc-tab-btn" :class="{ 'active': activeStream === '{{ $sk }}' }" :aria-selected="activeStream === '{{ $sk }}'">{{ $sk }} ({{ $stats['aoc_workload']['streams'][$sk]['summary']['target_capacity'] ?? 0 }}/hari)</button>
            @endforeach
        </div>
    </div>
@foreach($r01Streams as $streamKey)
<div x-show="activeStream === '{{ $streamKey }}'" x-cloak>
@php
    $streamUnit = $streamKey === 'NSRDI' ? 'A/C' : $streamKey;
    $aocWl = $stats['aoc_workload']['streams'][$streamKey] ?? [];
    $aocSummary = $aocWl['summary'] ?? ['target_capacity' => 54, 'deploy' => 0, 'closed' => 0, 'open' => 0, 'rate' => 0, 'cbm' => 0, 'painting' => 0];
    $aocsList = $aocWl['aocs'] ?? [];
@endphp
<div x-data="{ activeAocTab: 'all' }" class="cbm-bottom-table" style="margin-bottom: 1.25rem;">
    {{-- Card Header & Tabs --}}
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:1rem; flex-wrap:wrap; gap:0.75rem;">
        <div>
            <div style="font-size:0.95rem; font-weight:800; color:var(--cbm-text); display:flex; align-items:center; gap:0.5rem;">
                <span style="display:inline-block; width:0.5rem; height:0.5rem; border-radius:9999px; background:#6366f1;"></span>
                DJA R01 Cabin On-Duty &middot; {{ $streamKey }}
            </div>
            <div style="font-size:0.75rem; color:var(--cbm-text-muted); margin-top:0.15rem;">
                Kapasitas closed {{ $aocSummary['target_capacity'] }} per hari vs deploy dan closed per maskapai ({{ implode(', ', array_keys($aocsList)) }})
            </div>
        </div>

        {{-- Tab Switcher --}}
        <div class="cbm-aoc-tabs" role="tablist" aria-label="AOC">
            @php
                $aocTabOptions = array_merge(['all' => 'All AOC'], collect($aocsList)->mapWithKeys(fn ($a, $k) => [$k => $a['name'].' ('.$k.')'])->all());
            @endphp
            @foreach($aocTabOptions as $tabKey => $tabLabel)
                <button type="button" role="tab" @click="activeAocTab = '{{ $tabKey }}'" class="cbm-aoc-tab-btn" :class="{ 'active': activeAocTab === '{{ $tabKey }}' }" :aria-selected="activeAocTab === '{{ $tabKey }}'">{{ $tabLabel }}</button>
            @endforeach
        </div>
    </div>

    {{-- TAB 1: ALL AOC SUMMARY --}}
    <div x-show="activeAocTab === 'all'"
         x-transition:enter="cbm-fade-enter"
         x-transition:enter-start="cbm-fade-enter-start"
         x-transition:enter-end="cbm-fade-enter-end"
         x-cloak>
        {{-- Mini KPI Cards Row --}}
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 9.5rem), 1fr)); gap:0.75rem; margin-bottom:1rem;">
            <div style="background:var(--cbm-bg-subtle); border:1px solid var(--cbm-card-border); border-radius:0.5rem; padding:0.75rem 1rem;">
                <div style="font-size:0.7rem; color:var(--cbm-text-muted); font-weight:600; text-transform:uppercase;">Target Capacity Group</div>
                <div style="font-size:1.4rem; font-weight:800; color:#38bdf8; margin-top:0.2rem;">{{ $aocSummary['target_capacity'] }} <span style="font-size:0.75rem; font-weight:500; color:var(--cbm-text-muted);">{{ $streamUnit }} / hari</span></div>
                <div style="font-size:0.68rem; color:var(--cbm-text-muted); margin-top:0.25rem;">{{ collect($aocWl['aocs'] ?? [])->map(fn ($a, $code) => $code.': '.($a['target_capacity'] ?? 0))->implode(' · ') }}</div>
            </div>
            <div style="background:var(--cbm-bg-subtle); border:1px solid var(--cbm-card-border); border-radius:0.5rem; padding:0.75rem 1rem;">
                <div style="font-size:0.7rem; color:var(--cbm-text-muted); font-weight:600; text-transform:uppercase;">Total Actual Deployed</div>
                <div style="font-size:1.4rem; font-weight:800; color:var(--cbm-text); margin-top:0.2rem;">{{ $aocSummary['deploy'] }} <span style="font-size:0.75rem; font-weight:500; color:var(--cbm-text-muted);">task</span></div>
                <div style="font-size:0.68rem; color:var(--cbm-text-muted); margin-top:0.25rem;">CBM: {{ $aocSummary['cbm'] }} &middot; Painting: {{ $aocSummary['painting'] }}</div>
            </div>
            <div style="background:var(--cbm-bg-subtle); border:1px solid var(--cbm-card-border); border-radius:0.5rem; padding:0.75rem 1rem;">
                <div style="font-size:0.7rem; color:var(--cbm-text-muted); font-weight:600; text-transform:uppercase;">Total Selesai (Closed)</div>
                <div style="font-size:1.4rem; font-weight:800; color:#10b981; margin-top:0.2rem;">{{ $aocSummary['closed'] }} <span style="font-size:0.75rem; font-weight:500; color:var(--cbm-text-muted);">closed</span></div>
                <div style="font-size:0.68rem; color:{{ $aocSummary['open'] > 0 ? '#f59e0b' : 'var(--cbm-text-muted)' }}; margin-top:0.25rem;">Sisa Open: {{ $aocSummary['open'] }} item</div>
            </div>
            <div style="background:var(--cbm-bg-subtle); border:1px solid var(--cbm-card-border); border-radius:0.5rem; padding:0.75rem 1rem;">
                <div style="font-size:0.7rem; color:var(--cbm-text-muted); font-weight:600; text-transform:uppercase;">Close Rate</div>
                <div style="font-size:1.4rem; font-weight:800; color:{{ $aocSummary['deploy'] == 0 ? 'var(--cbm-text)' : ($aocSummary['rate'] >= 95 ? '#10b981' : ($aocSummary['rate'] >= 80 ? '#f59e0b' : '#ef4444')) }}; margin-top:0.2rem;">{{ $aocSummary['deploy'] == 0 ? '-' : $aocSummary['rate'].'%' }}</div>
                <div style="font-size:0.68rem; color:var(--cbm-text-muted); margin-top:0.25rem;">Closed dibagi deploy. Target &ge; 95%</div>
            </div>
        </div>

        {{-- Comparative Table per Airline --}}
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:separate; border-spacing:0; font-size:0.8rem; text-align:left;">
                <thead>
                    <tr style="border-bottom:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); font-size:0.7rem; text-transform:uppercase; letter-spacing:0.05em; background:var(--cbm-bg-subtle);">
                        <th style="padding:0.65rem 0.85rem; font-weight:700;">AOC / AIRLINE</th>
                        <th style="padding:0.65rem 0.85rem; font-weight:700; text-align:center;">Target Capacity</th>
                        <th style="padding:0.65rem 0.85rem; font-weight:700; text-align:center;">Deployed</th>
                        <th style="padding:0.65rem 0.85rem; font-weight:700; text-align:center; color:#10b981;">Closed</th>
                        <th style="padding:0.65rem 0.85rem; font-weight:700; text-align:center; color:#ef4444;">Open</th>
                        <th style="padding:0.65rem 0.85rem; font-weight:700; text-align:center;">CBM</th>
                        <th style="padding:0.65rem 0.85rem; font-weight:700; text-align:center;">Painting</th>
                        <th style="padding:0.65rem 0.85rem; font-weight:700; text-align:center;">IRR — Flight</th>
                        <th style="padding:0.65rem 0.85rem; font-weight:700; text-align:right;">Close Rate</th>
                        <th style="padding:0.65rem 0.85rem; font-weight:700; text-align:center;">Status KPI</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($aocsList as $code => $aoc)
                    <tr class="cbm-row-hover" style="border-bottom:1px solid var(--cbm-divider); cursor:pointer;" @click="activeAocTab = '{{ $code }}'" title="Klik untuk lihat detail station {{ $aoc['name'] }}">
                        <td style="padding:0.65rem 0.85rem; font-weight:700; color:var(--cbm-text); display:flex; align-items:center; gap:0.5rem;">
                            <span style="display:inline-block; width:0.65rem; height:0.65rem; border-radius:2px; background:{{ $aoc['color'] }};"></span>
                            <span>{{ $aoc['name'] }}</span>
                            <span style="font-size:0.7rem; font-weight:600; color:var(--cbm-text-muted);">({{ $code }})</span>
                        </td>
                        <td style="padding:0.65rem 0.85rem; text-align:center; font-weight:700; color:#38bdf8;">{{ $aoc['target_capacity'] }} {{ $streamUnit }}</td>
                        <td style="padding:0.65rem 0.85rem; text-align:center; font-weight:700;">{{ $aoc['deploy'] }}</td>
                        <td style="padding:0.65rem 0.85rem; text-align:center; color:#10b981; font-weight:600;">{{ $aoc['closed'] }}</td>
                        <td style="padding:0.65rem 0.85rem; text-align:center; color:{{ $aoc['open'] > 0 ? '#f59e0b' : 'var(--cbm-text-muted)' }}; font-weight:600;">{{ $aoc['open'] }}</td>
                        <td style="padding:0.65rem 0.85rem; text-align:center; font-weight:600;">{{ $aoc['cbm'] }}</td>
                        <td style="padding:0.65rem 0.85rem; text-align:center; font-weight:600;">{{ $aoc['painting'] }}</td>
                        <td style="padding:0.65rem 0.85rem; text-align:center; font-weight:600; color:{{ $aoc['irr'] > 0 ? '#38bdf8' : 'var(--cbm-text-muted)' }};">{{ $aoc['irr'] }}</td>
                        <td style="padding:0.65rem 0.85rem; text-align:right;">
                            <div style="display:flex; align-items:center; justify-content:flex-end; gap:0.5rem;">
                                <span style="font-weight:700; font-size:0.78rem; color:{{ $aoc['rate'] >= 95 ? '#10b981' : ($aoc['rate'] >= 80 ? '#f59e0b' : '#ef4444') }};">{{ $aoc['rate'] }}%</span>
                                <div style="width:3.5rem; height:4px; border-radius:9999px; background:var(--cbm-divider); overflow:hidden;">
                                    <div style="height:100%; width:{{ $aoc['rate'] }}%; background:{{ $aoc['rate'] >= 95 ? '#10b981' : ($aoc['rate'] >= 80 ? '#f59e0b' : '#ef4444') }};"></div>
                                </div>
                            </div>
                        </td>
                        <td style="padding:0.65rem 0.85rem; text-align:center;">
                            @if($aoc['rate'] >= 90)
                                <span style="padding:0.15rem 0.45rem; border-radius:4px; font-size:0.68rem; font-weight:700; background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3);">
                                    ✓ HITS
                                </span>
                            @else
                                <span style="padding:0.15rem 0.45rem; border-radius:4px; font-size:0.68rem; font-weight:700; background:rgba(239,68,68,0.15); color:#ef4444; border:1px solid rgba(239,68,68,0.3);">
                                    ✕ MISSES
                                </span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background:var(--cbm-bg-subtle); border-top:1px solid var(--cbm-card-border); font-weight:800;">
                        <td style="padding:0.75rem 0.85rem; color:var(--cbm-text);">TOTAL LION GROUP</td>
                        <td style="padding:0.75rem 0.85rem; text-align:center; color:#38bdf8;">{{ $aocSummary['target_capacity'] }} {{ $streamUnit }}</td>
                        <td style="padding:0.75rem 0.85rem; text-align:center;">{{ $aocSummary['deploy'] }}</td>
                        <td style="padding:0.75rem 0.85rem; text-align:center; color:#10b981;">{{ $aocSummary['closed'] }}</td>
                        <td style="padding:0.75rem 0.85rem; text-align:center; color:{{ $aocSummary['open'] > 0 ? '#f59e0b' : 'var(--cbm-text-muted)' }};">{{ $aocSummary['open'] }}</td>
                        <td style="padding:0.75rem 0.85rem; text-align:center;">{{ $aocSummary['cbm'] }}</td>
                        <td style="padding:0.75rem 0.85rem; text-align:center;">{{ $aocSummary['painting'] }}</td>
                        <td style="padding:0.75rem 0.85rem; text-align:center; color:#38bdf8;">-</td>
                        <td style="padding:0.75rem 0.85rem; text-align:right;">
                            <span style="font-size:0.85rem; font-weight:800; color:{{ $aocSummary['rate'] >= 95 ? '#10b981' : ($aocSummary['rate'] >= 80 ? '#f59e0b' : '#ef4444') }};">{{ $aocSummary['rate'] }}%</span>
                        </td>
                        <td style="padding:0.75rem 0.85rem; text-align:center;">
                            @if($aocSummary['rate'] >= 90)
                                <span style="padding:0.15rem 0.45rem; border-radius:4px; font-size:0.68rem; font-weight:700; background:rgba(16,185,129,0.15); color:#10b981;">HITS</span>
                            @else
                                <span style="padding:0.15rem 0.45rem; border-radius:4px; font-size:0.68rem; font-weight:700; background:rgba(239,68,68,0.15); color:#ef4444;">MISSES</span>
                            @endif
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- INDIVIDUAL AIRLINE TABS (JT, ID, IU, IW, SL, OD) --}}
    @foreach(array_keys($aocsList) as $tabCode)
    @php
        $currAoc = $aocsList[$tabCode] ?? null;
    @endphp
    @if($currAoc)
    <div x-show="activeAocTab === '{{ $tabCode }}'"
         x-transition:enter="cbm-fade-enter"
         x-transition:enter-start="cbm-fade-enter-start"
         x-transition:enter-end="cbm-fade-enter-end"
         x-cloak>
        {{-- Banner Overview --}}
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.75rem; background:var(--cbm-bg-subtle); border:1px solid var(--cbm-card-border); border-left:4px solid {{ $currAoc['color'] }}; border-radius:0.5rem; padding:0.75rem 1rem; margin-bottom:1rem;">
            <div style="display:flex; align-items:center; gap:0.75rem;">
                <span style="display:inline-flex; align-items:center; justify-content:center; width:2.25rem; height:2.25rem; border-radius:0.5rem; background:{{ $currAoc['color'] }}20; color:{{ $currAoc['color'] }}; font-weight:800; font-size:0.95rem;">
                    {{ $tabCode }}
                </span>
                <div>
                    <div style="font-size:0.95rem; font-weight:800; color:var(--cbm-text);">{{ $currAoc['name'] }}</div>
                    <div style="font-size:0.72rem; color:var(--cbm-text-muted);">
                        Daily Target Capacity: <strong style="color:#38bdf8;">{{ $currAoc['target_capacity'] }} {{ $streamUnit }}</strong> &middot; CBM: <strong>{{ $currAoc['cbm'] }}</strong> &middot; Painting: <strong>{{ $currAoc['painting'] }}</strong>
                    </div>
                </div>
            </div>
            <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                <span class="cbm-stat-chip" style="background:rgba(59,130,246,0.15); color:#3b82f6;">Deploy: {{ $currAoc['deploy'] }}</span>
                <span class="cbm-stat-chip" style="background:rgba(16,185,129,0.15); color:#10b981;">Closed: {{ $currAoc['closed'] }}</span>
                <span class="cbm-stat-chip" style="background:rgba(245,158,11,0.15); color:#f59e0b;">Open: {{ $currAoc['open'] }}</span>
                <span class="cbm-stat-chip" style="background:rgba(99,102,241,0.15); color:#6366f1; font-weight:700;">Close Rate: {{ $currAoc['rate'] }}%</span>
                @if($currAoc['irr'] > 0)
                    <span class="cbm-stat-chip" style="background:rgba(56,189,248,0.15); color:#38bdf8;" title="Irregularities / flight cancellation (tidak dihitung penalti)">IRR: {{ $currAoc['irr'] }}</span>
                @endif
            </div>
        </div>

        {{-- 18 Stations Performance Table for this Airline --}}
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:separate; border-spacing:0; font-size:0.75rem; text-align:left;">
                <thead>
                    <tr style="border-bottom:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); font-size:0.68rem; text-transform:uppercase; letter-spacing:0.05em; background:var(--cbm-bg-subtle);">
                        <th style="padding:0.5rem 0.75rem; font-weight:700;">Station</th>
                        <th style="padding:0.5rem 0.75rem; font-weight:700; text-align:center;">Target Capacity</th>
                        <th style="padding:0.5rem 0.75rem; font-weight:700; text-align:center;">Deployed</th>
                        <th style="padding:0.5rem 0.75rem; font-weight:700; text-align:center; color:#10b981;">Closed</th>
                        <th style="padding:0.5rem 0.75rem; font-weight:700; text-align:center; color:#ef4444;">Open</th>
                        <th style="padding:0.5rem 0.75rem; font-weight:700; text-align:center;">CBM</th>
                        <th style="padding:0.5rem 0.75rem; font-weight:700; text-align:center;">Painting</th>
                        <th style="padding:0.5rem 0.75rem; font-weight:700; text-align:center;">IRR</th>
                        <th style="padding:0.5rem 0.75rem; font-weight:700; text-align:right;">Close Rate</th>
                        <th style="padding:0.5rem 0.75rem; font-weight:700; text-align:center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($currAoc['stations'] as $stnCode => $stn)
                    @php
                        $hasTarget = $stn['target'] > 0;
                        $hasActivity = $stn['deploy'] > 0;
                    @endphp
                    <tr class="cbm-row-hover" style="border-bottom:1px solid var(--cbm-divider); {{ $hasTarget ? 'background:var(--cbm-bg-subtle);' : '' }}">
                        <td style="padding:0.45rem 0.75rem; font-weight:700; color:var(--cbm-text);">
                            <span style="display:inline-flex; align-items:center; gap:0.35rem;">
                                <span style="display:inline-block; width:0.4rem; height:0.4rem; border-radius:1px; background:{{ $hasTarget ? $currAoc['color'] : 'var(--cbm-text-muted)' }};"></span>
                                {{ $stnCode }}
                                @if(!empty($stn['extra']))
                                    <span style="font-size:0.6rem; font-weight:700; padding:0.05rem 0.3rem; border-radius:3px; background:rgba(56,189,248,0.15); color:#38bdf8;" title="Station di luar 18 station kapasitas">EXTRA</span>
                                @endif
                            </span>
                        </td>
                        <td style="padding:0.45rem 0.75rem; text-align:center; font-weight:{{ $hasTarget ? '800' : '500' }}; color:{{ $hasTarget ? '#38bdf8' : 'var(--cbm-text-muted)' }};">
                            {{ $hasTarget ? $stn['target'].' '.$streamUnit : '-' }}
                        </td>
                        <td style="padding:0.45rem 0.75rem; text-align:center; font-weight:{{ $hasActivity ? '700' : '500' }};">
                            {{ $stn['deploy'] ?: '-' }}
                        </td>
                        <td style="padding:0.45rem 0.75rem; text-align:center; font-weight:600; color:{{ $stn['closed'] > 0 ? '#10b981' : 'var(--cbm-text-muted)' }};">
                            {{ $stn['closed'] ?: '-' }}
                        </td>
                        <td style="padding:0.45rem 0.75rem; text-align:center; font-weight:600; color:{{ $stn['open'] > 0 ? '#f59e0b' : 'var(--cbm-text-muted)' }};">
                            {{ $stn['open'] ?: '-' }}
                        </td>
                        <td style="padding:0.45rem 0.75rem; text-align:center; color:var(--cbm-text-muted);">
                            {{ $stn['cbm'] ?: '-' }}
                        </td>
                        <td style="padding:0.45rem 0.75rem; text-align:center; color:var(--cbm-text-muted);">
                            {{ $stn['painting'] ?: '-' }}
                        </td>
                        <td style="padding:0.45rem 0.75rem; text-align:center; color:{{ $stn['irr'] > 0 ? '#38bdf8' : 'var(--cbm-text-muted)' }};">
                            {{ $stn['irr'] ?: '-' }}
                        </td>
                        <td style="padding:0.45rem 0.75rem; text-align:right;">
                            @if($hasActivity)
                                <span style="font-weight:700; color:{{ $stn['rate'] >= 95 ? '#10b981' : ($stn['rate'] >= 80 ? '#f59e0b' : '#ef4444') }};">{{ $stn['rate'] }}%</span>
                            @else
                                <span style="color:var(--cbm-text-muted); opacity:0.4;">-</span>
                            @endif
                        </td>
                        <td style="padding:0.45rem 0.75rem; text-align:center;">
                            @if(! $hasActivity && ! $hasTarget)
                                <span style="font-size:0.65rem; color:var(--cbm-text-muted); opacity:0.5;">No Schedule</span>
                            @elseif($hasActivity && $stn['rate'] >= 90)
                                <span style="padding:0.1rem 0.35rem; border-radius:3px; font-size:0.65rem; font-weight:700; background:rgba(16,185,129,0.15); color:#10b981;">Optimal</span>
                            @elseif($hasActivity && $stn['open'] > 0)
                                <span style="padding:0.1rem 0.35rem; border-radius:3px; font-size:0.65rem; font-weight:700; background:rgba(245,158,11,0.15); color:#f59e0b;">Active</span>
                            @elseif($hasTarget && ! $hasActivity)
                                <span style="padding:0.1rem 0.35rem; border-radius:3px; font-size:0.65rem; font-weight:700; background:rgba(239,68,68,0.1); color:#f87171;">Pending</span>
                            @else
                                <span style="font-size:0.65rem; color:var(--cbm-text-muted);">-</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
    @endforeach
</div>
</div>
@endforeach
</div>

{{-- ════ HEATMAP TABLE CHART: DJA NSRDI (30 HARI) ════ --}}
@if(!empty($nsrdiHeatmap) && !empty($nsrdiHeatmap['dates']))
<div class="cbm-bottom-table" style="margin-bottom: 1.25rem;">
    <div class="cbm-nsrdi-hm-head">
        <div>
            <div class="cbm-nsrdi-hm-title">
                <span class="cbm-nsrdi-hm-dot"></span>
                DJA NSRDI Heatmap (30 Days)
            </div>
            <div class="cbm-nsrdi-hm-sub">
                Station deploy distribution &middot; {{ $nsrdiHeatmap['startDate'] }} &ndash; {{ $nsrdiHeatmap['endDate'] }}
            </div>
        </div>

        <div class="cbm-nsrdi-hm-chips">
            <span class="cbm-stat-chip cbm-nsrdi-hm-chip-primary">
                Total: {{ number_format($nsrdiHeatmap['grandTotal']) }} Deployed
            </span>
            <span class="cbm-stat-chip cbm-nsrdi-hm-chip-muted">
                {{ number_format($nsrdiHeatmap['activeStations'] ?? count($nsrdiHeatmap['stationTotals'])) }} Stations
            </span>
            @if(($nsrdiHeatmap['unassignedCount'] ?? 0) > 0)
                <span class="cbm-stat-chip cbm-nsrdi-hm-chip-muted"
                      title="DJA NSRDI tanpa informasi Plan/Act Station tidak dimasukkan ke station mana pun agar tidak menggelembungkan data station.">
                    Tanpa STA: {{ number_format($nsrdiHeatmap['unassignedCount']) }}
                </span>
            @endif

            <div class="cbm-nsrdi-hm-legend">
                <span>Min</span>
                <span class="cbm-nsrdi-hm-legend-swatch" style="background:#dcfce7;border:1px solid rgba(0,0,0,0.1);" title="Min deploy"></span>
                <span class="cbm-nsrdi-hm-legend-swatch" style="background:#86efac;"></span>
                <span class="cbm-nsrdi-hm-legend-swatch" style="background:#22c55e;"></span>
                <span class="cbm-nsrdi-hm-legend-swatch" style="background:#15803d;"></span>
                <span class="cbm-nsrdi-hm-legend-swatch" style="background:#14532d;" title="Max deploy"></span>
                <span>Max</span>
            </div>
        </div>
    </div>

    @php
        $maxDeploy = max(1, (int) ($nsrdiHeatmap['maxDeploy'] ?? 1));
        $maxDateTotal = max(1, (int) ($nsrdiHeatmap['maxDateTotal'] ?? 1));
        $monthGroups = $nsrdiHeatmap['monthGroups'] ?? [];
        $getHeatColor = function(int $val, int $max) {
            if ($val <= 0) {
                return [
                    'bg' => 'transparent',
                    'color' => 'var(--cbm-text-sub)',
                    'border' => 'transparent',
                    'text' => '-',
                ];
            }
            $ratio = $max > 1 ? pow(min(1.0, $val / $max), 0.45) : 1.0;
            $r = (int) round(220 - (200 * $ratio));
            $g = (int) round(252 - (169 * $ratio));
            $b = (int) round(231 - (186 * $ratio));
            $textColor = $ratio > 0.45 ? '#ffffff' : '#064e3b';
            $border = $ratio > 0.45 ? 'rgba(255,255,255,0.2)' : 'rgba(0,0,0,0.08)';

            return [
                'bg' => "rgb({$r}, {$g}, {$b})",
                'color' => $textColor,
                'border' => $border,
                'text' => (string) $val,
            ];
        };
    @endphp

    <div class="cbm-nsrdi-hm-scroll">
        <table class="cbm-nsrdi-hm-table">
            <thead>
                @if(!empty($monthGroups))
                <tr>
                    <th rowspan="2" class="cbm-nsrdi-hm-sticky-left">Station</th>
                    @foreach($monthGroups as $mgIdx => $mg)
                        <th colspan="{{ $mg['colspan'] }}" class="cbm-nsrdi-hm-month-th {{ $mgIdx > 0 ? 'is-month-start' : '' }}">
                            {{ $mg['label'] }}
                        </th>
                    @endforeach
                    <th rowspan="2" class="cbm-nsrdi-hm-sticky-right">Total</th>
                </tr>
                @endif
                <tr>
                    @if(empty($monthGroups))
                        <th class="cbm-nsrdi-hm-sticky-left">Station</th>
                    @endif
                    @foreach($nsrdiHeatmap['dates'] as $idx => $d)
                        @php
                            $prevMonth = $idx > 0 ? ($nsrdiHeatmap['dates'][$idx - 1]['month_key'] ?? null) : null;
                            $isMonthStart = $prevMonth !== null && ($d['month_key'] ?? null) !== $prevMonth;
                        @endphp
                        <th class="cbm-nsrdi-hm-day-th {{ $d['is_today'] ? 'is-today' : ($d['is_weekend'] ? 'is-weekend' : '') }} {{ $isMonthStart ? 'is-month-start' : '' }}"
                            title="{{ $d['label'] }}">
                            <div class="cbm-nsrdi-hm-weekday">{{ $d['weekday'] }}</div>
                            <div class="cbm-nsrdi-hm-daynum">{{ $d['day'] }}</div>
                        </th>
                    @endforeach
                    @if(empty($monthGroups))
                        <th class="cbm-nsrdi-hm-sticky-right">Total</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($nsrdiHeatmap['stationTotals'] as $stn => $stnTotal)
                <tr>
                    <td class="cbm-nsrdi-hm-sticky-left">
                        <span class="cbm-nsrdi-hm-station">
                            <span class="cbm-nsrdi-hm-station-sq"></span>
                            {{ $stn }}
                        </span>
                    </td>

                    @foreach($nsrdiHeatmap['dates'] as $idx => $d)
                        @php
                            $val = $nsrdiHeatmap['matrix'][$stn][$d['raw']] ?? 0;
                            $cell = $getHeatColor($val, $maxDeploy);
                            $prevMonth = $idx > 0 ? ($nsrdiHeatmap['dates'][$idx - 1]['month_key'] ?? null) : null;
                            $isMonthStart = $prevMonth !== null && ($d['month_key'] ?? null) !== $prevMonth;
                        @endphp
                        <td class="{{ $d['is_today'] ? 'is-today' : ($d['is_weekend'] ? 'is-weekend' : '') }} {{ $isMonthStart ? 'is-month-start' : '' }}">
                            @if($val > 0)
                                <div class="cbm-nsrdi-hm-pill"
                                     style="background:{{ $cell['bg'] }};color:{{ $cell['color'] }};border:1px solid {{ $cell['border'] }};"
                                     title="Station {{ $stn }}: {{ $val }} deploy pada {{ $d['label'] }}">
                                    {{ $val }}
                                </div>
                            @else
                                <span class="cbm-nsrdi-hm-empty">-</span>
                            @endif
                        </td>
                    @endforeach

                    <td class="cbm-nsrdi-hm-sticky-right cbm-nsrdi-hm-row-total">
                        {{ number_format($stnTotal) }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="{{ count($nsrdiHeatmap['dates']) + 2 }}" class="cbm-nsrdi-hm-empty-state">
                        Tidak ada data DJA NSRDI pada rentang 30 hari ini.
                    </td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td class="cbm-nsrdi-hm-sticky-left" style="color:var(--cbm-text);text-transform:uppercase;">
                        TOTAL
                    </td>

                    @foreach($nsrdiHeatmap['dates'] as $idx => $d)
                        @php
                            $dTotal = $nsrdiHeatmap['dateTotals'][$d['raw']] ?? 0;
                            $cell = $getHeatColor($dTotal, $maxDateTotal);
                            $prevMonth = $idx > 0 ? ($nsrdiHeatmap['dates'][$idx - 1]['month_key'] ?? null) : null;
                            $isMonthStart = $prevMonth !== null && ($d['month_key'] ?? null) !== $prevMonth;
                        @endphp
                        <td class="{{ $d['is_today'] ? 'is-today' : '' }} {{ $isMonthStart ? 'is-month-start' : '' }}">
                            @if($dTotal > 0)
                                <div class="cbm-nsrdi-hm-pill"
                                     style="background:{{ $cell['bg'] }};color:{{ $cell['color'] }};border:1px solid {{ $cell['border'] }};"
                                     title="Total All Stations: {{ $dTotal }} deployed on {{ $d['label'] }}">
                                    {{ $dTotal }}
                                </div>
                            @else
                                <span class="cbm-nsrdi-hm-empty">-</span>
                            @endif
                        </td>
                    @endforeach

                    <td class="cbm-nsrdi-hm-sticky-right cbm-nsrdi-hm-grand-total">
                        {{ number_format($nsrdiHeatmap['grandTotal']) }}
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endif

{{-- Open Codes & Reasons (WO & NSRDI Only) + Top Defect / Problem --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%, 300px),1fr));gap:1rem;margin-bottom:1.25rem;">
    {{-- Card 1: Open Codes & Reasons (WO & NSRDI Only - DMI Excluded) --}}
    <div class="cbm-table-card" style="padding:1.25rem;border-radius:1rem;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.75rem;">
            <div>
                <div style="font-size:0.875rem;font-weight:700;color:var(--cbm-text);display:flex;align-items:center;gap:0.5rem;">
                    <span style="display:inline-block;width:0.5rem;height:0.5rem;border-radius:9999px;background:#f59e0b;"></span>
                    Open Codes &amp; Reasons
                </div>
                <div style="font-size:0.7rem;color:var(--cbm-text-muted);margin-top:0.15rem;">Holding code frequencies</div>
            </div>
            <span style="font-size:0.75rem;font-weight:700;background:rgba(245,158,11,0.15);color:#d97706;padding:0.2rem 0.5rem;border-radius:9999px;">
                {{ count($stats['open_details'] ?? []) }} Open
            </span>
        </div>
        
        {{-- Holding Codes Frequency Chips --}}
        <div style="margin-bottom:0.875rem;">
            <div style="font-size:0.7rem;font-weight:700;color:var(--cbm-text-muted);text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.375rem;">Holding Codes Frequency:</div>
            <div style="display:flex;flex-wrap:wrap;gap:0.375rem;">
                @forelse($stats['open_codes'] ?? [] as $code => $count)
                    <span style="display:inline-flex;align-items:center;gap:0.375rem;padding:0.25rem 0.625rem;border-radius:9999px;background:rgba(245,158,11,0.1);color:#d97706;font-size:0.75rem;font-weight:700;border:1px solid rgba(245,158,11,0.25);">
                        <span>{{ $code }}</span>
                        <span style="background:rgba(245,158,11,0.25);padding:0.05rem 0.375rem;border-radius:9999px;font-size:0.7rem;">{{ $count }}</span>
                    </span>
                @empty
                    <span style="font-size:0.75rem;color:var(--cbm-text-muted);font-style:italic;">All WO &amp; NSRDI tasks closed / No open items</span>
                @endforelse
            </div>
        </div>

        {{-- Stations with Open Tasks --}}
        <div style="margin-bottom:0.875rem;">
            <div style="font-size:0.7rem;font-weight:700;color:var(--cbm-text-muted);text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.375rem;">Stations with Open Tasks:</div>
            <div style="display:flex;flex-wrap:wrap;gap:0.375rem;">
                @forelse($stats['open_stations_count'] ?? [] as $stn => $count)
                    <span style="display:inline-flex;align-items:center;gap:0.375rem;padding:0.25rem 0.625rem;border-radius:9999px;background:rgba(59,130,246,0.1);color:#2563eb;font-size:0.75rem;font-weight:700;border:1px solid rgba(59,130,246,0.2);">
                        <span>{{ $stn }}</span>
                        <span style="background:rgba(59,130,246,0.2);padding:0.05rem 0.375rem;border-radius:9999px;font-size:0.7rem;">{{ $count }}</span>
                    </span>
                @empty
                    <span style="font-size:0.75rem;color:var(--cbm-text-muted);font-style:italic;">No open tasks at stations</span>
                @endforelse
            </div>
        </div>

        {{-- Quick Items Table (Compact) --}}
        @if(!empty($stats['open_details']))
        <div>
            <div style="font-size:0.7rem;font-weight:700;color:var(--cbm-text-muted);text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.375rem;">Open Items Detail:</div>
            <div style="max-height:12rem;overflow-y:auto;border:1px solid var(--cbm-card-border);border-radius:0.5rem;">
                <table style="width:100%;font-size:0.725rem;border-collapse:collapse;">
                    <thead style="background:var(--cbm-bg-subtle);position:sticky;top:0;z-index:1;">
                        <tr style="border-bottom:1px solid var(--cbm-card-border);color:var(--cbm-text-muted);text-align:left;">
                            <th style="padding:0.35rem 0.5rem;">Type</th>
                            <th style="padding:0.35rem 0.5rem;">Doc No</th>
                            <th style="padding:0.35rem 0.5rem;">A/C</th>
                            <th style="padding:0.35rem 0.5rem;">Sta</th>
                            <th style="padding:0.35rem 0.5rem;">Code</th>
                            <th style="padding:0.35rem 0.5rem;">Reason / Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stats['open_details'] as $item)
                        <tr style="border-bottom:1px solid var(--cbm-divider);">
                            <td style="padding:0.35rem 0.5rem;">
                                <span style="font-weight:700;font-size:0.65rem;padding:0.1rem 0.35rem;border-radius:3px;background:{{ $item['type'] === 'WO' ? 'rgba(59,130,246,0.15)' : 'rgba(99,102,241,0.15)' }};color:{{ $item['type'] === 'WO' ? '#3b82f6' : '#6366f1' }};">
                                    {{ $item['type'] }}
                                </span>
                            </td>
                            <td style="padding:0.35rem 0.5rem;font-weight:600;">{{ $item['doc_no'] }}</td>
                            <td style="padding:0.35rem 0.5rem;color:var(--cbm-text-muted);">{{ $item['reg'] }}</td>
                            <td style="padding:0.35rem 0.5rem;font-weight:700;">{{ $item['station'] }}</td>
                            <td style="padding:0.35rem 0.5rem;">
                                <span style="font-weight:700;color:#d97706;">{{ $item['code'] }}</span>
                            </td>
                            <td style="padding:0.35rem 0.5rem;color:var(--cbm-text-muted);max-width:12rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $item['reason'] }}">
                                {{ $item['reason'] }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    {{-- Card 2: Top 10–15 Defects by AOC & Per Aircraft Section / Area --}}
    @php
        $topDefectsAoc = $stats['top_defects_aoc'] ?? ['items' => ($stats['top_defects'] ?? []), 'areas' => [], 'total_defects' => 0, 'aoc_totals' => []];
        $topDefectItems = $topDefectsAoc['items'] ?? [];
        $topDefectAreas = $topDefectsAoc['areas'] ?? [];
        $aocBadges = \App\Services\Analytics\TopDefectsByAocService::AOC_BADGES;
        $maxDefectCount = ! empty($topDefectItems) ? max(1, (int) ($topDefectItems[0]['count'] ?? 1)) : 1;
        $maxAreaCount = ! empty($topDefectAreas) ? max(1, (int) ($topDefectAreas[0]['count'] ?? 1)) : 1;
    @endphp
    <div class="cbm-table-card" style="padding:1.25rem;border-radius:1rem;" x-data="{ viewMode: 'items', limit: 15 }">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;margin-bottom:0.65rem;">
            <div style="font-size:0.875rem;font-weight:700;color:var(--cbm-text);display:flex;align-items:center;gap:0.5rem;">
                <span style="display:inline-block;width:0.5rem;height:0.5rem;border-radius:9999px;background:#3b82f6;"></span>
                Top Defects by AOC &amp; Area
                @if(($topDefectsAoc['total_defects'] ?? 0) > 0)
                    <span style="font-size:0.7rem;font-weight:700;padding:0.1rem 0.45rem;border-radius:9999px;background:rgba(59,130,246,0.12);color:#2563eb;">
                        {{ number_format((int) $topDefectsAoc['total_defects']) }} findings
                    </span>
                @endif
            </div>
            <div style="display:flex;align-items:center;gap:0.35rem;flex-wrap:wrap;">
                <div style="display:inline-flex;align-items:center;gap:0.2rem;background:var(--cbm-bg-subtle);padding:0.15rem;border-radius:0.5rem;border:1px solid var(--cbm-card-border);">
                    <button type="button" @click="viewMode = 'items'" :style="{ background: viewMode === 'items' ? '#0f172a' : 'transparent', color: viewMode === 'items' ? '#fff' : 'var(--cbm-text-muted)' }" style="border:0;border-radius:0.35rem;padding:0.18rem 0.5rem;font-size:0.68rem;font-weight:700;cursor:pointer;">Per Defect</button>
                    <button type="button" @click="viewMode = 'areas'" :style="{ background: viewMode === 'areas' ? '#0f172a' : 'transparent', color: viewMode === 'areas' ? '#fff' : 'var(--cbm-text-muted)' }" style="border:0;border-radius:0.35rem;padding:0.18rem 0.5rem;font-size:0.68rem;font-weight:700;cursor:pointer;">Per Bagian</button>
                </div>
                <div x-show="viewMode === 'items'" style="display:inline-flex;align-items:center;gap:0.2rem;background:var(--cbm-bg-subtle);padding:0.15rem;border-radius:0.5rem;border:1px solid var(--cbm-card-border);">
                    <button type="button" @click="limit = 10" :style="{ background: limit === 10 ? '#2563eb' : 'transparent', color: limit === 10 ? '#fff' : 'var(--cbm-text-muted)' }" style="border:0;border-radius:0.35rem;padding:0.18rem 0.45rem;font-size:0.68rem;font-weight:700;cursor:pointer;">Top 10</button>
                    <button type="button" @click="limit = 15" :style="{ background: limit === 15 ? '#2563eb' : 'transparent', color: limit === 15 ? '#fff' : 'var(--cbm-text-muted)' }" style="border:0;border-radius:0.35rem;padding:0.18rem 0.45rem;font-size:0.68rem;font-weight:700;cursor:pointer;">Top 15</button>
                </div>
            </div>
        </div>

        @if(! empty($topDefectsAoc['aoc_totals']))
            <div style="display:flex;flex-wrap:wrap;gap:0.35rem;margin-bottom:0.75rem;padding-bottom:0.6rem;border-bottom:1px solid var(--cbm-divider);">
                @foreach($topDefectsAoc['aoc_totals'] as $aocCode => $aocTotal)
                    @if($aocTotal > 0)
                        @php $badge = $aocBadges[$aocCode] ?? $aocBadges['OTHER']; @endphp
                        <span style="display:inline-flex;align-items:center;gap:0.3rem;padding:0.18rem 0.5rem;border-radius:9999px;font-size:0.68rem;font-weight:700;background:{{ $badge['bg'] }};color:{{ $badge['fg'] }};border:1px solid {{ $badge['border'] }};" title="{{ $badge['label'] }}">
                            <span>{{ $aocCode }}</span>
                            <span style="opacity:0.85;">{{ number_format((int) $aocTotal) }}</span>
                        </span>
                    @endif
                @endforeach
            </div>
        @endif

        {{-- Mode 1: Top 10–15 Per Defect Item --}}
        <div x-show="viewMode === 'items'" style="display:flex;flex-direction:column;gap:0.65rem;max-height:26rem;overflow-y:auto;padding-right:0.2rem;">
            @forelse($topDefectItems as $idx => $defect)
                @php
                    $barWidth = round(((int) ($defect['count'] ?? 0) / $maxDefectCount) * 100, 1);
                    $aocBreak = $defect['aoc_breakdown'] ?? [];
                    $topStas = $defect['top_stations'] ?? [];
                @endphp
                <div x-show="{{ $idx }} < limit" style="padding:0.45rem 0.55rem;border-radius:0.6rem;background:var(--cbm-bg-subtle);border:1px solid var(--cbm-divider);">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;font-size:0.75rem;font-weight:700;margin-bottom:0.25rem;">
                        <div style="display:flex;align-items:center;gap:0.4rem;min-width:0;">
                            <span style="display:inline-flex;align-items:center;justify-content:center;width:1.3rem;height:1.3rem;border-radius:0.35rem;background:{{ $idx < 3 ? 'rgba(239,68,68,0.14)' : 'rgba(59,130,246,0.12)' }};color:{{ $idx < 3 ? '#dc2626' : '#2563eb' }};font-size:0.66rem;font-weight:800;flex-shrink:0;">
                                #{{ $defect['rank'] ?? ($idx + 1) }}
                            </span>
                            <span style="color:var(--cbm-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $defect['defect'] ?? $defect['category'] }}">
                                {{ $defect['defect'] ?? $defect['category'] }}
                            </span>
                        </div>
                        <span style="color:var(--cbm-text-muted);font-size:0.72rem;white-space:nowrap;">
                            <strong style="color:var(--cbm-text);">{{ number_format((int) ($defect['count'] ?? 0)) }}</strong> ({{ $defect['pct'] ?? 0 }}%)
                        </span>
                    </div>

                    <div style="height:0.32rem;border-radius:9999px;background:var(--cbm-divider);overflow:hidden;margin-bottom:0.4rem;">
                        <div style="height:100%;width:{{ $barWidth }}%;border-radius:9999px;background:{{ $idx < 3 ? 'var(--cbm-status-danger)' : 'var(--cbm-blue)' }};"></div>
                    </div>

                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.3rem;">
                        <div style="display:flex;flex-wrap:wrap;gap:0.25rem;">
                            @foreach($aocBreak as $aocCode => $aocCnt)
                                @php $badge = $aocBadges[$aocCode] ?? $aocBadges['OTHER']; @endphp
                                <span style="display:inline-flex;align-items:center;gap:0.2rem;padding:0.08rem 0.4rem;border-radius:0.35rem;font-size:0.65rem;font-weight:700;background:{{ $badge['bg'] }};color:{{ $badge['fg'] }};border:1px solid {{ $badge['border'] }};" title="{{ $badge['label'] }}">
                                    {{ $aocCode }} <strong>{{ $aocCnt }}</strong>
                                </span>
                            @endforeach
                        </div>
                        @if(! empty($topStas))
                            <div style="font-size:0.63rem;color:var(--cbm-text-muted);font-weight:600;">
                                STA:
                                @foreach(array_slice($topStas, 0, 3, true) as $staCode => $staCnt)
                                    <span>{{ $staCode }} ({{ $staCnt }})</span>@if(! $loop->last) &middot; @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div style="font-size:0.75rem;color:var(--cbm-text-muted);font-style:italic;text-align:center;padding:1rem 0;">No defect findings recorded in this period</div>
            @endforelse
        </div>

        {{-- Mode 2: Defect Per Bagian / Area Pesawat (Seat, Lavatory, Window, Ceiling, Overhead Bin, Floor, etc.) --}}
        <div x-show="viewMode === 'areas'" x-cloak style="display:flex;flex-direction:column;gap:0.65rem;max-height:26rem;overflow-y:auto;padding-right:0.2rem;">
            @forelse($topDefectAreas as $aIdx => $area)
                @php
                    $aBarWidth = round(((int) ($area['count'] ?? 0) / $maxAreaCount) * 100, 1);
                    $aAocs = $area['aoc_breakdown'] ?? [];
                    $aSub = $area['top_defects'] ?? [];
                @endphp
                <div style="padding:0.5rem 0.6rem;border-radius:0.6rem;background:var(--cbm-bg-subtle);border:1px solid var(--cbm-divider);">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;font-size:0.76rem;font-weight:700;margin-bottom:0.25rem;">
                        <div style="display:flex;align-items:center;gap:0.4rem;min-width:0;">
                            <span style="display:inline-flex;align-items:center;justify-content:center;width:1.3rem;height:1.3rem;border-radius:0.35rem;background:{{ $aIdx < 3 ? 'rgba(239,68,68,0.14)' : 'rgba(14,165,233,0.14)' }};color:{{ $aIdx < 3 ? '#dc2626' : '#0284c7' }};font-size:0.66rem;font-weight:800;flex-shrink:0;">
                                #{{ $area['rank'] ?? ($aIdx + 1) }}
                            </span>
                            <span style="color:var(--cbm-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $area['area'] }}</span>
                        </div>
                        <span style="color:var(--cbm-text-muted);font-size:0.72rem;white-space:nowrap;">
                            <strong style="color:var(--cbm-text);">{{ number_format((int) ($area['count'] ?? 0)) }}</strong> ({{ $area['pct'] ?? 0 }}%)
                        </span>
                    </div>

                    <div style="height:0.32rem;border-radius:9999px;background:var(--cbm-divider);overflow:hidden;margin-bottom:0.38rem;">
                        <div style="height:100%;width:{{ $aBarWidth }}%;border-radius:9999px;background:{{ $aIdx < 3 ? 'var(--cbm-status-danger)' : 'var(--cbm-blue)' }};"></div>
                    </div>

                    <div style="display:flex;flex-wrap:wrap;gap:0.25rem;margin-bottom:0.3rem;">
                        @foreach($aAocs as $aocCode => $aocCnt)
                            @php $badge = $aocBadges[$aocCode] ?? $aocBadges['OTHER']; @endphp
                            <span style="display:inline-flex;align-items:center;gap:0.2rem;padding:0.08rem 0.4rem;border-radius:0.35rem;font-size:0.65rem;font-weight:700;background:{{ $badge['bg'] }};color:{{ $badge['fg'] }};border:1px solid {{ $badge['border'] }};" title="{{ $badge['label'] }}">
                                {{ $aocCode }} <strong>{{ $aocCnt }}</strong>
                            </span>
                        @endforeach
                    </div>

                    @if(! empty($aSub))
                        <div style="font-size:0.64rem;color:var(--cbm-text-muted);line-height:1.4;">
                            Dominan:
                            @foreach($aSub as $subName => $subCnt)
                                <strong style="color:var(--cbm-text);">{{ $subName }}</strong> ({{ $subCnt }})@if(! $loop->last) &middot; @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div style="font-size:0.75rem;color:var(--cbm-text-muted);font-style:italic;text-align:center;padding:1rem 0;">No section breakdown recorded in this period</div>
            @endforelse
        </div>
    </div>
</div>
@if($has('cml') || $has('ict'))
{{-- ════ SECTION: CML & ICT ════ --}}
<div id="sec-cml-ict" class="cbm-section-title cbm-section" style="scroll-margin-top: 8.125rem;">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:0.875rem;height:0.875rem;"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z" clip-rule="evenodd"/></svg>
    {{ $has('cml') && $has('ict') ? 'CML & ICT Findings' : ($has('cml') ? 'CML' : 'ICT Findings') }}
</div>

<div class="cbm-stats-grid">
    @if($has('cml'))
    {{-- CML --}}
    <div class="cbm-stat-card cbm-sc-purple">
        <div class="cbm-stat-top">
            <div class="cbm-stat-label">Total CML</div>
            <div class="cbm-stat-icon cbm-si-purple">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M3.375 4.5C2.339 4.5 1.5 5.34 1.5 6.375V13.5h12V6.375c0-1.036-.84-1.875-1.875-1.875h-8.25zM13.5 15h-12v2.625c0 1.035.84 1.875 1.875 1.875h.375a3 3 0 116 0h3a.75.75 0 00.75-.75V15z"/><path d="M8.25 19.5a1.5 1.5 0 10-3 0 1.5 1.5 0 003 0zM15.75 6.75a.75.75 0 00-.75.75v11.25c0 .087.015.17.042.248a3 3 0 015.958.464c.853-.175 1.522-.935 1.464-1.883a18.845 18.845 0 00-3.414-9.787 2.037 2.037 0 00-1.6-.773H15.75z"/><path d="M19.5 19.5a1.5 1.5 0 10-3 0 1.5 1.5 0 003 0z"/></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ $cmlData['total'] ?? 0 }}</div>
        <div class="cbm-stat-sub-row">
            <span class="cbm-stat-chip">Closed: {{ $cmlData['closed'] ?? 0 }}</span>
            <span class="cbm-stat-chip">Open: {{ $cmlData['open'] ?? 0 }}</span>
        </div>
    </div>

    @endif

    @if($has('ict'))
    {{-- ICT Total --}}
    <div class="cbm-stat-card cbm-sc-rose">
        <div class="cbm-stat-top">
            <div class="cbm-stat-label">ICT Findings {{ $periodNow }}</div>
            <div class="cbm-stat-icon cbm-si-rose">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M11.47 3.84a.75.75 0 011.06 0l8.69 8.69a.75.75 0 101.06-1.06l-8.689-8.69a2.25 2.25 0 00-3.182 0l-8.69 8.69a.75.75 0 001.061 1.06l8.69-8.69z" /><path d="M12 5.432l8.159 8.159c.03.03.06.058.091.086v6.198c0 1.035-.84 1.875-1.875 1.875H15a.75.75 0 01-.75-.75v-4.5a.75.75 0 00-.75-.75h-3a.75.75 0 00-.75.75V21a.75.75 0 01-.75.75H5.625a1.875 1.875 0 01-1.875-1.875v-6.198a2.29 2.29 0 00.091-.086L12 5.43z" /></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ $ictData['total'] ?? 0 }}</div>
        <div class="cbm-stat-sub-row">
            <span class="cbm-stat-chip">Open: {{ $ictData['open'] ?? 0 }}</span>
            <span class="cbm-stat-chip">Closed: {{ $ictData['closed'] ?? 0 }}</span>
        </div>
    </div>

    {{-- ICT Overall Open --}}
    <div class="cbm-stat-card cbm-sc-indigo">
        <div class="cbm-stat-top">
            <div class="cbm-stat-label">ICT Open (All-time)</div>
            <div class="cbm-stat-icon cbm-si-indigo">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd"/></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ $stats['overall']['ict_open'] ?? 0 }}</div>
        <div class="cbm-stat-sub-row">
            <span class="cbm-stat-chip">Total: {{ $stats['overall']['ict'] ?? 0 }}</span>
        </div>
    </div>
    @endif
</div>
@if($has('ict'))
    @include('livewire.partials.dashboard-ict-summary')
@endif
@endif

@if($has('ac'))
{{-- ════ SECTION: AIRCRAFT CLEANING ════ --}}
<div id="sec-ac" class="cbm-section-title cbm-section" style="scroll-margin-top: 8.125rem;">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:0.875rem;height:0.875rem;"><path d="M6.3 2.841A1.5 1.5 0 004 4.11V15.89a1.5 1.5 0 002.3 1.269l9.344-5.89a1.5 1.5 0 000-2.538L6.3 2.84z"/></svg>
    Aircraft Cleaning
</div>

{{-- AC Summary Card --}}
<div class="cbm-stats-grid" style="grid-template-columns: 1fr; margin-bottom: .75rem;">
    <div class="cbm-stat-card cbm-sc-teal" style="padding: 1.25rem;">
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap: 1rem;">
            <div style="display:flex; align-items:center; gap: 1.25rem;">
                <div class="cbm-stat-icon cbm-si-teal" style="width:3rem;height:3rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:1.5rem;height:1.5rem;"><path fill-rule="evenodd" d="M6.32 2.577a49.255 49.255 0 0111.36 0c1.497.174 2.57 1.46 2.57 2.93V21a.75.75 0 01-1.085.67L12 18.089l-7.165 3.583A.75.75 0 013.75 21V5.507c0-1.47 1.073-2.756 2.57-2.93z" clip-rule="evenodd"/></svg>
                </div>
                <div>
                    <div style="font-size:.75rem;font-weight:700;color:var(--cbm-text-muted);text-transform:uppercase;letter-spacing:.07em;">Aircraft Cleaning &middot; {{ $periodNow }}</div>
                    <div style="font-size:2.5rem;font-weight:800;color:var(--cbm-text);line-height:1;letter-spacing:-.02em;">{{ $acData['total'] ?? 0 }}</div>
                </div>
            </div>
            <div style="min-width:min(100%,14rem);flex:1;max-width:22rem;">
                <div class="cbm-stat-sub-row">
                    <span class="cbm-stat-chip">Closed: {{ $acClosed }}</span>
                    <span class="cbm-stat-chip">Open: {{ $acOpen }}</span>
                </div>
                <div class="cbm-progress-bar-wrap">
                    <div class="cbm-progress-label"><span>Close Rate</span><span>{{ $acCloseRate }}%</span></div>
                    <div class="cbm-progress-track"><div class="cbm-progress-fill" style="width:{{ $acCloseRate }}%;background:var(--cbm-status-success);"></div></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- AC Type Cards --}}
<div class="cbm-ac-type-grid">
    {{-- General Cleaning --}}
    <div class="cbm-ac-card">
        <div class="cbm-ac-card-header">
            <div class="cbm-ac-type-badge" style="background:rgba(34,197,94,.15);color:#22c55e;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:0.6875rem;height:0.6875rem;"><path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401z" clip-rule="evenodd"/></svg>
                GC
            </div>
            <span style="font-size:.75rem;color:var(--cbm-text-muted);font-weight:600;">General Cleaning</span>
        </div>
        <div class="cbm-ac-stat-row">
            <div class="cbm-ac-big-num">{{ $acData['gc_total'] ?? 0 }}</div>
            <div class="cbm-ac-sub-col">
                <span class="cbm-ac-sub-item" style="color:#10b981;">Closed {{ $acData['gc_closed'] ?? 0 }}</span>
                <span class="cbm-ac-sub-item" style="color:#ef4444;">Open {{ $acData['gc_open'] ?? 0 }}</span>
            </div>
        </div>
    </div>

    {{-- DCI --}}
    <div class="cbm-ac-card">
        <div class="cbm-ac-card-header">
            <div class="cbm-ac-type-badge" style="background:rgba(6,182,212,.15);color:#06b6d4;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:0.6875rem;height:0.6875rem;"><path d="M6.3 2.841A1.5 1.5 0 004 4.11V15.89a1.5 1.5 0 002.3 1.269l9.344-5.89a1.5 1.5 0 000-2.538L6.3 2.84z"/></svg>
                DCI
            </div>
            <span style="font-size:.75rem;color:var(--cbm-text-muted);font-weight:600;">Deep Cleaning Interior</span>
        </div>
        <div class="cbm-ac-stat-row">
            <div class="cbm-ac-big-num">{{ $acData['dci_total'] ?? 0 }}</div>
            <div class="cbm-ac-sub-col">
                <span class="cbm-ac-sub-item" style="color:#10b981;">Closed {{ $acData['dci_closed'] ?? 0 }}</span>
                <span class="cbm-ac-sub-item" style="color:#ef4444;">Open {{ $acData['dci_open'] ?? 0 }}</span>
            </div>
        </div>
    </div>

    {{-- DCE --}}
    <div class="cbm-ac-card">
        <div class="cbm-ac-card-header">
            <div class="cbm-ac-type-badge" style="background:rgba(99,102,241,.15);color:#6366f1;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:0.6875rem;height:0.6875rem;"><path d="M6.3 2.841A1.5 1.5 0 004 4.11V15.89a1.5 1.5 0 002.3 1.269l9.344-5.89a1.5 1.5 0 000-2.538L6.3 2.84z"/></svg>
                DCE
            </div>
            <span style="font-size:.75rem;color:var(--cbm-text-muted);font-weight:600;">Deep Cleaning Exterior</span>
        </div>
        <div class="cbm-ac-stat-row">
            <div class="cbm-ac-big-num">{{ $acData['dce_total'] ?? 0 }}</div>
            <div class="cbm-ac-sub-col">
                <span class="cbm-ac-sub-item" style="color:#10b981;">Closed {{ $acData['dce_closed'] ?? 0 }}</span>
                <span class="cbm-ac-sub-item" style="color:#ef4444;">Open {{ $acData['dce_open'] ?? 0 }}</span>
            </div>
        </div>
    </div>

    {{-- Transit Cleaning --}}
    <div class="cbm-ac-card">
        <div class="cbm-ac-card-header">
            <div class="cbm-ac-type-badge" style="background:rgba(251,146,60,.15);color:#fb923c;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:0.6875rem;height:0.6875rem;"><path d="M6.3 2.841A1.5 1.5 0 004 4.11V15.89a1.5 1.5 0 002.3 1.269l9.344-5.89a1.5 1.5 0 000-2.538L6.3 2.84z"/></svg>
                TC
            </div>
            <span style="font-size:.75rem;color:var(--cbm-text-muted);font-weight:600;">Transit Cleaning</span>
        </div>
        <div class="cbm-ac-stat-row">
            <div class="cbm-ac-big-num">{{ $acData['tc_total'] ?? 0 }}</div>
            <div class="cbm-ac-sub-col">
                <span class="cbm-ac-sub-item" style="color:#10b981;">Closed {{ $acData['tc_closed'] ?? 0 }}</span>
                <span class="cbm-ac-sub-item" style="color:#ef4444;">Open {{ $acData['tc_open'] ?? 0 }}</span>
            </div>
        </div>
    </div>
</div>

@endif

@if($has('ims'))
<!-- INVENTORY & REPAIR -->
<div id="sec-ims" class="cbm-section-title cbm-section" style="scroll-margin-top: 8.125rem;">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:1.2rem;height:1.2rem;"><path fill-rule="evenodd" d="M3 6a3 3 0 013-3h12a3 3 0 013 3v12a3 3 0 01-3 3H6a3 3 0 01-3-3V6zm4.5 7.5a.75.75 0 01.75.75v2.25a.75.75 0 01-1.5 0v-2.25a.75.75 0 01.75-.75zm3.75-1.5a.75.75 0 00-1.5 0v4.5a.75.75 0 001.5 0V12zm3.75-1.5a.75.75 0 01.75.75v6a.75.75 0 01-1.5 0v-6a.75.75 0 01.75-.75z" clip-rule="evenodd" /></svg>
    Inventory Management & Repair
</div>
<div class="cbm-stats-grid-6">
    <!-- Transaksi Masuk -->
    <div class="cbm-stat-card cbm-sc-teal">
        <div class="cbm-stat-top">
            <span class="cbm-stat-label">Stock In ({{ $periodNow }})</span>
            <div class="cbm-stat-icon cbm-si-teal">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ number_format($stats['ims']['in']) }}</div>
        <div class="cbm-stat-sub-row"><span class="cbm-stat-chip">Total Tx: {{ number_format($stats['ims']['transactions']) }}</span></div>
    </div>
    
    <!-- Transaksi Keluar -->
    <div class="cbm-stat-card cbm-sc-rose">
        <div class="cbm-stat-top">
            <span class="cbm-stat-label">Stock Out ({{ $periodNow }})</span>
            <div class="cbm-stat-icon cbm-si-rose">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" /></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ number_format($stats['ims']['out']) }}</div>
        <div class="cbm-stat-sub-row"><span class="cbm-stat-chip">Total Tx: {{ number_format($stats['ims']['transactions']) }}</span></div>
    </div>

    <!-- Repair Waiting -->
    <div class="cbm-stat-card cbm-sc-orange">
        <div class="cbm-stat-top">
            <span class="cbm-stat-label">Repair Waiting</span>
            <div class="cbm-stat-icon cbm-si-orange">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ number_format($stats['ims']['repair_waiting']) }}</div>
        <div class="cbm-stat-sub-row"><span class="cbm-stat-chip">In Queue</span></div>
    </div>

    <!-- Repair In Progress -->
    <div class="cbm-stat-card cbm-sc-blue">
        <div class="cbm-stat-top">
            <span class="cbm-stat-label">Repair Process</span>
            <div class="cbm-stat-icon cbm-si-blue">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437l1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.022h-.008v-.022z" /></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ number_format($stats['ims']['repair_progress']) }}</div>
        <div class="cbm-stat-sub-row"><span class="cbm-stat-chip">Workshop</span></div>
    </div>

    <!-- Repair Completed -->
    <div class="cbm-stat-card cbm-sc-green">
        <div class="cbm-stat-top">
            <span class="cbm-stat-label">Repair Done</span>
            <div class="cbm-stat-icon cbm-si-green">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </div>
        </div>
        <div class="cbm-stat-value">{{ number_format($stats['ims']['repair_completed']) }}</div>
        <div class="cbm-stat-sub-row"><span class="cbm-stat-chip">{{ $periodNow }}</span></div>
    </div>
</div>

@endif

@include('livewire.partials.dashboard-operational-support')

{{-- ════ CHARTS ROW 1: Station Charts ════ --}}
<div id="sec-charts" class="cbm-section-title cbm-section" style="scroll-margin-top: 8.125rem;">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:0.875rem;height:0.875rem;"><path d="M15.98 1.804a1 1 0 00-1.96 0l-.24 1.192a1 1 0 01-.784.785l-1.192.24a1 1 0 000 1.962l1.192.24a1 1 0 01.785.785l.24 1.192a1 1 0 001.962 0l.24-1.192a1 1 0 01.785-.785l1.192-.24a1 1 0 000-1.962l-1.192-.24a1 1 0 01-.785-.785l-.24-1.192zM6.949 5.684a1 1 0 00-1.898 0l-.683 2.051a1 1 0 01-.633.633l-2.051.683a1 1 0 000 1.898l2.051.683a1 1 0 01.633.633l.683 2.051a1 1 0 001.898 0l.683-2.051a1 1 0 01.633-.633l2.051-.683a1 1 0 000-1.898l-2.051-.683a1 1 0 01-.633-.633L6.95 5.684z"/></svg>
    Operational Analytics &amp; Trends
</div>

@if(!empty($advancedAnalytics))
{{-- ════ ADVANCED OPERATIONAL ANALYTICS SUITE ════ --}}
<div x-data="{ activeAdvTab: 'trends' }" style="margin-top: .5rem; margin-bottom: 2rem;">
    {{-- Subtabs Header --}}
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.75rem; margin-bottom:.85rem;">
        <div>
            <div style="font-size:.9rem; font-weight:800; color:var(--cbm-text); display:flex; align-items:center; gap:.45rem;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:1.15rem;height:1.15rem;color:var(--cbm-accent);"><path fill-rule="evenodd" d="M3 6a3 3 0 013-3h12a3 3 0 013 3v12a3 3 0 01-3 3H6a3 3 0 01-3-3V6zm4.5 9a1.5 1.5 0 100-3 1.5 1.5 0 000 3zm7 0a1.5 1.5 0 100-3 1.5 1.5 0 000 3zm2.5-7.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zm-7 0a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z" clip-rule="evenodd"/></svg>
                <span>Operational Analytics</span>
            </div>
            <div style="font-size:.72rem; color:var(--cbm-text-muted);">
                Ringkasan tren beban kerja, rasio penyelesaian per station, dan durasi pengerjaan.
            </div>
        </div>

        {{-- Subtabs Bar --}}
        <div class="cbm-subtabs-nav" style="margin-bottom:0;">
            <button type="button" class="cbm-subtab-btn" :class="{ 'active': activeAdvTab === 'trends' }" @click="activeAdvTab = 'trends'; $nextTick(() => { window.cbmResizeAdvCharts && window.cbmResizeAdvCharts(); })">
                Trends &amp; Distribution
            </button>
            <button type="button" class="cbm-subtab-btn" :class="{ 'active': activeAdvTab === 'risk' }" @click="activeAdvTab = 'risk'; $nextTick(() => { window.cbmResizeAdvCharts && window.cbmResizeAdvCharts(); })">
                Risk &amp; Efficiency
            </button>
            <button type="button" class="cbm-subtab-btn" :class="{ 'active': activeAdvTab === 'timeline' }" @click="activeAdvTab = 'timeline'; $nextTick(() => { window.cbmResizeAdvCharts && window.cbmResizeAdvCharts(); })">
                Matrix &amp; Timeline
            </button>
        </div>
    </div>

    {{-- SUBTAB 1: TRENDS & DISTRIBUTION --}}
    <div x-show="activeAdvTab === 'trends'"
         x-transition:enter="cbm-fade-enter"
         x-transition:enter-start="cbm-fade-enter-start"
         x-transition:enter-end="cbm-fade-enter-end"
         x-cloak>
        <div class="cbm-charts-row" style="margin-bottom:1rem;">
            {{-- 2. 100% Stacked Bar Chart --}}
            <div class="cbm-chart-card">
                <div class="cbm-card-header">
                    <div>
                        <div class="cbm-card-title">Closed vs Open per Station</div>
                        <div class="cbm-card-sub">Porsi task closed dan open per station</div>
                    </div>
                </div>
                <div class="cbm-chart-container" wire:ignore wire:key="cbm-adv-bar100-{{ $period }}">
                    <canvas id="adv-stacked-bar-100-chart" height="230"
                        data-labels='@json($advancedAnalytics["stacked_bar_100"]["labels"] ?? [])'
                        data-closed='@json($advancedAnalytics["stacked_bar_100"]["closed"] ?? [])'
                        data-open='@json($advancedAnalytics["stacked_bar_100"]["open"] ?? [])'
                        data-raw='@json($advancedAnalytics["stacked_bar_100"]["raw"] ?? [])'>
                    </canvas>
                </div>
            </div>
        </div>

        {{-- 3. Stepped Area Chart --}}
        <div class="cbm-chart-card" style="margin-bottom:1rem;">
            <div class="cbm-card-header">
                <div>
                    <div class="cbm-card-title">Inbound vs Closed</div>
                    <div class="cbm-card-sub">Akumulasi task masuk dan selesai dalam periode ini</div>
                </div>
            </div>
            <div class="cbm-chart-container" wire:ignore wire:key="cbm-adv-step-{{ $period }}">
                <canvas id="adv-stepped-area-chart" height="210"
                    data-labels='@json($advancedAnalytics["stepped_area"]["labels"] ?? [])'
                    data-inbound='@json($advancedAnalytics["stepped_area"]["inbound"] ?? [])'
                    data-closed='@json($advancedAnalytics["stepped_area"]["closed"] ?? [])'>
                </canvas>
            </div>
        </div>
    </div>

    {{-- SUBTAB 2: RISK & EFFICIENCY --}}
    <div x-show="activeAdvTab === 'risk'"
         x-transition:enter="cbm-fade-enter"
         x-transition:enter-start="cbm-fade-enter-start"
         x-transition:enter-end="cbm-fade-enter-end"
         x-cloak>
        <div class="cbm-charts-row" style="margin-bottom:1rem;">
            {{-- 4. Bubble Chart --}}
            <div class="cbm-chart-card">
                <div class="cbm-card-header">
                    <div>
                        <div class="cbm-card-title">Workload vs Backlog Age</div>
                        <div class="cbm-card-sub">Kanan = volume task tinggi, atas = WO Open sudah lama, besar = jumlah Open</div>
                    </div>
                </div>
                <div class="cbm-chart-container" wire:ignore wire:key="cbm-adv-bubble-{{ $period }}">
                    <canvas id="adv-bubble-chart" height="230"
                        data-bubbles='@json($advancedAnalytics["bubble_chart"] ?? [])'>
                    </canvas>
                </div>
            </div>

            {{-- 5. KPI achievement (KPI Scorecard targets) --}}
            <x-kd-styles />
            @if(! empty($advancedAnalytics['kpi_chart']))
                <x-kd-chart :config="$advancedAnalytics['kpi_chart']" height="16rem" />
            @else
                <div class="cbm-chart-card"><div class="cbm-card-title">KPI Achievement</div><div class="cbm-card-sub" style="margin-top:.5rem;">Belum ada data KPI untuk bulan ini.</div></div>
            @endif
        </div>

        {{-- 6. Candlestick / Turnaround Box Range --}}
        <div class="cbm-chart-card" style="margin-bottom:1rem;">
            <div class="cbm-card-header">
                <div>
                    <div class="cbm-card-title">WO Man-Hours per Category</div>
                    <div class="cbm-card-sub">Rentang jam kerja per kategori WO dalam periode ini: min, Q1, median, max</div>
                </div>
            </div>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap:1rem; padding-top:.5rem;">
                @if(empty($advancedAnalytics['candlestick']))<div class="cbm-card-sub">Belum ada WO dengan jam kerja pada periode ini.</div>@endif
                @foreach($advancedAnalytics['candlestick'] as $c)
                <div style="background:var(--cbm-bg-subtle); border:1px solid var(--cbm-card-border); border-radius:.75rem; padding:.85rem 1rem;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:.5rem;">
                        <span style="font-weight:700; font-size:.825rem; color:var(--cbm-text);">{{ $c['name'] }}</span>
                        <span style="font-size:.72rem; color:var(--cbm-text-muted);">
                            Median: <strong style="color:var(--cbm-accent);">{{ $c['median'] }} hrs</strong>
                        </span>
                    </div>
                    @php
                        $maxRange = max(4.0, max(array_column($advancedAnalytics['candlestick'], 'max') ?: [18]));
                        $leftPct = min(95, round(($c['min'] / $maxRange) * 100, 1));
                        $rightPct = min(98, round(($c['max'] / $maxRange) * 100, 1));
                        $widthPct = max(3, $rightPct - $leftPct);
                        $q1Pct = min(95, round(($c['q1'] / $maxRange) * 100, 1));
                        $medPct = min(96, round(($c['median'] / $maxRange) * 100, 1));
                        $boxWidthPct = max(4, $medPct - $q1Pct);
                    @endphp
                    <div style="position:relative; height:24px; display:flex; align-items:center; background:var(--cbm-divider); border-radius:4px; padding:0 4px; margin-bottom:.5rem;">
                        <div style="position:absolute; left:{{ $leftPct }}%; width:{{ $widthPct }}%; height:2px; background:var(--cbm-text-muted); opacity:.45;"></div>
                        <div style="position:absolute; left:{{ $leftPct }}%; height:10px; width:2px; background:var(--cbm-text-muted);"></div>
                        <div style="position:absolute; left:{{ $rightPct }}%; height:10px; width:2px; background:var(--cbm-text-muted);"></div>
                        <div style="position:absolute; left:{{ $q1Pct }}%; width:{{ $boxWidthPct }}%; height:14px; background:rgba(59,130,246,.35); border:1px solid #3b82f6; border-radius:2px;"></div>
                        <div style="position:absolute; left:{{ $medPct }}%; height:18px; width:3px; background:#10b981; border-radius:1px; transform:translateX(-50%);"></div>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-size:.675rem; color:var(--cbm-text-muted);">
                        <span>Min: {{ $c['min'] }}h</span>
                        <span>Q1: {{ $c['q1'] }}h</span>
                        <span style="color:#10b981; font-weight:700;">Median: {{ $c['median'] }}h</span>
                        <span>Max: {{ $c['max'] }}h</span>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- SUBTAB 3: MATRIX & TIMELINE --}}
    <div x-show="activeAdvTab === 'timeline'"
         x-transition:enter="cbm-fade-enter"
         x-transition:enter-start="cbm-fade-enter-start"
         x-transition:enter-end="cbm-fade-enter-end"
         x-cloak>
        <div class="cbm-charts-row" style="margin-bottom:1rem;">
            {{-- 7. Heatmap --}}
            <div class="cbm-chart-card">
                <div class="cbm-card-header">
                    <div>
                        <div class="cbm-card-title">Cleaning Workload by Day &amp; Shift</div>
                        <div class="cbm-card-sub">Beban relatif per hari dan shift; 100% = sel tersibuk dalam periode ini</div>
                    </div>
                </div>
                @if(empty($advancedAnalytics['heatmap']['matrix']))<div class="cbm-card-sub" style="padding:.5rem 0;">Belum ada data cleaning pada periode ini.</div>@endif
                <div class="cbm-heatmap-wrap">
                    <table class="cbm-heatmap-table">
                        <thead>
                            <tr>
                                <th style="text-align:left;min-width:70px;">Day</th>
                                @foreach($advancedAnalytics['heatmap']['shifts'] as $shift)
                                    <th>{{ $shift }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($advancedAnalytics['heatmap']['matrix'] as $day => $vals)
                            <tr>
                                <td class="header-col">{{ $day }}</td>
                                @foreach($vals as $idx => $val)
                                    @php
                                        $alpha = round(0.12 + ($val / 100) * 0.78, 2);
                                        $bg = $val >= 90 ? "rgba(239, 68, 68, {$alpha})" : ($val >= 75 ? "rgba(245, 158, 11, {$alpha})" : "rgba(59, 130, 246, {$alpha})");
                                        $cellTxt = $val >= 75 ? "#ffffff" : "var(--cbm-text)";
                                    @endphp
                                    <td>
                                        <div class="cbm-heatmap-cell" style="background: {{ $bg }}; color: {{ $cellTxt }};">
                                            <span>{{ $val }}%</span>
                                            <span style="font-size:.62rem;opacity:.8;font-weight:600;">Load</span>
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- 8. Annotated Timeline --}}
            <div class="cbm-chart-card">
                <div class="cbm-card-header">
                    <div>
                        <div class="cbm-card-title">Recent Events</div>
                        <div class="cbm-card-sub">Kejadian operasional terbaru</div>
                    </div>
                </div>
                <div class="cbm-timeline-wrap" style="padding-top:.5rem;">
                    @if(empty($advancedAnalytics['annotated_timeline']))<div class="cbm-card-sub">Belum ada kejadian tercatat.</div>@endif
                    @foreach($advancedAnalytics['annotated_timeline'] as $item)
                    <div class="cbm-timeline-node">
                        <div class="cbm-timeline-dot" style="background: {{ $item['status_tone'] }};"></div>
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:.35rem; flex-wrap:wrap; gap:.5rem;">
                            <div style="display:flex; align-items:center; gap:.5rem;">
                                <span style="font-family:monospace; font-weight:800; font-size:.78rem; padding:.15rem .45rem; border-radius:.35rem; background:var(--cbm-bg-subtle); border:1px solid var(--cbm-divider); color:var(--cbm-text);">{{ $item['time'] }}</span>
                                <span style="font-weight:700; font-size:.825rem; color:var(--cbm-text);">{{ $item['title'] }}</span>
                            </div>
                            <div style="display:flex; align-items:center; gap:.4rem;">
                                <span style="font-size:.68rem; font-weight:700; padding:.15rem .45rem; border-radius:9999px; background:var(--cbm-bg-subtle); border:1px solid var(--cbm-divider); color:var(--cbm-text-muted);">{{ $item['category'] }}</span>
                                <span style="font-size:.68rem; font-weight:800; padding:.15rem .45rem; border-radius:9999px; background:{{ $item['status_tone'] }}22; color:{{ $item['status_tone'] }}; border:1px solid {{ $item['status_tone'] }}44;">{{ $item['status'] }}</span>
                            </div>
                        </div>
                        <div style="font-size:.73rem; color:var(--cbm-text-muted); line-height:1.45;">
                            {{ $item['desc'] }}
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 9. Table Chart Matrix (with Sparklines) --}}
        <div class="cbm-chart-card" style="margin-bottom:1rem;">
            <div class="cbm-card-header">
                <div>
                    <div class="cbm-card-title">Station Performance</div>
                    <div class="cbm-card-sub">Perbandingan penyelesaian task dan tren 6 periode terakhir per station</div>
                </div>
                <span class="cbm-stat-chip" style="color:#10b981;">Station Matrix</span>
            </div>
            <div class="cbm-table-chart-wrap">
                <table class="cbm-table-chart">
                    <thead>
                        <tr>
                            <th>Station</th>
                            <th>Total Tasks</th>
                            <th>Closed</th>
                            <th>Open</th>
                            <th>Close Rate</th>
                            <th style="min-width:110px;">6-Period Trend</th>
                            <th>SLA Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($advancedAnalytics['table_chart'] as $row)
                        <tr>
                            <td><strong style="font-size:.875rem;color:var(--cbm-accent);">{{ $row['station'] }}</strong></td>
                            <td>{{ $row['total'] }}</td>
                            <td style="color:#10b981;font-weight:700;">{{ $row['closed'] }}</td>
                            <td style="color:#ef4444;font-weight:700;">{{ $row['open'] }}</td>
                            <td>
                                <div style="display:flex; align-items:center; gap:.5rem;">
                                    <div style="flex:1; height:6px; background:var(--cbm-divider); border-radius:3px; overflow:hidden; max-width:60px;">
                                        <div style="width:{{ min(100, $row['rate']) }}%; height:100%; background:{{ $row['tone'] }}; border-radius:3px;"></div>
                                    </div>
                                    <span style="font-weight:700; color:{{ $row['tone'] }};">{{ $row['rate'] }}%</span>
                                </div>
                            </td>
                            <td>
                                {!! $renderSpark($row['spark'], $row['tone']) !!}
                            </td>
                            <td>
                                <span style="font-size:.7rem; font-weight:800; padding:.2rem .5rem; border-radius:9999px; background:{{ $row['tone'] }}18; color:{{ $row['tone'] }}; border:1px solid {{ $row['tone'] }}33;">
                                    {{ $row['status'] }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endif

@php
    $period = $this->effectivePeriod();
    $stationStats   = $stats['stationStats']   ?? [];
    $stationLabels  = array_keys($stationStats);
    $stationWo      = array_map(fn($s) => ($s['details']['wo']['closed'] ?? 0) + ($s['details']['wo']['open'] ?? 0), array_values($stationStats));
    $stationDmi     = array_map(fn($s) => ($s['details']['dmi']['closed'] ?? 0) + ($s['details']['dmi']['open'] ?? 0), array_values($stationStats));
    $stationNsrdi   = array_map(fn($s) => ($s['details']['nsrdi']['closed'] ?? 0) + ($s['details']['nsrdi']['open'] ?? 0), array_values($stationStats));
    $stationGc      = array_map(fn($s) => ($s['details']['ac_gc']['closed'] ?? 0) + ($s['details']['ac_gc']['open'] ?? 0), array_values($stationStats));
    $stationDci     = array_map(fn($s) => ($s['details']['ac_dci']['closed'] ?? 0) + ($s['details']['ac_dci']['open'] ?? 0), array_values($stationStats));
    $stationDce     = array_map(fn($s) => ($s['details']['ac_dce']['closed'] ?? 0) + ($s['details']['ac_dce']['open'] ?? 0), array_values($stationStats));
    $stationTc      = array_map(fn($s) => ($s['details']['ac_tc']['closed'] ?? 0) + ($s['details']['ac_tc']['open'] ?? 0), array_values($stationStats));
    $stationDetails = array_column(array_values($stationStats), 'details');

    $trendLabels    = $stats['trendLabels']    ?? [];
    $trendCmlClosed = $stats['trendCmlClosed'] ?? [];
    $trendAcTotal   = $stats['trendAcTotal']   ?? [];
    $trendDja       = $stats['trendDja']       ?? [];
    $trendUnplanned = $stats['trendUnplanned'] ?? [];

    $dClosedTotal = $dja['closed']       ?? 0;
    $dOpenTotal   = $dja['open']         ?? 0;
    $uTotal       = ($unplanned['wo_total'] ?? 0) + ($unplanned['dmi_total'] ?? 0) + ($unplanned['nsrdi_total'] ?? 0);
    $totalKeseluruhan = $dClosedTotal + $dOpenTotal + $uTotal;
@endphp

@if($has('dja'))
<div class="cbm-charts-row">
    {{-- Bar Chart: DJA per Station --}}
    <div class="cbm-chart-card" x-data="{
        activeScope: 'dja',
        activeType: 'all',
        setScope(s) {
            this.activeScope = s;
            if (window.updateStationBarChart) window.updateStationBarChart(this.activeScope, this.activeType);
        },
        setType(t) {
            this.activeType = t;
            if (window.updateStationBarChart) window.updateStationBarChart(this.activeScope, this.activeType);
        }
    }">
        <div class="cbm-card-header" style="flex-wrap:wrap;gap:0.75rem;">
            <div>
                <div class="cbm-card-title">DJA &amp; Unplanned by Station</div>
                <div class="cbm-card-sub">Deploy, Closed &amp; Open per Station &middot; {{ $periodNow }}</div>
            </div>
            
            <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                {{-- Scope Switcher --}}
                <div class="cbm-subtabs-nav" style="margin-bottom:0;padding:0.2rem;gap:0.25rem;">
                    <button type="button" class="cbm-subtab-btn" :class="{ 'active': activeScope === 'dja' }" @click="setScope('dja')">DJA</button>
                    <button type="button" class="cbm-subtab-btn" :class="{ 'active': activeScope === 'consolidated' }" @click="setScope('consolidated')">DJA + Unplanned</button>
                </div>

                {{-- Type Filter --}}
                <div class="cbm-subtabs-nav" style="margin-bottom:0;padding:0.2rem;gap:0.25rem;">
                    <button type="button" class="cbm-subtab-btn" :class="{ 'active': activeType === 'all' }" @click="setType('all')">All</button>
                    <button type="button" class="cbm-subtab-btn" :class="{ 'active': activeType === 'wo' }" @click="setType('wo')">WO</button>
                    <button type="button" class="cbm-subtab-btn" :class="{ 'active': activeType === 'nsrdi' }" @click="setType('nsrdi')">NSRDI</button>
                    <button type="button" class="cbm-subtab-btn" :class="{ 'active': activeType === 'dmi' }" @click="setType('dmi')">DMI</button>
                </div>

                {{-- Legend --}}
                <div class="cbm-legend" style="margin-left:0.25rem;">
                    <div class="cbm-legend-item"><div class="cbm-legend-dot" style="background:#10b981;"></div>Closed</div>
                    <div class="cbm-legend-item"><div class="cbm-legend-dot" style="background:#f59e0b;"></div>Open</div>
                </div>
            </div>
        </div>

        <div class="cbm-chart-container" wire:ignore wire:key="cbm-ig-1-{{ $period }}">
            <canvas id="cbm-bar-chart" height="210"
                data-stations='@json($stats['stations_list'] ?? [])'
                data-grid='@json($stats['station_grid'] ?? [])'
                data-scope="dja"
                data-type="all">
            </canvas>
        </div>
    </div>

    {{-- Donut: Status Keseluruhan --}}
    <div class="cbm-chart-card">
        <div class="cbm-card-header">
            <div>
                <div class="cbm-card-title">Overall Status</div>
                <div class="cbm-card-sub">DJA Closed, Open &amp; Unplanned</div>
            </div>
        </div>
        <div class="cbm-donut-wrap" wire:ignore wire:key="cbm-ig-2-{{ $period }}">
            <div style="position:relative;width:9.375rem;height:9.375rem;margin:0 auto;">
                <canvas id="cbm-donut-chart"
                    data-closed="{{ $dClosedTotal }}"
                    data-open="{{ $dOpenTotal }}"
                    data-unplanned="{{ $uTotal }}"
                    data-total="{{ $totalKeseluruhan }}">
                </canvas>
                <div class="cbm-donut-center">
                    <div class="cbm-donut-center-value">{{ $totalKeseluruhan }}</div>
                    <div class="cbm-donut-center-label">Total</div>
                </div>
            </div>
        </div>
        <div class="cbm-donut-legend">
            <div>
                <div class="cbm-donut-legend-item">
                    <span class="cbm-dli-left"><span class="cbm-dli-dot" style="background:#34d399;"></span>DJA Closed</span>
                    <span class="cbm-dli-val">{{ $dClosedTotal }}</span>
                </div>
            </div>
            <div>
                <div class="cbm-donut-legend-item">
                    <span class="cbm-dli-left"><span class="cbm-dli-dot" style="background:#f87171;"></span>DJA Open</span>
                    <span class="cbm-dli-val">{{ $dOpenTotal }}</span>
                </div>
            </div>
            <div>
                <div class="cbm-donut-legend-item">
                    <span class="cbm-dli-left"><span class="cbm-dli-dot" style="background:#818cf8;"></span>Unplanned</span>
                    <span class="cbm-dli-val">{{ $uTotal }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

{{-- Charts Row 2: Trend + AC per Station --}}
<div class="cbm-charts-row">
    {{-- Line Chart: Trend --}}
    <div class="cbm-chart-card">
        <div class="cbm-card-header">
            <div>
                <div class="cbm-card-title">Trend Overview ({{ count($trendLabels) }} {{ ['daily' => 'Days', 'weekly' => 'Weeks', 'monthly' => 'Months'][$period] }})</div>
                <div class="cbm-card-sub">{{ implode(', ', array_filter([$has('cml') ? 'CML' : null, 'DJA', 'Unplanned', $has('ac') ? 'Cleaning' : null])) }}</div>
            </div>
        </div>
        <div class="cbm-chart-container" wire:ignore wire:key="cbm-ig-3-{{ $period }}">
            <canvas id="cbm-line-chart" height="210"
                data-labels='@json($trendLabels)'
                data-cml='@json($has('cml') ? $trendCmlClosed : [])'
                data-dja='@json($trendDja)'
                data-unplanned='@json($trendUnplanned)'
                data-ac='@json($has('ac') ? $trendAcTotal : [])'></canvas>
        </div>
    </div>

    @if($has('ac'))
    {{-- AC Bar Chart per Station --}}
    <div class="cbm-chart-card">
        <div class="cbm-card-header">
            <div>
                <div class="cbm-card-title">Aircraft Cleaning by Station</div>
                <div class="cbm-card-sub">GC, DCI, DCE, TC per station</div>
            </div>
            <div class="cbm-legend">
                <div class="cbm-legend-item"><div class="cbm-legend-dot" style="background:#22c55e;"></div>GC</div>
                <div class="cbm-legend-item"><div class="cbm-legend-dot" style="background:#06b6d4;"></div>DCI</div>
                <div class="cbm-legend-item"><div class="cbm-legend-dot" style="background:#6366f1;"></div>DCE</div>
                <div class="cbm-legend-item"><div class="cbm-legend-dot" style="background:#fb923c;"></div>TC</div>
            </div>
        </div>
        <div class="cbm-chart-container" wire:ignore wire:key="cbm-ig-4-{{ $period }}">
            <canvas id="ac-bar-chart" height="210"
                data-labels='@json($stationLabels)'
                data-gc='@json($stationGc)'
                data-dci='@json($stationDci)'
                data-dce='@json($stationDce)'
                data-tc='@json($stationTc)'
                data-details='@json($stationDetails)'>
            </canvas>
        </div>
    </div>
    @endif
</div>

@if($has('ict') || $has('ac'))
{{-- Charts Row 3: ICT + AC by Operator --}}
<div class="cbm-charts-row">
    @if($has('ict'))
    {{-- ICT Daily --}}
    <div class="cbm-chart-card">
        <div class="cbm-card-header">
            <div>
                <div class="cbm-card-title">ICT by Airline ({{ $periodNow }})</div>
                <div class="cbm-card-sub">{{ $targetDateFormatted }}: Open vs Closed</div>
            </div>
        </div>
        <div class="cbm-chart-container" wire:ignore wire:key="cbm-ig-5-{{ $period }}">
            <canvas id="ict-daily-chart" height="210"
                data-labels='@json($stats["ict"]["charts"]["daily"]["labels"] ?? [])'
                data-open='@json($stats["ict"]["charts"]["daily"]["open"] ?? [])'
                data-closed='@json($stats["ict"]["charts"]["daily"]["closed"] ?? [])'>
            </canvas>
        </div>
    </div>

    @endif

    @if($has('ac'))
    {{-- AC Composition donut --}}
    <div class="cbm-chart-card">
        <div class="cbm-card-header">
            <div>
                <div class="cbm-card-title">Aircraft Cleaning Composition</div>
                <div class="cbm-card-sub">Cleaning type distribution &middot; {{ $periodNow }}</div>
            </div>
        </div>
        <div class="cbm-donut-wrap" wire:ignore wire:key="cbm-ig-6-{{ $period }}" style="margin-top:.5rem;">
            <div style="position:relative;width:9.375rem;height:9.375rem;margin:0 auto;">
                <canvas id="ac-type-donut"
                    data-gc="{{ $acData['gc_total'] ?? 0 }}"
                    data-dci="{{ $acData['dci_total'] ?? 0 }}"
                    data-dce="{{ $acData['dce_total'] ?? 0 }}"
                    data-tc="{{ $acData['tc_total'] ?? 0 }}"
                    data-total="{{ $acData['total'] ?? 0 }}">
                </canvas>
                <div class="cbm-donut-center">
                    <div class="cbm-donut-center-value">{{ $acData['total'] ?? 0 }}</div>
                    <div class="cbm-donut-center-label">Total</div>
                </div>
            </div>
        </div>
        <div class="cbm-donut-legend">
            <div class="cbm-donut-legend-item">
                <span class="cbm-dli-left"><span class="cbm-dli-dot" style="background:#22c55e;"></span>General Cleaning</span>
                <span class="cbm-dli-val">{{ $acData['gc_total'] ?? 0 }}</span>
            </div>
            <div class="cbm-donut-legend-item">
                <span class="cbm-dli-left"><span class="cbm-dli-dot" style="background:#06b6d4;"></span>Deep Cleaning Interior</span>
                <span class="cbm-dli-val">{{ $acData['dci_total'] ?? 0 }}</span>
            </div>
            <div class="cbm-donut-legend-item">
                <span class="cbm-dli-left"><span class="cbm-dli-dot" style="background:#6366f1;"></span>Deep Cleaning Exterior</span>
                <span class="cbm-dli-val">{{ $acData['dce_total'] ?? 0 }}</span>
            </div>
            <div class="cbm-donut-legend-item">
                <span class="cbm-dli-left"><span class="cbm-dli-dot" style="background:#fb923c;"></span>Transit Cleaning</span>
                <span class="cbm-dli-val">{{ $acData['tc_total'] ?? 0 }}</span>
            </div>
        </div>
    </div>
    @endif
</div>
@endif

@if($has('ict') || $has('nsrdi'))
{{-- ICT Monthly & NSRDI Overdue --}}
<div class="cbm-charts-row">
    @if($has('ict'))
    <div class="cbm-chart-card">
        <div class="cbm-card-header">
            <div>
                <div class="cbm-card-title">Monthly ICT by Airline</div>
                <div class="cbm-card-sub">This month: Open vs Closed</div>
            </div>
        </div>
        <div class="cbm-chart-container" wire:ignore wire:key="cbm-ig-7-{{ $period }}">
            <canvas id="ict-monthly-chart" height="210"
                data-labels='@json($stats["ict"]["charts"]["monthly"]["labels"] ?? [])'
                data-open='@json($stats["ict"]["charts"]["monthly"]["open"] ?? [])'
                data-closed='@json($stats["ict"]["charts"]["monthly"]["closed"] ?? [])'>
            </canvas>
        </div>
    </div>
    @endif
    @if($has('nsrdi'))
    <div class="cbm-chart-card">
        <div class="cbm-card-header">
            <div>
                <div class="cbm-card-title">Open NSRDI Overdue</div>
                <div class="cbm-card-sub">
                    NSRDI reports exceeding target due date
                    @if(!empty($stats['capacity_summary']['nsrdi_overdue_open']))
                        &middot; <span style="color:#ef4444;font-weight:700;">{{ $stats['capacity_summary']['nsrdi_overdue_open'] }} open</span>
                    @endif
                </div>
            </div>
            <a href="{{ route('modules.nsrdi-overdue') }}" wire:navigate style="font-size:.75rem;font-weight:700;color:var(--cbm-blue);text-decoration:none;">Open Module →</a>
        </div>
        <div class="cbm-chart-container" wire:ignore wire:key="cbm-ig-8-{{ $period }}">
            <canvas id="nsrdi-overdue-chart" height="210"
                data-values='@json(array_values($stats["nsrdi_overdue"] ?? []))'
                data-labels='@json(array_keys($stats["nsrdi_overdue"] ?? []))'>
            </canvas>
        </div>
    </div>
    @endif
</div>
@endif

@if($has('kpi'))
    @include('livewire.partials.dashboard-kpi')
@endif

@if($canViewIctFindings || $canViewRoomFindings)
{{-- ════ BOTTOM TABLE: Open Findings ════ --}}
<div class="cbm-bottom-table" style="margin-top: 1rem;" x-data="{ activeFindingTab: '{{ $canViewIctFindings ? 'ict' : 'room' }}' }">
    <div class="cbm-card-header" style="margin-bottom:1.125rem; flex-wrap:wrap; gap:.75rem;">
        <div>
            <div class="cbm-card-title">Open Findings</div>
            <div class="cbm-card-sub">Daftar temuan berstatus Open yang memerlukan tindak lanjut operasional</div>
        </div>
        <div style="display:flex;align-items:center;gap:.875rem;flex-wrap:wrap;">
            <div style="display:inline-flex;align-items:center;gap:0.2rem;background:var(--cbm-bg-subtle);padding:0.2rem;border-radius:0.55rem;border:1px solid var(--cbm-card-border);">
                @if($canViewIctFindings)
                    <button type="button" @click="activeFindingTab = 'ict'"
                        :style="{ background: activeFindingTab === 'ict' ? '#0f172a' : 'transparent', color: activeFindingTab === 'ict' ? '#fff' : 'var(--cbm-text-muted)' }"
                        style="display:inline-flex;align-items:center;gap:.35rem;border:0;border-radius:0.4rem;padding:0.28rem 0.65rem;font-size:0.75rem;font-weight:700;cursor:pointer;">
                        <span>ICT</span>
                        <span style="padding:.05rem .4rem;border-radius:9999px;font-size:.68rem;font-weight:800;background:rgba(59,130,246,.16);color:#60a5fa;">{{ number_format((int) ($openFindingsCounts['ict'] ?? 0)) }}</span>
                    </button>
                    <button type="button" @click="activeFindingTab = 'qaa'"
                        :style="{ background: activeFindingTab === 'qaa' ? '#0f172a' : 'transparent', color: activeFindingTab === 'qaa' ? '#fff' : 'var(--cbm-text-muted)' }"
                        style="display:inline-flex;align-items:center;gap:.35rem;border:0;border-radius:0.4rem;padding:0.28rem 0.65rem;font-size:0.75rem;font-weight:700;cursor:pointer;">
                        <span>QAA</span>
                        <span style="padding:.05rem .4rem;border-radius:9999px;font-size:.68rem;font-weight:800;background:rgba(245,158,11,.16);color:#f59e0b;">{{ number_format((int) ($openFindingsCounts['qaa'] ?? 0)) }}</span>
                    </button>
                @endif
                @if($canViewRoomFindings)
                    <button type="button" @click="activeFindingTab = 'room'"
                        :style="{ background: activeFindingTab === 'room' ? '#0f172a' : 'transparent', color: activeFindingTab === 'room' ? '#fff' : 'var(--cbm-text-muted)' }"
                        style="display:inline-flex;align-items:center;gap:.35rem;border:0;border-radius:0.4rem;padding:0.28rem 0.65rem;font-size:0.75rem;font-weight:700;cursor:pointer;">
                        <span>Room</span>
                        <span style="padding:.05rem .4rem;border-radius:9999px;font-size:.68rem;font-weight:800;background:rgba(16,185,129,.16);color:#10b981;">{{ number_format((int) ($openFindingsCounts['room'] ?? 0)) }}</span>
                    </button>
                @endif
            </div>
            <div style="display:flex;gap:.875rem;">
                @if($canViewIctFindings)
                    <a href="{{ route('modules.ict-pi') }}" style="font-size:.75rem;font-weight:700;color:var(--cbm-blue);text-decoration:none;">PI →</a>
                    <a href="{{ route('modules.ict-qaa') }}" style="font-size:.75rem;font-weight:700;color:var(--cbm-blue);text-decoration:none;">QAA →</a>
                @endif
                @if($canViewRoomFindings)
                    <a href="{{ route('modules.inspection.self-audit') }}" style="font-size:.75rem;font-weight:700;color:var(--cbm-blue);text-decoration:none;">Self Audit →</a>
                @endif
            </div>
        </div>
    </div>

    @if($canViewIctFindings)
    <div x-show="activeFindingTab === 'ict'" style="overflow-x:auto;">
        <table style="width:100%;text-align:left;border-collapse:collapse;font-size:.8375rem;">
            <thead>
                <tr style="border-bottom:1px solid var(--cbm-divider);color:var(--cbm-text-muted);font-size:.65rem;text-transform:uppercase;letter-spacing:.07em;">
                    <th style="padding:.625rem .625rem;font-weight:700;">No</th>
                    <th style="padding:.625rem .625rem;font-weight:700;">Finding / Aircraft</th>
                    <th style="padding:.625rem .625rem;font-weight:700;">Airline</th>
                    <th style="padding:.625rem .625rem;font-weight:700;">Date</th>
                    <th style="padding:.625rem .625rem;font-weight:700;">Status</th>
                    <th style="padding:.625rem .625rem;font-weight:700;text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($openIctFindings ?? [] as $index => $finding)
                <tr style="border-bottom: 1px solid var(--cbm-border);" onmouseover="this.style.background='var(--cbm-nav-hover)'" onmouseout="this.style.background=''">
                    <td style="padding: .75rem .625rem; color: var(--cbm-text-muted);">{{ $index + 1 }}</td>
                    <td style="padding: .75rem .625rem;">
                        <div style="font-weight: 700; color: var(--cbm-blue); font-size:.8375rem;">{{ $finding->no_finding }} <span class="cbm-stat-chip" style="margin-left:.25rem;">{{ $finding->category ?: 'PI' }}</span></div>
                        <div style="font-size: .7rem; color: var(--cbm-text-muted); margin-top: .2rem;">Reg: {{ $finding->aircraft_registration ?: '-' }}</div>
                    </td>
                    <td style="padding: .75rem .625rem; font-size:.8rem; color:var(--cbm-text);">{{ $finding->operator ?? '-' }}</td>
                    <td style="padding: .75rem .625rem; font-size:.8rem; color:var(--cbm-text-muted);">{{ $finding->date ? \Carbon\Carbon::parse($finding->date)->format('d M Y') : '-' }}</td>
                    <td style="padding: .75rem .625rem;"><span class="cbm-badge-open">Open</span></td>
                    <td style="padding: .75rem .625rem; text-align: right;">
                        <a href="{{ route('modules.ict-pi') }}" style="color: var(--cbm-blue); font-weight: 600; font-size:.8rem; text-decoration:none;">Update →</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="padding: 1.5rem .625rem; text-align: center; color: var(--cbm-text-muted); font-size:.8125rem;">
                        Tidak ada temuan ICT berstatus Open.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div x-show="activeFindingTab === 'qaa'" x-cloak style="overflow-x:auto;">
        <table style="width:100%;text-align:left;border-collapse:collapse;font-size:.8375rem;">
            <thead>
                <tr style="border-bottom:1px solid var(--cbm-divider);color:var(--cbm-text-muted);font-size:.65rem;text-transform:uppercase;letter-spacing:.07em;">
                    <th style="padding:.625rem .625rem;font-weight:700;">No</th>
                    <th style="padding:.625rem .625rem;font-weight:700;">Finding / Aircraft</th>
                    <th style="padding:.625rem .625rem;font-weight:700;">Airline</th>
                    <th style="padding:.625rem .625rem;font-weight:700;">Date</th>
                    <th style="padding:.625rem .625rem;font-weight:700;">Status</th>
                    <th style="padding:.625rem .625rem;font-weight:700;text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($openQaaFindings ?? [] as $index => $finding)
                <tr style="border-bottom: 1px solid var(--cbm-border);" onmouseover="this.style.background='var(--cbm-nav-hover)'" onmouseout="this.style.background=''">
                    <td style="padding: .75rem .625rem; color: var(--cbm-text-muted);">{{ $index + 1 }}</td>
                    <td style="padding: .75rem .625rem;">
                        <div style="font-weight: 700; color: var(--cbm-blue); font-size:.8375rem;">{{ $finding->no_finding }} <span class="cbm-stat-chip" style="margin-left:.25rem;">{{ $finding->category ?: 'QAA' }}</span></div>
                        <div style="font-size: .7rem; color: var(--cbm-text-muted); margin-top: .2rem;">Reg: {{ $finding->aircraft_registration ?: '-' }}</div>
                    </td>
                    <td style="padding: .75rem .625rem; font-size:.8rem; color:var(--cbm-text);">{{ $finding->operator ?? '-' }}</td>
                    <td style="padding: .75rem .625rem; font-size:.8rem; color:var(--cbm-text-muted);">{{ $finding->date ? \Carbon\Carbon::parse($finding->date)->format('d M Y') : '-' }}</td>
                    <td style="padding: .75rem .625rem;"><span class="cbm-badge-open">Open</span></td>
                    <td style="padding: .75rem .625rem; text-align: right;">
                        <a href="{{ route('modules.ict-qaa') }}" style="color: var(--cbm-blue); font-weight: 600; font-size:.8rem; text-decoration:none;">Update →</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="padding: 1.5rem .625rem; text-align: center; color: var(--cbm-text-muted); font-size:.8125rem;">
                        Tidak ada temuan QAA berstatus Open.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @endif

    @if($canViewRoomFindings)
    <div x-show="activeFindingTab === 'room'" x-cloak style="overflow-x:auto;">
        <table style="width:100%;text-align:left;border-collapse:collapse;font-size:.8375rem;">
            <thead>
                <tr style="border-bottom:1px solid var(--cbm-divider);color:var(--cbm-text-muted);font-size:.65rem;text-transform:uppercase;letter-spacing:.07em;">
                    <th style="padding:.625rem .625rem;font-weight:700;">No</th>
                    <th style="padding:.625rem .625rem;font-weight:700;">Finding / Room</th>
                    <th style="padding:.625rem .625rem;font-weight:700;">STA &amp; Divisi</th>
                    <th style="padding:.625rem .625rem;font-weight:700;">Area &amp; Temuan</th>
                    <th style="padding:.625rem .625rem;font-weight:700;">Severity</th>
                    <th style="padding:.625rem .625rem;font-weight:700;">Date</th>
                    <th style="padding:.625rem .625rem;font-weight:700;">Status</th>
                    <th style="padding:.625rem .625rem;font-weight:700;text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($openRoomFindings ?? [] as $index => $defect)
                @php
                    $roomAudit = $defect->selfAudit;
                    $sev = ucfirst(strtolower(trim((string) ($defect->severity ?? 'Minor'))));
                    $sevBg = match ($sev) {
                        'Critical' => 'rgba(239,68,68,.14)',
                        'Major' => 'rgba(245,158,11,.14)',
                        default => 'rgba(59,130,246,.12)',
                    };
                    $sevColor = match ($sev) {
                        'Critical' => '#ef4444',
                        'Major' => '#d97706',
                        default => '#2563eb',
                    };
                @endphp
                <tr style="border-bottom: 1px solid var(--cbm-border);" onmouseover="this.style.background='var(--cbm-nav-hover)'" onmouseout="this.style.background=''">
                    <td style="padding: .75rem .625rem; color: var(--cbm-text-muted);">{{ $index + 1 }}</td>
                    <td style="padding: .75rem .625rem;">
                        <div style="font-weight: 700; color: var(--cbm-blue); font-size:.8375rem;">{{ $defect->no_finding ?: '-' }}</div>
                        <div style="font-size: .7rem; color: var(--cbm-text-muted); margin-top: .2rem;">
                            {{ $roomAudit?->room_name ?: '-' }}@if($roomAudit?->room_location) &middot; {{ $roomAudit->room_location }}@endif
                        </div>
                    </td>
                    <td style="padding: .75rem .625rem; font-size:.8rem; color:var(--cbm-text);">
                        <span style="font-weight:700;">{{ $roomAudit?->station ?: '-' }}</span>
                        <span class="cbm-stat-chip" style="margin-left:.25rem;">{{ $roomAudit?->schedule_type ?: '-' }}</span>
                    </td>
                    <td style="padding: .75rem .625rem;">
                        <div style="font-weight:600; font-size:.8rem; color:var(--cbm-text);">{{ $defect->checkpoint_title ?: '-' }}</div>
                        <div style="font-size:.72rem; color:var(--cbm-text-muted); margin-top:.15rem;">{{ \Illuminate\Support\Str::limit((string) ($defect->defect_description ?? '-'), 75) }}</div>
                    </td>
                    <td style="padding: .75rem .625rem;">
                        <span style="display:inline-block;padding:.18rem .5rem;border-radius:9999px;font-size:.7rem;font-weight:700;background:{{ $sevBg }};color:{{ $sevColor }};">{{ $sev }}</span>
                    </td>
                    <td style="padding: .75rem .625rem; font-size:.8rem; color:var(--cbm-text-muted);">{{ $roomAudit?->plan_date ? \Carbon\Carbon::parse($roomAudit->plan_date)->format('d M Y') : '-' }}</td>
                    <td style="padding: .75rem .625rem;"><span class="cbm-badge-open">{{ $defect->status ?: 'Open' }}</span></td>
                    <td style="padding: .75rem .625rem; text-align: right;">
                        <a href="{{ route('modules.inspection.self-audit') }}" style="color: var(--cbm-blue); font-weight: 600; font-size:.8rem; text-decoration:none;">Buka →</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="padding: 1.5rem .625rem; text-align: center; color: var(--cbm-text-muted); font-size:.8125rem;">
                        Tidak ada temuan Room Self Audit berstatus Open.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @endif
</div>
@endif

<script>
(function () {
    if (window.Chart || document.getElementById('cbm-chartjs')) return;
    var s = document.createElement('script');
    s.id = 'cbm-chartjs';
    s.src = 'https://cdn.jsdelivr.net/npm/chart.js';
    document.head.appendChild(s);
})();
</script>
<script>
var isLight = document.getElementById('cbm-html').classList.contains('cbm-light');
var charts = {};

function textColor()  { return isLight ? '#1E2238' : '#F1F3FA'; }
function mutedColor() { return isLight ? '#4B5270' : '#B4BAD4'; }
function gridColor()  { return isLight ? 'rgba(203,210,230,.55)' : 'rgba(48,54,86,.7)'; }
function tooltipBg()  { return isLight ? '#FFFFFF' : '#252943'; }

function intTicks() {
    return { stepSize:1, precision:0, callback: function(v) { return Number.isInteger(v) ? v : null; } };
}

function destroyAll() {
    Object.values(charts).forEach(function(c) { if (c) c.destroy(); });
    charts = {};
}

function makeBar(id, labels, datasets) {
    var el = document.getElementById(id);
    if (!el) return null;
    return new Chart(el.getContext('2d'), {
        type: 'bar',
        data: { labels: labels, datasets: datasets },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode:'index', intersect:false },
            plugins: {
                legend: { display:false },
                tooltip: { backgroundColor:tooltipBg(), titleColor:textColor(), bodyColor:mutedColor(), borderColor:isLight?'rgba(148,163,184,.3)':'rgba(255,255,255,.1)', borderWidth:1, padding:12, cornerRadius:10 }
            },
            scales: {
                x: { stacked:true, grid:{display:false}, ticks:{color:mutedColor(),font:{weight:'700',size:10}}, border:{display:false} },
                y: { stacked:true, grid:{color:gridColor()}, ticks:Object.assign({color:mutedColor(),font:{weight:'700'}}, intTicks()), border:{display:false} }
            }
        }
    });
}

function makeDonut(id, dataArr, colors, cutout) {
    var el = document.getElementById(id);
    if (!el) return null;
    return new Chart(el.getContext('2d'), {
        type: 'doughnut',
        data: {
            datasets: [{ data:dataArr, backgroundColor:colors, borderColor:isLight?'#eef2ff':'#0d1117', borderWidth:4, hoverOffset:8 }]
        },
        options: {
            responsive:true, maintainAspectRatio:true, cutout: cutout || '72%',
            plugins: {
                legend:{display:false},
                tooltip:{ backgroundColor:tooltipBg(), titleColor:textColor(), bodyColor:mutedColor(), borderColor:isLight?'rgba(148,163,184,.3)':'rgba(255,255,255,.1)', borderWidth:1, padding:10 }
            }
        }
    });
}

function cbmInitCharts() {
    if (typeof Chart === 'undefined') return setTimeout(cbmInitCharts, 100);
    isLight = document.getElementById('cbm-html').classList.contains('cbm-light');
    destroyAll();

    /* ─── AC Summary Donut ─── */
    var acSumEl = document.getElementById('ac-donut-summary');
    if (acSumEl) {
        charts.acSummary = makeDonut('ac-donut-summary',
            [parseInt(acSumEl.dataset.closed||0), parseInt(acSumEl.dataset.open||0)],
            ['#34d399','#f87171'], '70%');
    }

    /* ─── Station Bar Chart (DJA & Unplanned with Tab Switcher) ─── */
    var barEl = document.getElementById('cbm-bar-chart');
    if (barEl) {
        var sList = JSON.parse(barEl.dataset.stations || '[]');
        var sGrid = JSON.parse(barEl.dataset.grid || '{}');
        var curScope = barEl.dataset.scope || 'dja';
        var curType = barEl.dataset.type || 'all';

        function extractStationData(scope, type) {
            var scopeData = (sGrid[scope] && sGrid[scope][type]) ? sGrid[scope][type] : {};
            var closedArr = [];
            var openArr = [];
            sList.forEach(function(sta) {
                var item = scopeData[sta] || { deploy: 0, closed: 0, open: 0 };
                closedArr.push(item.closed || 0);
                openArr.push(item.open || 0);
            });
            return { closed: closedArr, open: openArr, gridMap: scopeData };
        }

        var initial = extractStationData(curScope, curType);
        window.cbmCurrentStationScopeData = initial.gridMap;

        var tooltipPlugin = {
            tooltip: {
                backgroundColor: tooltipBg(),
                titleColor: textColor(),
                bodyColor: mutedColor(),
                borderColor: isLight ? 'rgba(148,163,184,.3)' : 'rgba(255,255,255,.1)',
                borderWidth: 1,
                padding: 12,
                cornerRadius: 10,
                callbacks: {
                    title: function(items) {
                        return 'Station ' + (items && items[0] ? items[0].label : '');
                    },
                    afterBody: function(ctx) {
                        if (!ctx || !ctx[0]) return [];
                        var sta = ctx[0].label;
                        var map = window.cbmCurrentStationScopeData || {};
                        var item = map[sta] || { deploy: 0, closed: 0, open: 0 };
                        var rate = item.deploy > 0 ? Math.round((item.closed / item.deploy) * 100) : 0;
                        return [
                            '',
                            'Total Deploy: ' + item.deploy,
                            'Closed: ' + item.closed,
                            'Open: ' + item.open,
                            'Close Rate: ' + rate + '%'
                        ];
                    }
                }
            }
        };

        charts.bar = new Chart(barEl.getContext('2d'), {
            type: 'bar',
            data: {
                labels: sList,
                datasets: [
                    { label: 'Closed', data: initial.closed, backgroundColor: 'rgba(16,185,129,.85)', borderRadius: 4, barPercentage: 0.65, categoryPercentage: 0.75, stack: 'stn' },
                    { label: 'Open',   data: initial.open,   backgroundColor: 'rgba(245,158,11,.85)', borderRadius: 4, barPercentage: 0.65, categoryPercentage: 0.75, stack: 'stn' }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: Object.assign({ legend: { display: false } }, tooltipPlugin),
                scales: {
                    x: { stacked: true, grid: { display: false }, ticks: { color: mutedColor(), font: { weight: '700', size: 10 } }, border: { display: false } },
                    y: { stacked: true, grid: { color: gridColor() }, ticks: Object.assign({ color: mutedColor(), font: { weight: '700' } }, intTicks()), border: { display: false } }
                }
            }
        });

        window.updateStationBarChart = function(scope, type) {
            if (!charts.bar) return;
            barEl.dataset.scope = scope;
            barEl.dataset.type = type;
            var res = extractStationData(scope, type);
            window.cbmCurrentStationScopeData = res.gridMap;
            charts.bar.data.datasets[0].data = res.closed;
            charts.bar.data.datasets[1].data = res.open;
            charts.bar.update();
        };
    }

    /* ─── AC Bar Chart ─── */
    var acBarEl = document.getElementById('ac-bar-chart');
    if (acBarEl) {
        var acLabels  = JSON.parse(acBarEl.dataset.labels || '[]');
        var acGc      = JSON.parse(acBarEl.dataset.gc    || '[]');
        var acDci     = JSON.parse(acBarEl.dataset.dci   || '[]');
        var acDce     = JSON.parse(acBarEl.dataset.dce   || '[]');
        var acTc      = JSON.parse(acBarEl.dataset.tc    || '[]');
        var acDetails = JSON.parse(acBarEl.dataset.details || '[]');

        charts.acBar = new Chart(acBarEl.getContext('2d'), {
            type: 'bar',
            data: {
                labels: acLabels,
                datasets: [
                    { label:'GC',  data:acGc,  backgroundColor:'rgba(34,197,94,.85)',  borderRadius:4, barPercentage:0.65, categoryPercentage:0.75 },
                    { label:'DCI', data:acDci, backgroundColor:'rgba(6,182,212,.85)',  borderRadius:4, barPercentage:0.65, categoryPercentage:0.75 },
                    { label:'DCE', data:acDce, backgroundColor:'rgba(99,102,241,.85)', borderRadius:4, barPercentage:0.65, categoryPercentage:0.75 },
                    { label:'TC',  data:acTc,  backgroundColor:'rgba(251,146,60,.85)', borderRadius:4, barPercentage:0.65, categoryPercentage:0.75 }
                ]
            },
            options: {
                responsive:true, maintainAspectRatio:false, interaction:{mode:'index',intersect:false},
                plugins: { legend:{display:false}, tooltip:{backgroundColor:tooltipBg(),titleColor:textColor(),bodyColor:mutedColor(),borderColor:isLight?'rgba(148,163,184,.3)':'rgba(255,255,255,.1)',borderWidth:1,padding:12,cornerRadius:10} },
                scales: {
                    x: { stacked:true, grid:{display:false}, ticks:{color:mutedColor(),font:{weight:'700',size:10}}, border:{display:false} },
                    y: { stacked:true, grid:{color:gridColor()}, ticks:Object.assign({color:mutedColor(),font:{weight:'700'}}, intTicks()), border:{display:false} }
                }
            }
        });
    }

    /* ─── AC Type Donut ─── */
    var acTypeEl = document.getElementById('ac-type-donut');
    if (acTypeEl) {
        charts.acType = makeDonut('ac-type-donut',
            [parseInt(acTypeEl.dataset.gc||0), parseInt(acTypeEl.dataset.dci||0), parseInt(acTypeEl.dataset.dce||0), parseInt(acTypeEl.dataset.tc||0)],
            ['#22c55e','#06b6d4','#6366f1','#fb923c'], '70%');
    }

    /* ─── Line Chart: 7-Day Trend ─── */
    var lineEl = document.getElementById('cbm-line-chart');
    if (lineEl) {
        var lineLabels = JSON.parse(lineEl.dataset.labels || '[]');
        var lineCml = JSON.parse(lineEl.dataset.cml || '[]');
        var lineDja = JSON.parse(lineEl.dataset.dja || '[]');
        var lineUnplanned = JSON.parse(lineEl.dataset.unplanned || '[]');
        var lineAc = JSON.parse(lineEl.dataset.ac || '[]');
        var lineCtx = lineEl.getContext('2d');
        var gPurple = lineCtx.createLinearGradient(0,0,0,200); gPurple.addColorStop(0,'rgba(99,102,241,.28)'); gPurple.addColorStop(1,'rgba(99,102,241,0)');
        var gBlue   = lineCtx.createLinearGradient(0,0,0,200); gBlue.addColorStop(0,'rgba(59,130,246,.28)');  gBlue.addColorStop(1,'rgba(59,130,246,0)');
        var gRed    = lineCtx.createLinearGradient(0,0,0,200); gRed.addColorStop(0,'rgba(248,113,113,.28)');  gRed.addColorStop(1,'rgba(248,113,113,0)');
        var gTeal   = lineCtx.createLinearGradient(0,0,0,200); gTeal.addColorStop(0,'rgba(20,184,166,.28)');  gTeal.addColorStop(1,'rgba(20,184,166,0)');

        charts.line = new Chart(lineCtx, {
            type: 'line',
            data: {
                labels: lineLabels,
                datasets: [
                    { label:'CML Closed', data:lineCml, borderColor:'#6366f1', backgroundColor:gPurple, borderWidth:2.5, fill:true, tension:.4, pointRadius:4, pointBackgroundColor:'#6366f1', pointBorderColor:isLight?'#fff':'#0d1117', pointBorderWidth:2, pointHoverRadius:6 },
                    { label:'Total DJA',  data:lineDja,       borderColor:'#3b82f6', backgroundColor:gBlue,   borderWidth:2.5, fill:true, tension:.4, pointRadius:4, pointBackgroundColor:'#3b82f6', pointBorderColor:isLight?'#fff':'#0d1117', pointBorderWidth:2, pointHoverRadius:6 },
                    { label:'Unplanned',  data:lineUnplanned, borderColor:'#f87171', backgroundColor:gRed,    borderWidth:2.5, fill:true, tension:.4, pointRadius:4, pointBackgroundColor:'#f87171', pointBorderColor:isLight?'#fff':'#0d1117', pointBorderWidth:2, pointHoverRadius:6 },
                    { label:'AC Total',   data:lineAc,   borderColor:'#14b8a6', backgroundColor:gTeal,   borderWidth:2.5, fill:true, tension:.4, pointRadius:4, pointBackgroundColor:'#14b8a6', pointBorderColor:isLight?'#fff':'#0d1117', pointBorderWidth:2, pointHoverRadius:6 }
                ]
            },
            options: {
                responsive:true, maintainAspectRatio:false, interaction:{mode:'index',intersect:false},
                plugins: {
                    legend:{ display:true, position:'top', align:'end', labels:{color:mutedColor(),font:{weight:'700',size:11},boxWidth:10,usePointStyle:true,pointStyle:'circle'} },
                    tooltip:{ backgroundColor:tooltipBg(), titleColor:textColor(), bodyColor:mutedColor(), borderColor:isLight?'rgba(148,163,184,.3)':'rgba(255,255,255,.1)', borderWidth:1, padding:12, cornerRadius:10 }
                },
                scales: {
                    x:{ grid:{display:false}, ticks:{color:mutedColor(),font:{weight:'700',size:10}}, border:{display:false} },
                    y:{ grid:{color:gridColor()}, ticks:Object.assign({color:mutedColor(),font:{weight:'700'}}, intTicks()), border:{display:false}, suggestedMin:0 }
                }
            }
        });
    }

    /* ─── DJA Donut ─── */
    var donutEl = document.getElementById('cbm-donut-chart');
    if (donutEl) {
        var dClosed    = parseInt(donutEl.dataset.closed    || 0);
        var dOpen      = parseInt(donutEl.dataset.open      || 0);
        var dUnplanned = parseInt(donutEl.dataset.unplanned || 0);
        charts.donut = makeDonut('cbm-donut-chart', [dClosed, dOpen, dUnplanned], ['#34d399','#f87171','#818cf8']);
    }

    /* ─── ICT Daily Bar ─── */
    var ictDailyEl = document.getElementById('ict-daily-chart');
    if (ictDailyEl) {
        var dLabels = JSON.parse(ictDailyEl.dataset.labels || '[]');
        var dOpen   = JSON.parse(ictDailyEl.dataset.open   || '[]');
        var dClosed = JSON.parse(ictDailyEl.dataset.closed || '[]');
        charts.ictDaily = new Chart(ictDailyEl.getContext('2d'), {
            type: 'bar',
            data: { labels:dLabels, datasets: [
                { label:'Closed', data:dClosed, backgroundColor:'rgba(52,211,153,.85)', borderRadius:4, barPercentage:0.7, categoryPercentage:0.8 },
                { label:'Open',   data:dOpen,   backgroundColor:'rgba(248,113,113,.85)', borderRadius:4, barPercentage:0.7, categoryPercentage:0.8 }
            ]},
            options: {
                responsive:true, maintainAspectRatio:false,
                plugins: { legend:{display:true,position:'top',align:'end',labels:{color:mutedColor(),font:{weight:'700',size:11},usePointStyle:true,pointStyle:'circle'}}, tooltip:{backgroundColor:tooltipBg(),titleColor:textColor(),bodyColor:mutedColor(),borderColor:isLight?'rgba(148,163,184,.3)':'rgba(255,255,255,.1)',borderWidth:1,padding:12,cornerRadius:10} },
                scales: { x:{grid:{display:false},ticks:{color:mutedColor(),font:{weight:'700',size:10}},border:{display:false}}, y:{grid:{color:gridColor()},ticks:Object.assign({color:mutedColor(),font:{weight:'700'}},intTicks()),border:{display:false}} }
            }
        });
    }

    /* ─── ICT Monthly Bar ─── */
    var ictMonthlyEl = document.getElementById('ict-monthly-chart');
    if (ictMonthlyEl) {
        var mLabels = JSON.parse(ictMonthlyEl.dataset.labels || '[]');
        var mOpen   = JSON.parse(ictMonthlyEl.dataset.open   || '[]');
        var mClosed = JSON.parse(ictMonthlyEl.dataset.closed || '[]');
        charts.ictMonthly = new Chart(ictMonthlyEl.getContext('2d'), {
            type: 'bar',
            data: { labels:mLabels, datasets: [
                { label:'Closed', data:mClosed, backgroundColor:'rgba(52,211,153,.85)', borderRadius:4, barPercentage:0.7, categoryPercentage:0.8 },
                { label:'Open',   data:mOpen,   backgroundColor:'rgba(248,113,113,.85)', borderRadius:4, barPercentage:0.7, categoryPercentage:0.8 }
            ]},
            options: {
                responsive:true, maintainAspectRatio:false,
                plugins: { legend:{display:true,position:'top',align:'end',labels:{color:mutedColor(),font:{weight:'700',size:11},usePointStyle:true,pointStyle:'circle'}}, tooltip:{backgroundColor:tooltipBg(),titleColor:textColor(),bodyColor:mutedColor(),borderColor:isLight?'rgba(148,163,184,.3)':'rgba(255,255,255,.1)',borderWidth:1,padding:12,cornerRadius:10} },
                scales: { x:{grid:{display:false},ticks:{color:mutedColor(),font:{weight:'700',size:10}},border:{display:false}}, y:{grid:{color:gridColor()},ticks:Object.assign({color:mutedColor(),font:{weight:'700'}},intTicks()),border:{display:false}} }
            }
        });
    }

    /* ─── NSRDI Overdue Bar ─── */
    var nsrdiEl = document.getElementById('nsrdi-overdue-chart');
    if (nsrdiEl) {
        var nValues = JSON.parse(nsrdiEl.dataset.values || '[]');
        var nLabels = JSON.parse(nsrdiEl.dataset.labels || '[]');
        charts.nsrdiOverdue = new Chart(nsrdiEl.getContext('2d'), {
            type: 'bar',
            data: { labels:nLabels, datasets:[{ label:'Overdue', data:nValues, backgroundColor:'rgba(239,68,68,.85)', borderRadius:5, barPercentage:0.6, categoryPercentage:0.7 }]},
            options: {
                responsive:true, maintainAspectRatio:false,
                plugins: { legend:{display:false}, tooltip:{backgroundColor:tooltipBg(),titleColor:textColor(),bodyColor:mutedColor(),borderColor:isLight?'rgba(148,163,184,.3)':'rgba(255,255,255,.1)',borderWidth:1,padding:12,cornerRadius:10} },
                scales: { x:{grid:{display:false},ticks:{color:mutedColor(),font:{weight:'700',size:10}},border:{display:false}}, y:{grid:{color:gridColor()},ticks:Object.assign({color:mutedColor(),font:{weight:'700'}},intTicks()),border:{display:false}} }
            }
        });
    }

    /* ─── Advanced Stacked Area ─── */
    var advAreaEl = document.getElementById('adv-stacked-area-chart');
    if (advAreaEl) {
        var aLabels = JSON.parse(advAreaEl.dataset.labels || '[]');
        var aDja    = JSON.parse(advAreaEl.dataset.dja    || '[]');
        var aUnp    = JSON.parse(advAreaEl.dataset.unplanned || '[]');
        var aCml    = JSON.parse(advAreaEl.dataset.cml    || '[]');
        var aAc     = JSON.parse(advAreaEl.dataset.ac     || '[]');
        charts.advArea = new Chart(advAreaEl.getContext('2d'), {
            type: 'line',
            data: {
                labels: aLabels,
                datasets: [
                    { label: 'DJA (Scheduled)', data: aDja, fill: 'origin', backgroundColor: 'rgba(59,130,246,0.28)', borderColor: '#3b82f6', tension: 0.35, pointRadius: 3, borderWidth: 2 },
                    { label: 'Unplanned', data: aUnp, fill: '-1', backgroundColor: 'rgba(245,158,11,0.28)', borderColor: '#f59e0b', tension: 0.35, pointRadius: 3, borderWidth: 2 },
                    { label: 'CML', data: aCml, fill: '-1', backgroundColor: 'rgba(99,102,241,0.28)', borderColor: '#6366f1', tension: 0.35, pointRadius: 3, borderWidth: 2 },
                    { label: 'A/C Cleaning', data: aAc, fill: '-1', backgroundColor: 'rgba(16,185,129,0.28)', borderColor: '#10b981', tension: 0.35, pointRadius: 3, borderWidth: 2 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: true, position: 'top', align: 'end', labels: { color: mutedColor(), font: { weight: '700', size: 10 }, usePointStyle: true, pointStyle: 'circle' } },
                    tooltip: { backgroundColor: tooltipBg(), titleColor: textColor(), bodyColor: mutedColor(), borderColor: isLight ? 'rgba(148,163,184,.3)' : 'rgba(255,255,255,.1)', borderWidth: 1, padding: 12, cornerRadius: 10 }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: mutedColor(), font: { weight: '700', size: 10 } }, border: { display: false } },
                    y: { stacked: true, grid: { color: gridColor() }, ticks: Object.assign({ color: mutedColor(), font: { weight: '700' } }, intTicks()), border: { display: false } }
                }
            }
        });
    }

    /* ─── Advanced 100% Stacked Bar ─── */
    var advBar100El = document.getElementById('adv-stacked-bar-100-chart');
    if (advBar100El) {
        var sbLabels = JSON.parse(advBar100El.dataset.labels || '[]');
        var sbClosed = JSON.parse(advBar100El.dataset.closed || '[]');
        var sbOpen   = JSON.parse(advBar100El.dataset.open   || '[]');
        var sbRaw    = JSON.parse(advBar100El.dataset.raw    || '[]');
        charts.advBar100 = new Chart(advBar100El.getContext('2d'), {
            type: 'bar',
            data: {
                labels: sbLabels,
                datasets: [
                    { label: 'Closed %', data: sbClosed, backgroundColor: 'rgba(16,185,129,0.85)', borderRadius: 4, barPercentage: 0.65, categoryPercentage: 0.75 },
                    { label: 'Open %',   data: sbOpen,   backgroundColor: 'rgba(239,68,68,0.85)',  borderRadius: 4, barPercentage: 0.65, categoryPercentage: 0.75 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: true, position: 'top', align: 'end', labels: { color: mutedColor(), font: { weight: '700', size: 10 }, usePointStyle: true, pointStyle: 'circle' } },
                    tooltip: {
                        backgroundColor: tooltipBg(), titleColor: textColor(), bodyColor: mutedColor(),
                        borderColor: isLight ? 'rgba(148,163,184,.3)' : 'rgba(255,255,255,.1)', borderWidth: 1, padding: 12, cornerRadius: 10,
                        callbacks: {
                            label: function(ctx) {
                                var idx = ctx.dataIndex;
                                var raw = sbRaw[idx] || {};
                                var val = ctx.raw;
                                return ctx.dataset.label + ': ' + val + '% (' + (ctx.datasetIndex === 0 ? (raw.closed||0) : (raw.open||0)) + ' / ' + (raw.total||0) + ' job)';
                            }
                        }
                    }
                },
                scales: {
                    x: { stacked: true, grid: { display: false }, ticks: { color: mutedColor(), font: { weight: '700', size: 10 } }, border: { display: false } },
                    y: { stacked: true, max: 100, grid: { color: gridColor() }, ticks: { color: mutedColor(), font: { weight: '700' }, callback: function(v){ return v + '%'; } }, border: { display: false } }
                }
            }
        });
    }

    /* ─── Advanced Stepped Area ─── */
    var advStepEl = document.getElementById('adv-stepped-area-chart');
    if (advStepEl) {
        var stepLabels  = JSON.parse(advStepEl.dataset.labels  || '[]');
        var stepInbound = JSON.parse(advStepEl.dataset.inbound || '[]');
        var stepClosed  = JSON.parse(advStepEl.dataset.closed  || '[]');
        charts.advStep = new Chart(advStepEl.getContext('2d'), {
            type: 'line',
            data: {
                labels: stepLabels,
                datasets: [
                    { label: 'Kumulatif Masuk (Inbound)', data: stepInbound, stepped: 'before', fill: true, backgroundColor: 'rgba(59,130,246,0.18)', borderColor: '#3b82f6', borderWidth: 2.5, pointRadius: 4, pointBackgroundColor: '#3b82f6' },
                    { label: 'Kumulatif Selesai (Closed)', data: stepClosed, stepped: 'before', fill: true, backgroundColor: 'rgba(16,185,129,0.18)', borderColor: '#10b981', borderWidth: 2.5, pointRadius: 4, pointBackgroundColor: '#10b981' }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: true, position: 'top', align: 'end', labels: { color: mutedColor(), font: { weight: '700', size: 10 }, usePointStyle: true, pointStyle: 'circle' } },
                    tooltip: { backgroundColor: tooltipBg(), titleColor: textColor(), bodyColor: mutedColor(), borderColor: isLight ? 'rgba(148,163,184,.3)' : 'rgba(255,255,255,.1)', borderWidth: 1, padding: 12, cornerRadius: 10 }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: mutedColor(), font: { weight: '700', size: 10 } }, border: { display: false } },
                    y: { grid: { color: gridColor() }, ticks: Object.assign({ color: mutedColor(), font: { weight: '700' } }, intTicks()), border: { display: false } }
                }
            }
        });
    }

    /* ─── Advanced Bubble Chart ─── */
    var advBubbleEl = document.getElementById('adv-bubble-chart');
    if (advBubbleEl) {
        var rawBubbles = JSON.parse(advBubbleEl.dataset.bubbles || '[]');
        var bPoints = rawBubbles.map(function(b) {
            return { x: b.x, y: b.y, r: b.r, station: b.station, open: b.open };
        });
        var bColors = rawBubbles.map(function(b) { return b.color || '#3b82f6'; });
        charts.advBubble = new Chart(advBubbleEl.getContext('2d'), {
            type: 'bubble',
            data: {
                datasets: [{
                    label: 'Station Risk & Aging',
                    data: bPoints,
                    backgroundColor: bColors.map(function(c) { return c + '55'; }),
                    borderColor: bColors,
                    borderWidth: 2,
                    hoverRadius: 4
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: tooltipBg(), titleColor: textColor(), bodyColor: mutedColor(),
                        borderColor: isLight ? 'rgba(148,163,184,.3)' : 'rgba(255,255,255,.1)', borderWidth: 1, padding: 12, cornerRadius: 10,
                        callbacks: {
                            label: function(ctx) {
                                var item = ctx.raw;
                                return ['Station: ' + item.station, 'Total Task: ' + item.x, 'Rata-rata Aging: ' + item.y + ' Hari', 'Backlog Open: ' + item.open];
                            }
                        }
                    }
                },
                scales: {
                    x: { title: { display: true, text: 'Total Beban Kerja (Task)', color: mutedColor(), font: { weight: '700', size: 10 } }, grid: { color: gridColor() }, ticks: { color: mutedColor(), font: { weight: '700' } }, border: { display: false } },
                    y: { title: { display: true, text: 'Rata-rata Usia Backlog (Hari)', color: mutedColor(), font: { weight: '700', size: 10 } }, grid: { color: gridColor() }, ticks: { color: mutedColor(), font: { weight: '700' } }, border: { display: false } }
                }
            }
        });
    }

    /* ─── Advanced Radar Chart ─── */
    var advRadarEl = document.getElementById('adv-radar-chart');
    if (advRadarEl) {
        var rLabels = JSON.parse(advRadarEl.dataset.labels || '[]');
        var rActual = JSON.parse(advRadarEl.dataset.actual || '[]');
        var rTarget = JSON.parse(advRadarEl.dataset.target || '[]');
        charts.advRadar = new Chart(advRadarEl.getContext('2d'), {
            type: 'radar',
            data: {
                labels: rLabels,
                datasets: [
                    {
                        label: 'Performa Aktual',
                        data: rActual,
                        backgroundColor: 'rgba(59,130,246,0.25)',
                        borderColor: '#3b82f6',
                        borderWidth: 2,
                        pointBackgroundColor: '#3b82f6',
                        pointRadius: 4
                    },
                    {
                        label: 'Target Baseline SLA',
                        data: rTarget,
                        backgroundColor: 'rgba(245,158,11,0.08)',
                        borderColor: '#f59e0b',
                        borderDash: [4, 4],
                        borderWidth: 1.5,
                        pointBackgroundColor: '#f59e0b',
                        pointRadius: 3
                    }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { display: true, position: 'top', align: 'end', labels: { color: mutedColor(), font: { weight: '700', size: 10 }, usePointStyle: true, pointStyle: 'circle' } },
                    tooltip: { backgroundColor: tooltipBg(), titleColor: textColor(), bodyColor: mutedColor(), borderColor: isLight ? 'rgba(148,163,184,.3)' : 'rgba(255,255,255,.1)', borderWidth: 1, padding: 10, cornerRadius: 8 }
                },
                scales: {
                    r: {
                        min: 0, max: 100,
                        ticks: { display: false, stepSize: 20 },
                        grid: { color: gridColor() },
                        angleLines: { color: gridColor() },
                        pointLabels: { color: textColor(), font: { weight: '700', size: 10 } }
                    }
                }
            }
        });
    }

    window.cbmResizeAdvCharts = function() {
        ['advArea', 'advBar100', 'advStep', 'advBubble', 'advRadar'].forEach(function(k) {
            if (charts[k]) {
                charts[k].resize();
                charts[k].update();
            }
        });
    };

    /* ─── Theme updater ─── */
    window.cbmUpdateChartTheme = function(theme) {
        isLight = (theme === 'light');
        Object.values(charts).forEach(function(c) {
            if (!c) return;
            if (c.options.scales) {
                ['x','y','r'].forEach(function(ax) {
                    if (c.options.scales[ax]) {
                        if (c.options.scales[ax].ticks) c.options.scales[ax].ticks.color = mutedColor();
                        if (c.options.scales[ax].grid)  c.options.scales[ax].grid.color  = gridColor();
                        if (c.options.scales[ax].angleLines) c.options.scales[ax].angleLines.color = gridColor();
                        if (c.options.scales[ax].pointLabels) c.options.scales[ax].pointLabels.color = textColor();
                    }
                });
            }
            if (c.options.plugins) {
                if (c.options.plugins.tooltip) {
                    c.options.plugins.tooltip.backgroundColor = tooltipBg();
                    c.options.plugins.tooltip.titleColor = textColor();
                    c.options.plugins.tooltip.bodyColor  = mutedColor();
                }
                if (c.options.plugins.legend && c.options.plugins.legend.labels)
                    c.options.plugins.legend.labels.color = mutedColor();
            }
            c.update();
        });
        if (charts.donut) { charts.donut.data.datasets[0].borderColor = isLight ? '#eef2ff' : '#0d1117'; charts.donut.update(); }
        if (charts.acType) { charts.acType.data.datasets[0].borderColor = isLight ? '#eef2ff' : '#0d1117'; charts.acType.update(); }
    };
    window.cbmCharts = charts;
}

/**
 * The section tabs follow the scroll: the active tab is the last section whose top has passed under the sticky bar.
 * It is computed from the live DOM on every scroll, so it keeps working after the page re-renders or the hub switches tab.
 */
function cbmSpyTabs() {
    const tabs = document.querySelectorAll('.cbm-tabs-nav .cbm-tab-btn[data-target]');
    const sections = Array.from(document.querySelectorAll('.cbm-section'));
    if (tabs.length === 0 || sections.length === 0) return;

    let current = sections[0].id;
    sections.forEach((sec) => { if (sec.getBoundingClientRect().top <= 190) current = sec.id; });

    const active = document.querySelector(`.cbm-tabs-nav .cbm-tab-btn[data-target="${current}"]`);
    if (!active || active.classList.contains('active')) return;

    tabs.forEach((t) => t.classList.remove('active'));
    active.classList.add('active');
    // keep the active tab in view inside the scrollable tab bar
    const container = active.parentElement;
    container.scrollTo({ left: active.offsetLeft - (container.clientWidth / 2) + (active.clientWidth / 2), behavior: 'smooth' });
}

function cbmInitTabs() {
    // One delegated click handler for the whole page lifetime (period buttons are not touched)
    if (!window.__cbmTabClickBound) {
        window.__cbmTabClickBound = true;
        document.addEventListener('click', (e) => {
            const tab = e.target.closest('.cbm-tabs-nav .cbm-tab-btn[data-target]');
            if (!tab) return;
            e.preventDefault();
            const targetSec = document.getElementById(tab.getAttribute('data-target'));
            if (targetSec) targetSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    if (!window.__cbmTabScrollBound) {
        window.__cbmTabScrollBound = true;
        let queued = false;
        window.addEventListener('scroll', () => {
            if (queued) return;
            queued = true;
            requestAnimationFrame(() => { queued = false; cbmSpyTabs(); });
        }, { passive: true });
    }

    cbmSpyTabs();
}
if (!window.__cbmDashBound) {
    window.__cbmDashBound = true;
    document.addEventListener('livewire:navigated', function () {
        requestAnimationFrame(window.cbmInitCharts);
        window.cbmInitTabs();
    });
    document.addEventListener('livewire:initialized', function () {
        Livewire.on('dashboard-updated', function () {
            requestAnimationFrame(window.cbmInitCharts);
        });
    });
}
window.cbmInitCharts = cbmInitCharts;
window.cbmInitTabs = cbmInitTabs;
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { requestAnimationFrame(cbmInitCharts); cbmInitTabs(); });
} else {
    requestAnimationFrame(cbmInitCharts);
    cbmInitTabs();
}
</script>

</div>
</div>

