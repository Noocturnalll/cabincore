<div class="cbm-page-container">
    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-blue">Station Jobdesk</div>
            <h1 class="mod-title" style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;margin:0;">
                <span>Job Desk</span>
                @if($stationFilter !== '')
                    <span class="badge badge-info" style="font-size:.78rem;padding:.25rem .7rem;">STA {{ $stationFilter }}</span>
                @else
                    <span class="badge" style="font-size:.75rem;padding:.22rem .65rem;background:var(--cbm-bg-subtle);color:var(--cbm-text-muted);border:1px solid var(--cbm-card-border);">All Stations</span>
                @endif
                @if($divisionFilter !== '' && isset($divisions[$divisionFilter]))
                    @php
                        $hdrDivColor = match ($divisionFilter) {
                            'aiec' => '#10b981',
                            'painting' => '#8b5cf6',
                            default => '#3b82f6',
                        };
                    @endphp
                    <span class="badge" style="font-size:.75rem;padding:.22rem .65rem;background:{{ $hdrDivColor }}22;color:{{ $hdrDivColor }};border:1px solid {{ $hdrDivColor }}55;font-weight:800;">
                        {{ $divisions[$divisionFilter] }}
                    </span>
                @endif
            </h1>
            <div class="mod-subtitle">
                Pusat seluruh jobdesk per Plan STA dengan pemisahan divisi <strong>CBM</strong>, <strong>AIEC</strong>, dan <strong>Painting</strong>. Upload foto evidence langsung menutup job; sinkron DJA hanya berlaku untuk DJA NSRDI.
            </div>
        </div>
        <div class="mod-actions" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;">
            @if($canUnplannedNsrdi)
                <button type="button" wire:click="openUnplannedNsrdiModal" class="mod-btn-primary">
                    + Unplanned NSRDI + Evidence
                </button>
            @endif
            @if(\App\Services\Auth\ModulePermissionService::canView(auth()->user(), 'dja'))
                <a href="{{ route('modules.dja') }}" wire:navigate class="mod-btn-outline" style="text-decoration:none;">
                    Buka DJA
                </a>
            @endif
            @if(\App\Services\Auth\ModulePermissionService::canView(auth()->user(), 'daily_report'))
                <a href="{{ route('modules.reporting') }}" wire:navigate class="mod-btn-outline" style="text-decoration:none;">
                    Reporting
                </a>
            @endif
        </div>
    </div>

    {{-- Station Switcher Strip --}}
    <div class="mod-card" style="padding:.85rem 1.1rem;margin-bottom:1rem;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;">
            <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;flex:1;">
                <span style="font-size:.73rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--cbm-text-muted);margin-right:.25rem;">
                    Plan STA:
                </span>
                @if($allowedStations === null || count($allowedStations) > 1)
                    <button type="button"
                        wire:click="selectStation('')"
                        class="mod-btn-outline"
                        style="padding:.3rem .7rem;font-size:.76rem;border-radius:9999px;{{ $stationFilter === '' ? 'background:var(--cbm-blue,#355BF5);color:#fff;border-color:transparent;' : '' }}">
                        Semua STA ({{ number_format(array_sum($stationCounts)) }})
                    </button>
                @endif
                @foreach($stationCounts as $staCode => $cnt)
                    <button type="button"
                        wire:click="selectStation('{{ $staCode }}')"
                        class="mod-btn-outline"
                        style="padding:.3rem .7rem;font-size:.76rem;border-radius:9999px;{{ $stationFilter === $staCode ? 'background:var(--cbm-blue,#355BF5);color:#fff;border-color:transparent;' : '' }}">
                        <strong>{{ $staCode }}</strong>
                        <span style="opacity:.85;">({{ number_format($cnt) }})</span>
                    </button>
                @endforeach
            </div>
            <div style="min-width:190px;">
                <select wire:model.live="stationFilter" class="cbm-select-control" aria-label="Filter Station" style="width:100%;font-size:.8rem;">
                    @if($allowedStations === null || count($allowedStations) > 1)
                        <option value="">Semua Station Diizinkan</option>
                    @endif
                    @foreach($stationOptions as $staOpt)
                        <option value="{{ $staOpt->kode }}">{{ $staOpt->kode }}{{ $staOpt->nama && $staOpt->nama !== $staOpt->kode ? ' — '.$staOpt->nama : '' }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Division Switcher (CBM / AIEC / Painting) --}}
        <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;margin-top:.7rem;padding-top:.7rem;border-top:1px solid var(--cbm-card-border);">
            <span style="font-size:.73rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--cbm-text-muted);margin-right:.25rem;">
                Divisi Leader:
            </span>
            <button type="button"
                wire:click="setDivision('')"
                class="mod-btn-outline"
                style="padding:.28rem .72rem;font-size:.75rem;border-radius:9999px;font-weight:700;{{ $divisionFilter === '' ? 'background:var(--cbm-text);color:var(--cbm-card-bg,#17161B);border-color:transparent;' : '' }}">
                Semua Divisi ({{ number_format(array_sum($divisionCounts)) }})
            </button>
            @foreach($divisions as $divKey => $divLabel)
                @php
                    $divColor = match ($divKey) {
                        'aiec' => '#10b981',
                        'painting' => '#8b5cf6',
                        default => '#3b82f6',
                    };
                    $isDivActive = $divisionFilter === $divKey;
                @endphp
                <button type="button"
                    wire:click="setDivision('{{ $divKey }}')"
                    class="mod-btn-outline"
                    style="padding:.28rem .75rem;font-size:.75rem;border-radius:9999px;font-weight:800;{{ $isDivActive ? "background:{$divColor};color:#fff;border-color:transparent;" : "border-color:{$divColor}55;color:{$divColor};" }}">
                    {{ $divLabel }}
                    <span style="opacity:.88;">({{ number_format($divisionCounts[$divKey] ?? 0) }})</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Summary KPI Cards --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(185px,1fr));gap:.85rem;margin-bottom:1.15rem;">
        <div class="mod-card" style="padding:.9rem 1.1rem;">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--cbm-text-muted);">
                Total Job {{ $stationFilter !== '' ? 'STA '.$stationFilter : '' }}
            </div>
            <div style="font-size:1.55rem;font-weight:800;color:var(--cbm-text);margin-top:.2rem;">{{ number_format($summary['total']) }}</div>
            <div style="font-size:.74rem;color:var(--cbm-text-muted);margin-top:.15rem;">Gabungan seluruh sumber aktif</div>
        </div>
        <div class="mod-card" style="padding:.9rem 1.1rem;">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#3b82f6;">
                Dari DJA (Planned)
            </div>
            <div style="font-size:1.55rem;font-weight:800;color:#3b82f6;margin-top:.2rem;">{{ number_format($summary['planned']) }}</div>
            <div style="font-size:.74rem;color:var(--cbm-text-muted);margin-top:.15rem;">Penugasan langsung dari DJA</div>
        </div>
        <div class="mod-card" style="padding:.9rem 1.1rem;">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#8b5cf6;">
                Sumber Lain / Non-DJA
            </div>
            <div style="font-size:1.55rem;font-weight:800;color:#8b5cf6;margin-top:.2rem;">{{ number_format($summary['non_dja']) }}</div>
            <div style="font-size:.74rem;color:var(--cbm-text-muted);margin-top:.15rem;">Unplanned, LGT, PPO, AIEC, CML, dll</div>
        </div>
        <div class="mod-card" style="padding:.9rem 1.1rem;">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#f59e0b;">
                Open / Belum Selesai
            </div>
            <div style="font-size:1.55rem;font-weight:800;color:#f59e0b;margin-top:.2rem;">{{ number_format($summary['open']) }}</div>
            <div style="font-size:.74rem;color:var(--cbm-text-muted);margin-top:.15rem;">Closed di filter ini: {{ number_format($summary['closed']) }}</div>
        </div>
    </div>

    {{-- Empty Status Notification Banner --}}
    @if(($summary['pending_status'] ?? 0) > 0 || $onlyEmptyStatus)
        <div class="mod-card" style="padding:.75rem 1.05rem;margin-bottom:1rem;border-left:4px solid #f59e0b;background:rgba(245,158,11,.1);display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;">
            <div style="font-size:.8rem;color:var(--cbm-text);font-weight:600;">
                <strong style="color:#f59e0b;">Perhatian Status Kosong:</strong>
                Terdapat <strong>{{ number_format($summary['pending_status'] ?? 0) }}</strong> pekerjaan WO / DMI / NSRDI yang statusnya masih kosong (belum dipilih <strong>Closed</strong> atau <strong>Open + Reason</strong>).
            </div>
            <button type="button" wire:click="toggleOnlyEmptyStatus" class="mod-btn-outline" style="padding:.3rem .75rem;font-size:.75rem;border-color:#f59e0b;color:#f59e0b;font-weight:700;">
                {{ $onlyEmptyStatus ? 'Tampilkan Semua Job' : 'Filter Belum Diisi ('.number_format($summary['pending_status'] ?? 0).')' }}
            </button>
        </div>
    @endif

    {{-- Main Jobdesk Table Card --}}
    <div class="mod-card mod-card-accent-blue">
        <div class="cbm-tabs">
            <button type="button" wire:click="setTab('active')" class="cbm-tab {{ $activeTab === 'active' ? 'active' : '' }}">
                Jobdesk Aktif (Open)
            </button>
            <button type="button" wire:click="setTab('planned')" class="cbm-tab {{ $activeTab === 'planned' ? 'active' : '' }}">
                Dari DJA
            </button>
            <button type="button" wire:click="setTab('other')" class="cbm-tab {{ $activeTab === 'other' ? 'active' : '' }}">
                Non-DJA / Modul Lain
            </button>
            <button type="button" wire:click="setTab('all')" class="cbm-tab {{ $activeTab === 'all' ? 'active' : '' }}">
                Semua Status
            </button>
        </div>

        {{-- Filter Bar --}}
        <div style="display:flex;align-items:center;justify-content:space-between;gap:.65rem;flex-wrap:wrap;padding:.8rem 1.25rem;border-bottom:1px solid var(--cbm-card-border);background:var(--cbm-bg-subtle);">
            <div style="display:flex;align-items:center;gap:.55rem;flex-wrap:wrap;flex:1;">
                <input type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari A/C reg, WO/NSRDI/DMI, task card, deskripsi..."
                    class="cbm-input"
                    style="min-width:240px;flex:1;max-width:340px;font-size:.8rem;">

                <select wire:model.live="sourceFilter" class="cbm-select-control" aria-label="Filter Sumber" style="min-width:170px;font-size:.8rem;">
                    <option value="">Semua Sumber Job</option>
                    @foreach($sources as $srcKey => $srcLabel)
                        @if(($sourceCounts[$srcKey] ?? 0) > 0 || $sourceFilter === $srcKey)
                            <option value="{{ $srcKey }}">{{ $srcLabel }} ({{ number_format($sourceCounts[$srcKey] ?? 0) }})</option>
                        @endif
                    @endforeach
                </select>

                <input type="date"
                    wire:model.live="dateFilter"
                    aria-label="Filter Tanggal"
                    class="cbm-input"
                    style="font-size:.8rem;">

                <button type="button"
                    wire:click="setDateToday"
                    class="mod-btn-outline"
                    style="padding:.32rem .68rem;font-size:.74rem;{{ $dateFilter === now()->toDateString() ? 'background:rgba(13,148,136,.15);color:#0d9488;border-color:rgba(13,148,136,.45);font-weight:700;' : '' }}">
                    Hari Ini ({{ now()->format('d M') }})
                </button>
                <button type="button"
                    wire:click="clearDateFilter"
                    class="mod-btn-outline"
                    style="padding:.32rem .68rem;font-size:.74rem;{{ $dateFilter === '' ? 'background:rgba(59,130,246,.12);color:#3b82f6;border-color:rgba(59,130,246,.35);font-weight:700;' : '' }}">
                    Semua Tanggal
                </button>

                @if($divisionFilter !== '' || $sourceFilter !== '' || $dateFilter !== '' || $search !== '' || $activeTab !== 'active' || $onlyEmptyStatus)
                    <button type="button" wire:click="resetFilters" class="mod-btn-outline" style="padding:.35rem .75rem;font-size:.76rem;">
                        Reset Filter
                    </button>
                @endif
            </div>
            <div style="font-size:.76rem;color:var(--cbm-text-muted);font-weight:600;">
                Menampilkan {{ number_format($jobs->total()) }} job
            </div>
        </div>

        {{-- Source Quick Pills --}}
        @if(!empty($sourceCounts))
            <div style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;padding:.55rem 1.25rem;border-bottom:1px solid var(--cbm-card-border);">
                <button type="button"
                    wire:click="setSource('')"
                    class="mod-btn-outline"
                    style="padding:.2rem .58rem;font-size:.72rem;border-radius:9999px;{{ $sourceFilter === '' ? 'background:rgba(59,130,246,.14);color:#3b82f6;border-color:rgba(59,130,246,.4);font-weight:700;' : '' }}">
                    Semua Sumber
                </button>
                @foreach($sourceCounts as $srcKey => $cnt)
                    <button type="button"
                        wire:click="setSource('{{ $srcKey }}')"
                        class="mod-btn-outline"
                        style="padding:.2rem .58rem;font-size:.72rem;border-radius:9999px;{{ $sourceFilter === $srcKey ? 'background:rgba(59,130,246,.14);color:#3b82f6;border-color:rgba(59,130,246,.4);font-weight:700;' : '' }}">
                        {{ $sources[$srcKey] ?? strtoupper($srcKey) }} ({{ number_format($cnt) }})
                    </button>
                @endforeach
            </div>
        @endif

        {{-- Desktop Table View (>= 768px) --}}
        <div class="mod-table-wrap mcard-desktop-table">
            @if($sourceFilter === 'wo')
                <table class="mod-table mod-table-compact">
                    <thead>
                        <tr>
                            <th>A/C REG</th>
                            <th>NO DOC</th>
                            <th>WO CAT</th>
                            <th style="min-width:165px;">TASK CARD DESCRIPTION</th>
                            <th>PN PICKLIST</th>
                            <th style="min-width:135px;">REMARKS PPC WG TO LM</th>
                            <th>PLAN STA</th>
                            <th style="text-align:right;min-width:175px;">STATUS (CLOSED / OPEN)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $job)
                            <tr wire:key="jobdesk-wo-{{ $job['uid'] }}">
                                <td style="white-space:nowrap;font-weight:800;">{{ $job['aircraft_registration'] ?: '-' }}</td>
                                <td style="white-space:nowrap;font-family:monospace;font-weight:700;">{{ $job['doc_no'] ?: '-' }}</td>
                                <td style="white-space:nowrap;">{{ $job['wo_category'] ?: '-' }}</td>
                                <td>{{ $job['task_card_description'] ?: ($job['title'] ?: '-') }}</td>
                                <td style="white-space:nowrap;font-family:monospace;">{{ $job['pn_picklist'] ?: '-' }}</td>
                                <td>{{ $job['remarks_ppc_to_lm'] ?: '-' }}</td>
                                <td style="white-space:nowrap;">
                                    <span class="badge badge-info" style="font-weight:700;">{{ $job['plan_station'] ?: ($job['station'] ?: '-') }}</span>
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    @include('livewire.modules.job-desk.partials.status-options', ['job' => $job, 'canWrite' => $canWrite])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align:center;padding:2.5rem 1rem;color:var(--cbm-text-muted);">
                                    Belum ada job WO yang cocok dengan filter{{ $stationFilter !== '' ? ' untuk Plan STA '.$stationFilter : '' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($sourceFilter === 'dmi')
                <table class="mod-table mod-table-compact">
                    <thead>
                        <tr>
                            <th>REG</th>
                            <th>DMI NO</th>
                            <th>DMI CAT</th>
                            <th>DEFER TYPE</th>
                            <th style="min-width:165px;">DMI DESCRIPTION</th>
                            <th>PN REQUIRED</th>
                            <th style="min-width:135px;">REMARKS</th>
                            <th style="text-align:right;min-width:175px;">STATUS (CLOSED / OPEN)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $job)
                            <tr wire:key="jobdesk-dmi-{{ $job['uid'] }}">
                                <td style="white-space:nowrap;font-weight:800;">{{ $job['aircraft_registration'] ?: '-' }}</td>
                                <td style="white-space:nowrap;font-family:monospace;font-weight:700;">{{ $job['doc_no'] ?: '-' }}</td>
                                <td style="white-space:nowrap;">{{ $job['dmi_category'] ?: '-' }}</td>
                                <td style="white-space:nowrap;">{{ $job['defer_type'] ?: '-' }}</td>
                                <td>{{ $job['dmi_description'] ?: ($job['title'] ?: '-') }}</td>
                                <td style="white-space:nowrap;font-family:monospace;">{{ $job['pn_required'] ?: '-' }}</td>
                                <td>{{ $job['remarks_text'] ?: '-' }}</td>
                                <td style="text-align:right;white-space:nowrap;">
                                    @include('livewire.modules.job-desk.partials.status-options', ['job' => $job, 'canWrite' => $canWrite])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align:center;padding:2.5rem 1rem;color:var(--cbm-text-muted);">
                                    Belum ada job DMI yang cocok dengan filter{{ $stationFilter !== '' ? ' untuk Plan STA '.$stationFilter : '' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($sourceFilter === 'nsrdi')
                <table class="mod-table mod-table-compact">
                    <thead>
                        <tr>
                            <th>AC REG</th>
                            <th>NSRDI</th>
                            <th style="min-width:165px;">FINDINGS DESCRIPTION</th>
                            <th>PART NUMBER</th>
                            <th>PART DESCRIPTION</th>
                            <th>PLAN STA</th>
                            <th style="min-width:135px;">REMARKS</th>
                            <th style="text-align:right;min-width:175px;">STATUS (CLOSED / OPEN)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $job)
                            <tr wire:key="jobdesk-nsrdi-{{ $job['uid'] }}">
                                <td style="white-space:nowrap;font-weight:800;">{{ $job['aircraft_registration'] ?: '-' }}</td>
                                <td style="white-space:nowrap;font-family:monospace;font-weight:700;">{{ $job['doc_no'] ?: '-' }}</td>
                                <td>{{ $job['findings_description'] ?: ($job['title'] ?: '-') }}</td>
                                <td style="white-space:nowrap;font-family:monospace;">{{ $job['part_number'] ?: '-' }}</td>
                                <td>{{ $job['part_description'] ?: '-' }}</td>
                                <td style="white-space:nowrap;">
                                    <span class="badge badge-info" style="font-weight:700;">{{ $job['plan_station'] ?: ($job['station'] ?: '-') }}</span>
                                </td>
                                <td>{{ $job['remarks_text'] ?: '-' }}</td>
                                <td style="text-align:right;white-space:nowrap;">
                                    @include('livewire.modules.job-desk.partials.status-options', ['job' => $job, 'canWrite' => $canWrite])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align:center;padding:2.5rem 1rem;color:var(--cbm-text-muted);">
                                    Belum ada job NSRDI yang cocok dengan filter{{ $stationFilter !== '' ? ' untuk Plan STA '.$stationFilter : '' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                <table class="mod-table mod-table-compact">
                    <thead>
                        <tr>
                            <th>TANGGAL</th>
                            <th>PLAN STA</th>
                            <th>DIVISI &amp; SUMBER</th>
                            <th>A/C REG</th>
                            <th>NO. DOKUMEN / TASK</th>
                            <th style="min-width:175px;">JOBDESK / DESKRIPSI</th>
                            <th>STATUS &amp; EVIDENCE</th>
                            <th style="text-align:right;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $job)
                            @php
                                $jobDivColor = match ($job['division']) {
                                    'aiec' => '#10b981',
                                    'painting' => '#8b5cf6',
                                    default => '#3b82f6',
                                };
                            @endphp
                            <tr wire:key="jobdesk-{{ $job['uid'] }}">
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:600;">{{ $job['date'] ?: '-' }}</div>
                                    @if($job['due_date'] !== '')
                                        <div style="font-size:.72rem;color:var(--cbm-text-muted);">Due: {{ $job['due_date'] }}</div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    <span class="badge badge-info" style="font-weight:700;">{{ $job['station'] ?: '-' }}</span>
                                    @if($job['act_station'] !== '' && $job['act_station'] !== $job['station'])
                                        <div style="font-size:.68rem;color:var(--cbm-text-muted);margin-top:.15rem;">
                                            Act: {{ $job['act_station'] }}
                                        </div>
                                    @elseif(count($job['stations_all']) > 1)
                                        <div style="font-size:.7rem;color:var(--cbm-text-muted);margin-top:.15rem;">
                                            {{ implode(' → ', $job['stations_all']) }}
                                        </div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    <div style="display:flex;align-items:center;gap:.35rem;flex-wrap:wrap;">
                                        <span class="badge" style="font-size:.66rem;font-weight:800;background:{{ $jobDivColor }}1f;color:{{ $jobDivColor }};border:1px solid {{ $jobDivColor }}55;">
                                            {{ $job['division_label'] }}
                                        </span>
                                        <span style="font-weight:700;font-size:.8rem;color:var(--cbm-text);">{{ $job['source_label'] }}</span>
                                    </div>
                                    <div style="margin-top:.18rem;">
                                        @if($job['is_planned'])
                                            <span class="badge" style="font-size:.66rem;background:rgba(59,130,246,.14);color:#3b82f6;border:1px solid rgba(59,130,246,.3);">DJA</span>
                                        @else
                                            <span class="badge" style="font-size:.66rem;background:rgba(139,92,246,.14);color:#8b5cf6;border:1px solid rgba(139,92,246,.3);">Non-DJA</span>
                                        @endif
                                    </div>
                                </td>
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:700;">{{ $job['aircraft_registration'] ?: '-' }}</div>
                                    @if($job['operator'] !== '')
                                        <div style="font-size:.72rem;color:var(--cbm-text-muted);">{{ $job['operator'] }}</div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:700;font-family:monospace;">{{ $job['doc_no'] ?: '-' }}</div>
                                    @if($job['task_card'] !== '')
                                        <div style="font-size:.72rem;color:var(--cbm-text-muted);">{{ $job['task_card'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div style="font-weight:600;color:var(--cbm-text);">{{ $job['title'] ?: '-' }}</div>
                                    @if($job['description'] !== '' && $job['description'] !== $job['title'])
                                        <div style="font-size:.75rem;color:var(--cbm-text-muted);margin-top:.15rem;">
                                            {{ \Illuminate\Support\Str::limit($job['description'], 110) }}
                                        </div>
                                    @endif
                                    @if($job['work_group'] !== '' || $job['category'] !== '')
                                        <div style="font-size:.7rem;color:var(--cbm-text-muted);margin-top:.15rem;">
                                            {{ trim(implode(' · ', array_filter([$job['work_group'], $job['category']]))) }}
                                        </div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    @if(! empty($job['supports_status_option']))
                                        @if($job['leader_status'] === 'closed')
                                            <span class="badge badge-success">Closed</span>
                                        @elseif($job['leader_status'] === 'open')
                                            <span class="badge badge-warning">Open &bull; {{ $job['reason_code'] }}</span>
                                            @if($job['reason_text'] !== '')
                                                <div style="font-size:.7rem;color:var(--cbm-text-muted);margin-top:.15rem;white-space:normal;max-width:180px;">
                                                    {{ \Illuminate\Support\Str::limit($job['reason_text'], 60) }}
                                                </div>
                                            @endif
                                        @else
                                            <span class="badge" style="background:rgba(245,158,11,.16);color:#f59e0b;border:1px solid rgba(245,158,11,.45);">Belum Diisi</span>
                                        @endif
                                    @else
                                        <div>
                                            @if($job['is_closed'])
                                                <span class="badge badge-success">{{ $job['status'] }}</span>
                                            @else
                                                <span class="badge badge-warning">{{ $job['status'] ?: 'Open' }}</span>
                                            @endif
                                        </div>
                                    @endif
                                    @if(! empty($job['evidence_url']))
                                        <div style="margin-top:.28rem;">
                                            <a href="{{ $job['evidence_url'] }}" target="_blank" rel="noopener noreferrer"
                                                style="font-size:.72rem;font-weight:700;color:#10b981;text-decoration:none;display:inline-flex;align-items:center;gap:.2rem;">
                                                Lihat Evidence ↗
                                            </a>
                                        </div>
                                    @endif
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;align-items:center;gap:.35rem;flex-wrap:wrap;justify-content:flex-end;">
                                        @if($canWrite && ! empty($job['supports_status_option']))
                                            @include('livewire.modules.job-desk.partials.status-options', ['job' => $job, 'canWrite' => $canWrite, 'compact' => true])
                                        @elseif($canWrite && ! empty($job['can_upload_evidence']))
                                            <button type="button"
                                                wire:click="openEvidenceModal('{{ $job['source_key'] }}', {{ $job['sort_id'] }})"
                                                class="{{ $job['is_closed'] ? 'mod-btn-outline' : 'mod-btn-primary' }}"
                                                style="padding:.28rem .65rem;font-size:.74rem;">
                                                {{ $job['is_closed'] ? 'Update Evidence' : 'Upload Evidence & Close' }}
                                            </button>
                                        @endif
                                        @if(\Illuminate\Support\Facades\Route::has($job['route_name']))
                                            <a href="{{ route($job['route_name'], $job['route_params']) }}" wire:navigate class="mod-btn-outline" style="padding:.28rem .65rem;font-size:.74rem;text-decoration:none;">
                                                Buka Modul
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align:center;padding:2.5rem 1rem;color:var(--cbm-text-muted);">
                                    Belum ada job yang cocok dengan filter{{ $stationFilter !== '' ? ' untuk Plan STA '.$stationFilter : '' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        {{-- Mobile Card View (< 768px): ringkas hanya field penting + Closed / Open --}}
        <div class="mcard-mobile-list" aria-label="Daftar kartu pekerjaan station">
            @forelse($jobs as $job)
                @php
                    $jobDivColor = match ($job['division']) {
                        'aiec' => '#10b981',
                        'painting' => '#8b5cf6',
                        default => '#3b82f6',
                    };
                @endphp
                <div wire:key="jobdesk-card-{{ $job['uid'] }}" style="border:1px solid {{ ! empty($job['is_status_empty']) ? 'rgba(245,158,11,.55)' : 'var(--cbm-card-border)' }};border-radius:.75rem;padding:.8rem .85rem;background:var(--cbm-card-bg);display:flex;flex-direction:column;gap:.48rem;">
                    {{-- Header: Reg + Plan STA + Divisi + Status --}}
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:.4rem;flex-wrap:wrap;">
                        <div style="display:flex;align-items:center;gap:.35rem;flex-wrap:wrap;">
                            <span style="font-family:monospace;font-size:.96rem;font-weight:800;color:var(--cbm-text);">
                                {{ $job['aircraft_registration'] ?: '-' }}
                            </span>
                            @if($job['source_key'] !== 'dmi')
                                <span class="badge badge-info" style="font-size:.66rem;font-weight:800;">
                                    STA {{ $job['plan_station'] ?: ($job['station'] ?: '-') }}
                                </span>
                            @endif
                            <span class="badge" style="font-size:.64rem;font-weight:800;background:{{ $jobDivColor }}1f;color:{{ $jobDivColor }};border:1px solid {{ $jobDivColor }}55;">
                                {{ $job['division_label'] }}
                            </span>
                        </div>
                        @if(! empty($job['supports_status_option']))
                            @if($job['leader_status'] === 'closed')
                                <span class="badge badge-success" style="font-size:.66rem;">Closed</span>
                            @elseif($job['leader_status'] === 'open')
                                <span class="badge badge-warning" style="font-size:.66rem;">Open &bull; {{ $job['reason_code'] }}</span>
                            @else
                                <span class="badge" style="font-size:.66rem;background:rgba(245,158,11,.16);color:#f59e0b;border:1px solid rgba(245,158,11,.45);">Belum Diisi</span>
                            @endif
                        @elseif($job['is_closed'])
                            <span class="badge badge-success" style="font-size:.66rem;">{{ $job['status'] }}</span>
                        @else
                            <span class="badge badge-warning" style="font-size:.66rem;">{{ $job['status'] ?: 'Open' }}</span>
                        @endif
                    </div>

                    @if($job['source_key'] === 'wo')
                        <div style="font-size:.75rem;color:var(--cbm-text-muted);display:flex;gap:.5rem;flex-wrap:wrap;">
                            <span>No Doc: <strong style="font-family:monospace;color:var(--cbm-text);">{{ $job['doc_no'] ?: '-' }}</strong></span>
                            @if($job['wo_category'] !== '')
                                <span>Cat: <strong style="color:var(--cbm-text);">{{ $job['wo_category'] }}</strong></span>
                            @endif
                        </div>
                        <div style="font-size:.82rem;font-weight:600;color:var(--cbm-text);line-height:1.35;">
                            {{ $job['task_card_description'] ?: ($job['title'] ?: '-') }}
                        </div>
                        @if($job['pn_picklist'] !== '' || $job['remarks_ppc_to_lm'] !== '')
                            <div style="font-size:.73rem;color:var(--cbm-text-muted);display:flex;flex-direction:column;gap:.15rem;">
                                @if($job['pn_picklist'] !== '')
                                    <span>PN Picklist: <strong style="font-family:monospace;color:var(--cbm-text);">{{ $job['pn_picklist'] }}</strong></span>
                                @endif
                                @if($job['remarks_ppc_to_lm'] !== '')
                                    <span>Remarks PPC: {{ \Illuminate\Support\Str::limit($job['remarks_ppc_to_lm'], 90) }}</span>
                                @endif
                            </div>
                        @endif
                    @elseif($job['source_key'] === 'dmi')
                        <div style="font-size:.75rem;color:var(--cbm-text-muted);display:flex;gap:.5rem;flex-wrap:wrap;">
                            <span>DMI No: <strong style="font-family:monospace;color:var(--cbm-text);">{{ $job['doc_no'] ?: '-' }}</strong></span>
                            @if($job['dmi_category'] !== '')
                                <span>Cat: <strong style="color:var(--cbm-text);">{{ $job['dmi_category'] }}</strong></span>
                            @endif
                            @if($job['defer_type'] !== '')
                                <span>Defer: <strong style="color:var(--cbm-text);">{{ $job['defer_type'] }}</strong></span>
                            @endif
                        </div>
                        <div style="font-size:.82rem;font-weight:600;color:var(--cbm-text);line-height:1.35;">
                            {{ $job['dmi_description'] ?: ($job['title'] ?: '-') }}
                        </div>
                        @if($job['pn_required'] !== '' || $job['remarks_text'] !== '')
                            <div style="font-size:.73rem;color:var(--cbm-text-muted);display:flex;flex-direction:column;gap:.15rem;">
                                @if($job['pn_required'] !== '')
                                    <span>PN Required: <strong style="font-family:monospace;color:var(--cbm-text);">{{ $job['pn_required'] }}</strong></span>
                                @endif
                                @if($job['remarks_text'] !== '')
                                    <span>Remarks: {{ \Illuminate\Support\Str::limit($job['remarks_text'], 90) }}</span>
                                @endif
                            </div>
                        @endif
                    @elseif($job['source_key'] === 'nsrdi')
                        <div style="font-size:.75rem;color:var(--cbm-text-muted);display:flex;gap:.5rem;flex-wrap:wrap;">
                            <span>NSRDI: <strong style="font-family:monospace;color:var(--cbm-text);">{{ $job['doc_no'] ?: '-' }}</strong></span>
                            @if($job['part_number'] !== '')
                                <span>Part No: <strong style="font-family:monospace;color:var(--cbm-text);">{{ $job['part_number'] }}</strong></span>
                            @endif
                        </div>
                        <div style="font-size:.82rem;font-weight:600;color:var(--cbm-text);line-height:1.35;">
                            {{ $job['findings_description'] ?: ($job['title'] ?: '-') }}
                        </div>
                        @if($job['part_description'] !== '' || $job['remarks_text'] !== '')
                            <div style="font-size:.73rem;color:var(--cbm-text-muted);display:flex;flex-direction:column;gap:.15rem;">
                                @if($job['part_description'] !== '')
                                    <span>Part Desc: {{ \Illuminate\Support\Str::limit($job['part_description'], 80) }}</span>
                                @endif
                                @if($job['remarks_text'] !== '')
                                    <span>Remarks: {{ \Illuminate\Support\Str::limit($job['remarks_text'], 90) }}</span>
                                @endif
                            </div>
                        @endif
                    @else
                        <div style="font-size:.76rem;color:var(--cbm-text-muted);display:flex;align-items:center;justify-content:space-between;gap:.4rem;flex-wrap:wrap;">
                            <span>
                                <strong style="font-family:monospace;color:var(--cbm-text);">{{ $job['doc_no'] ?: '-' }}</strong>
                                &bull; {{ $job['source_label'] }}
                            </span>
                            <span>{{ $job['date'] ?: '-' }}</span>
                        </div>
                        <div style="font-size:.82rem;font-weight:600;color:var(--cbm-text);line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                            {{ $job['title'] ?: '-' }}
                        </div>
                    @endif

                    {{-- Action Footer --}}
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:.45rem;padding-top:.45rem;border-top:1px solid var(--cbm-card-border);flex-wrap:wrap;">
                        @if($canWrite && ! empty($job['supports_status_option']))
                            @include('livewire.modules.job-desk.partials.status-options', ['job' => $job, 'canWrite' => $canWrite])
                        @else
                            <div style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;">
                                @if(! empty($job['evidence_url']))
                                    <a href="{{ $job['evidence_url'] }}" target="_blank" rel="noopener noreferrer"
                                        style="font-size:.72rem;font-weight:700;color:#10b981;text-decoration:none;">
                                        Evidence ↗
                                    </a>
                                @endif
                            </div>
                            @if(\Illuminate\Support\Facades\Route::has($job['route_name']))
                                <a href="{{ route($job['route_name'], $job['route_params']) }}" wire:navigate class="mod-btn-outline" style="padding:.3rem .62rem;font-size:.72rem;text-decoration:none;">
                                    Modul
                                </a>
                            @endif
                        @endif
                    </div>
                </div>
            @empty
                <div style="text-align:center;padding:2rem 1rem;color:var(--cbm-text-muted);font-size:.82rem;">
                    Belum ada job yang cocok dengan filter{{ $stationFilter !== '' ? ' untuk Plan STA '.$stationFilter : '' }}.
                </div>
            @endforelse
        </div>

        @if($jobs->hasPages())
            <div style="padding:.85rem 1.25rem;border-top:1px solid var(--cbm-card-border);">
                {{ $jobs->links() }}
            </div>
        @endif
    </div>

    {{-- Modal 1: Upload Evidence & Close --}}
    @if($isEvidenceModalOpen)
    <div class="cbm-modal-overlay"
        x-data
        x-on:keydown.escape.window="$wire.closeEvidenceModal()"
        wire:click.self="closeEvidenceModal"
        style="display:flex;">
        <div class="cbm-modal-panel" @click.stop style="max-width:520px;">
            <div class="cbm-modal-header">
                <div>
                    <div class="cbm-modal-title">Upload Foto Evidence &amp; Close</div>
                    <div class="cbm-modal-subtitle">
                        {{ $evidenceItemLabel }}{{ $evidenceItemStation !== '' ? ' · STA '.$evidenceItemStation : '' }}
                    </div>
                </div>
                <button type="button" class="cbm-modal-close" wire:click="closeEvidenceModal">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form wire:submit="submitEvidenceClose">
                <div class="cbm-modal-body" style="display:flex;flex-direction:column;gap:.9rem;">
                    @if($evidenceSyncTarget === 'dja_nsrdi')
                        <div style="padding:.65rem .85rem;border-radius:.6rem;background:rgba(59,130,246,.12);border:1px solid rgba(59,130,246,.32);font-size:.78rem;color:var(--cbm-text);">
                            <strong>DJA NSRDI:</strong> Setelah foto diunggah, status otomatis menjadi <strong>Closed</strong> di CBM dan disinkronkan kembali ke Google Sheet <strong>DJA R01 (DJA NSRD)</strong>.
                        </div>
                    @elseif($evidenceSyncTarget === 'unplanned_nsrdi')
                        <div style="padding:.65rem .85rem;border-radius:.6rem;background:rgba(139,92,246,.12);border:1px solid rgba(139,92,246,.32);font-size:.78rem;color:var(--cbm-text);">
                            <strong>Unplanned NSRDI:</strong> Setelah foto diunggah, status otomatis menjadi <strong>Closed</strong>, menutup NSRDI Overdue yang cocok, dan dikirim ke tab <strong>Unplanned NSRDI</strong> (tanpa mengubah DJA R01).
                        </div>
                    @else
                        <div style="padding:.65rem .85rem;border-radius:.6rem;background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.32);font-size:.78rem;color:var(--cbm-text);">
                            <strong>WO / DMI Lokal:</strong> Setelah foto diunggah, status otomatis menjadi <strong>Closed</strong> di database CBM dan masuk arsip Daily Report, <strong>tanpa memengaruhi data/sheet DJA</strong>.
                        </div>
                    @endif

                    @if($existingEvidenceUrl)
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;padding:.5rem .75rem;border:1px solid var(--cbm-card-border);border-radius:.55rem;">
                            <span style="font-size:.76rem;color:var(--cbm-text-muted);">Evidence sebelumnya tersedia</span>
                            <a href="{{ $existingEvidenceUrl }}" target="_blank" rel="noopener noreferrer" style="font-size:.76rem;font-weight:700;color:#3b82f6;text-decoration:none;">
                                Buka Foto Lama ↗
                            </a>
                        </div>
                    @endif

                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.35rem;color:var(--cbm-text);">
                            Foto Evidence (JPG / PNG / WEBP, maks. 10 MB) <span style="color:#ef4444;">*</span>
                        </label>
                        <input type="file" wire:model="evidencePhoto" accept="image/jpeg,image/png,image/webp" class="cbm-input" style="width:100%;">
                        <div wire:loading wire:target="evidencePhoto" style="margin-top:.35rem;font-size:.76rem;color:var(--cbm-text-muted);">
                            Mengunggah pratinjau foto...
                        </div>
                        @error('evidencePhoto')
                            <span style="color:#ef4444;font-size:.75rem;font-weight:600;display:block;margin-top:.3rem;">{{ $message }}</span>
                        @enderror
                        @if($evidencePhoto && method_exists($evidencePhoto, 'isPreviewable') && $evidencePhoto->isPreviewable())
                            <div style="margin-top:.6rem;">
                                <img src="{{ $evidencePhoto->temporaryUrl() }}" alt="Preview Evidence" style="max-height:170px;border-radius:.55rem;border:1px solid var(--cbm-card-border);object-fit:contain;">
                            </div>
                        @endif
                    </div>

                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.35rem;color:var(--cbm-text);">
                            Catatan / Action Taken (Opsional)
                        </label>
                        <textarea wire:model="evidenceRemarks" rows="3" class="cbm-input" placeholder="Isi catatan perbaikan atau action taken jika perlu..." style="width:100%;"></textarea>
                        @error('evidenceRemarks')
                            <span style="color:#ef4444;font-size:.75rem;font-weight:600;display:block;margin-top:.3rem;">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeEvidenceModal" class="mod-btn-outline">Batal</button>
                    <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="evidencePhoto, submitEvidenceClose">
                        <span wire:loading.remove wire:target="submitEvidenceClose">Simpan Evidence &amp; Close</span>
                        <span wire:loading wire:target="submitEvidenceClose">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Modal 2: Input & Close Unplanned NSRDI + Evidence --}}
    @if($isUnplannedNsrdiModalOpen)
    <div class="cbm-modal-overlay"
        x-data
        x-on:keydown.escape.window="$wire.closeUnplannedNsrdiModal()"
        wire:click.self="closeUnplannedNsrdiModal"
        style="display:flex;">
        <div class="cbm-modal-panel" @click.stop style="max-width:560px;">
            <div class="cbm-modal-header">
                <div>
                    <div class="cbm-modal-title">Input Unplanned NSRDI + Upload Evidence</div>
                    <div class="cbm-modal-subtitle">Otomatis berstatus Closed &amp; dikirim ke tab Unplanned NSRDI (tanpa mengubah DJA R01).</div>
                </div>
                <button type="button" class="cbm-modal-close" wire:click="closeUnplannedNsrdiModal">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form wire:submit="saveUnplannedNsrdi">
                <div class="cbm-modal-body" style="display:flex;flex-direction:column;gap:.85rem;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">
                        <div>
                            <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">Station <span style="color:#ef4444;">*</span></label>
                            <select wire:model="unplannedStation" class="cbm-select-control" style="width:100%;">
                                @php
                                    $unplannedStaCodes = $stationOptions->pluck('kode')->all();
                                @endphp
                                @if($unplannedStation !== '' && ! in_array($unplannedStation, $unplannedStaCodes, true))
                                    <option value="{{ $unplannedStation }}">{{ $unplannedStation }}</option>
                                @endif
                                @foreach($stationOptions as $staOpt)
                                    <option value="{{ $staOpt->kode }}">{{ $staOpt->kode }}</option>
                                @endforeach
                            </select>
                            @error('unplannedStation') <span style="color:#ef4444;font-size:.73rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">Kategori <span style="color:#ef4444;">*</span></label>
                            <select wire:model="unplannedCategory" class="cbm-select-control" style="width:100%;">
                                <option value="CBM">CBM</option>
                                <option value="PAINTING">PAINTING</option>
                            </select>
                            @error('unplannedCategory') <span style="color:#ef4444;font-size:.73rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">
                        <div>
                            <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">A/C Reg <span style="color:#ef4444;">*</span></label>
                            <input type="text" wire:model="unplannedAcReg" placeholder="Contoh: PK-LFF" class="cbm-input" style="width:100%;text-transform:uppercase;">
                            @error('unplannedAcReg') <span style="color:#ef4444;font-size:.73rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">No. NSRDI <span style="color:#ef4444;">*</span></label>
                            <input type="text" wire:model="unplannedDocNo" placeholder="Contoh: E0400999" class="cbm-input" style="width:100%;text-transform:uppercase;">
                            @error('unplannedDocNo') <span style="color:#ef4444;font-size:.73rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">Deskripsi Temuan <span style="color:#ef4444;">*</span></label>
                        <input type="text" wire:model="unplannedDescription" placeholder="Contoh: Tray table latch row 14 broken" class="cbm-input" style="width:100%;">
                        @error('unplannedDescription') <span style="color:#ef4444;font-size:.73rem;font-weight:600;">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">Action Taken / Remarks (Opsional)</label>
                        <textarea wire:model="unplannedActionTaken" rows="2" placeholder="Tindakan perbaikan yang sudah dilakukan..." class="cbm-input" style="width:100%;"></textarea>
                    </div>

                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">Foto Evidence <span style="color:#ef4444;">*</span></label>
                        <input type="file" wire:model="unplannedPhoto" accept="image/jpeg,image/png,image/webp" class="cbm-input" style="width:100%;">
                        <div wire:loading wire:target="unplannedPhoto" style="margin-top:.35rem;font-size:.76rem;color:var(--cbm-text-muted);">
                            Mengunggah pratinjau foto...
                        </div>
                        @error('unplannedPhoto') <span style="color:#ef4444;font-size:.73rem;font-weight:600;display:block;margin-top:.25rem;">{{ $message }}</span> @enderror
                        @if($unplannedPhoto && method_exists($unplannedPhoto, 'isPreviewable') && $unplannedPhoto->isPreviewable())
                            <div style="margin-top:.55rem;">
                                <img src="{{ $unplannedPhoto->temporaryUrl() }}" alt="Preview Evidence" style="max-height:150px;border-radius:.55rem;border:1px solid var(--cbm-card-border);object-fit:contain;">
                            </div>
                        @endif
                    </div>
                </div>

                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeUnplannedNsrdiModal" class="mod-btn-outline">Batal</button>
                    <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="unplannedPhoto, saveUnplannedNsrdi">
                        <span wire:loading.remove wire:target="saveUnplannedNsrdi">Simpan &amp; Close Unplanned NSRDI</span>
                        <span wire:loading wire:target="saveUnplannedNsrdi">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Modal 3: Status Open + Wajib Reason (WO, DMI, NSRDI) --}}
    @if($isOpenReasonModalOpen)
    <div class="cbm-modal-overlay"
        x-data
        x-on:keydown.escape.window="$wire.closeStatusOpenModal()"
        wire:click.self="closeStatusOpenModal"
        style="display:flex;">
        <div class="cbm-modal-panel" @click.stop style="max-width:500px;">
            <div class="cbm-modal-header">
                <div>
                    <div class="cbm-modal-title">Status Open &amp; Alasan (Wajib)</div>
                    <div class="cbm-modal-subtitle">
                        {{ $openReasonItemLabel }}{{ $openReasonItemStation !== '' ? ' · Plan STA '.$openReasonItemStation : '' }}
                    </div>
                </div>
                <button type="button" class="cbm-modal-close" wire:click="closeStatusOpenModal">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form wire:submit="submitOpenReason">
                <div class="cbm-modal-body" style="display:flex;flex-direction:column;gap:.85rem;">
                    <div style="padding:.6rem .85rem;border-radius:.6rem;background:rgba(245,158,11,.12);border:1px solid rgba(245,158,11,.35);font-size:.78rem;color:var(--cbm-text);">
                        Status <strong>Open</strong> wajib memilih <strong>Code Reason</strong> dan mengisi keterangan alasan.
                    </div>

                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">
                            Code Reason <span style="color:#ef4444;">*</span>
                        </label>
                        <select wire:model="holdReasonCategory" class="cbm-select-control" style="width:100%;">
                            <option value="">-- Pilih Code Reason --</option>
                            @foreach($openReasonCodes as $codeOpt)
                                <option value="{{ $codeOpt }}">{{ $codeOpt }}</option>
                            @endforeach
                        </select>
                        @error('holdReasonCategory')
                            <span style="color:#ef4444;font-size:.74rem;font-weight:600;display:block;margin-top:.25rem;">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">
                            Reason / Keterangan Open <span style="color:#ef4444;">*</span>
                        </label>
                        <textarea wire:model="holdRemarks" rows="3" placeholder="Jelaskan alasan job masih Open (contoh: No spare part / pending ground time)..." class="cbm-input" style="width:100%;"></textarea>
                        @error('holdRemarks')
                            <span style="color:#ef4444;font-size:.74rem;font-weight:600;display:block;margin-top:.25rem;">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeStatusOpenModal" class="mod-btn-outline">Batal</button>
                    <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="submitOpenReason">
                        <span wire:loading.remove wire:target="submitOpenReason">Simpan Status Open</span>
                        <span wire:loading wire:target="submitOpenReason">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
