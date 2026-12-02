<div>
    <x-master.page-header title="Division &amp; Work Unit Master" subtitle="Pengaturan unit kerja (divisi), Effective Days per tahun, dan Effective Hours per hari untuk perhitungan kapasitas Available Man-Hours." accent="blue" create-label="Tambah Unit Kerja" />

    <x-flash />

    <div class="mod-card mod-card-accent-blue">
        <div class="mod-toolbar">
            <div class="mod-filters">
                <div class="mod-field mod-field-search">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model.live.debounce.300ms="search" class="mod-search-input" type="search" placeholder="Cari unit kerja / divisi..." aria-label="Cari divisi">
                </div>
            </div>
            <div class="mod-meta"><span class="mod-record-count">{{ number_format($divisions->total()) }} unit kerja</span></div>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th>UNIT KERJA / DIVISI</th>
                        <th style="text-align:center;">KARYAWAN AKTIF</th>
                        <th style="text-align:center;">PENGGUNA</th>
                        <th style="text-align:right;">EFFECTIVE DAYS / THN</th>
                        <th style="text-align:right;">EFFECTIVE HOURS / HARI</th>
                        <th style="text-align:right;">AVAILABLE MH / HARI</th>
                        <th style="text-align:right;">AVAILABLE MH / THN</th>
                        <th>STATUS</th>
                        <th style="text-align:right;">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($divisions as $division)
                        @php
                            $activeMp = (int) ($division->active_employees_count ?? 0);
                            $effDays = $division->effectiveDaysPerYear();
                            $effHours = $division->effectiveHoursPerDay();
                            $dailyMh = $division->dailyAvailableManHours($activeMp);
                            $annualMh = $division->annualAvailableManHours($activeMp);
                        @endphp
                        <tr wire:key="division-{{ $division->id }}">
                            <td><div class="mod-aircraft-name">{{ $division->name }}</div></td>
                            <td style="text-align:center;font-weight:700;">{{ number_format($activeMp) }}</td>
                            <td style="text-align:center;">{{ number_format($division->users_count) }}</td>
                            <td style="text-align:right;font-weight:700;">{{ number_format($effDays) }} hari</td>
                            <td style="text-align:right;font-weight:700;">{{ rtrim(rtrim(number_format($effHours, 2), '0'), '.') }} jam</td>
                            <td style="text-align:right;color:var(--cbm-blue,#38bdf8);font-weight:700;">{{ number_format($dailyMh, 1) }} MH</td>
                            <td style="text-align:right;color:#10b981;font-weight:800;">{{ number_format($annualMh, 1) }} MH</td>
                            <td>
                                @if($division->status === 'Aktif')
                                    <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Aktif</span>
                                @else
                                    <span class="mod-badge-inactive">Nonaktif</span>
                                @endif
                            </td>
                            <td style="text-align:right;">
                                <div style="display:flex;justify-content:flex-end;gap:.5rem;">
                                    <button type="button" wire:click="edit({{ $division->id }})" class="mod-action-btn">Edit</button>
                                    <button type="button" wire:click="delete({{ $division->id }})" wire:confirm="Hapus divisi {{ $division->name }}?{{ $division->users_count > 0 ? ' (' . $division->users_count . ' pengguna terkait akan dilepas dari divisi ini)' : '' }}" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);" title="Hapus divisi">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9">
                            <div class="mod-empty">
                                <div class="mod-empty-title">{{ $search ? 'Tidak ada data yang cocok' : 'Belum ada unit kerja' }}</div>
                                <div class="mod-empty-sub">{{ $search ? 'Ubah kata kunci pencarian.' : 'Klik "Tambah Unit Kerja" untuk mulai.' }}</div>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($divisions->hasPages())
            <div class="mod-pagination">{{ $divisions->links('pagination::tailwind') }}</div>
        @endif
    </div>

    <x-master.modal :show="$isOpen" :title="$isEditMode ? 'Edit Unit Kerja / Divisi' : 'Tambah Unit Kerja Baru'" :submit="$isEditMode ? 'update' : 'store'" max-width="30rem">
        <div class="cbm-form-group">
            <label class="cbm-form-label" for="dv-name">Nama unit kerja / divisi *</label>
            <input id="dv-name" type="text" wire:model="name" class="cbm-form-input" maxlength="100" autocomplete="off">
            @error('name') <span class="mod-field-error">{{ $message }}</span> @enderror
        </div>
        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.85rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="dv-eff-days">Effective Days / Tahun (hari) *</label>
                <input id="dv-eff-days" type="number" min="1" max="366" step="1" wire:model.live="effective_days_per_year" class="cbm-form-input" placeholder="260">
                @error('effective_days_per_year') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="dv-eff-hours">Effective Hours / Hari (jam) *</label>
                <input id="dv-eff-hours" type="number" min="0.5" max="24" step="0.25" wire:model.live="effective_hours_per_day" class="cbm-form-input" placeholder="8">
                @error('effective_hours_per_day') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        @php
            $previewAnnualPerMp = round(((int) ($effective_days_per_year ?: 0)) * ((float) ($effective_hours_per_day ?: 0)), 1);
        @endphp
        <div style="margin-bottom:1rem;padding:.65rem .85rem;border-radius:.6rem;background:var(--cbm-input-bg);border:1px solid var(--cbm-card-border);font-size:.8rem;color:var(--cbm-text-muted);display:flex;justify-content:space-between;align-items:center;">
            <span>Estimasi per 1 Karyawan / Tahun:</span>
            <strong style="color:#10b981;">{{ number_format($previewAnnualPerMp, 1) }} MH / tahun</strong>
        </div>
        <div class="cbm-form-group" style="margin-bottom:0;">
            <label class="cbm-form-label" for="dv-status">Status *</label>
            <div class="cbm-select-wrap">
                <select id="dv-status" wire:model="status" class="cbm-form-select">
                    <option value="Aktif">Aktif</option>
                    <option value="Nonaktif">Nonaktif</option>
                </select>
            </div>
            @error('status') <span class="mod-field-error">{{ $message }}</span> @enderror
        </div>
    </x-master.modal>
</div>
