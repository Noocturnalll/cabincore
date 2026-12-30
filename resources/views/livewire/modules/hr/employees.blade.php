<div>
    @include('livewire.modules.workforce.partials.styles')
    <style>
        .emp-tabs { display:flex; flex-wrap:wrap; gap:.4rem; padding-bottom:.35rem; margin-bottom:.3rem; }
        .emp-tab { position:relative; flex:0 0 auto; border:1px solid var(--cbm-card-border); background:var(--cbm-input-bg); color:var(--cbm-text-muted); border-radius:999px; padding:.42rem .95rem; font-size:.8rem; font-weight:700; cursor:pointer; transition:all .18s ease; white-space:nowrap; }
        .emp-tab:hover { color:var(--cbm-text); border-color:var(--cbm-blue, #5B7FFF); }
        .emp-tab span { margin-left:.35rem; font-weight:800; background:rgba(218,217,251,.12); padding:2px 7px; border-radius:999px; font-size:.72rem; }
        .cbm-light .emp-tab span { background:#DEE0ED; color:#17161B; }
        .emp-tab.on { background:var(--cbm-lime, #D2FC59); color:#17161B; border-color:transparent; font-weight:800; box-shadow:0 2px 10px rgba(210,252,89,.22); }
        .cbm-light .emp-tab.on { background:#17161B; color:#FFFFFF; border-color:#17161B; box-shadow:0 4px 12px rgba(23,22,27,.16); }
        .emp-tab.on span { background:#17161B; color:#D2FC59; opacity:1; }
        .cbm-light .emp-tab.on span { background:#FFFFFF; color:#17161B; }
        .emp-tab[role="tab"][aria-selected="true"]::after { display:none; }

        /* Clean Minimalist Bento KPI Grid (Image 1, 2 & 3 style) */
        .emp-kpi-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%, 11rem),1fr)); gap:.8rem; margin-bottom:1.1rem; }
        @media (max-width: 639px) {
            .emp-kpi-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); gap:.6rem; }
            .emp-kpi-card { padding:.85rem .9rem; }
            .emp-kpi-card .wf-kpi-v { font-size:1.35rem; }
            .emp-table-sticky th.emp-sticky-1,
            .emp-table-sticky td.emp-sticky-1,
            .emp-table-sticky th.emp-sticky-2,
            .emp-table-sticky td.emp-sticky-2,
            .emp-table-sticky th.emp-qsticky-1,
            .emp-table-sticky td.emp-qsticky-1,
            .emp-table-sticky th.emp-qsticky-2,
            .emp-table-sticky td.emp-qsticky-2,
            .emp-table-sticky th.emp-qsticky-chk,
            .emp-table-sticky td.emp-qsticky-chk {
                position: static !important;
                left: auto !important;
                box-shadow: none !important;
            }
        }
        .emp-kpi-card {
            position:relative;
            display:flex;
            flex-direction:column;
            justify-content:space-between;
            gap:.35rem;
            background:var(--cbm-card-bg);
            border:1px solid var(--cbm-card-border);
            border-radius:1.15rem;
            padding:1.05rem 1.15rem;
            text-align:left;
            cursor:pointer;
            box-shadow:var(--cbm-card-shadow);
            transition:transform .18s ease, border-color .18s ease, box-shadow .18s ease, background .18s ease;
        }
        .emp-kpi-card:hover { transform:translateY(-2px); border-color:var(--cbm-blue, #365CF5); }
        .emp-kpi-card.active {
            position:relative;
            overflow:hidden;
            background:linear-gradient(135deg, var(--cbm-blue-strong, #3F5FE0) 0%, var(--cbm-blue, #5B7FFF) 100%);
            border-color:transparent;
            color:#FFFFFF;
            box-shadow:0 10px 26px -6px rgba(63, 95, 224, .36);
        }
        .emp-kpi-card.active::before {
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
        .emp-kpi-card .wf-kpi-t { font-size:.76rem; font-weight:700; color:var(--cbm-text-muted); text-transform:none; letter-spacing:0; position:relative; z-index:1; }
        .emp-kpi-card .wf-kpi-v { font-size:1.7rem; font-weight:800; color:var(--cbm-text); letter-spacing:-.025em; margin:.2rem 0; display:flex; align-items:baseline; gap:.45rem; position:relative; z-index:1; }
        .emp-kpi-card .wf-kpi-s { font-size:.72rem; color:var(--cbm-text-muted); display:flex; align-items:center; justify-content:space-between; gap:.5rem; position:relative; z-index:1; }
        .emp-kpi-card.active .wf-kpi-t,
        .emp-kpi-card.active .wf-kpi-v,
        .emp-kpi-card.active .wf-kpi-s { color:#FFFFFF !important; }
        .emp-kpi-exp {
            font-size:.68rem; font-weight:800; padding:.14rem .5rem; border-radius:999px;
            background:#D2FC59; color:#17161B; letter-spacing:0;
        }
        .emp-kpi-arrow {
            width:1.65rem; height:1.65rem; border-radius:999px;
            display:inline-flex; align-items:center; justify-content:center;
            border:1px solid var(--cbm-card-border); color:var(--cbm-text-muted);
            background:var(--cbm-bg-subtle);
            font-size:.75rem; flex-shrink:0;
            transition:transform .26s cubic-bezier(.22, 1, .36, 1), background .2s ease, border-color .2s ease, color .2s ease;
        }
        .emp-kpi-card:hover .emp-kpi-arrow { background:#D2FC59; border-color:#D2FC59; color:#17161B; transform:translate(1px, -1px) scale(1.06); }
        .emp-kpi-card.active .emp-kpi-arrow { background:#D2FC59; border-color:#D2FC59; color:#17161B; }

        .cbm-table-scroll { overflow-x:auto; outline:none; -webkit-overflow-scrolling:touch; }
        .cbm-table-scroll:focus-visible { box-shadow:0 0 0 2px #5B7FFF inset; border-radius:8px; }
        .cbm-tier-badge { display:inline-flex; align-items:center; gap:.26rem; padding:.18rem .58rem; border-radius:999px; font-size:.72rem; font-weight:700; white-space:nowrap; border:1px solid transparent; }
        .exp-tier-expired,
        .exp-tier-critical { background:rgba(239,68,68,.14); color:#f87171; border-color:rgba(239,68,68,.3); }
        .cbm-light .exp-tier-expired,
        .cbm-light .exp-tier-critical { background:rgba(220,38,38,.08); color:#dc2626; border-color:rgba(220,38,38,.22); }
        .exp-tier-attention { background:#D2FC59; color:#17161B; border-color:transparent; }
        .exp-tier-early,
        .exp-tier-safe { background:rgba(16,185,129,.12); color:#34d399; border-color:rgba(16,185,129,.25); }
        .cbm-light .exp-tier-early,
        .cbm-light .exp-tier-safe { background:rgba(16,185,129,.10); color:#047857; border-color:rgba(16,185,129,.28); }
        .exp-tier-missing, .exp-tier-none { background:rgba(222,224,237,.12); color:var(--cbm-text-muted); border-color:var(--cbm-card-border); }
        .cbm-light .exp-tier-missing, .cbm-light .exp-tier-none { background:#F2F3FA; color:#5E6484; border-color:#DEE0ED; }
        .exp-row-expired, .exp-row-critical, .exp-row-attention, .exp-row-early { border-left:0; }

        .emp-table-sticky { border-collapse: separate; border-spacing: 0; width: max-content; min-width: 100%; }
        .emp-table-sticky th,
        .emp-table-sticky td { box-sizing: border-box; white-space: nowrap; vertical-align: middle; }
        .emp-table-sticky th.emp-sticky-1,
        .emp-table-sticky td.emp-sticky-1,
        .emp-table-sticky th.emp-qsticky-1,
        .emp-table-sticky td.emp-qsticky-1 { min-width: 5.5rem; }
        .emp-table-sticky th.emp-sticky-2,
        .emp-table-sticky td.emp-sticky-2,
        .emp-table-sticky th.emp-qsticky-2,
        .emp-table-sticky td.emp-qsticky-2 { min-width: 11rem; }
        .emp-table-sticky th.emp-qsticky-chk,
        .emp-table-sticky td.emp-qsticky-chk { width: 2.5rem; min-width: 2.5rem; padding-left: .45rem; padding-right: .45rem; text-align: center; }
        .emp-cell-inline { display: inline-flex; align-items: center; gap: .38rem; flex-wrap: nowrap; white-space: nowrap; }
        .cbm-truncate { display: inline-block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: bottom; }
        .emp-table-sticky .wf-btn-primary,
        .emp-table-sticky .wf-btn-success { background: var(--cbm-input-bg); color: var(--cbm-text); border-color: var(--cbm-input-border); }
        .emp-table-sticky .wf-btn-primary:hover,
        .emp-table-sticky .wf-btn-success:hover { border-color: #5B7FFF; background: var(--cbm-nav-hover); }
        .emp-table-sticky .wf-btn-danger { background: transparent; color: var(--cbm-text-muted); border-color: var(--cbm-input-border); }
        .emp-table-sticky .wf-btn-danger:hover { color: #f87171; border-color: #f87171; }
        .emp-table-sticky th button:hover { color: #5B7FFF; }
        .emp-muted { color: var(--cbm-text-muted); font-size: .74rem; }
    </style>

    <x-master.page-header
        title="Employee Database"
        subtitle="Data karyawan, kontrak, pas bandara, ID card, dan assessment."
        accent="blue"
        eyebrow="Development & GA"
        :create-label="$canManage ? 'Add Employee' : null"
    />

    <x-flash />

    {{-- Personnel Headcount & Employment Status Summary Bar --}}
    <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:.85rem;padding:.55rem .85rem;border-radius:1.125rem;background:var(--cbm-card-bg);border:1px solid var(--cbm-card-border);font-size:.78rem;box-shadow:var(--cbm-card-shadow);">
        <div style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;">
            <span style="font-weight:700;color:var(--cbm-text-muted);font-size:.72rem;letter-spacing:.03em;margin-right:.2rem;">STATUS:</span>
            <button type="button" wire:click="setStatusFilter('')" class="emp-tab {{ $statusFilter === '' ? 'on' : '' }}">
                Total Registered <span>{{ number_format($summary['total']) }}</span>
            </button>
            <button type="button" wire:click="setStatusFilter('Aktif')" class="emp-tab {{ $statusFilter === 'Aktif' ? 'on' : '' }}">
                Active <span>{{ number_format($summary['active_count'] ?? 0) }}</span>
            </button>
            <button type="button" wire:click="setStatusFilter('Cuti')" class="emp-tab {{ $statusFilter === 'Cuti' ? 'on' : '' }}">
                On Leave <span>{{ number_format($summary['leave_count'] ?? 0) }}</span>
            </button>
            <button type="button" wire:click="setStatusFilter('Nonaktif')" class="emp-tab {{ $statusFilter === 'Nonaktif' ? 'on' : '' }}">
                Inactive <span>{{ number_format($summary['inactive_count'] ?? 0) }}</span>
            </button>
            <button type="button" wire:click="setStatusFilter('Resign')" class="emp-tab {{ $statusFilter === 'Resign' ? 'on' : '' }}">
                Resigned <span>{{ number_format($summary['resigned_count'] ?? 0) }}</span>
            </button>
        </div>
        <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
            <span class="cbm-tier-badge exp-tier-safe">Permanent: {{ number_format($summary['pkwtt_count'] ?? 0) }}</span>
            <span class="cbm-tier-badge exp-tier-early">Contract: {{ number_format($summary['pkwt_count'] ?? 0) }}</span>
        </div>
    </div>

    {{-- Minimalist Bento KPI Strip --}}
    <div class="emp-kpi-grid">
        <button type="button" wire:click="resetFilters" class="emp-kpi-card {{ $expiryFilter === '' && $tierFilter === '' && $viewMode === 'all' ? 'active' : '' }}">
            <div class="wf-kpi-t">Active Personnel</div>
            <div class="wf-kpi-v">{{ number_format($summary['total']) }}</div>
            <div class="wf-kpi-s">
                <span>{{ count($stations) }} Stations · {{ count($divisions) }} Divisions</span>
                <span class="emp-kpi-arrow">&rarr;</span>
            </div>
        </button>

        <button type="button" wire:click="setExpiryFilter('pas')" class="emp-kpi-card {{ $expiryFilter === 'pas' ? 'active' : '' }}">
            <div class="wf-kpi-t">Airport Pass</div>
            <div class="wf-kpi-v">
                {{ number_format($summary['pas_urgent']) }}
                @if($summary['pas_expired'] > 0)
                    <span class="emp-kpi-exp">{{ $summary['pas_expired'] }} Exp</span>
                @endif
            </div>
            <div class="wf-kpi-s">
                <span>Due &le; 3 bln</span>
                <span class="emp-kpi-arrow">&rarr;</span>
            </div>
        </button>

        <button type="button" wire:click="setExpiryFilter('contract')" class="emp-kpi-card {{ $expiryFilter === 'contract' ? 'active' : '' }}">
            <div class="wf-kpi-t">Contract</div>
            <div class="wf-kpi-v">
                {{ number_format($summary['contract_urgent']) }}
                @if($summary['contract_expired'] > 0)
                    <span class="emp-kpi-exp">{{ $summary['contract_expired'] }} Exp</span>
                @endif
            </div>
            <div class="wf-kpi-s">
                <span>Due &le; 3 bln</span>
                <span class="emp-kpi-arrow">&rarr;</span>
            </div>
        </button>

        <div class="emp-kpi-card {{ in_array($expiryFilter, ['id_card', 'id_card_missing'], true) ? 'active' : '' }}">
            <button type="button" wire:click="setExpiryFilter('id_card')" style="background:none;border:none;padding:0;width:100%;text-align:left;cursor:pointer;color:inherit;">
                <div class="wf-kpi-t">ID Card</div>
                <div class="wf-kpi-v">
                    {{ number_format($summary['id_card_urgent']) }}
                    @if($summary['id_card_expired'] > 0)
                        <span class="emp-kpi-exp">{{ $summary['id_card_expired'] }} Exp</span>
                    @endif
                </div>
            </button>
            <div class="wf-kpi-s">
                <button type="button" wire:click="setExpiryFilter('id_card_missing')" style="background:none;border:none;padding:0;color:inherit;font-size:inherit;cursor:pointer;text-decoration:underline;">
                    {{ number_format($summary['id_card_missing']) }} belum diisi
                </button>
                <span class="emp-kpi-arrow">&rarr;</span>
            </div>
        </div>

        <button type="button" wire:click="setExpiryFilter('assessment')" class="emp-kpi-card {{ $expiryFilter === 'assessment' ? 'active' : '' }}">
            <div class="wf-kpi-t">Assessment</div>
            <div class="wf-kpi-v">
                {{ number_format($summary['assessment_urgent']) }}
                @if($summary['assessment_expired'] > 0)
                    <span class="emp-kpi-exp">{{ $summary['assessment_expired'] }} Exp</span>
                @endif
            </div>
            <div class="wf-kpi-s">
                <span>{{ number_format($summary['assessment_recorded']) }} tercatat</span>
                <span class="emp-kpi-arrow">&rarr;</span>
            </div>
        </button>
    </div>

    {{-- Main Data Table Card --}}
    @php
        $empFilterCount = collect([
            $companyFilter !== '',
            $divisionFilter !== '',
            $stationFilter !== '',
            $aocFilter !== '',
            $expiryFilter !== '',
            $tierFilter !== '',
            $statusFilter !== '',
            $sortBy !== 'attention',
            $quickWindowFilter !== '',
        ])->filter()->count();
        $empHasAnyFilter = (bool) ($search || $empFilterCount > 0);
    @endphp
    <div class="mod-card mod-card-accent-blue mcard-host" x-data="{ filterSheetOpen: false }" @keydown.escape.window="filterSheetOpen = false">
        <div class="mod-toolbar mcard-toolbar-wrap" style="flex-wrap:wrap;gap:.65rem;">
            <div class="mod-filters mcard-filters-wrap" style="flex-wrap:wrap;gap:.45rem;flex:1 1 58%;">
                <div class="mcard-search-row">
                    <div class="mod-field mod-field-search" style="min-width:15rem;flex:1 1 auto;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                        <input wire:model.live.debounce.300ms="search" class="mod-search-input" type="search" placeholder="Cari ID, Nama, Jabatan, Station, ID Card, PAS..." aria-label="Search employee">
                    </div>
                    <x-mobile.filter-trigger :count="$empFilterCount" />
                </div>

                <x-mobile.filter-sheet title="Filter Database Karyawan" :count="$empFilterCount" reset-action="resetFilters" :has-reset="$empHasAnyFilter">
                    <div class="mcard-sheet-field">
                        <span class="mcard-sheet-label">Perusahaan / Entity</span>
                        <div class="cbm-select-wrap">
                            <select wire:model.live="companyFilter" class="cbm-form-select" aria-label="Filter company">
                                <option value="">All Companies</option>
                                @foreach(app(\App\Services\Master\MasterSettings::class)->options('hr_entity', ['BAT' => 'BAT', 'AAS' => 'AAS']) as $entCode => $entLabel)
                                    <option value="{{ $entCode }}">{{ $entCode }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @if($seesAll || count($divisions) > 1)
                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Divisi</span>
                            <div class="cbm-select-wrap">
                                <select wire:model.live="divisionFilter" class="cbm-form-select" aria-label="Filter division">
                                    <option value="">All Divisions</option>
                                    @foreach($divisions as $d)
                                        @if(($tabCounts[$d->id] ?? 0) > 0 || (string) $divisionFilter === (string) $d->id)
                                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endif

                    <div class="mcard-sheet-field">
                        <span class="mcard-sheet-label">Station — STA</span>
                        <div class="cbm-select-wrap">
                            <select wire:model.live="stationFilter" class="cbm-form-select" aria-label="Filter station">
                                <option value="">All Stations</option>
                                @foreach($stations as $stn)
                                    <option value="{{ $stn }}">{{ $stn }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mcard-sheet-field">
                        <span class="mcard-sheet-label">AOC — AIEC CGK</span>
                        <div class="cbm-select-wrap">
                            <select wire:model.live="aocFilter" class="cbm-form-select" aria-label="Filter AOC AIEC CGK">
                                <option value="">All AOC</option>
                                @foreach($aocOptions as $aocCode)
                                    <option value="{{ $aocCode }}">{{ $aocCode }}</option>
                                @endforeach
                                <option value="UNASSIGNED">Belum Diisi (AIEC CGK)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mcard-sheet-field">
                        <span class="mcard-sheet-label">Dokumen / Masa Berlaku</span>
                        <div class="cbm-select-wrap">
                            <select wire:model.live="expiryFilter" class="cbm-form-select" aria-label="Filter domain">
                                <option value="">Semua Dokumen</option>
                                <option value="any">Segera Habis / Expired — Terdekat</option>
                                <option value="pas">Airport Pass — Terdekat</option>
                                <option value="contract">Contract — Terdekat</option>
                                <option value="id_card">ID Card — Terdekat</option>
                                <option value="id_card_missing">ID Card — Belum Diisi</option>
                                <option value="assessment">Assessment — Terdekat</option>
                                <option value="passport">Passport — Terdekat</option>
                            </select>
                        </div>
                    </div>

                    <div class="mcard-sheet-field">
                        <span class="mcard-sheet-label">Urgensi Dokumen</span>
                        <div class="cbm-select-wrap">
                            <select wire:model.live="tierFilter" class="cbm-form-select" aria-label="Filter attention tier">
                                <option value="">Semua Status</option>
                                <option value="urgent">Segera Habis &amp; Expired</option>
                                <option value="expired">Expired</option>
                                <option value="critical">&le; 1 Bulan</option>
                                <option value="attention">1–2 Bulan</option>
                                <option value="early_notice">2–3 Bulan</option>
                                <option value="missing">Belum Diisi</option>
                            </select>
                        </div>
                    </div>

                    <div class="mcard-sheet-field">
                        <span class="mcard-sheet-label">Status Karyawan</span>
                        <div class="cbm-select-wrap">
                            <select wire:model.live="statusFilter" class="cbm-form-select" aria-label="Filter employment status">
                                <option value="">All Statuses</option>
                                <option value="Aktif">Active</option>
                                <option value="Cuti">On Leave</option>
                                <option value="Nonaktif">Inactive</option>
                                <option value="Resign">Resigned</option>
                            </select>
                        </div>
                    </div>

                    <div class="mcard-sheet-field">
                        <span class="mcard-sheet-label">Urutkan Berdasarkan</span>
                        <div class="cbm-select-wrap">
                            <select wire:model.live="sortBy" class="cbm-form-select" aria-label="Sort personnel">
                                <option value="attention">Sort: Prioritas</option>
                                <option value="pas">Sort: Airport Pass — Terdekat</option>
                                <option value="contract">Sort: Contract — Terdekat</option>
                                <option value="id_card">Sort: ID Card — Terdekat</option>
                                <option value="passport">Sort: Passport — Terdekat</option>
                                <option value="assessment">Sort: Assessment — Terdekat</option>
                                <option value="name">Sort: Nama (A–Z)</option>
                                <option value="nik">Sort: ID</option>
                                <option value="station">Sort: Station</option>
                            </select>
                        </div>
                    </div>
                </x-mobile.filter-sheet>

                @if($empHasAnyFilter)
                    <button type="button" wire:click="resetFilters" class="wf-btn wf-btn-xs mcard-desktop-reset">
                        Reset Filters
                    </button>
                @endif
            </div>

            <div class="mod-meta mcard-meta-row" style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                <a href="{{ route('hr.documents') }}" wire:navigate class="wf-btn wf-btn-xs" title="Kelola ID Card &amp; PAS Bandara">
                    ID &amp; Pas
                </a>
                <a href="{{ route('hr.training') }}" wire:navigate class="wf-btn wf-btn-xs" title="Kelola Modul Training, Katalog Kursus &amp; Batch">
                    Modul Training
                </a>
                <a href="{{ route('modules.assessment') }}" wire:navigate class="wf-btn wf-btn-xs" title="Kelola Modul Penilaian &amp; Grade Assessment">
                    Modul Assessment
                </a>
                @if($canManage)
                    <button type="button" wire:click="syncInitialEmployees" wire:loading.attr="disabled" wire:target="syncInitialEmployees" class="wf-btn wf-btn-xs" title="Tarik data master karyawan bawaan sistem secara aman tanpa menimpa perubahan">
                        <span wire:loading.remove wire:target="syncInitialEmployees">Sync Data Karyawan</span>
                        <span wire:loading wire:target="syncInitialEmployees">Menarik Data...</span>
                    </button>
                    <button type="button" wire:click="openImport" class="wf-btn wf-btn-xs wf-btn-primary">
                        Import Excel
                    </button>
                @endif
                @if($viewMode === 'quick_expiry')
                    <button type="button" wire:click="exportQuickExpiryExcel" class="wf-btn wf-btn-xs" style="border-color:rgba(58,78,251,.3);color:#5B7FFF;background:rgba(58,78,251,.04);font-weight:600;" title="Export Expiring Monitor (4–2–1 Mo) Action List to Excel">
                        Export Expiring List
                    </button>
                @endif
                <button type="button" wire:click="exportExcel" class="wf-btn wf-btn-xs" style="border-color:rgba(58,78,251,.3);color:#5B7FFF;background:rgba(58,78,251,.04);font-weight:600;">
                    Export Excel
                </button>
                <span class="mod-record-count">
                    @if($viewMode === 'quick_expiry' && $quickExpiryItems)
                        {{ number_format($quickExpiryItems->total()) }} expiring items
                    @else
                        {{ number_format($employees->total()) }} personnel
                    @endif
                </span>
            </div>
        </div>

        @if($viewMode === 'quick_expiry' && $quickExpiryItems)
            {{-- QUICK ACCESS SUB-MODULE: 4–2–1 MONTH EXPIRING MONITOR ACROSS ALL 5 DOMAINS --}}
            <div style="padding:.75rem 1rem;border-top:1px solid var(--cbm-divider);background:var(--cbm-bg-subtle);display:flex;flex-direction:column;gap:.55rem;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;">
                    <div>
                        <strong style="font-size:.88rem;">Monitoring Masa Berlaku</strong>
                    </div>
                </div>

                {{-- Window Filter Pills --}}
                <div style="display:flex;flex-wrap:wrap;gap:.4rem;align-items:center;">
                    <span style="font-size:.73rem;font-weight:700;color:var(--cbm-text-muted);">PERIODE:</span>
                    <button type="button" wire:click="setQuickWindowFilter('')" class="emp-tab {{ $quickWindowFilter === '' ? 'on' : '' }}">
                        Semua &le; 4 Bln <span>{{ number_format($quickExpiryStats['total']) }}</span>
                    </button>
                    <button type="button" wire:click="setQuickWindowFilter('expired')" class="emp-tab {{ $quickWindowFilter === 'expired' ? 'on' : '' }}">
                        Expired <span>{{ number_format($quickExpiryStats['expired']) }}</span>
                    </button>
                    <button type="button" wire:click="setQuickWindowFilter('critical')" class="emp-tab {{ $quickWindowFilter === 'critical' ? 'on' : '' }}">
                        &le; 1 Bln <span>{{ number_format($quickExpiryStats['critical']) }}</span>
                    </button>
                    <button type="button" wire:click="setQuickWindowFilter('attention')" class="emp-tab {{ $quickWindowFilter === 'attention' ? 'on' : '' }}">
                        1–2 Bln <span>{{ number_format($quickExpiryStats['attention']) }}</span>
                    </button>
                    <button type="button" wire:click="setQuickWindowFilter('window_4_2')" class="emp-tab {{ $quickWindowFilter === 'window_4_2' ? 'on' : '' }}">
                        2–4 Bln <span>{{ number_format($quickExpiryStats['window_4_2']) }}</span>
                    </button>
                    <button type="button" wire:click="setQuickWindowFilter('in_renewal')" class="emp-tab {{ $quickWindowFilter === 'in_renewal' ? 'on' : '' }}">
                        Proses Perpanjangan <span>{{ number_format($quickExpiryStats['in_renewal'] ?? 0) }}</span>
                    </button>
                </div>

                {{-- Domain Quick Pills --}}
                <div style="display:flex;flex-wrap:wrap;gap:.4rem;align-items:center;">
                    <span style="font-size:.73rem;font-weight:700;color:var(--cbm-text-muted);">DOKUMEN:</span>
                    <button type="button" wire:click="$set('expiryFilter', '')" class="emp-tab {{ $expiryFilter === '' ? 'on' : '' }}">
                        Semua <span>{{ number_format($quickExpiryStats['total']) }}</span>
                    </button>
                    <button type="button" wire:click="$set('expiryFilter', 'pas')" class="emp-tab {{ $expiryFilter === 'pas' ? 'on' : '' }}">
                        Airport Pass <span>{{ number_format($quickExpiryStats['by_domain']['pas'] ?? 0) }}</span>
                    </button>
                    <button type="button" wire:click="$set('expiryFilter', 'contract')" class="emp-tab {{ $expiryFilter === 'contract' ? 'on' : '' }}">
                        Contract <span>{{ number_format($quickExpiryStats['by_domain']['contract'] ?? 0) }}</span>
                    </button>
                    <button type="button" wire:click="$set('expiryFilter', 'id_card')" class="emp-tab {{ $expiryFilter === 'id_card' ? 'on' : '' }}">
                        ID Card <span>{{ number_format($quickExpiryStats['by_domain']['id_card'] ?? 0) }}</span>
                    </button>
                    <button type="button" wire:click="$set('expiryFilter', 'assessment')" class="emp-tab {{ $expiryFilter === 'assessment' ? 'on' : '' }}">
                        Assessment <span>{{ number_format($quickExpiryStats['by_domain']['assessment'] ?? 0) }}</span>
                    </button>
                </div>

                {{-- Bulk Action Bar --}}
                @if($canManage && count($selectedQuickKeys) > 0)
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;padding:.5rem .75rem;border-radius:8px;background:rgba(59,130,246,.12);border:1px solid rgba(59,130,246,.35);font-size:.79rem;">
                        <div>
                            <strong>{{ count($selectedQuickKeys) }} item(s) selected</strong>
                        </div>
                        <div style="display:flex;align-items:center;flex-wrap:wrap;gap:.35rem;">
                            <button type="button" wire:click="bulkExtendQuickItems(12)" class="wf-btn wf-btn-xs wf-btn-primary">
                                +1 Yr Selected
                            </button>
                            <input type="date" wire:model="bulkExpiryDate" class="cbm-form-input" style="width:auto;padding:.18rem .45rem;font-size:.76rem;" aria-label="Bulk target expiry date">
                            <button type="button" wire:click="bulkSetQuickExpiryDate" class="wf-btn wf-btn-xs">
                                Set Date
                            </button>
                            <button type="button" wire:click="bulkMarkInRenewalProcess(true)" class="wf-btn wf-btn-xs">
                                Mark In Renewal
                            </button>
                            <button type="button" wire:click="bulkMarkInRenewalProcess(false)" class="wf-btn wf-btn-xs">
                                Clear Renewal
                            </button>
                            <button type="button" wire:click="clearQuickSelection" class="wf-btn wf-btn-xs">
                                Clear
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            <div class="mod-table-wrap cbm-table-scroll mcard-desktop-table" tabindex="0" role="region" aria-label="Quick access expiring items across 5 domains">
                <table class="mod-table mod-table-nosticky emp-table-sticky {{ $canManage ? '' : 'emp-qtable-nochk' }}" style="font-size:.8rem;">
                    <caption class="visually-hidden">Unified 4–2–1 month expiring items across Airport Pass, Contract, ID Card, Training, and Assessment</caption>
                    <thead>
                        <tr>
                            @if($canManage)
                                <th scope="col" class="emp-qsticky-chk"></th>
                            @endif
                            <th scope="col" class="emp-qsticky-1">ID</th>
                            <th scope="col" class="emp-qsticky-2">NAME</th>
                            <th scope="col">DIVISION</th>
                            <th scope="col">STATION</th>
                            <th scope="col" style="min-width:11rem;">POSITION</th>
                            <th scope="col">DOMAIN</th>
                            <th scope="col">COMPANY</th>
                            <th scope="col" style="min-width:15rem;">DOCUMENT / ITEM DETAILS</th>
                            <th scope="col">EXPIRY DATE</th>
                            <th scope="col">WINDOW / STATUS</th>
                            <th scope="col" style="text-align:right;">QUICK UPDATE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($quickExpiryItems as $idx => $item)
                            <tr wire:key="qexp-{{ $item['item_key'] }}-{{ $idx }}" class="{{ $item['row_class'] }}">
                                @if($canManage)
                                    <td class="emp-qsticky-chk">
                                        <input type="checkbox" wire:model.live="selectedQuickKeys" value="{{ $item['item_key'] }}" aria-label="Select {{ $item['name'] }} {{ $item['domain_label'] }}">
                                    </td>
                                @endif
                                <td class="emp-qsticky-1"><code>{{ $item['nik'] }}</code></td>
                                <td class="emp-qsticky-2">
                                    <div style="font-weight:700;">{{ $item['name'] }}</div>
                                </td>
                                <td>{{ $item['division_name'] }}</td>
                                <td><strong>{{ $item['station'] }}</strong></td>
                                <td>
                                    <div class="mod-subtitle" style="font-size:.75rem;min-width:11rem;white-space:normal;">{{ $item['position'] ?: '-' }}</div>
                                </td>
                                <td>
                                    <span style="font-weight:700;">{{ $item['domain_label'] }}</span>
                                </td>
                                <td>
                                    @if(($item['company'] ?? '-') !== '-')
                                        <span class="cbm-tier-badge {{ $item['company'] === 'AAS' ? 'exp-tier-early' : 'exp-tier-safe' }}">{{ $item['company'] }}</span>
                                    @else
                                        <span class="mod-subtitle">-</span>
                                    @endif
                                </td>
                                <td>
                                    <div style="font-weight:700;min-width:15rem;white-space:normal;">{{ $item['item_title'] }}</div>
                                </td>
                                <td>
                                    <div class="emp-cell-inline">
                                        <span style="font-weight:700;">{{ $item['expiry_label'] }}</span>
                                        <span class="mod-subtitle" style="font-size:.72rem;">({{ $item['days_text'] }})</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="emp-cell-inline">
                                        <span class="cbm-tier-badge {{ $item['badge_class'] }}">
                                            {{ $item['window_label'] }}
                                        </span>
                                        @if(!empty($item['in_renewal_process']))
                                            <span class="cbm-tier-badge exp-tier-early" style="font-size:.66rem;">
                                                Renewal In Progress
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;gap:.25rem;flex-wrap:wrap;justify-content:flex-end;">
                                        @if($canManage)
                                            <button type="button" wire:click="quickExtendItem({{ $item['employee_id'] }}, '{{ $item['domain_key'] }}', 12, {{ $item['training_record_id'] ?? 'null' }})" class="wf-btn wf-btn-xs" style="color:var(--cbm-blue);border-color:rgba(91,127,255,.35);" title="1-Click Extend +1 Year">
                                                +1 Yr
                                            </button>
                                            <button type="button" wire:click="toggleRenewalInProgress({{ $item['employee_id'] }}, '{{ $item['domain_key'] }}', {{ $item['training_record_id'] ?? 'null' }})" class="wf-btn wf-btn-xs" title="Toggle Renewal In Progress">
                                                Renewal
                                            </button>
                                            <button type="button" wire:click="edit({{ $item['employee_id'] }}, '{{ $item['modal_tab'] }}')" class="wf-btn wf-btn-xs wf-btn-primary">
                                                Update
                                            </button>
                                        @endif
                                        @if($item['domain_key'] === 'training' && $canRequestTr)
                                            <button type="button" wire:click="openQuickTrModal('{{ $item['nik'] }}', {{ $item['training_course_id'] ?? 'null' }})" class="wf-btn wf-btn-xs" title="Schedule Training (TR)">
                                                + TR
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? 12 : 11 }}">
                                    <div class="mod-empty">
                                        <div class="mod-empty-title">No expiring items within the selected 4–2–1 month window</div>
                                        <div class="mod-empty-sub">All monitored Airport Pass, Contract, ID Card, Training, and Assessment records are valid beyond 4 months for the current filters.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Expandable Card Grid: Quick Expiry --}}
            <div class="mcard-mobile-list" aria-label="Daftar kartu masa berlaku dokumen">
                @forelse($quickExpiryItems as $idx => $item)
                    @php
                        $qTone = str_contains((string) $item['badge_class'], 'expired') || str_contains((string) $item['badge_class'], 'critical')
                            ? 'danger'
                            : (str_contains((string) $item['badge_class'], 'attention') ? 'warn' : 'info');
                    @endphp
                    <x-mobile.card wire:key="mcard-qexp-{{ $item['item_key'] }}-{{ $idx }}" :tone="$qTone">
                        @if($canManage)
                            <x-slot:leading>
                                <input type="checkbox" wire:model.live="selectedQuickKeys" value="{{ $item['item_key'] }}" aria-label="Select {{ $item['name'] }} {{ $item['domain_label'] }}">
                            </x-slot:leading>
                        @endif
                        <x-slot:eyebrow>
                            <code>{{ $item['nik'] }}</code>
                            <span class="mcard-chip">{{ $item['station'] }}</span>
                            @if(($item['company'] ?? '-') !== '-')
                                <span class="cbm-tier-badge {{ $item['company'] === 'AAS' ? 'exp-tier-early' : 'exp-tier-safe' }}" style="font-size:.66rem;padding:.08rem .42rem;">{{ $item['company'] }}</span>
                            @endif
                        </x-slot:eyebrow>
                        <x-slot:title>{{ $item['name'] }}</x-slot:title>
                        <x-slot:subtitle>{{ $item['domain_label'] }} · {{ $item['item_title'] }}</x-slot:subtitle>
                        <x-slot:badge>
                            <span class="cbm-tier-badge {{ $item['badge_class'] }}">{{ $item['window_label'] }}</span>
                        </x-slot:badge>
                        <x-slot:summary>
                            <div class="mcard-stat">
                                <span class="mcard-stat-k">Expired</span>
                                <span class="mcard-stat-v">{{ $item['expiry_label'] }}</span>
                            </div>
                            <div class="mcard-stat">
                                <span class="mcard-stat-k">Sisa Waktu</span>
                                <span class="mcard-stat-v">{{ $item['days_text'] }}</span>
                            </div>
                        </x-slot:summary>

                        <div class="mcard-dl">
                            <div class="mcard-kv">
                                <span class="mcard-k">Divisi</span>
                                <span class="mcard-v">{{ $item['division_name'] }}</span>
                            </div>
                            <div class="mcard-kv">
                                <span class="mcard-k">Jabatan</span>
                                <span class="mcard-v">{{ $item['position'] ?: '-' }}</span>
                            </div>
                            <div class="mcard-kv mcard-dl-full">
                                <span class="mcard-k">Detail Dokumen</span>
                                <span class="mcard-v">{{ $item['item_title'] }}</span>
                            </div>
                            @if(!empty($item['in_renewal_process']))
                                <div class="mcard-kv mcard-dl-full">
                                    <span class="mcard-k">Status Proses</span>
                                    <span class="mcard-v"><span class="cbm-tier-badge exp-tier-early">Renewal In Progress</span></span>
                                </div>
                            @endif
                        </div>

                        @if($canManage || ($item['domain_key'] === 'training' && $canRequestTr))
                            <x-slot:actions>
                                @if($canManage)
                                    <button type="button" wire:click="quickExtendItem({{ $item['employee_id'] }}, '{{ $item['domain_key'] }}', 12, {{ $item['training_record_id'] ?? 'null' }})" class="wf-btn wf-btn-xs" style="color:var(--cbm-blue);border-color:rgba(91,127,255,.35);">+1 Yr</button>
                                    <button type="button" wire:click="toggleRenewalInProgress({{ $item['employee_id'] }}, '{{ $item['domain_key'] }}', {{ $item['training_record_id'] ?? 'null' }})" class="wf-btn wf-btn-xs">Renewal</button>
                                    <button type="button" wire:click="edit({{ $item['employee_id'] }}, '{{ $item['modal_tab'] }}')" class="wf-btn wf-btn-xs wf-btn-primary">Update</button>
                                @endif
                                @if($item['domain_key'] === 'training' && $canRequestTr)
                                    <button type="button" wire:click="openQuickTrModal('{{ $item['nik'] }}', {{ $item['training_course_id'] ?? 'null' }})" class="wf-btn wf-btn-xs">+ TR</button>
                                @endif
                            </x-slot:actions>
                        @endif
                    </x-mobile.card>
                @empty
                    <div class="mcard-empty">
                        <div class="mod-empty-title">Tidak ada dokumen mendekati masa berlaku</div>
                        <div class="mod-empty-sub">Semua data Airport Pass, Contract, ID Card, Training, dan Assessment aman untuk filter saat ini.</div>
                    </div>
                @endforelse
            </div>

            <div style="padding:.65rem 1rem;border-top:1px solid var(--cbm-border-subtle);font-size:.78rem;color:var(--cbm-text-muted);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
                <span>Menampilkan {{ $quickExpiryItems->firstItem() ?? 0 }}–{{ $quickExpiryItems->lastItem() ?? 0 }} dari {{ number_format($quickExpiryItems->total()) }} item akan habis masa berlaku</span>
                @if($quickExpiryItems->hasPages())
                    <div class="mod-pagination" style="padding:0;border:0;">{{ $quickExpiryItems->links() }}</div>
                @endif
            </div>
        @else
        <div class="mod-table-wrap cbm-table-scroll mcard-desktop-table" tabindex="0" role="region" aria-label="Employee expiry monitoring table">
            <table class="mod-table mod-table-nosticky emp-table-sticky" style="font-size:.8rem;">
                <caption class="visually-hidden">Master personnel registry covering Airport Pass, Contract, ID Card, and Assessment expiry tiers</caption>
                <thead>
                    <tr>
                        <th scope="col" class="emp-sticky-1">
                            <button type="button" wire:click="setSortBy('nik')" style="background:none;border:none;padding:0;color:inherit;font:inherit;cursor:pointer;display:inline-flex;align-items:center;gap:.25rem;" title="Sort by Employee ID">
                                ID
                                @if($effectiveSort === 'nik')
                                    <span style="color:#5B7FFF;font-weight:800;">&darr;</span>
                                @endif
                            </button>
                        </th>
                        <th scope="col" class="emp-sticky-2">
                            <button type="button" wire:click="setSortBy('name')" style="background:none;border:none;padding:0;color:inherit;font:inherit;cursor:pointer;display:inline-flex;align-items:center;gap:.25rem;" title="Sort by Name (A–Z)">
                                NAME
                                @if($effectiveSort === 'name')
                                    <span style="color:#5B7FFF;font-weight:800;">&darr;</span>
                                @endif
                            </button>
                        </th>
                        <th scope="col">DIVISION</th>
                        <th scope="col">
                            <button type="button" wire:click="setSortBy('station')" style="background:none;border:none;padding:0;color:inherit;font:inherit;cursor:pointer;display:inline-flex;align-items:center;gap:.25rem;" title="Sort by Station">
                                STATION
                                @if($effectiveSort === 'station')
                                    <span style="color:#5B7FFF;font-weight:800;">&darr;</span>
                                @endif
                            </button>
                        </th>
                        <th scope="col">POSITION</th>
                        <th scope="col">COMPANY</th>
                        <th scope="col">
                            <button type="button" wire:click="setSortBy('pas')" style="background:none;border:none;padding:0;color:inherit;font:inherit;cursor:pointer;display:inline-flex;align-items:center;gap:.25rem;" title="Sort: Airport Pass paling mendekati expired">
                                AIRPORT PASS
                                @if($effectiveSort === 'pas')
                                    <span style="color:#5B7FFF;font-weight:800;">&darr; Terdekat</span>
                                @endif
                            </button>
                        </th>
                        <th scope="col">
                            <button type="button" wire:click="setSortBy('contract')" style="background:none;border:none;padding:0;color:inherit;font:inherit;cursor:pointer;display:inline-flex;align-items:center;gap:.25rem;" title="Sort: Contract paling mendekati expired">
                                CONTRACT
                                @if($effectiveSort === 'contract')
                                    <span style="color:#5B7FFF;font-weight:800;">&darr; Terdekat</span>
                                @endif
                            </button>
                        </th>
                        <th scope="col">
                            <button type="button" wire:click="setSortBy('id_card')" style="background:none;border:none;padding:0;color:inherit;font:inherit;cursor:pointer;display:inline-flex;align-items:center;gap:.25rem;" title="Sort: ID Card paling mendekati expired">
                                ID CARD
                                @if($effectiveSort === 'id_card')
                                    <span style="color:#5B7FFF;font-weight:800;">&darr; Terdekat</span>
                                @endif
                            </button>
                        </th>
                        <th scope="col">
                            <button type="button" wire:click="setSortBy('passport')" style="background:none;border:none;padding:0;color:inherit;font:inherit;cursor:pointer;display:inline-flex;align-items:center;gap:.25rem;" title="Sort: Passport paling mendekati expired">
                                PASSPORT
                                @if($effectiveSort === 'passport')
                                    <span style="color:#5B7FFF;font-weight:800;">&darr; Terdekat</span>
                                @endif
                            </button>
                        </th>
                        <th scope="col">
                            <button type="button" wire:click="setSortBy('assessment')" style="background:none;border:none;padding:0;color:inherit;font:inherit;cursor:pointer;display:inline-flex;align-items:center;gap:.25rem;" title="Sort: Assessment paling mendekati expired">
                                ASSESSMENT
                                @if($effectiveSort === 'assessment')
                                    <span style="color:#5B7FFF;font-weight:800;">&darr; Terdekat</span>
                                @endif
                            </button>
                        </th>
                        <th scope="col">
                            <button type="button" wire:click="setSortBy('attention')" style="background:none;border:none;padding:0;color:inherit;font:inherit;cursor:pointer;display:inline-flex;align-items:center;gap:.25rem;" title="Sort: Prioritas Urgensi Dokumen">
                                STATUS
                                @if($effectiveSort === 'attention')
                                    <span style="color:#5B7FFF;font-weight:800;">&darr;</span>
                                @endif
                            </button>
                        </th>
                        @if($canManage)
                            <th scope="col" style="text-align:right;">ACTIONS</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $e)
                        @php
                            $m = $metaById[$e->id];
                            $pas = $m['pas'];
                            $pasMeta = $m['pas_meta'];
                            $conMeta = $m['contract_meta'];
                            $idMeta = $m['id_card_meta'];
                            $trnMeta = $m['training_meta'];
                            $trSum = $m['train_summary'];
                            $nearestTrain = $m['nearest_train'];
                            $asm = $m['asm'] ?? null;
                            $asmDue = $m['asm_due'] ?? null;
                            $asmMeta = $m['assessment_meta'] ?? null;
                            $ov = $m['overall'];
                            $ovMeta = $ov['meta'];
                            $empComp = $e->resolvedCompany();
                        @endphp
                        <tr wire:key="emp-{{ $e->id }}" class="{{ $ovMeta['row_class'] }}">
                            <td class="emp-sticky-1"><code>{{ $e->nik }}</code></td>
                            <td class="emp-sticky-2">
                                <div class="emp-cell-inline">
                                    <span class="mod-aircraft-name" style="font-weight:700;">{{ $e->name }}</span>
                                    @if($e->status === 'Resign' || $e->resign_date)
                                        <span class="cbm-tier-badge exp-tier-expired" style="font-size:.64rem;padding:1px 6px;" title="{{ $e->resign_date ? $e->resign_date->format('d M Y') : '' }} {{ $e->resign_reason }}">Resigned</span>
                                    @elseif($e->isSeparated())
                                        <span class="cbm-tier-badge exp-tier-missing" style="font-size:.64rem;padding:1px 6px;">Inactive</span>
                                    @endif
                                </div>
                            </td>
                            <td>{{ $e->division?->name ?? 'Unassigned' }}</td>
                            <td>
                                <strong>{{ $e->station ?: '-' }}</strong>
                                @if($e->aoc && \App\Models\Employee::isAiecCgk($e->station, $e->division?->name))
                                    <div style="margin-top:.18rem;">
                                        <span class="cbm-tier-badge exp-tier-safe" style="font-size:.64rem;padding:1px 6px;">{{ strtoupper(trim($e->aoc)) }}</span>
                                    </div>
                                @endif
                            </td>
                            <td><span class="mod-subtitle" style="font-size:.76rem;">{{ $e->job_title ?? $e->position?->name ?? '-' }}</span></td>
                            <td>
                                @if($empComp)
                                    <span class="cbm-tier-badge {{ $empComp === 'AAS' ? 'exp-tier-early' : 'exp-tier-safe' }}">{{ $empComp }}</span>
                                @else
                                    <span class="mod-subtitle">-</span>
                                @endif
                            </td>

                            {{-- 1. AIRPORT PASS --}}
                            <td>
                                @if($pas && $pas->due_date)
                                    <span style="font-weight:600;" title="{{ $pasMeta['days_text'] }}{{ !empty($pas->data['codes']) ? ' · Area: '.$pas->data['codes'] : '' }}">
                                        {{ $pas->due_date->format('d M Y') }}
                                    </span>
                                @else
                                    <span class="emp-muted">-</span>
                                @endif
                            </td>

                            {{-- 2. CONTRACT --}}
                            <td>
                                @if($e->contract_type === 'PKWTT')
                                    <span class="emp-muted">Permanent</span>
                                @elseif($e->contract_end)
                                    <span style="font-weight:600;" title="{{ $conMeta['days_text'] }}">
                                        {{ $e->contract_end->format('d M Y') }}
                                    </span>
                                @else
                                    <span class="emp-muted">-</span>
                                @endif
                            </td>

                            {{-- 3. ID CARD --}}
                            <td>
                                @if($e->id_card_expiry)
                                    <span style="font-weight:600;" title="{{ $idMeta['days_text'] }}{{ $e->id_card_no ? ' · No: '.$e->id_card_no : '' }}">
                                        {{ $e->id_card_expiry->format('d M Y') }}
                                    </span>
                                @else
                                    <span class="emp-muted">-</span>
                                @endif
                            </td>

                            {{-- PASSPORT --}}
                            <td>
                                @if($e->passport_expiry)
                                    <span style="font-weight:600;" title="{{ $e->passport_no ? 'No: '.$e->passport_no : '' }}">
                                        {{ $e->passport_expiry->format('d M Y') }}
                                    </span>
                                @else
                                    <span class="emp-muted">-</span>
                                @endif
                            </td>


                            {{-- 5. ASSESSMENT --}}
                            <td>
                                @if($asmDue)
                                    <span style="font-weight:600;" title="Grade {{ $asm->data['grade'] ?? '-' }}">
                                        {{ $asmDue->format('d M Y') }}
                                    </span>
                                @elseif($asm)
                                    <span style="font-weight:600;">Grade {{ $asm->data['grade'] ?? '-' }}</span>
                                @else
                                    <span class="emp-muted">-</span>
                                @endif
                            </td>

                            {{-- OVERALL ATTENTION TIER --}}
                            <td>
                                @if($ovMeta['key'] === 'expired')
                                    <span class="cbm-tier-badge exp-tier-expired">Expired</span>
                                @elseif(in_array($ovMeta['key'], ['critical', 'attention']))
                                    <span class="cbm-tier-badge exp-tier-attention">Akan Expire</span>
                                @else
                                    <span class="cbm-tier-badge exp-tier-safe">Aman</span>
                                @endif
                            </td>

                            @if($canManage)
                                <td style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;gap:.35rem;">
                                        <button type="button" wire:click="edit({{ $e->id }})" class="wf-btn wf-btn-xs">Edit</button>
                                        <button type="button" wire:click="delete({{ $e->id }})" wire:confirm="Delete employee {{ $e->name }}?" class="wf-btn wf-btn-xs wf-btn-danger">Delete</button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 14 : 13 }}">
                                <div class="mod-empty">
                                    <div class="mod-empty-title">
                                        {{ ($search || $companyFilter || $expiryFilter || $tierFilter || $divisionFilter || $stationFilter || $aocFilter || $statusFilter) ? 'No personnel match your current filters' : 'No employee records available' }}
                                    </div>
                                    <div class="mod-empty-sub">
                                        {{ $canManage ? 'Click "Add Employee" or "Import Excel" to begin.' : 'Data will appear once added by HR Administration.' }}
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Expandable Card Grid: Employee Database --}}
        <div class="mcard-mobile-list" aria-label="Daftar kartu karyawan">
            @forelse($employees as $e)
                @php
                    $m = $metaById[$e->id];
                    $pas = $m['pas'];
                    $pasMeta = $m['pas_meta'];
                    $conMeta = $m['contract_meta'];
                    $idMeta = $m['id_card_meta'];
                    $asm = $m['asm'] ?? null;
                    $asmDue = $m['asm_due'] ?? null;
                    $ov = $m['overall'];
                    $ovMeta = $ov['meta'];
                    $empComp = $e->resolvedCompany();
                    $empTone = $ovMeta['key'] === 'expired'
                        ? 'danger'
                        : (in_array($ovMeta['key'], ['critical', 'attention'], true) ? 'warn' : 'ok');
                @endphp
                <x-mobile.card wire:key="mcard-emp-{{ $e->id }}" :tone="$empTone">
                    <x-slot:eyebrow>
                        <code>{{ $e->nik }}</code>
                        <span class="mcard-chip">{{ $e->station ?: '-' }}</span>
                        @if($e->aoc && \App\Models\Employee::isAiecCgk($e->station, $e->division?->name))
                            <span class="cbm-tier-badge exp-tier-safe" style="font-size:.66rem;padding:.08rem .42rem;">AOC {{ strtoupper(trim($e->aoc)) }}</span>
                        @endif
                        @if($empComp)
                            <span class="cbm-tier-badge {{ $empComp === 'AAS' ? 'exp-tier-early' : 'exp-tier-safe' }}" style="font-size:.66rem;padding:.08rem .42rem;">{{ $empComp }}</span>
                        @endif
                        @if($e->status === 'Resign' || $e->resign_date)
                            <span class="cbm-tier-badge exp-tier-expired" style="font-size:.64rem;padding:1px 6px;">Resigned</span>
                        @elseif($e->isSeparated())
                            <span class="cbm-tier-badge exp-tier-missing" style="font-size:.64rem;padding:1px 6px;">Inactive</span>
                        @endif
                    </x-slot:eyebrow>
                    <x-slot:title>{{ $e->name }}</x-slot:title>
                    <x-slot:subtitle>{{ $e->division?->name ?? 'Unassigned' }} · {{ $e->job_title ?? $e->position?->name ?? '-' }}</x-slot:subtitle>
                    <x-slot:badge>
                        @if($ovMeta['key'] === 'expired')
                            <span class="cbm-tier-badge exp-tier-expired">Expired</span>
                        @elseif(in_array($ovMeta['key'], ['critical', 'attention']))
                            <span class="cbm-tier-badge exp-tier-attention">Akan Expire</span>
                        @else
                            <span class="cbm-tier-badge exp-tier-safe">Aman</span>
                        @endif
                    </x-slot:badge>
                    <x-slot:summary>
                        <div class="mcard-stat">
                            <span class="mcard-stat-k">Airport Pass</span>
                            <span class="mcard-stat-v">{{ $pas && $pas->due_date ? $pas->due_date->format('d M Y') : '-' }}</span>
                        </div>
                        <div class="mcard-stat">
                            <span class="mcard-stat-k">Contract</span>
                            <span class="mcard-stat-v">
                                @if($e->contract_type === 'PKWTT')
                                    Permanent
                                @elseif($e->contract_end)
                                    {{ $e->contract_end->format('d M Y') }}
                                @else
                                    -
                                @endif
                            </span>
                        </div>
                        <div class="mcard-stat">
                            <span class="mcard-stat-k">ID Card</span>
                            <span class="mcard-stat-v">{{ $e->id_card_expiry ? $e->id_card_expiry->format('d M Y') : '-' }}</span>
                        </div>
                    </x-slot:summary>

                    <div class="mcard-dl">
                        <div class="mcard-kv">
                            <span class="mcard-k">Divisi</span>
                            <span class="mcard-v">{{ $e->division?->name ?? 'Unassigned' }}</span>
                        </div>
                        <div class="mcard-kv">
                            <span class="mcard-k">Jabatan</span>
                            <span class="mcard-v">{{ $e->job_title ?? $e->position?->name ?? '-' }}</span>
                        </div>
                        <div class="mcard-kv">
                            <span class="mcard-k">Airport Pass</span>
                            <span class="mcard-v">
                                @if($pas && $pas->due_date)
                                    {{ $pas->due_date->format('d M Y') }}
                                    @if(!empty($pasMeta['days_text']))
                                        <span class="emp-muted">({{ $pasMeta['days_text'] }})</span>
                                    @endif
                                    @if(!empty($pas->data['codes']))
                                        <div class="emp-muted">Area: {{ $pas->data['codes'] }}</div>
                                    @endif
                                @else
                                    -
                                @endif
                            </span>
                        </div>
                        <div class="mcard-kv">
                            <span class="mcard-k">Contract</span>
                            <span class="mcard-v">
                                @if($e->contract_type === 'PKWTT')
                                    Permanent (PKWTT)
                                @elseif($e->contract_end)
                                    {{ $e->contract_end->format('d M Y') }}
                                    @if(!empty($conMeta['days_text']))
                                        <span class="emp-muted">({{ $conMeta['days_text'] }})</span>
                                    @endif
                                @else
                                    -
                                @endif
                            </span>
                        </div>
                        <div class="mcard-kv">
                            <span class="mcard-k">ID Card</span>
                            <span class="mcard-v">
                                @if($e->id_card_expiry)
                                    {{ $e->id_card_expiry->format('d M Y') }}
                                    @if(!empty($idMeta['days_text']))
                                        <span class="emp-muted">({{ $idMeta['days_text'] }})</span>
                                    @endif
                                    @if($e->id_card_no)
                                        <div class="emp-muted">No: {{ $e->id_card_no }}</div>
                                    @endif
                                @else
                                    -
                                @endif
                            </span>
                        </div>
                        <div class="mcard-kv">
                            <span class="mcard-k">Passport</span>
                            <span class="mcard-v">
                                @if($e->passport_expiry)
                                    {{ $e->passport_expiry->format('d M Y') }}
                                    @if($e->passport_no)
                                        <div class="emp-muted">No: {{ $e->passport_no }}</div>
                                    @endif
                                @else
                                    -
                                @endif
                            </span>
                        </div>
                        <div class="mcard-kv mcard-dl-full">
                            <span class="mcard-k">Assessment</span>
                            <span class="mcard-v">
                                @if($asmDue)
                                    {{ $asmDue->format('d M Y') }}@if(!empty($asm->data['grade'])) · Grade {{ $asm->data['grade'] }}@endif
                                @elseif($asm)
                                    Grade {{ $asm->data['grade'] ?? '-' }}
                                @else
                                    -
                                @endif
                            </span>
                        </div>
                    </div>

                    @if($canManage)
                        <x-slot:actions>
                            <button type="button" wire:click="edit({{ $e->id }})" class="wf-btn wf-btn-xs wf-btn-primary">Edit Karyawan</button>
                            <button type="button" wire:click="delete({{ $e->id }})" wire:confirm="Delete employee {{ $e->name }}?" class="wf-btn wf-btn-xs wf-btn-danger">Hapus</button>
                        </x-slot:actions>
                    @endif
                </x-mobile.card>
            @empty
                <div class="mcard-empty">
                    <div class="mod-empty-title">
                        {{ $empHasAnyFilter ? 'Tidak ada karyawan yang sesuai filter' : 'Belum ada data karyawan' }}
                    </div>
                    <div class="mod-empty-sub">
                        {{ $canManage ? 'Klik "Add Employee" atau "Import Excel" untuk mulai.' : 'Data akan tampil setelah ditambahkan oleh HR Admin.' }}
                    </div>
                </div>
            @endforelse
        </div>

        <div style="padding:.65rem 1rem;border-top:1px solid var(--cbm-border-subtle);font-size:.78rem;color:var(--cbm-text-muted);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
            <span>Menampilkan {{ $employees->firstItem() ?? 0 }}–{{ $employees->lastItem() ?? 0 }} dari {{ number_format($employees->total()) }} karyawan</span>
            @if($employees->hasPages())
                <div class="mod-pagination" style="padding:0;border:0;">{{ $employees->links() }}</div>
            @endif
        </div>
        @endif
    </div>

    {{-- Tabbed Add / Edit Employee Modal (5 Expiring Domains + Independent 1-Click Updates) --}}
    <x-master.modal :show="$isOpen" :title="$employeeId ? 'Edit Data Karyawan' : 'Tambah Karyawan'" submit="save" submit-label="Save" cancel-label="Cancel" max-width="46rem">
        @if($errors->any())
            <div style="margin-bottom:.75rem;padding:.55rem .8rem;border-radius:8px;border:1px solid #ef4444;background:rgba(239,68,68,.1);color:#f87171;font-size:.78rem;">
                Please review the required fields ({{ $errors->first() }}).
            </div>
        @endif

        <div class="emp-tabs" role="tablist" aria-label="Employee form sections" style="margin-bottom:.85rem;">
            <button type="button" role="tab" aria-selected="{{ $modalTab === 'profile' ? 'true' : 'false' }}" wire:click="setModalTab('profile')" class="emp-tab {{ $modalTab === 'profile' ? 'on' : '' }}">
                Profil &amp; Kontrak
            </button>
            @if($employeeId)
                <button type="button" role="tab" aria-selected="{{ $modalTab === 'contract' ? 'true' : 'false' }}" wire:click="setModalTab('contract')" class="emp-tab {{ $modalTab === 'contract' ? 'on' : '' }}">
                    Kontrak
                </button>
            @endif
            <button type="button" role="tab" aria-selected="{{ $modalTab === 'id_passport' ? 'true' : 'false' }}" wire:click="setModalTab('id_passport')" class="emp-tab {{ $modalTab === 'id_passport' ? 'on' : '' }}">
                ID Card &amp; Paspor
            </button>
            <button type="button" role="tab" aria-selected="{{ $modalTab === 'pas' ? 'true' : 'false' }}" wire:click="setModalTab('pas')" class="emp-tab {{ $modalTab === 'pas' ? 'on' : '' }}">
                Airport Pass
            </button>
            @if($employeeId)
                <button type="button" role="tab" aria-selected="{{ $modalTab === 'training' ? 'true' : 'false' }}" wire:click="setModalTab('training')" class="emp-tab {{ $modalTab === 'training' ? 'on' : '' }}">
                    Training <span>{{ count($modalEmployeeTrainings) }}</span>
                </button>
                <button type="button" role="tab" aria-selected="{{ $modalTab === 'assessment' ? 'true' : 'false' }}" wire:click="setModalTab('assessment')" class="emp-tab {{ $modalTab === 'assessment' ? 'on' : '' }}">
                    Assessment
                </button>
            @endif
        </div>

        {{-- TAB 2 (INDEPENDENT): CONTRACT ONLY --}}
        @if($employeeId)
            <div style="display:{{ $modalTab === 'contract' ? 'grid' : 'none' }};grid-template-columns:repeat(auto-fit,minmax(13.5rem,1fr));gap:.75rem 1rem;">
                <div style="grid-column:1/-1;font-size:.82rem;color:var(--cbm-text-muted);">
                    Updating contract for <strong>{{ $name }}</strong> (ID <code>{{ $nik }}</code>) independently without changing other domains.
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="em-con-only-type">Contract Type *</label>
                    <div class="cbm-select-wrap">
                        <select id="em-con-only-type" wire:model.live="contract_type" class="cbm-form-select">
                            @foreach(app(\App\Services\Master\MasterSettings::class)->options('employment_type', ['PKWT' => 'PKWT', 'PKWTT' => 'PKWTT']) as $etCode => $etLabel)
                                <option value="{{ $etCode }}">{{ $etCode }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @if($contract_type === 'PKWT')
                    <div class="cbm-form-group">
                        <label class="cbm-form-label" for="em-con-only-start">Contract Start Date</label>
                        <input id="em-con-only-start" type="date" wire:model="contract_start" class="cbm-form-input">
                    </div>
                    <div class="cbm-form-group">
                        <label class="cbm-form-label" for="em-con-only-end">Contract Expiry Date *</label>
                        <input id="em-con-only-end" type="date" wire:model="contract_end" class="cbm-form-input">
                        @error('contract_end') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                @endif
            </div>
        @endif

        {{-- TAB 1: PROFILE & CONTRACT --}}
        <div style="display:{{ $modalTab === 'profile' ? 'grid' : 'none' }};grid-template-columns:repeat(auto-fit,minmax(13.5rem,1fr));gap:.75rem 1rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-nik">ID *</label>
                <input id="em-nik" type="text" wire:model="nik" class="cbm-form-input" maxlength="50" autocomplete="off">
                @error('nik') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-name">Employee Name *</label>
                <input id="em-name" type="text" wire:model="name" class="cbm-form-input" maxlength="255" autocomplete="off">
                @error('name') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-div">Division *</label>
                <div class="cbm-select-wrap">
                    <select id="em-div" wire:model.live="division_id" class="cbm-form-select" @disabled(! $seesAll)>
                        <option value="">Select division</option>
                        @foreach($divisions as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                    </select>
                </div>
                @error('division_id') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-company">Company</label>
                <div class="cbm-select-wrap">
                    <select id="em-company" wire:model="company" class="cbm-form-select">
                        <option value="">Auto — Follow Division</option>
                        @foreach(app(\App\Services\Master\MasterSettings::class)->options('hr_entity', ['BAT' => 'BAT', 'AAS' => 'AAS']) as $entCode => $entLabel)
                            <option value="{{ $entCode }}">{{ $entLabel }}</option>
                        @endforeach
                    </select>
                </div>
                @error('company') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-station">Station</label>
                <input id="em-station" type="text" wire:model.live.debounce.300ms="station" class="cbm-form-input" maxlength="12" placeholder="e.g. CGK, SUB, KUL">
            </div>
            @if($isFormAiecCgk)
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="em-aoc">AOC (Khusus AIEC CGK)</label>
                    <div class="cbm-select-wrap">
                        <select id="em-aoc" wire:model="aoc" class="cbm-form-select">
                            <option value="">Belum ditentukan</option>
                            @foreach($aocOptions as $aocCode)
                                <option value="{{ $aocCode }}">{{ $aocCode }}</option>
                            @endforeach
                        </select>
                    </div>
                    <span class="mod-subtitle" style="font-size:.72rem;">Dipakai otomatis saat upload/import Roster (JT, ID, IU, DCE).</span>
                    @error('aoc') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
            @endif
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-pos">Position</label>
                <div class="cbm-select-wrap">
                    <select id="em-pos" wire:model="position_id" class="cbm-form-select">
                        <option value="">-</option>
                        @foreach($positions as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-job">Job Title</label>
                <input id="em-job" type="text" wire:model="job_title" class="cbm-form-input" maxlength="120">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-sup">Direct Supervisor</label>
                <input id="em-sup" type="text" wire:model="supervisor_name" class="cbm-form-input" maxlength="120">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-phone">Phone</label>
                <input id="em-phone" type="text" wire:model="phone" class="cbm-form-input" maxlength="30">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-join">Join Date</label>
                <input id="em-join" type="date" wire:model="join_date" class="cbm-form-input">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-status">Employment Status *</label>
                <div class="cbm-select-wrap">
                    <select id="em-status" wire:model.live="status" class="cbm-form-select">
                        <option value="Aktif">Active</option>
                        <option value="Nonaktif">Inactive</option>
                        <option value="Cuti">On Leave</option>
                        <option value="Resign">Resigned</option>
                    </select>
                </div>
            </div>
            @if(in_array($status, ['Resign', 'Nonaktif'], true))
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="em-resign-date">Resign / Effective Date</label>
                    <input id="em-resign-date" type="date" wire:model="resign_date" class="cbm-form-input">
                    @error('resign_date') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="em-resign-reason">Resign / Inactive Reason</label>
                    <input id="em-resign-reason" type="text" wire:model="resign_reason" class="cbm-form-input" maxlength="500" placeholder="e.g. Personal reason, end of contract">
                    @error('resign_reason') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
            @endif
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-ctype">Contract Type *</label>
                <div class="cbm-select-wrap">
                    <select id="em-ctype" wire:model.live="contract_type" class="cbm-form-select">
                        @foreach(app(\App\Services\Master\MasterSettings::class)->options('employment_type', ['PKWT' => 'PKWT', 'PKWTT' => 'PKWTT']) as $etCode => $etLabel)
                            <option value="{{ $etCode }}">{{ $etCode }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @if($contract_type === 'PKWT')
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="em-cs">Contract Start</label>
                    <input id="em-cs" type="date" wire:model="contract_start" class="cbm-form-input">
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="em-ce">Contract End *</label>
                    <input id="em-ce" type="date" wire:model="contract_end" class="cbm-form-input">
                    @error('contract_end') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
            @endif
            <div class="cbm-form-group" style="grid-column:1/-1;">
                <label class="cbm-form-label" for="em-notes">Notes</label>
                <textarea id="em-notes" wire:model="notes" class="cbm-form-input" rows="2" maxlength="1000"></textarea>
            </div>
        </div>

        {{-- TAB 2: ID CARD & PASSPORT --}}
        <div style="display:{{ $modalTab === 'id_passport' ? 'grid' : 'none' }};grid-template-columns:repeat(auto-fit,minmax(14rem,1fr));gap:.75rem 1rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-icn">ID Card Number</label>
                <input id="em-icn" type="text" wire:model="id_card_no" class="cbm-form-input" maxlength="50" autocomplete="off">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-ice">ID Card Expiry Date</label>
                <input id="em-ice" type="date" wire:model="id_card_expiry" class="cbm-form-input">
                @error('id_card_expiry') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-pn">Passport Number</label>
                <input id="em-pn" type="text" wire:model="passport_no" class="cbm-form-input" maxlength="50" autocomplete="off">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-pe">Passport Expiry Date</label>
                <input id="em-pe" type="date" wire:model="passport_expiry" class="cbm-form-input">
                @error('passport_expiry') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>

        {{-- TAB 3: AIRPORT PASS (PAS BANDARA) --}}
        <div style="display:{{ $modalTab === 'pas' ? 'grid' : 'none' }};grid-template-columns:repeat(auto-fit,minmax(14rem,1fr));gap:.75rem 1rem;">
            <div style="grid-column:1/-1;padding:.65rem .85rem;border-radius:10px;background:var(--cbm-bg-subtle);border:1px solid var(--cbm-card-border);display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;">
                <div>
                    <strong style="color:var(--cbm-blue);font-size:.85rem;">Modul ID &amp; Pas Bandara</strong>
                    <div class="mod-subtitle" style="font-size:.76rem;">Kelola ID card, pas bandara (PAS), dan perpanjangan secara terpusat di modul ID &amp; Pas.</div>
                </div>
                <a href="{{ route('hr.documents', ['search' => $nik]) }}" wire:navigate class="wf-btn wf-btn-xs" style="font-size:.78rem;padding:3px 10px;">
                    Buka di ID &amp; Pas &rarr;
                </a>
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-pasno">Airport Pass Number</label>
                <input id="em-pasno" type="text" wire:model="pas_no" class="cbm-form-input" maxlength="50" autocomplete="off">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-pasexp">Airport Pass Valid Until</label>
                <input id="em-pasexp" type="date" wire:model="pas_valid_until" class="cbm-form-input">
                @error('pas_valid_until') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-pasair">Airport Code</label>
                <input id="em-pasair" type="text" wire:model="pas_airport" class="cbm-form-input" maxlength="12" placeholder="e.g. CGK / SUB / KUL">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-pascodes">Area Access Codes</label>
                <input id="em-pascodes" type="text" wire:model="pas_codes" class="cbm-form-input" maxlength="50" placeholder="e.g. AD, P / PU">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="em-pastype">Pass Type</label>
                <div class="cbm-select-wrap">
                    <select id="em-pastype" wire:model="pas_type" class="cbm-form-select">
                        <option value="Tetap">Permanent</option>
                        <option value="Sementara">Temporary</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- TAB 4: TRAINING SUMMARY & INLINE CERTIFICATE UPDATE --}}
        @if($employeeId)
            <div style="display:{{ $modalTab === 'training' ? 'flex' : 'none' }};flex-direction:column;gap:.65rem;">
                <div style="padding:.65rem .85rem;border-radius:10px;background:var(--cbm-bg-subtle);border:1px solid var(--cbm-card-border);display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;">
                    <div>
                        <strong style="color:var(--cbm-blue);font-size:.85rem;">Modul Training &amp; Sertifikat</strong>
                        <div class="mod-subtitle" style="font-size:.76rem;">Kelola seluruh batch, jadwal TR, dan sertifikasi lengkap di modul Training.</div>
                    </div>
                    <div style="display:flex;gap:.35rem;flex-wrap:wrap;">
                        <a href="{{ route('hr.training', ['tab' => 'recurrent', 'search' => $nik]) }}" wire:navigate class="wf-btn wf-btn-xs wf-btn-primary" style="font-size:.78rem;padding:3px 10px;">
                            Buka di Modul Training &rarr;
                        </a>
                        @if($canRequestTr)
                            <button type="button" wire:click="launchQuickTrFromModal('{{ $nik }}')" class="wf-btn wf-btn-xs">
                                + Schedule Training (TR)
                            </button>
                        @endif
                    </div>
                </div>

                {{-- Inline Certificate Add / Edit Form --}}
                <div style="padding:.7rem .85rem;border:1px solid var(--cbm-input-border);border-radius:10px;background:var(--cbm-bg-subtle);">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem;">
                        <strong style="font-size:.82rem;">{{ $trEditId ? 'Edit Training Certificate' : '+ Add / Update Training Certificate' }}</strong>
                        @if($trEditId)
                            <button type="button" wire:click="cancelEmployeeTrainingEdit" class="wf-btn wf-btn-xs">Cancel Edit</button>
                        @endif
                    </div>

                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(11rem,1fr));gap:.5rem .65rem;">
                        <div>
                            <label class="cbm-form-label" for="tr-sub-course-sel" style="font-size:.74rem;">Catalog Course</label>
                            <select id="tr-sub-course-sel" wire:model.live="trCourseId" class="cbm-form-select">
                                <option value="">-- Custom / Manual --</option>
                                @foreach($trCourseOptions as $cOpt)
                                    <option value="{{ $cOpt->id }}">{{ $cOpt->code ? "[{$cOpt->code}] " : '' }}{{ $cOpt->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-sub-course-name" style="font-size:.74rem;">Course Name *</label>
                            <input id="tr-sub-course-name" type="text" wire:model="trCourseName" class="cbm-form-input" placeholder="e.g. Safety Management System">
                            @error('trCourseName') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-sub-category" style="font-size:.74rem;">Category *</label>
                            <select id="tr-sub-category" wire:model="trCategory" class="cbm-form-select">
                                @foreach(app(\App\Services\Master\MasterSettings::class)->options('training_category') as $trCatCode => $trCatLabel)
                                    <option value="{{ $trCatCode }}">{{ $trCatLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-sub-date" style="font-size:.74rem;">Course Date</label>
                            <input id="tr-sub-date" type="date" wire:model.live="trCourseDate" class="cbm-form-input">
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-sub-rec" style="font-size:.74rem;">Last Recurrent — Auto</label>
                            <input id="tr-sub-rec" type="date" wire:model.live="trLastRecurrentDate" class="cbm-form-input" readonly style="background:var(--cbm-card-bg);opacity:.9;cursor:not-allowed;" title="Auto-synced from Course Date">
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-sub-exp" style="font-size:.74rem;">Expiry Date — Auto</label>
                            <input id="tr-sub-exp" type="date" wire:model="trExpiryDate" class="cbm-form-input" readonly style="background:var(--cbm-card-bg);opacity:.9;cursor:not-allowed;" title="Auto-calculated from Course Date + validity">
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-sub-status" style="font-size:.74rem;">Status</label>
                            <select id="tr-sub-status" wire:model="trStatus" class="cbm-form-select">
                                <option value="valid">Valid</option>
                                <option value="expiring_soon">Expiring Soon</option>
                                <option value="expired">Expired</option>
                                <option value="scheduled">Scheduled</option>
                                <option value="unscheduled">Unscheduled</option>
                            </select>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-sub-notes" style="font-size:.74rem;">Notes</label>
                            <input id="tr-sub-notes" type="text" wire:model="trNotes" class="cbm-form-input" placeholder="Certificate / batch ref">
                        </div>
                    </div>

                    <div style="display:flex;justify-content:flex-end;gap:.4rem;margin-top:.55rem;">
                        <button type="button" wire:click="saveEmployeeTraining(false)" class="wf-btn wf-btn-xs wf-btn-primary">
                            {{ $trEditId ? 'Save Certificate Changes' : '+ Add / Update Certificate' }}
                        </button>
                    </div>
                </div>

                <div style="display:flex;flex-direction:column;gap:.4rem;">
                    @forelse($modalEmployeeTrainings as $tr)
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.75rem;padding:.6rem .8rem;border:1px solid var(--cbm-input-border);border-radius:10px;font-size:.8rem;">
                            <div style="min-width:0;flex:1 1 auto;">
                                <div style="font-weight:700;display:flex;align-items:center;gap:.35rem;flex-wrap:wrap;">
                                    <span>{{ $tr['course_name'] }}</span>
                                    <span class="cbm-tier-badge {{ ($tr['phase'] ?? 'Initial') === 'Recurrent' ? 'exp-tier-safe' : 'exp-tier-early' }}" style="font-size:.66rem;">{{ $tr['phase'] ?? 'Initial' }}</span>
                                    @if(!empty($tr['company']))
                                        <span class="cbm-tier-badge exp-tier-none" style="font-size:.66rem;">{{ $tr['company'] }}</span>
                                    @endif
                                </div>
                                <div class="mod-subtitle">
                                    {{ $tr['category'] }}
                                    @if($tr['course_date']) · Course: {{ $tr['course_date'] }}@endif
                                    @if($tr['last_recurrent_date']) · Rec: {{ $tr['last_recurrent_date'] }}@endif
                                    · Expiry: {{ $tr['expiry_date'] ?? 'Permanent / Unset' }}
                                    @if($tr['schedule_status']) · {{ $tr['schedule_status'] }} @endif
                                </div>
                            </div>
                            <div style="display:flex;align-items:center;justify-content:flex-end;gap:.35rem;flex-wrap:wrap;flex:0 0 auto;max-width:11rem;">
                                <span class="cbm-tier-badge {{ $tr['meta']['badge_class'] }}">
                                    {{ $tr['meta']['icon'] }} {{ $tr['meta']['short_label'] }}
                                </span>
                                <button type="button" wire:click="editEmployeeTraining({{ $tr['id'] }})" class="wf-btn wf-btn-xs">Edit</button>
                                <button type="button" wire:click="deleteEmployeeTraining({{ $tr['id'] }})" wire:confirm="Remove certificate {{ $tr['course_name'] }}?" class="wf-btn wf-btn-xs wf-btn-danger">Del</button>
                                @if($canRequestTr && in_array($tr['tier'], ['expired', 'critical', 'attention', 'early_notice'], true))
                                    <button type="button" wire:click="launchQuickTrFromModal('{{ $nik }}', {{ $tr['training_course_id'] ?? 'null' }})" class="wf-btn wf-btn-xs wf-btn-primary">
                                        TR
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="mod-subtitle" style="padding:1.2rem;text-align:center;">No training records linked to ID {{ $nik }} yet.</div>
                    @endforelse
                </div>
            </div>

            {{-- TAB 6 (INDEPENDENT): ASSESSMENT & EXPIRY --}}
            <div style="display:{{ $modalTab === 'assessment' ? 'grid' : 'none' }};grid-template-columns:repeat(auto-fit,minmax(13.5rem,1fr));gap:.75rem 1rem;">
                <div style="grid-column:1/-1;padding:.65rem .85rem;border-radius:10px;background:var(--cbm-bg-subtle);border:1px solid var(--cbm-card-border);display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;">
                    <div>
                        <strong style="color:var(--cbm-blue);font-size:.85rem;">Modul Penilaian &amp; Assessment</strong>
                        <div class="mod-subtitle" style="font-size:.76rem;">Kelola seluruh riwayat penilaian, evaluasi kerja, dan sertifikasi grade di modul Assessment.</div>
                    </div>
                    <a href="{{ route('modules.assessment', ['search' => $nik]) }}" wire:navigate class="wf-btn wf-btn-xs wf-btn-primary" style="font-size:.78rem;padding:3px 10px;">
                        Buka di Modul Assessment &rarr;
                    </a>
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="em-asm-mod">Assessment Type</label>
                    <div class="cbm-select-wrap">
                        <select id="em-asm-mod" wire:model="asm_module" class="cbm-form-select">
                            <option value="assess_internal">Internal Assessment</option>
                            <option value="assess_hc">HC Assessment</option>
                        </select>
                    </div>
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="em-asm-per">Assessment Period *</label>
                    <input id="em-asm-per" type="text" wire:model="asm_period" class="cbm-form-input" placeholder="e.g. 2026-Q1 / 2026">
                    @error('asm_period') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="em-asm-score">Total Score (0–100) *</label>
                    <input id="em-asm-score" type="number" step="0.1" min="0" max="100" wire:model="asm_score" class="cbm-form-input" placeholder="85">
                    @error('asm_score') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="em-asm-grade">Grade *</label>
                    <div class="cbm-select-wrap">
                        <select id="em-asm-grade" wire:model="asm_grade" class="cbm-form-select">
                            @foreach(app(\App\Services\Master\MasterSettings::class)->options('assessment_grade') as $gCode => $gLabel)
                                <option value="{{ $gCode }}">{{ $gCode }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="em-asm-date">Assessment Date — Roster Sync</label>
                    <input id="em-asm-date" type="date" wire:model="asm_date" class="cbm-form-input">
                    @error('asm_date') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="em-asm-exp">Valid Until</label>
                    <input id="em-asm-exp" type="date" wire:model="asm_valid_until" class="cbm-form-input">
                    @error('asm_valid_until') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="em-asm-assessor">Assessor / Evaluator</label>
                    <input id="em-asm-assessor" type="text" wire:model="asm_assessor" class="cbm-form-input" placeholder="Evaluator name">
                </div>
                <div class="cbm-form-group" style="grid-column:1/-1;">
                    <label class="cbm-form-label" for="em-asm-notes">Evaluation / Recommendation Notes</label>
                    <input id="em-asm-notes" type="text" wire:model="asm_notes" class="cbm-form-input" placeholder="Optional assessment remarks">
                </div>
                @if(!empty($modalEmployeeAssessments))
                    <div style="grid-column:1/-1;margin-top:.25rem;">
                        <div style="font-size:.78rem;font-weight:700;margin-bottom:.35rem;">Recorded Assessment History ({{ count($modalEmployeeAssessments) }})</div>
                        <div style="display:flex;flex-direction:column;gap:.35rem;max-height:10rem;overflow-y:auto;">
                            @foreach($modalEmployeeAssessments as $aItem)
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;padding:.45rem .65rem;border:1px solid var(--cbm-input-border);border-radius:8px;font-size:.78rem;">
                                    <div>
                                        <strong>{{ $aItem['module_label'] }}</strong> · Period <strong>{{ $aItem['period'] }}</strong>
                                        <div class="mod-subtitle">
                                            Score: <strong>{{ $aItem['score'] }}</strong> (Grade <strong>{{ $aItem['grade'] }}</strong>) · Assessor: {{ $aItem['assessor'] }} · Valid Until: {{ $aItem['valid_until'] }}
                                        </div>
                                    </div>
                                    <span class="cbm-tier-badge {{ $aItem['meta']['badge_class'] }}">
                                        {{ $aItem['meta']['icon'] }} {{ $aItem['meta']['short_label'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </x-master.modal>

    {{-- Quick Schedule TR Modal (with Multi-Select 4-5+ Orang, Predictive Batch Matching, Time & Expiry) --}}
    @if($isQuickTrOpen)
        @php
            $qTrPreview = $this->quickTrConflictPreview();
            $qTrSelectedCount = count($quickTrSelectedNiks);
            $qTrSearchLower = mb_strtolower(trim($quickTrEmpSearch));
            $qTrFilteredCandidates = collect($quickTrCandidates)->filter(function ($cand) use ($qTrSearchLower) {
                if ($qTrSearchLower === '') {
                    return true;
                }
                return str_contains(mb_strtolower(($cand['name'] ?? '') . ' ' . ($cand['nik'] ?? '') . ' ' . ($cand['station'] ?? '')), $qTrSearchLower);
            })->values();
        @endphp
        <div class="wf-modal-backdrop" style="overscroll-behavior:contain;" x-data x-on:keydown.escape.window="$wire.closeQuickTr()" wire:click.self="closeQuickTr">
            <div class="wf-modal" style="max-width:50rem;overscroll-behavior:contain;" role="dialog" aria-modal="true" aria-labelledby="emp-quick-tr-title">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
                    <div>
                        <h3 id="emp-quick-tr-title" style="margin:0;font-size:1.05rem;font-weight:800;">Ajukan Training (TR — Bisa Pilih 4–5+ Orang)</h3>
                        <div class="mod-subtitle">
                            <strong>{{ $quickTrName }}</strong> · ID <code>{{ $quickTrNik }}</code> · Station <strong>{{ $quickTrStation }}</strong>
                        </div>
                    </div>
                    <button type="button" wire:click="closeQuickTr" class="wf-btn" aria-label="Close training modal">&times;</button>
                </div>

                <form wire:submit="submitQuickTr" style="display:flex;flex-direction:column;gap:.75rem;">
                    <div>
                        <label class="cbm-form-label" for="emp-qtr-course">1. Modul Training</label>
                        <select id="emp-qtr-course" wire:model.live="quickTrCourseId" class="cbm-form-select">
                            <option value="">-- Custom / General Training --</option>
                            @foreach($quickTrCourseOptions as $cOpt)
                                <option value="{{ $cOpt->id }}">{{ $cOpt->code ? "[{$cOpt->code}] " : '' }}{{ $cOpt->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div style="padding:.6rem .75rem;border-radius:10px;border:1px solid var(--cbm-input-border);background:var(--cbm-bg-subtle);">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:.4rem;">
                            <label class="cbm-form-label" style="margin:0;">
                                2. Peserta Training ({{ $qTrSelectedCount }} Orang Dipilih — Bisa 4–5+ Sekaligus) *
                            </label>
                            <div style="display:flex;gap:.35rem;flex-wrap:wrap;">
                                <button type="button" wire:click="selectTopQuickTrCandidates(5)" class="wf-btn wf-btn-xs wf-btn-primary">Pilih 5 Terdekat</button>
                                <button type="button" wire:click="selectTopQuickTrCandidates(4)" class="wf-btn wf-btn-xs">Pilih 4 Terdekat</button>
                                @if($qTrSelectedCount > 1)
                                    <button type="button" wire:click="clearQuickTrSelectedNiks" class="wf-btn wf-btn-xs">Reset (1 Orang)</button>
                                @endif
                            </div>
                        </div>

                        <input type="search" wire:model.live.debounce.200ms="quickTrEmpSearch" class="cbm-form-input" placeholder="Cari nama, NIK, atau station..." style="margin-bottom:.4rem;font-size:.79rem;padding:.32rem .6rem;">

                        <div style="max-height:10rem;overflow-y:auto;border:1px solid var(--cbm-input-border);border-radius:8px;background:var(--cbm-input-bg);padding:.25rem;">
                            @forelse($qTrFilteredCandidates as $cand)
                                @php $isChecked = in_array((string) $cand['nik'], $quickTrSelectedNiks, true); @endphp
                                <label style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;padding:.35rem .5rem;border-radius:6px;cursor:pointer;font-size:.78rem;background:{{ $isChecked ? 'rgba(58,78,251,.12)' : 'transparent' }};">
                                    <span style="display:flex;align-items:center;gap:.4rem;min-width:0;">
                                        <input type="checkbox" value="{{ $cand['nik'] }}" @checked($isChecked) wire:click="toggleQuickTrNik('{{ $cand['nik'] }}')">
                                        <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                            <strong>{{ $cand['name'] }}</strong>
                                            <span class="mod-subtitle">· {{ $cand['nik'] }} · {{ $cand['station'] }}</span>
                                        </span>
                                    </span>
                                    <span style="display:flex;align-items:center;gap:.4rem;flex-shrink:0;font-size:.72rem;">
                                        <span class="mod-subtitle">Exp: <strong>{{ $cand['expiry_label'] }}</strong></span>
                                        <span class="cbm-tier-badge {{ ($cand['days_left'] !== null && $cand['days_left'] < 0) ? 'exp-tier-expired' : (($cand['days_left'] !== null && $cand['days_left'] <= 90) ? 'exp-tier-attention' : 'exp-tier-safe') }}">
                                            Prediksi: {{ $cand['predicted_label'] }}
                                        </span>
                                    </span>
                                </label>
                            @empty
                                <div class="mod-subtitle" style="padding:.45rem;text-align:center;">Tidak ada kandidat yang cocok.</div>
                            @endforelse
                        </div>
                        @error('quickTrSelectedNiks') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>

                    @if(!empty($quickTrOpenSessions))
                        <div>
                            <label class="cbm-form-label">3. Cek Kuota Batch Tersedia</label>
                            <div style="display:flex;flex-direction:column;gap:.35rem;">
                                @foreach($quickTrOpenSessions as $qs)
                                    <label style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;padding:.45rem .65rem;border-radius:8px;border:1px solid {{ (int) $quickTrSessionId === (int) $qs['id'] ? '#5B7FFF' : 'var(--cbm-input-border)' }};background:{{ (int) $quickTrSessionId === (int) $qs['id'] ? 'rgba(58,78,251,.1)' : 'var(--cbm-input-bg)' }};cursor:pointer;font-size:.8rem;">
                                        <span style="display:flex;align-items:center;gap:.4rem;">
                                            <input type="radio" wire:model.live="quickTrSessionId" value="{{ $qs['id'] }}">
                                            <span>
                                                <strong>{{ $qs['session_code'] }}</strong> · {{ $qs['date_label'] }} ({{ $qs['host_station'] }})
                                                <div class="mod-subtitle">Kuota Tersedia: {{ $qs['remaining_seats'] }}/{{ $qs['capacity'] }} kursi</div>
                                            </span>
                                        </span>
                                        <span class="cbm-tier-badge {{ $qs['conflict_free'] ? 'exp-tier-safe' : ($qs['has_hard_block'] ? 'exp-tier-expired' : 'exp-tier-attention') }}">
                                            {{ $qs['conflict_free'] ? 'Kuota Aman' : ($qs['has_hard_block'] ? 'Bentrok Jadwal' : 'Kuota Station') }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(!empty($quickTrSuggestedWindows))
                        <div>
                            <label class="cbm-form-label">Rekomendasi Tanggal Kosong</label>
                            <div style="display:flex;flex-wrap:wrap;gap:.35rem;">
                                @foreach($quickTrSuggestedWindows as $win)
                                    <button type="button" wire:click="pickQuickTrWindow('{{ $win['start_date'] }}', '{{ $win['end_date'] }}')" class="wf-btn wf-btn-xs {{ ($quickTrStartDate === $win['start_date'] && $quickTrSessionId === null) ? 'wf-btn-primary' : '' }}">
                                        {{ $win['label'] }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:.65rem;">
                        <div>
                            <label class="cbm-form-label" for="emp-qtr-start">Tanggal Mulai *</label>
                            <input id="emp-qtr-start" type="date" wire:model.live="quickTrStartDate" class="cbm-form-input" required>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="emp-qtr-end">Tanggal Selesai *</label>
                            <input id="emp-qtr-end" type="date" wire:model.live="quickTrEndDate" class="cbm-form-input" required>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="emp-qtr-stime">Jam Mulai *</label>
                            <input id="emp-qtr-stime" type="time" wire:model="quickTrStartTime" class="cbm-form-input" required>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="emp-qtr-etime">Jam Selesai *</label>
                            <input id="emp-qtr-etime" type="time" wire:model="quickTrEndTime" class="cbm-form-input" required>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="emp-qtr-exp">Masa Expired Baru</label>
                            <input id="emp-qtr-exp" type="date" wire:model="quickTrExpiryDate" class="cbm-form-input">
                        </div>
                    </div>

                    @error('training_conflict')
                        <div style="padding:.55rem .75rem;border-radius:8px;border:1px solid #5B7FFF;background:rgba(58,78,251,.1);font-size:.8rem;">
                            <strong>Conflict Detected:</strong> {{ $message }}
                        </div>
                    @enderror

                    @if(!$qTrPreview['ok'] || !empty($qTrPreview['cohort_warnings']))
                        <div style="padding:.55rem .75rem;border-radius:8px;border:1px solid #5B7FFF;background:rgba(58,78,251,.08);font-size:.79rem;">
                            <strong>{{ $qTrPreview['has_hard_block'] ? 'Schedule Conflict' : 'Station Operational Quorum Alert' }}</strong>
                            @if(!empty($qTrPreview['summary_message']))
                                <div style="margin-top:.2rem;">{{ $qTrPreview['summary_message'] }}</div>
                            @endif
                            @if($qTrPreview['has_station_block'] && !$qTrPreview['has_hard_block'] && $canApproveTr)
                                <div style="margin-top:.45rem;">
                                    <label class="cbm-form-label" for="emp-qtr-override" style="font-size:.74rem;">Approver Override Reason</label>
                                    <input id="emp-qtr-override" type="text" wire:model="quickTrOverrideReason" class="cbm-form-input" placeholder="Alasan operasional jika melewati kuota station...">
                                </div>
                            @endif
                        </div>
                    @endif

                    <div style="display:grid;grid-template-columns:1.4fr 1fr;gap:.65rem;">
                        <div>
                            <label class="cbm-form-label" for="emp-qtr-title">Nama / Judul Training *</label>
                            <input id="emp-qtr-title" type="text" wire:model="quickTrTitle" class="cbm-form-input" required>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="emp-qtr-location">Lokasi</label>
                            <input id="emp-qtr-location" type="text" wire:model="quickTrLocation" class="cbm-form-input">
                        </div>
                    </div>

                    <div>
                        <label class="cbm-form-label" for="emp-qtr-notes">Catatan</label>
                        <textarea id="emp-qtr-notes" wire:model="quickTrNotes" rows="2" class="cbm-form-input" placeholder="Catatan pengajuan training..."></textarea>
                    </div>

                    <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;margin-top:.2rem;flex-wrap:wrap;">
                        <span class="mod-subtitle">Pengajuan masuk ke <strong>Pending Approval</strong> ({{ max(1, $qTrSelectedCount) }} peserta).</span>
                        <div style="display:flex;gap:.45rem;">
                            <button type="button" wire:click="closeQuickTr" class="wf-btn">Batal</button>
                            <button type="submit" class="wf-btn wf-btn-primary">Ajukan Training ({{ max(1, $qTrSelectedCount) }} Orang)</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Import Modal --}}
    @if($isImportOpen)
        <div class="wf-modal-backdrop" style="overscroll-behavior:contain;" x-data x-on:keydown.escape.window="$wire.closeImport()" wire:click.self="closeImport">
            <div class="wf-modal" style="max-width:34rem;overscroll-behavior:contain;" role="dialog" aria-modal="true" aria-labelledby="emp-import-modal-title">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.85rem;">
                    <div>
                        <h3 id="emp-import-modal-title" style="margin:0;font-size:1.08rem;font-weight:800;">Import Employee &amp; Document Excel</h3>
                        <p class="mod-subtitle" style="margin:.2rem 0 0;">Mendukung file Excel hasil Export Employee Database, data dokumen ID Card &amp; Pas Bandara, dan data Kontrak.</p>
                    </div>
                    <button type="button" wire:click="closeImport" class="wf-btn" aria-label="Close import modal">&times;</button>
                </div>
                <form wire:submit.prevent="importExcel" x-data="{ uploadError: '' }" x-on:livewire-upload-start="uploadError = ''" x-on:livewire-upload-error="uploadError = 'Gagal mengunggah file ke server. Periksa ukuran file atau koneksi lalu coba lagi.'" style="display:flex;flex-direction:column;gap:.9rem;">
                    <div class="cbm-form-group">
                        <label class="cbm-form-label" for="emp-file">Select Excel File .xlsx, .xls, .csv</label>
                        <input id="emp-file" type="file" wire:model="importFile" accept=".xlsx,.xls,.csv" class="cbm-form-input">
                        <div wire:loading wire:target="importFile" style="font-size:.75rem;color:var(--cbm-blue);margin-top:.35rem;">Uploading file...</div>
                        @if($importFile && method_exists($importFile, 'getClientOriginalName'))
                            <div style="font-size:.75rem;color:var(--cbm-status-success,#10b981);font-weight:700;margin-top:.35rem;">File siap diimport: {{ $importFile->getClientOriginalName() }}</div>
                        @endif
                        <div x-show="uploadError" x-text="uploadError" style="font-size:.75rem;color:#ef4444;margin-top:.35rem;display:none;"></div>
                        @error('importFile') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>

                    <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.82rem;">
                        <input type="checkbox" wire:model="updateExisting" style="width:1rem;height:1rem;">
                        <span><strong>Update existing employee profile when ID matches</strong> &mdash; preserves contract, PAS, and training history</span>
                    </label>

                    <div style="display:flex;justify-content:flex-end;gap:.55rem;">
                        <button type="button" wire:click="closeImport" class="wf-btn">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" class="wf-btn wf-btn-primary">
                            <span wire:loading.remove wire:target="importExcel">Start Import</span>
                            <span wire:loading wire:target="importExcel">Processing...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
