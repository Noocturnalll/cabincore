<div>
    <div class="cbm-page-header mod-header">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-blue">Master Data IMS</span>
            <h1 class="mod-title">Master Barang (IMS Station &amp; Specialist Project)</h1>
            <p class="mod-subtitle">Input dan kelola master spare part, material, dan barang untuk IMS Station, IMS Specialist Project, dan Gudang Pusat.</p>
        </div>

        <div class="mod-actions">
            <button wire:click="create" class="mod-btn-primary">
                + Tambah Barang
            </button>
        </div>
    </div>
    <x-flash />

    <div class="mod-card">
        <div class="mod-toolbar" style="flex-wrap:wrap; gap:.6rem;">
            <div class="mod-filters" style="flex-wrap:wrap; gap:.5rem;">
                <div class="mod-search-wrap" style="max-width: 17rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
                    </svg>
                    <input type="text" placeholder="Cari PN atau Nama Barang..." class="mod-search-input" wire:model.live.debounce.300ms="search">
                </div>

                <select wire:model.live="scopeFilter" class="cbm-form-select" style="width:auto; min-width:11rem;">
                    <option value="">Semua Peruntukan</option>
                    <option value="station">IMS Station</option>
                    <option value="specialist_project">IMS Specialist Project</option>
                    <option value="central">Gudang Pusat</option>
                </select>

                <select wire:model.live="stationFilter" class="cbm-form-select" style="width:auto; min-width:9.5rem;">
                    <option value="">Semua Station</option>
                    @foreach($airports as $ap)
                        <option value="{{ $ap->kode }}">{{ $ap->kode }} — {{ $ap->nama }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th>Part Number</th>
                        <th>Nama Barang</th>
                        <th>Peruntukan</th>
                        <th>Station</th>
                        <th>Kategori</th>
                        <th>Satuan</th>
                        <th>Status</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $record)
                        @php
                            $scopeLabel = match($record->scope_type) {
                                'specialist_project' => 'IMS Specialist Project',
                                'central' => 'Gudang Pusat',
                                default => 'IMS Station',
                            };
                            $scopeClass = match($record->scope_type) {
                                'specialist_project' => 'mod-badge-progress',
                                'central' => 'mod-badge-info',
                                default => 'mod-badge-closed',
                            };
                        @endphp
                        <tr wire:key="ims-item-{{ $record->id }}">
                            <td><strong>{{ $record->part_number }}</strong></td>
                            <td>
                                <div>{{ $record->name }}</div>
                                @if($record->location)
                                    <div style="font-size:.72rem; color:var(--cbm-text-muted);">Lokasi: {{ $record->location->code }} — {{ $record->location->name }}</div>
                                @endif
                            </td>
                            <td><span class="{{ $scopeClass }}" style="font-size:.72rem;">{{ $scopeLabel }}</span></td>
                            <td><strong>{{ $record->station_code ?: '-' }}</strong></td>
                            <td>{{ $record->category->name ?? '-' }}</td>
                            <td>{{ $record->unit->code ?? '-' }}</td>
                            <td>
                                @if($record->is_active)
                                    <span class="mod-badge-closed">Aktif</span>
                                @else
                                    <span class="mod-badge-inactive">Nonaktif</span>
                                @endif
                            </td>
                            <td style="text-align:right;"><div style="display:flex;justify-content:flex-end;gap:.5rem;">
                                <button wire:click="edit({{ $record->id }})" class="mod-action-btn">Edit</button>
                                <button wire:click="delete({{ $record->id }})" class="mod-action-btn" style="color: #ef4444; border-color: #ef4444;" wire:confirm="Yakin ingin menghapus barang ini?">Hapus</button>
                            </div></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="mod-empty">
                                    <h4 class="mod-empty-title">Data barang kosong.</h4>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($records->hasPages())
            <div class="mod-pagination">{{ $records->links() }}</div>
        @endif
    </div>

    {{-- Modal Form --}}
    @if($isOpen)
    <div style="position: fixed; inset: 0; z-index: 50; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.5);">
        <div style="background: var(--cbm-card-bg); width: 100%; max-width: 40rem; max-height: 90vh; border-radius: 1rem; box-shadow: var(--cbm-card-shadow); overflow-y: auto;">
            <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--cbm-border); display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; background: var(--cbm-card-bg); z-index: 10;">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin:0;">{{ $isEdit ? 'Edit Barang IMS' : 'Tambah Barang IMS' }}</h3>
                <button type="button" wire:click="$set('isOpen', false)" style="background: none; border: none; cursor: pointer; color: var(--cbm-text-muted);">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 1.5rem; height: 1.5rem;"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <form wire:submit.prevent="save">
                <div style="padding: 1.25rem 1.5rem; display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div>
                        <label class="cbm-form-label">Part Number *</label>
                        <input type="text" wire:model="form.part_number" class="cbm-form-input">
                        @error('form.part_number') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="cbm-form-label">Nama Barang *</label>
                        <input type="text" wire:model="form.name" class="cbm-form-input">
                        @error('form.name') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="cbm-form-label">Peruntukan (IMS) *</label>
                        <select wire:model="form.scope_type" class="cbm-form-select">
                            <option value="station">IMS Station</option>
                            <option value="specialist_project">IMS Specialist Project</option>
                            <option value="central">Gudang Pusat</option>
                        </select>
                        @error('form.scope_type') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="cbm-form-label">Station</label>
                        <select wire:model="form.station_code" class="cbm-form-select">
                            <option value="">-- Semua / Pusat --</option>
                            @foreach($airports as $ap)
                                <option value="{{ $ap->kode }}">{{ $ap->kode }} — {{ $ap->nama }}</option>
                            @endforeach
                        </select>
                        @error('form.station_code') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>

                    <div style="grid-column: span 2;">
                        <label class="cbm-form-label">Deskripsi</label>
                        <textarea wire:model="form.description" class="cbm-form-input" style="height: 3.5rem;"></textarea>
                    </div>

                    <div>
                        <label class="cbm-form-label">Kategori *</label>
                        <select wire:model="form.category_id" class="cbm-form-select">
                            <option value="">-- Pilih --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('form.category_id') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="cbm-form-label">Satuan *</label>
                        <select wire:model="form.unit_id" class="cbm-form-select">
                            <option value="">-- Pilih --</option>
                            @foreach($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->code }}</option>
                            @endforeach
                        </select>
                        @error('form.unit_id') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="cbm-form-label">Lokasi Default</label>
                        <select wire:model="form.default_location_id" class="cbm-form-select">
                            <option value="">-- Pilih --</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->code }} — {{ $loc->name }}{{ $loc->station_code ? ' ('.$loc->station_code.')' : '' }}</option>
                            @endforeach
                        </select>
                        @error('form.default_location_id') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="cbm-form-label">Minimal Stok</label>
                        <input type="number" wire:model="form.min_stock" class="cbm-form-input">
                        @error('form.min_stock') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="cbm-form-label">Tracking Type</label>
                        <select wire:model="form.tracking_type" class="cbm-form-select">
                            <option value="quantity">Quantity (Tanpa Serial)</option>
                            <option value="serial">Serial Number (S/N)</option>
                        </select>
                        @error('form.tracking_type') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>
                    <div style="display: flex; align-items: flex-end; padding-bottom: 0.5rem;">
                        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; font-weight: 500; cursor: pointer;">
                            <input type="checkbox" wire:model="form.is_active" style="width: 1rem; height: 1rem;">
                            Status Aktif
                        </label>
                    </div>
                </div>

                <div style="padding: 1rem 1.5rem; background: var(--cbm-sidebar-bg); border-top: 1px solid var(--cbm-border); display: flex; justify-content: flex-end; gap: .75rem; position: sticky; bottom: 0;">
                    <button type="button" wire:click="$set('isOpen', false)" class="mod-action-btn">Batal</button>
                    <button type="submit" class="mod-btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
