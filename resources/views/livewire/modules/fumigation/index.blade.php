<div class="cbm-page-container">
    {{-- Header --}}
    <div class="mod-header" style="margin-bottom:1.25rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-lavender">
                Cabin Hygiene &amp; Disinsection
            </span>
            <h1 class="mod-title" style="margin:0;">
                Aircraft Fumigation WO
            </h1>
            <p class="mod-subtitle">
                Pencatatan dan sinkronisasi otomatis pekerjaan fumigasi &amp; pest control dari DJA WO, Unplanned WO, maupun input manual.
            </p>
        </div>

        @if($canManage)
            <div style="display:flex; align-items:center; gap:.55rem; flex-wrap:wrap;">
                <button type="button" wire:click="syncFromWoLogs" wire:loading.attr="disabled" wire:target="syncFromWoLogs" class="mod-btn-outline">
                    <span wire:loading.remove wire:target="syncFromWoLogs">Sync DJA &amp; Unplanned WO</span>
                    <span wire:loading wire:target="syncFromWoLogs">Menyinkronkan...</span>
                </button>
                <button type="button" wire:click="openCreateModal" class="mod-btn-primary">
                    + Catat Pengerjaan Fumigasi
                </button>
            </div>
        @endif
    </div>

    @if (session()->has('message'))
        <div class="cbm-flash cbm-flash-success">
            {{ session('message') }}
        </div>
    @endif

    {{-- Summary KPIs --}}
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:.75rem; margin-bottom:1rem;">
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase;">Total WO</div>
            <div style="font-size:1.45rem; font-weight:900; margin-top:.1rem;">{{ $summary['total'] }}</div>
        </div>
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#60a5fa;">DJA WO</div>
            <div style="font-size:1.45rem; font-weight:900; color:#60a5fa; margin-top:.1rem;">{{ $summary['dja_wo'] }}</div>
        </div>
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#a78bfa;">Unplanned WO</div>
            <div style="font-size:1.45rem; font-weight:900; color:#a78bfa; margin-top:.1rem;">{{ $summary['unplanned_wo'] }}</div>
        </div>
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#f59e0b;">Open / Progress</div>
            <div style="font-size:1.45rem; font-weight:900; color:#f59e0b; margin-top:.1rem;">{{ $summary['open'] }}</div>
        </div>
        <div class="mod-card" style="padding:.8rem 1rem;">
            <div class="mod-subtitle" style="font-size:.7rem; font-weight:800; text-transform:uppercase; color:#10b981;">Closed</div>
            <div style="font-size:1.45rem; font-weight:900; color:#10b981; margin-top:.1rem;">{{ $summary['closed'] }}</div>
        </div>
    </div>

    {{-- Filters & Search --}}
    <div class="mod-card" style="padding:.85rem 1.15rem; margin-bottom:1.25rem;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.75rem;">
            <div style="display:flex; align-items:center; gap:.65rem; flex-wrap:wrap; flex:1 1 auto;">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari WO, Reg Pesawat, Deskripsi, Teknisi, Chemical..." class="cbm-input-control" style="width:280px; max-width:100%; font-size:.82rem; padding:.38rem .75rem;">

                <select wire:model.live="stationFilter" class="cbm-input-control" style="width:145px; font-size:.82rem; padding:.38rem .65rem;" aria-label="Filter Station">
                    <option value="">Semua Station</option>
                    @foreach($stations as $st)
                        <option value="{{ $st->kode }}">{{ $st->kode }}</option>
                    @endforeach
                </select>

                <select wire:model.live="sourceFilter" class="cbm-input-control" style="width:155px; font-size:.82rem; padding:.38rem .65rem;" aria-label="Filter Sumber">
                    <option value="">Semua Sumber</option>
                    <option value="DJA WO">DJA WO</option>
                    <option value="Unplanned WO">Unplanned WO</option>
                    <option value="Manual Record">Manual Record</option>
                    <option value="Daily Report">Daily Report</option>
                </select>

                <select wire:model.live="statusFilter" class="cbm-input-control" style="width:145px; font-size:.82rem; padding:.38rem .65rem;" aria-label="Filter Status">
                    <option value="">Semua Status</option>
                    <option value="Open">Open</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Closed">Closed</option>
                </select>
            </div>
            <div style="font-size:.8rem; font-weight:700; color:var(--cbm-text-muted);">
                Menampilkan: {{ $records->total() }} Catatan
            </div>
        </div>
    </div>

    {{-- Records Table --}}
    <div class="mod-card" style="overflow:hidden;">
        <div class="mod-table-wrap">
            <table class="mod-table" style="width:100%; text-align:left;">
                <thead>
                    <tr>
                        <th style="width:45px;">No</th>
                        <th>No. WO</th>
                        <th>Reg Pesawat</th>
                        <th>Tanggal</th>
                        <th>Station</th>
                        <th>Deskripsi / Pekerjaan</th>
                        <th>Chemical / Obat</th>
                        <th>Dosis</th>
                        <th>Pelaksana / Teknisi</th>
                        <th>Status</th>
                        <th>Sumber</th>
                        @if($canManage)
                            <th style="text-align:right;">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $idx => $r)
                        @php
                            $stLower = strtolower(trim((string) ($r->status ?: 'open')));
                            $statusClass = match ($stLower) {
                                'closed' => 'mod-badge-closed',
                                'in progress', 'in_progress' => 'mod-badge-progress',
                                default => 'mod-badge-open',
                            };
                            $sourceStyle = match ($r->source) {
                                'DJA WO' => 'background:rgba(59,130,246,.14);color:#60a5fa;border:1px solid rgba(59,130,246,.3);',
                                'Unplanned WO' => 'background:rgba(139,92,246,.14);color:#a78bfa;border:1px solid rgba(139,92,246,.3);',
                                'Daily Report' => 'background:rgba(16,185,129,.14);color:#10b981;border:1px solid rgba(16,185,129,.3);',
                                default => 'background:rgba(148,163,184,.14);color:var(--cbm-text-muted);border:1px solid var(--cbm-card-border);',
                            };
                        @endphp
                        <tr wire:key="fumig-row-{{ $r->id }}">
                            <td>{{ $records->firstItem() + $idx }}</td>
                            <td style="font-weight:800; color:var(--cbm-text); white-space:nowrap;">{{ $r->wo_number }}</td>
                            <td>
                                <span style="font-weight:700; padding:.15rem .45rem; border-radius:4px; background:var(--cbm-bg-subtle); border:1px solid var(--cbm-card-border); white-space:nowrap;">
                                    {{ $r->aircraft_registration }}
                                </span>
                            </td>
                            <td style="white-space:nowrap;">{{ $r->date?->format('d M Y') }}</td>
                            <td style="font-weight:700;">{{ $r->station }}</td>
                            <td style="max-width:280px; font-size:.78rem; line-height:1.35;">
                                {{ $r->description ?: '-' }}
                                @if($r->remarks)
                                    <div class="mod-subtitle" style="font-size:.7rem; margin-top:.15rem;">Note: {{ $r->remarks }}</div>
                                @endif
                            </td>
                            <td>{{ $r->chemical_used ?: '-' }}</td>
                            <td>{{ $r->dosage ?: '-' }}</td>
                            <td>{{ $r->performed_by ?: '-' }}</td>
                            <td>
                                <span class="{{ $statusClass }}">
                                    <span class="mod-badge-dot"></span> {{ $r->status ?: 'Open' }}
                                </span>
                            </td>
                            <td>
                                <span style="display:inline-block; padding:.15rem .48rem; border-radius:999px; font-size:.7rem; font-weight:700; white-space:nowrap; {{ $sourceStyle }}">
                                    {{ $r->source }}
                                </span>
                            </td>
                            @if($canManage)
                                <td style="text-align:right; white-space:nowrap;">
                                    <button type="button" wire:click="openEditModal({{ $r->id }})" class="mod-btn-outline" style="padding:.22rem .55rem; font-size:.74rem;">
                                        Edit
                                    </button>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 12 : 11 }}" style="text-align:center; padding:2.5rem 1rem; color:var(--cbm-text-muted);">
                                Belum ada catatan pengerjaan WO Fumigasi yang sesuai filter.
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

    {{-- Create / Edit Modal --}}
    @if($showModal)
        <div style="position:fixed; inset:0; z-index:999; display:flex; align-items:center; justify-content:center; background:rgba(0,0,0,0.65); padding:1rem; overflow-y:auto;">
            <div class="mod-card" style="width:100%; max-width:560px; padding:1.5rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:.75rem; box-shadow:0 20px 40px rgba(0,0,0,0.4);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.25rem;">
                    <h3 style="font-size:1.15rem; font-weight:800; color:var(--cbm-text); margin:0;">
                        {{ $editingId ? 'Edit Catatan WO Fumigasi' : 'Catat Pengerjaan WO Fumigasi' }}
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

                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:.85rem; margin-bottom:.85rem;">
                        <div>
                            <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Tanggal Pengerjaan *</label>
                            <input type="date" wire:model="date" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                            @error('date') <span style="color:#ef4444; font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Station *</label>
                            <select wire:model="station" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                                @foreach($stations as $st)
                                    <option value="{{ $st->kode }}">{{ $st->kode }}{{ $st->kota ? ' ('.$st->kota.')' : '' }}</option>
                                @endforeach
                            </select>
                            @error('station') <span style="color:#ef4444; font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Status *</label>
                            <select wire:model="status" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                                <option value="Open">Open</option>
                                <option value="In Progress">In Progress</option>
                                <option value="Closed">Closed</option>
                            </select>
                            @error('status') <span style="color:#ef4444; font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div style="margin-bottom:.85rem;">
                        <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Deskripsi Pekerjaan</label>
                        <input type="text" wire:model="description" placeholder="Disinsection & Fumigasi Cockpit & Cabin Area" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                        @error('description') <span style="color:#ef4444; font-size:.72rem;">{{ $message }}</span> @enderror
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:.85rem; margin-bottom:.85rem;">
                        <div>
                            <label style="display:block; font-size:.78rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">Chemical / Obat</label>
                            <input type="text" wire:model="chemical_used" list="fum-chemicals-list" placeholder="Permethrin 10%" class="cbm-input-control" style="width:100%; padding:.4rem .65rem; font-size:.82rem;">
                            <datalist id="fum-chemicals-list">
                                @foreach($chemicals as $chem)
                                    <option value="{{ $chem }}"></option>
                                @endforeach
                            </datalist>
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
