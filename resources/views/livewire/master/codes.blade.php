<div>
    <x-master.page-header
        title="Standard Defect Codes &amp; Roster Shifts"
        subtitle="Kelola daftar kode defect standar (Quick Entry) dan pemetaan kode shift roster pegawai."
        accent="blue"
        eyebrow="Master Data"
        :create-label="$canManage ? ($activeTab === 'defect' ? 'Tambah Kode Defect' : 'Tambah Kode Shift') : null"
    />

    <x-flash />

    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.75rem; margin-bottom:1rem;">
        <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
            <button type="button" wire:click="setTab('defect')" class="mod-action-btn" style="{{ $activeTab === 'defect' ? 'background:var(--cbm-blue,#3b82f6);color:#fff;border-color:var(--cbm-blue,#3b82f6);font-weight:700;' : '' }}">
                Standard Defect Codes ({{ $defects->count() }})
            </button>
            <button type="button" wire:click="setTab('shift')" class="mod-action-btn" style="{{ $activeTab === 'shift' ? 'background:var(--cbm-blue,#3b82f6);color:#fff;border-color:var(--cbm-blue,#3b82f6);font-weight:700;' : '' }}">
                Kode Shift Roster ({{ $shifts->count() }})
            </button>
        </div>
        <a href="{{ route('master.hub') }}" wire:navigate class="mod-action-btn">&larr; Pusat Master</a>
    </div>

    <div class="mod-card mod-card-accent-blue">
        <div class="mod-toolbar">
            <div class="mod-filters">
                <div class="mod-field mod-field-search">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model.live.debounce.250ms="search" class="mod-search-input" type="search" placeholder="{{ $activeTab === 'defect' ? 'Cari kode, ATA, kelompok, atau defect...' : 'Cari kode shift atau label...' }}" aria-label="Cari">
                </div>
            </div>
            <div class="mod-meta"><span class="mod-record-count">{{ $activeTab === 'defect' ? $defects->count().' kode defect' : $shifts->count().' kode shift' }}</span></div>
        </div>

        @if($activeTab === 'defect')
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>KODE</th>
                            <th>ATA</th>
                            <th>KELOMPOK</th>
                            <th>JUDUL DEFECT</th>
                            <th>SEVERITY</th>
                            <th>SARAN TINDAKAN</th>
                            @if($canManage)<th style="text-align:right;">ACTION</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($defects as $d)
                            <tr wire:key="def-{{ $d->id }}">
                                <td><strong>{{ $d->code }}</strong></td>
                                <td><span class="mod-badge-neutral">{{ $d->ata_chapter }}</span></td>
                                <td>{{ $d->item_group }}</td>
                                <td style="font-weight:600;">{{ $d->defect_title }}</td>
                                <td>
                                    <span class="{{ $d->severity === 'NO_GO' ? 'mod-badge-open' : ($d->severity === 'URGENT' ? 'mod-badge-info' : 'mod-badge-neutral') }}">{{ $d->severity }}</span>
                                </td>
                                <td style="font-size:.8rem; color:var(--cbm-text-muted); max-width:18rem;">{{ $d->suggested_action ?: '-' }}</td>
                                @if($canManage)
                                    <td style="text-align:right;">
                                        <div style="display:flex;justify-content:flex-end;gap:.45rem;">
                                            <button type="button" wire:click="editDefect({{ $d->id }})" class="mod-action-btn">Edit</button>
                                            <button type="button" wire:click="deleteDefect({{ $d->id }})" wire:confirm="Hapus kode defect {{ $d->code }}?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canManage ? 7 : 6 }}"><div class="mod-empty"><div class="mod-empty-title">Belum ada kode defect standar</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="mod-table-wrap">
                <table class="mod-table">
                    <thead>
                        <tr>
                            <th>KODE SHIFT</th>
                            <th>KELOMPOK SHIFT</th>
                            <th>JAM KERJA</th>
                            <th>KETERANGAN / LABEL</th>
                            @if($canManage)<th style="text-align:right;">ACTION</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($shifts as $s)
                            <tr wire:key="sh-{{ $s->id }}">
                                <td><strong>{{ $s->code }}</strong></td>
                                <td><span class="mod-badge-info">{{ $s->shift ?: '-' }}</span></td>
                                <td>{{ $s->time_range ?: '-' }}</td>
                                <td>{{ $s->label ?: '-' }}</td>
                                @if($canManage)
                                    <td style="text-align:right;">
                                        <div style="display:flex;justify-content:flex-end;gap:.45rem;">
                                            <button type="button" wire:click="editShift({{ $s->id }})" class="mod-action-btn">Edit</button>
                                            <button type="button" wire:click="deleteShift({{ $s->id }})" wire:confirm="Hapus kode shift {{ $s->code }}?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canManage ? 5 : 4 }}"><div class="mod-empty"><div class="mod-empty-title">Belum ada kode shift roster</div></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <x-master.modal :show="$isDefectOpen" :title="$defectId ? 'Edit Kode Defect Standar' : 'Tambah Kode Defect Standar'" submit="saveDefect" max-width="32rem">
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="def-code">Kode Defect *</label>
                <input id="def-code" type="text" wire:model="d_code" class="cbm-form-input" placeholder="DEF-SEAT-01" style="text-transform:uppercase;">
                @error('d_code') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="def-ata">ATA Chapter *</label>
                <input id="def-ata" type="text" wire:model="d_ata_chapter" class="cbm-form-input" placeholder="25-20">
                @error('d_ata_chapter') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        <div style="display:grid; grid-template-columns: 2fr 1fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="def-grp">Kelompok Item *</label>
                <input id="def-grp" type="text" wire:model="d_item_group" class="cbm-form-input" placeholder="Passenger Seat">
                @error('d_item_group') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="def-sev">Severity *</label>
                <div class="cbm-select-wrap">
                    <select id="def-sev" wire:model="d_severity" class="cbm-form-select">
                        <option value="NORMAL">NORMAL</option>
                        <option value="URGENT">URGENT</option>
                        <option value="NO_GO">NO_GO</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="cbm-form-group">
            <label class="cbm-form-label" for="def-title">Judul Defect *</label>
            <input id="def-title" type="text" wire:model="d_defect_title" class="cbm-form-input" placeholder="Tray table latch broken">
            @error('d_defect_title') <span class="mod-field-error">{{ $message }}</span> @enderror
        </div>
        <div class="cbm-form-group" style="margin-bottom:0;">
            <label class="cbm-form-label" for="def-act">Saran Tindakan (Opsional)</label>
            <textarea id="def-act" wire:model="d_suggested_action" class="cbm-form-input" rows="2"></textarea>
        </div>
    </x-master.modal>

    <x-master.modal :show="$isShiftOpen" :title="$shiftId ? 'Edit Kode Shift Roster' : 'Tambah Kode Shift Roster'" submit="saveShift" max-width="28rem">
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="sh-code">Kode Shift *</label>
                <input id="sh-code" type="text" wire:model="s_code" class="cbm-form-input" placeholder="P1" style="text-transform:uppercase;">
                @error('s_code') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="sh-shift">Kelompok Shift</label>
                <input id="sh-shift" type="text" wire:model="s_shift" class="cbm-form-input" placeholder="Pagi / Siang / Malam / Off">
            </div>
        </div>
        <div class="cbm-form-group">
            <label class="cbm-form-label" for="sh-time">Rentang Jam Kerja</label>
            <input id="sh-time" type="text" wire:model="s_time_range" class="cbm-form-input" placeholder="07:00 - 19:00">
        </div>
        <div class="cbm-form-group" style="margin-bottom:0;">
            <label class="cbm-form-label" for="sh-label">Keterangan / Label</label>
            <input id="sh-label" type="text" wire:model="s_label" class="cbm-form-input" placeholder="Shift Pagi 12 Jam">
        </div>
    </x-master.modal>
</div>
