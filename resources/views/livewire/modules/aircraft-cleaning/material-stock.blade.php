<div class="cbm-page-container">
    <style>
        .aiec-mobile-cards,
        .aiec-mobile-sticky-bar { display: none; }
        .aiec-header-actions {
            display: flex;
            align-items: center;
            gap: .45rem;
            flex-wrap: wrap;
        }
        .aiec-tabs-wrap {
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 1.1rem;
        }
        .aiec-stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: .8rem;
            margin-bottom: 1rem;
        }
        .aiec-usage-stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: .85rem;
            margin-bottom: 1rem;
        }
        .aiec-filter-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .65rem;
            padding: .8rem 1rem;
            margin-bottom: 1rem;
        }
        .aiec-filter-controls {
            display: flex;
            align-items: center;
            gap: .55rem;
            flex-wrap: wrap;
            flex: 1 1 auto;
            min-width: 0;
        }
        .aiec-search-input {
            min-width: 14rem;
            max-width: 24rem;
            flex: 1 1 14rem;
        }
        .aiec-crit-select {
            min-width: 15rem;
            max-width: 22rem;
            font-size: .78rem;
        }
        .aiec-qty-input {
            width: 5.75rem;
            text-align: right;
            font-weight: 700;
            padding: .32rem .5rem;
        }
        .aiec-note-input {
            min-width: 9rem;
            width: 100%;
            padding: .32rem .5rem;
            font-size: .78rem;
        }
        .aiec-crit-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .65rem;
            padding: .8rem 1rem;
            border-bottom: 1px solid var(--cbm-card-border, rgba(255,255,255,.08));
        }
        .aiec-usage-meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: .65rem;
            margin-bottom: .85rem;
        }
        .aiec-usage-line {
            display: grid;
            grid-template-columns: 12rem 1fr 7rem auto;
            gap: .45rem;
            align-items: center;
        }
        .aiec-form-2col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: .65rem;
        }
        .aiec-form-3col {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: .65rem;
        }
        @media (max-width: 768px) {
            .aiec-desktop-table { display: none; }
            .aiec-mobile-cards { display: grid; gap: .6rem; padding: .75rem; }
            .aiec-mcard {
                border: 1px solid var(--cbm-card-border, rgba(255,255,255,.08));
                border-radius: .65rem;
                padding: .75rem .85rem;
                background: var(--cbm-nav-hover, rgba(255,255,255,.02));
                min-width: 0;
            }
            .aiec-mcard-head {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: .5rem;
                margin-bottom: .5rem;
            }
            .aiec-mcard-grid {
                display: grid;
                grid-template-columns: 6.5rem minmax(0, 1fr);
                gap: .45rem .6rem;
                font-size: .78rem;
            }
            .aiec-mcard-input {
                width: 100%;
                padding: .42rem .55rem;
                font-size: 16px;
            }
            .aiec-mcard-btn {
                padding: .42rem .8rem;
                font-size: .78rem;
            }
            .aiec-usage-line {
                grid-template-columns: 1fr;
                padding-bottom: .55rem;
                border-bottom: 1px dashed var(--cbm-card-border, rgba(255,255,255,.08));
            }
            .aiec-usage-line select,
            .aiec-usage-line input {
                width: 100%;
                font-size: 16px;
            }
            .aiec-mobile-sticky-bar {
                position: sticky;
                bottom: .65rem;
                z-index: 25;
                display: grid;
                grid-template-columns: 1fr 1.25fr;
                gap: .5rem;
                padding: .6rem .75rem;
                margin-top: .75rem;
                border-radius: .75rem;
                background: var(--cbm-card-bg, #161b26);
                border: 1px solid var(--cbm-card-border, rgba(255,255,255,.12));
                box-shadow: 0 10px 26px rgba(0, 0, 0, .35);
            }
        }
        @media (max-width: 640px) {
            .aiec-header-actions {
                width: 100%;
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: .45rem;
            }
            .aiec-header-actions > .aiec-btn-span2 {
                grid-column: 1 / -1;
            }
            .aiec-header-actions select,
            .aiec-header-actions button,
            .aiec-header-actions span {
                width: 100%;
                text-align: center;
                justify-content: center;
            }
            .aiec-tabs-wrap .cbm-seg {
                width: max-content;
                min-width: 100%;
                flex-wrap: nowrap;
            }
            .aiec-tabs-wrap .cbm-seg-btn {
                white-space: nowrap;
                padding: .45rem .8rem;
                font-size: .78rem;
            }
            .aiec-stat-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: .55rem;
            }
            .aiec-stat-grid .mod-card {
                padding: .75rem .85rem !important;
            }
            .aiec-stat-val {
                font-size: 1.35rem !important;
            }
            .aiec-usage-stat-grid,
            .aiec-usage-meta-grid,
            .aiec-form-2col {
                grid-template-columns: 1fr;
            }
            .aiec-form-3col {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .aiec-filter-controls,
            .aiec-filter-controls > *,
            .aiec-search-input,
            .aiec-crit-head > div,
            .aiec-crit-select {
                width: 100%;
                min-width: 0;
                max-width: 100%;
            }
        }
    </style>

    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-blue">Aircraft Cleaning &bull; STA {{ $station }}</div>
            <div class="mod-title">AIEC Material Stock &amp; Usage</div>
            <div class="mod-subtitle">
                Kelola stok material AIEC per station per kriteria, catatan pemakaian per pesawat yang langsung memotong saldo stok, serta Item Master bersama untuk seluruh station.
            </div>
        </div>
        <div class="mod-actions aiec-header-actions">
            @if($canSwitchStation)
                <select wire:model.live="station" class="cbm-select-control" aria-label="Pilih Station">
                    @foreach($stations as $staCode)
                        <option value="{{ $staCode }}">STA {{ $staCode }}</option>
                    @endforeach
                </select>
            @else
                <span class="mod-btn-outline" style="cursor:default;">STA {{ $station }}</span>
            @endif

            @if($activeTab === 'stock')
                <button type="button" wire:click="syncMasterItems" class="mod-btn-outline" title="Tarik item baru dari Item Master ke STA ini">
                    Tarik Item Master
                </button>
                <button type="button" wire:click="openWhatsappModal" class="mod-btn-outline" style="color:#10b981;border-color:rgba(16,185,129,.35);">
                    Format WhatsApp
                </button>
                <button type="button" wire:click="saveAllStocks" wire:loading.attr="disabled" wire:target="saveAllStocks" class="mod-btn-primary aiec-btn-span2">
                    <span wire:loading.remove wire:target="saveAllStocks">Simpan Semua Qty</span>
                    <span wire:loading wire:target="saveAllStocks">Menyimpan...</span>
                </button>
            @elseif($activeTab === 'master')
                <button type="button" wire:click="openMasterModal()" class="mod-btn-primary aiec-btn-span2">
                    + Tambah Item Master
                </button>
            @endif
        </div>
    </div>

    <x-flash />

    {{-- Tab Switcher --}}
    <div class="aiec-tabs-wrap">
        <div class="cbm-seg" role="tablist">
            <button type="button" role="tab" aria-selected="{{ $activeTab === 'stock' ? 'true' : 'false' }}" wire:click="setTab('stock')" class="cbm-seg-btn {{ $activeTab === 'stock' ? 'active' : '' }}">
                Stock Level STA {{ $station }}
            </button>
            <button type="button" role="tab" aria-selected="{{ $activeTab === 'usage' ? 'true' : 'false' }}" wire:click="setTab('usage')" class="cbm-seg-btn {{ $activeTab === 'usage' ? 'active' : '' }}">
                Aircraft Usage Log
            </button>
            <button type="button" role="tab" aria-selected="{{ $activeTab === 'master' ? 'true' : 'false' }}" wire:click="setTab('master')" class="cbm-seg-btn {{ $activeTab === 'master' ? 'active' : '' }}">
                Item Master
            </button>
        </div>
    </div>

    {{-- ==================== TAB 1: STOCK LEVEL PER STA ==================== --}}
    @if($activeTab === 'stock')
        <div class="aiec-stat-grid">
            <div class="mod-card" style="padding:.9rem 1.05rem;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:var(--cbm-text-muted);">Total Items</div>
                <div class="aiec-stat-val" style="font-size:1.7rem;font-weight:900;margin-top:.15rem;">{{ $stockStats['total'] }}</div>
                <div class="mod-subtitle">Terdaftar di STA {{ $station }}</div>
            </div>
            <div class="mod-card" style="padding:.9rem 1.05rem;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:#10b981;">Available Stock</div>
                <div class="aiec-stat-val" style="font-size:1.7rem;font-weight:900;color:#10b981;margin-top:.15rem;">{{ $stockStats['ready'] }}</div>
                <div class="mod-subtitle">Item dengan qty lebih dari nol</div>
            </div>
            <div class="mod-card" style="padding:.9rem 1.05rem;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:#94a3b8;">Zero Stock NIL</div>
                <div class="aiec-stat-val" style="font-size:1.7rem;font-weight:900;margin-top:.15rem;">{{ $stockStats['nil'] }}</div>
                <div class="mod-subtitle">Item kosong saat ini</div>
            </div>
            <div class="mod-card" style="padding:.9rem 1.05rem;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:#ef4444;">Below Minimum</div>
                <div class="aiec-stat-val" style="font-size:1.7rem;font-weight:900;color:#ef4444;margin-top:.15rem;">{{ $stockStats['low'] }}</div>
                <div class="mod-subtitle">Perlu pengisian ulang</div>
            </div>
        </div>

        <div class="mod-card aiec-filter-bar">
            <div class="aiec-filter-controls">
                <input type="search" wire:model.live.debounce.250ms="stockSearch" class="cbm-input aiec-search-input" placeholder="Cari nama item, part number, atau catatan...">
                <select wire:model.live="stockCriteriaFilter" class="cbm-select-control" aria-label="Filter Kriteria">
                    <option value="">Semua Kriteria</option>
                    @foreach($criteriaList as $crit)
                        <option value="{{ $crit }}">{{ $crit }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mod-subtitle" style="font-size:.76rem;">
                Ubah angka Qty langsung lalu klik Simpan Semua Qty. Ketik 0 jika stok NIL.
            </div>
        </div>

        @foreach($criteriaSections as $section)
            @php
                $critName = $section['criteria'];
                $stocks = $section['stocks'];
                $availableToAdd = $section['availableToAdd'];
            @endphp
            <div class="mod-card" style="margin-bottom:1rem;" wire:key="crit-section-{{ md5($critName) }}">
                <div class="aiec-crit-head">
                    <div>
                        <strong style="font-size:.95rem;letter-spacing:.02em;">{{ $critName }}</strong>
                        <span class="mod-subtitle" style="margin-left:.5rem;font-size:.78rem;">{{ $stocks->count() }} item</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                        <select
                            wire:model="addMaterialSelection.{{ $critName }}"
                            wire:change="addItemFromDropdown('{{ $critName }}')"
                            class="cbm-select-control aiec-crit-select"
                            aria-label="Tambah item {{ $critName }}"
                        >
                            <option value="">+ Tambah Item ke {{ $critName }}</option>
                            @foreach($availableToAdd as $avail)
                                <option value="{{ $avail->id }}">
                                    {{ $avail->name }}{{ $avail->part_number ? ' ['.$avail->part_number.']' : '' }}
                                </option>
                            @endforeach
                            <option value="__new__">+ Buat Item Baru di Item Master</option>
                        </select>
                    </div>
                </div>

                @if($stocks->isEmpty())
                    <div class="mod-empty" style="padding:1.25rem;">
                        <div class="mod-empty-title">Belum ada baris aktif di kriteria {{ $critName }}</div>
                        <div class="mod-subtitle">Pilih dari dropdown di kanan atas untuk menambah baris.</div>
                    </div>
                @else
                    {{-- Desktop Table --}}
                    <div class="mod-table-wrap aiec-desktop-table">
                        <table class="mod-table" style="font-size:.82rem;">
                            <thead>
                                <tr>
                                    <th style="width:45%;">MATERIAL ITEM &amp; PART NUMBER</th>
                                    <th style="width:12%;text-align:right;">QTY</th>
                                    <th style="width:8%;">UNIT</th>
                                    <th style="width:20%;">NOTES</th>
                                    <th style="width:15%;text-align:right;">ACTION</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($stocks as $stock)
                                    @php
                                        $mat = $stock->material;
                                        $qtyVal = (float) $stock->qty;
                                        $minVal = (float) ($mat?->min_stock ?? 0);
                                        $isLow = $minVal > 0 && $qtyVal < $minVal;
                                    @endphp
                                    <tr wire:key="stock-row-{{ $stock->id }}">
                                        <td>
                                            <div style="font-weight:700;">{{ $mat?->name ?? '-' }}</div>
                                            @if($mat?->part_number)
                                                <div class="mod-subtitle" style="font-size:.74rem;font-family:monospace;">[{{ $mat->part_number }}]</div>
                                            @endif
                                            @if($isLow)
                                                <span class="mod-badge-open" style="font-size:.66rem;margin-top:.15rem;">Min {{ \App\Models\AiecMaterial::formatQty($minVal) }} {{ $mat?->unit }}</span>
                                            @endif
                                        </td>
                                        <td style="text-align:right;">
                                            <input
                                                type="text"
                                                inputmode="decimal"
                                                wire:model="stockEdits.{{ $stock->id }}.qty"
                                                class="cbm-input aiec-qty-input"
                                                aria-label="Qty {{ $mat?->name }}"
                                            >
                                        </td>
                                        <td>
                                            <span style="font-weight:700;font-size:.76rem;">{{ $mat?->unit ?? 'EA' }}</span>
                                        </td>
                                        <td>
                                            <input
                                                type="text"
                                                wire:model="stockEdits.{{ $stock->id }}.note"
                                                class="cbm-input aiec-note-input"
                                                placeholder="Catatan..."
                                                aria-label="Catatan {{ $mat?->name }}"
                                            >
                                        </td>
                                        <td style="text-align:right;white-space:nowrap;">
                                            <button type="button" wire:click="openRowModal({{ $stock->id }})" class="mod-btn-outline" style="padding:.24rem .55rem;font-size:.74rem;">Edit</button>
                                            <button type="button" wire:click="removeStockRow({{ $stock->id }})" wire:confirm="Hapus baris {{ $mat?->name }} dari STA {{ $station }}? Item tetap tersedia di Item Master." class="mod-btn-outline" style="padding:.24rem .55rem;font-size:.74rem;color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile Cards --}}
                    <div class="aiec-mobile-cards">
                        @foreach($stocks as $stock)
                            @php
                                $mat = $stock->material;
                                $qtyVal = (float) $stock->qty;
                                $minVal = (float) ($mat?->min_stock ?? 0);
                                $isLow = $minVal > 0 && $qtyVal < $minVal;
                                $qtyDisplay = \App\Models\AiecMaterial::formatQty($qtyVal, true);
                            @endphp
                            <div class="aiec-mcard" wire:key="stock-mcard-{{ $stock->id }}">
                                <div class="aiec-mcard-head">
                                    <div style="min-width:0;">
                                        <div style="font-weight:700;font-size:.84rem;word-break:break-word;">{{ $mat?->name ?? '-' }}</div>
                                        @if($mat?->part_number)
                                            <div class="mod-subtitle" style="font-size:.72rem;font-family:monospace;">[{{ $mat->part_number }}]</div>
                                        @endif
                                        @if($isLow)
                                            <span class="mod-badge-open" style="font-size:.66rem;margin-top:.15rem;">Min {{ \App\Models\AiecMaterial::formatQty($minVal) }} {{ $mat?->unit }}</span>
                                        @endif
                                    </div>
                                    <span class="{{ $qtyVal > 0 ? 'mod-badge-closed' : 'mod-subtitle' }}" style="font-weight:700;font-size:.74rem;white-space:nowrap;">
                                        {{ $qtyVal > 0 ? $qtyDisplay.' '.$mat?->unit : 'NIL' }}
                                    </span>
                                </div>
                                <div class="aiec-mcard-grid" style="margin-bottom:.55rem;">
                                    <div>
                                        <label class="mod-subtitle" style="display:block;font-size:.7rem;margin-bottom:.15rem;">Qty {{ $mat?->unit }}</label>
                                        <input type="text" inputmode="decimal" wire:model="stockEdits.{{ $stock->id }}.qty" class="cbm-input aiec-mcard-input" style="font-weight:700;">
                                    </div>
                                    <div>
                                        <label class="mod-subtitle" style="display:block;font-size:.7rem;margin-bottom:.15rem;">Catatan</label>
                                        <input type="text" wire:model="stockEdits.{{ $stock->id }}.note" class="cbm-input aiec-mcard-input" placeholder="Catatan...">
                                    </div>
                                </div>
                                <div style="display:flex;justify-content:flex-end;gap:.45rem;">
                                    <button type="button" wire:click="openRowModal({{ $stock->id }})" class="mod-btn-outline aiec-mcard-btn">Edit</button>
                                    <button type="button" wire:click="removeStockRow({{ $stock->id }})" wire:confirm="Hapus baris dari STA {{ $station }}?" class="mod-btn-outline aiec-mcard-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach

        {{-- Sticky Bottom Bar for Mobile Stock Editing --}}
        <div class="aiec-mobile-sticky-bar">
            <button type="button" wire:click="openWhatsappModal" class="mod-btn-outline" style="width:100%;color:#10b981;border-color:rgba(16,185,129,.35);padding:.5rem .65rem;font-size:.8rem;">
                Format WhatsApp
            </button>
            <button type="button" wire:click="saveAllStocks" wire:loading.attr="disabled" wire:target="saveAllStocks" class="mod-btn-primary" style="width:100%;padding:.5rem .75rem;font-size:.8rem;">
                <span wire:loading.remove wire:target="saveAllStocks">Simpan Semua Qty</span>
                <span wire:loading wire:target="saveAllStocks">Menyimpan...</span>
            </button>
        </div>

    {{-- ==================== TAB 2: AIRCRAFT USAGE LOG ==================== --}}
    @elseif($activeTab === 'usage')
        <div class="mod-card" style="padding:1rem;margin-bottom:1.1rem;">
            <div style="margin-bottom:.75rem;">
                <strong style="font-size:.95rem;">Record Aircraft Usage &mdash; STA {{ $station }}</strong>
                <div class="mod-subtitle" style="font-size:.78rem;">Input material yang dipakai per pesawat. Saldo stok STA {{ $station }} otomatis terpotong saat disimpan.</div>
            </div>

            <form wire:submit="submitUsage">
                <div class="aiec-usage-meta-grid">
                    <div>
                        <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Date</label>
                        <input type="date" wire:model="usageDate" class="cbm-input" style="width:100%;" required>
                        @error('usageDate') <div style="color:#ef4444;font-size:.72rem;margin-top:.15rem;">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Aircraft Reg</label>
                        <input type="text" wire:model="usageAircraft" list="aiec-aircraft-list" class="cbm-input" style="width:100%;text-transform:uppercase;" placeholder="PK-LQP" required>
                        <datalist id="aiec-aircraft-list">
                            @foreach($aircraftOptions as $reg)
                                <option value="{{ $reg }}"></option>
                            @endforeach
                        </datalist>
                        @error('usageAircraft') <div style="color:#ef4444;font-size:.72rem;margin-top:.15rem;">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Cleaning Type</label>
                        <select wire:model="usageCleaningType" class="cbm-select-control" style="width:100%;">
                            @foreach($cleaningTypes as $ct)
                                <option value="{{ $ct }}">{{ $ct }}</option>
                            @endforeach
                        </select>
                        @error('usageCleaningType') <div style="color:#ef4444;font-size:.72rem;margin-top:.15rem;">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Shift</label>
                        <input type="text" wire:model="usageShift" class="cbm-input" style="width:100%;" placeholder="Pagi / Malam">
                    </div>
                    <div>
                        <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Notes</label>
                        <input type="text" wire:model="usageNotes" class="cbm-input" style="width:100%;" placeholder="Keterangan tambahan">
                    </div>
                </div>

                <div style="border:1px solid var(--cbm-card-border,rgba(255,255,255,.08));border-radius:.6rem;padding:.75rem;margin-bottom:.8rem;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.55rem;">
                        <strong style="font-size:.82rem;">Material Lines</strong>
                        <button type="button" wire:click="addUsageRow" class="mod-btn-outline" style="padding:.24rem .6rem;font-size:.74rem;">
                            + Tambah Baris Material
                        </button>
                    </div>

                    @error('usageRows') <div style="color:#ef4444;font-size:.74rem;margin-bottom:.5rem;">{{ $message }}</div> @enderror

                    <div style="display:grid;gap:.5rem;">
                        @foreach($usageRows as $idx => $uRow)
                            @php
                                $rowCrit = strtoupper((string) ($uRow['criteria'] ?? 'CHEMICAL'));
                                $rowItems = $materialsByCriteria->get($rowCrit, collect());
                            @endphp
                            <div wire:key="usage-line-{{ $idx }}" class="aiec-usage-line">
                                <select wire:model.live="usageRows.{{ $idx }}.criteria" class="cbm-select-control" aria-label="Kriteria">
                                    @foreach($criteriaList as $crit)
                                        <option value="{{ $crit }}">{{ $crit }}</option>
                                    @endforeach
                                </select>
                                <select wire:model="usageRows.{{ $idx }}.material_id" class="cbm-select-control" aria-label="Material">
                                    <option value="">-- Pilih Item --</option>
                                    @foreach($rowItems as $item)
                                        <option value="{{ $item->id }}">
                                            {{ $item->name }} - {{ $item->unit }}
                                        </option>
                                    @endforeach
                                </select>
                                <input type="text" inputmode="decimal" wire:model="usageRows.{{ $idx }}.qty" class="cbm-input" placeholder="Qty" style="text-align:right;font-weight:700;" aria-label="Qty dipakai">
                                <button type="button" wire:click="removeUsageRow({{ $idx }})" class="mod-btn-outline" style="padding:.32rem .55rem;font-size:.74rem;color:#ef4444;border-color:rgba(239,68,68,.35);">
                                    Hapus
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div style="display:flex;justify-content:flex-end;">
                    <button type="submit" wire:loading.attr="disabled" wire:target="submitUsage" class="mod-btn-primary">
                        <span wire:loading.remove wire:target="submitUsage">Simpan Pemakaian &amp; Potong Stok</span>
                        <span wire:loading wire:target="submitUsage">Memproses...</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Usage Summary & Period Filter --}}
        <div class="aiec-usage-stat-grid">
            <div class="mod-card" style="padding:.95rem 1.05rem;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:var(--cbm-text-muted);">Usage Entries</div>
                <div style="font-size:1.75rem;font-weight:900;margin-top:.15rem;">{{ $usageSummary['entries'] }}</div>
                <div class="mod-subtitle">Periode {{ $usagePeriodLabel }}</div>
            </div>
            <div class="mod-card" style="padding:.95rem 1.05rem;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:#355BF5;">Aircraft Served</div>
                <div style="font-size:1.75rem;font-weight:900;color:#355BF5;margin-top:.15rem;">{{ $usageSummary['aircraft_count'] }}</div>
                <div class="mod-subtitle">Pesawat unik di STA {{ $station }}</div>
            </div>
            <div class="mod-card" style="padding:.95rem 1.05rem;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:#10b981;margin-bottom:.35rem;">Top Material Used</div>
                @if(empty($usageSummary['top_items']))
                    <div class="mod-subtitle">Belum ada pemakaian pada periode ini.</div>
                @else
                    @foreach($usageSummary['top_items'] as $top)
                        <div style="display:flex;justify-content:space-between;font-size:.76rem;padding:.12rem 0;">
                            <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;padding-right:.5rem;">{{ $top['name'] }}</span>
                            <strong>{{ \App\Models\AiecMaterial::formatQty($top['total_qty'], true) }} {{ $top['unit'] }}</strong>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>

        <div class="mod-card">
            <div class="mod-toolbar" style="justify-content:space-between;flex-wrap:wrap;gap:.6rem;">
                <strong>Aircraft Usage History &mdash; {{ $usagePeriodLabel }}</strong>
                <div class="aiec-filter-controls" style="flex:0 1 auto;">
                    <select wire:model.live="usagePeriod" class="cbm-select-control" aria-label="Periode Usage">
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                        <option value="quarterly">Quarterly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                    <input type="search" wire:model.live.debounce.250ms="usageSearch" class="cbm-input aiec-search-input" placeholder="Cari PK-..., tipe, atau item...">
                </div>
            </div>

            @if($usageLogs->isEmpty())
                <div class="mod-empty" style="padding:1.5rem;">
                    <div class="mod-empty-title">Belum ada catatan pemakaian pesawat di STA {{ $station }}</div>
                </div>
            @else
                <div class="mod-table-wrap aiec-desktop-table">
                    <table class="mod-table" style="font-size:.82rem;">
                        <thead>
                            <tr>
                                <th>DATE</th>
                                <th>A/C REG</th>
                                <th>TYPE</th>
                                <th>CRITERIA</th>
                                <th>MATERIAL ITEM</th>
                                <th style="text-align:right;">QTY USED</th>
                                <th>SHIFT / NOTES</th>
                                <th>PIC</th>
                                <th style="text-align:right;">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($usageLogs as $log)
                                <tr wire:key="usage-row-{{ $log->id }}">
                                    <td style="white-space:nowrap;">{{ $log->usage_date?->format('d M Y') }}</td>
                                    <td><strong>{{ $log->aircraft_registration }}</strong></td>
                                    <td><span class="mod-badge-closed" style="font-size:.72rem;">{{ $log->cleaning_type }}</span></td>
                                    <td class="mod-subtitle">{{ $log->material?->criteria ?? '-' }}</td>
                                    <td>
                                        <strong>{{ $log->material?->name ?? '-' }}</strong>
                                        @if($log->material?->part_number)
                                            <div class="mod-subtitle" style="font-size:.72rem;font-family:monospace;">[{{ $log->material->part_number }}]</div>
                                        @endif
                                    </td>
                                    <td style="text-align:right;font-weight:800;">
                                        {{ \App\Models\AiecMaterial::formatQty((float) $log->qty, true) }} {{ $log->material?->unit ?? 'EA' }}
                                    </td>
                                    <td class="mod-subtitle">{{ trim(($log->shift ? $log->shift.' · ' : '').($log->notes ?? '')) ?: '-' }}</td>
                                    <td class="mod-subtitle">{{ $log->recorder?->name ?? '-' }}</td>
                                    <td style="text-align:right;white-space:nowrap;">
                                        <button type="button" wire:click="editUsage({{ $log->id }})" class="mod-btn-outline" style="padding:.24rem .55rem;font-size:.74rem;">Edit</button>
                                        <button type="button" wire:click="deleteUsage({{ $log->id }})" wire:confirm="Hapus catatan ini dan kembalikan qty ke stok STA {{ $station }}?" class="mod-btn-outline" style="padding:.24rem .55rem;font-size:.74rem;color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="aiec-mobile-cards">
                    @foreach($usageLogs as $log)
                        <div class="aiec-mcard" wire:key="usage-mcard-{{ $log->id }}">
                            <div class="aiec-mcard-head">
                                <div>
                                    <strong style="font-size:.86rem;">{{ $log->aircraft_registration }} &bull; {{ $log->cleaning_type }}</strong>
                                    <div class="mod-subtitle" style="font-size:.74rem;">{{ $log->usage_date?->format('d M Y') }}</div>
                                </div>
                                <strong>{{ \App\Models\AiecMaterial::formatQty((float) $log->qty, true) }} {{ $log->material?->unit }}</strong>
                            </div>
                            <div style="font-size:.8rem;margin-bottom:.4rem;">{{ $log->material?->name ?? '-' }}</div>
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;">
                                <span class="mod-subtitle" style="font-size:.74rem;">{{ $log->recorder?->name ?? '-' }}</span>
                                <div style="display:flex;gap:.35rem;">
                                    <button type="button" wire:click="editUsage({{ $log->id }})" class="mod-btn-outline aiec-mcard-btn">Edit</button>
                                    <button type="button" wire:click="deleteUsage({{ $log->id }})" wire:confirm="Hapus catatan ini dan kembalikan stok?" class="mod-btn-outline aiec-mcard-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div style="padding:.75rem 1rem;">
                    {{ $usageLogs->links() }}
                </div>
            @endif
        </div>

    {{-- ==================== TAB 3: SHARED ITEM MASTER ==================== --}}
    @else
        <div class="mod-card aiec-filter-bar">
            <div class="aiec-filter-controls">
                <input type="search" wire:model.live.debounce.250ms="masterSearch" class="cbm-input aiec-search-input" placeholder="Cari item master...">
                <select wire:model.live="masterCriteriaFilter" class="cbm-select-control" aria-label="Filter Kriteria Master">
                    <option value="">Semua Kriteria</option>
                    @foreach($criteriaList as $crit)
                        <option value="{{ $crit }}">{{ $crit }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mod-subtitle" style="font-size:.76rem;">
                Perubahan nama, revisi, atau part number di Item Master otomatis berlaku untuk seluruh station.
            </div>
        </div>

        <div class="mod-card">
            <div class="mod-table-wrap aiec-desktop-table">
                <table class="mod-table" style="font-size:.82rem;">
                    <thead>
                        <tr>
                            <th>CRITERIA</th>
                            <th>ITEM NAME</th>
                            <th>PART NUMBER</th>
                            <th>UNIT</th>
                            <th style="text-align:right;">MIN STOCK</th>
                            <th>DEFAULT NOTE</th>
                            <th>STATUS</th>
                            <th style="text-align:right;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($masterMaterials as $mat)
                            <tr wire:key="master-row-{{ $mat->id }}">
                                <td><strong>{{ $mat->criteria }}</strong></td>
                                <td><strong>{{ $mat->name }}</strong></td>
                                <td class="mod-subtitle" style="font-family:monospace;">{{ $mat->part_number ?: '-' }}</td>
                                <td>{{ $mat->unit }}</td>
                                <td style="text-align:right;">{{ (float) $mat->min_stock > 0 ? \App\Models\AiecMaterial::formatQty((float) $mat->min_stock, true) : '-' }}</td>
                                <td class="mod-subtitle">{{ $mat->default_note ?: '-' }}</td>
                                <td>
                                    @if($mat->is_active)
                                        <span class="mod-badge-closed">ACTIVE</span>
                                    @else
                                        <span class="mod-badge-open">INACTIVE</span>
                                    @endif
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <button type="button" wire:click="openMasterModal({{ $mat->id }})" class="mod-btn-outline" style="padding:.24rem .55rem;font-size:.74rem;">Edit</button>
                                    <button type="button" wire:click="deleteMasterItem({{ $mat->id }})" wire:confirm="Hapus {{ $mat->name }} dari Item Master?" class="mod-btn-outline" style="padding:.24rem .55rem;font-size:.74rem;color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="aiec-mobile-cards">
                @foreach($masterMaterials as $mat)
                    <div class="aiec-mcard" wire:key="master-mcard-{{ $mat->id }}">
                        <div class="aiec-mcard-head">
                            <div>
                                <div class="mod-subtitle" style="font-size:.7rem;font-weight:700;">{{ $mat->criteria }}</div>
                                <strong style="font-size:.84rem;">{{ $mat->name }}</strong>
                            </div>
                            <span class="mod-badge-closed" style="font-size:.7rem;">{{ $mat->unit }}</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:.45rem;">
                            <span class="mod-subtitle" style="font-size:.74rem;font-family:monospace;">{{ $mat->part_number ?: '-' }}</span>
                            <div style="display:flex;gap:.35rem;">
                                <button type="button" wire:click="openMasterModal({{ $mat->id }})" class="mod-btn-outline aiec-mcard-btn">Edit</button>
                                <button type="button" wire:click="deleteMasterItem({{ $mat->id }})" wire:confirm="Hapus dari Item Master?" class="mod-btn-outline aiec-mcard-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div style="padding:.75rem 1rem;">
                {{ $masterMaterials->links() }}
            </div>
        </div>
    @endif

    {{-- ==================== MODAL: QUICK EDIT STATION ROW ==================== --}}
    <x-master.modal :show="$isRowModalOpen" title="Edit Station Stock Row" subtitle="Ubah jumlah stok dan catatan khusus untuk station {{ $station }}." close="closeRowModal" submit="saveRowEdit" max-width="28rem">
        <div style="display:grid;gap:.7rem;">
            <div>
                <div class="mod-subtitle" style="font-size:.74rem;">Material</div>
                <strong>{{ $rowEditName }}</strong>
                @if($rowEditPartNumber !== '')
                    <div class="mod-subtitle" style="font-size:.74rem;font-family:monospace;">[{{ $rowEditPartNumber }}]</div>
                @endif
            </div>
            <div>
                <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Qty &bull; {{ $rowEditUnit }}</label>
                <input type="text" inputmode="decimal" wire:model="rowEditQty" class="cbm-input" style="width:100%;font-weight:700;" required>
                @error('rowEditQty') <div style="color:#ef4444;font-size:.72rem;margin-top:.15rem;">{{ $message }}</div> @enderror
            </div>
            <div>
                <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Notes</label>
                <input type="text" wire:model="rowEditNote" class="cbm-input" style="width:100%;" placeholder="Contoh: PRINT SENDIRI">
            </div>
        </div>
    </x-master.modal>

    {{-- ==================== MODAL: EDIT AIRCRAFT USAGE ==================== --}}
    <x-master.modal :show="$isUsageModalOpen" title="Edit Aircraft Usage" subtitle="Menyimpan perubahan otomatis mengoreksi saldo stok STA {{ $station }}." close="closeUsageModal" submit="saveUsageEdit" max-width="32rem">
        <div style="display:grid;gap:.7rem;">
            <div class="aiec-form-2col">
                <div>
                    <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Date</label>
                    <input type="date" wire:model="editUsageDate" class="cbm-input" style="width:100%;" required>
                </div>
                <div>
                    <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Aircraft Reg</label>
                    <input type="text" wire:model="editUsageAircraft" list="aiec-aircraft-list" class="cbm-input" style="width:100%;text-transform:uppercase;" required>
                </div>
            </div>
            <div>
                <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Material</label>
                <select wire:model="editUsageMaterialId" class="cbm-select-control" style="width:100%;" required>
                    @foreach($allMaterials as $m)
                        <option value="{{ $m->id }}">{{ $m->criteria }} &bull; {{ $m->name }} - {{ $m->unit }}</option>
                    @endforeach
                </select>
            </div>
            <div class="aiec-form-2col">
                <div>
                    <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Cleaning Type</label>
                    <select wire:model="editUsageCleaningType" class="cbm-select-control" style="width:100%;">
                        @foreach($cleaningTypes as $ct)
                            <option value="{{ $ct }}">{{ $ct }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Qty Used</label>
                    <input type="text" inputmode="decimal" wire:model="editUsageQty" class="cbm-input" style="width:100%;font-weight:700;" required>
                    @error('editUsageQty') <div style="color:#ef4444;font-size:.72rem;margin-top:.15rem;">{{ $message }}</div> @enderror
                </div>
            </div>
            <div class="aiec-form-2col">
                <div>
                    <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Shift</label>
                    <input type="text" wire:model="editUsageShift" class="cbm-input" style="width:100%;">
                </div>
                <div>
                    <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Notes</label>
                    <input type="text" wire:model="editUsageNotes" class="cbm-input" style="width:100%;">
                </div>
            </div>
        </div>
    </x-master.modal>

    {{-- ==================== MODAL: ITEM MASTER CREATE / EDIT ==================== --}}
    <x-master.modal :show="$isMasterModalOpen" :title="$editMasterId ? 'Edit Item Master' : 'Add New Item Master'" subtitle="Perubahan di sini memperbarui master catalog untuk semua station." close="closeMasterModal" submit="saveMasterItem" max-width="34rem">
        <div style="display:grid;gap:.75rem;">
            <div>
                <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Criteria</label>
                <select wire:model.live="masterCriteria" class="cbm-select-control" style="width:100%;">
                    @foreach($criteriaList as $crit)
                        <option value="{{ $crit }}">{{ $crit }}</option>
                    @endforeach
                    <option value="__custom__">+ Buat Kriteria Baru</option>
                </select>
            </div>
            @if($masterCriteria === '__custom__')
                <div>
                    <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">New Criteria Name</label>
                    <input type="text" wire:model="masterNewCriteria" class="cbm-input" style="width:100%;text-transform:uppercase;" placeholder="Contoh: SAFETY CONSUMABLE" required>
                    @error('masterNewCriteria') <div style="color:#ef4444;font-size:.72rem;margin-top:.15rem;">{{ $message }}</div> @enderror
                </div>
            @endif
            <div>
                <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Item Name</label>
                <input type="text" wire:model="masterName" class="cbm-input" style="width:100%;" placeholder="Contoh: SAFETY CARD B737-900 LION AIR" required>
                @error('masterName') <div style="color:#ef4444;font-size:.72rem;margin-top:.15rem;">{{ $message }}</div> @enderror
            </div>
            <div class="aiec-form-2col">
                <div>
                    <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Part Number / Revision</label>
                    <input type="text" wire:model="masterPartNumber" class="cbm-input" style="width:100%;" placeholder="LA-DO-03-DFFA-29 REV.13">
                </div>
                <div>
                    <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Unit</label>
                    <input type="text" wire:model="masterUnit" list="aiec-unit-list" class="cbm-input" style="width:100%;text-transform:uppercase;" required>
                    <datalist id="aiec-unit-list">
                        @foreach($unitOptions as $uOpt)
                            <option value="{{ $uOpt }}"></option>
                        @endforeach
                    </datalist>
                </div>
            </div>
            <div class="aiec-form-3col">
                <div>
                    <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Min Stock</label>
                    <input type="text" inputmode="decimal" wire:model="masterMinStock" class="cbm-input" style="width:100%;">
                </div>
                <div>
                    <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Sort Order</label>
                    <input type="number" wire:model="masterSortOrder" class="cbm-input" style="width:100%;">
                </div>
                <div style="display:flex;align-items:flex-end;padding-bottom:.35rem;">
                    <label style="display:flex;align-items:center;gap:.4rem;font-size:.8rem;cursor:pointer;">
                        <input type="checkbox" wire:model="masterIsActive">
                        <span>Aktif</span>
                    </label>
                </div>
            </div>
            <div>
                <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;">Default Note</label>
                <input type="text" wire:model="masterDefaultNote" class="cbm-input" style="width:100%;" placeholder="Opsional, misal PRINT SENDIRI">
            </div>
            @if(!$editMasterId)
                <label style="display:flex;align-items:center;gap:.45rem;font-size:.8rem;cursor:pointer;">
                    <input type="checkbox" wire:model="masterAlsoAddToStation">
                    <span>Langsung tambahkan ke daftar STA {{ $station }}</span>
                </label>
            @endif
        </div>
    </x-master.modal>

    {{-- ==================== MODAL: WHATSAPP FORMAT PREVIEW ==================== --}}
    @if($isWhatsappModalOpen)
        <div class="cbm-modal-overlay" x-data="{ copied: false }" x-on:keydown.escape.window="$wire.closeWhatsappModal()" wire:click.self="closeWhatsappModal" style="display:flex;">
            <div class="cbm-modal-panel" style="max-width:40rem;" @click.stop role="dialog" aria-modal="true" aria-labelledby="wa-modal-title">
                <div class="cbm-modal-header">
                    <div>
                        <h3 id="wa-modal-title" class="cbm-modal-title" style="margin:0;">WhatsApp Stock Report &mdash; STA {{ $station }}</h3>
                        <div class="cbm-modal-subtitle">Salin teks laporan di bawah untuk langsung dikirim ke grup WhatsApp.</div>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeWhatsappModal" aria-label="Tutup">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="cbm-modal-body" style="display:grid;gap:.65rem;">
                    <div style="display:flex;align-items:center;gap:.5rem;">
                        <label class="mod-subtitle" style="font-size:.76rem;font-weight:700;">Tanggal Laporan:</label>
                        <input type="date" wire:model.live="whatsappReportDate" class="cbm-input" style="max-width:11rem;">
                    </div>
                    <textarea
                        x-ref="waBox"
                        readonly
                        rows="15"
                        class="cbm-input"
                        style="width:100%;font-family:monospace;font-size:.78rem;line-height:1.45;"
                    >{{ $whatsappText }}</textarea>
                </div>
                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeWhatsappModal" class="mod-btn-outline">Tutup</button>
                    <button
                        type="button"
                        class="mod-btn-primary"
                        x-on:click="
                            navigator.clipboard.writeText($refs.waBox.value);
                            copied = true;
                            setTimeout(() => copied = false, 2200);
                        "
                    >
                        <span x-show="!copied">Salin Teks WhatsApp</span>
                        <span x-show="copied" x-cloak>Tersalin ke Clipboard</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
