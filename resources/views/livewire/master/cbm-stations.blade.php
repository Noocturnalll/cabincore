<div>
    <x-master.page-header
        title="CBM Station & Korhub"
        subtitle="Atur pembagian Station (STA) ke masing-masing wilayah KORHUB 1–7 (Aircraft Painting tergabung dalam KORHUB 7)."
        accent="blue"
        eyebrow="Master Data"
        create-label="Tambah Station"
    />

    <x-flash />

    {{-- Ringkasan Pembagian Wilayah Korhub (Klik untuk filter) --}}
    <div class="mod-card" style="padding: 1rem 1.25rem; margin-bottom: 1rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.65rem;">
            <div>
                <div style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: var(--cbm-text-muted);">
                    Pembagian STA per Korhub (Klik kartu untuk saring tabel)
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <button type="button" wire:click="syncFromKorhub" class="mod-action-btn" title="Isi otomatis STA yang belum terdaftar di Master Station dari pembagian wilayah Korhub 1–7">
                    Sync STA dari Korhub
                </button>
                @if($korhubFilter !== '')
                    <button type="button" wire:click="$set('korhubFilter', '')" class="mod-action-btn">Tampilkan Semua Korhub</button>
                @endif
            </div>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.5rem; font-size: 0.76rem;">
            @foreach($korhubMap as $khName => $khStations)
                <button
                    type="button"
                    wire:click="$set('korhubFilter', '{{ $korhubFilter === $khName ? '' : $khName }}')"
                    style="text-align: left; cursor: pointer; background: {{ $korhubFilter === $khName ? 'var(--cbm-status-info-bg)' : (str_contains($khName, 'PAINTING') ? 'var(--cbm-lavender-surface, #2E2D4D)' : 'var(--cbm-input-bg)') }}; border: 1.5px solid {{ $korhubFilter === $khName ? 'var(--cbm-blue, #5B7FFF)' : (str_contains($khName, 'PAINTING') ? 'var(--cbm-lavender-border, #423F73)' : 'var(--cbm-card-border)') }}; border-radius: 0.55rem; padding: 0.5rem 0.7rem;"
                >
                    <strong style="color: {{ str_contains($khName, 'PAINTING') ? 'var(--cbm-lavender-text, #DAD9FB)' : 'var(--cbm-blue, #5B7FFF)' }};">{{ $khName }}:</strong>
                    <span style="color: var(--cbm-text);">{{ implode(', ', $khStations) ?: '-' }}</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Tabel Station & Korhub (Ringkas & Muat Penuh) --}}
    <div class="mod-card mod-card-accent-blue">
        <div class="mod-toolbar">
            <div class="mod-filters">
                <div class="mod-field mod-field-search">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model.live.debounce.300ms="search" class="mod-search-input" type="search" placeholder="Cari kode STA atau nama bandara..." aria-label="Cari station">
                </div>
                <label class="mod-field mod-field-labelled"><span>Korhub</span>
                    <select wire:model.live="korhubFilter" class="mod-search-input mod-input-plain">
                        <option value="">Semua Korhub</option>
                        @foreach($allKorhubFilters as $kh)
                            <option value="{{ $kh }}">{{ $kh }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="mod-field mod-field-labelled"><span>Status</span>
                    <select wire:model.live="statusFilter" class="mod-search-input mod-input-plain">
                        <option value="">Semua</option>
                        <option value="Aktif">Aktif</option>
                        <option value="Tidak Aktif">Tidak Aktif</option>
                    </select>
                </label>
            </div>
            <div class="mod-meta"><span class="mod-record-count">{{ $totals['active'] }} aktif dari {{ $totals['all'] }} STA</span></div>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th style="width:72px;">STA</th>
                        <th>NAMA BANDARA</th>
                        <th>KORHUB</th>
                        <th>DIVISI REPORTING</th>
                        <th>STATUS</th>
                        <th>CATATAN</th>
                        <th style="text-align:right; width:145px;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stations as $s)
                        <tr wire:key="cbm-sta-{{ $s->id }}">
                            <td><div class="mod-aircraft-name">{{ $s->station_code }}</div></td>
                            <td><span style="font-weight:600;">{{ $s->station_name }}</span></td>
                            <td>
                                @if($s->korhub)
                                    <span class="mod-badge-info">{{ $s->korhub }}</span>
                                @else
                                    <span style="font-size:.78rem; color:var(--cbm-text-muted);">Belum diatur</span>
                                @endif
                            </td>
                            <td>
                                <div style="display:flex; flex-wrap:wrap; gap:.3rem;">
                                    @if($s->has_cbm ?? true)
                                        <span class="mod-badge-info">CBM</span>
                                    @endif
                                    @if($s->is_painting_hub)
                                        <span class="mod-badge-lavender">Painting</span>
                                    @endif
                                    @if($s->has_aiec ?? false)
                                        <span class="mod-badge-closed">AIEC</span>
                                    @endif
                                    @if(! ($s->has_cbm ?? true) && ! $s->is_painting_hub && ! ($s->has_aiec ?? false))
                                        <span style="font-size:.78rem; color:var(--cbm-text-muted);">-</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if($s->status === 'Aktif')
                                    <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Aktif</span>
                                @else
                                    <span class="mod-badge-inactive">Tidak Aktif</span>
                                @endif
                            </td>
                            <td style="font-size:.8rem; color:var(--cbm-text-muted); max-width:16rem; white-space:normal;">
                                {{ $s->notes ?: '-' }}
                            </td>
                            <td style="text-align:right;">
                                <div style="display:flex; justify-content:flex-end; gap:.45rem;">
                                    <button type="button" wire:click="edit({{ $s->id }})" class="mod-action-btn">Edit</button>
                                    <button type="button" wire:click="delete({{ $s->id }})" wire:confirm="Hapus STA {{ $s->station_code }}?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">
                            <div class="mod-empty">
                                <div class="mod-empty-title">Tidak ada station yang cocok</div>
                                <div class="mod-empty-sub">Ubah filter, klik "Sync STA dari Korhub" untuk mengisi otomatis dari daftar Korhub 1–7, atau klik "Tambah Station".</div>
                                @if($totals['all'] === 0)
                                    <div style="margin-top:.75rem;">
                                        <button type="button" wire:click="syncFromKorhub" class="mod-action-btn">Sync STA dari Korhub</button>
                                    </div>
                                @endif
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($stations->hasPages())
            <div class="mod-pagination">{{ $stations->links() }}</div>
        @endif
    </div>

    {{-- Modal Tambah / Edit Station & Korhub --}}
    <x-master.modal :show="$isOpen" :title="$isEditMode ? 'Edit Station & Korhub' : 'Tambah Station Baru'" subtitle="Tentukan STA ini masuk ke wilayah KORHUB 1–7 dan apakah termasuk hub Aircraft Painting (KORHUB 7)." :submit="$isEditMode ? 'update' : 'store'" max-width="30rem">
        <div style="display:grid; grid-template-columns: 1fr 2fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="cs-kode">Kode STA *</label>
                <input id="cs-kode" type="text" wire:model.live.debounce.300ms="station_code" class="cbm-form-input" maxlength="10" placeholder="KNO" style="text-transform:uppercase;" list="cbm-airports-list" autocomplete="off">
                <datalist id="cbm-airports-list">
                    @foreach($airports as $ap)
                        <option value="{{ $ap->kode }}">{{ $ap->nama }} ({{ $ap->kota }})</option>
                    @endforeach
                </datalist>
                @error('station_code') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="cs-nama">Nama Bandara *</label>
                <input id="cs-nama" type="text" wire:model="station_name" class="cbm-form-input" placeholder="Kualanamu International">
                @error('station_name') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="cbm-form-group">
            <label class="cbm-form-label" for="cs-korhub">Wilayah Korhub *</label>
            <div class="cbm-select-wrap">
                <select id="cs-korhub" wire:model="korhub" class="cbm-form-select">
                    <option value="">-- Pilih Korhub --</option>
                    @foreach($korhubOptions as $kh)
                        <option value="{{ $kh }}">{{ $kh }}</option>
                    @endforeach
                </select>
            </div>
            @error('korhub') <span class="mod-field-error">{{ $message }}</span> @enderror
        </div>

        <div class="cbm-form-group">
            <label class="cbm-form-label">Divisi Aktif di Denah Reporting</label>
            <div style="display:flex; flex-wrap:wrap; gap:.85rem; margin-top:.35rem;">
                <label style="display:inline-flex; align-items:center; gap:.4rem; font-size:.82rem; color:var(--cbm-text); cursor:pointer;">
                    <input type="checkbox" wire:model="has_cbm"> <span>CBM</span>
                </label>
                <label style="display:inline-flex; align-items:center; gap:.4rem; font-size:.82rem; color:var(--cbm-text); cursor:pointer;">
                    <input type="checkbox" wire:model="is_painting_hub"> <span>Painting</span>
                </label>
                <label style="display:inline-flex; align-items:center; gap:.4rem; font-size:.82rem; color:var(--cbm-text); cursor:pointer;">
                    <input type="checkbox" wire:model="has_aiec"> <span>AIEC</span>
                </label>
            </div>
            <span class="mod-hint-inline">Centang divisi agar STA ini muncul di denah reporting divisi terkait.</span>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 2fr; gap:.75rem;">
            <div class="cbm-form-group" style="margin-bottom:0;">
                <label class="cbm-form-label" for="cs-status">Status *</label>
                <div class="cbm-select-wrap">
                    <select id="cs-status" wire:model="status" class="cbm-form-select">
                        <option value="Aktif">Aktif</option>
                        <option value="Tidak Aktif">Tidak Aktif</option>
                    </select>
                </div>
                @error('status') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group" style="margin-bottom:0;">
                <label class="cbm-form-label" for="cs-notes">Catatan (Opsional)</label>
                <input id="cs-notes" type="text" wire:model="notes" class="cbm-form-input" placeholder="Mis. Hub Sumatera Utara">
                @error('notes') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </x-master.modal>
</div>
