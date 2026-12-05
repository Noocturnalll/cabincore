@php
    $alertSum = $alerts['summary'] ?? [];
    $leave = $leaveSummary ?? ['cuti_count' => 0, 'sakit_count' => 0, 'cuti_items' => [], 'sakit_items' => []];
    $panel = method_exists($this, 'prepareAlertPanelData')
        ? $this->prepareAlertPanelData($alerts ?? [], $leave)
        : [
            'pending' => $alerts['pending'] ?? [],
            'pending_total_filtered' => count($alerts['pending'] ?? []),
            'pending_total_unfiltered' => count($alerts['pending'] ?? []),
            'resolved' => $alerts['resolved'] ?? [],
            'resolved_total_unfiltered' => count($alerts['resolved'] ?? []),
            'cuti_items' => $leave['cuti_items'] ?? [],
            'sakit_items' => $leave['sakit_items'] ?? [],
            'options' => ['stations' => [], 'divisions' => [], 'teams' => [], 'shifts' => []],
            'pagination' => ['page' => 1, 'per_page' => 25, 'last_page' => 1, 'from' => 1, 'to' => count($alerts['pending'] ?? []), 'total' => count($alerts['pending'] ?? [])],
            'has_filters' => false,
        ];
    $pendingAlerts = $panel['pending'];
    $resolvedAlerts = $panel['resolved'];
    $cutiItems = $panel['cuti_items'];
    $sakitItems = $panel['sakit_items'];
    $alertOpts = $panel['options'];
    $pg = $panel['pagination'];
    $expFrom = $exportFrom ?? $rangeFrom ?? $activeDate ?? $date ?? now()->toDateString();
    $expTo = $exportTo ?? $rangeTo ?? $expFrom;
    $expSta = $exportStation ?? '';
    $expTeam = $exportTeam ?? '';
    $alertFilterCount = collect([
        ($alertStationFilter ?? '') !== '',
        ($alertDivisionFilter ?? '') !== '',
        ($alertTeamFilter ?? '') !== '',
        ($alertShiftFilter ?? '') !== '',
    ])->filter()->count();
@endphp

