<div>
    @if(! $embedded)
        <x-master.page-header
            title="Master Capacity ({{ $activeTab === 'painting' ? 'Painting' : 'AIEC / DCIE' }})"
            subtitle="Atur target kapasitas harian untuk tabel Capacity & Recap Meeting."
            accent="blue"
            eyebrow="Master Data"
            :create-label="$canManage ? ($activeTab === 'painting' ? 'Tambah Baris Painting' : 'Tambah Station AIEC') : null"
        />

        <x-flash />

        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.75rem; margin-bottom:1rem;">
            <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
                <button type="button" wire:click="setTab('painting')" class="mod-action-btn" style="{{ $activeTab === 'painting' ? 'background:var(--cbm-blue,#3b82f6);color:#fff;border-color:var(--cbm-blue,#3b82f6);font-weight:700;' : '' }}">
                    Capacity Painting ({{ $paintingRows->count() }} baris)
                </button>
                <button type="button" wire:click="setTab('aiec')" class="mod-action-btn" style="{{ $activeTab === 'aiec' ? 'background:var(--cbm-blue,#3b82f6);color:#fff;border-color:var(--cbm-blue,#3b82f6);font-weight:700;' : '' }}">
                    Capacity AIEC / DCIE ({{ $aiecRows->count() }} station &bull; Total {{ $totalAiecDcieCap }})
                </button>
            </div>
            <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
                <a href="{{ route('modules.capacity') }}" wire:navigate class="mod-action-btn">Lihat Tabel Capacity &rarr;</a>
                <a href="{{ route('modules.ppo', ['tab' => 'meeting']) }}" wire:navigate class="mod-action-btn">Recap Meeting PPO &rarr;</a>
                <a href="{{ route('master.hub') }}" wire:navigate class="mod-action-btn">&larr; Pusat Master</a>
            </div>
        </div>
    @else
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.75rem; margin-bottom:.85rem;">
            <div>
                <div style="font-size:.95rem; font-weight:800; color:var(--cbm-text);">
                    {{ $activeTab === 'painting' ? 'Master Capacity Painting (STA × AOC × QTY)' : 'Master Capacity AIEC / DCIE (STA × DCI × DCE)' }}
                </div>
                <div style="font-size:.76rem; color:var(--cbm-text-muted);">
                    {{ $activeTab === 'painting' ? 'Mengatur baris station, maskapai, dan target QTY harian pada tabel PAINTING CAPACITY.' : 'Mengatur kapasitas harian DCI, DCE, Total Capacity (DCIE), dan GC pada tabel DCIE REPORT.' }}
                </div>
            </div>
            <div style="display:flex; gap:.5rem; flex-wrap:wrap; align-items:center;">
                @if($activeTab === 'painting')
                    <a href="{{ route('modules.capacity', ['div' => 'painting']) }}" wire:navigate class="mod-action-btn">Lihat Tabel Painting &rarr;</a>
                @else
                    <a href="{{ route('modules.capacity', ['div' => 'aiec']) }}" wire:navigate class="mod-action-btn">Lihat DCIE Report &rarr;</a>
                @endif
                @if($canManage)
                    <button type="button" wire:click="create" class="mod-btn-primary">
                        {{ $activeTab === 'painting' ? '+ Tambah Baris Painting' : '+ Tambah Station AIEC' }}
                    </button>
                @endif
            </div>
        </div>
    @endif

    <div class="mod-card mod-card-accent-blue">
        <div class="mod-toolbar">
            <div class="mod-filters">
                <div class="mod-field mod-field-search">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model.live.debounce.250ms="search" class="mod-search-input" type="search" placeholder="{{ $activeTab === 'painting' ? 'Cari station atau AOC...' : 'Cari station AIEC...' }}" aria-label="Cari">
                </div>
            </div>
            <div class="mod-meta"><span class="mod-record-count">{{ $activeTab === 'painting' ? $paintingRows->count().' baris' : $aiecRows->count().' station' }}</span></div>
        </div>

        @if($activeTab === 'painting')
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>URUTAN</th>
                            <th>STA</th>
                            <th>AOC</th>
                            <th>QTY / HARI</th>
                            <th>MODE TAMPILAN QTY</th>
                            <th>CATATAN</th>
                            <th>STATUS</th>
                            @if($canManage)<th style="text-align:right;">ACTION</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($paintingRows as $row)
                            <tr wire:key="pc-{{ $row->id }}" style="{{ $row->is_active ? '' : 'opacity:.55;' }}">
                                <td>{{ $row->sort_order }}</td>
                                <td><div class="mod-aircraft-name">{{ $row->station_code }}</div></td>
                                <td><span class="mod-badge-info">{{ $row->aoc_code }}</span></td>
                                <td><strong>{{ $row->qty }}</strong></td>
                                <td>
                                    @if($row->qty_mode === \App\Models\PaintingCapacityConfig::MODE_SHARED_STATION)
                                        <span class="mod-badge-lavender">Gabungan 1 Station</span>
                                    @else
                                        <span class="mod-badge-neutral">Per AOC</span>
                                    @endif
                                </td>
                                <td style="font-size:.8rem; color:var(--cbm-text-muted);">{{ $row->notes ?: '-' }}</td>
                                <td>
                                    @if($row->is_active)
                                        <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Aktif</span>
                                    @else
                                        <span class="mod-badge-inactive">Nonaktif</span>
                                    @endif
                                </td>
                                @if($canManage)
                                    <td style="text-align:right;">
                                        <div style="display:flex;justify-content:flex-end;gap:.45rem;">
                                            <button type="button" wire:click="editPainting({{ $row->id }})" class="mod-action-btn">Edit</button>
                                            <button type="button" wire:click="togglePainting({{ $row->id }})" class="mod-action-btn">{{ $row->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                            <button type="button" wire:click="deletePainting({{ $row->id }})" wire:confirm="Hapus {{ $row->station_code }} - {{ $row->aoc_code }}?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canManage ? 8 : 7 }}"><div class="mod-empty"><div class="mod-empty-title">Belum ada data Painting Capacity</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>URUTAN</th>
                            <th>STA</th>
                            <th style="text-align:center;">DCI CAP</th>
                            <th style="text-align:center;">DCE CAP</th>
                            <th style="text-align:center;">TOTAL CAPACITY (DCIE)</th>
                            <th style="text-align:center;">GC CAP</th>
                            <th>KETERANGAN</th>
                            <th>STATUS</th>
                            @if($canManage)<th style="text-align:right;">ACTION</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($aiecRows as $row)
                            <tr wire:key="ac-{{ $row->id }}" style="{{ $row->is_active ? '' : 'opacity:.55;' }}">
                                <td>{{ $row->sort_order }}</td>
                                <td><div class="mod-aircraft-name">{{ $row->station }}</div></td>
                                <td style="text-align:center;">{{ $row->dci_capacity }}</td>
                                <td style="text-align:center;">{{ $row->dce_capacity }}</td>
                                <td style="text-align:center;"><strong style="font-size:.95rem; color:var(--cbm-blue,#3b82f6);">{{ (int) $row->dci_capacity + (int) $row->dce_capacity }}</strong></td>
                                <td style="text-align:center;">{{ $row->gc_capacity }}</td>
                                <td style="font-size:.8rem; color:var(--cbm-text-muted);">{{ $row->remarks ?: '-' }}</td>
                                <td>
                                    @if($row->is_active)
                                        <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Aktif</span>
                                    @else
                                        <span class="mod-badge-inactive">Nonaktif</span>
                                    @endif
                                </td>
                                @if($canManage)
                                    <td style="text-align:right;">
                                        <div style="display:flex;justify-content:flex-end;gap:.45rem;">
                                            <button type="button" wire:click="editAiec({{ $row->id }})" class="mod-action-btn">Edit</button>
                                            <button type="button" wire:click="toggleAiec({{ $row->id }})" class="mod-action-btn">{{ $row->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                            <button type="button" wire:click="deleteAiec({{ $row->id }})" wire:confirm="Hapus station {{ $row->station }} dari AIEC Capacity?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canManage ? 9 : 8 }}"><div class="mod-empty"><div class="mod-empty-title">Belum ada data AIEC Capacity</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Modal Painting Capacity --}}
    <x-master.modal :show="$isPaintingOpen" :title="$paintingId ? 'Edit Baris Painting Capacity' : 'Tambah Baris Painting Capacity'" subtitle="Mengatur baris STA, AOC, dan target QTY pada tabel PAINTING CAPACITY." submit="savePainting" max-width="30rem">
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="pc-sta">Station (STA) *</label>
                <input id="pc-sta" type="text" wire:model="p_station" class="cbm-form-input" list="pc-airports" maxlength="10" style="text-transform:uppercase;">
                <datalist id="pc-airports">
                    @foreach($airports as $ap)<option value="{{ $ap->kode }}">{{ $ap->nama }}</option>@endforeach
                </datalist>
                @error('p_station') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="pc-aoc">Maskapai (AOC) *</label>
                <div class="cbm-select-wrap">
                    <select id="pc-aoc" wire:model="p_aoc" class="cbm-form-select">
                        @foreach($aocOptions as $code => $name)
                            <option value="{{ $code }}">{{ $code }} - {{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                @error('p_aoc') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        <div style="display:grid; grid-template-columns: 1fr 2fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="pc-qty">QTY / Hari *</label>
                <input id="pc-qty" type="number" wire:model="p_qty" class="cbm-form-input" min="0" max="99">
                @error('p_qty') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="pc-mode">Mode QTY di Tabel *</label>
                <div class="cbm-select-wrap">
                    <select id="pc-mode" wire:model="p_qty_mode" class="cbm-form-select">
                        <option value="per_aoc">Per AOC (masing-masing baris, mis. CGK)</option>
                        <option value="shared_station">Gabungan 1 Station (sel QTY di-merge, mis. SUB)</option>
                    </select>
                </div>
            </div>
        </div>
        <div style="display:grid; grid-template-columns: 1fr 2fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="pc-sort">Urutan</label>
                <input id="pc-sort" type="number" wire:model="p_sort_order" class="cbm-form-input" min="0">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="pc-notes">Catatan (Opsional)</label>
                <input id="pc-notes" type="text" wire:model="p_notes" class="cbm-form-input">
            </div>
        </div>
        <label style="display:flex;align-items:center;gap:.45rem;font-size:.85rem;">
            <input type="checkbox" wire:model="p_active"> Aktif
        </label>
    </x-master.modal>

    {{-- Modal AIEC Capacity --}}
    <x-master.modal :show="$isAiecOpen" :title="$aiecId ? 'Edit Station AIEC Capacity' : 'Tambah Station AIEC Capacity'" subtitle="Total Capacity DCIE di tabel DCIE REPORT otomatis = DCI + DCE." submit="saveAiec" max-width="30rem">
        <div style="display:grid; grid-template-columns: 2fr 1fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="ac-sta">Station (STA) *</label>
                <input id="ac-sta" type="text" wire:model="a_station" class="cbm-form-input" list="ac-airports" maxlength="10" style="text-transform:uppercase;">
                <datalist id="ac-airports">
                    @foreach($airports as $ap)<option value="{{ $ap->kode }}">{{ $ap->nama }}</option>@endforeach
                </datalist>
                @error('a_station') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="ac-sort">Urutan</label>
                <input id="ac-sort" type="number" wire:model="a_sort_order" class="cbm-form-input" min="0">
            </div>
        </div>
        <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="ac-dci">Kapasitas DCI *</label>
                <input id="ac-dci" type="number" wire:model.live="a_dci_capacity" class="cbm-form-input" min="0" max="50">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="ac-dce">Kapasitas DCE *</label>
                <input id="ac-dce" type="number" wire:model.live="a_dce_capacity" class="cbm-form-input" min="0" max="50">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="ac-gc">Kapasitas GC *</label>
                <input id="ac-gc" type="number" wire:model="a_gc_capacity" class="cbm-form-input" min="0" max="100">
            </div>
        </div>
        <div style="padding:.55rem .8rem; border-radius:.5rem; background:var(--cbm-input-bg); border:1px solid var(--cbm-card-border); font-size:.82rem; margin-bottom:.85rem;">
            Total <strong>CAPACITY (DCIE)</strong> yang tampil di tabel DCIE Report: <strong>{{ (int) $a_dci_capacity + (int) $a_dce_capacity }}</strong> pesawat / hari.
        </div>
        <div class="cbm-form-group">
            <label class="cbm-form-label" for="ac-rem">Keterangan Default</label>
            <input id="ac-rem" type="text" wire:model="a_remarks" class="cbm-form-input" placeholder="Opsional">
        </div>
        <label style="display:flex;align-items:center;gap:.45rem;font-size:.85rem;">
            <input type="checkbox" wire:model="a_active"> Aktif di Tabel DCIE Report
        </label>
    </x-master.modal>
</div>
