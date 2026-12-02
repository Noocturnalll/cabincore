<div class="cbm-page-container">
    {{-- Top Navigation Sub-Tabs --}}
    <div style="display: flex; gap: 0.5rem; margin-bottom: 1.25rem; border-bottom: 1px solid var(--cbm-card-border); padding-bottom: 0.75rem; flex-wrap: wrap;">
        <a href="{{ route('modules.inspection.pn-master') }}" wire:navigate style="padding: 0.5rem 1rem; border-radius: 0.5rem; font-size: 0.85rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.45rem; background: var(--cbm-primary, #2563eb); color: #fff;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="M6 6h10"/><path d="M6 10h10"/></svg>
            P/N Master Catalog (AMM / CMM / IPC)
        </a>
        <a href="{{ route('modules.inspection.pn-investigate') }}" wire:navigate style="padding: 0.5rem 1rem; border-radius: 0.5rem; font-size: 0.85rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.45rem; background: var(--cbm-card-bg, #fff); color: var(--cbm-text, #1e293b); border: 1px solid var(--cbm-card-border, #e2e8f0);">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            P/N Investigation Tickets
        </a>
        <a href="{{ route('manual.index') }}" wire:navigate style="padding: 0.5rem 1rem; border-radius: 0.5rem; font-size: 0.85rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.45rem; background: var(--cbm-card-bg, #fff); color: var(--cbm-text, #1e293b); border: 1px solid var(--cbm-card-border, #e2e8f0);">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            Manual Reference Docs
        </a>
    </div>

    {{-- Header --}}
    <div class="mod-header" style="margin-bottom: 1.25rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-blue">
                Inspection &bull; Aircraft Technical Parts Catalog
            </span>
            <h1 class="mod-title" style="margin-top: 0.25rem;">P/N Master Catalog</h1>
            <p class="mod-subtitle">
                Pencarian master part number resmi mengacu pada standard <strong>AMM</strong> (Aircraft Maintenance Manual), <strong>CMM</strong> (Component Maintenance Manual), dan <strong>IPC</strong> (Illustrated Parts Catalog) untuk seluruh operator (AOC) &amp; tipe pesawat.
            </p>
        </div>
        <div class="mod-actions" style="display:flex; gap:0.5rem; align-items:center; flex-wrap:wrap;">
            <button type="button"
                    wire:click="openImportModal"
                    class="mod-btn-outline"
                    style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight:700;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                Import Data P/N
            </button>
            <button type="button"
                    wire:click="exportCsv"
                    class="mod-btn-outline"
                    style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight:700;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Export CSV
            </button>
            <button type="button"
                    wire:click="openCreateModal"
                    class="mod-btn-primary"
                    style="background: #2563eb; border-color: #1d4ed8; display: inline-flex; align-items: center; gap: 0.4rem; font-weight:700;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width: 1.1rem; height: 1.1rem;">
                    <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" />
                </svg>
                + Tambah P/N Baru
            </button>
        </div>
    </div>

    @if(session()->has('message'))
    <div style="margin-bottom:1.25rem; padding:0.85rem 1.25rem; border-radius:0.75rem; background:rgba(16,185,129,0.12); border:1px solid rgba(16,185,129,0.3); color:#10b981; font-weight:700; font-size:0.85rem; display:flex; align-items:center; justify-content:space-between;">
        <span>{{ session('message') }}</span>
        <button type="button" onclick="this.parentElement.remove()" style="background:transparent; border:none; color:inherit; cursor:pointer; font-size:1.1rem;">&times;</button>
    </div>
    @endif

    {{-- Stats Cards --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
        <div class="cbm-card" style="padding: 1.15rem; border-radius: 0.75rem; border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg);">
            <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-text-muted);">Total Master P/N</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.25rem;">{{ $stats['total'] }}</div>
            <div style="font-size: 0.75rem; color: var(--cbm-text-muted); margin-top: 0.35rem;">Katalog Terverifikasi AMM/CMM/IPC</div>
        </div>
        <div class="cbm-card cbm-stat-card-blue" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">Passenger Seats</div>
            <div class="stat-value">{{ $stats['seats'] }}</div>
            <div class="stat-sub">B737, A320, A330, ATR72</div>
        </div>
        <div class="cbm-card cbm-stat-card-amber" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">Lavatory Modules</div>
            <div class="stat-value">{{ $stats['lavatories'] }}</div>
            <div class="stat-sub">Collins, Monogram, Safran</div>
        </div>
        <div class="cbm-card cbm-stat-card-green" style="padding: 1.15rem; border-radius: 0.75rem;">
            <div class="stat-label">Galleys &amp; Monuments</div>
            <div class="stat-value">{{ $stats['galleys'] }}</div>
            <div class="stat-sub">Driessen / Zodiac / AIM</div>
        </div>
        <div class="cbm-card" style="padding: 1.15rem; border-radius: 0.75rem; border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg);">
            <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-text-muted);">Lighting &amp; Emergency</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.25rem;">{{ $stats['lighting'] + $stats['emergency'] }}</div>
            <div style="font-size: 0.75rem; color: var(--cbm-text-muted); margin-top: 0.35rem;">ATA 33, 25, 35 Units</div>
        </div>
    </div>

    {{-- Main Search and Table Card --}}
    <div class="mod-card mod-card-accent-blue">
        {{-- Toolbar / Filters --}}
        <div class="mod-toolbar" style="padding: 1rem 1.25rem; border-bottom: 1px solid var(--cbm-card-border); display: flex; flex-direction: column; gap: 0.85rem;">
            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center; justify-content: space-between;">
                {{-- Live Search Input --}}
                <div style="flex: 1; min-width: 320px; position: relative;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); color: var(--cbm-text-muted);"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="text"
                           wire:model.live.debounce.350ms="search"
                           placeholder="Cari Part Number (P/N), Deskripsi, IPC Ref, CMM, AMM, Vendor, atau Effectivity..."
                           class="cbm-input-control"
                           style="padding-left: 2.5rem; font-size: 0.95rem; font-weight: 600; width: 100%;">
                </div>

                {{-- Fast Action / Reset --}}
                <div style="display: flex; gap: 0.5rem; align-items: center;">
                    @if($search || $aocFilter || $acTypeFilter || $categoryFilter || $catalogFilter)
                    <button type="button" wire:click="resetFilters" class="mod-btn-outline" style="font-size: 0.8rem; padding: 0.4rem 0.75rem; color: #ef4444; border-color: rgba(239, 68, 68, 0.4);">
                        Reset Filter
                    </button>
                    @endif
                    <div style="font-size: 0.85rem; color: var(--cbm-text-muted); font-weight: 600;">
                        Total Ditemukan: <strong style="color: var(--cbm-text);">{{ $records->total() }}</strong> P/N
                    </div>
                </div>
            </div>

            {{-- Multi-Filter Row --}}
            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; align-items: center;">
                <span style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--cbm-text-muted); letter-spacing: 0.05em;">Filter Effectivity:</span>

                {{-- AOC Filter --}}
                <select wire:model.live="aocFilter" class="cbm-select-control" style="font-size: 0.825rem; max-width: 180px;">
                    <option value="">Semua Operator (AOC)</option>
                    @foreach($aocOptions as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </select>

                {{-- Aircraft Type Filter --}}
                <select wire:model.live="acTypeFilter" class="cbm-select-control" style="font-size: 0.825rem; max-width: 200px;">
                    <option value="">Semua Tipe Pesawat</option>
                    @foreach($acTypeOptions as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </select>

                {{-- Category Filter --}}
                <select wire:model.live="categoryFilter" class="cbm-select-control" style="font-size: 0.825rem; max-width: 220px;">
                    <option value="">Semua Kategori</option>
                    @foreach($categoryOptions as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </select>

                {{-- Catalog Source Filter --}}
                <select wire:model.live="catalogFilter" class="cbm-select-control" style="font-size: 0.825rem; max-width: 170px;">
                    <option value="">Semua Sumber Manual</option>
                    @foreach(app(\App\Services\Master\MasterSettings::class)->options('manual_doc_type') as $docCode => $docLabel)
                        <option value="{{ $docCode }}">{{ $docLabel }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- If Search Yields Zero Results (Not Avail State Banner) --}}
        @if($records->total() === 0 && trim($search) !== '')
        <div style="padding: 2.5rem 1.5rem; text-align: center; background: rgba(239, 68, 68, 0.04); border-bottom: 1px solid rgba(239, 68, 68, 0.2);">
            <div style="display: inline-flex; align-items: center; justify-content: center; width: 3.5rem; height: 3.5rem; border-radius: 50%; background: rgba(239, 68, 68, 0.12); color: #ef4444; margin-bottom: 1rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            </div>
            <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--cbm-text); margin-bottom: 0.35rem;">
                Part Number &ldquo;<span style="color: #ef4444; font-family: monospace;">{{ $search }}</span>&rdquo; Tidak Tersedia di Database Master
            </h3>
            <p style="max-width: 650px; margin: 0 auto 1.25rem auto; font-size: 0.875rem; color: var(--cbm-text-muted); line-height: 1.5;">
                Setiap operator (AOC) atau OEM catalog memiliki nomor part number yang berbeda-beda. Part number ini belum terdata di referensi resmi <strong>AMM / CMM / IPC Master</strong> saat ini.
            </p>
            <div style="display: flex; gap: 0.75rem; justify-content: center; align-items: center; flex-wrap: wrap;">
                <a href="{{ route('modules.inspection.pn-investigate', ['prefill_pn' => $search, 'prefill_desc' => 'P/N ' . $search . ' tidak ditemukan di Master Catalog. Mohon verifikasi IPC / CMM untuk part ini.']) }}"
                   wire:navigate
                   class="mod-btn-primary"
                   style="background: #dc2626; border-color: #b91c1c; display: inline-flex; align-items: center; gap: 0.45rem; font-weight: 700; text-decoration: none;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    Ajukan Investigasi Tiket P/N
                </a>
                <button type="button"
                        wire:click="openCreateModal"
                        class="mod-btn-outline"
                        style="display: inline-flex; align-items: center; gap: 0.45rem; font-weight: 700;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                    Daftarkan ke Master Catalog
                </button>
            </div>
        </div>
        @endif

        {{-- Table --}}
        <div class="mod-table-wrap">
            <table class="mod-table capacity-table">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">NO</th>
                        <th style="min-width: 170px;">P/N (PART NUMBER)</th>
                        <th style="min-width: 240px;">DESCRIPTION</th>
                        <th style="min-width: 190px;">EFFECTIVITY (AOC &amp; TYPE)</th>
                        <th style="min-width: 210px;">MANUAL REFERENCE (AMM / CMM / IPC)</th>
                        <th style="min-width: 150px;">ALTERNATE P/N</th>
                        <th style="min-width: 120px; text-align: center;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $index => $row)
                    <tr style="cursor: pointer;" wire:click="openDetail({{ $row->id }})">
                        {{-- No --}}
                        <td style="text-align: center; font-weight: 700; color: var(--cbm-text-muted); font-size: 0.8rem;">
                            {{ $records->firstItem() + $index }}
                        </td>

                        {{-- P/N --}}
                        <td>
                            <div style="display: flex; align-items: center; gap: 0.45rem;">
                                <span style="font-family: monospace; font-weight: 800; font-size: 0.95rem; color: var(--cbm-primary, #2563eb); letter-spacing: 0.03em;">
                                    {{ $row->part_number }}
                                </span>
                                <button type="button"
                                        onclick="event.stopPropagation(); navigator.clipboard.writeText('{{ $row->part_number }}'); alert('P/N {{ $row->part_number }} disalin ke clipboard!');"
                                        title="Salin Part Number"
                                        style="background: transparent; border: none; padding: 2px; color: var(--cbm-text-muted); cursor: pointer; border-radius: 4px;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                                </button>
                            </div>
                            @if($row->drawing_no)
                            <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 2px;">
                                Drw: <span style="font-family: monospace;">{{ $row->drawing_no }}</span>
                            </div>
                            @endif
                        </td>

                        {{-- Description --}}
                        <td>
                            <div style="font-weight: 700; color: var(--cbm-text); font-size: 0.875rem;">
                                {{ $row->description }}
                            </div>
                            <div style="display: flex; gap: 0.35rem; align-items: center; margin-top: 4px; flex-wrap: wrap;">
                                @if($row->category)
                                <span style="font-size: 0.68rem; font-weight: 700; padding: 0.15rem 0.45rem; border-radius: 4px; background: rgba(59, 130, 246, 0.1); color: #2563eb; text-transform: uppercase;">
                                    {{ $row->category }}
                                </span>
                                @endif
                                @if($row->ata_chapter)
                                <span style="font-size: 0.68rem; font-weight: 700; padding: 0.15rem 0.45rem; border-radius: 4px; background: rgba(100, 116, 139, 0.12); color: var(--cbm-text-muted);">
                                    ATA {{ $row->ata_chapter }}
                                </span>
                                @endif
                                @if($row->vendor_name)
                                <span style="font-size: 0.68rem; color: var(--cbm-text-muted);">
                                    Vendor: <strong>{{ $row->vendor_name }}</strong>
                                </span>
                                @endif
                            </div>
                        </td>

                        {{-- Effectivity --}}
                        <td>
                            <div style="display: flex; flex-direction: column; gap: 3px;">
                                <div style="display: flex; gap: 0.3rem; flex-wrap: wrap; align-items: center;">
                                    @php
                                        $aocs = explode(',', (string)$row->effectivity_aoc);
                                    @endphp
                                    @foreach($aocs as $aocItem)
                                        @php $aocItem = trim($aocItem); @endphp
                                        @if($aocItem)
                                        <span style="font-size: 0.7rem; font-weight: 800; padding: 0.1rem 0.4rem; border-radius: 4px;
                                            @if($aocItem === 'JT') background: rgba(220, 38, 38, 0.12); color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.25);
                                            @elseif($aocItem === 'ID') background: rgba(147, 51, 234, 0.12); color: #9333ea; border: 1px solid rgba(147, 51, 234, 0.25);
                                            @elseif($aocItem === 'IW') background: rgba(234, 88, 12, 0.12); color: #ea580c; border: 1px solid rgba(234, 88, 12, 0.25);
                                            @elseif($aocItem === 'IU') background: rgba(217, 119, 6, 0.12); color: #d97706; border: 1px solid rgba(217, 119, 6, 0.25);
                                            @else background: rgba(100, 116, 139, 0.12); color: var(--cbm-text-muted); border: 1px solid rgba(100, 116, 139, 0.25);
                                            @endif">
                                            {{ $aocItem }}
                                        </span>
                                        @endif
                                    @endforeach
                                </div>
                                <div style="font-size: 0.775rem; font-weight: 700; color: var(--cbm-text);">
                                    {{ $row->effectivity_ac_type ?: 'All Types' }}
                                </div>
                                @if($row->effectivity_summary && $row->effectivity_summary !== $row->effectivity_ac_type)
                                <div style="font-size: 0.7rem; color: var(--cbm-text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 220px;" title="{{ $row->effectivity_summary }}">
                                    {{ $row->effectivity_summary }}
                                </div>
                                @endif
                            </div>
                        </td>

                        {{-- Manual Reference (AMM / CMM / IPC) --}}
                        <td>
                            <div style="display: flex; flex-direction: column; gap: 3px; font-size: 0.775rem;">
                                @if($row->cmm_ref)
                                <div style="display: flex; align-items: center; gap: 0.35rem;">
                                    <span style="font-size: 0.65rem; font-weight: 800; padding: 0.1rem 0.35rem; border-radius: 3px; background: rgba(16, 185, 129, 0.15); color: #059669;">CMM</span>
                                    <span style="font-family: monospace; font-weight: 700; color: var(--cbm-text);">{{ $row->cmm_ref }}</span>
                                </div>
                                @endif

                                @if($row->ipc_ref)
                                <div style="display: flex; align-items: center; gap: 0.35rem;">
                                    <span style="font-size: 0.65rem; font-weight: 800; padding: 0.1rem 0.35rem; border-radius: 3px; background: rgba(59, 130, 246, 0.15); color: #2563eb;">IPC</span>
                                    <span style="font-family: monospace; font-weight: 700; color: var(--cbm-text);">{{ $row->ipc_ref }}</span>
                                </div>
                                @endif

                                @if($row->amm_ref)
                                <div style="display: flex; align-items: center; gap: 0.35rem;">
                                    <span style="font-size: 0.65rem; font-weight: 800; padding: 0.1rem 0.35rem; border-radius: 3px; background: rgba(245, 158, 11, 0.15); color: #d97706;">AMM</span>
                                    <span style="font-family: monospace; font-weight: 700; color: var(--cbm-text);">{{ $row->amm_ref }}</span>
                                </div>
                                @endif

                                @if(!$row->cmm_ref && !$row->ipc_ref && !$row->amm_ref)
                                <span style="color: var(--cbm-text-muted); font-size: 0.75rem; font-style: italic;">
                                    {{ $row->catalog_source ?? 'Catalog standard' }}
                                </span>
                                @endif
                            </div>
                        </td>

                        {{-- Alternate P/N --}}
                        <td>
                            @if($row->alternate_pn)
                            <div style="font-family: monospace; font-size: 0.775rem; font-weight: 700; color: #059669;">
                                {{ $row->alternate_pn }}
                            </div>
                            <span style="font-size: 0.65rem; color: var(--cbm-text-muted); text-transform: uppercase;">Interchangeable</span>
                            @else
                            <span style="font-size: 0.75rem; color: var(--cbm-text-muted);">&ndash;</span>
                            @endif
                        </td>

                        {{-- Actions --}}
                        <td style="text-align: center;" onclick="event.stopPropagation();">
                            <div style="display: flex; gap: 0.35rem; justify-content: center; align-items: center;">
                                <button type="button"
                                        wire:click="openDetail({{ $row->id }})"
                                        class="mod-btn-outline"
                                        style="padding: 0.3rem 0.6rem; font-size: 0.75rem; font-weight: 700;">
                                    Detail
                                </button>
                                <button type="button"
                                        wire:click="editPn({{ $row->id }})"
                                        title="Edit P/N"
                                        style="background: transparent; border: 1px solid var(--cbm-card-border); padding: 0.3rem 0.5rem; border-radius: 4px; color: var(--cbm-text-muted); cursor: pointer;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    @if(trim($search) === '')
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 2.5rem; color: var(--cbm-text-muted);">
                            Belum ada data Part Number Master yang sesuai filter.
                        </td>
                    </tr>
                    @endif
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($records->hasPages())
        <div style="padding: 1rem 1.25rem; border-top: 1px solid var(--cbm-card-border);">
            {{ $records->links() }}
        </div>
        @endif
    </div>

    {{-- ======================================================== --}}
    {{-- MODAL 1: DETAIL SPECIFICATION MODAL                      --}}
    {{-- ======================================================== --}}
    @if($showDetailModal && $selectedPn)
    <div class="mod-modal-overlay" style="display:flex; position:fixed; inset:0; background:rgba(15,23,42,0.65); z-index:9999; align-items:center; justify-content:center; padding:1rem;" wire:click.self="closeDetail">
        <div class="cbm-card" style="width:100%; max-width:760px; max-height:90vh; overflow-y:auto; padding:0; border-radius:0.875rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);">
            {{-- Modal Header --}}
            <div style="padding:1.25rem 1.5rem; border-bottom:1px solid var(--cbm-card-border); display:flex; justify-content:space-between; align-items:center; background:rgba(37,99,235,0.04);">
                <div>
                    <div style="font-size:0.75rem; font-weight:800; text-transform:uppercase; letter-spacing:0.05em; color:var(--cbm-primary, #2563eb);">
                        Master Part Number Specification &bull; {{ $selectedPn->catalog_source ?? 'AMM/CMM/IPC' }}
                    </div>
                    <h2 style="font-size:1.35rem; font-weight:800; color:var(--cbm-text); margin:0.25rem 0 0 0; font-family: monospace;">
                        {{ $selectedPn->part_number }}
                    </h2>
                </div>
                <button type="button" wire:click="closeDetail" style="background:transparent; border:none; color:var(--cbm-text-muted); cursor:pointer; font-size:1.5rem; line-height:1;">&times;</button>
            </div>

            {{-- Modal Body --}}
            <div style="padding:1.5rem; display:flex; flex-direction:column; gap:1.25rem;">
                {{-- Part Summary Banner --}}
                <div style="padding:1rem 1.25rem; border-radius:0.65rem; background:var(--cbm-bg-subtle, rgba(0,0,0,0.03)); border:1px solid var(--cbm-card-border);">
                    <div style="font-size:0.72rem; font-weight:700; text-transform:uppercase; color:var(--cbm-text-muted);">Nama Komponen / Deskripsi:</div>
                    <div style="font-size:1.1rem; font-weight:800; color:var(--cbm-text); margin-top:2px;">
                        {{ $selectedPn->description }}
                    </div>
                    <div style="display:flex; gap:0.5rem; margin-top:0.5rem; flex-wrap:wrap;">
                        <span style="font-size:0.75rem; font-weight:700; padding:0.2rem 0.5rem; border-radius:4px; background:rgba(59,130,246,0.12); color:#2563eb;">
                            Kategori: {{ $selectedPn->category }}
                        </span>
                        @if($selectedPn->ata_chapter)
                        <span style="font-size:0.75rem; font-weight:700; padding:0.2rem 0.5rem; border-radius:4px; background:rgba(100,116,139,0.12); color:var(--cbm-text-muted);">
                            ATA Chapter {{ $selectedPn->ata_chapter }}
                        </span>
                        @endif
                        @if($selectedPn->vendor_name)
                        <span style="font-size:0.75rem; font-weight:700; padding:0.2rem 0.5rem; border-radius:4px; background:rgba(16,185,129,0.12); color:#059669;">
                            Vendor: {{ $selectedPn->vendor_name }}
                        </span>
                        @endif
                    </div>
                </div>

                {{-- Official Aviation Manual Benchmarks (AMM, CMM, IPC) --}}
                <div>
                    <h4 style="font-size:0.8rem; font-weight:800; text-transform:uppercase; letter-spacing:0.05em; color:var(--cbm-text-muted); margin-bottom:0.6rem;">
                        Official Technical Manual References (Patokan Aviasi)
                    </h4>
                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:0.75rem;">
                        <div style="padding:0.85rem 1rem; border-radius:0.5rem; border:1px solid rgba(245,158,11,0.3); background:rgba(245,158,11,0.05);">
                            <div style="font-size:0.7rem; font-weight:800; color:#d97706; text-transform:uppercase;">AMM Reference</div>
                            <div style="font-size:0.95rem; font-weight:800; color:var(--cbm-text); margin-top:3px; font-family:monospace;">
                                {{ $selectedPn->amm_ref ?: 'Per AMM Chapter ' . ($selectedPn->ata_chapter ?? '25') }}
                            </div>
                            <div style="font-size:0.7rem; color:var(--cbm-text-muted); margin-top:2px;">Aircraft Maintenance Manual</div>
                        </div>

                        <div style="padding:0.85rem 1rem; border-radius:0.5rem; border:1px solid rgba(16,185,129,0.3); background:rgba(16,185,129,0.05);">
                            <div style="font-size:0.7rem; font-weight:800; color:#059669; text-transform:uppercase;">CMM Reference &amp; Rev</div>
                            <div style="font-size:0.95rem; font-weight:800; color:var(--cbm-text); margin-top:3px; font-family:monospace;">
                                {{ $selectedPn->cmm_ref ?: 'Standard Component Manual' }}
                            </div>
                            <div style="font-size:0.7rem; color:var(--cbm-text-muted); margin-top:2px;">Component Maintenance Manual</div>
                        </div>

                        <div style="padding:0.85rem 1rem; border-radius:0.5rem; border:1px solid rgba(59,130,246,0.3); background:rgba(59,130,246,0.05);">
                            <div style="font-size:0.7rem; font-weight:800; color:#2563eb; text-transform:uppercase;">IPC Reference / Fig / Item</div>
                            <div style="font-size:0.95rem; font-weight:800; color:var(--cbm-text); margin-top:3px; font-family:monospace;">
                                {{ $selectedPn->ipc_ref ?: 'IPC Breakdown Available' }}
                            </div>
                            <div style="font-size:0.7rem; color:var(--cbm-text-muted); margin-top:2px;">Illustrated Parts Catalog</div>
                        </div>
                    </div>
                </div>

                {{-- Effectivity Details --}}
                <div>
                    <h4 style="font-size:0.8rem; font-weight:800; text-transform:uppercase; letter-spacing:0.05em; color:var(--cbm-text-muted); margin-bottom:0.6rem;">
                        Effectivity Operator (AOC) &amp; Armada
                    </h4>
                    <div style="padding:1rem; border-radius:0.5rem; border:1px solid var(--cbm-card-border); background:var(--cbm-bg-subtle, rgba(0,0,0,0.02));">
                        <div style="display:grid; grid-template-columns:120px 1fr; gap:0.5rem; font-size:0.85rem; align-items:baseline;">
                            <span style="font-weight:700; color:var(--cbm-text-muted);">Operator / AOC:</span>
                            <span style="font-weight:800; color:var(--cbm-text);">{{ $selectedPn->effectivity_aoc }}</span>

                            <span style="font-weight:700; color:var(--cbm-text-muted);">Tipe Pesawat:</span>
                            <span style="font-weight:800; color:var(--cbm-text);">{{ $selectedPn->effectivity_ac_type }}</span>

                            @if($selectedPn->effectivity_summary)
                            <span style="font-weight:700; color:var(--cbm-text-muted);">Ringkasan:</span>
                            <span style="color:var(--cbm-text);">{{ $selectedPn->effectivity_summary }}</span>
                            @endif

                            @if($selectedPn->effectivity_ac_reg)
                            <span style="font-weight:700; color:var(--cbm-text-muted);">Tail Registrasi:</span>
                            <span style="font-family:monospace; font-size:0.775rem; color:var(--cbm-text); word-break:break-all;">
                                {{ $selectedPn->effectivity_ac_reg }}
                            </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Alternate P/N & Interchangeability --}}
                @if($selectedPn->alternate_pn)
                <div>
                    <h4 style="font-size:0.8rem; font-weight:800; text-transform:uppercase; letter-spacing:0.05em; color:var(--cbm-text-muted); margin-bottom:0.6rem;">
                        Part Number Pengganti / Interchangeable (Alternate P/N)
                    </h4>
                    <div style="padding:0.85rem 1rem; border-radius:0.5rem; background:rgba(16,185,129,0.08); border:1px solid rgba(16,185,129,0.25);">
                        <div style="font-family:monospace; font-weight:800; font-size:0.95rem; color:#059669;">
                            {{ $selectedPn->alternate_pn }}
                        </div>
                        <div style="font-size:0.75rem; color:var(--cbm-text-muted); margin-top:4px;">
                            Dapat disubstitusi sesuai dengan ketentuan CMM / Service Bulletin vendor.
                        </div>
                    </div>
                </div>
                @endif

                {{-- Remarks / Notes --}}
                @if($selectedPn->remarks)
                <div>
                    <h4 style="font-size:0.8rem; font-weight:800; text-transform:uppercase; letter-spacing:0.05em; color:var(--cbm-text-muted); margin-bottom:0.4rem;">
                        Catatan Teknis / Remarks
                    </h4>
                    <div style="padding:0.75rem 1rem; border-radius:0.5rem; background:var(--cbm-bg-subtle, rgba(0,0,0,0.02)); border:1px solid var(--cbm-card-border); font-size:0.825rem; color:var(--cbm-text);">
                        {{ $selectedPn->remarks }}
                    </div>
                </div>
                @endif
            </div>

            {{-- Modal Footer --}}
            <div style="padding:1rem 1.5rem; border-top:1px solid var(--cbm-card-border); display:flex; justify-content:space-between; align-items:center; background:rgba(0,0,0,0.02);">
                <button type="button"
                        onclick="navigator.clipboard.writeText('{{ $selectedPn->part_number }}'); alert('P/N {{ $selectedPn->part_number }} disalin!');"
                        class="mod-btn-outline"
                        style="display:inline-flex; align-items:center; gap:0.4rem; font-size:0.825rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                    Salin P/N
                </button>
                <div style="display:flex; gap:0.5rem;">
                    <a href="{{ route('modules.inspection.pn-investigate', ['prefill_pn' => $selectedPn->part_number, 'prefill_desc' => 'Verifikasi part ' . $selectedPn->description . ' (' . $selectedPn->part_number . ')']) }}"
                       wire:navigate
                       class="mod-btn-outline"
                       style="display:inline-flex; align-items:center; gap:0.4rem; font-size:0.825rem; font-weight:700; text-decoration:none;">
                        Buat Tiket Investigasi
                    </a>
                    <button type="button" wire:click="closeDetail" class="mod-btn-primary" style="font-size:0.825rem; padding:0.4rem 1rem;">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ======================================================== --}}
    {{-- MODAL 2: NOT AVAILABLE MODAL (P/N TIDAK TERSEDIA)        --}}
    {{-- ======================================================== --}}
    @if($showNotAvailModal)
    <div class="mod-modal-overlay" style="display:flex; position:fixed; inset:0; background:rgba(15,23,42,0.65); z-index:9999; align-items:center; justify-content:center; padding:1rem;" wire:click.self="closeNotAvailModal">
        <div class="cbm-card" style="width:100%; max-width:540px; padding:0; border-radius:0.875rem; background:var(--cbm-card-bg); border:1px solid rgba(239, 68, 68, 0.3); box-shadow:0 25px 50px -12px rgba(0,0,0,0.3);">
            {{-- Header --}}
            <div style="padding:1.25rem 1.5rem; border-bottom:1px solid var(--cbm-card-border); background:rgba(239,68,68,0.06); display:flex; justify-content:space-between; align-items:center;">
                <div style="display:flex; align-items:center; gap:0.6rem;">
                    <div style="width:2rem; height:2rem; border-radius:50%; background:rgba(239,68,68,0.15); color:#ef4444; display:flex; align-items:center; justify-content:center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </div>
                    <div>
                        <div style="font-size:0.75rem; font-weight:800; text-transform:uppercase; color:#ef4444;">Pemberitahuan Master Catalog</div>
                        <h3 style="font-size:1.15rem; font-weight:800; color:var(--cbm-text); margin:0;">Part Number Tidak Tersedia</h3>
                    </div>
                </div>
                <button type="button" wire:click="closeNotAvailModal" style="background:transparent; border:none; color:var(--cbm-text-muted); cursor:pointer; font-size:1.5rem; line-height:1;">&times;</button>
            </div>

            {{-- Body --}}
            <div style="padding:1.5rem; display:flex; flex-direction:column; gap:1rem;">
                <div style="padding:0.85rem 1rem; border-radius:0.5rem; background:rgba(239,68,68,0.05); border:1px solid rgba(239,68,68,0.2);">
                    <div style="font-size:0.75rem; color:var(--cbm-text-muted); font-weight:700;">Part Number yang dicari:</div>
                    <div style="font-size:1.25rem; font-weight:800; color:#ef4444; font-family:monospace; margin-top:2px;">
                        {{ $notAvailPnQuery }}
                    </div>
                </div>

                <div style="font-size:0.875rem; color:var(--cbm-text); line-height:1.5;">
                    <p style="margin:0 0 0.5rem 0;">
                        Part number di atas <strong>belum terdaftar</strong> di database P/N Master CBM (AMM / CMM / IPC).
                    </p>
                    <ul style="margin:0; padding-left:1.25rem; font-size:0.8rem; color:var(--cbm-text-muted);">
                        <li>Setiap operator (Lion Air JT, Batik Air ID, Wings Air IW, Super Air Jet IU) memiliki P/N yang berbeda-beda.</li>
                        <li>Setiap manual dan catalog pabrikan (Boeing, Airbus, ATR, Collins, Safran) menggunakan format part number spesifik.</li>
                    </ul>
                </div>
            </div>

            {{-- Footer --}}
            <div style="padding:1rem 1.5rem; border-top:1px solid var(--cbm-card-border); display:flex; justify-content:space-between; align-items:center; background:rgba(0,0,0,0.02); flex-wrap:wrap; gap:0.5rem;">
                <button type="button" wire:click="openCreateModal" class="mod-btn-outline" style="font-size:0.825rem; font-weight:700;">
                    + Daftarkan P/N Baru
                </button>
                <div style="display:flex; gap:0.5rem;">
                    <button type="button" wire:click="closeNotAvailModal" class="mod-btn-outline" style="font-size:0.825rem;">
                        Tutup
                    </button>
                    <a href="{{ route('modules.inspection.pn-investigate', ['prefill_pn' => $notAvailPnQuery, 'prefill_desc' => 'P/N ' . $notAvailPnQuery . ' tidak ditemukan di Master Catalog. Mohon investigasi IPC / CMM.']) }}"
                       wire:navigate
                       class="mod-btn-primary"
                       style="background:#dc2626; border-color:#b91c1c; font-size:0.825rem; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:0.4rem;">
                        Ajukan Investigasi Tiket P/N &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ======================================================== --}}
    {{-- MODAL 3: TAMBAH / EDIT MASTER P/N                        --}}
    {{-- ======================================================== --}}
    @if($showCreateModal)
    <div class="mod-modal-overlay" style="display:flex; position:fixed; inset:0; background:rgba(15,23,42,0.65); z-index:9999; align-items:center; justify-content:center; padding:1rem;" wire:click.self="closeCreateModal">
        <div class="cbm-card" style="width:100%; max-width:720px; max-height:90vh; overflow-y:auto; padding:0; border-radius:0.875rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);">
            {{-- Header --}}
            <div style="padding:1.25rem 1.5rem; border-bottom:1px solid var(--cbm-card-border); display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <div style="font-size:0.75rem; font-weight:800; text-transform:uppercase; color:var(--cbm-primary, #2563eb);">
                        {{ $editingId ? 'Edit Master Part Number' : 'Tambah Part Number Baru' }}
                    </div>
                    <h3 style="font-size:1.25rem; font-weight:800; color:var(--cbm-text); margin:0.2rem 0 0 0;">
                        Form Katalog P/N Master (AMM / CMM / IPC)
                    </h3>
                </div>
                <button type="button" wire:click="closeCreateModal" style="background:transparent; border:none; color:var(--cbm-text-muted); cursor:pointer; font-size:1.5rem; line-height:1;">&times;</button>
            </div>

            {{-- Form Body --}}
            <form wire:submit.prevent="savePn" style="padding:1.5rem; display:flex; flex-direction:column; gap:1rem;">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                    <div>
                        <label class="cbm-label" style="font-weight:700; font-size:0.825rem;">PART NUMBER (P/N) <span style="color:#ef4444;">*</span></label>
                        <input type="text" wire:model="form_part_number" class="cbm-input-control" placeholder="Contoh: 1011908, 15-0158-1..." required style="font-family:monospace; font-weight:700; text-transform:uppercase;">
                        @error('form_part_number') <span style="color:#ef4444; font-size:0.75rem;">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="cbm-label" style="font-weight:700; font-size:0.825rem;">KATEGORI KOMPONEN <span style="color:#ef4444;">*</span></label>
                        <select wire:model="form_category" class="cbm-select-control" required>
                            @foreach($categoryOptions as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('form_category') <span style="color:#ef4444; font-size:0.75rem;">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div>
                    <label class="cbm-label" style="font-weight:700; font-size:0.825rem;">DESKRIPSI LENGKAP PART <span style="color:#ef4444;">*</span></label>
                    <input type="text" wire:model="form_description" class="cbm-input-control" placeholder="Contoh: PASSENGER READING LIGHT LED ASSEMBLY ROW..." required style="text-transform:uppercase;">
                    @error('form_description') <span style="color:#ef4444; font-size:0.75rem;">{{ $message }}</span> @enderror
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:0.75rem;">
                    <div>
                        <label class="cbm-label" style="font-weight:700; font-size:0.825rem;">EFFECTIVITY AOC <span style="color:#ef4444;">*</span></label>
                        <input type="text" wire:model="form_effectivity_aoc" class="cbm-input-control" placeholder="JT, ID, IW, IU..." required style="text-transform:uppercase; font-weight:700;">
                        @error('form_effectivity_aoc') <span style="color:#ef4444; font-size:0.75rem;">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="cbm-label" style="font-weight:700; font-size:0.825rem;">TIPE PESAWAT <span style="color:#ef4444;">*</span></label>
                        <input type="text" wire:model="form_effectivity_ac_type" class="cbm-input-control" placeholder="B737-800, B737-900ER, A320..." required style="font-weight:700;">
                        @error('form_effectivity_ac_type') <span style="color:#ef4444; font-size:0.75rem;">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="cbm-label" style="font-weight:700; font-size:0.825rem;">ATA CHAPTER</label>
                        <input type="text" wire:model="form_ata_chapter" class="cbm-input-control" placeholder="25, 33, 38, 52...">
                    </div>
                </div>

                <div style="padding:1rem; border-radius:0.5rem; background:rgba(37,99,235,0.03); border:1px solid rgba(37,99,235,0.2);">
                    <div style="font-size:0.75rem; font-weight:800; text-transform:uppercase; color:#2563eb; margin-bottom:0.5rem;">
                        Referensi Manual Resmi Aviasi (AMM / CMM / IPC)
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:0.75rem;">
                        <div>
                            <label class="cbm-label" style="font-size:0.75rem; font-weight:700;">AMM TASK / REF</label>
                            <input type="text" wire:model="form_amm_ref" class="cbm-input-control" placeholder="AMM 25-22-00 TASK...">
                        </div>
                        <div>
                            <label class="cbm-label" style="font-size:0.75rem; font-weight:700;">CMM REF &amp; REV</label>
                            <input type="text" wire:model="form_cmm_ref" class="cbm-input-control" placeholder="CMM 25-22-56 R6...">
                        </div>
                        <div>
                            <label class="cbm-label" style="font-size:0.75rem; font-weight:700;">IPC FIG &amp; ITEM</label>
                            <input type="text" wire:model="form_ipc_ref" class="cbm-input-control" placeholder="IPC 25-21-01 FIG 1 ITEM 30...">
                        </div>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">
                    <div>
                        <label class="cbm-label" style="font-weight:700; font-size:0.825rem;">ALTERNATE P/N (INTERCHANGEABLE)</label>
                        <input type="text" wire:model="form_alternate_pn" class="cbm-input-control" placeholder="Contoh: 15-0158-3, 15-0158-5...">
                    </div>
                    <div>
                        <label class="cbm-label" style="font-weight:700; font-size:0.825rem;">VENDOR / MANUFACTURER</label>
                        <input type="text" wire:model="form_vendor_name" class="cbm-input-control" placeholder="Collins, Safran, B/E, Geven...">
                    </div>
                </div>

                <div>
                    <label class="cbm-label" style="font-weight:700; font-size:0.825rem;">CATATAN OPERASIONAL / REMARKS</label>
                    <textarea wire:model="form_remarks" class="cbm-input-control" rows="2" placeholder="Catatan teknis, batasan inspeksi, atau instruksi penggantian..."></textarea>
                </div>

                {{-- Submit Actions --}}
                <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:0.5rem;">
                    <button type="button" wire:click="closeCreateModal" class="mod-btn-outline">Batal</button>
                    <button type="submit" class="mod-btn-primary" style="background:#2563eb; border-color:#1d4ed8; font-weight:700;">
                        {{ $editingId ? 'Simpan Perubahan' : 'Simpan ke Master P/N' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- ======================================================== --}}
    {{-- MODAL 4: BATCH IMPORT P/N (CSV / PASTE TEXT)             --}}
    {{-- ======================================================== --}}
    @if($showImportModal)
    <div class="mod-modal-overlay" style="display:flex; position:fixed; inset:0; background:rgba(15,23,42,0.65); z-index:9999; align-items:center; justify-content:center; padding:1rem;" wire:click.self="closeImportModal">
        <div class="cbm-card" style="width:100%; max-width:680px; max-height:90vh; overflow-y:auto; padding:0; border-radius:0.875rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);">
            {{-- Header --}}
            <div style="padding:1.25rem 1.5rem; border-bottom:1px solid var(--cbm-card-border); display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <div style="font-size:0.75rem; font-weight:800; text-transform:uppercase; color:var(--cbm-primary, #2563eb);">
                        Batch Data Importer
                    </div>
                    <h3 style="font-size:1.25rem; font-weight:800; color:var(--cbm-text); margin:0.2rem 0 0 0;">
                        Import Data P/N Master (CSV / TSV / Excel Copy)
                    </h3>
                </div>
                <button type="button" wire:click="closeImportModal" style="background:transparent; border:none; color:var(--cbm-text-muted); cursor:pointer; font-size:1.5rem; line-height:1;">&times;</button>
            </div>

            {{-- Body --}}
            <div style="padding:1.5rem; display:flex; flex-direction:column; gap:1rem;">
                <div style="font-size:0.8rem; color:var(--cbm-text-muted); line-height:1.5; padding:0.75rem 1rem; border-radius:0.5rem; background:var(--cbm-bg-subtle, rgba(0,0,0,0.02)); border:1px solid var(--cbm-card-border);">
                    <strong>Format Baris (CSV / TSV / Semicolon):</strong><br>
                    <code style="font-family:monospace; color:var(--cbm-primary, #2563eb);">PART_NUMBER, DESCRIPTION, CATEGORY, AOC, AC_TYPE, AMM_REF, CMM_REF, IPC_REF, ALTERNATE_PN</code><br>
                    <span style="font-size:0.75rem; color:var(--cbm-text-muted);">Contoh: 15-0158-1, READING LIGHT LED, LIGHTING, JT, B737-800, AMM 33-21-01, CMM 33-21-12, IPC 33-21-01, 15-0158-3</span>
                </div>

                <div>
                    <label class="cbm-label" style="font-weight:700; font-size:0.825rem;">Paste Data Teks CSV / Excel di sini:</label>
                    <textarea wire:model="importText" class="cbm-input-control" rows="8" placeholder="Tempel baris data P/N Anda di sini... (satu baris per part number)" style="font-family:monospace; font-size:0.8rem;"></textarea>
                    @error('importText') <span style="color:#ef4444; font-size:0.75rem;">{{ $message }}</span> @enderror
                </div>
            </div>

            {{-- Footer --}}
            <div style="padding:1rem 1.5rem; border-top:1px solid var(--cbm-card-border); display:flex; justify-content:flex-end; gap:0.5rem; background:rgba(0,0,0,0.02);">
                <button type="button" wire:click="closeImportModal" class="mod-btn-outline">Batal</button>
                <button type="button" wire:click="processImport" class="mod-btn-primary" style="background:#2563eb; border-color:#1d4ed8; font-weight:700;">
                    Proses Import Sekarang
                </button>
            </div>
        </div>
    </div>
    @endif
</div>
