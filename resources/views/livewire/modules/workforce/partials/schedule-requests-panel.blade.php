@php
    $showModCol = $showModuleColumn ?? false;
    $btnLabel = $createButtonLabel ?? 'New Request';
    $fixedMod = $fixedModuleType ?? null;
    $reqOpts = method_exists($this, 'reqFilterOptions') ? $this->reqFilterOptions() : ['stations' => [], 'divisions' => collect(), 'teams' => []];
    $reqDivMap = method_exists($this, 'resolveRequestDivisionMap') ? $this->resolveRequestDivisionMap($requests) : [];
    $showStaSelect = $seesAllStations ?? (count($reqOpts['stations']) > 1);
    $canScoreAssess = $canManageAnyScore ?? (auth()->user()?->canAny(['registry.assess_internal.manage', 'registry.assess_hc.manage']) ?? false);
    $selectedIdsCount = count($selectedRequestIds ?? []);
    $colSpan = ($showModCol ? 12 : 11) + ($canApprove ? 1 : 0);
    $reqHasFilters = ($reqStatusFilter ?? '') !== '' || ($reqSearch ?? '') !== '' || ($reqStationFilter ?? '') !== '' || ($reqDivisionFilter ?? '') !== '' || ($reqTeamFilter ?? '') !== '';
    $statusBadgeClass = fn (string $st): string => match ($st) {
        'approved' => 'wf-badge-approved',
        'rejected' => 'wf-badge-rejected',
        'cancelled' => 'wf-badge-cancelled',
        default => 'wf-badge-pending',
    };
    $codeBadgeClass = fn (string $code): string => match (strtoupper($code)) {
        'SPD' => 'wf-badge-spd',
        'ASM' => 'wf-badge-asm',
        default => 'wf-badge-tr',
    };
    $reqFilterCount = collect([
        ($reqStatusFilter ?? '') !== '',
        ($reqStationFilter ?? '') !== '',
        ($reqDivisionFilter ?? '') !== '',
        ($reqTeamFilter ?? '') !== '',
    ])->filter()->count();
@endphp

