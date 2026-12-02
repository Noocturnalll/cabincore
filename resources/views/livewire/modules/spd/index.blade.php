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
            <div class="mod-table-wrap mcard-desktop-table">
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

            {{-- Mobile Expandable Card Grid: Active SPD Today --}}
            <div class="mcard-mobile-list" aria-label="Kartu SPD aktif hari ini">
                @forelse($activeTodaySpd as $spd)
                    @php
                        $spdNikKey = strtoupper(trim((string) $spd->employee_nik));
                        $spdDiv = $spd->employee?->division?->name ?? ($activeSpdDivMap[$spdNikKey] ?? '-');
                    @endphp
                    <x-mobile.card wire:key="mcard-spdtoday-{{ $spd->id }}" tone="ok">
                        <x-slot:eyebrow>
                            <code>{{ $spd->request_no }}</code>
                            <span class="mcard-chip">{{ $spd->station ?: '-' }}</span>
                        </x-slot:eyebrow>
                        <x-slot:title>{{ $spd->employee_name }}</x-slot:title>
                        <x-slot:subtitle>{{ $spd->title }} · {{ $spd->origin_station ? $spd->origin_station.' → ' : '' }}{{ $spd->location ?: '-' }}</x-slot:subtitle>
                        <x-slot:badge>
                            <span class="wf-badge wf-badge-spd">SPD Aktif</span>
                        </x-slot:badge>
                        <x-slot:summary>
                            <div class="mcard-stat">
                                <span class="mcard-stat-k">Periode</span>
                                <span class="mcard-stat-v">{{ $spd->start_date->format('d M') }} – {{ $spd->end_date->format('d M Y') }}</span>
                            </div>
                            <div class="mcard-stat">
                                <span class="mcard-stat-k">Divisi / Tim</span>
                                <span class="mcard-stat-v">{{ $spdDiv }} · {{ $spd->team ?: '-' }}</span>
                            </div>
                        </x-slot:summary>
                        <div class="mcard-dl">
                            <div class="mcard-kv">
                                <span class="mcard-k">ID Karyawan</span>
                                <span class="mcard-v"><code>{{ $spd->employee_nik ?: '-' }}</code></span>
                            </div>
                            <div class="mcard-kv">
                                <span class="mcard-k">Kategori / Transport</span>
                                <span class="mcard-v">{{ $spd->category ?: '-' }}@if($spd->transport_mode) · {{ $spd->transport_mode }}@endif</span>
                            </div>
                            <div class="mcard-kv mcard-dl-full">
                                <span class="mcard-k">Approved By</span>
                                <span class="mcard-v">{{ $spd->approver?->name ?? '-' }}</span>
                            </div>
                        </div>
                        <x-slot:actions>
                            <a href="{{ route('modules.spd.slip', $spd->id) }}" target="_blank" rel="noopener" class="wf-btn wf-btn-xs wf-btn-primary">Cetak Slip SPD</a>
                        </x-slot:actions>
                    </x-mobile.card>
                @empty
                    <div class="mcard-empty">Tidak ada personel SPD aktif pada {{ $date }}.</div>
                @endforelse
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
        @php
            $spdLogFilterCount = collect([$logDivisionFilter !== '', $logTeamFilter !== ''])->filter()->count();
            $spdLogHasAnyFilter = $logSearch !== '' || $spdLogFilterCount > 0;
        @endphp
        <div class="mod-card mod-card-accent-blue mcard-host" x-data="{ filterSheetOpen: false }" @keydown.escape.window="filterSheetOpen = false">
            <div class="mod-toolbar mcard-toolbar-wrap" style="flex-wrap:wrap;gap:.5rem;">
                <strong style="padding:.25rem .25rem 0;">Roster Entries Synced as SPD ({{ $month }})</strong>
                <div class="wf-group mcard-filters-wrap" style="flex-wrap:wrap;gap:.45rem;">
                    <div class="mcard-search-row">
                        <input type="search" wire:model.live.debounce.250ms="logSearch" class="cbm-form-input" style="min-width:13rem;width:auto;" placeholder="Cari ID, Nama, Tim, Catatan..." aria-label="Search synced SPD roster">
                        <x-mobile.filter-trigger :count="$spdLogFilterCount" />
                    </div>

                    <x-mobile.filter-sheet title="Filter Roster Log SPD" :count="$spdLogFilterCount" reset-action="resetLogFilters" :has-reset="$spdLogHasAnyFilter">
                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Divisi</span>
                            <select wire:model.live="logDivisionFilter" class="cbm-form-select" style="width:auto;" aria-label="Filter Division">
                                <option value="">All Divisions</option>
                                @foreach($divisions as $d)
                                    <option value="{{ $d->id }}">{{ $d->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Tim</span>
                            <select wire:model.live="logTeamFilter" class="cbm-form-select" style="width:auto;" aria-label="Filter Team">
                                <option value="">All Teams</option>
                                @foreach($teamOptions as $tm)
                                    <option value="{{ $tm }}">{{ $tm }}</option>
                                @endforeach
                            </select>
                        </div>
                    </x-mobile.filter-sheet>

                    @if($spdLogHasAnyFilter)
                        <button type="button" wire:click="resetLogFilters" class="wf-btn wf-btn-xs mcard-desktop-reset">✕ Reset Filters</button>
                    @endif
                    <div class="mcard-meta-row" style="display:inline-flex;gap:.4rem;align-items:center;">
                        <button type="button" wire:click="exportSpdExcel" class="wf-btn wf-btn-xs">Export Excel</button>
                        <a href="{{ route('modules.roster', ['m' => $month]) }}" wire:navigate class="wf-btn wf-btn-xs">Open Monthly Matrix</a>
                    </div>
                </div>
            </div>
            <div class="mod-table-wrap mcard-desktop-table">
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

            {{-- Mobile Expandable Card Grid: Synced SPD Roster Log --}}
            <div class="mcard-mobile-list" aria-label="Kartu log roster SPD">
                @forelse($rosterLog as $idx => $re)
                    @php
                        $logNikKey = strtoupper(trim((string) $re->employee_id));
                        $logProfile = $rosterLogProfiles[$logNikKey] ?? null;
                    @endphp
                    <x-mobile.card wire:key="mcard-spdlog-{{ $re->id ?? $idx }}" tone="info">
                        <x-slot:eyebrow>
                            <code>{{ $re->employee_id ?: '-' }}</code>
                            <span class="mcard-chip">{{ $re->station ?: '-' }}</span>
                            <span>{{ $re->work_date->format('d M Y') }}</span>
                        </x-slot:eyebrow>
                        <x-slot:title>{{ $re->employee_name }}</x-slot:title>
                        <x-slot:subtitle>{{ $logProfile['division'] ?? '-' }} · {{ $re->position ?: ($logProfile['position'] ?? '-') }}</x-slot:subtitle>
                        <x-slot:badge>
                            <span class="wf-badge wf-badge-spd">{{ $re->shift_code }}</span>
                        </x-slot:badge>
                        <div class="mcard-dl">
                            <div class="mcard-kv">
                                <span class="mcard-k">Tim</span>
                                <span class="mcard-v">{{ $re->team ?: '-' }}</span>
                            </div>
                            <div class="mcard-kv">
                                <span class="mcard-k">Tanggal</span>
                                <span class="mcard-v">{{ $re->work_date->format('Y-m-d') }}</span>
                            </div>
                            <div class="mcard-kv mcard-dl-full">
                                <span class="mcard-k">Catatan</span>
                                <span class="mcard-v">{{ $re->notes ?: '-' }}</span>
                            </div>
                        </div>
                    </x-mobile.card>
                @empty
                    <div class="mcard-empty">Belum ada entri roster SPD pada bulan {{ $month }}.</div>
                @endforelse
            </div>
            @if($rosterLog instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
                <div style="padding:.65rem 1rem;border-top:1px solid var(--cbm-border-subtle);font-size:.78rem;color:var(--cbm-text-muted);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
                    <span>Menampilkan {{ $rosterLog->firstItem() ?? 0 }}–{{ $rosterLog->lastItem() ?? 0 }} dari {{ number_format($rosterLog->total()) }} data</span>
                    @if($rosterLog->hasPages())
                        <div class="mod-pagination" style="padding:0;border:0;">{{ $rosterLog->links() }}</div>
                    @endif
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

