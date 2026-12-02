<div>
    @include('livewire.modules.workforce.partials.styles')
    <style>
        .doc-table-sticky { border-collapse: separate; border-spacing: 0; width: max-content; min-width: 100%; }
        .doc-table-sticky th,
        .doc-table-sticky td { box-sizing: border-box; white-space: nowrap; vertical-align: middle; }
        .doc-table-sticky th.sticky-col-1,
        .doc-table-sticky td.sticky-col-1 { min-width: 5.5rem; }
        .doc-table-sticky th.sticky-col-2,
        .doc-table-sticky td.sticky-col-2 { min-width: 11rem; }
        .doc-table-sticky .cbm-tier-badge { background: transparent; border-color: var(--cbm-divider); color: var(--cbm-text-muted); font-weight: 600; }
        .doc-table-sticky .cbm-tier-badge.exp-tier-expired,
        .doc-table-sticky .cbm-tier-badge.exp-tier-critical { color: #f87171; border-color: rgba(248,113,113,.45); }

        .emp-tabs { display:flex; flex-wrap:wrap; gap:.4rem; padding-bottom:.35rem; margin-bottom:.75rem; }
        .emp-tab { position:relative; flex:0 0 auto; border:1px solid var(--cbm-card-border); background:var(--cbm-input-bg); color:var(--cbm-text-muted); border-radius:999px; padding:.42rem .95rem; font-size:.8rem; font-weight:700; cursor:pointer; transition:all .18s ease; white-space:nowrap; }
        .emp-tab:hover { color:var(--cbm-text); border-color:var(--cbm-blue, #365CF5); }
        .emp-tab span { margin-left:.35rem; font-weight:800; background:rgba(218,217,251,.12); padding:2px 7px; border-radius:999px; font-size:.72rem; }
        .cbm-light .emp-tab span { background:#E5E8F4; color:#17161B; }
        .emp-tab.on { background:var(--cbm-lime, #D2FC59); color:#17161B; border-color:transparent; font-weight:800; box-shadow:0 4px 12px rgba(210,252,89,.22); }
        .cbm-light .emp-tab.on { background:#17161B; color:#FFFFFF; border-color:#17161B; box-shadow:0 4px 12px rgba(23,22,27,.14); }
        .emp-tab.on span { background:#17161B; color:#D2FC59; opacity:1; }
        .cbm-light .emp-tab.on span { background:#FFFFFF; color:#17161B; }
        .emp-tab[role="tab"][aria-selected="true"]::after { display:none; }

        /* Clean Minimalist Bento KPI Grid (FocusFlow Calibrated) */
        .emp-kpi-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%, 12rem),1fr)); gap:.8rem; margin-bottom:1.1rem; }
        .emp-kpi-card {
            position:relative;
            overflow:hidden;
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
            transition:transform .24s cubic-bezier(.22, 1, .36, 1), border-color .18s ease, box-shadow .24s ease, background .18s ease;
        }
        .emp-kpi-card:hover { transform:translateY(-2px); border-color:var(--cbm-blue, #365CF5); }
        .emp-kpi-card.active {
            background:linear-gradient(135deg, #355BF5 0%, #4C73FF 100%);
            border-color:rgba(114, 144, 255, .38);
            color:#FFFFFF;
            box-shadow:0 10px 26px -6px rgba(53, 91, 245, .36);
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

        .doc-action-group {
            display: inline-flex;
            gap: .28rem;
            align-items: center;
            justify-content: flex-end;
        }
        .doc-btn-edit {
            background: rgba(54,92,245,.08);
            color: var(--cbm-blue, #365CF5);
            border: 1px solid rgba(54,92,245,.25);
            font-size: .73rem;
            font-weight: 700;
            padding: .2rem .55rem;
            border-radius: .375rem;
            cursor: pointer;
            transition: all .15s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            line-height: 1.2;
        }
        .doc-btn-edit:hover {
            background: var(--cbm-blue, #365CF5);
            color: #FFFFFF;
            border-color: var(--cbm-blue, #365CF5);
        }
        .doc-btn-extend {
            background: var(--cbm-lavender-surface, #2E2D4D);
            color: var(--cbm-lavender-text, #DAD9FB);
            border: 1px solid var(--cbm-lavender-border, #423F73);
            font-size: .73rem;
            font-weight: 600;
            padding: .2rem .5rem;
            border-radius: .375rem;
            cursor: pointer;
            transition: all .15s ease;
            display: inline-flex;
            align-items: center;
            line-height: 1.2;
        }
        .doc-btn-extend:hover {
            background: var(--cbm-blue, #365CF5);
            color: #FFFFFF;
            border-color: var(--cbm-blue, #365CF5);
        }
        .doc-btn-del {
            background: transparent;
            color: #ef4444;
            border: 1px solid rgba(239,68,68,.25);
            font-size: .73rem;
            font-weight: 600;
            padding: .2rem .45rem;
            border-radius: .375rem;
            cursor: pointer;
            transition: all .15s ease;
            display: inline-flex;
            align-items: center;
            line-height: 1.2;
        }
        .doc-btn-del:hover {
            background: #ef4444;
            color: #FFFFFF;
            border-color: #ef4444;
        }


        .cbm-tier-badge { display:inline-flex; align-items:center; gap:.26rem; padding:.18rem .55rem; border-radius:999px; font-size:.72rem; font-weight:700; white-space:nowrap; border:1px solid transparent; }
        .exp-tier-expired { background:rgba(239,68,68,.16); color:#f87171; border-color:rgba(239,68,68,.35); }
        .exp-tier-critical { background:rgba(249,115,22,.16); color:#fb923c; border-color:rgba(249,115,22,.35); }
        .exp-tier-attention { background:rgba(245,158,11,.16); color:#fbbf24; border-color:rgba(245,158,11,.35); }
        .exp-tier-early { background:rgba(56,189,248,.16); color:#38bdf8; border-color:rgba(56,189,248,.35); }
        .exp-tier-safe { background:rgba(16,185,129,.15); color:#34d399; border-color:rgba(16,185,129,.3); }
        .exp-tier-missing, .exp-tier-none { background:rgba(148,163,184,.15); color:#94a3b8; border-color:rgba(148,163,184,.3); }
        .exp-row-expired, .exp-row-critical, .exp-row-attention, .exp-row-early { border-left:0; }
    </style>

    <x-master.page-header
        title="ID & Pas"
        subtitle="Airport Pass, ID Card, and Passport registry for active personnel · {{ number_format($summary['active_staff']) }} active staff"
        accent="blue"
        eyebrow="Development & GA"
    >
        <a href="{{ route('hr.employees') }}" wire:navigate class="wf-btn wf-btn-xs">Employee Database</a>
        <a href="{{ route('hr.employees', ['view' => 'quick_expiry']) }}" wire:navigate class="wf-btn wf-btn-xs">Expiry Quick Access</a>
        @if($canManage && $tab === 'pas')
            <button type="button" wire:click="openCreatePasModal" class="wf-btn wf-btn-primary">+ Add Airport Pass</button>
        @endif
    </x-master.page-header>

    <x-flash />

    {{-- Top 3-Domain Summary Cards (Image 2 Style) --}}
    <div class="emp-kpi-grid">
        <button type="button" wire:click="setTab('pas')" class="emp-kpi-card {{ $tab === 'pas' ? 'active' : '' }}">
            <div class="wf-kpi-t">Airport Pass</div>
            <div class="wf-kpi-v">
                {{ number_format($summary['pas_total']) }}
                @if($summary['pas_urgent'] > 0)
                    <span class="emp-kpi-exp">{{ number_format($summary['pas_urgent']) }} Exp</span>
                @endif
            </div>
            <div class="wf-kpi-s">
                <span>Due &le; 3 bln</span>
                <span class="emp-kpi-arrow">&rarr;</span>
            </div>
        </button>

        <button type="button" wire:click="setTab('id_card')" class="emp-kpi-card {{ $tab === 'id_card' ? 'active' : '' }}">
            <div class="wf-kpi-t">ID Card</div>
            <div class="wf-kpi-v">
                {{ number_format($summary['id_card_filled']) }}
                @if($summary['id_card_urgent'] > 0)
                    <span class="emp-kpi-exp">{{ number_format($summary['id_card_urgent']) }} Exp</span>
                @endif
            </div>
            <div class="wf-kpi-s">
                <span>{{ number_format($summary['id_card_missing']) }} belum diisi</span>
                <span class="emp-kpi-arrow">&rarr;</span>
            </div>
        </button>

        <button type="button" wire:click="setTab('passport')" class="emp-kpi-card {{ $tab === 'passport' ? 'active' : '' }}">
            <div class="wf-kpi-t">Passport</div>
            <div class="wf-kpi-v">
                {{ number_format($summary['passport_filled']) }}
                @if($summary['passport_urgent'] > 0)
                    <span class="emp-kpi-exp">{{ number_format($summary['passport_urgent']) }} Exp</span>
                @endif
            </div>
            <div class="wf-kpi-s">
                <span>Due &le; 6 bln</span>
                <span class="emp-kpi-arrow">&rarr;</span>
            </div>
        </button>
    </div>

    {{-- 3 Navigation Tabs (Image 2 Style) --}}
    <div class="emp-tabs">
        <button type="button" wire:click="setTab('pas')" class="emp-tab {{ $tab === 'pas' ? 'on' : '' }}">
            Airport Pass <span>{{ number_format($summary['pas_total']) }}</span>
        </button>
        <button type="button" wire:click="setTab('id_card')" class="emp-tab {{ $tab === 'id_card' ? 'on' : '' }}">
            ID Card <span>{{ number_format($summary['id_card_filled']) }}/{{ number_format($summary['active_staff']) }}</span>
        </button>
        <button type="button" wire:click="setTab('passport')" class="emp-tab {{ $tab === 'passport' ? 'on' : '' }}">
            Passport <span>{{ number_format($summary['passport_filled']) }}</span>
        </button>
    </div>

    @php
        $docFilterCount = collect([
            $companyFilter !== '',
            $divisionFilter !== '',
            $stationFilter !== '',
            $urgencyFilter !== '',
        ])->filter()->count();
        $docHasAnyFilter = $search !== '' || $docFilterCount > 0;
    @endphp
    <div class="mod-card mod-card-accent-blue mcard-host" x-data="{ filterSheetOpen: false }" @keydown.escape.window="filterSheetOpen = false">
        {{-- Single Clean Filter Toolbar --}}
        <div class="mod-toolbar mcard-toolbar-wrap" style="flex-wrap:wrap;gap:.55rem;">
            <div class="mod-filters mcard-filters-wrap" style="flex-wrap:wrap;gap:.45rem;flex:1 1 60%;">
                <div class="mcard-search-row">
                    <div class="mod-field mod-field-search" style="min-width:14rem;flex:1 1 auto;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                        <input wire:model.live.debounce.300ms="search" class="mod-search-input" type="search" placeholder="Cari ID, Nama, Station, No. Dokumen..." aria-label="Search documents">
                    </div>
                    <x-mobile.filter-trigger :count="$docFilterCount" />
                </div>

                <x-mobile.filter-sheet title="Filter Dokumen ID & Pas" :count="$docFilterCount" reset-action="resetFilters" :has-reset="$docHasAnyFilter">
                    <div class="mcard-sheet-field">
                        <span class="mcard-sheet-label">Perusahaan</span>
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
                                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endif

                    <div class="mcard-sheet-field">
                        <span class="mcard-sheet-label">Station (STA)</span>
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
                        <span class="mcard-sheet-label">Status Dokumen</span>
                        <div class="cbm-select-wrap">
                            <select wire:model.live="urgencyFilter" class="cbm-form-select" aria-label="Filter document status">
                                <option value="">All Statuses</option>
                                <option value="urgent">Urgent &amp; Expired</option>
                                <option value="expired">Expired</option>
                                <option value="expiring">Expiring Soon</option>
                                <option value="missing">Data Missing</option>
                                <option value="safe">Valid / Safe</option>
                            </select>
                        </div>
                    </div>
                </x-mobile.filter-sheet>

                @if($docHasAnyFilter)
                    <button type="button" wire:click="resetFilters" class="wf-btn wf-btn-xs mcard-desktop-reset">Reset</button>
                @endif
            </div>

            <div class="mod-meta mcard-meta-row" style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                <button type="button" wire:click="downloadTemplate" class="wf-btn wf-btn-xs">ID Card &amp; PAS Template</button>
                @if($canManage)
                    <button type="button" wire:click="openImport" class="wf-btn wf-btn-xs wf-btn-primary">Import Excel</button>
                @endif
                <button type="button" wire:click="exportExcel" class="wf-btn wf-btn-xs" style="border-color:rgba(58,78,251,.3);color:#3A4EFB;background:rgba(58,78,251,.04);font-weight:600;">Export Excel</button>
                <span class="mod-record-count" style="font-size:.78rem;color:var(--cbm-text-muted);">{{ number_format($rows->total()) }} records</span>
            </div>
        </div>

        <div class="mod-table-wrap cbm-table-scroll mcard-desktop-table" tabindex="0" role="region" aria-label="ID and Pas registry table">
            <table class="mod-table mod-table-nosticky doc-table-sticky" style="font-size:.82rem;">
                <caption class="visually-hidden">ID &amp; Pas records with sticky identity columns</caption>
                <thead>
                    <tr>
                        <th scope="col" class="sticky-col-1">ID</th>
                        <th scope="col" class="sticky-col-2">NAME</th>
                        <th scope="col">COMPANY</th>
                        <th scope="col">DIVISION</th>
                        <th scope="col">STATION</th>
                        <th scope="col">POSITION</th>
                        @if($tab === 'pas')
                            <th scope="col">PAS NO.</th>
                            <th scope="col">AREA CODES</th>
                            <th scope="col">PAS TYPE</th>
                            <th scope="col">VALID UNTIL</th>
                        @elseif($tab === 'id_card')
                            <th scope="col">ID CARD NO.</th>
                            <th scope="col">ID CARD EXPIRY</th>
                        @else
                            <th scope="col">PASSPORT NO.</th>
                            <th scope="col">PASSPORT EXPIRY</th>
                        @endif
                        <th scope="col">STATUS</th>
                        @if($canManage)
                            <th scope="col" style="text-align:right;">ACTIONS</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $idx => $r)
                        <tr wire:key="doc-{{ $tab }}-{{ $r['record_id'] ?? $r['employee_id'] ?? $idx }}" class="{{ $r['meta']['row_class'] }}">
                            <td class="sticky-col-1"><code>{{ $r['nik'] }}</code></td>
                            <td class="sticky-col-2">
                                <div style="font-weight:700;">{{ $r['name'] }}</div>
                            </td>
                            <td>
                                @if($r['company'] !== '')
                                    <span class="cbm-tier-badge {{ $r['company'] === 'AAS' ? 'exp-tier-early' : 'exp-tier-safe' }}">{{ $r['company'] }}</span>
                                @else
                                    <span class="mod-subtitle">-</span>
                                @endif
                            </td>
                            <td>{{ $r['division_name'] }}</td>
                            <td><strong>{{ $r['station'] }}</strong></td>
                            <td class="mod-subtitle">{{ $r['position'] }}</td>
                            @if($tab === 'pas')
                                <td><strong>{{ $r['doc_no'] }}</strong></td>
                                <td><code>{{ $r['codes'] }}</code></td>
                                <td>{{ $r['pas_type'] }}</td>
                                <td>
                                    <div style="display:inline-flex;align-items:center;gap:.35rem;white-space:nowrap;">
                                        <span style="font-weight:700;">{{ $r['expiry_label'] }}</span>
                                        @if($r['meta']['days_text'] && $r['expiry_label'] !== '-')
                                            <span class="mod-subtitle" style="font-size:.72rem;">({{ $r['meta']['days_text'] }})</span>
                                        @endif
                                    </div>
                                </td>
                            @else
                                <td><strong>{{ $r['doc_no'] }}</strong></td>
                                <td>
                                    <div style="display:inline-flex;align-items:center;gap:.35rem;white-space:nowrap;">
                                        <span style="font-weight:700;">{{ $r['expiry_label'] }}</span>
                                        @if($r['meta']['days_text'] && $r['expiry_label'] !== '-')
                                            <span class="mod-subtitle" style="font-size:.72rem;">({{ $r['meta']['days_text'] }})</span>
                                        @endif
                                    </div>
                                </td>
                            @endif
                            <td>
                                <span class="cbm-tier-badge {{ $r['meta']['badge_class'] }}">
                                    {{ $r['meta']['icon'] }} {{ $r['meta']['short_label'] }}
                                </span>
                            </td>
                            @if($canManage)
                                <td style="text-align:right;white-space:nowrap;">
                                    <div class="doc-action-group">
                                        @if($tab === 'pas')
                                            <button type="button" wire:click="quickExtendPas({{ $r['record_id'] }}, 12)" class="doc-btn-extend" title="Perpanjang 1 Tahun">+1 Yr</button>
                                            <button type="button" wire:click="openEditPasModal({{ $r['record_id'] }})" class="doc-btn-edit">Edit</button>
                                            <button type="button" wire:click="deletePasRecord({{ $r['record_id'] }})" wire:confirm="Remove Airport Pass for {{ $r['name'] }}?" class="doc-btn-del" title="Hapus Pass">Del</button>
                                        @else
                                            <button type="button" wire:click="quickExtendEmployeeDoc({{ $r['employee_id'] }}, '{{ $tab }}', 12)" class="doc-btn-extend" title="Perpanjang 1 Tahun">+1 Yr</button>
                                            <button type="button" wire:click="openEditEmployeeDocModal({{ $r['employee_id'] }}, '{{ $tab }}')" class="doc-btn-edit">Edit</button>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($tab === 'pas' ? 11 : 9) + ($canManage ? 1 : 0) }}" style="text-align:center;padding:1.5rem;" class="mod-subtitle">
                                No matching document records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Expandable Card Grid: ID & Pas --}}
        <div class="mcard-mobile-list" aria-label="Daftar kartu dokumen ID dan Pas">
            @forelse($rows as $idx => $r)
                @php
                    $docTone = str_contains((string) $r['meta']['badge_class'], 'expired') || str_contains((string) $r['meta']['badge_class'], 'critical')
                        ? 'danger'
                        : (str_contains((string) $r['meta']['badge_class'], 'attention') ? 'warn' : (str_contains((string) $r['meta']['badge_class'], 'early') ? 'info' : 'ok'));
                    $docNoLabel = $tab === 'pas' ? 'No. PAS' : ($tab === 'id_card' ? 'No. ID Card' : 'No. Passport');
                @endphp
                <x-mobile.card wire:key="mcard-doc-{{ $tab }}-{{ $r['record_id'] ?? $r['employee_id'] ?? $idx }}" :tone="$docTone">
                    <x-slot:eyebrow>
                        <code>{{ $r['nik'] }}</code>
                        <span class="mcard-chip">{{ $r['station'] }}</span>
                        @if($r['company'] !== '')
                            <span class="cbm-tier-badge {{ $r['company'] === 'AAS' ? 'exp-tier-early' : 'exp-tier-safe' }}" style="font-size:.66rem;padding:.08rem .42rem;">{{ $r['company'] }}</span>
                        @endif
                    </x-slot:eyebrow>
                    <x-slot:title>{{ $r['name'] }}</x-slot:title>
                    <x-slot:subtitle>{{ $r['division_name'] }} · {{ $r['position'] }}</x-slot:subtitle>
                    <x-slot:badge>
                        <span class="cbm-tier-badge {{ $r['meta']['badge_class'] }}">
                            {{ $r['meta']['icon'] }} {{ $r['meta']['short_label'] }}
                        </span>
                    </x-slot:badge>
                    <x-slot:summary>
                        <div class="mcard-stat">
                            <span class="mcard-stat-k">{{ $docNoLabel }}</span>
                            <span class="mcard-stat-v">{{ $r['doc_no'] }}</span>
                        </div>
                        <div class="mcard-stat">
                            <span class="mcard-stat-k">Berlaku s/d</span>
                            <span class="mcard-stat-v">{{ $r['expiry_label'] }}</span>
                        </div>
                    </x-slot:summary>

                    <div class="mcard-dl">
                        <div class="mcard-kv">
                            <span class="mcard-k">Divisi</span>
                            <span class="mcard-v">{{ $r['division_name'] }}</span>
                        </div>
                        <div class="mcard-kv">
                            <span class="mcard-k">Jabatan</span>
                            <span class="mcard-v">{{ $r['position'] }}</span>
                        </div>
                        <div class="mcard-kv">
                            <span class="mcard-k">{{ $docNoLabel }}</span>
                            <span class="mcard-v">{{ $r['doc_no'] }}</span>
                        </div>
                        <div class="mcard-kv">
                            <span class="mcard-k">Masa Berlaku</span>
                            <span class="mcard-v">
                                {{ $r['expiry_label'] }}
                                @if($r['meta']['days_text'] && $r['expiry_label'] !== '-')
                                    <span class="mod-subtitle">({{ $r['meta']['days_text'] }})</span>
                                @endif
                            </span>
                        </div>
                        @if($tab === 'pas')
                            <div class="mcard-kv">
                                <span class="mcard-k">Area Codes</span>
                                <span class="mcard-v"><code>{{ $r['codes'] }}</code></span>
                            </div>
                            <div class="mcard-kv">
                                <span class="mcard-k">PAS Type</span>
                                <span class="mcard-v">{{ $r['pas_type'] }}</span>
                            </div>
                        @endif
                    </div>

                    @if($canManage)
                        <x-slot:actions>
                            @if($tab === 'pas')
                                <button type="button" wire:click="quickExtendPas({{ $r['record_id'] }}, 12)" class="doc-btn-extend">+1 Yr</button>
                                <button type="button" wire:click="openEditPasModal({{ $r['record_id'] }})" class="doc-btn-edit">Edit</button>
                                <button type="button" wire:click="deletePasRecord({{ $r['record_id'] }})" wire:confirm="Remove Airport Pass for {{ $r['name'] }}?" class="doc-btn-del">Hapus</button>
                            @else
                                <button type="button" wire:click="quickExtendEmployeeDoc({{ $r['employee_id'] }}, '{{ $tab }}', 12)" class="doc-btn-extend">+1 Yr</button>
                                <button type="button" wire:click="openEditEmployeeDocModal({{ $r['employee_id'] }}, '{{ $tab }}')" class="doc-btn-edit">Edit</button>
                            @endif
                        </x-slot:actions>
                    @endif
                </x-mobile.card>
            @empty
                <div class="mcard-empty">Tidak ada dokumen yang sesuai filter saat ini.</div>
            @endforelse
        </div>

        <div style="padding:.65rem 1rem;border-top:1px solid var(--cbm-border-subtle);font-size:.78rem;color:var(--cbm-text-muted);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
            <span>Menampilkan {{ $rows->firstItem() ?? 0 }}–{{ $rows->lastItem() ?? 0 }} dari {{ number_format($rows->total()) }} data</span>
            @if($rows->hasPages())
                <div class="mod-pagination" style="padding:0;border:0;">{{ $rows->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Airport Pass Create / Edit Modal --}}
    <x-master.modal
        :show="$isPasModalOpen"
        :title="$pasRecordId ? 'Edit Airport Pass' : 'Add Airport Pass'"
        subtitle="Synchronized with Employee Database by ID"
        close="closePasModal"
        submit="savePasRecord"
        max-width="38rem"
        :submit-label="$pasRecordId ? 'Save Changes' : 'Create Pass'"
    >
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(13rem,1fr));gap:.75rem 1rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="doc-pas-nik">ID</label>
                <input id="doc-pas-nik" type="text" wire:model.live.debounce.300ms="pasNik" class="cbm-form-input" maxlength="50" autocomplete="off">
                @error('pasNik') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="doc-pas-holder">Employee Name *</label>
                <input id="doc-pas-holder" type="text" wire:model="pasHolder" class="cbm-form-input" maxlength="255" required>
                @error('pasHolder') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="doc-pas-div">Division</label>
                <div class="cbm-select-wrap">
                    <select id="doc-pas-div" wire:model="pasDivisionId" class="cbm-form-select" @disabled(! $seesAll)>
                        <option value="">Select division</option>
                        @foreach($divisions as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                    </select>
                </div>
                @error('pasDivisionId') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="doc-pas-airport">Airport / Station *</label>
                <input id="doc-pas-airport" type="text" wire:model="pasAirport" class="cbm-form-input" maxlength="12" placeholder="CGK" required>
                @error('pasAirport') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="doc-pas-no">PAS No.</label>
                <input id="doc-pas-no" type="text" wire:model="pasNo" class="cbm-form-input" maxlength="50">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="doc-pas-codes">Area Access Codes</label>
                <input id="doc-pas-codes" type="text" wire:model="pasCodes" class="cbm-form-input" maxlength="50" placeholder="AD, P / PU">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="doc-pas-type">Pass Type</label>
                <div class="cbm-select-wrap">
                    <select id="doc-pas-type" wire:model="pasType" class="cbm-form-select">
                        <option value="Tetap">Permanent</option>
                        <option value="Sementara">Temporary</option>
                    </select>
                </div>
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="doc-pas-due">Valid Until *</label>
                <input id="doc-pas-due" type="date" wire:model="pasValidUntil" class="cbm-form-input" required>
                @error('pasValidUntil') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group" style="grid-column:1/-1;">
                <label class="cbm-form-label" for="doc-pas-notes">Notes</label>
                <textarea id="doc-pas-notes" wire:model="pasNotes" class="cbm-form-input" rows="2" maxlength="1000"></textarea>
            </div>
        </div>
    </x-master.modal>

    {{-- ID Card / Passport Edit Modal --}}
    <x-master.modal
        :show="$isEmpDocModalOpen"
        :title="$docMode === 'passport' ? 'Update Passport' : 'Update ID Card'"
        :subtitle="$docEmpNik . ' · ' . $docEmpName"
        close="closeEmpDocModal"
        submit="saveEmployeeDocModal"
        max-width="32rem"
        submit-label="Save Document"
    >
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem 1rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="doc-emp-num">{{ $docMode === 'passport' ? 'Passport Number' : 'ID Card Number' }}</label>
                <input id="doc-emp-num" type="text" wire:model="docNumber" class="cbm-form-input" maxlength="50" autocomplete="off">
                @error('docNumber') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="doc-emp-exp">{{ $docMode === 'passport' ? 'Passport Expiry' : 'ID Card Expiry' }}</label>
                <input id="doc-emp-exp" type="date" wire:model="docExpiry" class="cbm-form-input">
                @error('docExpiry') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </x-master.modal>

    {{-- Bulk Document Import Modal --}}
    @if($isImportOpen)
        <div class="wf-modal-backdrop" style="overscroll-behavior:contain;" x-data x-on:keydown.escape.window="$wire.closeImport()" wire:click.self="closeImport">
            <div class="wf-modal" style="max-width:34rem;overscroll-behavior:contain;" role="dialog" aria-modal="true" aria-labelledby="doc-import-title">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.85rem;">
                    <div>
                        <h3 id="doc-import-title" style="margin:0;font-size:1.05rem;font-weight:800;">Import Document Excel</h3>
                        <p class="mod-subtitle" style="margin:.2rem 0 0;">Supports ID Card &amp; PAS Template and Airport Pass response sheets.</p>
                    </div>
                    <button type="button" wire:click="closeImport" class="wf-btn" aria-label="Close import modal">&times;</button>
                </div>
                <form wire:submit.prevent="importExcel" style="display:flex;flex-direction:column;gap:.9rem;">
                    <div class="cbm-form-group">
                        <label class="cbm-form-label" for="doc-file">Select Excel File (.xlsx, .xls, .csv)</label>
                        <input id="doc-file" type="file" wire:model="importFile" accept=".xlsx,.xls,.csv" class="cbm-form-input">
                        <div wire:loading wire:target="importFile" style="font-size:.75rem;color:#38bdf8;margin-top:.35rem;">Uploading file...</div>
                        @error('importFile') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                    <div style="display:flex;justify-content:flex-end;gap:.55rem;">
                        <button type="button" wire:click="closeImport" class="wf-btn">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" class="wf-btn wf-btn-primary">Start Import</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
