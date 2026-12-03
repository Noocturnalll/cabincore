<div>
    <x-master.page-header
        title="Master Maskapai (AOC)"
        subtitle="Daftar kode maskapai yang otomatis dipakai di seluruh form, filter, dan laporan (DJA, NSRDI, ACSC, Self Audit, PPO, dll.)."
        accent="blue"
        eyebrow="Master Data"
        :create-label="$canManage ? 'Tambah Maskapai' : null"
    />

    <x-flash />

    <div class="mod-card mod-card-accent-blue">
        <div class="mod-toolbar">
            <div class="mod-filters">
                <div class="mod-field mod-field-search">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model.live.debounce.250ms="search" class="mod-search-input" type="search" placeholder="Cari kode atau nama maskapai..." aria-label="Cari maskapai">
                </div>
                <a href="{{ route('master.hub') }}" wire:navigate class="mod-action-btn">&larr; Pusat Master</a>
                <a href="{{ route('master.data', 'aircraft_type') }}" wire:navigate class="mod-action-btn">Tipe Pesawat &middot; {{ $aircraftTypesCount }}</a>
                <a href="{{ route('master.aircraft') }}" wire:navigate class="mod-action-btn">Armada Pesawat</a>
                @if($canManage)
                    <button type="button" wire:click="syncMasterFleet" class="mod-action-btn" style="color:var(--cbm-blue,#3b82f6);border-color:rgba(59,130,246,.35);">
                        Sinkronkan Maskapai &amp; Armada
                    </button>
                @endif
            </div>
            <div class="mod-meta"><span class="mod-record-count">{{ $aocs->count() }} maskapai</span></div>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th>KODE AOC</th>
                        <th>NAMA MASKAPAI</th>
                        <th>ALIAS / NAMA LAIN</th>
                        <th>TIPE PESAWAT</th>
                        <th>ARMADA</th>
                        <th>TAMPIL DI LAPORAN</th>
                        <th>STATUS</th>
                        @if($canManage)<th style="text-align:right;">ACTION</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($aocs as $aoc)
                        @php($aocTypes = $typesByAoc[$aoc->id] ?? [])
                        <tr wire:key="aoc-{{ $aoc->id }}" style="{{ $aoc->is_active ? '' : 'opacity:.55;' }}">
                            <td><div class="mod-aircraft-name">{{ $aoc->code }}</div></td>
                            <td><strong>{{ $aoc->name }}</strong></td>
                            <td style="font-size:.82rem; color:var(--cbm-text-muted);">{{ implode(', ', (array) ($aoc->aliases ?? [])) ?: '-' }}</td>
                            <td>
                                @if($aocTypes !== [])
                                    <div style="display:flex; flex-wrap:wrap; gap:.3rem;">
                                        @foreach($aocTypes as $typeLabel => $typeCnt)
                                            <span class="mod-badge-neutral" style="font-size:.72rem;">{{ $typeLabel }} &middot; {{ $typeCnt }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span style="font-size:.8rem; color:var(--cbm-text-muted);">-</span>
                                @endif
                            </td>
                            <td><span class="mod-badge-neutral">{{ $aoc->aircraft_count }} pesawat</span></td>
                            <td>
                                @if($aoc->include_in_report)
                                    <span class="mod-badge-info">Ya</span>
                                @else
                                    <span class="mod-badge-inactive">Tidak</span>
                                @endif
                            </td>
                            <td>
                                @if($aoc->is_active)
                                    <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Aktif</span>
                                @else
                                    <span class="mod-badge-inactive">Nonaktif</span>
                                @endif
                            </td>
                            @if($canManage)
                                <td style="text-align:right;">
                                    <div style="display:flex;justify-content:flex-end;gap:.5rem;flex-wrap:wrap;">
                                        <button type="button" wire:click="edit({{ $aoc->id }})" class="mod-action-btn">Edit</button>
                                        <button type="button" wire:click="toggle({{ $aoc->id }})" class="mod-action-btn">{{ $aoc->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        <button type="button" wire:click="delete({{ $aoc->id }})" wire:confirm="Hapus maskapai {{ $aoc->code }}?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canManage ? 8 : 7 }}">
                            <div class="mod-empty">
                                <div class="mod-empty-title">Belum ada data maskapai</div>
                                <div class="mod-empty-sub">Klik "Tambah Maskapai" untuk menambahkan kode AOC baru.</div>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-master.modal :show="$isOpen" :title="$aocId ? 'Edit Maskapai (AOC)' : 'Tambah Maskapai Baru'" subtitle="Perubahan otomatis muncul di dropdown maskapai seluruh modul." submit="save" max-width="30rem">
        <div style="display:grid; grid-template-columns: 1fr 2fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="aoc-code">Kode AOC *</label>
                <input id="aoc-code" type="text" wire:model="code" class="cbm-form-input" maxlength="12" placeholder="JT" style="text-transform:uppercase;" autocomplete="off">
                @error('code') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="aoc-name">Nama Maskapai *</label>
                <input id="aoc-name" type="text" wire:model="name" class="cbm-form-input" maxlength="120" placeholder="Lion Air">
                @error('name') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="cbm-form-group">
            <label class="cbm-form-label" for="aoc-aliases">Nama Lain / Alias (pisahkan dengan koma)</label>
            <input id="aoc-aliases" type="text" wire:model="aliasesText" class="cbm-form-input" placeholder="LION, LNI, PT Lion Mentari Airlines">
            @error('aliasesText') <span class="mod-field-error">{{ $message }}</span> @enderror
        </div>
        <div style="display:flex; gap:1.25rem; align-items:center; flex-wrap:wrap;">
            <div class="cbm-form-group" style="margin:0; max-width:7rem;">
                <label class="cbm-form-label" for="aoc-sort">Urutan</label>
                <input id="aoc-sort" type="number" wire:model="sort_order" class="cbm-form-input" min="0">
            </div>
            <label style="display:flex;align-items:center;gap:.45rem;margin-top:1.1rem;font-size:.85rem;">
                <input type="checkbox" wire:model="include_in_report"> Tampilkan di Laporan
            </label>
            <label style="display:flex;align-items:center;gap:.45rem;margin-top:1.1rem;font-size:.85rem;">
                <input type="checkbox" wire:model="is_active"> Aktif
            </label>
        </div>
    </x-master.modal>
</div>
