<div class="cbm-page-container">
    {{-- Header --}}
    <div class="mod-header" style="margin-bottom:1.5rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-lavender">
                Cabin Hygiene &amp; Disinsection
            </span>
            <h1 class="mod-title" style="margin:0;">
                WO Fumigasi Pesawat
            </h1>
            <p class="mod-subtitle">
                Pencatatan dan arsip mandiri pengerjaan fumigasi / disinsection kabin dan cockpit armada.
            </p>
        </div>

        <button type="button" wire:click="openCreateModal" class="mod-btn-primary">
            + Catat Pengerjaan Fumigasi
        </button>
    </div>

    @if (session()->has('message'))
        <div class="cbm-flash cbm-flash-success">
            {{ session('message') }}
        </div>
    @endif

    {{-- Filters & Search --}}
    <div class="mod-card" style="padding:.85rem 1.15rem; margin-bottom:1.25rem;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.75rem;">
            <div style="display:flex; align-items:center; gap:.75rem; flex-wrap:wrap;">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari WO, Reg Pesawat, Teknisi, Chemical..." class="cbm-input-control" style="width:280px; font-size:.82rem; padding:.38rem .75rem;">
                
                <select wire:model.live="stationFilter" class="cbm-input-control" style="width:140px; font-size:.82rem; padding:.38rem .65rem;">
                    <option value="">Semua Station</option>
                    <option value="CGK">CGK</option>
                    <option value="SUB">SUB</option>
                    <option value="DPS">DPS</option>
                    <option value="UPG">UPG</option>
                    <option value="KNO">KNO</option>
                    <option value="BTH">BTH</option>
                </select>
            </div>
            <div style="font-size:.8rem; font-weight:700; color:var(--cbm-text-muted);">
                Total: {{ $records->total() }} Catatan
            </div>
        </div>
    </div>

    {{-- Records Table --}}
    <div class="mod-card" style="overflow:hidden;">
        <div class="mod-table-wrap">
            <table class="mod-table" style="width:100%; text-align:left;">
                <thead>
                    <tr>
                        <th style="width:50px;">No</th>
                        <th>No. WO</th>
                        <th>Reg Pesawat</th>
                        <th>Tanggal</th>
                        <th>Station</th>
                        <th>Chemical / Obat</th>
                        <th>Dosis</th>
                        <th>Pelaksana / Teknisi</th>
                        <th>Status</th>
                        <th>Sumber</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $idx => $r)
                        <tr>
                            <td>{{ $records->firstItem() + $idx }}</td>
                            <td style="font-weight:800; color:var(--cbm-text);">{{ $r->wo_number }}</td>
                            <td>
                                <span style="font-weight:700; padding:.15rem .45rem; border-radius:4px; background:var(--cbm-bg-subtle); border:1px solid var(--cbm-card-border);">
                                    {{ $r->aircraft_registration }}
                                </span>
                            </td>
                            <td>{{ $r->date?->format('d M Y') }}</td>
                            <td style="font-weight:700;">{{ $r->station }}</td>
                            <td>{{ $r->chemical_used ?: '-' }}</td>
                            <td>{{ $r->dosage ?: '-' }}</td>
                            <td>{{ $r->performed_by ?: '-' }}</td>
                            <td>
                                <span class="mod-badge-closed">
                                    <span class="mod-badge-dot"></span> {{ $r->status }}
                                </span>
                            </td>
                            <td style="font-size:.78rem; color:var(--cbm-text-muted);">{{ $r->source }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="text-align:center; padding:2.5rem 1rem; color:var(--cbm-text-muted);">
                                Belum ada catatan pengerjaan WO Fumigasi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($records->hasPages())
            <div style="padding:1rem; border-top:1px solid var(--cbm-card-border);">
                {{ $records->links() }}
            </div>
        @endif
    </div>

    {{-- Create Modal --}}
    @if($showModal)
        <div style="position:fixed; inset:0; z-index:999; display:flex; align-items:center; justify-content:center; background:rgba(0,0,0,0.65); padding:1rem;">
            <div class="mod-card" style="width:100%; max-width:540px; padding:1.5rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:.75rem; box-shadow:0 20px 40px rgba(0,0,0,0.4);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.25rem;">
                    <h3 style="font-size:1.15rem; font-weight:800; color:var(--cbm-text); margin:0;">
                        Catat Pengerjaan WO Fumigasi
                    </h3>
                    <button type="button" wire:click="closeModal" style="background:transparent; border:none; color:var(--cbm-text-muted); cursor:pointer; font-size:1.25rem;">&times;</button>
                </div>

                <form wire:submit.prevent="save">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:.85rem; margin-bottom:.85rem;">
                        <div>
                            <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">No. Work Order (WO) *</label>
                            <input type="text" wire:model="wo_number" placeholder="Contoh: WO-FUM-2026-01" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                            @error('wo_number') <span style="color:#ef4444; font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Reg Pesawat *</label>
                            <input type="text" wire:model="aircraft_registration" placeholder="Contoh: PK-LQF" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                            @error('aircraft_registration') <span style="color:#ef4444; font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:.85rem; margin-bottom:.85rem;">
                        <div>
                            <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Tanggal Pengerjaan *</label>
                            <input type="date" wire:model="date" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                            @error('date') <span style="color:#ef4444; font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Station *</label>
                            <select wire:model="station" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                                <option value="CGK">CGK (Jakarta)</option>
                                <option value="SUB">SUB (Surabaya)</option>
                                <option value="DPS">DPS (Denpasar)</option>
                                <option value="UPG">UPG (Makassar)</option>
                                <option value="KNO">KNO (Medan)</option>
                                <option value="BTH">BTH (Batam)</option>
                            </select>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:.85rem; margin-bottom:.85rem;">
                        <div>
                            <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Chemical / Obat</label>
                            <input type="text" wire:model="chemical_used" placeholder="Permethrin 10%" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                        </div>
                        <div>
                            <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Dosis / Jumlah</label>
                            <input type="text" wire:model="dosage" placeholder="2 Canister / 150ml" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                        </div>
                    </div>

                    <div style="margin-bottom:.85rem;">
                        <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Teknisi / Pelaksana</label>
                        <input type="text" wire:model="performed_by" placeholder="Nama teknisi / tim fumigasi" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                    </div>

                    <div style="margin-bottom:1.25rem;">
                        <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Keterangan / Remarks</label>
                        <textarea wire:model="remarks" rows="2" placeholder="Catatan tambahan..." class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;"></textarea>
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:.65rem;">
                        <button type="button" wire:click="closeModal" class="mod-btn-outline" style="padding:.4rem 1rem; font-size:.82rem;">
                            Batal
                        </button>
                        <button type="submit" class="mod-btn-primary" style="padding:.4rem 1.25rem; font-size:.82rem;">
                            Simpan Data
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
