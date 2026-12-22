<div class="cbm-page-container"
     x-data="{
         lastEmptyWarnAt: 0,
         warnEmptyStock(itemName, targetStation = '') {
             const now = Date.now();
             if (now - this.lastEmptyWarnAt < 400) return;
             if (window.Swal && typeof window.Swal.isVisible === 'function' && window.Swal.isVisible()) return;
             this.lastEmptyWarnAt = now;
             const name = String(itemName || '').trim();
             const subject = name ? 'Item ' + name : 'Item ini';
             const text = subject + ' memiliki Opening = 0 dan Stock In = 0. Silakan isi + Penambahan Stock In terlebih dahulu sebelum mengisi Kepake (Usage).';
             if (window.Swal) {
                 const isLight = document.documentElement.classList.contains('cbm-light');
                 window.Swal.fire({
                     icon: 'warning',
                     title: 'Stok Belum Tersedia (Opening & Stock In = 0)',
                     text: text,
                     showCancelButton: true,
                     confirmButtonText: '+ Isi Stock In Sekarang',
                     cancelButtonText: 'Tutup',
                     confirmButtonColor: '#0284c7',
                     background: isLight ? '#FFFFFF' : '#222127',
                     color: isLight ? '#17161B' : '#F5F5F7',
                     returnFocus: false
                 }).then((res) => {
                     if (res.isConfirmed) {
                         $wire.goToStockInMode(targetStation || null);
                     }
                 });
             } else {
                 window.alert(text);
             }
         }
     }">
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
        .aiec-mode-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .75rem;
            padding: .85rem 1rem;
            margin-bottom: 1rem;
        }
        .aiec-mode-left {
            display: flex;
            align-items: center;
            gap: .65rem;
            flex-wrap: wrap;
        }
        .aiec-mode-btn {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            padding: .45rem .85rem;
            border-radius: .5rem;
            border: 1px solid var(--cbm-card-border, rgba(255,255,255,.12));
            background: transparent;
            color: var(--cbm-text-muted);
            font-size: .78rem;
            font-weight: 800;
            cursor: pointer;
        }
        .aiec-mode-btn.is-active-in {
            background: #0284c7;
            border-color: #0284c7;
            color: #ffffff;
        }
        .aiec-mode-btn.is-active-closing {
            background: #059669;
            border-color: #059669;
            color: #ffffff;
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
        .aiec-desktop-submit-bar {
            position: sticky;
            bottom: .75rem;
            z-index: 25;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .75rem;
            padding: .75rem 1rem;
            margin-top: .75rem;
            border-radius: .75rem;
            background: var(--cbm-card-bg, #161b26);
            border: 1px solid var(--cbm-card-border, rgba(255,255,255,.12));
            box-shadow: 0 10px 26px rgba(0, 0, 0, .28);
        }
        /* Matrix Item x STA Cross-Tab */
        .aiec-matrix-wrap {
            overflow: auto;
            max-height: 70vh;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior-x: contain;
        }
        .aiec-matrix-table {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
            font-size: .8rem;
        }
        .aiec-matrix-table thead th {
            position: sticky;
            top: 0;
            z-index: 4;
            background: var(--cbm-card-bg, #222127);
            box-shadow: inset 0 -2px 0 var(--cbm-divider);
            padding: .62rem .55rem;
            text-align: center;
            vertical-align: middle;
        }
        .aiec-matrix-table thead tr.aiec-matrix-korhub-row th {
            top: 0;
            height: 2rem;
            padding: .32rem .55rem;
            font-size: .68rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            background: rgba(53, 91, 245, .14);
            color: var(--cbm-blue, #60a5fa);
            border-left: 1px solid var(--cbm-divider);
            box-shadow: inset 0 -1px 0 var(--cbm-divider);
            z-index: 5;
        }
        .aiec-matrix-table thead tr.aiec-matrix-sta-row th {
            top: 2rem;
            z-index: 4;
        }
        .aiec-matrix-table thead th[rowspan="2"] {
            top: 0;
        }
        .cbm-light .aiec-matrix-table thead th {
            background: #F4F5FB;
        }
        .cbm-light .aiec-matrix-table thead tr.aiec-matrix-korhub-row th {
            background: #E8EDFF;
            color: #1d4ed8;
        }
        .aiec-matrix-table th.aiec-matrix-no,
        .aiec-matrix-table td.aiec-matrix-no {
            position: sticky;
            left: 0;
            width: 3rem;
            min-width: 3rem;
            max-width: 3rem;
            text-align: center;
            background: var(--cbm-card-bg, #222127);
            z-index: 2;
        }
        .aiec-matrix-table th.aiec-matrix-no {
            z-index: 6;
        }
        .aiec-matrix-table th.aiec-matrix-item,
        .aiec-matrix-table td.aiec-matrix-item {
            position: sticky;
            left: 3rem;
            min-width: 14.5rem;
            max-width: 19rem;
            text-align: left;
            white-space: normal;
            background: var(--cbm-card-bg, #222127);
            border-right: 1px solid var(--cbm-divider);
            box-shadow: 4px 0 10px -6px rgba(0, 0, 0, .38);
            z-index: 2;
        }
        .aiec-matrix-table th.aiec-matrix-item {
            z-index: 6;
        }
        .cbm-light .aiec-matrix-table th.aiec-matrix-no,
        .cbm-light .aiec-matrix-table th.aiec-matrix-item {
            background: #F4F5FB;
        }
        .cbm-light .aiec-matrix-table td.aiec-matrix-no,
        .cbm-light .aiec-matrix-table td.aiec-matrix-item {
            background: #FFFFFF;
            box-shadow: 4px 0 10px -6px rgba(37, 41, 67, .12);
        }
        .aiec-matrix-table tbody tr:hover td.aiec-matrix-no,
        .aiec-matrix-table tbody tr:hover td.aiec-matrix-item {
            background: var(--cbm-card-bg-elevated, #2C2B33);
        }
        .cbm-light .aiec-matrix-table tbody tr:hover td.aiec-matrix-no,
        .cbm-light .aiec-matrix-table tbody tr:hover td.aiec-matrix-item {
            background: #F4F6FC;
        }
        .aiec-matrix-crit-row td {
            background: var(--cbm-card-bg-subtle, rgba(255,255,255,.04)) !important;
            padding: .48rem .65rem !important;
            border-top: 1px solid var(--cbm-divider);
            border-bottom: 1px solid var(--cbm-divider);
        }
        .aiec-matrix-crit-row td.aiec-matrix-no,
        .aiec-matrix-crit-row td.aiec-matrix-item {
            background: var(--cbm-card-bg-elevated, #2C2B33) !important;
        }
        .cbm-light .aiec-matrix-crit-row td {
            background: #F4F6FC !important;
        }
        .cbm-light .aiec-matrix-crit-row td.aiec-matrix-no,
        .cbm-light .aiec-matrix-crit-row td.aiec-matrix-item {
            background: #EEF1FA !important;
        }
        .aiec-matrix-sta-btn {
            background: transparent;
            border: 0;
            color: inherit;
            font: inherit;
            font-weight: 800;
            cursor: pointer;
            padding: .15rem .35rem;
            border-radius: .35rem;
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            gap: .08rem;
        }
        .aiec-matrix-sta-btn:hover {
            background: var(--cbm-nav-hover);
            color: var(--cbm-text);
        }
        .aiec-matrix-cell {
            text-align: right;
            padding: .35rem .45rem !important;
            min-width: 4.35rem;
        }
        .aiec-matrix-cell-btn {
            width: 100%;
            min-width: 3.4rem;
            padding: .28rem .45rem;
            border-radius: .42rem;
            border: 1px solid transparent;
            background: transparent;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            text-align: right;
            cursor: pointer;
            transition: transform .1s ease, border-color .15s ease, background .15s ease;
        }
        .aiec-matrix-cell-btn:hover {
            border-color: rgba(53, 91, 245, .5);
            background: rgba(53, 91, 245, .12);
        }
        .aiec-matrix-cell-btn.is-ready {
            color: #10b981;
            background: rgba(16, 185, 129, .1);
            border-color: rgba(16, 185, 129, .24);
        }
        .aiec-matrix-cell-btn.is-low {
            color: #f59e0b;
            background: rgba(245, 158, 11, .14);
            border-color: rgba(245, 158, 11, .35);
        }
        .aiec-matrix-cell-btn.is-zero {
            color: var(--cbm-text-muted);
            opacity: .55;
            font-weight: 500;
        }
        .aiec-matrix-cell-btn.is-usage {
            color: #f59e0b;
            background: rgba(245, 158, 11, .12);
            border-color: rgba(245, 158, 11, .28);
        }
        .aiec-matrix-cell-btn.is-stock-in {
            color: #38bdf8;
            background: rgba(56, 189, 248, .12);
            border-color: rgba(56, 189, 248, .28);
        }
        .aiec-matrix-total-col {
            text-align: right !important;
            font-weight: 900 !important;
            min-width: 5.5rem;
            border-left: 1px solid var(--cbm-divider);
            background: rgba(53, 91, 245, .05);
        }
        .aiec-matrix-table tfoot th,
        .aiec-matrix-table tfoot td {
            background: var(--cbm-card-bg-elevated, #2C2B33);
            border-top: 2px solid var(--cbm-divider);
            font-variant-numeric: tabular-nums;
        }
        .cbm-light .aiec-matrix-table tfoot th,
        .cbm-light .aiec-matrix-table tfoot td {
            background: #F4F5FB;
        }
        .aiec-matrix-toggles {
            display: flex;
            align-items: center;
            gap: .9rem;
            flex-wrap: wrap;
        }
        .aiec-matrix-toggle-lbl {
            display: inline-flex;
            align-items: center;
            gap: .38rem;
            font-size: .76rem;
            font-weight: 700;
            cursor: pointer;
            color: var(--cbm-text);
        }
        @media (max-width: 768px) {
            .aiec-desktop-table,
            .aiec-desktop-submit-bar { display: none; }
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
            .aiec-matrix-table th.aiec-matrix-no,
            .aiec-matrix-table td.aiec-matrix-no {
                display: none;
            }
            .aiec-matrix-table th.aiec-matrix-item,
            .aiec-matrix-table td.aiec-matrix-item {
                left: 0;
                min-width: 10.75rem;
                max-width: 12.5rem;
            }
        }
    </style>

    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-blue">
                @if(in_array($activeTab, ['compare', 'matrix'], true) && $canCompareAllStations)
                    Aircraft Cleaning &bull; {{ $isAllStationScope ? 'All Stations (' . count($stations) . ' STA)' : 'Multi-STA (' . count($stations) . ' STA)' }}
                @else
                    Aircraft Cleaning &bull; STA {{ $station }}
                @endif
            </div>
            <div class="mod-title">AIEC Stock Material</div>
            <div class="mod-subtitle">
                Kelola stok material AIEC per station, penambahan barang masuk, serta update stok akhir dengan kalkulasi usage harian otomatis tanpa batasan shift.
            </div>
        </div>
        <div class="mod-actions aiec-header-actions">
            @if(! in_array($activeTab, ['compare', 'matrix'], true))
                @if($canSwitchStation)
                    <select wire:model.live="station" class="cbm-select-control" aria-label="Pilih Station">
                        @foreach($stations as $staCode)
                            <option value="{{ $staCode }}">STA {{ $staCode }}</option>
                        @endforeach
                    </select>
                @else
                    <span class="mod-btn-outline" style="cursor:default;">STA {{ $station }}</span>
                @endif
            @endif

            @if($activeTab === 'stock')
                <button type="button" wire:click="syncMasterItems" class="mod-btn-outline" title="Tarik item baru dari Item Master ke STA ini">
                    Tarik Item Master
                </button>
                <button type="button" wire:click="openWhatsappModal" class="mod-btn-outline" style="color:#10b981;border-color:rgba(16,185,129,.35);">
                    Format WhatsApp
                </button>
                <button type="button" wire:click="exportExcel" wire:loading.attr="disabled" wire:target="exportExcel" class="mod-btn-outline" style="background:#107c41;color:#fff;border-color:#107c41;">
                    <span wire:loading.remove wire:target="exportExcel">Export Excel</span>
                    <span wire:loading wire:target="exportExcel">Mengekspor...</span>
                </button>
                <button type="button" wire:click="saveDailyUpdate" wire:loading.attr="disabled" wire:target="saveDailyUpdate,saveAllStocks" class="mod-btn-primary aiec-btn-span2">
                    <span wire:loading.remove wire:target="saveDailyUpdate,saveAllStocks">{{ $updateMode === 'stock_in' ? 'Submit Penambahan' : 'Submit Update & Usage' }}</span>
                    <span wire:loading wire:target="saveDailyUpdate,saveAllStocks">Menyimpan...</span>
                </button>
            @elseif($activeTab === 'matrix' && $canCompareAllStations)
                <button type="button" wire:click="exportMatrixExcel" wire:loading.attr="disabled" wire:target="exportMatrixExcel" class="mod-btn-outline aiec-btn-span2" style="background:#107c41;color:#fff;border-color:#107c41;">
                    <span wire:loading.remove wire:target="exportMatrixExcel">Export Excel Matrix</span>
                    <span wire:loading wire:target="exportMatrixExcel">Mengekspor...</span>
                </button>
            @elseif($activeTab === 'usage')
                <button type="button" wire:click="exportExcel" wire:loading.attr="disabled" wire:target="exportExcel" class="mod-btn-outline" style="background:#107c41;color:#fff;border-color:#107c41;">
                    <span wire:loading.remove wire:target="exportExcel">Export Excel</span>
                    <span wire:loading wire:target="exportExcel">Mengekspor...</span>
                </button>
            @elseif($activeTab === 'compare' && $canCompareAllStations)
                <button type="button" wire:click="exportCompareExcel" wire:loading.attr="disabled" wire:target="exportCompareExcel" class="mod-btn-outline" style="background:#107c41;color:#fff;border-color:#107c41;">
                    <span wire:loading.remove wire:target="exportCompareExcel">Export Excel Compare</span>
                    <span wire:loading wire:target="exportCompareExcel">Mengekspor...</span>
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
                Stock Material STA {{ $station }}
            </button>
            @if($canCompareAllStations)
                <button type="button" role="tab" aria-selected="{{ $activeTab === 'matrix' ? 'true' : 'false' }}" wire:click="setTab('matrix')" class="cbm-seg-btn {{ $activeTab === 'matrix' ? 'active' : '' }}">
                    {{ $isAllStationScope ? 'Matrix Stok All STA' : 'Matrix Stok STA ('.count($stations).')' }}
                </button>
            @endif
            <button type="button" role="tab" aria-selected="{{ $activeTab === 'usage' ? 'true' : 'false' }}" wire:click="setTab('usage')" class="cbm-seg-btn {{ $activeTab === 'usage' ? 'active' : '' }}">
                Usage Recap &amp; History
            </button>
            @if($canCompareAllStations)
                <button type="button" role="tab" aria-selected="{{ $activeTab === 'compare' ? 'true' : 'false' }}" wire:click="setTab('compare')" class="cbm-seg-btn {{ $activeTab === 'compare' ? 'active' : '' }}">
                    {{ $isAllStationScope ? 'Compare All STA' : 'Compare STA ('.count($stations).')' }}
                </button>
            @endif
            <button type="button" role="tab" aria-selected="{{ $activeTab === 'master' ? 'true' : 'false' }}" wire:click="setTab('master')" class="cbm-seg-btn {{ $activeTab === 'master' ? 'active' : '' }}">
                Item Master
            </button>
        </div>
    </div>

    {{-- ==================== TAB 1: STOCK MATERIAL PER STA ==================== --}}
    @if($activeTab === 'stock')
        <div class="mod-card aiec-mode-bar"
             x-data="{
                 parseDec(v) {
                     const n = parseFloat(String(v || '').replace(',', '.').replace(/[^0-9.\-]/g, ''));
                     return isNaN(n) || n < 0 ? 0 : Math.round(n * 100) / 100;
                 },
                 fmt(n) {
                     if (!n || n <= 0) return '0';
                     const r = Math.round(n * 100) / 100;
                     return Number.isInteger(r) ? String(r) : String(r).replace('.', ',');
                 }
             }">
            <div class="aiec-mode-left">
                <div>
                    <label class="mod-subtitle" style="display:block;font-size:.68rem;font-weight:800;text-transform:uppercase;margin-bottom:.2rem;">Tanggal Transaksi</label>
                    <input type="date" wire:model.live="logDate" class="cbm-input" style="font-weight:700;">
                </div>
                <div>
                    <label class="mod-subtitle" style="display:block;font-size:.68rem;font-weight:800;text-transform:uppercase;margin-bottom:.2rem;">Pilih Mode Update</label>
                    <div style="display:inline-flex;gap:.4rem;flex-wrap:wrap;">
                        <button type="button" wire:click="setUpdateMode('stock_in')" class="aiec-mode-btn {{ $updateMode === 'stock_in' ? 'is-active-in' : '' }}">
                            + Penambahan Stock In
                        </button>
                        <button type="button" wire:click="setUpdateMode('closing')" class="aiec-mode-btn {{ $updateMode === 'closing' ? 'is-active-closing' : '' }}">
                            Update Stok &amp; Usage
                        </button>
                    </div>
                </div>
            </div>
            <div class="mod-subtitle" style="font-size:.76rem;max-width:34rem;line-height:1.45;">
                @if($updateMode === 'stock_in')
                    <strong>Mode Penambahan:</strong> Isi kolom <strong>Tambah Qty</strong> saat ada barang masuk. Saldo stok dan Stock In harian otomatis bertambah.
                @else
                    <strong>Mode Update &amp; Usage:</strong> Hanya kolom <strong>Kepake (Usage)</strong> yang dapat diedit. <strong>Sisa Stok</strong> terkunci otomatis dari <em>(Opening + Stock In) - Usage</em>. Jika Opening &amp; Stock In = 0, silakan isi <strong>+ Penambahan Stock In</strong> terlebih dahulu.
                @endif
            </div>
        </div>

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
                {{ $updateMode === 'stock_in' ? 'Isi jumlah barang masuk pada kolom Tambah Qty lalu klik Submit Penambahan.' : 'Isi Kepake (Usage) atau centang NIL jika habis (Sisa Stok dihitung otomatis & terkunci), lalu klik Submit Update & Usage.' }}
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
                        <table class="mod-table" data-no-mobile-card style="font-size:.82rem;">
                            <thead>
                                <tr>
                                    @if($updateMode === 'stock_in')
                                        <th style="width:29%;">MATERIAL ITEM &amp; PART NUMBER</th>
                                        <th style="width:7%;">UNIT</th>
                                        <th style="width:8%;text-align:right;">OPENING</th>
                                        <th style="width:8%;text-align:right;">STOCK IN</th>
                                        <th style="width:10%;text-align:right;">TAMBAH QTY</th>
                                        <th style="width:8%;text-align:right;">EST. TOTAL</th>
                                        <th style="width:9%;text-align:center;">STATUS</th>
                                        <th style="width:12%;">NOTES</th>
                                        <th style="width:9%;text-align:right;">ACTION</th>
                                    @else
                                        <th style="width:24%;">MATERIAL ITEM &amp; PART NUMBER</th>
                                        <th style="width:6%;">UNIT</th>
                                        <th style="width:7%;text-align:right;">OPENING</th>
                                        <th style="width:7%;text-align:right;">STOCK IN</th>
                                        <th style="width:10%;text-align:right;">KEPAKE (USAGE)</th>
                                        <th style="width:10%;text-align:right;">SISA STOK</th>
                                        <th style="width:5%;text-align:center;">NIL</th>
                                        <th style="width:9%;text-align:center;">STATUS</th>
                                        <th style="width:13%;">NOTES</th>
                                        <th style="width:9%;text-align:right;">ACTION</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($stocks as $stock)
                                    @php
                                        $mat = $stock->material;
                                        $dailyLog = $dailyLogsByMat->get($stock->aiec_material_id);
                                        $openingVal = $dailyLog ? (float) $dailyLog->opening_qty : (float) ($openingByMat[$stock->aiec_material_id] ?? $stock->qty);
                                        $stockInVal = $dailyLog ? (float) $dailyLog->stock_in_qty : 0.0;
                                        $availableVal = round($openingVal + $stockInVal, 2);
                                        $closingVal = $dailyLog && $dailyLog->closing_qty !== null ? (float) $dailyLog->closing_qty : $availableVal;
                                        $usageVal = $dailyLog ? (float) $dailyLog->usage_qty : max(0.0, round($availableVal - $closingVal, 2));
                                        $editQtyStr = (string) ($stockEdits[$stock->id]['qty'] ?? ($closingVal <= 0.0 ? '0' : \App\Models\AiecMaterial::formatQty($closingVal)));
                                        $editUsageStr = (string) ($stockEdits[$stock->id]['usage_qty'] ?? ($usageVal <= 0.0 ? '0' : \App\Models\AiecMaterial::formatQty($usageVal)));
                                        $isNilRow = (bool) ($stockEdits[$stock->id]['is_nil'] ?? false);
                                        $minVal = (float) ($mat?->min_stock ?? 0);
                                        $isLow = $minVal > 0 && (float) $stock->qty > 0 && (float) $stock->qty < $minVal;
                                    @endphp
                                    <tr wire:key="stock-row-{{ $stock->id }}-{{ $updateMode }}-v{{ $editVersion }}"
                                        x-data="{
                                            itemName: @js($mat?->name ?? 'Item'),
                                            avail: {{ $availableVal }},
                                            minStock: {{ $minVal }},
                                            closingInput: @js($editQtyStr),
                                            usageInput: @js($editUsageStr),
                                            isNil: @js($isNilRow),
                                            addInput: '',
                                            parseDec(v) {
                                                const n = parseFloat(String(v || '').replace(',', '.').replace(/[^0-9.\-]/g, ''));
                                                return isNaN(n) || n < 0 ? 0 : Math.round(n * 100) / 100;
                                            },
                                            fmt(n) {
                                                if (!n || n <= 0) return '0';
                                                const r = Math.round(n * 100) / 100;
                                                return Number.isInteger(r) ? String(r) : String(r).replace('.', ',');
                                            },
                                            effectiveQty() {
                                                return this.isNil ? 0 : this.parseDec(this.closingInput);
                                            },
                                            onUsageAttempt(el) {
                                                if (el && typeof el.blur === 'function') {
                                                    el.blur();
                                                }
                                                this.usageInput = '0';
                                                if (el) el.value = '0';
                                                this.closingInput = '0';
                                                $wire.set('stockEdits.{{ $stock->id }}.usage_qty', '0', false);
                                                $wire.set('stockEdits.{{ $stock->id }}.qty', '0', false);
                                                this.warnEmptyStock(this.itemName);
                                            },
                                            toggleNil(checked) {
                                                if (this.avail <= 0) {
                                                    this.isNil = false;
                                                    this.closingInput = '0';
                                                    this.usageInput = '0';
                                                    $wire.set('stockEdits.{{ $stock->id }}.is_nil', false, false);
                                                    $wire.set('stockEdits.{{ $stock->id }}.qty', '0', false);
                                                    $wire.set('stockEdits.{{ $stock->id }}.usage_qty', '0', false);
                                                    this.warnEmptyStock(this.itemName);
                                                    return;
                                                }
                                                this.isNil = checked;
                                                if (checked) {
                                                    this.closingInput = '0';
                                                    this.usageInput = this.fmt(this.avail);
                                                    $wire.set('stockEdits.{{ $stock->id }}.is_nil', true, false);
                                                    $wire.set('stockEdits.{{ $stock->id }}.qty', '0', false);
                                                    $wire.set('stockEdits.{{ $stock->id }}.usage_qty', this.usageInput, false);
                                                } else {
                                                    this.usageInput = '0';
                                                    this.closingInput = this.fmt(this.avail);
                                                    $wire.set('stockEdits.{{ $stock->id }}.is_nil', false, false);
                                                    $wire.set('stockEdits.{{ $stock->id }}.qty', this.closingInput, false);
                                                    $wire.set('stockEdits.{{ $stock->id }}.usage_qty', '0', false);
                                                    this.$nextTick(() => this.$refs.usageQty?.focus());
                                                }
                                            },
                                            onUsageTyped(val, el) {
                                                if (this.avail <= 0) {
                                                    this.onUsageAttempt(el);
                                                    return;
                                                }
                                                const rawUsed = this.parseDec(val);
                                                let used = rawUsed;
                                                if (rawUsed > this.avail) {
                                                    used = this.avail;
                                                    this.usageInput = this.fmt(used);
                                                    if (el) el.value = this.usageInput;
                                                    $wire.set('stockEdits.{{ $stock->id }}.usage_qty', this.usageInput, false);
                                                } else {
                                                    this.usageInput = val;
                                                }
                                                const sisa = Math.max(0, Math.round((this.avail - used) * 100) / 100);
                                                this.closingInput = this.fmt(sisa);
                                                $wire.set('stockEdits.{{ $stock->id }}.qty', this.closingInput, false);
                                                if (sisa > 0 && this.isNil) {
                                                    this.isNil = false;
                                                    $wire.set('stockEdits.{{ $stock->id }}.is_nil', false, false);
                                                }
                                            }
                                        }">
                                        <td>
                                            <div style="font-weight:700;">{{ $mat?->name ?? '-' }}</div>
                                            @if($mat?->part_number)
                                                <div class="mod-subtitle" style="font-size:.74rem;font-family:monospace;">[{{ $mat->part_number }}]</div>
                                            @endif
                                            @if($isLow)
                                                <span class="mod-badge-open" style="font-size:.66rem;margin-top:.15rem;">Min {{ \App\Models\AiecMaterial::formatQty($minVal) }} {{ $mat?->unit }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span style="font-weight:700;font-size:.76rem;">{{ $mat?->unit ?? 'EA' }}</span>
                                        </td>
                                        <td style="text-align:right;font-weight:700;font-variant-numeric:tabular-nums;">
                                            {{ $openingVal > 0 ? \App\Models\AiecMaterial::formatQty($openingVal, true) : '0' }}
                                        </td>
                                        <td style="text-align:right;font-weight:700;color:{{ $stockInVal > 0 ? '#38bdf8' : 'var(--cbm-text-muted)' }};font-variant-numeric:tabular-nums;">
                                            {{ $stockInVal > 0 ? '+'.\App\Models\AiecMaterial::formatQty($stockInVal, true) : '0' }}
                                        </td>
                                        @if($updateMode === 'stock_in')
                                            <td style="text-align:right;">
                                                <input
                                                    type="text"
                                                    inputmode="decimal"
                                                    wire:model="stockEdits.{{ $stock->id }}.add_qty"
                                                    x-on:input="addInput = $event.target.value"
                                                    placeholder="0"
                                                    class="cbm-input aiec-qty-input"
                                                    aria-label="Tambah Qty {{ $mat?->name }}"
                                                >
                                            </td>
                                            <td style="text-align:right;font-weight:800;color:#10b981;font-variant-numeric:tabular-nums;">
                                                <span x-text="fmt(avail + parseDec(addInput))">{{ \App\Models\AiecMaterial::formatQty($availableVal, true) === 'NIL' ? '0' : \App\Models\AiecMaterial::formatQty($availableVal, true) }}</span>
                                            </td>
                                            <td style="text-align:center;white-space:nowrap;">
                                                <template x-if="(avail + parseDec(addInput)) <= 0">
                                                    <span class="mod-badge-open" style="font-size:.68rem;">NIL / HABIS</span>
                                                </template>
                                                <template x-if="(avail + parseDec(addInput)) > 0 && minStock > 0 && (avail + parseDec(addInput)) < minStock">
                                                    <span class="mod-badge-progress" style="font-size:.68rem;">LOW</span>
                                                </template>
                                                <template x-if="(avail + parseDec(addInput)) > 0 && (minStock <= 0 || (avail + parseDec(addInput)) >= minStock)">
                                                    <span class="mod-badge-closed" style="font-size:.68rem;">READY</span>
                                                </template>
                                            </td>
                                        @else
                                            <td style="text-align:right;">
                                                <input
                                                    x-ref="usageQty"
                                                    type="text"
                                                    inputmode="decimal"
                                                    wire:model="stockEdits.{{ $stock->id }}.usage_qty"
                                                    :readonly="avail <= 0"
                                                    :tabindex="avail <= 0 ? -1 : 0"
                                                    x-on:click="if (avail <= 0) { onUsageAttempt($event.target); }"
                                                    x-on:keydown="if (avail <= 0) { $event.preventDefault(); onUsageAttempt($event.target); }"
                                                    x-on:input="onUsageTyped($event.target.value, $event.target)"
                                                    :style="avail <= 0 ? 'opacity:.6;cursor:not-allowed;background:rgba(148,163,184,0.12);border-color:rgba(148,163,184,0.3);color:var(--cbm-text-muted);' : 'border-color:rgba(245,158,11,.45);color:#f59e0b;font-weight:700;'"
                                                    placeholder="0"
                                                    class="cbm-input aiec-qty-input"
                                                    aria-label="Kepake Usage {{ $mat?->name }}"
                                                >
                                            </td>
                                            <td style="text-align:right;">
                                                <input
                                                    x-ref="closingQty"
                                                    type="text"
                                                    :value="closingInput"
                                                    readonly
                                                    tabindex="-1"
                                                    style="cursor:not-allowed;opacity:.85;background:rgba(148,163,184,0.12);border-color:rgba(16,185,129,.25);color:#10b981;font-weight:700;"
                                                    placeholder="0"
                                                    class="cbm-input aiec-qty-input"
                                                    title="Sisa Stok dihitung otomatis dari (Opening + Stock In) - Usage"
                                                    aria-label="Sisa Stok {{ $mat?->name }} (Otomatis)"
                                                >
                                            </td>
                                            <td style="text-align:center;">
                                                <label :style="avail <= 0 ? 'cursor:not-allowed;opacity:.45;' : 'cursor:pointer;'" style="display:inline-flex;align-items:center;justify-content:center;gap:.25rem;" title="Centang jika stok kosong / NIL">
                                                    <input
                                                        type="checkbox"
                                                        wire:model="stockEdits.{{ $stock->id }}.is_nil"
                                                        :disabled="avail <= 0"
                                                        x-on:change="toggleNil($event.target.checked)"
                                                        style="width:1rem;height:1rem;accent-color:#ef4444;"
                                                        aria-label="Tandai NIL {{ $mat?->name }}"
                                                    >
                                                </label>
                                            </td>
                                            <td style="text-align:center;white-space:nowrap;">
                                                <template x-if="isNil || effectiveQty() <= 0">
                                                    <span class="mod-badge-open" style="font-size:.68rem;">NIL / HABIS</span>
                                                </template>
                                                <template x-if="!isNil && effectiveQty() > 0 && minStock > 0 && effectiveQty() < minStock">
                                                    <span class="mod-badge-progress" style="font-size:.68rem;">LOW</span>
                                                </template>
                                                <template x-if="!isNil && effectiveQty() > 0 && (minStock <= 0 || effectiveQty() >= minStock)">
                                                    <span class="mod-badge-closed" style="font-size:.68rem;">READY</span>
                                                </template>
                                            </td>
                                        @endif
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
                                $dailyLog = $dailyLogsByMat->get($stock->aiec_material_id);
                                $openingVal = $dailyLog ? (float) $dailyLog->opening_qty : (float) ($openingByMat[$stock->aiec_material_id] ?? $stock->qty);
                                $stockInVal = $dailyLog ? (float) $dailyLog->stock_in_qty : 0.0;
                                $availableVal = round($openingVal + $stockInVal, 2);
                                $closingVal = $dailyLog && $dailyLog->closing_qty !== null ? (float) $dailyLog->closing_qty : $availableVal;
                                $usageVal = $dailyLog ? (float) $dailyLog->usage_qty : max(0.0, round($availableVal - $closingVal, 2));
                                $qtyVal = (float) $stock->qty;
                                $minVal = (float) ($mat?->min_stock ?? 0);
                                $isLow = $minVal > 0 && $qtyVal > 0 && $qtyVal < $minVal;
                                $qtyDisplay = \App\Models\AiecMaterial::formatQty($qtyVal, true);
                                $isNilCard = (bool) ($stockEdits[$stock->id]['is_nil'] ?? false);
                                $mCardQtyStr = (string) ($stockEdits[$stock->id]['qty'] ?? ($closingVal <= 0.0 ? '0' : \App\Models\AiecMaterial::formatQty($closingVal)));
                                $mCardUsageStr = (string) ($stockEdits[$stock->id]['usage_qty'] ?? ($usageVal <= 0.0 ? '0' : \App\Models\AiecMaterial::formatQty($usageVal)));
                            @endphp
                            <div class="aiec-mcard"
                                 wire:key="stock-mcard-{{ $stock->id }}-{{ $updateMode }}-v{{ $editVersion }}"
                                 x-data="{
                                     itemName: @js($mat?->name ?? 'Item'),
                                     avail: {{ $availableVal }},
                                     isNil: @js($isNilCard),
                                     closingInput: @js($mCardQtyStr),
                                     usageInput: @js($mCardUsageStr),
                                     parseDec(v) {
                                         const n = parseFloat(String(v || '').replace(',', '.').replace(/[^0-9.\-]/g, ''));
                                         return isNaN(n) || n < 0 ? 0 : Math.round(n * 100) / 100;
                                     },
                                     fmt(n) {
                                         if (!n || n <= 0) return '0';
                                         const r = Math.round(n * 100) / 100;
                                         return Number.isInteger(r) ? String(r) : String(r).replace('.', ',');
                                     },
                                     onUsageAttempt(el) {
                                         if (el && typeof el.blur === 'function') {
                                             el.blur();
                                         }
                                         this.usageInput = '0';
                                         if (el) el.value = '0';
                                         this.closingInput = '0';
                                         $wire.set('stockEdits.{{ $stock->id }}.usage_qty', '0', false);
                                         $wire.set('stockEdits.{{ $stock->id }}.qty', '0', false);
                                         this.warnEmptyStock(this.itemName);
                                     },
                                     toggleNil(checked) {
                                         if (this.avail <= 0) {
                                             this.isNil = false;
                                             this.closingInput = '0';
                                             this.usageInput = '0';
                                             $wire.set('stockEdits.{{ $stock->id }}.is_nil', false, false);
                                             $wire.set('stockEdits.{{ $stock->id }}.qty', '0', false);
                                             $wire.set('stockEdits.{{ $stock->id }}.usage_qty', '0', false);
                                             this.warnEmptyStock(this.itemName);
                                             return;
                                         }
                                         this.isNil = checked;
                                         if (checked) {
                                             this.closingInput = '0';
                                             this.usageInput = this.fmt(this.avail);
                                             $wire.set('stockEdits.{{ $stock->id }}.is_nil', true, false);
                                             $wire.set('stockEdits.{{ $stock->id }}.qty', '0', false);
                                             $wire.set('stockEdits.{{ $stock->id }}.usage_qty', this.usageInput, false);
                                         } else {
                                             this.usageInput = '0';
                                             this.closingInput = this.fmt(this.avail);
                                             $wire.set('stockEdits.{{ $stock->id }}.is_nil', false, false);
                                             $wire.set('stockEdits.{{ $stock->id }}.qty', this.closingInput, false);
                                             $wire.set('stockEdits.{{ $stock->id }}.usage_qty', '0', false);
                                             this.$nextTick(() => this.$refs.mUsageQty?.focus());
                                         }
                                     },
                                     onUsageTyped(val, el) {
                                         if (this.avail <= 0) {
                                             this.onUsageAttempt(el);
                                             return;
                                         }
                                         const rawUsed = this.parseDec(val);
                                         let used = rawUsed;
                                         if (rawUsed > this.avail) {
                                             used = this.avail;
                                             this.usageInput = this.fmt(used);
                                             if (el) el.value = this.usageInput;
                                             $wire.set('stockEdits.{{ $stock->id }}.usage_qty', this.usageInput, false);
                                         } else {
                                             this.usageInput = val;
                                         }
                                         const sisa = Math.max(0, Math.round((this.avail - used) * 100) / 100);
                                         this.closingInput = this.fmt(sisa);
                                         $wire.set('stockEdits.{{ $stock->id }}.qty', this.closingInput, false);
                                         if (sisa > 0 && this.isNil) {
                                             this.isNil = false;
                                             $wire.set('stockEdits.{{ $stock->id }}.is_nil', false, false);
                                         }
                                     }
                                 }">
                                <div class="aiec-mcard-head">
                                    <div style="min-width:0;">
                                        <div style="font-weight:700;font-size:.84rem;word-break:break-word;">{{ $mat?->name ?? '-' }}</div>
                                        @if($mat?->part_number)
                                            <div class="mod-subtitle" style="font-size:.72rem;font-family:monospace;">[{{ $mat->part_number }}]</div>
                                        @endif
                                        <div class="mod-subtitle" style="font-size:.7rem;margin-top:.15rem;">
                                            Open: <strong>{{ $openingVal > 0 ? \App\Models\AiecMaterial::formatQty($openingVal, true) : '0' }}</strong>
                                            &bull; In: <strong style="color:#38bdf8;">{{ $stockInVal > 0 ? '+'.\App\Models\AiecMaterial::formatQty($stockInVal, true) : '0' }}</strong>
                                            &bull; Use: <strong style="color:#f59e0b;" x-text="usageInput">{{ $usageVal > 0 ? \App\Models\AiecMaterial::formatQty($usageVal, true) : '0' }}</strong>
                                        </div>
                                        @if($isLow)
                                            <span class="mod-badge-open" style="font-size:.66rem;margin-top:.15rem;">Min {{ \App\Models\AiecMaterial::formatQty($minVal) }} {{ $mat?->unit }}</span>
                                        @endif
                                    </div>
                                    <span :class="(isNil || parseDec(closingInput) <= 0) ? 'mod-badge-open' : 'mod-badge-closed'" style="font-weight:700;font-size:.72rem;white-space:nowrap;" x-text="(isNil || parseDec(closingInput) <= 0) ? 'NIL / HABIS' : 'READY'">
                                        {{ ($isNilCard || $qtyVal <= 0) ? 'NIL / HABIS' : $qtyDisplay.' '.$mat?->unit }}
                                    </span>
                                </div>
                                @if($updateMode === 'closing')
                                <label :style="avail <= 0 ? 'cursor:not-allowed;opacity:.5;' : 'cursor:pointer;'" style="display:inline-flex;align-items:center;gap:.4rem;font-size:.76rem;font-weight:700;margin-bottom:.5rem;color:{{ $isNilCard ? '#ef4444' : 'var(--cbm-text-muted)' }};">
                                    <input
                                        type="checkbox"
                                        wire:model="stockEdits.{{ $stock->id }}.is_nil"
                                        :disabled="avail <= 0"
                                        x-on:change="toggleNil($event.target.checked)"
                                        style="width:1rem;height:1rem;accent-color:#ef4444;"
                                    >
                                    <span>Tandai Stok NIL / Habis</span>
                                </label>
                                @endif
                                @if($updateMode === 'stock_in')
                                    <div class="aiec-mcard-grid" style="margin-bottom:.55rem;">
                                        <div>
                                            <label class="mod-subtitle" style="display:block;font-size:.7rem;margin-bottom:.15rem;">Tambah {{ $mat?->unit }}</label>
                                            <input type="text" inputmode="decimal" wire:model="stockEdits.{{ $stock->id }}.add_qty" placeholder="0" class="cbm-input aiec-mcard-input" style="font-weight:700;">
                                        </div>
                                        <div>
                                            <label class="mod-subtitle" style="display:block;font-size:.7rem;margin-bottom:.15rem;">Catatan</label>
                                            <input type="text" wire:model="stockEdits.{{ $stock->id }}.note" class="cbm-input aiec-mcard-input" placeholder="Catatan...">
                                        </div>
                                    </div>
                                @else
                                    <div class="aiec-mcard-grid" style="margin-bottom:.45rem;">
                                        <div>
                                            <label class="mod-subtitle" style="display:block;font-size:.7rem;margin-bottom:.15rem;color:#f59e0b;font-weight:700;">Kepake / Usage ({{ $mat?->unit }})</label>
                                            <input
                                                x-ref="mUsageQty"
                                                type="text"
                                                inputmode="decimal"
                                                wire:model="stockEdits.{{ $stock->id }}.usage_qty"
                                                :readonly="avail <= 0"
                                                :tabindex="avail <= 0 ? -1 : 0"
                                                x-on:click="if (avail <= 0) { onUsageAttempt($event.target); }"
                                                x-on:keydown="if (avail <= 0) { $event.preventDefault(); onUsageAttempt($event.target); }"
                                                x-on:input="onUsageTyped($event.target.value, $event.target)"
                                                :style="avail <= 0 ? 'font-weight:700;opacity:.6;cursor:not-allowed;background:rgba(148,163,184,0.12);border-color:rgba(148,163,184,0.3);color:var(--cbm-text-muted);' : 'font-weight:700;border-color:rgba(245,158,11,.45);color:#f59e0b;'"
                                                placeholder="0"
                                                class="cbm-input aiec-mcard-input">
                                        </div>
                                        <div>
                                            <label class="mod-subtitle" style="display:block;font-size:.7rem;margin-bottom:.15rem;color:#10b981;font-weight:700;">Sisa Stok ({{ $mat?->unit }}) &bull; Otomatis</label>
                                            <input
                                                x-ref="mClosingQty"
                                                type="text"
                                                :value="closingInput"
                                                readonly
                                                tabindex="-1"
                                                style="font-weight:700;cursor:not-allowed;opacity:.85;background:rgba(148,163,184,0.12);border-color:rgba(16,185,129,.25);color:#10b981;"
                                                placeholder="0"
                                                class="cbm-input aiec-mcard-input">
                                        </div>
                                    </div>
                                    <div style="margin-bottom:.55rem;">
                                        <label class="mod-subtitle" style="display:block;font-size:.7rem;margin-bottom:.15rem;">Catatan</label>
                                        <input type="text" wire:model="stockEdits.{{ $stock->id }}.note" class="cbm-input aiec-mcard-input" placeholder="Catatan...">
                                    </div>
                                @endif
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

        {{-- Sticky Submit Bar for Desktop Stock Editing --}}
        <div class="aiec-desktop-submit-bar">
            <div style="display:flex;align-items:center;gap:.65rem;flex-wrap:wrap;">
                <span class="mod-badge-closed" style="font-size:.74rem;">STA {{ $station }} &bull; {{ $logDate }}</span>
                <span class="mod-subtitle" style="font-size:.78rem;">
                    {{ $updateMode === 'stock_in' ? 'Mode Penambahan Stock In' : 'Mode Update Stok & Usage' }}
                </span>
            </div>
            <div style="display:flex;align-items:center;gap:.55rem;">
                <button type="button" wire:click="openWhatsappModal" class="mod-btn-outline" style="color:#10b981;border-color:rgba(16,185,129,.35);">
                    Format WhatsApp
                </button>
                <button type="button" wire:click="saveDailyUpdate" wire:loading.attr="disabled" wire:target="saveDailyUpdate,saveAllStocks" class="mod-btn-primary">
                    <span wire:loading.remove wire:target="saveDailyUpdate,saveAllStocks">{{ $updateMode === 'stock_in' ? 'Submit Penambahan' : 'Submit Update & Usage' }}</span>
                    <span wire:loading wire:target="saveDailyUpdate,saveAllStocks">Menyimpan...</span>
                </button>
            </div>
        </div>

        {{-- Sticky Bottom Bar for Mobile Stock Editing --}}
        <div class="aiec-mobile-sticky-bar">
            <button type="button" wire:click="openWhatsappModal" class="mod-btn-outline" style="width:100%;color:#10b981;border-color:rgba(16,185,129,.35);padding:.5rem .65rem;font-size:.8rem;">
                Format WhatsApp
            </button>
            <button type="button" wire:click="saveDailyUpdate" wire:loading.attr="disabled" wire:target="saveDailyUpdate,saveAllStocks" class="mod-btn-primary" style="width:100%;padding:.5rem .75rem;font-size:.8rem;">
                <span wire:loading.remove wire:target="saveDailyUpdate,saveAllStocks">{{ $updateMode === 'stock_in' ? 'Submit Penambahan' : 'Submit Update & Usage' }}</span>
                <span wire:loading wire:target="saveDailyUpdate,saveAllStocks">Menyimpan...</span>
            </button>
        </div>

    {{-- ==================== TAB 1B: MATRIX ITEM x STA ==================== --}}
    @elseif($activeTab === 'matrix' && $canCompareAllStations && is_array($matrixData))
        @php
            $mStations = $matrixData['stations'];
            $mKorhubGroups = $matrixData['korhub_groups'] ?? [];
            $mGroupedRows = $matrixData['grouped_rows'];
            $mStationTotals = $matrixData['station_totals'];
            $mSummary = $matrixData['summary'];
            $mMetric = $matrixData['metric'];
            $fmtMatrixNum = static function (float $val): string {
                if ($val <= 0.0) {
                    return '0';
                }
                $formatted = \App\Models\AiecMaterial::formatQty($val, true);

                return $formatted === 'NIL' ? '0' : $formatted;
            };
            $metricLabel = match ($mMetric) {
                'usage' => 'Pemakaian (Usage)',
                'stock_in' => 'Barang Masuk (Stock In)',
                default => 'Stok Saat Ini',
            };
        @endphp

        <div class="mod-card aiec-mode-bar">
            <div class="aiec-mode-left">
                <div>
                    <label class="mod-subtitle" style="display:block;font-size:.68rem;font-weight:800;text-transform:uppercase;margin-bottom:.2rem;">Nilai Sel Tabel</label>
                    <div style="display:inline-flex;gap:.4rem;flex-wrap:wrap;">
                        <button type="button" wire:click="setMatrixMetric('stock')" class="aiec-mode-btn {{ $matrixMetric === 'stock' ? 'is-active-closing' : '' }}">
                            Stok Saat Ini
                        </button>
                        <button type="button" wire:click="setMatrixMetric('usage')" class="aiec-mode-btn {{ $matrixMetric === 'usage' ? 'is-active-in' : '' }}">
                            Usage
                        </button>
                        <button type="button" wire:click="setMatrixMetric('stock_in')" class="aiec-mode-btn {{ $matrixMetric === 'stock_in' ? 'is-active-in' : '' }}">
                            Stock In
                        </button>
                    </div>
                </div>
                @if($matrixMetric !== 'stock')
                    <div>
                        <label class="mod-subtitle" style="display:block;font-size:.68rem;font-weight:800;text-transform:uppercase;margin-bottom:.2rem;">Periode</label>
                        <select wire:model.live="matrixPeriod" class="cbm-select-control" aria-label="Periode Matrix">
                            <option value="daily">Daily (Hari Ini)</option>
                            <option value="weekly">Weekly (Minggu Ini)</option>
                            <option value="monthly">Monthly (Bulan Ini)</option>
                            <option value="quarterly">Quarterly</option>
                            <option value="yearly">Yearly</option>
                        </select>
                    </div>
                @endif
            </div>
            <div class="mod-subtitle" style="font-size:.76rem;max-width:34rem;line-height:1.45;">
                <strong>Matrix Item &times; STA:</strong> Item material disusun ke bawah dan kode STA ke kanan. Klik angka pada sel mana pun untuk quick-edit usage/catatan STA tersebut (Sisa Stok otomatis terkunci), atau klik kode STA di header untuk membuka tab STA.
            </div>
        </div>

        <div class="mod-card aiec-filter-bar">
            <div class="aiec-filter-controls">
                <input type="search" wire:model.live.debounce.250ms="matrixSearch" class="cbm-input aiec-search-input" placeholder="Cari item (misal MAJUN), part number, atau STA...">
                <select wire:model.live="matrixCriteriaFilter" class="cbm-select-control" aria-label="Filter Kriteria Matrix">
                    <option value="">Semua Kriteria</option>
                    @foreach($criteriaList as $crit)
                        <option value="{{ $crit }}">{{ $crit }}</option>
                    @endforeach
                </select>
                @if(count($matrixKorhubOptions) > 1)
                    <select wire:model.live="matrixKorhubFilter" class="cbm-select-control" aria-label="Filter Korhub Matrix">
                        <option value="">Semua Korhub ({{ count($stations) }} STA)</option>
                        @foreach($matrixKorhubOptions as $khName => $khStations)
                            <option value="{{ $khName }}">{{ $khName }} ({{ count($khStations) }} STA)</option>
                        @endforeach
                    </select>
                @endif
            </div>
            <div class="aiec-matrix-toggles">
                <label class="aiec-matrix-toggle-lbl">
                    <input type="checkbox" wire:model.live="matrixOnlyFilledStations" style="width:1rem;height:1rem;accent-color:#355BF5;">
                    <span>Hanya STA terisi</span>
                </label>
                <label class="aiec-matrix-toggle-lbl">
                    <input type="checkbox" wire:model.live="matrixOnlyNonZeroItems" style="width:1rem;height:1rem;accent-color:#355BF5;">
                    <span>Hanya item &gt; 0</span>
                </label>
                @if($matrixMetric !== 'stock')
                    <span class="mod-badge-closed" style="font-size:.72rem;">{{ $matrixPeriodLabel }}</span>
                @endif
            </div>
        </div>

        <div class="aiec-stat-grid">
            <div class="mod-card" style="padding:.9rem 1.05rem;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:var(--cbm-text-muted);">Total Item Material</div>
                <div class="aiec-stat-val" style="font-size:1.65rem;font-weight:900;margin-top:.15rem;">{{ $mSummary['total_items'] }}</div>
                <div class="mod-subtitle">{{ $mSummary['items_with_value'] }} item bernilai &gt; 0</div>
            </div>
            <div class="mod-card" style="padding:.9rem 1.05rem;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:#38bdf8;">Kolom Station (STA)</div>
                <div class="aiec-stat-val" style="font-size:1.65rem;font-weight:900;color:#38bdf8;margin-top:.15rem;">{{ $mSummary['total_stations'] }}</div>
                <div class="mod-subtitle">{{ $mSummary['stations_with_value'] }} STA terisi {{ $matrixMetric === 'stock' ? 'stok' : $matrixMetric }}</div>
            </div>
            <div class="mod-card" style="padding:.9rem 1.05rem;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:#10b981;">Total Akumulasi</div>
                <div class="aiec-stat-val" style="font-size:1.65rem;font-weight:900;color:#10b981;margin-top:.15rem;">{{ $fmtMatrixNum((float) $mSummary['grand_total']) }}</div>
                <div class="mod-subtitle">{{ $metricLabel }} seluruh kolom STA</div>
            </div>
            <div class="mod-card" style="padding:.9rem 1.05rem;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:#f59e0b;">Stok Below Min</div>
                <div class="aiec-stat-val" style="font-size:1.65rem;font-weight:900;color:#f59e0b;margin-top:.15rem;">{{ $mSummary['low_cells'] }}</div>
                <div class="mod-subtitle">Sel STA di bawah minimum stok</div>
            </div>
        </div>

        <div class="mod-card">
            <div class="mod-toolbar" style="justify-content:space-between;flex-wrap:wrap;gap:.5rem;">
                <div>
                    <strong>Matrix {{ $metricLabel }} &mdash; Item ke Bawah &times; STA ke Kanan</strong>
                    <div class="mod-subtitle" style="font-size:.76rem;">
                        Menampilkan {{ $mSummary['total_items'] }} item material melintasi {{ count($mStations) }} STA. Geser tabel ke kanan untuk melihat semua STA.
                    </div>
                </div>
                <span class="mod-badge-closed" style="font-size:.74rem;">{{ count($mStations) }} STA &times; {{ $mSummary['total_items'] }} Item</span>
            </div>

            @if(empty($mStations) || empty($mGroupedRows))
                <div class="mod-empty" style="padding:1.75rem;">
                    <div class="mod-empty-title">Tidak ada data matrix yang cocok dengan filter</div>
                    <div class="mod-subtitle">Ubah kata kunci pencarian, kriteria, atau matikan filter "Hanya STA terisi" / "Hanya item &gt; 0".</div>
                </div>
            @else
                <div class="mod-table-wrap aiec-matrix-wrap">
                    <table class="mod-table mod-table-pivot aiec-matrix-table">
                        <thead>
                            @if(!empty($mKorhubGroups))
                                <tr class="aiec-matrix-korhub-row">
                                    <th rowspan="2" class="aiec-matrix-no">NO</th>
                                    <th rowspan="2" class="aiec-matrix-item">MATERIAL ITEM</th>
                                    @foreach($mKorhubGroups as $khGroup)
                                        <th colspan="{{ $khGroup['colspan'] }}" class="aiec-matrix-korhub-th" title="{{ $khGroup['korhub'] }}: {{ implode(', ', $khGroup['stations']) }}">
                                            {{ $khGroup['korhub'] }}
                                        </th>
                                    @endforeach
                                    <th rowspan="2" class="aiec-matrix-total-col">TOTAL</th>
                                </tr>
                                <tr class="aiec-matrix-sta-row">
                                    @foreach($mStations as $staCode)
                                        @php
                                            $staFilled = (int) ($mStationTotals[$staCode]['filled_items'] ?? 0);
                                        @endphp
                                        <th>
                                            <button type="button" wire:click="inspectStation('{{ $staCode }}')" class="aiec-matrix-sta-btn" title="Buka tab Stock Material STA {{ $staCode }}">
                                                <span>{{ $staCode }}</span>
                                                <span style="font-size:.62rem;font-weight:600;color:var(--cbm-text-muted);">{{ $staFilled }} item</span>
                                            </button>
                                        </th>
                                    @endforeach
                                </tr>
                            @else
                                <tr>
                                    <th class="aiec-matrix-no">NO</th>
                                    <th class="aiec-matrix-item">MATERIAL ITEM</th>
                                    @foreach($mStations as $staCode)
                                        @php
                                            $staFilled = (int) ($mStationTotals[$staCode]['filled_items'] ?? 0);
                                        @endphp
                                        <th>
                                            <button type="button" wire:click="inspectStation('{{ $staCode }}')" class="aiec-matrix-sta-btn" title="Buka tab Stock Material STA {{ $staCode }}">
                                                <span>{{ $staCode }}</span>
                                                <span style="font-size:.62rem;font-weight:600;color:var(--cbm-text-muted);">{{ $staFilled }} item</span>
                                            </button>
                                        </th>
                                    @endforeach
                                    <th class="aiec-matrix-total-col">TOTAL</th>
                                </tr>
                            @endif
                        </thead>
                        <tbody>
                            @php $rowNo = 1; @endphp
                            @foreach($mGroupedRows as $critName => $critRows)
                                <tr class="aiec-matrix-crit-row" wire:key="matrix-crit-{{ md5($critName) }}">
                                    <td class="aiec-matrix-no"></td>
                                    <td class="aiec-matrix-item">
                                        <strong style="font-size:.74rem;letter-spacing:.04em;">{{ $critName }}</strong>
                                        <span class="mod-subtitle" style="font-size:.7rem;margin-left:.35rem;">({{ count($critRows) }})</span>
                                    </td>
                                    <td colspan="{{ count($mStations) + 1 }}"></td>
                                </tr>
                                @foreach($critRows as $mRow)
                                    @php
                                        $minVal = (float) ($mRow['min_stock'] ?? 0);
                                    @endphp
                                    <tr wire:key="matrix-row-{{ $mRow['material_id'] }}">
                                        <td class="aiec-matrix-no mod-subtitle">{{ $rowNo++ }}</td>
                                        <td class="aiec-matrix-item">
                                            <div style="font-weight:700;font-size:.79rem;line-height:1.25;">{{ $mRow['name'] }}</div>
                                            <div style="display:flex;align-items:center;gap:.35rem;flex-wrap:wrap;margin-top:.12rem;">
                                                <span class="mod-subtitle" style="font-size:.69rem;font-weight:700;">{{ $mRow['unit'] }}</span>
                                                @if($mRow['part_number'])
                                                    <span class="mod-subtitle" style="font-size:.68rem;font-family:monospace;">[{{ $mRow['part_number'] }}]</span>
                                                @endif
                                                @if($minVal > 0)
                                                    <span class="mod-badge-open" style="font-size:.6rem;padding:.05rem .35rem;">Min {{ $fmtMatrixNum($minVal) }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        @foreach($mStations as $staCode)
                                            @php
                                                $val = (float) ($mRow['values'][$staCode] ?? 0.0);
                                                $stockVal = (float) ($mRow['stock_values'][$staCode] ?? 0.0);
                                                $isLowCell = $mMetric === 'stock' && $minVal > 0 && $stockVal > 0 && $stockVal < $minVal;
                                                $btnClass = 'aiec-matrix-cell-btn ';
                                                if ($val <= 0.0) {
                                                    $btnClass .= 'is-zero';
                                                } elseif ($mMetric === 'usage') {
                                                    $btnClass .= 'is-usage';
                                                } elseif ($mMetric === 'stock_in') {
                                                    $btnClass .= 'is-stock-in';
                                                } elseif ($isLowCell) {
                                                    $btnClass .= 'is-low';
                                                } else {
                                                    $btnClass .= 'is-ready';
                                                }
                                            @endphp
                                            <td class="aiec-matrix-cell">
                                                <button
                                                    type="button"
                                                    wire:click="openMatrixCellModal('{{ $staCode }}', {{ $mRow['material_id'] }})"
                                                    class="{{ $btnClass }}"
                                                    title="{{ $mRow['name'] }} &bull; STA {{ $staCode }}: {{ $fmtMatrixNum($val) }} {{ $mRow['unit'] }} (klik untuk edit stok STA {{ $staCode }})"
                                                >
                                                    {{ $fmtMatrixNum($val) }}
                                                </button>
                                            </td>
                                        @endforeach
                                        <td class="aiec-matrix-total-col">
                                            <span>{{ $fmtMatrixNum((float) $mRow['row_total']) }}</span>
                                            <span class="mod-subtitle" style="font-size:.68rem;font-weight:600;margin-left:.18rem;">{{ $mRow['unit'] }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th class="aiec-matrix-no"></th>
                                <th class="aiec-matrix-item">
                                    <strong>TOTAL ({{ $mSummary['total_items'] }} ITEM)</strong>
                                </th>
                                @foreach($mStations as $staCode)
                                    @php
                                        $colStats = $mStationTotals[$staCode] ?? ['sum' => 0.0, 'filled_items' => 0];
                                    @endphp
                                    <td style="text-align:right;padding:.65rem .55rem;">
                                        <div>{{ $fmtMatrixNum((float) $colStats['sum']) }}</div>
                                        <div class="mod-subtitle" style="font-size:.66rem;font-weight:600;">{{ $colStats['filled_items'] }} terisi</div>
                                    </td>
                                @endforeach
                                <td class="aiec-matrix-total-col" style="padding:.65rem .75rem;">
                                    {{ $fmtMatrixNum((float) $mSummary['grand_total']) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>

    {{-- ==================== TAB 2: USAGE RECAP & HISTORY ==================== --}}
    @elseif($activeTab === 'usage')
        <div class="aiec-usage-stat-grid">
            <div class="mod-card" style="padding:.95rem 1.05rem;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:#38bdf8;">Total Stock In</div>
                <div style="font-size:1.75rem;font-weight:900;color:#38bdf8;margin-top:.15rem;">
                    +{{ \App\Models\AiecMaterial::formatQty($dailyUsageSummary['total_stock_in'], true) === 'NIL' ? '0' : \App\Models\AiecMaterial::formatQty($dailyUsageSummary['total_stock_in'], true) }}
                </div>
                <div class="mod-subtitle">Penambahan barang periode {{ $usagePeriodLabel }}</div>
            </div>
            <div class="mod-card" style="padding:.95rem 1.05rem;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:#f59e0b;">Total Daily Usage</div>
                <div style="font-size:1.75rem;font-weight:900;color:#f59e0b;margin-top:.15rem;">
                    {{ \App\Models\AiecMaterial::formatQty($dailyUsageSummary['total_usage'], true) === 'NIL' ? '0' : \App\Models\AiecMaterial::formatQty($dailyUsageSummary['total_usage'], true) }}
                </div>
                <div class="mod-subtitle">{{ $dailyUsageSummary['items_used'] }} item terpakai &bull; {{ $dailyUsageSummary['days_recorded'] }} hari</div>
            </div>
            <div class="mod-card" style="padding:.95rem 1.05rem;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:#10b981;margin-bottom:.35rem;">Top Material Used</div>
                @if(empty($dailyUsageSummary['top_items']))
                    <div class="mod-subtitle">Belum ada pemakaian pada periode ini.</div>
                @else
                    @foreach($dailyUsageSummary['top_items'] as $top)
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
                <strong>Daily Stock &amp; Usage Recap &mdash; {{ $usagePeriodLabel }}</strong>
                <div class="aiec-filter-controls" style="flex:0 1 auto;">
                    <select wire:model.live="usagePeriod" class="cbm-select-control" aria-label="Periode Usage">
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                        <option value="quarterly">Quarterly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                    <input type="search" wire:model.live.debounce.250ms="usageSearch" class="cbm-input aiec-search-input" placeholder="Cari item, part number, PIC, catatan...">
                </div>
            </div>

            @if($dailyRecapLogs->isEmpty())
                <div class="mod-empty" style="padding:1.5rem;">
                    <div class="mod-empty-title">Belum ada catatan mutasi stok &amp; usage harian di STA {{ $station }}</div>
                    <div class="mod-subtitle">Lakukan penambahan Stock In atau update Closing Stok pada tab Stock Material STA {{ $station }}.</div>
                </div>
            @else
                <div class="mod-table-wrap aiec-desktop-table">
                    <table class="mod-table" data-no-mobile-card style="font-size:.82rem;">
                        <thead>
                            <tr>
                                <th>DATE</th>
                                <th>CRITERIA</th>
                                <th>MATERIAL ITEM</th>
                                <th style="text-align:right;">OPENING</th>
                                <th style="text-align:right;">STOCK IN</th>
                                <th style="text-align:right;">CLOSING</th>
                                <th style="text-align:right;">USAGE</th>
                                <th>PIC IN / CLOSING</th>
                                <th>NOTES</th>
                                <th style="text-align:right;">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($dailyRecapLogs as $dLog)
                                <tr wire:key="daily-recap-row-{{ $dLog->id }}">
                                    <td style="white-space:nowrap;">{{ $dLog->log_date?->format('d M Y') }}</td>
                                    <td class="mod-subtitle">{{ $dLog->material?->criteria ?? '-' }}</td>
                                    <td>
                                        <strong>{{ $dLog->material?->name ?? '-' }}</strong>
                                        @if($dLog->material?->part_number)
                                            <div class="mod-subtitle" style="font-size:.72rem;font-family:monospace;">[{{ $dLog->material->part_number }}]</div>
                                        @endif
                                    </td>
                                    <td style="text-align:right;">{{ (float) $dLog->opening_qty > 0 ? \App\Models\AiecMaterial::formatQty((float) $dLog->opening_qty, true) : '0' }}</td>
                                    <td style="text-align:right;color:{{ (float) $dLog->stock_in_qty > 0 ? '#38bdf8' : 'var(--cbm-text-muted)' }};font-weight:700;">
                                        {{ (float) $dLog->stock_in_qty > 0 ? '+'.\App\Models\AiecMaterial::formatQty((float) $dLog->stock_in_qty, true) : '0' }}
                                    </td>
                                    <td style="text-align:right;font-weight:700;">
                                        {{ $dLog->closing_qty !== null ? ((float) $dLog->closing_qty > 0 ? \App\Models\AiecMaterial::formatQty((float) $dLog->closing_qty, true) : 'NIL') : '-' }}
                                    </td>
                                    <td style="text-align:right;font-weight:800;color:{{ (float) $dLog->usage_qty > 0 ? '#f59e0b' : 'var(--cbm-text-muted)' }};">
                                        {{ (float) $dLog->usage_qty > 0 ? \App\Models\AiecMaterial::formatQty((float) $dLog->usage_qty, true).' '.($dLog->material?->unit ?? '') : '0' }}
                                    </td>
                                    <td class="mod-subtitle" style="font-size:.75rem;">
                                        @if($dLog->stockInUser)
                                            <div>In: {{ $dLog->stockInUser->name }}</div>
                                        @endif
                                        @if($dLog->closingUser)
                                            <div>Close: {{ $dLog->closingUser->name }}</div>
                                        @endif
                                        @if(! $dLog->stockInUser && ! $dLog->closingUser)
                                            -
                                        @endif
                                    </td>
                                    <td class="mod-subtitle">{{ $dLog->note ?: '-' }}</td>
                                    <td style="text-align:right;white-space:nowrap;">
                                        <button type="button" wire:click="deleteDailyLog({{ $dLog->id }})" wire:loading.attr="disabled" wire:target="deleteDailyLog({{ $dLog->id }})" wire:confirm="Hapus log mutasi harian ini dari riwayat dan kembalikan stok STA?" class="mod-btn-outline" style="padding:.24rem .55rem;font-size:.74rem;color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="aiec-mobile-cards">
                    @foreach($dailyRecapLogs as $dLog)
                        <div class="aiec-mcard" wire:key="daily-recap-mcard-{{ $dLog->id }}">
                            <div class="aiec-mcard-head">
                                <div>
                                    <div class="mod-subtitle" style="font-size:.7rem;">{{ $dLog->log_date?->format('d M Y') }} &bull; {{ $dLog->material?->criteria ?? '-' }}</div>
                                    <strong style="font-size:.84rem;">{{ $dLog->material?->name ?? '-' }}</strong>
                                </div>
                                <strong style="color:#f59e0b;">
                                    Use: {{ (float) $dLog->usage_qty > 0 ? \App\Models\AiecMaterial::formatQty((float) $dLog->usage_qty, true).' '.($dLog->material?->unit ?? '') : '0' }}
                                </strong>
                            </div>
                            <div class="mod-subtitle" style="font-size:.74rem;margin-bottom:.4rem;">
                                Open: <strong>{{ (float) $dLog->opening_qty > 0 ? \App\Models\AiecMaterial::formatQty((float) $dLog->opening_qty, true) : '0' }}</strong>
                                &bull; In: <strong style="color:#38bdf8;">{{ (float) $dLog->stock_in_qty > 0 ? '+'.\App\Models\AiecMaterial::formatQty((float) $dLog->stock_in_qty, true) : '0' }}</strong>
                                &bull; Close: <strong>{{ $dLog->closing_qty !== null ? ((float) $dLog->closing_qty > 0 ? \App\Models\AiecMaterial::formatQty((float) $dLog->closing_qty, true) : 'NIL') : '-' }}</strong>
                            </div>
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;">
                                <span class="mod-subtitle" style="font-size:.72rem;">{{ $dLog->closingUser?->name ?? ($dLog->stockInUser?->name ?? '-') }}</span>
                                <button type="button" wire:click="deleteDailyLog({{ $dLog->id }})" wire:loading.attr="disabled" wire:target="deleteDailyLog({{ $dLog->id }})" wire:confirm="Hapus log mutasi harian ini dan kembalikan stok STA?" class="mod-btn-outline aiec-mcard-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div style="padding:.75rem 1rem;">
                    @if ($dailyRecapLogs->hasPages())
                        {{ $dailyRecapLogs->links() }}
                    @else
                        <div class="mod-subtitle" style="text-align:center;font-size:.76rem;">
                            Menampilkan semua {{ number_format($dailyRecapLogs->total()) }} catatan
                        </div>
                    @endif
                </div>
            @endif
        </div>

        @if($usageLogs->isNotEmpty())
            <div class="mod-card" style="margin-top:1rem;">
                <div class="mod-toolbar" style="justify-content:space-between;flex-wrap:wrap;gap:.5rem;">
                    <strong>Aircraft Usage History &mdash; {{ $usagePeriodLabel }}</strong>
                    <span class="mod-subtitle" style="font-size:.76rem;">{{ $usageSummary['entries'] }} entri &bull; {{ $usageSummary['aircraft_count'] }} registrasi pesawat</span>
                </div>
                <div class="mod-table-wrap">
                    <table class="mod-table" style="font-size:.82rem;">
                        <thead>
                            <tr>
                                <th>DATE</th>
                                <th>A/C REG</th>
                                <th>TYPE</th>
                                <th>MATERIAL ITEM</th>
                                <th style="text-align:right;">QTY USED</th>
                                <th>SHIFT / PIC</th>
                                <th>NOTES</th>
                                <th style="text-align:right;">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($usageLogs as $uLog)
                                <tr wire:key="aircraft-usage-row-{{ $uLog->id }}">
                                    <td style="white-space:nowrap;">{{ $uLog->usage_date?->format('d M Y') }}</td>
                                    <td style="font-weight:700;">{{ $uLog->aircraft_registration }}</td>
                                    <td><span class="mod-badge-closed" style="font-size:.7rem;">{{ $uLog->cleaning_type }}</span></td>
                                    <td>{{ $uLog->material?->name ?? '-' }}</td>
                                    <td style="text-align:right;font-weight:800;color:#f59e0b;">
                                        {{ \App\Models\AiecMaterial::formatQty((float) $uLog->qty, true) }} {{ $uLog->material?->unit ?? '' }}
                                    </td>
                                    <td class="mod-subtitle" style="font-size:.75rem;">
                                        {{ trim(($uLog->shift ? $uLog->shift.' • ' : '').($uLog->recorder?->name ?? '')) ?: '-' }}
                                    </td>
                                    <td class="mod-subtitle">{{ $uLog->notes ?: '-' }}</td>
                                    <td style="text-align:right;white-space:nowrap;">
                                        <button type="button" wire:click="editUsage({{ $uLog->id }})" class="mod-btn-outline" style="padding:.24rem .55rem;font-size:.74rem;">Edit</button>
                                        <button type="button" wire:click="deleteUsage({{ $uLog->id }})" wire:confirm="Hapus catatan pemakaian ini dan kembalikan stok STA?" class="mod-btn-outline" style="padding:.24rem .55rem;font-size:.74rem;color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div style="padding:.75rem 1rem;">
                    @if ($usageLogs->hasPages())
                        {{ $usageLogs->links() }}
                    @else
                        <div class="mod-subtitle" style="text-align:center;font-size:.76rem;">
                            Menampilkan semua {{ number_format($usageLogs->total()) }} catatan
                        </div>
                    @endif
                </div>
            </div>
        @endif

    {{-- ==================== TAB 3: COMPARE ALL STA (AUTHORIZED ONLY) ==================== --}}
    @elseif($activeTab === 'compare' && $canCompareAllStations && is_array($compareData))
        @php
            $cSummary = $compareData['summary'];
            $cRankings = $compareData['station_rankings'];
            $cMaterials = $compareData['material_comparisons'];
            $cTopSta = $cSummary['top_station'];
            $cRunnerSta = $cSummary['runner_up_station'];
            $cTopMat = $cSummary['top_material'];
            $fmtNum = static function (float $val): string {
                if ($val <= 0.0) {
                    return '0';
                }
                $formatted = \App\Models\AiecMaterial::formatQty($val, true);

                return $formatted === 'NIL' ? '0' : $formatted;
            };
        @endphp

        <div class="mod-card aiec-filter-bar">
            <div class="aiec-filter-controls">
                <select wire:model.live="comparePeriod" class="cbm-select-control" aria-label="Periode Perbandingan">
                    <option value="daily">Daily (Hari Ini)</option>
                    <option value="weekly">Weekly (Minggu Ini)</option>
                    <option value="monthly">Monthly (Bulan Ini)</option>
                    <option value="quarterly">Quarterly</option>
                    <option value="yearly">Yearly</option>
                </select>
                <select wire:model.live="compareCriteriaFilter" class="cbm-select-control" aria-label="Filter Kriteria Compare">
                    <option value="">Semua Kriteria</option>
                    @foreach($criteriaList as $crit)
                        <option value="{{ $crit }}">{{ $crit }}</option>
                    @endforeach
                </select>
                <select wire:model.live="compareMaterialId" class="cbm-select-control aiec-crit-select" aria-label="Pilih Material Spesifik">
                    <option value="">Semua Material AIEC</option>
                    @foreach($compareMaterialOptions as $cMat)
                        <option value="{{ $cMat->id }}">{{ $cMat->name }} ({{ $cMat->unit }})</option>
                    @endforeach
                </select>
                <input type="search" wire:model.live.debounce.250ms="compareSearch" class="cbm-input aiec-search-input" placeholder="Cari STA, nama material, part number...">
            </div>
            <span class="mod-badge-closed" style="font-size:.74rem;">Periode: {{ $comparePeriodLabel }}</span>
        </div>

        <div class="aiec-stat-grid">
            <div class="mod-card" style="padding:.95rem 1.05rem;border-left:3px solid #f59e0b;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:#f59e0b;">STA Pemakaian Terbanyak (#1)</div>
                @if($cTopSta)
                    <div class="aiec-stat-val" style="font-size:1.65rem;font-weight:900;color:#f59e0b;margin-top:.15rem;">
                        {{ $cTopSta['station'] }} &bull; {{ $fmtNum((float) $cTopSta['total_usage']) }}
                    </div>
                    <div class="mod-subtitle">
                        {{ $cTopSta['share_pct'] }}% dari total pemakaian
                        @if($cRunnerSta)
                            &bull; #2 {{ $cRunnerSta['station'] }} ({{ $fmtNum((float) $cRunnerSta['total_usage']) }})
                        @endif
                    </div>
                @else
                    <div class="aiec-stat-val" style="font-size:1.45rem;font-weight:900;margin-top:.15rem;">-</div>
                    <div class="mod-subtitle">Belum ada data pemakaian pada periode ini</div>
                @endif
            </div>

            <div class="mod-card" style="padding:.95rem 1.05rem;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:var(--cbm-text-muted);">Total Pemakaian {{ $isAllStationScope ? 'All STA' : 'Multi-STA' }}</div>
                <div class="aiec-stat-val" style="font-size:1.65rem;font-weight:900;margin-top:.15rem;">{{ $fmtNum((float) $cSummary['total_usage']) }}</div>
                <div class="mod-subtitle">
                    {{ $cSummary['stations_with_usage'] }} dari {{ $cSummary['total_stations'] }} STA aktif pemakaian
                    @if(!empty($cSummary['unit_totals']))
                        &bull;
                        @foreach($cSummary['unit_totals'] as $uCode => $uSum)
                            {{ $fmtNum((float) $uSum) }} {{ $uCode }}@if(!$loop->last), @endif
                        @endforeach
                    @endif
                </div>
            </div>

            <div class="mod-card" style="padding:.95rem 1.05rem;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:#38bdf8;">Total Stock In {{ $isAllStationScope ? 'All STA' : 'Multi-STA' }}</div>
                <div class="aiec-stat-val" style="font-size:1.65rem;font-weight:900;color:#38bdf8;margin-top:.15rem;">+{{ $fmtNum((float) $cSummary['total_stock_in']) }}</div>
                <div class="mod-subtitle">Barang masuk periode {{ $comparePeriodLabel }}</div>
            </div>

            <div class="mod-card" style="padding:.95rem 1.05rem;">
                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;color:#10b981;">Material Paling Banyak Dipakai</div>
                @if($cTopMat)
                    <div style="font-size:1.05rem;font-weight:900;color:#10b981;margin-top:.2rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $cTopMat['name'] }}">
                        {{ $cTopMat['name'] }}
                    </div>
                    <div class="mod-subtitle" style="margin-top:.2rem;">
                        <strong>{{ $fmtNum((float) $cTopMat['total_usage']) }} {{ $cTopMat['unit'] }}</strong>
                        @if($cTopMat['top_station'])
                            &bull; Terbanyak di <strong>{{ $cTopMat['top_station'] }}</strong> ({{ $fmtNum((float) $cTopMat['top_station_qty']) }})
                        @endif
                    </div>
                @else
                    <div class="aiec-stat-val" style="font-size:1.45rem;font-weight:900;margin-top:.15rem;">-</div>
                    <div class="mod-subtitle">Belum ada pemakaian material</div>
                @endif
            </div>
        </div>

        {{-- CARD 1: RANKING PEMAKAIAN TERBANYAK PER STA --}}
        <div class="mod-card" style="margin-bottom:1.1rem;">
            <div class="mod-toolbar" style="justify-content:space-between;flex-wrap:wrap;gap:.5rem;">
                <div>
                    <strong>Ranking Pemakaian Material Terbanyak per STA &mdash; {{ $comparePeriodLabel }}</strong>
                    <div class="mod-subtitle" style="font-size:.76rem;">Diurutkan dari station dengan pemakaian material terbanyak untuk {{ $isAllStationScope ? 'seluruh STA' : count($stations).' STA kewenangan Anda' }}.</div>
                </div>
                <span class="mod-subtitle" style="font-size:.76rem;font-weight:700;">{{ count($cRankings) }} STA</span>
            </div>

            @if(empty($cRankings))
                <div class="mod-empty" style="padding:1.5rem;">
                    <div class="mod-empty-title">Tidak ada data station yang cocok dengan filter</div>
                </div>
            @else
                <div class="mod-table-wrap aiec-desktop-table">
                    <table class="mod-table" data-no-mobile-card style="font-size:.82rem;">
                        <thead>
                            <tr>
                                <th style="width:4.5rem;">RANK</th>
                                <th>STATION</th>
                                <th style="min-width:13rem;">TOTAL USAGE &amp; PROPORSI</th>
                                <th>RINCIAN SATUAN</th>
                                <th style="text-align:right;">STOCK IN</th>
                                <th style="text-align:center;">ITEM / HARI</th>
                                <th>TOP MATERIAL DI STA</th>
                                <th>KONDISI STOK</th>
                                <th style="text-align:right;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($cRankings as $row)
                                @php
                                    $rankStyle = match ((int) $row['rank']) {
                                        1 => 'background:rgba(245,158,11,.2);color:#fbbf24;border:1px solid rgba(245,158,11,.45);',
                                        2 => 'background:rgba(148,163,184,.2);color:#e2e8f0;border:1px solid rgba(148,163,184,.4);',
                                        3 => 'background:rgba(217,119,6,.2);color:#f59e0b;border:1px solid rgba(217,119,6,.4);',
                                        default => 'background:var(--cbm-nav-hover);color:var(--cbm-text-muted);border:1px solid var(--cbm-card-border);',
                                    };
                                    $hasUse = (float) $row['total_usage'] > 0.0;
                                @endphp
                                <tr wire:key="compare-sta-row-{{ $row['station'] }}">
                                    <td>
                                        <span style="display:inline-flex;align-items:center;justify-content:center;min-width:2.1rem;padding:.18rem .45rem;border-radius:999px;font-size:.74rem;font-weight:900;{{ $rankStyle }}">
                                            #{{ $row['rank'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <strong style="font-size:.92rem;">STA {{ $row['station'] }}</strong>
                                    </td>
                                    <td>
                                        <div style="display:flex;justify-content:space-between;align-items:baseline;gap:.5rem;margin-bottom:.25rem;">
                                            <strong style="font-size:.88rem;color:{{ $hasUse ? ($row['rank'] === 1 ? '#f59e0b' : 'var(--cbm-text)') : 'var(--cbm-text-muted)' }};">
                                                {{ $fmtNum((float) $row['total_usage']) }}
                                            </strong>
                                            <span class="mod-subtitle" style="font-size:.72rem;font-weight:700;">{{ $row['share_pct'] }}%</span>
                                        </div>
                                        <div style="height:6px;width:100%;border-radius:999px;background:var(--cbm-nav-hover,rgba(255,255,255,.08));overflow:hidden;">
                                            <div style="height:100%;width:{{ $row['bar_pct'] }}%;border-radius:999px;background:{{ $row['rank'] === 1 ? '#f59e0b' : '#355BF5' }};"></div>
                                        </div>
                                    </td>
                                    <td>
                                        @if(!empty($row['unit_breakdown']))
                                            <div style="display:flex;gap:.3rem;flex-wrap:wrap;">
                                                @foreach($row['unit_breakdown'] as $uCode => $uQty)
                                                    <span class="mod-badge-closed" style="font-size:.7rem;padding:.12rem .42rem;">
                                                        {{ $fmtNum((float) $uQty) }} {{ $uCode }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="mod-subtitle">-</span>
                                        @endif
                                    </td>
                                    <td style="text-align:right;font-weight:700;color:{{ (float) $row['total_stock_in'] > 0 ? '#38bdf8' : 'var(--cbm-text-muted)' }};">
                                        {{ (float) $row['total_stock_in'] > 0 ? '+'.$fmtNum((float) $row['total_stock_in']) : '0' }}
                                    </td>
                                    <td style="text-align:center;" class="mod-subtitle">
                                        <strong>{{ $row['items_used'] }}</strong> item &bull; {{ $row['days_recorded'] }} hr
                                    </td>
                                    <td>
                                        @if($row['top_material'])
                                            <div style="font-weight:700;font-size:.78rem;">{{ $row['top_material']['name'] }}</div>
                                            <div class="mod-subtitle" style="font-size:.72rem;">{{ $fmtNum((float) $row['top_material']['qty']) }} {{ $row['top_material']['unit'] }}</div>
                                        @else
                                            <span class="mod-subtitle">-</span>
                                        @endif
                                    </td>
                                    <td style="white-space:nowrap;font-size:.74rem;">
                                        <span style="color:#10b981;font-weight:700;">{{ $row['stock_ready'] }} Ready</span>
                                        @if($row['stock_low'] > 0)
                                            &bull; <span style="color:#f59e0b;font-weight:700;">{{ $row['stock_low'] }} Low</span>
                                        @endif
                                        @if($row['stock_nil'] > 0)
                                            &bull; <span style="color:#ef4444;font-weight:700;">{{ $row['stock_nil'] }} NIL</span>
                                        @endif
                                    </td>
                                    <td style="text-align:right;white-space:nowrap;">
                                        <button type="button" wire:click="inspectStation('{{ $row['station'] }}')" class="mod-btn-outline" style="padding:.24rem .6rem;font-size:.74rem;">
                                            Lihat STA
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="aiec-mobile-cards">
                    @foreach($cRankings as $row)
                        <div class="aiec-mcard" wire:key="compare-sta-mcard-{{ $row['station'] }}">
                            <div class="aiec-mcard-head">
                                <div>
                                    <strong style="font-size:.9rem;">#{{ $row['rank'] }} &bull; STA {{ $row['station'] }}</strong>
                                    <div class="mod-subtitle" style="font-size:.72rem;">{{ $row['items_used'] }} item &bull; {{ $row['days_recorded'] }} hari &bull; {{ $row['share_pct'] }}%</div>
                                </div>
                                <strong style="font-size:.92rem;color:{{ $row['rank'] === 1 ? '#f59e0b' : 'var(--cbm-text)' }};">
                                    {{ $fmtNum((float) $row['total_usage']) }}
                                </strong>
                            </div>
                            <div style="height:6px;width:100%;border-radius:999px;background:var(--cbm-nav-hover,rgba(255,255,255,.08));overflow:hidden;margin-bottom:.45rem;">
                                <div style="height:100%;width:{{ $row['bar_pct'] }}%;border-radius:999px;background:{{ $row['rank'] === 1 ? '#f59e0b' : '#355BF5' }};"></div>
                            </div>
                            @if($row['top_material'])
                                <div class="mod-subtitle" style="font-size:.74rem;margin-bottom:.4rem;">
                                    Top: <strong>{{ $row['top_material']['name'] }}</strong> ({{ $fmtNum((float) $row['top_material']['qty']) }} {{ $row['top_material']['unit'] }})
                                </div>
                            @endif
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:.45rem;">
                                <span class="mod-subtitle" style="font-size:.72rem;">{{ $row['stock_ready'] }} Ready &bull; {{ $row['stock_nil'] }} NIL</span>
                                <button type="button" wire:click="inspectStation('{{ $row['station'] }}')" class="mod-btn-outline aiec-mcard-btn">Lihat STA</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- CARD 2: PERBANDINGAN PEMAKAIAN PER MATERIAL (ALL STA) --}}
        <div class="mod-card">
            <div class="mod-toolbar" style="justify-content:space-between;flex-wrap:wrap;gap:.5rem;">
                <div>
                    <strong>Perbandingan Pemakaian per Item Material Across STA</strong>
                    <div class="mod-subtitle" style="font-size:.76rem;">Menunjukkan item mana yang paling banyak dipakai, STA pengguna terbanyak, dan rincian qty pemakaian tiap STA.</div>
                </div>
                <span class="mod-subtitle" style="font-size:.76rem;font-weight:700;">{{ count($cMaterials) }} item terpakai</span>
            </div>

            @if(empty($cMaterials))
                <div class="mod-empty" style="padding:1.5rem;">
                    <div class="mod-empty-title">Belum ada pemakaian material pada periode &amp; filter ini</div>
                    <div class="mod-subtitle">Data pemakaian diambil otomatis dari log closing harian maupun input usage pesawat di tiap station.</div>
                </div>
            @else
                <div class="mod-table-wrap aiec-desktop-table">
                    <table class="mod-table" data-no-mobile-card style="font-size:.82rem;">
                        <thead>
                            <tr>
                                <th>CRITERIA</th>
                                <th>MATERIAL ITEM</th>
                                <th>UNIT</th>
                                <th style="text-align:right;">TOTAL USAGE {{ $isAllStationScope ? 'ALL STA' : 'STA' }}</th>
                                <th>STA TERBANYAK</th>
                                <th>RINCIAN PEMAKAIAN PER STA</th>
                                <th style="text-align:right;">TOTAL STOK SAAT INI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($cMaterials as $mRow)
                                <tr wire:key="compare-mat-row-{{ $mRow['material_id'] }}">
                                    <td class="mod-subtitle">{{ $mRow['criteria'] }}</td>
                                    <td>
                                        <strong>{{ $mRow['name'] }}</strong>
                                        @if($mRow['part_number'])
                                            <div class="mod-subtitle" style="font-size:.72rem;font-family:monospace;">[{{ $mRow['part_number'] }}]</div>
                                        @endif
                                    </td>
                                    <td>{{ $mRow['unit'] }}</td>
                                    <td style="text-align:right;font-weight:900;color:#f59e0b;">
                                        {{ $fmtNum((float) $mRow['total_usage']) }} {{ $mRow['unit'] }}
                                    </td>
                                    <td>
                                        @if($mRow['top_station'])
                                            <span class="mod-badge-open" style="background:rgba(245,158,11,.18);color:#fbbf24;border:1px solid rgba(245,158,11,.35);font-weight:800;">
                                                {{ $mRow['top_station'] }} ({{ $fmtNum((float) $mRow['top_station_qty']) }})
                                            </span>
                                        @else
                                            <span class="mod-subtitle">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if(!empty($mRow['by_station']))
                                            <div style="display:flex;gap:.35rem;flex-wrap:wrap;">
                                                @foreach($mRow['by_station'] as $staCode => $staUsage)
                                                    <span style="display:inline-flex;align-items:center;gap:.25rem;padding:.15rem .5rem;border-radius:.4rem;font-size:.73rem;font-weight:700;background:{{ $loop->first ? 'rgba(53,91,245,.18)' : 'var(--cbm-nav-hover)' }};border:1px solid {{ $loop->first ? 'rgba(53,91,245,.4)' : 'var(--cbm-card-border)' }};">
                                                        <span>{{ $staCode }}:</span>
                                                        <strong>{{ $fmtNum((float) $staUsage) }}</strong>
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="mod-subtitle">Belum ada pemakaian</span>
                                        @endif
                                    </td>
                                    <td style="text-align:right;font-weight:700;">
                                        {{ $fmtNum((float) $mRow['total_current_stock']) }} {{ $mRow['unit'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="aiec-mobile-cards">
                    @foreach($cMaterials as $mRow)
                        <div class="aiec-mcard" wire:key="compare-mat-mcard-{{ $mRow['material_id'] }}">
                            <div class="aiec-mcard-head">
                                <div style="min-width:0;">
                                    <div class="mod-subtitle" style="font-size:.7rem;">{{ $mRow['criteria'] }}</div>
                                    <strong style="font-size:.84rem;">{{ $mRow['name'] }}</strong>
                                </div>
                                <strong style="color:#f59e0b;white-space:nowrap;">{{ $fmtNum((float) $mRow['total_usage']) }} {{ $mRow['unit'] }}</strong>
                            </div>
                            @if($mRow['top_station'])
                                <div class="mod-subtitle" style="font-size:.74rem;margin-bottom:.35rem;">
                                    Terbanyak: <strong>{{ $mRow['top_station'] }} ({{ $fmtNum((float) $mRow['top_station_qty']) }} {{ $mRow['unit'] }})</strong>
                                </div>
                            @endif
                            @if(!empty($mRow['by_station']))
                                <div style="display:flex;gap:.3rem;flex-wrap:wrap;">
                                    @foreach($mRow['by_station'] as $staCode => $staUsage)
                                        <span class="mod-badge-closed" style="font-size:.7rem;">{{ $staCode }}: {{ $fmtNum((float) $staUsage) }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    {{-- ==================== TAB 4: SHARED ITEM MASTER ==================== --}}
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
                <table class="mod-table" data-no-mobile-card style="font-size:.82rem;">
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
                @if ($masterMaterials->hasPages())
                    {{ $masterMaterials->links() }}
                @else
                    <div class="mod-subtitle" style="text-align:center;font-size:.76rem;">
                        Menampilkan semua {{ number_format($masterMaterials->total()) }} item
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- ==================== MODAL: QUICK EDIT STATION ROW ==================== --}}
    @php $modalStation = $rowEditStation !== '' ? $rowEditStation : $station; @endphp
    <x-master.modal :show="$isRowModalOpen" title="Edit Station Stock Row" subtitle="Catat pemakaian (usage) dan catatan untuk station {{ $modalStation }}. Sisa stok dihitung otomatis & terkunci." close="closeRowModal" submit="saveRowEdit" max-width="28rem">
        <div style="display:grid;gap:.7rem;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.5rem;">
                <div>
                    <div class="mod-subtitle" style="font-size:.74rem;">Material &bull; STA {{ $modalStation }}</div>
                    <strong>{{ $rowEditName }}</strong>
                    @if($rowEditPartNumber !== '')
                        <div class="mod-subtitle" style="font-size:.74rem;font-family:monospace;">[{{ $rowEditPartNumber }}]</div>
                    @endif
                </div>
                @if($activeTab === 'matrix' && $rowEditStation !== '')
                    <button type="button" wire:click="inspectStation('{{ $rowEditStation }}')" class="mod-btn-outline" style="padding:.24rem .55rem;font-size:.72rem;white-space:nowrap;">
                        Buka Tab STA {{ $rowEditStation }}
                    </button>
                @endif
            </div>
            <div>
                <div class="mod-subtitle" style="font-size:.72rem;margin-bottom:.45rem;">
                    Saldo tersedia (Open + In): <strong>{{ $rowEditAvailable > 0 ? \App\Models\AiecMaterial::formatQty($rowEditAvailable, true) : '0' }} {{ $rowEditUnit }}</strong>
                </div>
                <label style="display:inline-flex;align-items:center;gap:.45rem;font-size:.8rem;font-weight:700;margin-bottom:.55rem;{{ $rowEditAvailable <= 0 ? 'cursor:not-allowed;opacity:.5;color:var(--cbm-text-muted);' : 'cursor:pointer;color:'.($rowEditIsNil ? '#ef4444' : 'var(--cbm-text)').';' }}">
                    <input type="checkbox" wire:model.live="rowEditIsNil" @disabled($rowEditAvailable <= 0) style="width:1rem;height:1rem;accent-color:#ef4444;">
                    <span>Tandai Stok NIL / Habis</span>
                </label>
                <div class="aiec-form-2col">
                    <div>
                        <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;color:#f59e0b;">Kepake / Usage ({{ $rowEditUnit }})</label>
                        @if($rowEditAvailable <= 0)
                            <input
                                type="text"
                                value="0"
                                readonly
                                tabindex="-1"
                                x-on:click="$event.target.blur(); warnEmptyStock(@js($rowEditName), @js($modalStation))"
                                x-on:keydown.prevent="$event.target.blur(); warnEmptyStock(@js($rowEditName), @js($modalStation))"
                                class="cbm-input"
                                style="width:100%;font-weight:700;opacity:.6;cursor:not-allowed;background:rgba(148,163,184,0.12);border-color:rgba(148,163,184,0.3);color:var(--cbm-text-muted);"
                                placeholder="0"
                            >
                        @else
                            <input type="text" inputmode="decimal" wire:model.live.debounce.150ms="rowEditUsageQty" class="cbm-input" style="width:100%;font-weight:700;border-color:rgba(245,158,11,.45);color:#f59e0b;" placeholder="0">
                        @endif
                    </div>
                    <div>
                        <label class="mod-subtitle" style="display:block;font-size:.74rem;font-weight:700;margin-bottom:.25rem;color:#10b981;">Sisa Stok / Closing ({{ $rowEditUnit }}) &bull; Otomatis</label>
                        <input
                            type="text"
                            value="{{ $rowEditQty }}"
                            readonly
                            tabindex="-1"
                            class="cbm-input"
                            style="width:100%;font-weight:700;cursor:not-allowed;opacity:.85;background:rgba(148,163,184,0.12);border-color:rgba(16,185,129,.25);color:#10b981;"
                            title="Sisa Stok dihitung otomatis dari (Opening + Stock In) - Usage"
                        >
                    </div>
                </div>
                @error('rowEditUsageQty') <div style="color:#ef4444;font-size:.72rem;margin-top:.15rem;">{{ $message }}</div> @enderror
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
