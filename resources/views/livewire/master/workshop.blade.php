<div>
    <x-master.page-header
        title="Workshop Master (Catalog &amp; Racks)"
        subtitle="Kelola katalog komponen perbaikan dan daftar lokasi rak penyimpanan untuk modul Specialist Project."
        accent="blue"
        eyebrow="Master Data"
        :create-label="$canManage ? ($activeTab === 'catalog' ? 'Tambah Item Katalog' : 'Tambah Rak Workshop') : null"
    />

    <x-flash />

    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.75rem; margin-bottom:1rem;">
        <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
            <button type="button" wire:click="setTab('catalog')" class="mod-action-btn" style="{{ $activeTab === 'catalog' ? 'background:var(--cbm-blue,#3b82f6);color:#fff;border-color:var(--cbm-blue,#3b82f6);font-weight:700;' : '' }}">
                Katalog Komponen ({{ $catalog->count() }})
            </button>
            <button type="button" wire:click="setTab('racks')" class="mod-action-btn" style="{{ $activeTab === 'racks' ? 'background:var(--cbm-blue,#3b82f6);color:#fff;border-color:var(--cbm-blue,#3b82f6);font-weight:700;' : '' }}">
                Lokasi &amp; Rak Workshop ({{ $racks->count() }})
            </button>
        </div>
        <a href="{{ route('master.hub') }}" wire:navigate class="mod-action-btn">&larr; Pusat Master</a>
    </div>

    <div class="mod-card mod-card-accent-blue">
        <div class="mod-toolbar">
            <div class="mod-filters">
                <div class="mod-field mod-field-search">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model.live.debounce.250ms="search" class="mod-search-input" type="search" placeholder="{{ $activeTab === 'catalog' ? 'Cari part number, nama, atau kategori...' : 'Cari kode rak, nama, atau station...' }}" aria-label="Cari">
                </div>
            </div>
            <div class="mod-meta"><span class="mod-record-count">{{ $activeTab === 'catalog' ? $catalog->count().' item' : $racks->count().' rak' }}</span></div>
        </div>

        @if($activeTab === 'catalog')
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>PART NUMBER</th>
                            <th>NAMA KOMPONEN</th>
                            <th>KATEGORI</th>
                            <th>ATA</th>
                            <th>LEAD TIME</th>
                            @if($canManage)<th style="text-align:right;">ACTION</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($catalog as $item)
                            <tr wire:key="wcat-{{ $item->id }}">
                                <td><strong>{{ $item->part_number }}</strong></td>
                                <td>
                                    <div style="font-weight:600;">{{ $item->part_name }}</div>
                                    @if($item->description)<div style="font-size:.76rem; color:var(--cbm-text-muted);">{{ $item->description }}</div>@endif
                                </td>
                                <td><span class="mod-badge-neutral">{{ $item->category }}</span></td>
                                <td>{{ $item->ata_chapter }}</td>
                                <td>{{ $item->standard_lead_time_days }} hari</td>
                                @if($canManage)
                                    <td style="text-align:right;">
                                        <div style="display:flex;justify-content:flex-end;gap:.45rem;">
                                            <button type="button" wire:click="editCatalog({{ $item->id }})" class="mod-action-btn">Edit</button>
                                            <button type="button" wire:click="deleteCatalog({{ $item->id }})" wire:confirm="Hapus item katalog ini?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canManage ? 6 : 5 }}"><div class="mod-empty"><div class="mod-empty-title">Belum ada katalog workshop</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>KODE RAK</th>
                            <th>NAMA RAK</th>
                            <th>STATION</th>
                            <th>ZONA</th>
                            <th>CATATAN</th>
                            @if($canManage)<th style="text-align:right;">ACTION</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($racks as $rack)
                            <tr wire:key="wrack-{{ $rack->id }}">
                                <td><strong>{{ $rack->rack_code }}</strong></td>
                                <td style="font-weight:600;">{{ $rack->rack_name }}</td>
                                <td><span class="mod-badge-info">{{ $rack->station }}</span></td>
                                <td><span class="mod-badge-neutral">{{ $zones[$rack->zone] ?? $rack->zone }}</span></td>
                                <td style="font-size:.8rem; color:var(--cbm-text-muted);">{{ $rack->notes ?: '-' }}</td>
                                @if($canManage)
                                    <td style="text-align:right;">
                                        <div style="display:flex;justify-content:flex-end;gap:.45rem;">
                                            <button type="button" wire:click="editRack({{ $rack->id }})" class="mod-action-btn">Edit</button>
                                            <button type="button" wire:click="deleteRack({{ $rack->id }})" wire:confirm="Hapus rak {{ $rack->rack_code }}?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canManage ? 6 : 5 }}"><div class="mod-empty"><div class="mod-empty-title">Belum ada rak workshop</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <x-master.modal :show="$isCatalogOpen" :title="$catalogId ? 'Edit Komponen Katalog' : 'Tambah Komponen Katalog'" submit="saveCatalog" max-width="32rem">
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="wc-pn">Part Number *</label>
                <input id="wc-pn" type="text" wire:model="c_part_number" class="cbm-form-input" style="text-transform:uppercase;">
                @error('c_part_number') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="wc-ata">ATA Chapter *</label>
                <input id="wc-ata" type="text" wire:model="c_ata_chapter" class="cbm-form-input" placeholder="25">
            </div>
        </div>
        <div class="cbm-form-group">
            <label class="cbm-form-label" for="wc-name">Nama Komponen *</label>
            <input id="wc-name" type="text" wire:model="c_part_name" class="cbm-form-input">
            @error('c_part_name') <span class="mod-field-error">{{ $message }}</span> @enderror
        </div>
        <div style="display:grid; grid-template-columns: 2fr 1fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="wc-cat">Kategori *</label>
                <input id="wc-cat" type="text" wire:model="c_category" class="cbm-form-input" placeholder="Cabin Furnishings">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="wc-lt">Lead Time (Hari) *</label>
                <input id="wc-lt" type="number" wire:model="c_lead_time" class="cbm-form-input" min="0">
            </div>
        </div>
        <div class="cbm-form-group" style="margin-bottom:0;">
            <label class="cbm-form-label" for="wc-desc">Keterangan</label>
            <textarea id="wc-desc" wire:model="c_description" class="cbm-form-input" rows="2"></textarea>
        </div>
    </x-master.modal>

    <x-master.modal :show="$isRackOpen" :title="$rackId ? 'Edit Rak Workshop' : 'Tambah Rak Workshop'" submit="saveRack" max-width="30rem">
        <div style="display:grid; grid-template-columns: 1fr 2fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="wr-code">Kode Rak *</label>
                <input id="wr-code" type="text" wire:model="r_rack_code" class="cbm-form-input" placeholder="BTH-R01" style="text-transform:uppercase;">
                @error('r_rack_code') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="wr-name">Nama Rak *</label>
                <input id="wr-name" type="text" wire:model="r_rack_name" class="cbm-form-input" placeholder="Rak Seat & Cushion">
                @error('r_rack_name') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="wr-sta">Station *</label>
                <input id="wr-sta" type="text" wire:model="r_station" class="cbm-form-input" list="wr-airports" style="text-transform:uppercase;">
                <datalist id="wr-airports">
                    @foreach($airports as $ap)<option value="{{ $ap->kode }}">{{ $ap->nama }}</option>@endforeach
                </datalist>
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="wr-zone">Zona *</label>
                <div class="cbm-select-wrap">
                    <select id="wr-zone" wire:model="r_zone" class="cbm-form-select">
                        @foreach($zones as $zk => $zl)
                            <option value="{{ $zk }}">{{ $zl }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="cbm-form-group" style="margin-bottom:0;">
            <label class="cbm-form-label" for="wr-notes">Catatan</label>
            <input id="wr-notes" type="text" wire:model="r_notes" class="cbm-form-input">
        </div>
    </x-master.modal>
</div>