<div class="wf-wrap mcard-host" x-data="{ filterSheetOpen: false }" @keydown.escape.window="filterSheetOpen = false">
    {{-- Reconciliation KPI Strip (Unfiltered Totals) --}}
    <div class="wf-kpis">
        <div class="wf-kpi">
            <div class="wf-kpi-t">Scheduled Working</div>
            <div class="wf-kpi-v">{{ number_format($alertSum['total_scheduled'] ?? 0) }}</div>
            <div class="wf-kpi-s">Roster active duty</div>
        </div>
        <div class="wf-kpi">
            <div class="wf-kpi-t">Recorded in Daily Report</div>
            <div class="wf-kpi-v">{{ number_format($alertSum['recorded_dr'] ?? 0) }}</div>
            <div class="wf-kpi-s">Matched via CBM / Painting / AIEC</div>
        </div>
        <div class="wf-kpi">
            <div class="wf-kpi-t">Unrecorded Alerts</div>
            <div class="wf-kpi-v">{{ number_format($alertSum['unresolved'] ?? 0) }}</div>
            <div class="wf-kpi-s">Needs attendance / DR check</div>
        </div>
        <div class="wf-kpi">
            <div class="wf-kpi-t">Verified Present</div>
            <div class="wf-kpi-v">{{ number_format($alertSum['recording_error'] ?? 0) }}</div>
            <div class="wf-kpi-s">Present, missed in Daily Report</div>
        </div>
        <div class="wf-kpi">
            <div class="wf-kpi-t">Leave (C)</div>
            <div class="wf-kpi-v">{{ number_format($leave['cuti_count'] ?? 0) }}</div>
            <div class="wf-kpi-s">Annual / permitted leave</div>
        </div>
        <div class="wf-kpi">
            <div class="wf-kpi-t">Sick Leave (S)</div>
            <div class="wf-kpi-v">{{ number_format($leave['sakit_count'] ?? 0) }}</div>
            <div class="wf-kpi-s">Medical / sick absence</div>
        </div>
    </div>

    {{-- Alert & Leave Filter Bar --}}
    <div class="wf-toolbar mcard-toolbar-wrap">
        <div class="wf-group mcard-filters-wrap">
            <div class="mcard-search-row mcard-bar-standalone">
                <input
                    type="search"
                    wire:model.live.debounce.250ms="alertSearch"
                    class="cbm-form-input"
                    style="min-width:15rem;width:auto;"
                    placeholder="Cari Nama, ID, Jabatan..."
                    aria-label="Find unrecorded staff by name or ID"
                >
                <x-mobile.filter-trigger :count="$alertFilterCount" />
            </div>

            <x-mobile.filter-sheet title="Filter Notifikasi & Kehadiran" :count="$alertFilterCount" reset-action="resetAlertFilters" :has-reset="$panel['has_filters']">
                <div class="mcard-sheet-field">
                    <span class="mcard-sheet-label">Station (STA)</span>
                    <select wire:model.live="alertStationFilter" class="cbm-form-select" style="width:auto;" aria-label="Filter alert station">
                        <option value="">All Stations</option>
                        @foreach($alertOpts['stations'] as $stOpt)
                            <option value="{{ $stOpt }}">{{ $stOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mcard-sheet-field">
                    <span class="mcard-sheet-label">Divisi</span>
                    <select wire:model.live="alertDivisionFilter" class="cbm-form-select" style="width:auto;" aria-label="Filter alert division">
                        <option value="">All Divisions</option>
                        @foreach($alertOpts['divisions'] as $divOpt)
                            <option value="{{ $divOpt }}">{{ $divOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mcard-sheet-field">
                    <span class="mcard-sheet-label">Tim</span>
                    <select wire:model.live="alertTeamFilter" class="cbm-form-select" style="width:auto;" aria-label="Filter alert team">
                        <option value="">All Teams</option>
                        @foreach($alertOpts['teams'] as $tmOpt)
                            <option value="{{ $tmOpt }}">{{ $tmOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mcard-sheet-field">
                    <span class="mcard-sheet-label">Shift</span>
                    <select wire:model.live="alertShiftFilter" class="cbm-form-select" style="width:auto;" aria-label="Filter alert shift">
                        <option value="">All Shifts</option>
                        @foreach($alertOpts['shifts'] as $shOpt)
                            <option value="{{ $shOpt }}">{{ $shOpt }}</option>
                        @endforeach
                    </select>
                </div>
            </x-mobile.filter-sheet>
        </div>
        <div class="wf-group mcard-meta-row">
            <button type="button" wire:click="exportAlertsExcel('{{ $expFrom }}', '{{ $expTo }}', '{{ $expSta }}', '{{ $expTeam }}')" class="wf-btn">
                Export Excel
            </button>
            @if($panel['has_filters'])
                <button type="button" wire:click="resetAlertFilters" class="wf-btn wf-btn-xs mcard-desktop-reset">Reset Filters</button>
            @endif
        </div>
    </div>

    {{-- Unrecorded Scheduled Staff Notifications --}}
    <div class="mod-card mod-card-accent-red">
        <div class="mod-toolbar">
            <div>
                <strong>
                    Unrecorded Scheduled Staff Notifications ({{ number_format($panel['pending_total_filtered']) }})
                    @if($panel['has_filters'] && $panel['pending_total_filtered'] !== $panel['pending_total_unfiltered'])
                        <span class="mod-subtitle">of {{ number_format($panel['pending_total_unfiltered']) }}</span>
                    @endif
                </strong>
                <div class="mod-subtitle">Staff scheduled to work on Roster with no Daily Report entry and no approved TR / SPD / ASM. Verify whether it is a recording error or absence (Leave / Sick).</div>
            </div>
            @if($panel['resolved_total_unfiltered'] > 0)
                <button type="button" wire:click="$toggle('showResolvedAlerts')" class="wf-btn wf-btn-xs">
                    {{ $showResolvedAlerts ? 'Hide' : 'Show' }} Resolved Log ({{ count($resolvedAlerts) }})
                </button>
            @endif
        </div>
        <div class="mod-table-wrap mcard-desktop-table">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th>DATE</th>
                        <th>ID</th>
                        <th>NAME</th>
                        <th>DIVISION</th>
                        <th>STATION</th>
                        <th>POSITION</th>
                        <th>TEAM</th>
                        <th>ROSTER SHIFT</th>
                        <th>DR / ATTENDANCE CHECK</th>
                        @if($canResolve)
                            <th style="text-align:right;">VERIFY &amp; RESOLVE</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($pendingAlerts as $al)
                        <tr wire:key="alert-{{ $al['work_date'] }}-{{ $al['employee_id'] }}">
                            <td style="white-space:nowrap;"><strong>{{ $al['work_date'] }}</strong></td>
                            <td style="white-space:nowrap;"><code>{{ $al['employee_id'] }}</code></td>
                            <td><strong>{{ $al['employee_name'] }}</strong></td>
                            <td class="mod-subtitle">{{ $al['division'] ?? '-' }}</td>
                            <td><strong>{{ $al['station'] }}</strong></td>
                            <td class="mod-subtitle">{{ $al['position'] ?: '-' }}</td>
                            <td class="mod-subtitle">{{ $al['team'] ?: '-' }}</td>
                            <td>
                                <span class="wf-badge wf-badge-info">{{ $al['shift_code'] }} ({{ $al['shift'] }})</span>
                            </td>
                            <td>
                                <div style="display:inline-flex;align-items:center;gap:.35rem;white-space:nowrap;">
                                    @if($al['station_has_dr'])
                                        <span class="wf-badge wf-badge-pending">Station DR Uploaded · Staff Missing</span>
                                    @else
                                        <span class="wf-badge wf-badge-cancelled">No Station DR Uploaded</span>
                                    @endif
                                    @if($al['attendance_hint'])
                                        <span class="mod-subtitle">· Attendance: {{ $al['attendance_hint'] }}</span>
                                    @endif
                                </div>
                            </td>
                            @if($canResolve)
                                <td style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;gap:.3rem;flex-wrap:wrap;justify-content:flex-end;">
                                        <button type="button" wire:click="quickResolveDiscrepancy('{{ $al['work_date'] }}', '{{ $al['employee_id'] }}', '{{ $al['station'] }}', 'recording_error')" class="wf-btn wf-btn-xs wf-btn-primary" title="Staff worked on site; omitted from Daily Report">
                                            Present
                                        </button>
                                        <button type="button" wire:click="quickResolveDiscrepancy('{{ $al['work_date'] }}', '{{ $al['employee_id'] }}', '{{ $al['station'] }}', 'cuti')" class="wf-btn wf-btn-xs" title="Mark as Leave (C)">
                                            Leave (C)
                                        </button>
                                        <button type="button" wire:click="quickResolveDiscrepancy('{{ $al['work_date'] }}', '{{ $al['employee_id'] }}', '{{ $al['station'] }}', 'sakit')" class="wf-btn wf-btn-xs wf-btn-danger" title="Mark as Sick Leave (S)">
                                            Sick (S)
                                        </button>
                                        <button type="button" wire:click="openResolveModal('{{ $al['work_date'] }}', '{{ $al['employee_id'] }}', @js($al['employee_name']), '{{ $al['station'] }}', '{{ $al['shift_code'] }}')" class="wf-btn wf-btn-xs" title="Resolve with notes or Unexcused Absence">
                                            Notes...
                                        </button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canResolve ? 10 : 9 }}">
                                <div class="mod-empty">
                                    <div class="mod-empty-title">{{ $panel['has_filters'] ? 'No alerts match your current filters' : 'No unresolved scheduled staff alerts' }}</div>
                                    <div class="mod-empty-sub">{{ $panel['has_filters'] ? 'Try adjusting or resetting your filter criteria.' : 'All active scheduled staff are either recorded in Daily Reports, assigned to approved TR/SPD/ASM, or already verified.' }}</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Expandable Card Grid: Unrecorded Alerts --}}
        <div class="mcard-mobile-list" aria-label="Kartu notifikasi karyawan belum tercatat">
            @forelse($pendingAlerts as $al)
                <x-mobile.card wire:key="mcard-alert-{{ $al['work_date'] }}-{{ $al['employee_id'] }}" :tone="$al['station_has_dr'] ? 'warn' : 'danger'">
                    <x-slot:eyebrow>
                        <code>{{ $al['employee_id'] }}</code>
                        <span class="mcard-chip">{{ $al['station'] }}</span>
                        <span>{{ $al['work_date'] }}</span>
                    </x-slot:eyebrow>
                    <x-slot:title>{{ $al['employee_name'] }}</x-slot:title>
                    <x-slot:subtitle>{{ $al['division'] ?? '-' }} · {{ $al['position'] ?: '-' }}</x-slot:subtitle>
                    <x-slot:badge>
                        <span class="wf-badge wf-badge-info">{{ $al['shift_code'] }}</span>
                    </x-slot:badge>
                    <x-slot:summary>
                        <div class="mcard-stat">
                            <span class="mcard-stat-k">Shift</span>
                            <span class="mcard-stat-v">{{ $al['shift_code'] }} ({{ $al['shift'] }})</span>
                        </div>
                        <div class="mcard-stat">
                            <span class="mcard-stat-k">Status DR</span>
                            <span class="mcard-stat-v">{{ $al['station_has_dr'] ? 'DR Ada · Belum Tercatat' : 'Belum Ada DR' }}</span>
                        </div>
                    </x-slot:summary>
                    <div class="mcard-dl">
                        <div class="mcard-kv">
                            <span class="mcard-k">Tim</span>
                            <span class="mcard-v">{{ $al['team'] ?: '-' }}</span>
                        </div>
                        <div class="mcard-kv">
                            <span class="mcard-k">Attendance Hint</span>
                            <span class="mcard-v">{{ $al['attendance_hint'] ?: '-' }}</span>
                        </div>
                    </div>
                    @if($canResolve)
                        <x-slot:actions>
                            <button type="button" wire:click="quickResolveDiscrepancy('{{ $al['work_date'] }}', '{{ $al['employee_id'] }}', '{{ $al['station'] }}', 'recording_error')" class="wf-btn wf-btn-xs wf-btn-primary">Present</button>
                            <button type="button" wire:click="quickResolveDiscrepancy('{{ $al['work_date'] }}', '{{ $al['employee_id'] }}', '{{ $al['station'] }}', 'cuti')" class="wf-btn wf-btn-xs">Leave (C)</button>
                            <button type="button" wire:click="quickResolveDiscrepancy('{{ $al['work_date'] }}', '{{ $al['employee_id'] }}', '{{ $al['station'] }}', 'sakit')" class="wf-btn wf-btn-xs wf-btn-danger">Sick (S)</button>
                            <button type="button" wire:click="openResolveModal('{{ $al['work_date'] }}', '{{ $al['employee_id'] }}', @js($al['employee_name']), '{{ $al['station'] }}', '{{ $al['shift_code'] }}')" class="wf-btn wf-btn-xs">Notes...</button>
                        </x-slot:actions>
                    @endif
                </x-mobile.card>
            @empty
                <div class="mcard-empty">{{ $panel['has_filters'] ? 'Tidak ada notifikasi yang cocok dengan filter.' : 'Semua personel terjadwal sudah tercatat atau terverifikasi.' }}</div>
            @endforelse
        </div>
        @if($pg['total'] > 0)
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;padding:.55rem 1rem;border-top:1px solid var(--cbm-divider);font-size:.78rem;">
                <span class="mod-subtitle">
                    Menampilkan <strong>{{ number_format($pg['to']) }}</strong> dari <strong>{{ number_format($pg['total']) }}</strong> notifikasi
                </span>
            </div>
            @if(!empty($pg['has_more']))
                <div
                    class="cbm-scroll-sentinel"
                    data-cbm-scroll-sentinel
                    data-scroll-method="setAlertPage"
                    data-scroll-arg="{{ $pg['page'] + 1 }}"
                    data-loaded="{{ $pg['to'] }}"
                    data-total="{{ $pg['total'] }}"
                    wire:key="cbm-scroll-alert-{{ $pg['to'] }}-{{ $pg['total'] }}"
                >
                    <span class="cbm-scroll-status">Scroll ke bawah untuk memuat notifikasi berikutnya</span>
                    <span class="cbm-scroll-loading" aria-live="polite">
                        <span class="cbm-scroll-spinner" aria-hidden="true"></span>
                        Memuat data lainnya...
                    </span>
                    <button type="button" class="cbm-scroll-btn" onclick="window.cbmTriggerScrollLoad(this)">Muat data lainnya</button>
                </div>
            @endif
        @endif
    </div>

    {{-- Resolved Discrepancy Log --}}
    @if($showResolvedAlerts && count($resolvedAlerts) > 0)
        <div class="mod-card">
            <div class="mod-toolbar">
                <strong>Verified Discrepancy Resolutions ({{ count($resolvedAlerts) }})</strong>
                <span class="mod-subtitle">Synced with Roster &amp; Attendance logs.</span>
            </div>
            <div class="mod-table-wrap mcard-desktop-table">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>DATE</th>
                            <th>ID</th>
                            <th>NAME</th>
                            <th>DIVISION</th>
                            <th>STATION</th>
                            <th>POSITION</th>
                            <th>TEAM</th>
                            <th>ORIGINAL SHIFT</th>
                            <th>RESOLUTION</th>
                            <th>NOTES</th>
                            <th>VERIFIED BY</th>
                            @if($canResolve)<th style="text-align:right;">ACTION</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($resolvedAlerts as $res)
                            <tr wire:key="res-alert-{{ $res['id'] }}">
                                <td style="white-space:nowrap;">{{ $res['work_date'] }}</td>
                                <td style="white-space:nowrap;"><code>{{ $res['employee_id'] }}</code></td>
                                <td><strong>{{ $res['employee_name'] }}</strong></td>
                                <td class="mod-subtitle">{{ $res['division'] ?? '-' }}</td>
                                <td><strong>{{ $res['station'] }}</strong></td>
                                <td class="mod-subtitle">{{ $res['position'] ?? '-' }}</td>
                                <td class="mod-subtitle">{{ $res['team'] ?: '-' }}</td>
                                <td><code>{{ $res['roster_shift_code'] }}</code></td>
                                <td><span class="wf-badge wf-badge-approved">{{ $res['resolution_label'] }}</span></td>
                                <td class="mod-subtitle">{{ $res['notes'] ?: '-' }}</td>
                                <td class="mod-subtitle">{{ $res['resolved_by'] }} · {{ $res['resolved_at'] }}</td>
                                @if($canResolve)
                                    <td style="text-align:right;">
                                        <button type="button" wire:click="reopenDiscrepancy({{ $res['id'] }})" class="wf-btn wf-btn-xs wf-btn-warn">Reopen</button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mcard-mobile-list" aria-label="Kartu verifikasi selesai">
                @foreach($resolvedAlerts as $res)
                    <x-mobile.card wire:key="mcard-resalert-{{ $res['id'] }}" tone="ok">
                        <x-slot:eyebrow>
                            <code>{{ $res['employee_id'] }}</code>
                            <span class="mcard-chip">{{ $res['station'] }}</span>
                            <span>{{ $res['work_date'] }}</span>
                        </x-slot:eyebrow>
                        <x-slot:title>{{ $res['employee_name'] }}</x-slot:title>
                        <x-slot:subtitle>{{ $res['division'] ?? '-' }} · Shift {{ $res['roster_shift_code'] }}</x-slot:subtitle>
                        <x-slot:badge>
                            <span class="wf-badge wf-badge-approved">{{ $res['resolution_label'] }}</span>
                        </x-slot:badge>
                        <div class="mcard-dl">
                            <div class="mcard-kv">
                                <span class="mcard-k">Jabatan / Tim</span>
                                <span class="mcard-v">{{ $res['position'] ?? '-' }} · {{ $res['team'] ?: '-' }}</span>
                            </div>
                            <div class="mcard-kv">
                                <span class="mcard-k">Diverifikasi Oleh</span>
                                <span class="mcard-v">{{ $res['resolved_by'] }} · {{ $res['resolved_at'] }}</span>
                            </div>
                            <div class="mcard-kv mcard-dl-full">
                                <span class="mcard-k">Catatan</span>
                                <span class="mcard-v">{{ $res['notes'] ?: '-' }}</span>
                            </div>
                        </div>
                        @if($canResolve)
                            <x-slot:actions>
                                <button type="button" wire:click="reopenDiscrepancy({{ $res['id'] }})" class="wf-btn wf-btn-xs wf-btn-warn">Reopen</button>
                            </x-slot:actions>
                        @endif
                    </x-mobile.card>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Leave & Sick Leave Dashboard Summary (shown on Dashboard only) --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%, 24rem),1fr));gap:.85rem;">
        <div class="mod-card">
            <div class="mod-toolbar">
                <strong>Leave (C) · {{ count($cutiItems) }}</strong>
                <span class="wf-badge wf-badge-cuti">Dashboard Overview</span>
            </div>
            <div class="mod-table-wrap mcard-desktop-table">
                <table class="mod-table">
                    <thead>
                        <tr><th>DATE</th><th>ID</th><th>NAME</th><th>DIVISION</th><th>STATION</th><th>SOURCE</th><th>NOTES</th></tr>
                    </thead>
                    <tbody>
                        @forelse($cutiItems as $item)
                            <tr>
                                <td style="white-space:nowrap;">{{ $item['work_date'] }}</td>
                                <td style="white-space:nowrap;"><code>{{ $item['employee_id'] }}</code></td>
                                <td><strong>{{ $item['employee_name'] }}</strong></td>
                                <td class="mod-subtitle">{{ $item['division'] ?? '-' }}</td>
                                <td><strong>{{ $item['station'] }}</strong></td>
                                <td><span class="wf-badge wf-badge-cuti">{{ $item['source'] }}</span></td>
                                <td class="mod-subtitle">{{ $item['notes'] ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="mod-subtitle" style="text-align:center;padding:1rem;">No leave entries for this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mcard-mobile-list mcard-compact" aria-label="Kartu cuti">
                @forelse($cutiItems as $idx => $item)
                    <x-mobile.card wire:key="mcard-cuti-{{ $item['work_date'] }}-{{ $item['employee_id'] }}-{{ $idx }}" tone="warn">
                        <x-slot:eyebrow>
                            <code>{{ $item['employee_id'] }}</code>
                            <span class="mcard-chip">{{ $item['station'] }}</span>
                            <span>{{ $item['work_date'] }}</span>
                        </x-slot:eyebrow>
                        <x-slot:title>{{ $item['employee_name'] }}</x-slot:title>
                        <x-slot:subtitle>{{ $item['division'] ?? '-' }}</x-slot:subtitle>
                        <x-slot:badge><span class="wf-badge wf-badge-cuti">{{ $item['source'] }}</span></x-slot:badge>
                        <div class="mcard-dl">
                            <div class="mcard-kv mcard-dl-full">
                                <span class="mcard-k">Catatan</span>
                                <span class="mcard-v">{{ $item['notes'] ?: '-' }}</span>
                            </div>
                        </div>
                    </x-mobile.card>
                @empty
                    <div class="mcard-empty">Tidak ada data cuti pada periode ini.</div>
                @endforelse
            </div>
        </div>

        <div class="mod-card">
            <div class="mod-toolbar">
                <strong>Sick Leave (S) · {{ count($sakitItems) }}</strong>
                <span class="wf-badge wf-badge-sakit">Dashboard Overview</span>
            </div>
            <div class="mod-table-wrap mcard-desktop-table">
                <table class="mod-table">
                    <thead>
                        <tr><th>DATE</th><th>ID</th><th>NAME</th><th>DIVISION</th><th>STATION</th><th>SOURCE</th><th>NOTES</th></tr>
                    </thead>
                    <tbody>
                        @forelse($sakitItems as $item)
                            <tr>
                                <td style="white-space:nowrap;">{{ $item['work_date'] }}</td>
                                <td style="white-space:nowrap;"><code>{{ $item['employee_id'] }}</code></td>
                                <td><strong>{{ $item['employee_name'] }}</strong></td>
                                <td class="mod-subtitle">{{ $item['division'] ?? '-' }}</td>
                                <td><strong>{{ $item['station'] }}</strong></td>
                                <td><span class="wf-badge wf-badge-sakit">{{ $item['source'] }}</span></td>
                                <td class="mod-subtitle">{{ $item['notes'] ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="mod-subtitle" style="text-align:center;padding:1rem;">No sick leave entries for this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mcard-mobile-list mcard-compact" aria-label="Kartu sakit">
                @forelse($sakitItems as $idx => $item)
                    <x-mobile.card wire:key="mcard-sakit-{{ $item['work_date'] }}-{{ $item['employee_id'] }}-{{ $idx }}" tone="danger">
                        <x-slot:eyebrow>
                            <code>{{ $item['employee_id'] }}</code>
                            <span class="mcard-chip">{{ $item['station'] }}</span>
                            <span>{{ $item['work_date'] }}</span>
                        </x-slot:eyebrow>
                        <x-slot:title>{{ $item['employee_name'] }}</x-slot:title>
                        <x-slot:subtitle>{{ $item['division'] ?? '-' }}</x-slot:subtitle>
                        <x-slot:badge><span class="wf-badge wf-badge-sakit">{{ $item['source'] }}</span></x-slot:badge>
                        <div class="mcard-dl">
                            <div class="mcard-kv mcard-dl-full">
                                <span class="mcard-k">Catatan</span>
                                <span class="mcard-v">{{ $item['notes'] ?: '-' }}</span>
                            </div>
                        </div>
                    </x-mobile.card>
                @empty
                    <div class="mcard-empty">Tidak ada data sakit pada periode ini.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Discrepancy Resolution Modal --}}
    @if($showResolveModal)
        <div class="wf-modal-backdrop" wire:click.self="closeResolveModal">
            <div class="wf-modal" style="max-width:32rem;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
                    <div>
                        <h3 style="margin:0;font-size:1.05rem;font-weight:800;">Verify Unrecorded Staff</h3>
                        <div class="mod-subtitle">{{ $resEmployeeName }} ({{ $resEmployeeNik }}) · {{ $resStation }} · {{ $resWorkDate }} ({{ $resShiftCode }})</div>
                    </div>
                    <button type="button" wire:click="closeResolveModal" class="wf-btn">&times;</button>
                </div>
                <form wire:submit="saveDiscrepancyResolution" style="display:flex;flex-direction:column;gap:.75rem;">
                    <div>
                        <label class="cbm-form-label">Verification Result *</label>
                        <select wire:model="resResolutionType" class="cbm-form-select" required>
                            @foreach(\App\Models\RosterDiscrepancy::RESOLUTION_LABELS as $rKey => $rLabel)
                                <option value="{{ $rKey }}">{{ $rLabel }}</option>
                            @endforeach
                        </select>
                        @error('resResolutionType') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="cbm-form-label">Notes / Reason</label>
                        <textarea wire:model="resNotes" rows="3" class="cbm-form-input" placeholder="e.g. Present on shift, leader missed logging in DR / Medical letter received..."></textarea>
                        @error('resNotes') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                    <div style="display:flex;justify-content:flex-end;gap:.5rem;">
                        <button type="button" wire:click="closeResolveModal" class="wf-btn">Cancel</button>
                        <button type="submit" class="wf-btn wf-btn-primary">Save Verification</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

