<div>
    <x-master.page-header
        title="Inspection Checklist Master"
        subtitle="Kelola poin pemeriksaan ACSC (beserta bobot area) dan Self Audit tanpa perlu mengubah kode."
        accent="blue"
        eyebrow="Master Data"
        :create-label="$canManage ? 'Tambah Item Checklist' : null"
    />

    <x-flash />

    {{-- Tab Switcher + Shortcut Links --}}
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.75rem; margin-bottom:1rem;">
        <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
            <button type="button" wire:click="setTab('acsc')" class="mod-action-btn" style="{{ $activeTab === 'acsc' ? 'background:var(--cbm-blue,#3b82f6);color:#fff;border-color:var(--cbm-blue,#3b82f6);font-weight:700;' : '' }}">
                Checklist ACSC ({{ $acscCount }} aktif)
            </button>
            <button type="button" wire:click="setTab('self_audit')" class="mod-action-btn" style="{{ $activeTab === 'self_audit' ? 'background:var(--cbm-blue,#3b82f6);color:#fff;border-color:var(--cbm-blue,#3b82f6);font-weight:700;' : '' }}">
                Checklist Self Audit ({{ $selfAuditCount }} aktif)
            </button>
        </div>
        <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
            <a href="{{ route('master.data', 'surveyor') }}" wire:navigate class="mod-action-btn">Kelola Daftar Surveyor &rarr;</a>
            <a href="{{ route('master.data', 'operational_rule') }}" wire:navigate class="mod-action-btn">Aturan Penalti &amp; Grade &rarr;</a>
            <a href="{{ route('master.hub') }}" wire:navigate class="mod-action-btn">&larr; Pusat Master</a>
        </div>
    </div>

    @if($activeTab === 'acsc' && !empty($acscAreaWeights))
        <div class="mod-card" style="padding:.85rem 1.1rem; margin-bottom:1rem;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.5rem; margin-bottom:.5rem;">
                <span style="font-size:.75rem; font-weight:800; text-transform:uppercase; color:var(--cbm-text-muted);">Ringkasan Bobot Area ACSC</span>
                <span class="{{ $totalAcscWeight === 100 ? 'mod-badge-closed' : 'mod-badge-open' }}">Total Bobot: {{ $totalAcscWeight }}%</span>
            </div>
            <div style="display:flex; flex-wrap:wrap; gap:.45rem;">
                @foreach($acscAreaWeights as $aName => $aWeight)
                    <span class="mod-badge-neutral" style="font-size:.75rem;">{{ $aName }}: <strong>{{ $aWeight }}%</strong></span>
                @endforeach
            </div>
        </div>
    @endif

    <div class="mod-card mod-card-accent-blue">
        <div class="mod-toolbar">
            <div class="mod-filters">
                <div class="mod-field mod-field-search">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model.live.debounce.250ms="search" class="mod-search-input" type="search" placeholder="Cari area, grup, atau poin pemeriksaan..." aria-label="Cari checklist">
                </div>
                <label class="mod-field mod-field-labelled"><span>Area</span>
                    <select wire:model.live="areaFilter" class="mod-search-input mod-input-plain">
                        <option value="">Semua Area</option>
                        @foreach($areas as $a)
                            <option value="{{ $a }}">{{ $a }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="mod-meta"><span class="mod-record-count">{{ $items->count() }} item</span></div>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>
                        @if($activeTab === 'acsc')
                            <th>AREA</th>
                            <th>BOBOT</th>
                            <th>GRUP</th>
                            <th>ITEM PEMERIKSAAN</th>
                        @else
                            <th>KODE</th>
                            <th>AREA</th>
                            <th>NO</th>
                            <th>POIN PEMERIKSAAN</th>
                        @endif
                        <th>STATUS</th>
                        @if($canManage)<th style="text-align:right;">ACTION</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $row)
                        <tr wire:key="chk-{{ $row->id }}" style="{{ $row->is_active ? '' : 'opacity:.55;' }}">
                            @if($activeTab === 'acsc')
                                <td><strong>{{ $row->area_name }}</strong></td>
                                <td><span class="mod-badge-info">{{ $row->area_weight }}%</span></td>
                                <td style="font-size:.82rem; color:var(--cbm-text-muted);">{{ $row->group_label ?: '-' }}</td>
                                <td>{{ $row->item_label }}</td>
                            @else
                                <td><strong>{{ $row->area_code }}</strong></td>
                                <td style="font-weight:600;">{{ $row->area_name }}</td>
                                <td>{{ $row->item_no }}</td>
                                <td style="max-width:34rem; line-height:1.45;">{{ $row->item_label }}</td>
                            @endif
                            <td>
                                @if($row->is_active)
                                    <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Aktif</span>
                                @else
                                    <span class="mod-badge-inactive">Nonaktif</span>
                                @endif
                            </td>
                            @if($canManage)
                                <td style="text-align:right;">
                                    <div style="display:flex;justify-content:flex-end;gap:.45rem;flex-wrap:wrap;">
                                        <button type="button" wire:click="edit({{ $row->id }})" class="mod-action-btn">Edit</button>
                                        <button type="button" wire:click="toggle({{ $row->id }})" class="mod-action-btn">{{ $row->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        <button type="button" wire:click="delete({{ $row->id }})" wire:confirm="Hapus item checklist ini?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canManage ? 6 : 5 }}">
                            <div class="mod-empty">
                                <div class="mod-empty-title">Belum ada item checklist</div>
                                <div class="mod-empty-sub">Klik "Tambah Item Checklist" untuk mulai menambahkan poin pemeriksaan.</div>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-master.modal :show="$isOpen" :title="($itemId ? 'Edit ' : 'Tambah ').($activeTab === 'acsc' ? 'Item Checklist ACSC' : 'Poin Self Audit')" submit="save" max-width="34rem">
        @if($activeTab === 'acsc')
            <div style="display:grid; grid-template-columns: 2fr 1fr; gap:.75rem;">
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="chk-area">Nama Area *</label>
                    <input id="chk-area" type="text" wire:model="area_name" class="cbm-form-input" placeholder="CABIN" list="acsc-area-list" style="text-transform:uppercase;">
                    <datalist id="acsc-area-list">
                        @foreach($areas as $a)<option value="{{ $a }}"></option>@endforeach
                    </datalist>
                    @error('area_name') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="chk-weight">Bobot Area (%) *</label>
                    <input id="chk-weight" type="number" wire:model="area_weight" class="cbm-form-input" min="0" max="100">
                    @error('area_weight') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="chk-group">Sub-Grup (Opsional, mis. Y CLASS SEAT)</label>
                <input id="chk-group" type="text" wire:model="group_label" class="cbm-form-input" placeholder="Kosongkan jika tidak ada sub-grup" style="text-transform:uppercase;">
                @error('group_label') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="chk-label">Nama Item Pemeriksaan *</label>
                <input id="chk-label" type="text" wire:model="item_label" class="cbm-form-input" placeholder="WINDOW SHADES">
                @error('item_label') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        @else
            <div style="display:grid; grid-template-columns: 1fr 2fr 1fr; gap:.75rem;">
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="sa-code">Kode Area *</label>
                    <input id="sa-code" type="text" wire:model="area_code" class="cbm-form-input" placeholder="E" maxlength="20" style="text-transform:uppercase;">
                    @error('area_code') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="sa-area">Nama Area *</label>
                    <input id="sa-area" type="text" wire:model="area_name" class="cbm-form-input" placeholder="E. CABIN AREA" list="sa-area-list">
                    <datalist id="sa-area-list">
                        @foreach($areas as $a)<option value="{{ $a }}"></option>@endforeach
                    </datalist>
                    @error('area_name') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="sa-no">No. Item *</label>
                    <input id="sa-no" type="number" wire:model="item_no" class="cbm-form-input" min="1">
                    @error('item_no') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="sa-label">Deskripsi Poin Pemeriksaan *</label>
                <textarea id="sa-label" wire:model="item_label" class="cbm-form-input" rows="3" placeholder="Ensure the cabin area is clean and satisfied."></textarea>
                @error('item_label') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        @endif

        <div style="display:flex; gap:1rem; align-items:center;">
            <div class="cbm-form-group" style="margin:0; max-width:8rem;">
                <label class="cbm-form-label" for="chk-sort">Urutan</label>
                <input id="chk-sort" type="number" wire:model="sort_order" class="cbm-form-input" min="0">
            </div>
            <label style="display:flex;align-items:center;gap:.45rem;margin-top:1.1rem;font-size:.85rem;">
                <input type="checkbox" wire:model="is_active"> Aktif
            </label>
        </div>
    </x-master.modal>
</div>
