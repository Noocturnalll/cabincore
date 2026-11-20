<div>
    <x-master.page-header
        title="CBM Station &amp; Area"
        subtitle="Station Cabin Maintenance dalam 3 area: Base CGK, Out Sta A, Out Sta B."
        accent="blue"
        create-label="Tambah Station CBM"
    />

    <x-flash />

    {{-- Organizational Structure Summary Strip (Pembina -> PIC Production / Dev & General -> KORHUB 1–7 & A/C Painting) --}}
    <div class="mod-card" style="padding: 1rem 1.25rem; margin-bottom: 1rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.75rem;">
            <div>
                <div style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: var(--cbm-text-muted);">
                    Struktur Organisasi Cabin Maintenance
                </div>
                <div style="font-size: 0.85rem; font-weight: 700; color: var(--cbm-text); margin-top: 0.15rem;">
                    Pembina Cabin Maintenance &rarr; PIC CBM Production &amp; PIC CBM Development &amp; General
                </div>
            </div>
            <a href="{{ route('tools.equipment', ['tab' => 'hubs']) }}" wire:navigate class="wf-btn wf-btn-xs">
                Lihat Struktur Lengkap &rarr;
            </a>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 0.5rem; font-size: 0.74rem;">
            <div style="background: var(--cbm-input-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.5rem; padding: 0.45rem 0.65rem;">
                <strong style="color: var(--cbm-blue, #5B7FFF);">KORHUB 1:</strong> <span style="color: var(--cbm-text);">CGK, HLP, CBN</span>
            </div>
            <div style="background: var(--cbm-input-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.5rem; padding: 0.45rem 0.65rem;">
                <strong style="color: var(--cbm-blue, #5B7FFF);">KORHUB 2:</strong> <span style="color: var(--cbm-text);">KNO, BTH, PLM, PDG, PKU</span>
            </div>
            <div style="background: var(--cbm-input-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.5rem; padding: 0.45rem 0.65rem;">
                <strong style="color: var(--cbm-blue, #5B7FFF);">KORHUB 3:</strong> <span style="color: var(--cbm-text);">SUB, SRG, SOC, YIA, PNK</span>
            </div>
            <div style="background: var(--cbm-input-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.5rem; padding: 0.45rem 0.65rem;">
                <strong style="color: var(--cbm-blue, #5B7FFF);">KORHUB 4:</strong> <span style="color: var(--cbm-text);">DPS, LOP, KOE, BDJ</span>
            </div>
            <div style="background: var(--cbm-input-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.5rem; padding: 0.45rem 0.65rem;">
                <strong style="color: var(--cbm-blue, #5B7FFF);">KORHUB 5:</strong> <span style="color: var(--cbm-text);">UPG, BPN, MDC, AMQ</span>
            </div>
            <div style="background: var(--cbm-input-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.5rem; padding: 0.45rem 0.65rem;">
                <strong style="color: var(--cbm-blue, #5B7FFF);">KORHUB 6:</strong> <span style="color: var(--cbm-text);">DMK</span>
            </div>
            <div style="background: var(--cbm-input-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.5rem; padding: 0.45rem 0.65rem;">
                <strong style="color: var(--cbm-blue, #5B7FFF);">KORHUB 7:</strong> <span style="color: var(--cbm-text);">KUL, SZB</span>
            </div>
            <div style="background: var(--cbm-lavender-surface, #2E2D4D); border: 1px solid var(--cbm-lavender-border, #423F73); border-radius: 0.5rem; padding: 0.45rem 0.65rem;">
                <strong style="color: var(--cbm-lavender-text, #DAD9FB);">KORHUB A/C PAINTING:</strong> <span style="color: var(--cbm-text);">CGK, SUB, KNO, UPG</span>
            </div>
        </div>
    </div>

    {{-- Quick Area Filter Cards --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); gap: .75rem; margin-bottom: 1rem;">
        <div wire:click="$set('areaFilter', '')" style="cursor: pointer; padding: .85rem 1rem; border-radius: .85rem; background: {{ $areaFilter === '' ? 'var(--cbm-status-info-bg)' : 'var(--cbm-card-bg)' }}; border: 1.5px solid {{ $areaFilter === '' ? 'var(--cbm-blue)' : 'var(--cbm-card-border)' }}; display: flex; justify-content: space-between; align-items: center; transition: all .2s ease;">
            <div>
                <div style="font-size: .72rem; text-transform: uppercase; font-weight: 700; color: var(--cbm-text-muted);">All Areas</div>
                <div class="cbm-kpi-value" style="font-size: 1.3rem; font-weight: 700; color: var(--cbm-text);">{{ $totals['active'] }}</div>
            </div>
            <span class="mod-badge-neutral">Nasional</span>
        </div>

        <div wire:click="$set('areaFilter', '{{ \App\Models\CbmStation::AREA_BASE }}')" style="cursor: pointer; padding: .85rem 1rem; border-radius: .85rem; background: {{ $areaFilter === \App\Models\CbmStation::AREA_BASE ? 'var(--cbm-lavender-surface)' : 'var(--cbm-card-bg)' }}; border: 1.5px solid {{ $areaFilter === \App\Models\CbmStation::AREA_BASE ? 'var(--cbm-lavender-border)' : 'var(--cbm-card-border)' }}; display: flex; justify-content: space-between; align-items: center; transition: all .2s ease;">
            <div>
                <div style="font-size: .72rem; text-transform: uppercase; font-weight: 700; color: var(--cbm-lavender-text);">Base CBM</div>
                <div class="cbm-kpi-value" style="font-size: 1.3rem; font-weight: 700; color: var(--cbm-text);">{{ $countsByArea[\App\Models\CbmStation::AREA_BASE] ?? 0 }}</div>
            </div>
            <span class="mod-badge-lavender">CGK / HLP / CBN</span>
        </div>

        <div wire:click="$set('areaFilter', '{{ \App\Models\CbmStation::AREA_OUT_A }}')" style="cursor: pointer; padding: .85rem 1rem; border-radius: .85rem; background: {{ $areaFilter === \App\Models\CbmStation::AREA_OUT_A ? 'var(--cbm-status-info-bg)' : 'var(--cbm-card-bg)' }}; border: 1.5px solid {{ $areaFilter === \App\Models\CbmStation::AREA_OUT_A ? 'var(--cbm-blue)' : 'var(--cbm-card-border)' }}; display: flex; justify-content: space-between; align-items: center; transition: all .2s ease;">
            <div>
                <div style="font-size: .72rem; text-transform: uppercase; font-weight: 700; color: var(--cbm-blue);">Out Sta A</div>
                <div class="cbm-kpi-value" style="font-size: 1.3rem; font-weight: 700; color: var(--cbm-text);">{{ $countsByArea[\App\Models\CbmStation::AREA_OUT_A] ?? 0 }}</div>
            </div>
            <span class="mod-badge-info">Sumatera &amp; Int'l</span>
        </div>

        <div wire:click="$set('areaFilter', '{{ \App\Models\CbmStation::AREA_OUT_B }}')" style="cursor: pointer; padding: .85rem 1rem; border-radius: .85rem; background: {{ $areaFilter === \App\Models\CbmStation::AREA_OUT_B ? 'var(--cbm-status-success-bg)' : 'var(--cbm-card-bg)' }}; border: 1.5px solid {{ $areaFilter === \App\Models\CbmStation::AREA_OUT_B ? 'var(--cbm-status-success)' : 'var(--cbm-card-border)' }}; display: flex; justify-content: space-between; align-items: center; transition: all .2s ease;">
            <div>
                <div style="font-size: .72rem; text-transform: uppercase; font-weight: 700; color: var(--cbm-status-success-text);">Out Sta B</div>
                <div class="cbm-kpi-value" style="font-size: 1.3rem; font-weight: 700; color: var(--cbm-text);">{{ $countsByArea[\App\Models\CbmStation::AREA_OUT_B] ?? 0 }}</div>
            </div>
            <span class="mod-badge-success">Jawa, Bali, Timur</span>
        </div>
    </div>

    {{-- Main Card --}}
    <div class="mod-card mod-card-accent-blue">
        <div class="mod-toolbar">
            <div class="mod-filters">
                <div class="mod-field mod-field-search">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model.live.debounce.300ms="search" class="mod-search-input" type="search" placeholder="Cari kode, nama bandara, atau catatan..." aria-label="Cari station CBM">
                </div>
                <label class="mod-field mod-field-labelled"><span>Area</span>
                    <select wire:model.live="areaFilter" class="mod-search-input mod-input-plain">
                        <option value="">All Areas</option>
                        @foreach($areas as $a)
                            <option value="{{ $a }}">{{ $a }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="mod-field mod-field-labelled"><span>Status</span>
                    <select wire:model.live="statusFilter" class="mod-search-input mod-input-plain">
                        <option value="">All</option>
                        <option value="Aktif">Aktif</option>
                        <option value="Tidak Aktif">Tidak Aktif</option>
                    </select>
                </label>
            </div>
            <div class="mod-meta"><span class="mod-record-count">{{ $totals['active'] }} aktif dari {{ $totals['all'] }} station CBM</span></div>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th>STA</th>
                        <th>AIRPORT NAME</th>
                        <th>AREA CBM</th>
                        <th>ROLE PIC</th>
                        <th>PIC DITUGASKAN</th>
                        <th>STATUS</th>
                        <th>DESCRIPTION</th>
                        <th style="text-align:right;">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stations as $s)
                        <tr wire:key="cbm-sta-{{ $s->id }}">
                            <td><div class="mod-aircraft-name">{{ $s->station_code }}</div></td>
                            <td><span style="font-weight:600;">{{ $s->station_name }}</span></td>
                            <td>
                                @if($s->area === \App\Models\CbmStation::AREA_BASE)
                                    <span class="mod-badge-lavender">Base (CGK)</span>
                                @elseif($s->area === \App\Models\CbmStation::AREA_OUT_A)
                                    <span class="mod-badge-info">Out Sta A</span>
                                @else
                                    <span class="mod-badge-success">Out Sta B</span>
                                @endif
                            </td>
                            <td>
                                <span style="font-size:.8rem; color:var(--cbm-text-muted);">{{ $s->pic_role ?: '-' }}</span>
                            </td>
                            <td>
                                @if($s->picUser)
                                    <div style="font-weight:600; font-size:.85rem; color:var(--cbm-text);">{{ $s->picUser->name }}</div>
                                    <div style="font-size:.7rem; color:var(--cbm-text-muted);">{{ $s->picUser->email }}</div>
                                @else
                                    <span style="font-size:.8rem; color:var(--cbm-text-sub); font-style:italic;">Default Area Role</span>
                                @endif
                            </td>
                            <td>
                                @if($s->status === 'Aktif')
                                    <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Aktif</span>
                                @else
                                    <span class="mod-badge-inactive">Tidak Aktif</span>
                                @endif
                            </td>
                            <td style="font-size:.8rem; color:var(--cbm-text-muted); max-width:14rem;">
                                {{ $s->notes ?: '-' }}
                            </td>
                            <td style="text-align:right;">
                                <div style="display:flex;justify-content:flex-end;gap:.5rem;">
                                    <button type="button" wire:click="edit({{ $s->id }})" class="mod-action-btn">Edit</button>
                                    <button type="button" wire:click="delete({{ $s->id }})" wire:confirm="Hapus station CBM {{ $s->station_code }}?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8">
                            <div class="mod-empty">
                                <div class="mod-empty-title">{{ ($search || $areaFilter || $statusFilter) ? 'Tidak ada station yang cocok' : 'Belum ada data station CBM' }}</div>
                                <div class="mod-empty-sub">{{ ($search || $areaFilter || $statusFilter) ? 'Ubah kata kunci pencarian atau filter area.' : 'Klik "Tambah Station CBM" untuk mendaftarkan station baru.' }}</div>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($stations->hasPages())
            <div class="mod-pagination">{{ $stations->links('pagination::tailwind') }}</div>
        @endif
    </div>

    {{-- Create / Edit Modal --}}
    <x-master.modal :show="$isOpen" :title="$isEditMode ? 'Edit Station CBM' : 'Tambah Station CBM Baru'" subtitle="Kelola penugasan station ke salah satu dari 3 Area CBM dan tentukan PIC penanggung jawab." :submit="$isEditMode ? 'update' : 'store'" max-width="32rem">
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
            <label class="cbm-form-label" for="cs-area">Area Pembagian CBM * (3 Wilayah)</label>
            <div class="cbm-select-wrap">
                <select id="cs-area" wire:model.live="area" class="cbm-form-select">
                    @foreach($areas as $a)
                        <option value="{{ $a }}">{{ $a }}</option>
                    @endforeach
                </select>
            </div>
            @error('area') <span class="mod-field-error">{{ $message }}</span> @enderror
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="cs-role">Peran PIC</label>
                <div class="cbm-select-wrap">
                    <select id="cs-role" wire:model="pic_role" class="cbm-form-select">
                        <option value="{{ \App\Helpers\RoleHelper::PIC_CBM }}">PIC CBM (Base)</option>
                        <option value="{{ \App\Helpers\RoleHelper::PIC_OUT_STA_A }}">PIC Out Sta A</option>
                        <option value="{{ \App\Helpers\RoleHelper::PIC_OUT_STA_B }}">PIC Out Sta B</option>
                    </select>
                </div>
                @error('pic_role') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="cs-user">User PIC Spesifik (Opsional)</label>
                <div class="cbm-select-wrap">
                    <select id="cs-user" wire:model="pic_user_id" class="cbm-form-select">
                        <option value="">-- Berdasarkan Role Area --</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->station ?: 'All' }})</option>
                        @endforeach
                    </select>
                </div>
                @error('pic_user_id') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 2fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="cs-status">Status *</label>
                <div class="cbm-select-wrap">
                    <select id="cs-status" wire:model="status" class="cbm-form-select">
                        <option value="Aktif">Aktif</option>
                        <option value="Tidak Aktif">Tidak Aktif</option>
                    </select>
                </div>
                @error('status') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="cs-notes">Catatan / Keterangan</label>
                <input id="cs-notes" type="text" wire:model="notes" class="cbm-form-input" placeholder="e.g. Hub Sumatera Utara">
                @error('notes') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </x-master.modal>
</div>