<div class="wf-wrap mcard-host" x-data="{ filterSheetOpen: false }" @keydown.escape.window="filterSheetOpen = false">
    <div class="wf-toolbar mcard-toolbar-wrap">
        <div class="wf-group mcard-filters-wrap">
            <div class="mcard-search-row mcard-bar-standalone">
                <input type="search" wire:model.live.debounce.250ms="reqSearch" class="cbm-form-input" style="min-width:14rem;width:auto;" placeholder="Cari ID, Nama, No. Request, Judul..." aria-label="Search requests">
                <x-mobile.filter-trigger :count="$reqFilterCount" />
            </div>

            <x-mobile.filter-sheet title="Filter Pengajuan Jadwal" :count="$reqFilterCount" :reset-action="method_exists($this, 'resetReqFilters') ? 'resetReqFilters' : null" :has-reset="$reqHasFilters">
                <div class="mcard-sheet-field">
                    <span class="mcard-sheet-label">Status Pengajuan</span>
                    <select wire:model.live="reqStatusFilter" class="cbm-form-select" style="width:auto;" aria-label="Filter request status">
                        <option value="">All Statuses</option>
                        <option value="pending">Pending Approval</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                @if($showStaSelect)
                    <div class="mcard-sheet-field">
                        <span class="mcard-sheet-label">Station (STA)</span>
                        <select wire:model.live="reqStationFilter" class="cbm-form-select" style="width:auto;" aria-label="Filter request station">
                            <option value="">All Stations</option>
                            @foreach($reqOpts['stations'] as $stOpt)
                                <option value="{{ $stOpt }}">{{ $stOpt }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="mcard-sheet-field">
                    <span class="mcard-sheet-label">Divisi</span>
                    <select wire:model.live="reqDivisionFilter" class="cbm-form-select" style="width:auto;" aria-label="Filter request division">
                        <option value="">All Divisions</option>
                        @foreach($reqOpts['divisions'] as $divOpt)
                            <option value="{{ $divOpt->id }}">{{ $divOpt->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mcard-sheet-field">
                    <span class="mcard-sheet-label">Tim</span>
                    <select wire:model.live="reqTeamFilter" class="cbm-form-select" style="width:auto;" aria-label="Filter request team">
                        <option value="">All Teams</option>
                        @foreach($reqOpts['teams'] as $tmOpt)
                            <option value="{{ $tmOpt }}">{{ $tmOpt }}</option>
                        @endforeach
                    </select>
                </div>
            </x-mobile.filter-sheet>

            @if($reqHasFilters && method_exists($this, 'resetReqFilters'))
                <button type="button" wire:click="resetReqFilters" class="wf-btn wf-btn-xs mcard-desktop-reset">Reset Filters</button>
            @endif
        </div>
        <div class="wf-group mcard-meta-row">
            <button type="button" wire:click="exportWorkforceRequests({{ $fixedMod ? "'".$fixedMod."'" : 'null' }})" class="wf-btn">
                Export Excel
            </button>
            @if($canRequest)
                <button type="button" wire:click="openCreateRequestModal({{ $fixedMod ? "'".$fixedMod."'" : 'null' }})" class="wf-btn wf-btn-primary">
                    + {{ $btnLabel }}
                </button>
            @endif
        </div>
    </div>

    <div class="mod-card mod-card-accent-blue">
        <div class="mod-toolbar" style="flex-wrap:wrap;gap:.6rem;">
            <div>
                <strong>Schedule Change Requests ({{ $requests instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? number_format($requests->total()) : count($requests) }})</strong>
                <div class="mod-subtitle">Approved requests automatically convert scheduled Roster shifts into TR / SPD / ASM.</div>
            </div>
            @if($canApprove)
                <div class="wf-group" style="flex-wrap:wrap;gap:.35rem;">
                    <button type="button" wire:click="toggleSelectAllPendingRequests({{ $fixedMod ? "'".$fixedMod."'" : 'null' }})" class="wf-btn wf-btn-xs">
                        Select All Pending
                    </button>
                    @if($selectedIdsCount > 0)
                        <span class="wf-badge wf-badge-info">{{ $selectedIdsCount }} selected</span>
                        <button type="button" wire:click="bulkApproveSelected" class="wf-btn wf-btn-xs wf-btn-success">
                            Approve Selected
                        </button>
                        <button type="button" wire:click="bulkRejectSelected" wire:confirm="Reject all selected pending requests?" class="wf-btn wf-btn-xs wf-btn-danger">
                            Reject Selected
                        </button>
                        <button type="button" wire:click="clearSelectedRequests" class="wf-btn wf-btn-xs">
                            Clear
                        </button>
                    @endif
                </div>
            @endif
        </div>
        <div class="mod-table-wrap mcard-desktop-table">
            <table class="mod-table">
                <caption class="visually-hidden">Schedule change requests and roster sync status</caption>
                <thead>
                    <tr>
                        @if($canApprove)<th scope="col" style="width:2rem;text-align:center;">SEL</th>@endif
                        <th scope="col">REQUEST NO</th>
                        @if($showModCol)<th scope="col">MODULE</th>@endif
                        <th scope="col">ID</th>
                        <th scope="col">NAME</th>
                        <th scope="col">DIVISION</th>
                        <th scope="col">STATION</th>
                        <th scope="col">TEAM</th>
                        <th scope="col">DATES</th>
                        <th scope="col">DETAILS</th>
                        <th scope="col">ROSTER SYNC</th>
                        <th scope="col">STATUS</th>
                        <th scope="col" style="text-align:right;">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $req)
                        @php
                            $snap = is_array($req->original_roster_snapshot) ? $req->original_roster_snapshot : [];
                            $origCodes = collect($snap)->pluck('shift_code')->filter()->unique()->values()->all();
                            $reqNikKey = strtoupper(trim((string) $req->employee_nik));
                            $reqDivName = $req->employee?->division?->name ?? ($reqDivMap[$reqNikKey] ?? '-');
                        @endphp
                        <tr wire:key="wf-req-{{ $req->id }}">
                            @if($canApprove)
                                <td style="text-align:center;">
                                    @if($req->status === 'pending')
                                        <input type="checkbox" wire:model.live="selectedRequestIds" value="{{ $req->id }}" aria-label="Select {{ $req->request_no }}">
                                    @else
                                        <span class="mod-subtitle">·</span>
                                    @endif
                                </td>
                            @endif
                            <td style="white-space:nowrap;">
                                <code>{{ $req->request_no }}</code>
                                @if($req->reference_no)
                                    <span class="mod-subtitle">· Ref: {{ $req->reference_no }}</span>
                                @endif
                            </td>
                            @if($showModCol)
                                <td>
                                    <span class="wf-badge {{ $codeBadgeClass($req->target_code) }}">
                                        {{ $req->moduleLabel() }} ({{ $req->target_code }})
                                    </span>
                                </td>
                            @endif
                            <td style="white-space:nowrap;"><code>{{ $req->employee_nik }}</code></td>
                            <td>
                                <div class="mod-aircraft-name">{{ $req->employee_name }}</div>
                            </td>
                            <td class="mod-subtitle">{{ $reqDivName }}</td>
                            <td><strong>{{ $req->station }}</strong></td>
                            <td class="mod-subtitle">{{ $req->team ?: '-' }}</td>
                            <td style="white-space:nowrap;">
                                <div>
                                    <span style="font-weight:600;">{{ $req->start_date->format('d M Y') }} – {{ $req->end_date->format('d M Y') }}</span>
                                    <span class="mod-subtitle">({{ $req->dayCount() }}d)</span>
                                </div>
                                <div class="mod-subtitle" style="font-size:.73rem;margin-top:.1rem;">
                                    Jam: <strong>{{ $req->timeRangeLabel() }}</strong>
                                    @if($req->certificate_expiry_date)
                                        · Exp Baru: <strong>{{ $req->certificate_expiry_date->format('d M Y') }}</strong>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div style="display:inline-flex;align-items:center;gap:.35rem;flex-wrap:wrap;">
                                    <span style="font-weight:600;">{{ $req->title }}</span>
                                    <span class="mod-subtitle">
                                        · {{ $req->category ?: '-' }}@if($req->module_type === 'spd' && ($req->origin_station || $req->location)) · {{ $req->origin_station ? $req->origin_station.' -> ' : '' }}{{ $req->location ?: '-' }}@elseif($req->location) · {{ $req->location }}@endif @if($req->module_type === 'spd' && $req->transport_mode) · {{ $req->transport_mode }}@endif
                                        @if($req->notes) · {{ $req->notes }}@endif
                                    </span>
                                </div>
                            </td>
                            <td>
                                @if($req->status === 'approved')
                                    <span class="wf-badge {{ $codeBadgeClass($req->target_code) }}">
                                        {{ $origCodes !== [] ? implode('/', $origCodes) : 'Schedule' }} &rarr; {{ $req->target_code }}
                                    </span>
                                    @if($req->roster_synced_at)
                                        <div class="mod-subtitle">{{ $req->roster_synced_at->format('d M H:i') }}</div>
                                    @endif
                                @else
                                    <span class="mod-subtitle">Not Applied</span>
                                @endif
                            </td>
                            <td>
                                <span class="wf-badge {{ $statusBadgeClass($req->status) }}">{{ $req->statusLabel() }}</span>
                                @if($req->requester)
                                    <div class="mod-subtitle">By {{ $req->requester->name }}</div>
                                @endif
                                @if($req->approver && $req->status === 'approved')
                                    <div class="mod-subtitle">Approved: {{ $req->approver->name }}</div>
                                @elseif($req->rejector && $req->status === 'rejected')
                                    <div class="mod-subtitle">Rejected: {{ $req->rejector->name }}</div>
                                @endif
                                @if($req->decision_notes)
                                    <div class="mod-subtitle" style="font-style:italic;">{{ $req->decision_notes }}</div>
                                @endif
                                @if($req->isCompleted())
                                    <div style="margin-top:.2rem;">
                                        <span class="wf-badge wf-badge-approved">Completed</span>
                                    </div>
                                @endif
                            </td>
                            <td style="text-align:right;white-space:nowrap;">
                                <div style="display:inline-flex;gap:.3rem;flex-wrap:wrap;justify-content:flex-end;">
                                    @if($req->status === 'pending' && $canApprove)
                                        <button type="button" wire:click="approveRequestNow({{ $req->id }})" class="wf-btn wf-btn-xs wf-btn-success">Approve</button>
                                        <button type="button" wire:click="openDecisionModal({{ $req->id }}, 'reject')" class="wf-btn wf-btn-xs wf-btn-danger">Reject</button>
                                    @endif
                                    @if($req->module_type === 'spd' && in_array($req->status, ['pending', 'approved'], true))
                                        <a href="{{ route('modules.spd.slip', $req->id) }}" target="_blank" rel="noopener" class="wf-btn wf-btn-xs" title="Open printable SPD Slip">Slip</a>
                                    @endif
                                    @if($req->module_type === 'training' && $req->status === 'approved' && ! $req->isCompleted() && ($canApprove || $canRequest) && method_exists($this, 'completeTrainingRequestNow'))
                                        <button type="button" wire:click="completeTrainingRequestNow({{ $req->id }})" class="wf-btn wf-btn-xs wf-btn-primary" title="Mark TR completed and update training validity">Complete TR</button>
                                    @endif
                                    @if($req->module_type === 'assessment' && $req->status === 'approved' && ! $req->isCompleted() && method_exists($this, 'openCompleteToScoreModal') && $canScoreAssess)
                                        <button type="button" wire:click="openCompleteToScoreModal({{ $req->id }})" class="wf-btn wf-btn-xs wf-btn-primary">Complete &amp; Score</button>
                                    @endif
                                    @if($canRequest && in_array($req->status, ['pending', 'approved', 'rejected'], true) && ! $req->isCompleted())
                                        <button type="button" wire:click="editScheduleRequest({{ $req->id }})" class="wf-btn wf-btn-xs">Edit</button>
                                    @endif
                                    @if(($canRequest || $canApprove) && in_array($req->status, ['pending', 'approved'], true) && ! $req->isCompleted())
                                        <button type="button" wire:click="openDecisionModal({{ $req->id }}, 'cancel')" class="wf-btn wf-btn-xs wf-btn-warn">Cancel</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $colSpan }}">
                                <div class="mod-empty">
                                    <div class="mod-empty-title">No schedule requests found</div>
                                    <div class="mod-empty-sub">Create a request to queue schedule changes for supervisor approval.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Expandable Card Grid: Schedule Requests --}}
        <div class="mcard-mobile-list" aria-label="Kartu pengajuan jadwal">
            @forelse($requests as $req)
                @php
                    $snap = is_array($req->original_roster_snapshot) ? $req->original_roster_snapshot : [];
                    $origCodes = collect($snap)->pluck('shift_code')->filter()->unique()->values()->all();
                    $reqNikKey = strtoupper(trim((string) $req->employee_nik));
                    $reqDivName = $req->employee?->division?->name ?? ($reqDivMap[$reqNikKey] ?? '-');
                    $reqTone = match ($req->status) {
                        'approved' => 'ok',
                        'rejected' => 'danger',
                        'pending' => 'warn',
                        default => null,
                    };
                @endphp
                <x-mobile.card wire:key="mcard-wfreq-{{ $req->id }}" :tone="$reqTone">
                    @if($canApprove && $req->status === 'pending')
                        <x-slot:leading>
                            <input type="checkbox" wire:model.live="selectedRequestIds" value="{{ $req->id }}" aria-label="Select {{ $req->request_no }}">
                        </x-slot:leading>
                    @endif
                    <x-slot:eyebrow>
                        <code>{{ $req->request_no }}</code>
                        <span class="mcard-chip">{{ $req->station }}</span>
                        @if($showModCol)
                            <span class="wf-badge {{ $codeBadgeClass($req->target_code) }}" style="font-size:.66rem;padding:.08rem .42rem;">{{ $req->moduleLabel() }}</span>
                        @endif
                    </x-slot:eyebrow>
                    <x-slot:title>{{ $req->employee_name }}</x-slot:title>
                    <x-slot:subtitle>{{ $req->title }} · {{ $req->employee_nik }}</x-slot:subtitle>
                    <x-slot:badge>
                        <span class="wf-badge {{ $statusBadgeClass($req->status) }}">{{ $req->statusLabel() }}</span>
                    </x-slot:badge>
                    <x-slot:summary>
                        <div class="mcard-stat">
                            <span class="mcard-stat-k">Tanggal</span>
                            <span class="mcard-stat-v">{{ $req->start_date->format('d M') }} – {{ $req->end_date->format('d M Y') }} ({{ $req->dayCount() }}d)</span>
                        </div>
                        <div class="mcard-stat">
                            <span class="mcard-stat-k">Roster Sync</span>
                            <span class="mcard-stat-v">{{ $req->status === 'approved' ? ($origCodes !== [] ? implode('/', $origCodes) : 'Schedule').' → '.$req->target_code : 'Not Applied' }}</span>
                        </div>
                    </x-slot:summary>

                    <div class="mcard-dl">
                        <div class="mcard-kv">
                            <span class="mcard-k">Divisi / Tim</span>
                            <span class="mcard-v">{{ $reqDivName }} · {{ $req->team ?: '-' }}</span>
                        </div>
                        <div class="mcard-kv">
                            <span class="mcard-k">Jam</span>
                            <span class="mcard-v">{{ $req->timeRangeLabel() }}</span>
                        </div>
                        <div class="mcard-kv mcard-dl-full">
                            <span class="mcard-k">Detail &amp; Lokasi</span>
                            <span class="mcard-v">
                                {{ $req->category ?: '-' }}
                                @if($req->module_type === 'spd' && ($req->origin_station || $req->location))
                                    · {{ $req->origin_station ? $req->origin_station.' → ' : '' }}{{ $req->location ?: '-' }}
                                @elseif($req->location)
                                    · {{ $req->location }}
                                @endif
                                @if($req->module_type === 'spd' && $req->transport_mode)
                                    · {{ $req->transport_mode }}
                                @endif
                                @if($req->notes)
                                    <div class="mod-subtitle" style="margin-top:.15rem;">{{ $req->notes }}</div>
                                @endif
                            </span>
                        </div>
                        @if($req->certificate_expiry_date)
                            <div class="mcard-kv">
                                <span class="mcard-k">Exp Baru</span>
                                <span class="mcard-v">{{ $req->certificate_expiry_date->format('d M Y') }}</span>
                            </div>
                        @endif
                        @if($req->requester || $req->approver || $req->rejector)
                            <div class="mcard-kv mcard-dl-full">
                                <span class="mcard-k">Riwayat Persetujuan</span>
                                <span class="mcard-v">
                                    @if($req->requester) Diajukan: {{ $req->requester->name }} @endif
                                    @if($req->approver && $req->status === 'approved') · Approved: {{ $req->approver->name }} @endif
                                    @if($req->rejector && $req->status === 'rejected') · Rejected: {{ $req->rejector->name }} @endif
                                    @if($req->decision_notes) <div class="mod-subtitle" style="font-style:italic;">{{ $req->decision_notes }}</div> @endif
                                </span>
                            </div>
                        @endif
                    </div>

                    <x-slot:actions>
                        @if($req->status === 'pending' && $canApprove)
                            <button type="button" wire:click="approveRequestNow({{ $req->id }})" class="wf-btn wf-btn-xs wf-btn-success">Approve</button>
                            <button type="button" wire:click="openDecisionModal({{ $req->id }}, 'reject')" class="wf-btn wf-btn-xs wf-btn-danger">Reject</button>
                        @endif
                        @if($req->module_type === 'spd' && in_array($req->status, ['pending', 'approved'], true))
                            <a href="{{ route('modules.spd.slip', $req->id) }}" target="_blank" rel="noopener" class="wf-btn wf-btn-xs">Slip SPD</a>
                        @endif
                        @if($req->module_type === 'training' && $req->status === 'approved' && ! $req->isCompleted() && ($canApprove || $canRequest) && method_exists($this, 'completeTrainingRequestNow'))
                            <button type="button" wire:click="completeTrainingRequestNow({{ $req->id }})" class="wf-btn wf-btn-xs wf-btn-primary">Complete TR</button>
                        @endif
                        @if($req->module_type === 'assessment' && $req->status === 'approved' && ! $req->isCompleted() && method_exists($this, 'openCompleteToScoreModal') && $canScoreAssess)
                            <button type="button" wire:click="openCompleteToScoreModal({{ $req->id }})" class="wf-btn wf-btn-xs wf-btn-primary">Complete &amp; Score</button>
                        @endif
                        @if($canRequest && in_array($req->status, ['pending', 'approved', 'rejected'], true) && ! $req->isCompleted())
                            <button type="button" wire:click="editScheduleRequest({{ $req->id }})" class="wf-btn wf-btn-xs">Edit</button>
                        @endif
                        @if(($canRequest || $canApprove) && in_array($req->status, ['pending', 'approved'], true) && ! $req->isCompleted())
                            <button type="button" wire:click="openDecisionModal({{ $req->id }}, 'cancel')" class="wf-btn wf-btn-xs wf-btn-warn">Cancel</button>
                        @endif
                    </x-slot:actions>
                </x-mobile.card>
            @empty
                <div class="mcard-empty">
                    <div class="mod-empty-title">Belum ada pengajuan jadwal</div>
                    <div class="mod-empty-sub">Buat pengajuan baru untuk menjadwalkan perubahan roster.</div>
                </div>
            @endforelse
        </div>
        @if($requests instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
            <div style="padding:.65rem 1rem;border-top:1px solid var(--cbm-border-subtle);font-size:.78rem;color:var(--cbm-text-muted);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
                <span>Menampilkan {{ $requests->firstItem() ?? 0 }}–{{ $requests->lastItem() ?? 0 }} dari {{ number_format($requests->total()) }} pengajuan</span>
                @if($requests->hasPages())
                    <div class="mod-pagination" style="padding:0;border:0;">{{ $requests->links() }}</div>
                @endif
            </div>
        @endif
    </div>
</div>
