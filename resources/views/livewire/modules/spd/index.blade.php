<div class="wf-wrap">
    @include('livewire.modules.workforce.partials.styles')

    <x-master.page-header
        title="Official Travel (SPD)"
        subtitle="Submit and approve business travel schedules. Approved SPD entries automatically update employee Roster status to SPD."
        accent="blue"
        eyebrow="Development & Workforce"
    />

    <x-flash />

    {{-- Toolbar --}}
    <div class="wf-toolbar">
        <div class="wf-group">
            <input type="date" wire:model.live="activeDate" class="cbm-form-input" style="width:auto;" aria-label="Active date">
            @if($tab === 'roster_log')
                <input type="month" wire:model.live="month" class="cbm-form-input" style="width:auto;" aria-label="Month">
            @endif
            @if($seesAllStations)
                <select wire:model.live="station" class="cbm-form-select" style="width:auto;" aria-label="Filter Station">
                    <option value="">All Stations</option>
                    @foreach($stationOptions as $sta)
                        <option value="{{ $sta }}">{{ $sta }}</option>
                    @endforeach
                </select>
            @endif
        </div>
        <div class="wf-group">
            <button type="button" wire:click="exportSpdExcel" class="wf-btn">Export Excel ({{ $month }})</button>
            @if($canRequest)
                <button type="button" wire:click="openCreateRequestModal('spd')" class="wf-btn wf-btn-primary">
                    + New SPD Request
                </button>
            @endif
            <a href="{{ route('modules.workforce-dashboard') }}" wire:navigate class="wf-btn">Workforce Dashboard</a>
        </div>
    </div>

    {{-- Tabs --}}
    <nav class="wf-tabs" role="tablist" aria-label="SPD module tabs">
        <button type="button" wire:click="setTab('dashboard')" class="wf-tab {{ $tab === 'dashboard' ? 'on' : '' }}">
            Dashboard
        </button>
        <button type="button" wire:click="setTab('requests')" class="wf-tab {{ $tab === 'requests' ? 'on' : '' }}">
            SPD Requests &amp; Approval <span class="wf-tab-count">{{ $spdStats['pending'] ?? 0 }}</span>
        </button>
        <button type="button" wire:click="setTab('roster_log')" class="wf-tab {{ $tab === 'roster_log' ? 'on' : '' }}">
            Synced Roster Log
        </button>
    </nav>

    @if($tab === 'dashboard')
        {{-- Own Module KPIs --}}
        <div class="wf-kpis">
            <div class="wf-kpi" style="--tone:#06b6d4;">
                <div class="wf-kpi-t">Active SPD Today</div>
                <div class="wf-kpi-v">{{ number_format($spdStats['active_today'] ?? 0) }}</div>
                <div class="wf-kpi-s">{{ $date }}</div>
            </div>
            <div class="wf-kpi" style="--tone:#f59e0b;">
                <div class="wf-kpi-t">Pending Approval</div>
                <div class="wf-kpi-v">{{ number_format($spdStats['pending'] ?? 0) }}</div>
                <div class="wf-kpi-s">Roster unchanged until approved</div>
            </div>
            <div class="wf-kpi" style="--tone:#10b981;">
                <div class="wf-kpi-t">Approved SPD Requests</div>
                <div class="wf-kpi-v">{{ number_format($spdStats['approved'] ?? 0) }}</div>
                <div class="wf-kpi-s">Synced as SPD on Roster</div>
            </div>
            <div class="wf-kpi" style="--tone:#ef4444;">
                <div class="wf-kpi-t">Rejected SPD Requests</div>
                <div class="wf-kpi-v">{{ number_format($spdStats['rejected'] ?? 0) }}</div>
                <div class="wf-kpi-s">Retained scheduled shift</div>
            </div>
        </div>

        {{-- Sibling Module Summary --}}
        @include('livewire.modules.workforce.partials.sibling-modules', [
            'currentModule' => 'spd',
            'crossSummary' => $crossSummary,
            'unresolvedAlertsCount' => $alerts['summary']['unresolved'] ?? 0,
            'leaveCount' => $leaveSummary['cuti_count'] ?? 0,
            'sickCount' => $leaveSummary['sakit_count'] ?? 0,
        ])

        {{-- Active SPD Today --}}
        <div class="mod-card mod-card-accent-blue">
            <div class="mod-toolbar">
                <strong>Staff on Approved SPD ({{ $date }} · {{ count($activeTodaySpd) }})</strong>
                <button type="button" wire:click="setTab('requests')" class="wf-btn wf-btn-xs">View Request Queue &rarr;</button>
            </div>
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr><th>REQUEST NO</th><th>ID</th><th>NAME</th><th>DIVISION</th><th>STATION</th><th>TEAM</th><th>PERIOD</th><th>DESTINATION / PURPOSE</th><th>APPROVED BY</th><th style="text-align:right;">ACTION</th></tr>
                    </thead>
                    <tbody>
                        @forelse($activeTodaySpd as $spd)
                            @php
                                $spdNikKey = strtoupper(trim((string) $spd->employee_nik));
                                $spdDiv = $spd->employee?->division?->name ?? ($activeSpdDivMap[$spdNikKey] ?? '-');
                            @endphp
                            <tr>
                                <td><code>{{ $spd->request_no }}</code></td>
                                <td><code>{{ $spd->employee_nik ?: '-' }}</code></td>
                                <td><strong>{{ $spd->employee_name }}</strong></td>
                                <td>{{ $spdDiv }}</td>
                                <td><strong>{{ $spd->station ?: '-' }}</strong></td>
                                <td>{{ $spd->team ?: '-' }}</td>
                                <td>{{ $spd->start_date->format('d M Y') }} - {{ $spd->end_date->format('d M Y') }}</td>
                                <td>
                                    <div style="display:inline-flex;align-items:center;gap:.35rem;flex-wrap:wrap;">
                                        <strong>{{ $spd->title }}</strong>
                                        <span class="mod-subtitle">
                                            · {{ $spd->origin_station ? $spd->origin_station.' -> ' : '' }}{{ $spd->location ?: '-' }}
                                            · {{ $spd->category ?: '-' }}@if($spd->transport_mode) · {{ $spd->transport_mode }}@endif
                                        </span>
                                    </div>
                                </td>
                                <td class="mod-subtitle">{{ $spd->approver?->name ?? '-' }}</td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <a href="{{ route('modules.spd.slip', $spd->id) }}" target="_blank" rel="noopener" class="wf-btn wf-btn-xs">Slip</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="mod-subtitle" style="text-align:center;padding:1rem;">No active approved SPD staff on {{ $date }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Leave, Sick Leave & Unrecorded Staff Alerts on Dashboard --}}
        @include('livewire.modules.workforce.partials.notifications-leave-panel', [
            'alerts' => $alerts,
            'leaveSummary' => $leaveSummary,
            'canResolve' => $canResolve,
            'exportFrom' => $date,
            'exportTo' => $date,
            'exportStation' => $station,
        ])
    @elseif($tab === 'requests')
        @include('livewire.modules.workforce.partials.schedule-requests-panel', [
            'requests' => $requests,
            'showModuleColumn' => false,
            'fixedModuleType' => 'spd',
            'createButtonLabel' => 'New SPD Request',
            'canRequest' => $canRequest,
            'canApprove' => $canApprove,
        ])
    @else
        <div class="mod-card mod-card-accent-blue">
            <div class="mod-toolbar" style="flex-wrap:wrap;gap:.5rem;">
                <strong>Roster Entries Synced as SPD ({{ $month }})</strong>
                <div class="wf-group" style="flex-wrap:wrap;gap:.45rem;">
                    <input type="search" wire:model.live.debounce.250ms="logSearch" class="cbm-form-input" style="min-width:13rem;width:auto;" placeholder="Find by ID, Name, Team, Notes..." aria-label="Search synced SPD roster">
                    <select wire:model.live="logDivisionFilter" class="cbm-form-select" style="width:auto;" aria-label="Filter Division">
                        <option value="">All Divisions</option>
                        @foreach($divisions as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="logTeamFilter" class="cbm-form-select" style="width:auto;" aria-label="Filter Team">
                        <option value="">All Teams</option>
                        @foreach($teamOptions as $tm)
                            <option value="{{ $tm }}">{{ $tm }}</option>
                        @endforeach
                    </select>
                    @if($logSearch !== '' || $logDivisionFilter !== '' || $logTeamFilter !== '')
                        <button type="button" wire:click="resetLogFilters" class="wf-btn wf-btn-xs">✕ Reset Filters</button>
                    @endif
                    <button type="button" wire:click="exportSpdExcel" class="wf-btn wf-btn-xs">Export Excel</button>
                    <a href="{{ route('modules.roster', ['m' => $month]) }}" wire:navigate class="wf-btn wf-btn-xs">Open Monthly Matrix</a>
                </div>
            </div>
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr><th>DATE</th><th>ID</th><th>NAME</th><th>DIVISION</th><th>STATION</th><th>POSITION</th><th>TEAM</th><th>ROSTER CODE</th><th>NOTES</th></tr>
                    </thead>
                    <tbody>
                        @forelse($rosterLog as $re)
                            @php
                                $logNikKey = strtoupper(trim((string) $re->employee_id));
                                $logProfile = $rosterLogProfiles[$logNikKey] ?? null;
                            @endphp
                            <tr>
                                <td>{{ $re->work_date->format('Y-m-d') }}</td>
                                <td><code>{{ $re->employee_id ?: '-' }}</code></td>
                                <td><strong>{{ $re->employee_name }}</strong></td>
                                <td>{{ $logProfile['division'] ?? '-' }}</td>
                                <td><strong>{{ $re->station ?: '-' }}</strong></td>
                                <td class="mod-subtitle">{{ $re->position ?: ($logProfile['position'] ?? '-') }}</td>
                                <td>{{ $re->team ?: '-' }}</td>
                                <td><span class="wf-badge wf-badge-spd">{{ $re->shift_code }}</span></td>
                                <td class="mod-subtitle">{{ $re->notes ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="mod-subtitle" style="text-align:center;padding:1rem;">No SPD roster entries in {{ $month }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($rosterLog instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
                <div class="mod-pagination" style="padding:.75rem 1rem;display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;">
                    <label style="display:inline-flex;align-items:center;gap:.4rem;font-size:.8rem;color:var(--cbm-text-muted);">
                        <span>Rows per page</span>
                        <select wire:model.live="logPerPage" class="cbm-form-select" style="width:auto;padding:.25rem .5rem;" aria-label="Roster log rows per page">
                            <option value="15">15</option>
                            <option value="30">30</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </label>
                    <div>
                        @if($rosterLog->hasPages())
                            {{ $rosterLog->links('pagination::tailwind') }}
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @endif

    @include('livewire.modules.workforce.partials.schedule-request-modals', [
        'fixedModuleType' => 'spd',
        'employeeDirectory' => $employeeDirectory,
        'categories' => $categories,
        'seesAllStations' => $seesAllStations,
    ])
</div>

