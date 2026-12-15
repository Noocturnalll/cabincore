<div>
    @php
        $isStockMode = ($mode ?? 'approval') === 'stock';
        $headerTitle = $isStockMode ? 'IMS Stock Controller Master' : 'Approval Master';
        $headerSubtitle = $isStockMode
            ? 'Pilih pengguna lalu centang kewenangan Pengatur Stok untuk IMS Station dan IMS Specialist Project beserta cakupan bandara.'
            : 'Pilih pengguna lalu centang kewenangan persetujuan (Approval) untuk SPD, Training, Assessment, IMS, dan Tools & Equipment.';
        $headerAccent = $isStockMode ? 'green' : 'purple';
        $modalTitle = $isStockMode ? 'Atur Pengatur Stok IMS (Per Orang)' : 'Atur Kewenangan Approval (Per Orang)';
        $modalSubtitle = $isStockMode
            ? 'Pilih 1 pengguna, centang kewenangan Pengatur Stok IMS yang diberikan, lalu tentukan cakupan station.'
            : 'Pilih 1 pengguna, centang kewenangan Approval yang diberikan, lalu tentukan cakupan station.';
    @endphp

    <x-master.page-header
        :title="$headerTitle"
        :subtitle="$headerSubtitle"
        :accent="$headerAccent"
        eyebrow="Master Data"
    />

    <x-flash />

    @if($isStockMode)
        <div class="mod-card" style="padding:.85rem 1.1rem; margin-bottom:1rem; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.75rem;">
            <div style="font-size:.82rem; color:var(--cbm-text-muted);">
                <strong style="color:var(--cbm-text);">Pintasan Data Master IMS:</strong>
                Kelola langsung daftar barang &amp; lokasi/rak untuk <strong>IMS Station</strong> maupun <strong>IMS Specialist Project</strong>.
            </div>
            <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
                <a href="{{ route('ims.master.items') }}" wire:navigate class="mod-btn-outline" style="text-decoration:none; font-size:.78rem;">
                    Buka Master Barang IMS &rarr;
                </a>
                <a href="{{ route('ims.master.locations') }}" wire:navigate class="mod-btn-outline" style="text-decoration:none; font-size:.78rem;">
                    Buka Master Lokasi &amp; Rak IMS &rarr;
                </a>
                <a href="{{ route('master.workshop') }}" wire:navigate class="mod-btn-outline" style="text-decoration:none; font-size:.78rem;">
                    Buka Katalog &amp; Rak Specialist Project &rarr;
                </a>
            </div>
        </div>
    @endif

    {{-- Ringkasan Jumlah Personel per Tugas --}}
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(11.5rem, 1fr)); gap:.75rem; margin-bottom:1rem;">
        @foreach($catalog as $capKey => $meta)
            @php
                $cnt = $summaryCounts[$capKey] ?? 0;
                $isActiveFilter = $capabilityFilter === $capKey;
            @endphp
            <button
                type="button"
                wire:click="$set('capabilityFilter', '{{ $isActiveFilter ? '' : $capKey }}')"
                class="mod-card"
                style="text-align:left; padding:.85rem 1rem; cursor:pointer; border:{{ $isActiveFilter ? '1.5px solid var(--cbm-blue,#355BF5)' : '1px solid var(--cbm-card-border)' }}; transition:all .15s ease;"
            >
                <div style="display:flex; justify-content:space-between; align-items:center; gap:.5rem;">
                    <span style="font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:{{ $meta['group'] === 'Approval' ? 'var(--cbm-blue,#5B7FFF)' : '#10b981' }};">
                        {{ $meta['group'] }}
                    </span>
                    <span style="font-size:.68rem; padding:.15rem .45rem; border-radius:999px; font-weight:700; background:{{ $cnt > 0 ? 'rgba(16,185,129,.14)' : 'rgba(148,163,184,.16)' }}; color:{{ $cnt > 0 ? '#10b981' : 'var(--cbm-text-muted)' }};">
                        {{ $cnt > 0 ? 'Aktif' : 'Bawaan Role' }}
                    </span>
                </div>
                <div style="font-size:.86rem; font-weight:800; color:var(--cbm-text); margin-top:.35rem;">{{ $meta['label'] }}</div>
                <div style="font-size:1.25rem; font-weight:800; color:var(--cbm-text); margin-top:.15rem;">
                    {{ $cnt }} <span style="font-size:.74rem; font-weight:600; color:var(--cbm-text-muted);">orang dicentang</span>
                </div>
            </button>
        @endforeach
    </div>

    <div class="mod-hint mod-hint-ok" style="margin-bottom:1rem; font-size:.82rem;">
        <strong>Cara kerja:</strong> Centang langsung di tabel atau klik <strong>Atur 1 Orang</strong> untuk mengatur tugas &amp; cakupan station.
        Begitu minimal <strong>1 orang</strong> dicentang pada suatu tugas, sistem langsung memakai daftar centang ini sebagai acuan resmi (selain Super Admin). Jika masih <strong>0 orang</strong>, sistem memakai bawaan role saat ini.
    </div>

    <div class="mod-card mod-card-accent-purple">
        <div class="mod-toolbar" style="flex-wrap:wrap; gap:.65rem;">
            <div class="mod-filters" style="flex-wrap:wrap; gap:.5rem;">
                <div class="mod-field mod-field-search">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model.live.debounce.250ms="search" type="search" class="mod-search-input" placeholder="Cari nama, NIK, role, station..." aria-label="Cari user">
                </div>

                <select wire:model.live="capabilityFilter" class="cbm-form-select" style="width:auto; min-width:12rem;" aria-label="Filter tugas">
                    <option value="">Semua Tugas</option>
                    @foreach($catalog as $capKey => $meta)
                        <option value="{{ $capKey }}">{{ $meta['label'] }}</option>
                    @endforeach
                </select>

                <select wire:model.live="stationFilter" class="cbm-form-select" style="width:auto; min-width:9.5rem;" aria-label="Filter station">
                    <option value="">Semua Station</option>
                    @foreach($stationOptions as $kode => $nama)
                        <option value="{{ $kode }}">{{ $kode }} — {{ $nama }}</option>
                    @endforeach
                </select>

                <label style="display:inline-flex; align-items:center; gap:.4rem; font-size:.8rem; color:var(--cbm-text-muted); cursor:pointer; padding:.35rem .6rem; border:1px solid var(--cbm-card-border); border-radius:.5rem;">
                    <input type="checkbox" wire:model.live="onlyAssigned">
                    <span>Hanya yang sudah dicentang</span>
                </label>
            </div>

            @if($canManage)
                <div class="mod-meta" style="display:flex; gap:.5rem; flex-wrap:wrap;">
                    <button type="button" wire:click="importFromRoles" wire:confirm="Isi centang awal otomatis dari role pengguna saat ini? (Tidak menimpa yang sudah diatur)" class="mod-btn-outline" style="font-size:.78rem;">
                        Sinkron dari Role Saat Ini
                    </button>
                    <button type="button" wire:click="openUserModal" class="mod-btn-primary" style="font-size:.8rem;">
                        + Atur 1 Orang
                    </button>
                </div>
            @endif
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th style="min-width:14rem;">PENGGUNA &amp; ROLE</th>
                        <th style="min-width:8.5rem;">CAKUPAN STATION</th>
                        @foreach($catalog as $capKey => $meta)
                            <th style="text-align:center; min-width:5.5rem;" title="{{ $meta['desc'] }}">
                                {{ $meta['short'] }}
                            </th>
                        @endforeach
                        <th style="text-align:right; min-width:7.5rem;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                        @php
                            $isSuper = $u->hasRole(\App\Helpers\RoleHelper::SUPER_ADMIN);
                            $uRows = $assignmentsByUser->get($u->id, collect());
                            $uCaps = $uRows->pluck('capability')->all();
                            $uStations = $uRows->flatMap(fn ($r) => is_array($r->station_scopes) ? $r->station_scopes : [])
                                ->unique()->values()->all();
                        @endphp
                        <tr wire:key="appv-user-{{ $u->id }}">
                            <td>
                                <div style="font-weight:800; color:var(--cbm-text);">{{ $u->name }}</div>
                                <div style="font-size:.74rem; color:var(--cbm-text-muted);">
                                    {{ $u->nik ?: $u->email }}
                                    @if($u->station) &middot; STA {{ $u->station }} @endif
                                </div>
                                <div style="display:flex; gap:.25rem; flex-wrap:wrap; margin-top:.2rem;">
                                    @foreach($u->getRoleNames() as $rName)
                                        <span class="mod-badge-info" style="font-size:.66rem; padding:.1rem .4rem;">{{ $rName }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                @if($isSuper)
                                    <span class="mod-badge-closed" style="font-size:.7rem;">Semua Station (Bypass)</span>
                                @elseif($uRows->isEmpty())
                                    <span style="font-size:.76rem; color:var(--cbm-text-sub);">-</span>
                                @elseif($uStations === [])
                                    <span class="mod-badge-info" style="font-size:.7rem;">Semua Station</span>
                                @else
                                    <div style="display:flex; gap:.25rem; flex-wrap:wrap;">
                                        @foreach($uStations as $stCode)
                                            <span class="mod-badge-progress" style="font-size:.68rem; padding:.1rem .4rem;">{{ $stCode }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            @foreach($catalog as $capKey => $meta)
                                @php $checked = $isSuper || in_array($capKey, $uCaps, true); @endphp
                                <td style="text-align:center;">
                                    @if($isSuper)
                                        <input type="checkbox" checked disabled title="Super Admin otomatis memiliki semua kewenangan" style="width:1.05rem; height:1.05rem; accent-color:var(--cbm-blue,#355BF5); opacity:.6;">
                                    @elseif($canManage)
                                        <input
                                            type="checkbox"
                                            wire:click="toggleCell({{ $u->id }}, '{{ $capKey }}')"
                                            @checked($checked)
                                            title="{{ $meta['label'] }} — {{ $u->name }}"
                                            style="width:1.1rem; height:1.1rem; cursor:pointer; accent-color:{{ $meta['group'] === 'Approval' ? 'var(--cbm-blue,#355BF5)' : '#10b981' }};"
                                        >
                                    @else
                                        <span style="font-weight:800; color:{{ $checked ? '#10b981' : 'var(--cbm-text-sub)' }};">{{ $checked ? '✓' : '-' }}</span>
                                    @endif
                                </td>
                            @endforeach
                            <td style="text-align:right; white-space:nowrap;">
                                @if($canManage && ! $isSuper)
                                    <button type="button" wire:click="openUserModal({{ $u->id }})" class="mod-action-btn">
                                        Atur Cakupan
                                    </button>
                                @elseif($isSuper)
                                    <span style="font-size:.74rem; color:var(--cbm-text-muted); font-style:italic;">Otomatis</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($catalog) + 3 }}">
                                <div class="mod-empty">
                                    <div class="mod-empty-title">Tidak ada user yang cocok</div>
                                    <div class="mod-empty-sub">Ubah kata kunci pencarian atau reset filter.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="padding:.55rem 1rem; border-top:1px solid var(--cbm-border-subtle); font-size:.78rem; color:var(--cbm-text-muted);">
            Menampilkan {{ $users->count() }} pengguna aktif
        </div>
    </div>

    {{-- Modal Pilih 1 Orang & Centang Tugas + Cakupan Station --}}
    <x-master.modal
        :show="$showModal"
        :title="$modalTitle"
        :subtitle="$modalSubtitle"
        submit="saveUserModal"
        close="closeModal"
        submit-label="Simpan Pengaturan"
        max-width="44rem"
    >
        <div style="display:flex; flex-direction:column; gap:1rem;">
            <div class="cbm-form-group" style="margin-bottom:0;">
                <label class="cbm-form-label" for="appv-user-select">Pilih Pengguna *</label>
                <div class="cbm-select-wrap">
                    <select id="appv-user-select" wire:model.live="selectedUserId" class="cbm-form-select">
                        <option value="">-- Pilih 1 orang --</option>
                        @foreach($allActiveUsers as $optUser)
                            @if(! $optUser->hasRole(\App\Helpers\RoleHelper::SUPER_ADMIN))
                                <option value="{{ $optUser->id }}">
                                    {{ $optUser->name }} ({{ $optUser->nik ?: $optUser->email }}){{ $optUser->station ? ' — STA '.$optUser->station : '' }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>
                @error('selectedUserId') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>

            <div>
                <div class="cbm-form-label" style="margin-bottom:.5rem;">{{ $isStockMode ? 'Centang Kewenangan Pengatur Stok IMS' : 'Centang Kewenangan Approval' }}</div>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(17rem, 1fr)); gap:.55rem;">
                    @foreach($catalog as $capKey => $meta)
                        <label style="display:flex; align-items:flex-start; gap:.6rem; padding:.65rem .75rem; border:1px solid var(--cbm-card-border); border-radius:.65rem; cursor:pointer; background:var(--cbm-card-bg-subtle, rgba(255,255,255,.02));">
                            <input
                                type="checkbox"
                                value="{{ $capKey }}"
                                wire:model="selectedCapabilities"
                                style="width:1.05rem; height:1.05rem; margin-top:.15rem; accent-color:{{ $meta['group'] === 'Approval' ? 'var(--cbm-blue,#355BF5)' : '#10b981' }};"
                            >
                            <div>
                                <div style="font-weight:800; font-size:.84rem; color:var(--cbm-text);">{{ $meta['label'] }}</div>
                                <div style="font-size:.73rem; color:var(--cbm-text-muted); line-height:1.4; margin-top:.15rem;">{{ $meta['desc'] }}</div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <div style="border-top:1px solid var(--cbm-card-border); padding-top:.85rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.5rem; margin-bottom:.5rem;">
                    <span class="cbm-form-label" style="margin:0;">Cakupan Station</span>
                    <label style="display:inline-flex; align-items:center; gap:.4rem; font-size:.82rem; font-weight:700; cursor:pointer; color:var(--cbm-text);">
                        <input type="checkbox" wire:model.live="allStations" style="width:1rem; height:1rem; accent-color:var(--cbm-blue,#355BF5);">
                        <span>Berlaku untuk Semua Station</span>
                    </label>
                </div>

                @if(! $allStations)
                    <div style="display:flex; flex-wrap:wrap; gap:.4rem; max-height:10rem; overflow-y:auto; padding:.6rem; border:1px solid var(--cbm-card-border); border-radius:.65rem;">
                        @foreach($stationOptions as $kode => $nama)
                            <label style="display:inline-flex; align-items:center; gap:.35rem; padding:.28rem .55rem; border-radius:.45rem; border:1px solid var(--cbm-card-border); font-size:.76rem; cursor:pointer;">
                                <input type="checkbox" value="{{ $kode }}" wire:model="selectedStations" style="accent-color:var(--cbm-blue,#355BF5);">
                                <strong>{{ $kode }}</strong>
                            </label>
                        @endforeach
                    </div>
                    <div style="font-size:.73rem; color:var(--cbm-text-muted); margin-top:.35rem;">
                        Kosongkan atau aktifkan "Berlaku untuk Semua Station" jika orang ini menangani semua bandara.
                    </div>
                @endif
            </div>

            <div class="cbm-form-group" style="margin-bottom:0;">
                <label class="cbm-form-label" for="appv-notes">Catatan (Opsional)</label>
                <input id="appv-notes" type="text" wire:model="notes" class="cbm-form-input" placeholder="Contoh: Approver SPD &amp; Training wilayah Korhub 1 / Pengatur Stok IMS BTH">
                @error('notes') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </x-master.modal>
</div>
