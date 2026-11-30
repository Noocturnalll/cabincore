<div class="cbm-page-container">
    {{-- Page Header --}}
    <div class="mod-header" style="margin-bottom: 1.25rem;">
        <div class="mod-title-block">
            <span class="wf-badge" style="background: var(--cbm-lavender-surface, #2E2D4D); color: var(--cbm-lavender-text, #DAD9FB); border: 1px solid var(--cbm-lavender-border, #423F73); font-weight: 700; font-size: 0.72rem; padding: 0.22rem 0.65rem; border-radius: 999px;">
                SUPPORTING &bull; TOOLS &amp; EQUIPMENT
            </span>
            <h1 class="mod-title" style="margin-top: 0.35rem; font-size: 1.5rem; font-weight: 800; color: var(--cbm-text);">
                Tools &amp; Equipment
            </h1>
            <p class="mod-subtitle" style="color: var(--cbm-text-muted); font-size: 0.82rem; margin-top: 0.15rem;">
                Data inventori tools, equipment, consumable, calibration, dan request station.
            </p>
        </div>
        <div class="mod-actions" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
            <button type="button" wire:click="openCreateRequestModal(null)" class="mod-btn-primary" style="display:inline-flex;align-items:center;gap:.35rem;padding:0.5rem 0.95rem;border-radius:0.5rem;">
                <span>+</span> New Request
            </button>
            <button type="button" wire:click="openCreateItemModal" class="wf-btn" style="background: var(--cbm-card-bg, #222127); color: var(--cbm-text, #ffffff); border: 1px solid var(--cbm-card-border); padding:0.5rem 0.85rem;border-radius:0.5rem;">
                + Add Item
            </button>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="wf-tabs" role="tablist" style="margin-bottom: 1.25rem;">
        <button type="button" role="tab" wire:click="setTab('inventory')" class="wf-tab {{ $tab === 'inventory' ? 'on' : '' }}">
            Station Inventory
            @if(($stats['low_stock_count'] ?? 0) > 0)
                <span class="wf-tab-count" style="background: var(--cbm-status-danger-bg, #3A1A1C); color: var(--cbm-status-danger-text, #FF9E9E); border: 1px solid rgba(255,107,107,.35);">{{ $stats['low_stock_count'] }} Low</span>
            @endif
        </button>
        <button type="button" role="tab" wire:click="setTab('requests')" class="wf-tab {{ $tab === 'requests' ? 'on' : '' }}">
            Request &amp; Distribution
            @if(($reqStats['submitted'] + $reqStats['korhub_approved'] + $reqStats['shipped']) > 0)
                <span class="wf-tab-count">
                    {{ $reqStats['submitted'] + $reqStats['korhub_approved'] + $reqStats['shipped'] }}
                </span>
            @endif
        </button>
        <button type="button" role="tab" wire:click="setTab('hubs')" class="wf-tab {{ $tab === 'hubs' ? 'on' : '' }}">
            Hub &amp; PIC Matrix
        </button>
    </div>

    {{-- ========================================================== --}}
    {{-- TAB 1: STATION INVENTORY                                   --}}
    {{-- ========================================================== --}}
    @if($tab === 'inventory')
        {{-- Bento Summary Cards --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 13rem), 1fr)); gap: 0.85rem; margin-bottom: 1.25rem;">
            {{-- Card 1: Total Units (Hero Blue with FocusFlow Glass Spheres) --}}
            <div class="mod-card mod-card-blue" style="padding: 1rem 1.15rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; position:relative; z-index:1;">
                    <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: rgba(255, 255, 255, 0.88);">
                        Total Units
                    </div>
                    <span style="width:1.65rem; height:1.65rem; border-radius:999px; background:#D2FC59; color:#17161B; display:inline-flex; align-items:center; justify-content:center; font-size:.78rem; font-weight:800;">&nearr;</span>
                </div>
                <div style="font-size: 1.65rem; font-weight: 800; color: #FFFFFF; margin-top: 0.25rem; font-variant-numeric: tabular-nums; position:relative; z-index:1;">
                    {{ number_format($stats['total_units']) }} <span style="font-size: 0.8rem; font-weight: 600; color: rgba(255, 255, 255, 0.82);">Units</span>
                </div>
                <div style="font-size: 0.74rem; color: rgba(255, 255, 255, 0.84); margin-top: 0.35rem; position:relative; z-index:1;">
                    Tools: {{ number_format($stats['tools_units']) }} &bull; Equipment: {{ number_format($stats['equipment_units']) }}
                </div>
            </div>

            {{-- Card 2: Serviceable --}}
            <div class="mod-card" style="padding: 1rem 1.15rem;">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-status-success-text, #7BEBB8);">
                    Serviceable
                </div>
                <div style="font-size: 1.65rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.25rem; font-variant-numeric: tabular-nums;">
                    {{ number_format($stats['serviceable_count']) }} <span style="font-size: 0.8rem; font-weight: 600; color: var(--cbm-text-muted);">Items</span>
                </div>
                <div style="font-size: 0.74rem; color: var(--cbm-text-muted); margin-top: 0.35rem;">
                    Unserviceable: <span style="{{ $stats['unserviceable_count'] > 0 ? 'color:var(--cbm-status-danger-text, #FF9E9E);font-weight:700;' : '' }}">{{ $stats['unserviceable_count'] }} Items</span>
                </div>
            </div>

            {{-- Card 3: Stock Status --}}
            <div class="mod-card" style="padding: 1rem 1.15rem;">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: {{ ($stats['low_stock_count'] ?? 0) > 0 ? 'var(--cbm-status-danger-text, #FF9E9E)' : 'var(--cbm-status-success-text, #7BEBB8)' }};">
                    Stock Status
                </div>
                <div style="font-size: 1.65rem; font-weight: 800; color: {{ ($stats['low_stock_count'] ?? 0) > 0 ? 'var(--cbm-status-danger-text, #FF9E9E)' : 'var(--cbm-text)' }}; margin-top: 0.25rem; font-variant-numeric: tabular-nums;">
                    @if(($stats['low_stock_count'] ?? 0) > 0)
                        {{ number_format($stats['low_stock_count']) }} <span style="font-size: 0.8rem; font-weight: 600; color: var(--cbm-status-danger-text, #FF9E9E);">Low Stock</span>
                    @else
                        OK <span style="font-size: 0.8rem; font-weight: 600; color: var(--cbm-status-success-text, #7BEBB8);">(&ge; Min)</span>
                    @endif
                </div>
                <div style="font-size: 0.74rem; color: var(--cbm-text-muted); margin-top: 0.35rem;">
                    {{ ($stats['low_stock_count'] ?? 0) > 0 ? 'Below minimum stock threshold' : 'All items above minimum stock' }}
                </div>
            </div>

            {{-- Card 4: Material & Calibration (Lavender Card) --}}
            <div class="mod-card mod-card-lavender" style="padding: 1rem 1.15rem;">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-lavender-text, #DAD9FB);">
                    Material &amp; Calibration
                </div>
                <div style="font-size: 1.65rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.25rem; font-variant-numeric: tabular-nums;">
                    {{ number_format($stats['consumable_units']) }} <span style="font-size: 0.8rem; font-weight: 600; color: var(--cbm-lavender-text, #DAD9FB);">Consumable</span>
                </div>
                <div style="font-size: 0.74rem; color: var(--cbm-text-muted); margin-top: 0.35rem;">
                    Non-Consumable: {{ number_format($stats['non_consumable_units']) }} &bull; Calibrated: {{ $stats['calibrated_count'] }}
                </div>
            </div>
        </div>

        {{-- Filter Toolbar --}}
        <div class="mod-card" style="background: var(--cbm-card-bg, #222127); border: 1px solid var(--cbm-card-border); border-radius: 0.75rem; margin-bottom: 1.25rem; overflow: hidden;">
            <div class="mod-toolbar" style="padding: .75rem 1rem; flex-wrap: wrap; gap: .5rem; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--cbm-card-border);">
                <div style="display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; flex: 1 1 100%;">
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search item, S/N, location..." class="cbm-input-control" style="flex: 1 1 12rem; min-width: 0; max-width: 100%; font-size: 0.8rem;">

                    <select wire:model.live="stationFilter" class="cbm-select-control" style="font-size: 0.8rem;" aria-label="Filter Station">
                        <option value="">All Stations</option>
                        @foreach($airports as $ap)
                            <option value="{{ $ap->kode }}">{{ $ap->kode }} - {{ $ap->nama }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="divisionFilter" class="cbm-select-control" style="font-size: 0.8rem;" aria-label="Filter Division">
                        <option value="">All Divisions</option>
                        @foreach(app(\App\Services\Master\MasterSettings::class)->options('team', ['CBM' => 'Cabin Maintenance', 'AIEC' => 'Aircraft Cleaning', 'PAINTING' => 'Aircraft Painting', 'SUPPORTING' => 'Supporting']) as $tmCode => $tmLabel)
                            <option value="{{ $tmCode }}">{{ $tmCode }} ({{ $tmLabel }})</option>
                        @endforeach
                    </select>

                    <select wire:model.live="typeFilter" class="cbm-select-control" style="font-size: 0.8rem;" aria-label="Filter Type">
                        <option value="">All Types</option>
                        <option value="consumable">Consumable</option>
                        <option value="non_consumable">Non-Consumable</option>
                    </select>

                    <select wire:model.live="kindFilter" class="cbm-select-control" style="font-size: 0.8rem;" aria-label="Filter Category">
                        <option value="">All Categories</option>
                        <option value="tools">Tools</option>
                        <option value="equipment">Equipment</option>
                    </select>

                    <select wire:model.live="conditionFilter" class="cbm-select-control" style="font-size: 0.8rem;" aria-label="Filter Condition">
                        <option value="">All Conditions</option>
                        <option value="Serviceable">Serviceable</option>
                        <option value="Unserviceable">Unserviceable</option>
                    </select>

                    <select wire:model.live="stockAlertFilter" class="cbm-select-control" style="font-size: 0.8rem;" aria-label="Filter Stock">
                        <option value="">Stock: All</option>
                        <option value="low_stock">Low Stock (&lt; Min)</option>
                        <option value="adequate">OK (&ge; Min)</option>
                    </select>
                </div>
                <div style="font-size: 0.78rem; color: var(--cbm-text-muted); font-weight: 500;">
                    {{ number_format($tools->total()) }} Items
                </div>
            </div>

            {{-- Table --}}
            <div class="mod-table-wrap">
                <table class="mod-table mod-table-nosticky">
                    <thead>
                        <tr>
                            <th style="width: 45px;">#</th>
                            <th>ITEM / MATERIAL</th>
                            <th>CATEGORY</th>
                            <th>TYPE</th>
                            <th>S/N</th>
                            <th>DIVISION</th>
                            <th>STATION</th>
                            <th>LOCATION</th>
                            <th>CONDITION</th>
                            <th>CALIBRATION</th>
                            <th style="text-align: right;">STOCK / MIN</th>
                            <th style="text-align: center;">STATUS</th>
                            <th style="text-align: right;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tools as $index => $t)
                            <tr wire:key="tool-{{ $t->id }}">
                                <td>{{ $tools->firstItem() + $index }}</td>
                                <td style="font-weight: 700; color: var(--cbm-text);">
                                    {{ $t->nama }}
                                    <div style="font-size: 0.72rem; color: var(--cbm-text-muted); font-weight: 400;">
                                        {{ $t->category }} &bull; Satuan: {{ $t->unit ?: 'EA' }}
                                    </div>
                                </td>
                                <td>
                                    <span class="wf-badge wf-badge-neutral" style="font-size: 0.68rem; font-weight: 600;">
                                        {{ strtoupper($t->item_kind ?: 'TOOLS') }}
                                    </span>
                                </td>
                                <td>
                                    @if($t->isConsumable())
                                        <span class="wf-badge wf-badge-warning" style="font-size: 0.68rem;">Consumable</span>
                                    @else
                                        <span class="wf-badge wf-badge-neutral" style="font-size: 0.68rem;">Non-Consumable</span>
                                    @endif
                                </td>
                                <td>
                                    @if($t->serial_number)
                                        <code style="color: var(--cbm-blue, #5B7FFF); font-weight: 700; font-size: 0.76rem;">{{ $t->serial_number }}</code>
                                    @else
                                        <span style="color: var(--cbm-text-muted); font-size: 0.75rem;">-</span>
                                    @endif
                                </td>
                                <td><strong>{{ $t->division ?: 'CBM' }}</strong></td>
                                <td><span style="font-weight: 800; color: var(--cbm-text);">{{ $t->airport?->kode ?: '-' }}</span></td>
                                <td style="font-size: 0.76rem; color: var(--cbm-text-muted);">{{ $t->location ?: '-' }}</td>
                                <td>
                                    @if($t->isServiceable())
                                        <span class="wf-badge wf-badge-success" style="font-size: 0.7rem;">Serviceable</span>
                                    @else
                                        <span class="wf-badge wf-badge-danger" style="font-size: 0.7rem;">Unserviceable</span>
                                    @endif
                                </td>
                                <td style="font-size: 0.76rem;">
                                    @if($t->calibration_expiry)
                                        @php
                                            $exp = \Carbon\Carbon::parse($t->calibration_expiry);
                                            $diff = \Carbon\Carbon::now()->diffInDays($exp, false);
                                        @endphp
                                        @if($diff < 0)
                                            <span style="color: #ef4444; font-weight: 700;">Expired ({{ $exp->format('d M Y') }})</span>
                                        @elseif($diff <= 60)
                                            <span style="color: #fbbf24; font-weight: 700;">Exp: {{ $exp->format('d M Y') }}</span>
                                        @else
                                            <span style="color: #34d399;">Exp: {{ $exp->format('d M Y') }}</span>
                                        @endif
                                    @elseif($t->useful_life_end)
                                        @php
                                            $life = \Carbon\Carbon::parse($t->useful_life_end);
                                            $diffLife = \Carbon\Carbon::now()->diffInDays($life, false);
                                        @endphp
                                        <span style="{{ $diffLife < 0 ? 'color:#ef4444;font-weight:700;' : 'color:var(--cbm-text-muted);' }}">
                                            Masa Pakai: {{ $life->format('d M Y') }}
                                        </span>
                                    @else
                                        <span style="color: var(--cbm-text-muted);">-</span>
                                    @endif
                                </td>
                                <td style="text-align: right; font-weight: 800;">
                                    <span style="font-size: 0.95rem; {{ $t->isLowStock() ? 'color:#ef4444;' : 'color:var(--cbm-text);' }}">
                                        {{ $t->stok }}
                                    </span>
                                    <span style="font-size: 0.74rem; color: var(--cbm-text-muted); font-weight: 500;">
                                        / {{ $t->min_stock }} {{ $t->unit ?: 'EA' }}
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    @if($t->isLowStock())
                                        <span class="wf-badge wf-badge-danger" style="font-size: 0.7rem; font-weight: 800;">
                                            &bull; LOW STOCK
                                        </span>
                                    @else
                                        <span class="wf-badge wf-badge-success" style="font-size: 0.7rem;">
                                            &bull; OK
                                        </span>
                                    @endif
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div style="display: flex; justify-content: flex-end; gap: 0.35rem; align-items: center;">
                                        @if($t->isLowStock())
                                            <button type="button" wire:click="openCreateRequestModal({{ $t->id }})" class="wf-btn wf-btn-xs" style="background: var(--cbm-blue-strong, #5B7FFF); color: #fff; border: none; font-weight: 700;" title="Ajukan request penambahan barang">
                                                + Minta
                                            </button>
                                        @endif
                                        <button type="button" wire:click="openEditItemModal({{ $t->id }})" class="wf-btn wf-btn-xs">Edit</button>
                                        <button type="button" wire:click="deleteItem({{ $t->id }})" wire:confirm="Hapus item ini dari inventori?" class="wf-btn wf-btn-xs" style="color: #ef4444;">✕</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" style="padding: 2rem; text-align: center; color: var(--cbm-text-muted);">
                                    Tidak ada data tools atau equipment yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="padding: 0.75rem 1rem; border-top: 1px solid var(--cbm-card-border);">
                {{ $tools->links() }}
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- TAB 2: ALUR REQUEST & DISTRIBUSI                           --}}
    {{-- ========================================================== --}}
    @if($tab === 'requests')
        {{-- Request Summary Cards --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0.75rem; margin-bottom: 0.85rem;">
            <div class="cbm-card" style="padding: 0.9rem; border-radius: 0.75rem; border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg, #222127);">
                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--cbm-text-muted);">Total Pengajuan</div>
                <div style="font-size: 1.5rem; font-weight: 800; color: var(--cbm-text); margin-top: 0.2rem;">{{ number_format($reqStats['total']) }}</div>
            </div>
            <div class="cbm-card" style="padding: 0.9rem; border-radius: 0.75rem; border: 1px solid rgba(251, 191, 36, 0.3); background: rgba(251, 191, 36, 0.05);">
                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: #fbbf24;">Menunggu Korhub</div>
                <div style="font-size: 1.5rem; font-weight: 800; color: #fbbf24; margin-top: 0.2rem;">{{ number_format($reqStats['submitted']) }}</div>
            </div>
            <div class="cbm-card" style="padding: 0.9rem; border-radius: 0.75rem; border: 1px solid rgba(51, 164, 250, 0.3); background: rgba(51, 164, 250, 0.05);">
                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--cbm-blue, #5B7FFF);">Menunggu Pusat</div>
                <div style="font-size: 1.5rem; font-weight: 800; color: var(--cbm-blue, #5B7FFF); margin-top: 0.2rem;">{{ number_format($reqStats['korhub_approved']) }}</div>
            </div>
            <div class="cbm-card" style="padding: 0.9rem; border-radius: 0.75rem; border: 1px solid rgba(58, 78, 251, 0.3); background: rgba(58, 78, 251, 0.08);">
                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: #5B7FFF;">Dalam Pengiriman</div>
                <div style="font-size: 1.5rem; font-weight: 800; color: #5B7FFF; margin-top: 0.2rem;">{{ number_format($reqStats['shipped']) }}</div>
            </div>
            <div class="cbm-card" style="padding: 0.9rem; border-radius: 0.75rem; border: 1px solid rgba(16, 185, 129, 0.3); background: rgba(16, 185, 129, 0.05);">
                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: #10b981;">Selesai Diterima</div>
                <div style="font-size: 1.5rem; font-weight: 800; color: #10b981; margin-top: 0.2rem;">{{ number_format($reqStats['received']) }}</div>
            </div>
        </div>

        {{-- B1: Smart Quick Action Filter Pills --}}
        <div style="display: flex; gap: 0.45rem; flex-wrap: wrap; align-items: center; margin-bottom: 0.85rem;">
            <button type="button" wire:click="setQuickFilter('')" class="wf-btn wf-btn-xs" style="{{ $quickFilter === '' ? 'background: var(--cbm-card-bg-elevated, #2C2B33); border-color: var(--cbm-blue, #5B7FFF); color: var(--cbm-text); font-weight:700;' : '' }}">
                Semua ({{ $reqStats['total'] }})
            </button>

            <button type="button" wire:click="setQuickFilter('my_action')" class="wf-btn wf-btn-xs" style="{{ $quickFilter === 'my_action' ? 'background: #D2FC59; color: #17161B; font-weight: 800; border-color: var(--cbm-blue, #5B7FFF);' : 'border-color: var(--cbm-blue, #5B7FFF); color: var(--cbm-blue, #5B7FFF);' }}">
                Menunggu Tindakan Saya ({{ $myActionCount }})
            </button>

            <button type="button" wire:click="setQuickFilter('ready_dispatch')" class="wf-btn wf-btn-xs" style="{{ $quickFilter === 'ready_dispatch' ? 'background: var(--cbm-blue-strong, #5B7FFF); color:#fff; font-weight:700;' : '' }}">
                Siap Kirim Pusat ({{ $readyDispatchCount }})
            </button>

            <button type="button" wire:click="setQuickFilter('in_transit')" class="wf-btn wf-btn-xs" style="{{ $quickFilter === 'in_transit' ? 'background: #5B7FFF; color:#fff; font-weight:700;' : '' }}">
                Dalam Pengiriman ({{ $inTransitCount }})
            </button>

            <button type="button" wire:click="setQuickFilter('completed')" class="wf-btn wf-btn-xs" style="{{ $quickFilter === 'completed' ? 'background: #10b981; color:#fff; font-weight:700;' : '' }}">
                &check; Selesai / DONE ({{ $completedCount }})
            </button>
        </div>

        {{-- Filter Toolbar --}}
        <div class="mod-card" style="background: var(--cbm-card-bg, #222127); border: 1px solid var(--cbm-card-border); border-radius: 0.75rem; margin-bottom: 1.25rem; overflow: hidden;">
            <div class="mod-toolbar" style="padding: .75rem 1rem; flex-wrap: wrap; gap: .5rem; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--cbm-card-border);">
                <div style="display: flex; gap: .5rem; flex-wrap: wrap; align-items: center;">
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari No Request, Alasan, Item..." class="cbm-input-control" style="min-width: 200px; font-size: 0.8rem;">

                    <select wire:model.live="requestStatusFilter" class="cbm-select-control" style="font-size: 0.8rem;" aria-label="Filter Status">
                        <option value="">Semua Status Request</option>
                        <option value="submitted">Menunggu Korhub</option>
                        <option value="korhub_approved">Disetujui Korhub (Menunggu Pusat)</option>
                        <option value="pusat_approved">Disetujui Pusat (Siap Kirim)</option>
                        <option value="shipped">Dalam Pengiriman</option>
                        <option value="received">Sudah Diterima</option>
                        <option value="partially_received">Diterima Sebagian</option>
                        <option value="rejected">Ditolak</option>
                    </select>

                    <select wire:model.live="stationFilter" class="cbm-select-control" style="font-size: 0.8rem;" aria-label="Filter Station">
                        <option value="">Semua Station</option>
                        @foreach($airports as $ap)
                            <option value="{{ $ap->kode }}">{{ $ap->kode }} - {{ $ap->nama }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="divisionFilter" class="cbm-select-control" style="font-size: 0.8rem;" aria-label="Filter Divisi">
                        <option value="">Semua Divisi</option>
                        <option value="CBM">CBM (Cabin Technician)</option>
                        <option value="AIEC">AIEC (Aircraft Cleaning)</option>
                        <option value="PAINTING">Aircraft Painting</option>
                        <option value="SUPPORTING">Supporting</option>
                    </select>
                </div>
                <div>
                    <button type="button" wire:click="openCreateRequestModal(null)" class="wf-btn wf-btn-primary" style="font-size: 0.8rem;">
                        + Buat Request Baru
                    </button>
                </div>
            </div>

            {{-- Table Requests --}}
            <div class="mod-table-wrap">
                <table class="mod-table mod-table-nosticky">
                    <thead>
                        <tr>
                            <th style="width: 45px;">#</th>
                            <th>NO REQUEST</th>
                            <th>STATION</th>
                            <th>DIVISI</th>
                            <th>ITEM DIMINTA</th>
                            <th>URGENSI</th>
                            <th>PEMBUAT</th>
                            <th>STATUS</th>
                            <th>LOGISTIK (TO / FLIGHT / REG)</th>
                            <th style="text-align: right;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requests as $idx => $r)
                            <tr wire:key="req-{{ $r->id }}">
                                <td>{{ $requests->firstItem() + $idx }}</td>
                                <td>
                                    <strong style="color: var(--cbm-blue, #5B7FFF); cursor: pointer;" wire:click="openDetailModal({{ $r->id }})">
                                        {{ $r->request_no }}
                                    </strong>
                                    <div style="font-size: 0.72rem; color: var(--cbm-text-muted);">
                                        {{ $r->created_at->format('d M Y H:i') }}
                                    </div>
                                </td>
                                <td><strong>{{ $r->airport?->kode ?: '-' }}</strong></td>
                                <td><strong>{{ $r->division }}</strong></td>
                                <td>
                                    <div style="font-weight: 600; color: var(--cbm-text);">
                                        {{ $r->items->first()?->item_name }} ({{ $r->items->first()?->qty_requested }} {{ $r->items->first()?->unit ?: 'EA' }})
                                        @if($r->items->count() > 1)
                                            <span style="color: var(--cbm-text-muted); font-size: 0.72rem;">+{{ $r->items->count() - 1 }} item lainnya</span>
                                        @endif
                                    </div>
                                    @if($r->reason)
                                        <div style="font-size: 0.72rem; color: var(--cbm-text-muted); max-width: 250px; white-space: normal;">
                                            {{ Str::limit($r->reason, 55) }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if($r->urgency === 'AOG')
                                        <span class="wf-badge wf-badge-danger" style="font-weight: 800; font-size: 0.7rem;">AOG</span>
                                    @elseif($r->urgency === 'URGENT')
                                        <span class="wf-badge wf-badge-warning" style="font-weight: 700; font-size: 0.7rem;">URGENT</span>
                                    @else
                                        <span class="wf-badge wf-badge-neutral" style="font-size: 0.7rem;">NORMAL</span>
                                    @endif
                                </td>
                                <td>
                                    <span style="font-size: 0.8rem; font-weight: 600;">{{ $r->requester?->name ?: '-' }}</span>
                                </td>
                                <td>
                                    <span class="wf-badge {{ $r->statusBadgeClass() }}" style="font-size: 0.7rem; font-weight: 700;">
                                        {{ $r->statusLabel() }}
                                    </span>
                                    @if($r->is_direct_approval)
                                        <div style="font-size: 0.68rem; color: var(--cbm-blue, #5B7FFF); font-weight: 700; margin-top: 0.15rem;">Direct Pusat</div>
                                    @endif
                                </td>
                                <td>
                                    @if($r->latestShipment)
                                        <div style="font-size: 0.76rem;">
                                            <div><strong>TO:</strong> <code style="color: var(--cbm-blue, #5B7FFF);">{{ $r->latestShipment->to_number }}</code></div>
                                            <div>Flight: <strong>{{ $r->latestShipment->flight_number }}</strong> (Reg: {{ $r->latestShipment->reg }})</div>
                                        </div>
                                    @else
                                        <span style="color: var(--cbm-text-muted); font-size: 0.75rem;">Belum dijadwalkan</span>
                                    @endif
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div style="display: flex; justify-content: flex-end; gap: 0.35rem; align-items: center; flex-wrap: wrap;">
                                        <button type="button" wire:click="openDetailModal({{ $r->id }})" class="wf-btn wf-btn-xs" title="Lihat Detail">
                                            Detail
                                        </button>

                                        {{-- Korhub Approval --}}
                                        @if($r->status === 'submitted')
                                            <button type="button" wire:click="approveKorhub({{ $r->id }})" class="wf-btn wf-btn-xs" style="background: rgba(51, 164, 250, 0.15); color: var(--cbm-blue, #5B7FFF); border: 1px solid rgba(51, 164, 250, 0.3); font-weight: 700;" title="Setujui sebagai Korhub">
                                                Approve Korhub
                                            </button>
                                            <button type="button" wire:click="openShipmentModal({{ $r->id }}, true)" class="wf-btn wf-btn-xs" style="background: var(--cbm-blue-strong, #5B7FFF); color: #fff; border: none; font-weight: 700;" title="Pusat langsung approve &amp; kirim">
                                                Direct Kirim
                                            </button>
                                            <button type="button" wire:click="openRejectionModal({{ $r->id }})" class="wf-btn wf-btn-xs wf-btn-danger" title="Tolak request">
                                                Tolak
                                            </button>
                                        @endif

                                        {{-- Pusat Dispatch --}}
                                        @if(in_array($r->status, ['korhub_approved', 'pusat_approved'], true))
                                            <button type="button" wire:click="openShipmentModal({{ $r->id }}, false)" class="wf-btn wf-btn-xs" style="background: var(--cbm-blue-strong, #5B7FFF); color: #fff; border: none; font-weight: 700;" title="Input Nomor TO &amp; Kirim via Pesawat">
                                                Kirim via Pesawat
                                            </button>
                                            <button type="button" wire:click="openRejectionModal({{ $r->id }})" class="wf-btn wf-btn-xs wf-btn-danger" title="Tolak request">
                                                Tolak
                                            </button>
                                        @endif

                                        {{-- Station Receipt Confirmation --}}
                                        @if($r->status === 'shipped')
                                            <button type="button" wire:click="openReceiptModal({{ $r->id }})" class="wf-btn wf-btn-xs" style="background: #10b981; color: #fff; border: none; font-weight: 700;" title="Konfirmasi barang telah diterima station">
                                                &check; Konfirmasi Terima
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" style="padding: 2rem; text-align: center; color: var(--cbm-text-muted);">
                                    Belum ada pengajuan request tools &amp; equipment.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="padding: 0.75rem 1rem; border-top: 1px solid var(--cbm-card-border);">
                {{ $requests->links() }}
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- TAB 3: STRUKTUR ORGANISASI, KORHUB & PIC                   --}}
    {{-- ========================================================== --}}
    @if($tab === 'hubs')
        {{-- Organizational Chart Visual Card (Matching Official CBM Structure) --}}
        <div class="mod-card" style="padding: 1.5rem 1.25rem; margin-bottom: 1.25rem;">
            <div style="text-align: center; margin-bottom: 1.25rem;">
                <div style="font-size: 0.7rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; color: var(--cbm-text-muted);">
                    STRUKTUR ORGANISASI CABIN MAINTENANCE
                </div>
            </div>

            {{-- Level 1: Pembina Cabin Maintenance --}}
            <div style="display: flex; flex-direction: column; align-items: center;">
                <div style="border: 1.5px solid var(--cbm-blue, #5B7FFF); background: var(--cbm-card-bg-elevated, #2C2B33); border-radius: 0.75rem; padding: 0.65rem 1.75rem; text-align: center; min-width: 220px;">
                    <div style="font-size: 0.85rem; font-weight: 800; color: var(--cbm-text);">Pembina</div>
                    <div style="font-size: 0.78rem; font-weight: 600; color: var(--cbm-text-muted);">Cabin Maintenance</div>
                    @if(!empty($leadershipStructure['pembina']['users']) && $leadershipStructure['pembina']['users']->isNotEmpty())
                        <div style="font-size: 0.72rem; font-weight: 700; color: var(--cbm-blue, #5B7FFF); margin-top: 0.2rem;">
                            {{ $leadershipStructure['pembina']['users']->pluck('name')->join(', ') }}
                        </div>
                    @endif
                </div>

                <div style="width: 2px; height: 18px; background: var(--cbm-divider);"></div>

                {{-- Level 2: PIC CBM Production & PIC CBM Development & General --}}
                <div style="display: flex; justify-content: center; gap: 2rem; flex-wrap: wrap; position: relative; padding: 0.25rem 0;">
                    <div style="border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg); border-radius: 0.75rem; padding: 0.55rem 1.35rem; text-align: center; min-width: 210px;">
                        <div style="font-size: 0.8rem; font-weight: 800; color: var(--cbm-text);">PIC</div>
                        <div style="font-size: 0.75rem; font-weight: 600; color: var(--cbm-text-muted);">CBM Production</div>
                    </div>

                    <div style="border: 1px solid var(--cbm-card-border); background: var(--cbm-card-bg); border-radius: 0.75rem; padding: 0.55rem 1.35rem; text-align: center; min-width: 210px;">
                        <div style="font-size: 0.8rem; font-weight: 800; color: var(--cbm-text);">PIC</div>
                        <div style="font-size: 0.75rem; font-weight: 600; color: var(--cbm-text-muted);">CBM Development &amp; General</div>
                    </div>
                </div>

                <div style="width: 2px; height: 18px; background: var(--cbm-divider);"></div>
                <div style="width: 92%; height: 2px; background: var(--cbm-divider); margin-bottom: 1rem;"></div>
            </div>

            {{-- Level 3: 8 KORHUB Columns (KORHUB 1–7 + KORHUB A/C PAINTING) --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.85rem;">
                @foreach($hubMatrix as $h)
                    <div style="background: var(--cbm-input-bg, #17161B); border: 1px solid var(--cbm-card-border); border-radius: 0.85rem; padding: 0.9rem; display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            {{-- Korhub Header Box --}}
                            <div style="border: 1px solid {{ $h['is_painting_hub'] ? 'var(--cbm-lavender-border, #423F73)' : 'rgba(91, 127, 255, 0.35)' }}; background: {{ $h['is_painting_hub'] ? 'var(--cbm-lavender-surface, #2E2D4D)' : 'var(--cbm-card-bg)' }}; border-radius: 0.65rem; padding: 0.6rem 0.75rem; text-align: center; margin-bottom: 0.75rem;">
                                <div style="font-size: 0.82rem; font-weight: 800; color: {{ $h['is_painting_hub'] ? 'var(--cbm-lavender-text, #DAD9FB)' : 'var(--cbm-blue, #5B7FFF)' }};">
                                    {{ $h['hub_name'] }}
                                </div>
                                <div style="font-size: 0.74rem; font-weight: 700; color: var(--cbm-text); margin-top: 0.15rem; letter-spacing: 0.02em;">
                                    {{ implode(', ', $h['station_codes']) }}
                                </div>
                                <div style="font-size: 0.68rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">
                                    @forelse($h['korhubs'] as $kh)
                                        {{ $kh->name }}{{ !$loop->last ? ', ' : '' }}
                                    @empty
                                        <span>-</span>
                                    @endforelse
                                </div>
                            </div>

                            {{-- Subordinate PIC Boxes --}}
                            <div style="display: flex; flex-direction: column; gap: 0.45rem; padding-left: 0.65rem; border-left: 2px solid var(--cbm-divider);">
                                @if($h['is_painting_hub'])
                                    <div style="background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.55rem; padding: 0.5rem 0.65rem;">
                                        <div style="font-size: 0.72rem; font-weight: 800; color: var(--cbm-lavender-text, #DAD9FB);">PIC</div>
                                        <div style="font-size: 0.75rem; font-weight: 700; color: var(--cbm-text);">Aircraft Painting</div>
                                        <div style="font-size: 0.68rem; color: var(--cbm-text-muted); margin-top: 0.15rem;">
                                            @forelse($h['pic_painting'] as $pp)
                                                {{ $pp->name }}{{ !$loop->last ? ', ' : '' }}
                                            @empty
                                                <span>-</span>
                                            @endforelse
                                        </div>
                                    </div>
                                @else
                                    <div style="background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.55rem; padding: 0.5rem 0.65rem;">
                                        <div style="font-size: 0.72rem; font-weight: 800; color: var(--cbm-blue, #5B7FFF);">PIC</div>
                                        <div style="font-size: 0.75rem; font-weight: 700; color: var(--cbm-text);">Cabin Technician</div>
                                        <div style="font-size: 0.68rem; color: var(--cbm-text-muted); margin-top: 0.15rem;">
                                            @forelse($h['pic_cbm'] as $pc)
                                                {{ $pc->name }}{{ !$loop->last ? ', ' : '' }}
                                            @empty
                                                <span>-</span>
                                            @endforelse
                                        </div>
                                    </div>

                                    <div style="background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.55rem; padding: 0.5rem 0.65rem;">
                                        <div style="font-size: 0.72rem; font-weight: 800; color: var(--cbm-status-success, #3DDC97);">PIC</div>
                                        <div style="font-size: 0.75rem; font-weight: 700; color: var(--cbm-text);">Aircraft Cleaning</div>
                                        <div style="font-size: 0.68rem; color: var(--cbm-text-muted); margin-top: 0.15rem;">
                                            @forelse($h['pic_aiec'] as $pa)
                                                {{ $pa->name }}{{ !$loop->last ? ', ' : '' }}
                                            @empty
                                                <span>-</span>
                                            @endforelse
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- MODAL 1: CREATE REQUEST (AJUKAN BARANG)                   --}}
    {{-- ========================================================== --}}
    @if($isRequestModalOpen)
        <div class="cbm-modal-overlay" wire:click.self="closeRequestModal" x-data x-on:keydown.escape.window="$wire.closeRequestModal()">
            <div class="cbm-modal-panel" style="max-width: 48rem;" @click.stop role="dialog" aria-modal="true">
                <div class="cbm-modal-header">
                    <div>
                        <h3 class="cbm-modal-title">Pengajuan Request Tools &amp; Material</h3>
                        <p class="cbm-modal-subtitle">Ajukan kebutuhan penambahan stok ke Korhub dan Pusat</p>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeRequestModal" aria-label="Tutup">&times;</button>
                </div>

                <div class="cbm-modal-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem; margin-bottom: 0.85rem;">
                        <div>
                            <label class="cbm-form-label">Station Tujuan *</label>
                            <select wire:model.live="reqAirportId" class="cbm-select-control" style="width: 100%;">
                                @foreach($airports as $ap)
                                    <option value="{{ $ap->id }}">{{ $ap->kode }} - {{ $ap->nama }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="cbm-form-label">Divisi *</label>
                            <select wire:model.live="reqDivision" class="cbm-select-control" style="width: 100%;">
                                <option value="CBM">CBM (Cabin Technician)</option>
                                <option value="AIEC">AIEC (Aircraft Cleaning)</option>
                                <option value="PAINTING">Aircraft Painting</option>
                                <option value="SUPPORTING">Supporting</option>
                            </select>
                        </div>

                        <div>
                            <label class="cbm-form-label">Urgensi *</label>
                            <select wire:model.live="reqUrgency" class="cbm-select-control" style="width: 100%;">
                                <option value="NORMAL">NORMAL (Rutin)</option>
                                <option value="URGENT">URGENT (Stok Kritis)</option>
                                <option value="AOG">AOG (Pesawat Grounded)</option>
                            </select>
                        </div>
                    </div>

                    <div style="margin-bottom: 0.85rem;">
                        <label class="cbm-form-label">Alasan / Catatan</label>
                        <textarea wire:model="reqReason" class="cbm-input-control" rows="2" placeholder="Catatan atau alasan pengajuan kebutuhan alat/material..." style="width: 100%;"></textarea>
                    </div>

                    {{-- Item Rows --}}
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                            <label class="cbm-form-label" style="margin-bottom: 0;">Daftar Item Diminta</label>
                            <button type="button" wire:click="addReqItemRow" class="wf-btn wf-btn-xs" style="background: rgba(58, 78, 251, 0.15); color: var(--cbm-blue, #5B7FFF); border: 1px solid rgba(58, 78, 251, 0.3); font-weight: 700;">
                                + Tambah Baris
                            </button>
                        </div>

                        <div class="mod-table-wrap" style="max-height: 220px; overflow-y: auto;">
                            <table class="mod-table mod-table-nosticky">
                                <thead>
                                    <tr>
                                        <th>Nama Item / Katalog *</th>
                                        <th style="width: 130px;">Tipe</th>
                                        <th style="width: 110px;">Jenis</th>
                                        <th style="width: 75px; text-align: right;">Qty *</th>
                                        <th style="width: 70px;">Satuan</th>
                                        <th style="width: 40px;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($reqItems as $i => $row)
                                        <tr wire:key="req-item-{{ $i }}">
                                            <td>
                                                <input type="text" wire:model="reqItems.{{ $i }}.item_name" class="cbm-input-control" placeholder="Nama item..." style="width: 100%; font-size: 0.8rem;">
                                                @if($catalogOptions->count() > 0)
                                                    <select wire:change="onSelectCatalogItem({{ $i }}, $event.target.value)" class="cbm-select-control" style="width: 100%; margin-top: 0.2rem; font-size: 0.72rem; color: var(--cbm-text-muted);">
                                                        <option value="">Pilih dari katalog station...</option>
                                                        @foreach($catalogOptions as $catItem)
                                                            <option value="{{ $catItem->id }}">{{ $catItem->nama }} (Stok: {{ $catItem->stok }}/{{ $catItem->min_stock }})</option>
                                                        @endforeach
                                                    </select>
                                                @endif
                                            </td>
                                            <td>
                                                <select wire:model="reqItems.{{ $i }}.type" class="cbm-select-control" style="font-size: 0.74rem;">
                                                    <option value="non_consumable">Non-Consumable</option>
                                                    <option value="consumable">Consumable</option>
                                                </select>
                                            </td>
                                            <td>
                                                <select wire:model="reqItems.{{ $i }}.item_kind" class="cbm-select-control" style="font-size: 0.74rem;">
                                                    <option value="tools">Tools</option>
                                                    <option value="equipment">Equipment</option>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="number" wire:model="reqItems.{{ $i }}.qty" min="1" class="cbm-input-control" style="width: 70px; font-size: 0.8rem; text-align: right;">
                                            </td>
                                            <td>
                                                <input type="text" wire:model="reqItems.{{ $i }}.unit" class="cbm-input-control" placeholder="EA" style="width: 60px; font-size: 0.8rem;">
                                            </td>
                                            <td style="text-align: center;">
                                                <button type="button" wire:click="removeReqItemRow({{ $i }})" style="background: transparent; border: none; color: #ef4444; font-size: 1.1rem; cursor: pointer;">&times;</button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeRequestModal" class="wf-btn">Batal</button>
                    <button type="button" wire:click="submitRequest" class="wf-btn wf-btn-primary">
                        Kirim Pengajuan
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- MODAL 2: DISPATCH / SHIPMENT (KIRIM VIA PESAWAT)          --}}
    {{-- ========================================================== --}}
    @if($isShipmentModalOpen)
        <div class="cbm-modal-overlay" wire:click.self="closeShipmentModal" x-data x-on:keydown.escape.window="$wire.closeShipmentModal()">
            <div class="cbm-modal-panel" style="max-width: 34rem;" @click.stop role="dialog" aria-modal="true">
                <div class="cbm-modal-header">
                    <div>
                        <h3 class="cbm-modal-title">Jadwal Pengiriman via Pesawat</h3>
                        <p class="cbm-modal-subtitle">Input data Transfer Order Trax dan jadwal penerbangan</p>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeShipmentModal" aria-label="Tutup">&times;</button>
                </div>

                <div class="cbm-modal-body">
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <div>
                            <label class="cbm-form-label">Nomor TO (Emro by Trax) *</label>
                            <input type="text" wire:model="shipToNumber" class="cbm-input-control" placeholder="Contoh: TO-TRAX-2026-8891" style="width: 100%;">
                            @error('shipToNumber') <span style="color: #ef4444; font-size: 0.74rem;">{{ $message }}</span> @enderror
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                            <div>
                                <label class="cbm-form-label">Flight Number *</label>
                                <input type="text" wire:model="shipFlightNumber" class="cbm-input-control" placeholder="Contoh: ID6178 / JT887 / IU738" style="width: 100%;">
                                @error('shipFlightNumber') <span style="color: #ef4444; font-size: 0.74rem;">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="cbm-form-label">Registrasi Pesawat (Reg) *</label>
                                <input type="text" wire:model="shipReg" class="cbm-input-control" placeholder="Contoh: PK-LGP" style="width: 100%;">
                                @error('shipReg') <span style="color: #ef4444; font-size: 0.74rem;">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="cbm-form-label">Deskripsi Paket</label>
                            <input type="text" wire:model="shipDescription" class="cbm-input-control" placeholder="Deskripsi isi paket..." style="width: 100%;">
                        </div>

                        <div>
                            <label class="cbm-form-label">Catatan Pengiriman</label>
                            <textarea wire:model="shipNotes" class="cbm-input-control" rows="2" placeholder="Catatan dititipkan ke crew / ramp..." style="width: 100%;"></textarea>
                        </div>
                    </div>
                </div>

                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeShipmentModal" class="wf-btn">Batal</button>
                    <button type="button" wire:click="dispatchShipment" class="wf-btn wf-btn-primary">
                        Konfirmasi Pengiriman
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- MODAL 3: RECEIPT CONFIRMATION (KONFIRMASI TERIMA STATION) --}}
    {{-- ========================================================== --}}
    @if($isReceiptModalOpen)
        <div class="cbm-modal-overlay" wire:click.self="closeReceiptModal" x-data x-on:keydown.escape.window="$wire.closeReceiptModal()">
            <div class="cbm-modal-panel" style="max-width: 34rem;" @click.stop role="dialog" aria-modal="true">
                <div class="cbm-modal-header">
                    <div>
                        <h3 class="cbm-modal-title">Konfirmasi Penerimaan Barang</h3>
                        <p class="cbm-modal-subtitle">Stok station akan otomatis bertambah sesuai jumlah yang diterima</p>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeReceiptModal" aria-label="Tutup">&times;</button>
                </div>

                <div class="cbm-modal-body">
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <div>
                            <label class="cbm-form-label">Status Penerimaan *</label>
                            <select wire:model.live="receiptStatus" class="cbm-select-control" style="width: 100%;">
                                <option value="RECEIVED">Diterima Penuh</option>
                                <option value="PARTIAL">Diterima Sebagian</option>
                            </select>
                        </div>

                        <div>
                            <label class="cbm-form-label">Kondisi Fisik Saat Diterima *</label>
                            <select wire:model="receiptCondition" class="cbm-select-control" style="width: 100%;">
                                <option value="Serviceable">Serviceable (Baik &amp; Siap Digunakan)</option>
                                <option value="Unserviceable">Unserviceable (Perlu Penanganan/Rusak)</option>
                            </select>
                        </div>

                        <div>
                            <label class="cbm-form-label">Jumlah Diterima per Item</label>
                            <div style="background: var(--cbm-input-bg, #17161B); border: 1px solid var(--cbm-card-border); border-radius: 0.5rem; padding: 0.6rem;">
                                @foreach($receiptItemQty as $itemId => $qty)
                                    @php $itemModel = \App\Models\ToolRequestItem::find($itemId); @endphp
                                    @if($itemModel)
                                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; margin-bottom: 0.35rem;">
                                            <span style="color: var(--cbm-text); font-weight: 600;">
                                                {{ $itemModel->item_name }} <span style="color: var(--cbm-text-muted); font-size: 0.72rem;">(Kirim: {{ $itemModel->qty_approved ?: $itemModel->qty_requested }} {{ $itemModel->unit }})</span>
                                            </span>
                                            <input type="number" wire:model="receiptItemQty.{{ $itemId }}" min="0" class="cbm-input-control" style="width: 70px; text-align: right; font-size: 0.8rem;">
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="cbm-form-label">Catatan Penerimaan</label>
                            <textarea wire:model="receiptNotes" class="cbm-input-control" rows="2" placeholder="Catatan kondisi paket atau penerimaan..." style="width: 100%;"></textarea>
                        </div>
                    </div>
                </div>

                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeReceiptModal" class="wf-btn">Batal</button>
                    <button type="button" wire:click="confirmReceipt" class="wf-btn" style="background: #10b981; color: #fff; border: none; font-weight: 700;">
                        Simpan &amp; Perbarui Stok
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- MODAL 4: REJECTION (TOLAK REQUEST)                         --}}
    {{-- ========================================================== --}}
    @if($isRejectionModalOpen)
        <div class="cbm-modal-overlay" wire:click.self="closeRejectionModal" x-data x-on:keydown.escape.window="$wire.closeRejectionModal()">
            <div class="cbm-modal-panel" style="max-width: 30rem;" @click.stop role="dialog" aria-modal="true">
                <div class="cbm-modal-header">
                    <div>
                        <h3 class="cbm-modal-title" style="color: #ef4444;">Tolak Pengajuan Request</h3>
                        <p class="cbm-modal-subtitle">Berikan alasan penolakan untuk PIC station</p>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeRejectionModal" aria-label="Tutup">&times;</button>
                </div>

                <div class="cbm-modal-body">
                    <div>
                        <label class="cbm-form-label">Alasan Penolakan *</label>
                        <textarea wire:model="rejectionNote" class="cbm-input-control" rows="3" placeholder="Alasan penolakan pengajuan..." style="width: 100%;"></textarea>
                        @error('rejectionNote') <span style="color: #ef4444; font-size: 0.74rem;">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeRejectionModal" class="wf-btn">Batal</button>
                    <button type="button" wire:click="confirmRejection" class="wf-btn wf-btn-danger">Tolak Request</button>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- MODAL 5: DETAIL & TIMELINE TRACKING (BUKTI PENGIRIMAN & DONE)--}}
    {{-- ========================================================== --}}
    @if($isDetailModalOpen && $detailRequest)
        <div class="cbm-modal-overlay" wire:click.self="closeDetailModal" x-data x-on:keydown.escape.window="$wire.closeDetailModal()">
            <div class="cbm-modal-panel" style="max-width: 52rem;" @click.stop role="dialog" aria-modal="true">
                <div class="cbm-modal-header">
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <h3 class="cbm-modal-title" style="font-size: 1.15rem;">{{ $detailRequest->request_no }}</h3>
                            @if(in_array($detailRequest->status, ['received', 'partially_received'], true))
                                <span class="wf-badge" style="background: rgba(16, 185, 129, 0.2); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.4); font-weight: 800; font-size: 0.72rem; letter-spacing: 0.04em;">
                                    &check; DONE / SELESAI
                                </span>
                            @else
                                <span class="wf-badge {{ $detailRequest->statusBadgeClass() }}" style="font-size: 0.72rem; font-weight: 700;">
                                    {{ $detailRequest->statusLabel() }}
                                </span>
                            @endif
                        </div>
                        <p class="cbm-modal-subtitle">
                            Surat Bukti Pengiriman &amp; Tanda Terima &bull; Station Tujuan: <strong>{{ $detailRequest->airport?->kode }}</strong> &bull; Divisi: <strong>{{ $detailRequest->division }}</strong>
                        </p>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeDetailModal" aria-label="Tutup">&times;</button>
                </div>

                <div class="cbm-modal-body">
                    {{-- 1. B2: Visual 4-Step Lifecycle Process Tracker --}}
                    <div style="background: var(--cbm-input-bg, #17161B); border: 1px solid var(--cbm-card-border); border-radius: 0.75rem; padding: 0.9rem; margin-bottom: 1rem;">
                        <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: var(--cbm-text-muted); margin-bottom: 0.75rem; letter-spacing: 0.05em;">
                            Alur Proses &amp; Status Distribusi
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.5rem; position: relative;">
                            {{-- Step 1: Pengajuan --}}
                            <div style="background: rgba(58, 78, 251, 0.08); border: 1px solid rgba(58, 78, 251, 0.25); border-radius: 0.5rem; padding: 0.6rem;">
                                <div style="display: flex; align-items: center; gap: 0.35rem; font-size: 0.75rem; font-weight: 700; color: #5B7FFF;">
                                    <span>&check;</span> 1. Pengajuan
                                </div>
                                <div style="font-size: 0.76rem; font-weight: 600; color: var(--cbm-text); margin-top: 0.2rem;">
                                    {{ $detailRequest->requester?->name }}
                                </div>
                                <div style="font-size: 0.68rem; color: var(--cbm-text-muted);">
                                    {{ $detailRequest->created_at->format('d/m/Y H:i') }}
                                </div>
                            </div>

                            {{-- Step 2: Approval --}}
                            @php
                                $isApproved = in_array($detailRequest->status, ['korhub_approved', 'pusat_approved', 'shipped', 'received', 'partially_received'], true);
                            @endphp
                            <div style="background: {{ $isApproved ? 'rgba(53, 91, 245, 0.08)' : 'var(--cbm-bg-subtle)' }}; border: 1px solid {{ $isApproved ? 'rgba(53, 91, 245, 0.25)' : 'var(--cbm-card-border)' }}; border-radius: 0.65rem; padding: 0.65rem;">
                                <div style="display: flex; align-items: center; gap: 0.35rem; font-size: 0.75rem; font-weight: 700; color: {{ $isApproved ? 'var(--cbm-blue)' : 'var(--cbm-text-muted)' }};">
                                    <span>{{ $isApproved ? '02' : '02' }}</span> &bull; Approval
                                </div>
                                <div style="font-size: 0.74rem; font-weight: 600; color: var(--cbm-text); margin-top: 0.2rem;">
                                    @if($detailRequest->pusatApprover)
                                        {{ $detailRequest->pusatApprover->name }} <span style="font-size: 0.66rem; color: var(--cbm-blue);">(Pusat)</span>
                                    @elseif($detailRequest->korhubApprover)
                                        {{ $detailRequest->korhubApprover->name }} <span style="font-size: 0.66rem; color: var(--cbm-blue);">(Korhub)</span>
                                    @else
                                        <span style="color: var(--cbm-text-muted); font-style: italic;">Menunggu Approval</span>
                                    @endif
                                </div>
                                <div style="font-size: 0.68rem; color: var(--cbm-text-muted);">
                                    {{ $detailRequest->pusat_approved_at?->format('d/m/Y H:i') ?: ($detailRequest->korhub_approved_at?->format('d/m/Y H:i') ?: '-') }}
                                </div>
                            </div>

                            {{-- Step 3: Pengiriman Pesawat --}}
                            @php
                                $isShipped = in_array($detailRequest->status, ['shipped', 'received', 'partially_received'], true);
                            @endphp
                            <div style="background: {{ $isShipped ? 'rgba(53, 91, 245, 0.10)' : 'var(--cbm-bg-subtle)' }}; border: 1px solid {{ $isShipped ? 'rgba(53, 91, 245, 0.28)' : 'var(--cbm-card-border)' }}; border-radius: 0.65rem; padding: 0.65rem;">
                                <div style="display: flex; align-items: center; gap: 0.35rem; font-size: 0.75rem; font-weight: 700; color: {{ $isShipped ? 'var(--cbm-blue)' : 'var(--cbm-text-muted)' }};">
                                    <span>03</span> &bull; Pengiriman
                                </div>
                                @if($detailRequest->latestShipment)
                                    <div style="font-size: 0.74rem; font-weight: 600; color: var(--cbm-text); margin-top: 0.2rem;">
                                        {{ $detailRequest->latestShipment->flight_number }} <span style="font-size: 0.68rem; color: var(--cbm-text-muted);">({{ $detailRequest->latestShipment->reg }})</span>
                                    </div>
                                    <div style="font-size: 0.68rem; color: var(--cbm-text-muted);">
                                        TO: <code style="color: var(--cbm-blue);">{{ $detailRequest->latestShipment->to_number }}</code>
                                    </div>
                                @else
                                    <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.2rem; font-style: italic;">
                                        Menunggu Jadwal
                                    </div>
                                @endif
                            </div>

                            {{-- Step 4: Diterima --}}
                            @php
                                $isDone = in_array($detailRequest->status, ['received', 'partially_received'], true);
                            @endphp
                            <div style="background: {{ $isDone ? 'rgba(16, 185, 129, 0.10)' : 'var(--cbm-bg-subtle)' }}; border: 1px solid {{ $isDone ? 'rgba(16, 185, 129, 0.32)' : 'var(--cbm-card-border)' }}; border-radius: 0.65rem; padding: 0.65rem;">
                                <div style="display: flex; align-items: center; gap: 0.35rem; font-size: 0.75rem; font-weight: 700; color: {{ $isDone ? '#10b981' : 'var(--cbm-text-muted)' }};">
                                    <span>04</span> &bull; Diterima
                                </div>
                                @if($isDone && $detailRequest->latestShipment?->receiver)
                                    <div style="font-size: 0.74rem; font-weight: 600; color: #10b981; margin-top: 0.2rem;">
                                        {{ $detailRequest->latestShipment->receiver->name }}
                                    </div>
                                    <div style="font-size: 0.68rem; color: var(--cbm-text-muted);">
                                        {{ $detailRequest->latestShipment->received_at?->format('d/m/Y H:i') }} &bull; {{ $detailRequest->latestShipment->receipt_condition }}
                                    </div>
                                @else
                                    <div style="font-size: 0.72rem; color: var(--cbm-text-muted); margin-top: 0.2rem; font-style: italic;">
                                        Belum Dikonfirmasi
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Rejection Alert if rejected --}}
                    @if($detailRequest->rejection_note)
                        <div style="margin-bottom: 0.85rem; background: rgba(239, 68, 68, 0.1); border-left: 3px solid #ef4444; padding: 0.65rem 0.85rem; border-radius: 0.35rem; font-size: 0.78rem;">
                            <strong style="color: #ef4444;">Alasan Penolakan:</strong>
                            <div style="color: var(--cbm-text); margin-top: 0.15rem;">{{ $detailRequest->rejection_note }}</div>
                            <div style="font-size: 0.7rem; color: var(--cbm-text-muted); margin-top: 0.25rem;">
                                Ditolak oleh {{ $detailRequest->rejecter?->name ?: 'Pusat/Korhub' }} pada {{ $detailRequest->rejected_at?->format('d M Y H:i') }}
                            </div>
                        </div>
                    @endif

                    {{-- 2. Surat Bukti Pengiriman (Transfer Order Slip) --}}
                    <div style="background: var(--cbm-card-bg, #222127); border: 1px solid var(--cbm-card-border); border-radius: 0.75rem; padding: 0.85rem; margin-bottom: 1rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--cbm-card-border); padding-bottom: 0.6rem; margin-bottom: 0.75rem;">
                            <div>
                                <span style="font-size: 0.7rem; font-weight: 700; color: var(--cbm-blue, #5B7FFF); text-transform: uppercase;">
                                    SURAT JALAN / TRANSFER ORDER (EMRO BY TRAX)
                                </span>
                                <div style="font-size: 0.95rem; font-weight: 800; color: var(--cbm-text);">
                                    {{ $detailRequest->latestShipment?->to_number ?: 'Menunggu Nomor TO Pusat' }}
                                </div>
                            </div>
                            <div style="text-align: right; font-size: 0.75rem;">
                                <div style="color: var(--cbm-text-muted);">Penerbangan:</div>
                                <div style="font-weight: 800; color: var(--cbm-text);">
                                    {{ $detailRequest->latestShipment?->flight_number ?: '-' }} (Reg: {{ $detailRequest->latestShipment?->reg ?: '-' }})
                                </div>
                            </div>
                        </div>

                        {{-- Items Table --}}
                        <div class="mod-table-wrap">
                            <table class="mod-table mod-table-nosticky">
                                <thead>
                                    <tr>
                                        <th>NAMA ALAT / MATERIAL</th>
                                        <th>JENIS</th>
                                        <th>TIPE</th>
                                        <th style="text-align: right;">QTY MINTA</th>
                                        <th style="text-align: right;">QTY DISETUJUI</th>
                                        <th style="text-align: right;">QTY DITERIMA</th>
                                        <th>SATUAN</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($detailRequest->items as $itm)
                                        <tr>
                                            <td style="font-weight: 700; color: var(--cbm-text);">{{ $itm->item_name }}</td>
                                            <td><span class="wf-badge wf-badge-neutral" style="font-size: 0.68rem;">{{ strtoupper($itm->item_kind) }}</span></td>
                                            <td>{{ $itm->type === 'consumable' ? 'Consumable' : 'Non-Consumable' }}</td>
                                            <td style="text-align: right;">{{ $itm->qty_requested }}</td>
                                            <td style="text-align: right; color: var(--cbm-blue, #5B7FFF); font-weight: 700;">{{ $itm->qty_approved ?: $itm->qty_requested }}</td>
                                            <td style="text-align: right; font-weight: 800; {{ $itm->qty_received > 0 ? 'color:#10b981;' : 'color:var(--cbm-text-muted);' }}">
                                                {{ $itm->qty_received }}
                                            </td>
                                            <td style="color: var(--cbm-text-muted); font-size: 0.75rem;">{{ $itm->unit ?: 'EA' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Sign-off 4 Boxes Grid --}}
                        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.5rem; margin-top: 0.85rem; font-size: 0.72rem;">
                            <div style="background: var(--cbm-input-bg, #17161B); border: 1px solid var(--cbm-card-border); border-radius: 0.35rem; padding: 0.5rem;">
                                <div style="color: var(--cbm-text-muted); font-weight: 700; margin-bottom: 0.2rem;">1. PIC PEMOHON:</div>
                                <div style="color: var(--cbm-text); font-weight: 700;">{{ $detailRequest->requester?->name }}</div>
                                <div style="color: var(--cbm-text-muted); font-size: 0.68rem;">{{ $detailRequest->created_at->format('d/m/Y H:i') }}</div>
                            </div>

                            <div style="background: var(--cbm-input-bg, #17161B); border: 1px solid var(--cbm-card-border); border-radius: 0.35rem; padding: 0.5rem;">
                                <div style="color: var(--cbm-text-muted); font-weight: 700; margin-bottom: 0.2rem;">2. APPROVAL:</div>
                                <div style="color: var(--cbm-text); font-weight: 700;">
                                    {{ $detailRequest->pusatApprover?->name ?: ($detailRequest->korhubApprover?->name ?: '-') }}
                                </div>
                                <div style="color: var(--cbm-text-muted); font-size: 0.68rem;">
                                    {{ $detailRequest->pusat_approved_at?->format('d/m/Y H:i') ?: ($detailRequest->korhub_approved_at?->format('d/m/Y H:i') ?: '-') }}
                                </div>
                            </div>

                            <div style="background: var(--cbm-input-bg, #17161B); border: 1px solid var(--cbm-card-border); border-radius: 0.35rem; padding: 0.5rem;">
                                <div style="color: var(--cbm-text-muted); font-weight: 700; margin-bottom: 0.2rem;">3. DISPATCH PUSAT:</div>
                                <div style="color: var(--cbm-text); font-weight: 700;">{{ $detailRequest->latestShipment?->shipper?->name ?: '-' }}</div>
                                <div style="color: var(--cbm-text-muted); font-size: 0.68rem;">
                                    {{ $detailRequest->latestShipment?->shipped_at ? \Carbon\Carbon::parse($detailRequest->latestShipment->shipped_at)->format('d/m/Y H:i') : '-' }}
                                </div>
                            </div>

                            <div style="background: var(--cbm-input-bg, #17161B); border: 1px solid var(--cbm-card-border); border-radius: 0.35rem; padding: 0.5rem;">
                                <div style="color: var(--cbm-text-muted); font-weight: 700; margin-bottom: 0.2rem;">4. PENERIMA STATION:</div>
                                <div style="color: {{ $isDone ? '#10b981' : 'var(--cbm-text-muted)' }}; font-weight: 700;">
                                    {{ $detailRequest->latestShipment?->receiver?->name ?: 'Belum Dikonfirmasi' }}
                                </div>
                                <div style="color: var(--cbm-text-muted); font-size: 0.68rem;">
                                    {{ $detailRequest->latestShipment?->received_at ? \Carbon\Carbon::parse($detailRequest->latestShipment->received_at)->format('d/m/Y H:i') : '-' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 3. Audit Trail Logs with IP Address --}}
                    <div>
                        <label class="cbm-form-label" style="font-size: 0.74rem;">Riwayat Audit Trail &amp; Log Keamanan</label>
                        <div style="max-height: 130px; overflow-y: auto; background: var(--cbm-input-bg, #17161B); border: 1px solid var(--cbm-card-border); border-radius: 0.5rem; padding: 0.5rem; font-size: 0.74rem;">
                            @foreach($detailRequest->logs as $log)
                                <div style="display: flex; gap: 0.5rem; align-items: flex-start; margin-bottom: 0.35rem; border-bottom: 1px solid rgba(222, 224, 237, 0.05); padding-bottom: 0.25rem;">
                                    <span class="wf-badge wf-badge-neutral" style="font-size: 0.65rem; padding: 0.1rem 0.35rem;">
                                        {{ $log->created_at->format('d M H:i') }}
                                    </span>
                                    <div style="flex: 1;">
                                        <strong>{{ $log->user?->name ?: 'System' }}:</strong> {{ $log->note }}
                                        @if($log->ip_address)
                                            <span style="color: var(--cbm-text-muted); font-size: 0.68rem;">(IP: {{ $log->ip_address }})</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="cbm-modal-footer" style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <div>
                        <button type="button" wire:click="closeDetailModal" class="wf-btn">Tutup</button>
                    </div>

                    {{-- Direct Action Buttons inside modal --}}
                    <div style="display: flex; gap: 0.4rem; align-items: center; flex-wrap: wrap;">
                        @if($detailRequest->status === 'submitted')
                            @if($userCanApproveDetail)
                                <button type="button" wire:click="approveKorhub({{ $detailRequest->id }})" class="wf-btn wf-btn-xs" style="background: rgba(51, 164, 250, 0.15); color: var(--cbm-blue, #5B7FFF); border: 1px solid rgba(51, 164, 250, 0.3); font-weight: 700;">
                                    Approve Korhub
                                </button>
                            @endif
                            @if($userCanDispatchDetail)
                                <button type="button" wire:click="openShipmentModal({{ $detailRequest->id }}, true)" class="wf-btn wf-btn-xs" style="background: var(--cbm-blue-strong, #5B7FFF); color: #fff; border: none; font-weight: 700;">
                                    Direct Kirim (Pusat)
                                </button>
                            @endif
                            @if($userCanApproveDetail || $userCanDispatchDetail)
                                <button type="button" wire:click="openRejectionModal({{ $detailRequest->id }})" class="wf-btn wf-btn-xs wf-btn-danger">
                                    Tolak Request
                                </button>
                            @endif
                        @endif

                        @if(in_array($detailRequest->status, ['korhub_approved', 'pusat_approved'], true) && $userCanDispatchDetail)
                            <button type="button" wire:click="openShipmentModal({{ $detailRequest->id }}, false)" class="wf-btn wf-btn-xs" style="background: var(--cbm-blue-strong, #5B7FFF); color: #fff; border: none; font-weight: 700;">
                                Jadwalkan Kirim Pesawat
                            </button>
                            <button type="button" wire:click="openRejectionModal({{ $detailRequest->id }})" class="wf-btn wf-btn-xs wf-btn-danger">
                                Tolak Request
                            </button>
                        @endif

                        @if($detailRequest->status === 'shipped' && $userCanReceiveDetail)
                            <button type="button" wire:click="openReceiptModal({{ $detailRequest->id }})" class="wf-btn wf-btn-xs" style="background: #10b981; color: #fff; border: none; font-weight: 800;">
                                &check; Konfirmasi Penerimaan Barang
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- MODAL 6: ITEM CRUD (TAMBAH / EDIT MANUAL)                 --}}
    {{-- ========================================================== --}}
    @if($isItemModalOpen)
        <div class="cbm-modal-overlay" wire:click.self="closeItemModal" x-data x-on:keydown.escape.window="$wire.closeItemModal()">
            <div class="cbm-modal-panel" style="max-width: 36rem;" @click.stop role="dialog" aria-modal="true">
                <div class="cbm-modal-header">
                    <div>
                        <h3 class="cbm-modal-title">
                            {{ $selectedItemId ? 'Edit Item Inventori' : 'Tambah Item Inventori' }}
                        </h3>
                        <p class="cbm-modal-subtitle">Kelola spesifikasi alat, material, station, dan batas stok minimum</p>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeItemModal" aria-label="Tutup">&times;</button>
                </div>

                <div class="cbm-modal-body">
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <div>
                            <label class="cbm-form-label">Nama Alat / Material &amp; Spesifikasi *</label>
                            <input type="text" wire:model="nama" class="cbm-input-control" placeholder="Contoh: Snap-on Torque Wrench 3/8..." style="width: 100%;">
                            @error('nama') <span style="color: #ef4444; font-size: 0.74rem;">{{ $message }}</span> @enderror
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                            <div>
                                <label class="cbm-form-label">Tipe Item *</label>
                                <select wire:model.live="type" class="cbm-select-control" style="width: 100%;">
                                    <option value="non_consumable">Non-Consumable</option>
                                    <option value="consumable">Consumable</option>
                                </select>
                            </div>

                            <div>
                                <label class="cbm-form-label">Jenis *</label>
                                <select wire:model="item_kind" class="cbm-select-control" style="width: 100%;">
                                    <option value="tools">Tools</option>
                                    <option value="equipment">Equipment</option>
                                </select>
                            </div>
                        </div>

                        @if($type === 'non_consumable')
                            <div>
                                <label class="cbm-form-label">Nomor Seri (Serial Number)</label>
                                <input type="text" wire:model="serial_number" class="cbm-input-control" placeholder="Contoh: TW-CGK-001" style="width: 100%;">
                                @error('serial_number') <span style="color: #ef4444; font-size: 0.74rem;">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                            <div>
                                <label class="cbm-form-label">Divisi *</label>
                                <select wire:model="division" class="cbm-select-control" style="width: 100%;">
                                    <option value="CBM">CBM (Cabin Technician)</option>
                                    <option value="AIEC">AIEC (Aircraft Cleaning)</option>
                                    <option value="PAINTING">Aircraft Painting</option>
                                    <option value="SUPPORTING">Supporting</option>
                                </select>
                            </div>

                            <div>
                                <label class="cbm-form-label">Station *</label>
                                <select wire:model="airport_id" class="cbm-select-control" style="width: 100%;">
                                    @foreach($airports as $ap)
                                        <option value="{{ $ap->id }}">{{ $ap->kode }} - {{ $ap->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                            <div>
                                <label class="cbm-form-label">Kategori *</label>
                                <input type="text" wire:model="category" class="cbm-input-control" placeholder="Contoh: Hand Tools" style="width: 100%;">
                            </div>

                            <div>
                                <label class="cbm-form-label">Satuan *</label>
                                <input type="text" wire:model="unit" class="cbm-input-control" placeholder="EA, ROLL, BOX, SET" style="width: 100%;">
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                            <div>
                                <label class="cbm-form-label">Stok Fisik Tersedia *</label>
                                <input type="number" wire:model="stok" min="0" class="cbm-input-control" style="width: 100%;">
                            </div>

                            <div>
                                <label class="cbm-form-label">Batas Minimum Stok (Threshold) *</label>
                                <input type="number" wire:model="min_stock" min="0" class="cbm-input-control" style="width: 100%;">
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                            <div>
                                <label class="cbm-form-label">Kondisi *</label>
                                <select wire:model="kondisi" class="cbm-select-control" style="width: 100%;">
                                    <option value="Serviceable">Serviceable (Baik)</option>
                                    <option value="Unserviceable">Unserviceable (Rusak/Perbaikan)</option>
                                </select>
                            </div>

                            <div>
                                <label class="cbm-form-label">Lokasi Rak / Tool Crib</label>
                                <input type="text" wire:model="location" class="cbm-input-control" placeholder="Contoh: Tool Crib Rak A-01" style="width: 100%;">
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                            <div>
                                <label class="cbm-form-label">Tanggal Expired Kalibrasi</label>
                                <input type="date" wire:model="calibration_expiry" class="cbm-input-control" style="width: 100%;">
                            </div>

                            <div>
                                <label class="cbm-form-label">Batas Masa Pakai</label>
                                <input type="date" wire:model="useful_life_end" class="cbm-input-control" style="width: 100%;">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeItemModal" class="wf-btn">Batal</button>
                    <button type="button" wire:click="saveItem" class="wf-btn wf-btn-primary">
                        Simpan Item
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
