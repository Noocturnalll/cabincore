<div class="wf-wrap">
    @include('livewire.modules.workforce.partials.styles')

    <x-master.page-header
        title="Assessment"
        subtitle="Manage Assessment schedules with Roster approval sync, Internal Assessment scores, and HC Assessment results."
        accent="blue"
        eyebrow="Development & Assessment"
    />

    <x-flash />

    {{-- Toolbar --}}
    <div class="wf-toolbar">
        <div class="wf-group">
            <input type="date" wire:model.live="activeDate" class="cbm-form-input" style="width:auto;" aria-label="Active date">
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
            @if($canRequest)
                <button type="button" wire:click="openCreateRequestModal('assessment')" class="wf-btn wf-btn-primary">
                    + New Assessment Schedule (ASM)
                </button>
            @endif
            <a href="{{ route('modules.workforce-dashboard') }}" wire:navigate class="wf-btn">Workforce Dashboard</a>
        </div>
    </div>

    {{-- Tabs --}}
    <nav class="wf-tabs" role="tablist" aria-label="Assessment module tabs">
        <button type="button" wire:click="setTab('dashboard')" class="wf-tab {{ $tab === 'dashboard' ? 'on' : '' }}">
            Dashboard
        </button>
        <button type="button" wire:click="setTab('requests')" class="wf-tab {{ $tab === 'requests' ? 'on' : '' }}">
            Schedule &amp; Approval (ASM) <span class="wf-tab-count">{{ $asmStats['pending'] ?? 0 }}</span>
        </button>
        <button type="button" wire:click="setTab('internal')" class="wf-tab {{ $tab === 'internal' ? 'on' : '' }}">
            Internal Assessment <span class="wf-tab-count">{{ $internalCount }}</span>
        </button>
        <button type="button" wire:click="setTab('hc')" class="wf-tab {{ $tab === 'hc' ? 'on' : '' }}">
            HC Assessment <span class="wf-tab-count">{{ $hcCount }}</span>
        </button>
    </nav>

    @if($tab === 'dashboard')
        <div class="wf-kpis">
            <div class="wf-kpi" style="--tone:#f59e0b;">
                <div class="wf-kpi-t">Active Assessment Today</div>
                <div class="wf-kpi-v">{{ number_format($asmStats['active_today'] ?? 0) }}</div>
                <div class="wf-kpi-s">{{ $date }}</div>
            </div>
            <div class="wf-kpi" style="--tone:#fbbf24;">
                <div class="wf-kpi-t">Pending ASM Approval</div>
                <div class="wf-kpi-v">{{ number_format($asmStats['pending'] ?? 0) }}</div>
                <div class="wf-kpi-s">Roster unchanged until approved</div>
            </div>
            <div class="wf-kpi" style="--tone:#10b981;">
                <div class="wf-kpi-t">Approved ASM Schedules</div>
                <div class="wf-kpi-v">{{ number_format($asmStats['approved'] ?? 0) }}</div>
                <div class="wf-kpi-s">Synced as ASM on Roster</div>
            </div>
            <div class="wf-kpi" style="--tone:#3b82f6;">
                <div class="wf-kpi-t">Internal Assessment Records</div>
                <div class="wf-kpi-v">{{ number_format($internalCount) }}</div>
                <div class="wf-kpi-s">Evaluations logged</div>
            </div>
            <div class="wf-kpi" style="--tone:#6366f1;">
                <div class="wf-kpi-t">HC Assessment Records</div>
                <div class="wf-kpi-v">{{ number_format($hcCount) }}</div>
                <div class="wf-kpi-s">Human Capital scores</div>
            </div>
        </div>

        @include('livewire.modules.workforce.partials.sibling-modules', [
            'currentModule' => 'assessment',
            'crossSummary' => $crossSummary,
            'unresolvedAlertsCount' => $alerts['summary']['unresolved'] ?? 0,
            'leaveCount' => $leaveSummary['cuti_count'] ?? 0,
            'sickCount' => $leaveSummary['sakit_count'] ?? 0,
        ])

        <div class="mod-card mod-card-accent-blue">
            <div class="mod-toolbar">
                <strong>Approved Assessment Sessions Today ({{ $date }} · {{ count($activeTodayAsm) }})</strong>
                <button type="button" wire:click="setTab('requests')" class="wf-btn wf-btn-xs">View All Schedules &rarr;</button>
            </div>
            <div class="mod-table-wrap mcard-desktop-table">
                <table class="mod-table">
                    <thead>
                        <tr><th>REQUEST NO</th><th>ID</th><th>NAME</th><th>DIVISION</th><th>STATION</th><th>TEAM</th><th>PERIOD</th><th>ASSESSMENT TITLE</th><th>APPROVED BY</th>@if($canManageAnyScore)<th style="text-align:right;">ACTION</th>@endif</tr>
                    </thead>
                    <tbody>
                        @forelse($activeTodayAsm as $asm)
                            @php
                                $asmNikKey = strtoupper(trim((string) $asm->employee_nik));
                                $asmDiv = $asm->employee?->division?->name ?? ($activeAsmDivMap[$asmNikKey] ?? '-');
                            @endphp
                            <tr>
                                <td><code>{{ $asm->request_no }}</code></td>
                                <td><code>{{ $asm->employee_nik ?: '-' }}</code></td>
                                <td><strong>{{ $asm->employee_name }}</strong></td>
                                <td>{{ $asmDiv }}</td>
                                <td><strong>{{ $asm->station ?: '-' }}</strong></td>
                                <td>{{ $asm->team ?: '-' }}</td>
                                <td>{{ $asm->start_date->format('d M Y') }} - {{ $asm->end_date->format('d M Y') }}</td>
                                <td>
                                    <div style="display:inline-flex;align-items:center;gap:.35rem;flex-wrap:wrap;">
                                        <strong>{{ $asm->title }}</strong>
                                        <span class="mod-subtitle">· {{ $asm->category ?: '-' }} @if($asm->location)· {{ $asm->location }}@endif</span>
                                    </div>
                                </td>
                                <td class="mod-subtitle">{{ $asm->approver?->name ?? '-' }}</td>
                                @if($canManageAnyScore)
                                    <td style="text-align:right;white-space:nowrap;">
                                        @if($asm->isCompleted())
                                            <span class="wf-badge wf-badge-approved">Completed</span>
                                        @else
                                            <button type="button" wire:click="openCompleteToScoreModal({{ $asm->id }})" class="wf-btn wf-btn-xs wf-btn-primary">Complete &amp; Score</button>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canManageAnyScore ? 10 : 9 }}" class="mod-subtitle" style="text-align:center;padding:1rem;">No approved assessment sessions scheduled on {{ $date }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Expandable Card Grid: Approved Assessment Today --}}
            <div class="mcard-mobile-list" aria-label="Kartu jadwal assessment hari ini">
                @forelse($activeTodayAsm as $asm)
                    @php
                        $asmNikKey = strtoupper(trim((string) $asm->employee_nik));
                        $asmDiv = $asm->employee?->division?->name ?? ($activeAsmDivMap[$asmNikKey] ?? '-');
                    @endphp
                    <x-mobile.card wire:key="mcard-asmtoday-{{ $asm->id }}" :tone="$asm->isCompleted() ? 'ok' : 'warn'">
                        <x-slot:eyebrow>
                            <code>{{ $asm->request_no }}</code>
                            <span class="mcard-chip">{{ $asm->station ?: '-' }}</span>
                        </x-slot:eyebrow>
                        <x-slot:title>{{ $asm->employee_name }}</x-slot:title>
                        <x-slot:subtitle>{{ $asm->title }} · {{ $asm->category ?: '-' }}</x-slot:subtitle>
                        <x-slot:badge>
                            <span class="wf-badge {{ $asm->isCompleted() ? 'wf-badge-approved' : 'wf-badge-asm' }}">
                                {{ $asm->isCompleted() ? 'Completed' : 'ASM Aktif' }}
                            </span>
                        </x-slot:badge>
                        <x-slot:summary>
                            <div class="mcard-stat">
                                <span class="mcard-stat-k">Periode</span>
                                <span class="mcard-stat-v">{{ $asm->start_date->format('d M') }} – {{ $asm->end_date->format('d M Y') }}</span>
                            </div>
                            <div class="mcard-stat">
                                <span class="mcard-stat-k">Divisi / Tim</span>
                                <span class="mcard-stat-v">{{ $asmDiv }} · {{ $asm->team ?: '-' }}</span>
                            </div>
                        </x-slot:summary>
                        <div class="mcard-dl">
                            <div class="mcard-kv">
                                <span class="mcard-k">ID Karyawan</span>
                                <span class="mcard-v"><code>{{ $asm->employee_nik ?: '-' }}</code></span>
                            </div>
                            <div class="mcard-kv">
                                <span class="mcard-k">Lokasi</span>
                                <span class="mcard-v">{{ $asm->location ?: '-' }}</span>
                            </div>
                            <div class="mcard-kv mcard-dl-full">
                                <span class="mcard-k">Approved By</span>
                                <span class="mcard-v">{{ $asm->approver?->name ?? '-' }}</span>
                            </div>
                        </div>
                        @if($canManageAnyScore && ! $asm->isCompleted())
                            <x-slot:actions>
                                <button type="button" wire:click="openCompleteToScoreModal({{ $asm->id }})" class="wf-btn wf-btn-xs wf-btn-primary">Complete &amp; Score</button>
                            </x-slot:actions>
                        @endif
                    </x-mobile.card>
                @empty
                    <div class="mcard-empty">Tidak ada jadwal assessment aktif pada {{ $date }}.</div>
                @endforelse
            </div>
        </div>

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
            'fixedModuleType' => 'assessment',
            'createButtonLabel' => 'New Assessment Request',
            'canRequest' => $canRequest,
            'canApprove' => $canApprove,
            'canManageAnyScore' => $canManageAnyScore,
        ])
    @else
        {{-- Sub-modules: Internal Assessment or HC Assessment Scores (reusing existing RegistryRecord data) --}}
        @php
            $asmScoreFilterCount = collect([$scoreDivisionFilter !== '', $scoreStationFilter !== ''])->filter()->count();
            $asmScoreHasAnyFilter = $scoreSearch !== '' || $asmScoreFilterCount > 0;
        @endphp
        <div class="wf-wrap mcard-host" x-data="{ filterSheetOpen: false }" @keydown.escape.window="filterSheetOpen = false">
        <div class="wf-toolbar mcard-toolbar-wrap">
            <div class="wf-group mcard-filters-wrap">
                <div class="mcard-search-row mcard-bar-standalone">
                    <input type="search" wire:model.live.debounce.250ms="scoreSearch" class="cbm-form-input" style="min-width:14rem;width:auto;" placeholder="Cari ID, Nama, Periode, Assessor...">
                    <x-mobile.filter-trigger :count="$asmScoreFilterCount" />
                </div>

                <x-mobile.filter-sheet title="Filter Skor Assessment" :count="$asmScoreFilterCount" reset-action="resetScoreFilters" :has-reset="$asmScoreHasAnyFilter">
                    @if($seesAllDivs)
                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Divisi</span>
                            <select wire:model.live="scoreDivisionFilter" class="cbm-form-select" style="width:auto;">
                                <option value="">All Divisions</option>
                                @foreach($divisions as $d)
                                    <option value="{{ $d->id }}">{{ $d->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="mcard-sheet-field">
                        <span class="mcard-sheet-label">Station (STA)</span>
                        <select wire:model.live="scoreStationFilter" class="cbm-form-select" style="width:auto;" aria-label="Filter Score Station">
                            <option value="">All Stations</option>
                            @foreach($stationOptions as $sta)
                                <option value="{{ $sta }}">{{ $sta }}</option>
                            @endforeach
                        </select>
                    </div>
                </x-mobile.filter-sheet>

                @if($asmScoreHasAnyFilter)
                    <button type="button" wire:click="resetScoreFilters" class="wf-btn wf-btn-xs mcard-desktop-reset">Reset Filters</button>
                @endif
            </div>
            <div class="wf-group mcard-meta-row">
                <button type="button" wire:click="exportScores('{{ $activeScoreModule }}')" class="wf-btn">Export Excel</button>
                @if($canManageScore)
                    <button type="button" wire:click="openImportScoreModal('{{ $activeScoreModule }}')" class="wf-btn">Import Excel</button>
                    <button type="button" wire:click="openCreateScoreModal('{{ $activeScoreModule }}')" class="wf-btn wf-btn-primary">
                        + Add {{ $activeScoreModule === 'assess_hc' ? 'HC Assessment' : 'Internal Assessment' }}
                    </button>
                @endif
            </div>
        </div>

        <div class="mod-card mod-card-accent-blue">
            <div class="mod-toolbar">
                <strong>{{ $activeScoreModule === 'assess_hc' ? 'HC Assessment Scores' : 'Internal Assessment Scores' }}</strong>
                <span class="mod-subtitle">Synchronized with Assessment Registry records.</span>
            </div>
            <div class="mod-table-wrap mcard-desktop-table">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>NAME</th>
                            <th>DIVISION</th>
                            <th>STATION</th>
                            <th>POSITION</th>
                            <th>PERIOD</th>
                            <th style="text-align:right;">SCORE</th>
                            <th>GRADE</th>
                            <th>ASSESSOR</th>
                            <th>VALID UNTIL</th>
                            <th>NOTES</th>
                            @if($canManageScore)<th style="text-align:right;">ACTION</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($scoreRecords as $rec)
                            @php
                                $sp = $scoreProfiles[$rec->id] ?? ['nik' => '-', 'station' => '-', 'division' => ($rec->division?->name ?? '-'), 'position' => '-'];
                                $asmDue = $rec->due_date ?? (!empty($rec->data['valid_until']) ? \Carbon\Carbon::parse($rec->data['valid_until']) : null);
                                $asmTier = \App\Support\ExpiryStatus::tier($asmDue, 3, 2, 1, today());
                                $asmDays = \App\Support\ExpiryStatus::daysRemaining($asmDue, today());
                                $asmMeta = \App\Support\ExpiryStatus::tierMeta($asmTier, $asmDays);
                            @endphp
                            <tr wire:key="score-rec-{{ $rec->id }}">
                                <td><code>{{ $sp['nik'] }}</code></td>
                                <td><strong>{{ $rec->data['employee'] ?? $rec->title }}</strong></td>
                                <td>{{ $sp['division'] }}</td>
                                <td><strong>{{ $sp['station'] }}</strong></td>
                                <td class="mod-subtitle">{{ $sp['position'] ?? '-' }}</td>
                                <td>{{ $rec->data['period'] ?? '-' }}</td>
                                <td style="text-align:right;"><strong>{{ $rec->data['score'] ?? '-' }}</strong></td>
                                <td>
                                    @if(!empty($rec->data['grade']))
                                        <span class="wf-badge wf-badge-info">{{ $rec->data['grade'] }}</span>
                                    @else
                                        <span class="mod-subtitle">-</span>
                                    @endif
                                </td>
                                <td>{{ $rec->data['assessor'] ?? '-' }}</td>
                                <td>
                                    @if($asmDue)
                                        <div style="display:inline-flex;align-items:center;gap:.35rem;white-space:nowrap;">
                                            <span style="font-weight:700;font-size:.78rem;">{{ $asmDue->format('d M Y') }}</span>
                                            <span class="wf-badge {{ in_array($asmTier, ['expired', 'critical'], true) ? 'wf-badge-danger' : (in_array($asmTier, ['attention', 'early_notice'], true) ? 'wf-badge-warning' : 'wf-badge-success') }}">
                                                {{ $asmMeta['short_label'] }}{{ $asmMeta['days_text'] ? ' · '.$asmMeta['days_text'] : '' }}
                                            </span>
                                        </div>
                                    @else
                                        <span class="mod-subtitle">-</span>
                                    @endif
                                </td>
                                <td class="mod-subtitle">{{ $rec->data['notes'] ?? '-' }}</td>
                                @if($canManageScore)
                                    <td style="text-align:right;white-space:nowrap;">
                                        <button type="button" wire:click="editScoreRecord({{ $rec->id }})" class="wf-btn wf-btn-xs">Edit</button>
                                        <button type="button" wire:click="deleteScoreRecord({{ $rec->id }})" wire:confirm="Delete this assessment score record?" class="wf-btn wf-btn-xs wf-btn-danger">Delete</button>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManageScore ? 12 : 11 }}" class="mod-subtitle" style="text-align:center;padding:1.25rem;">No assessment score records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Expandable Card Grid: Assessment Scores --}}
            <div class="mcard-mobile-list" aria-label="Kartu nilai assessment">
                @forelse($scoreRecords as $rec)
                    @php
                        $sp = $scoreProfiles[$rec->id] ?? ['nik' => '-', 'station' => '-', 'division' => ($rec->division?->name ?? '-'), 'position' => '-'];
                        $asmDue = $rec->due_date ?? (!empty($rec->data['valid_until']) ? \Carbon\Carbon::parse($rec->data['valid_until']) : null);
                        $asmTier = \App\Support\ExpiryStatus::tier($asmDue, 3, 2, 1, today());
                        $asmDays = \App\Support\ExpiryStatus::daysRemaining($asmDue, today());
                        $asmMeta = \App\Support\ExpiryStatus::tierMeta($asmTier, $asmDays);
                        $asmTone = in_array($asmTier, ['expired', 'critical'], true)
                            ? 'danger'
                            : ($asmTier === 'attention' ? 'warn' : 'ok');
                    @endphp
                    <x-mobile.card wire:key="mcard-asmscore-{{ $rec->id }}" :tone="$asmTone">
                        <x-slot:eyebrow>
                            <code>{{ $sp['nik'] }}</code>
                            <span class="mcard-chip">{{ $sp['station'] }}</span>
                            <span>{{ $rec->data['period'] ?? '-' }}</span>
                        </x-slot:eyebrow>
                        <x-slot:title>{{ $rec->data['employee'] ?? $rec->title }}</x-slot:title>
                        <x-slot:subtitle>{{ $sp['division'] }} · {{ $sp['position'] ?? '-' }}</x-slot:subtitle>
                        <x-slot:badge>
                            @if(!empty($rec->data['grade']))
                                <span class="wf-badge wf-badge-info">Grade {{ $rec->data['grade'] }}</span>
                            @else
                                <span class="wf-badge wf-badge-info">{{ $rec->data['score'] ?? '-' }}</span>
                            @endif
                        </x-slot:badge>
                        <x-slot:summary>
                            <div class="mcard-stat">
                                <span class="mcard-stat-k">Skor</span>
                                <span class="mcard-stat-v">{{ $rec->data['score'] ?? '-' }}</span>
                            </div>
                            <div class="mcard-stat">
                                <span class="mcard-stat-k">Berlaku s/d</span>
                                <span class="mcard-stat-v">{{ $asmDue ? $asmDue->format('d M Y') : '-' }}</span>
                            </div>
                        </x-slot:summary>
                        <div class="mcard-dl">
                            <div class="mcard-kv">
                                <span class="mcard-k">Assessor</span>
                                <span class="mcard-v">{{ $rec->data['assessor'] ?? '-' }}</span>
                            </div>
                            <div class="mcard-kv">
                                <span class="mcard-k">Status Masa Berlaku</span>
                                <span class="mcard-v">{{ $asmDue ? $asmMeta['short_label'].($asmMeta['days_text'] ? ' · '.$asmMeta['days_text'] : '') : '-' }}</span>
                            </div>
                            <div class="mcard-kv mcard-dl-full">
                                <span class="mcard-k">Catatan</span>
                                <span class="mcard-v">{{ $rec->data['notes'] ?? '-' }}</span>
                            </div>
                        </div>
                        @if($canManageScore)
                            <x-slot:actions>
                                <button type="button" wire:click="editScoreRecord({{ $rec->id }})" class="wf-btn wf-btn-xs wf-btn-primary">Edit</button>
                                <button type="button" wire:click="deleteScoreRecord({{ $rec->id }})" wire:confirm="Delete this assessment score record?" class="wf-btn wf-btn-xs wf-btn-danger">Hapus</button>
                            </x-slot:actions>
                        @endif
                    </x-mobile.card>
                @empty
                    <div class="mcard-empty">Belum ada data nilai assessment.</div>
                @endforelse
            </div>
            @if($scoreRecords && $scoreRecords->total() > 0)
                <div style="padding:.65rem 1rem;border-top:1px solid var(--cbm-border-subtle);font-size:.78rem;color:var(--cbm-text-muted);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
                    <span>Menampilkan {{ $scoreRecords->firstItem() ?? 0 }}–{{ $scoreRecords->lastItem() ?? 0 }} dari {{ number_format($scoreRecords->total()) }} data</span>
                    @if($scoreRecords->hasPages())
                        <div class="mod-pagination" style="padding:0;border:0;">{{ $scoreRecords->links() }}</div>
                    @endif
                </div>
            @endif
        </div>
        </div>
    @endif

    {{-- Score Create / Edit Modal --}}
    @if($showScoreModal)
        <div class="wf-modal-backdrop" wire:click.self="$set('showScoreModal', false)">
            <div class="wf-modal" style="max-width:34rem;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
                    <h3 style="margin:0;font-size:1.05rem;font-weight:800;">
                        {{ $scoreRecordId ? 'Edit' : ($completingRequestId ? 'Complete ASM & Record' : 'Add') }} {{ $scoreModule === 'assess_hc' ? 'HC Assessment' : 'Internal Assessment' }}
                    </h3>
                    <button type="button" wire:click="$set('showScoreModal', false)" class="wf-btn">&times;</button>
                </div>
                <form wire:submit="saveScoreRecord" style="display:flex;flex-direction:column;gap:.75rem;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;">
                        <div>
                            <label class="cbm-form-label">Assessment Type *</label>
                            <select wire:model="scoreModule" class="cbm-form-select" @disabled($scoreRecordId !== null)>
                                @if($this->canManageScore('assess_internal') || $scoreModule === 'assess_internal')
                                    <option value="assess_internal">Internal Assessment</option>
                                @endif
                                @if($this->canManageScore('assess_hc') || $scoreModule === 'assess_hc')
                                    <option value="assess_hc">HC Assessment</option>
                                @endif
                            </select>
                        </div>
                        <div>
                            <label class="cbm-form-label">Division *</label>
                            <select wire:model="scoreDivisionId" class="cbm-form-select" @disabled(!$seesAllDivs) required>
                                <option value="">-- Select Division --</option>
                                @foreach($divisions as $d)
                                    <option value="{{ $d->id }}">{{ $d->name }}</option>
                                @endforeach
                            </select>
                            @error('scoreDivisionId') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 2fr 1fr;gap:.65rem;">
                        <div>
                            <label class="cbm-form-label">Employee ID</label>
                            <input type="text" wire:model.live.debounce.350ms="scoreForm.nik" class="cbm-form-input" placeholder="Auto-lookup">
                            @error('scoreForm.nik') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="cbm-form-label">Employee Name *</label>
                            <input type="text" wire:model="scoreForm.employee" class="cbm-form-input" required>
                            @error('scoreForm.employee') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="cbm-form-label">Station</label>
                            <input type="text" wire:model="scoreForm.station" class="cbm-form-input" placeholder="e.g. CGK">
                            @error('scoreForm.station') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:.65rem;">
                        <div>
                            <label class="cbm-form-label">Period *</label>
                            <input type="text" wire:model="scoreForm.period" class="cbm-form-input" placeholder="e.g. 2026-Q4" required>
                            @error('scoreForm.period') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="cbm-form-label">Score *</label>
                            <input type="number" step="0.1" wire:model="scoreForm.score" class="cbm-form-input" required>
                            @error('scoreForm.score') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="cbm-form-label">Grade</label>
                            <select wire:model="scoreForm.grade" class="cbm-form-select">
                                <option value="">-</option>
                                @foreach(app(\App\Services\Master\MasterSettings::class)->options('assessment_grade') as $gCode => $gLabel)
                                    <option value="{{ $gCode }}">{{ $gCode }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="cbm-form-label">Assessor</label>
                            <input type="text" wire:model="scoreForm.assessor" class="cbm-form-input">
                        </div>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.65rem;">
                        <div>
                            <label class="cbm-form-label">Assessment Date (Roster Sync)</label>
                            <input type="date" wire:model="scoreForm.assessment_date" class="cbm-form-input">
                            @error('scoreForm.assessment_date') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="cbm-form-label">Valid Until</label>
                            <input type="date" wire:model="scoreForm.valid_until" class="cbm-form-input">
                            @error('scoreForm.valid_until') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="cbm-form-label">Notes</label>
                            <textarea wire:model="scoreForm.notes" rows="2" class="cbm-form-input"></textarea>
                        </div>
                    </div>
                    <div style="display:flex;justify-content:flex-end;gap:.5rem;">
                        <button type="button" wire:click="$set('showScoreModal', false)" class="wf-btn">Cancel</button>
                        <button type="submit" class="wf-btn wf-btn-primary">Save Score</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Score Import Modal --}}
    @if($showImportScoreModal)
        <div class="wf-modal-backdrop" wire:click.self="closeImportScoreModal">
            <div class="wf-modal" style="max-width:30rem;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
                    <h3 style="margin:0;font-size:1.05rem;font-weight:800;">
                        Import {{ $importScoreModule === 'assess_hc' ? 'HC Assessment' : 'Internal Assessment' }} Scores
                    </h3>
                    <button type="button" wire:click="closeImportScoreModal" class="wf-btn">&times;</button>
                </div>
                <p class="mod-subtitle" style="margin:0 0 .85rem;line-height:1.45;">
                    Upload an Excel (.xlsx, .xls) or CSV file with headers: <em>Employee Name</em>, <em>Period</em>, <em>Score</em> (optional: <em>ID</em>, <em>Station</em>, <em>Division</em>, <em>Grade</em>, <em>Assessor</em>, <em>Notes</em>).
                </p>
                <div style="margin-bottom:.85rem;">
                    <input type="file" wire:model="importScoreFile" accept=".xlsx,.xls,.csv" class="cbm-form-input">
                    @error('importScoreFile') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div style="display:flex;justify-content:flex-end;gap:.5rem;">
                    <button type="button" wire:click="closeImportScoreModal" class="wf-btn">Cancel</button>
                    <button type="button" wire:click="importScoreExcel" wire:loading.attr="disabled" class="wf-btn wf-btn-primary">
                        <span wire:loading.remove wire:target="importScoreExcel">Start Import</span>
                        <span wire:loading wire:target="importScoreExcel">Processing...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    @include('livewire.modules.workforce.partials.schedule-request-modals', [
        'fixedModuleType' => 'assessment',
        'employeeDirectory' => $employeeDirectory,
        'categories' => $categories,
        'seesAllStations' => $seesAllStations,
    ])
</div>
