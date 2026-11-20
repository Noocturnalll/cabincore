<div class="cbm-page-container">
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-purple">Master Data RBAC</div>
            <div class="mod-title">Tingkatan Akses View-Only &amp; Scope STA</div>
            <div class="mod-subtitle">Kelola tingkatan role view-only, hak lihat per modul, dan pembatasan data berdasarkan Station (STA) langsung dari Master Data tanpa ubah backend.</div>
        </div>
    </div>

    @if($flashMessage !== '')
        <div class="cbm-flash cbm-flash-success" style="margin-bottom:1rem;">{{ $flashMessage }}</div>
    @endif

    <div class="mod-card mod-card-accent-purple" style="margin-bottom:1.25rem;">
        <div class="mod-toolbar">
            <strong>{{ $editingId ? 'Edit Tingkatan RBAC' : 'Tambah Tingkatan RBAC View-Only Baru' }}</strong>
        </div>
        <form wire:submit="saveTier" style="padding:1.25rem;">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:1rem;">
                <div>
                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Nama Role *</label>
                    <input type="text" wire:model="roleName" class="cbm-input" placeholder="Contoh: View Only Tier 1 - STA" style="width:100%;" required />
                    @error('roleName') <div style="color:#ef4444;font-size:.74rem;margin-top:.2rem;">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Level Tingkatan (Tier) *</label>
                    <input type="number" min="1" max="10" wire:model="tierLevel" class="cbm-input" style="width:100%;" required />
                </div>
                <div>
                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Label Tingkatan *</label>
                    <input type="text" wire:model="tierName" class="cbm-input" placeholder="Contoh: Tier 1 — Dashboard & Profile STA" style="width:100%;" required />
                    @error('tierName') <div style="color:#ef4444;font-size:.74rem;margin-top:.2rem;">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Acuan Scope Station (STA) *</label>
                    <select wire:model.live="staScopeMode" class="cbm-select-control" style="width:100%;">
                        <option value="assigned_sta">Sesuai STA User (STA A hanya lihat STA A)</option>
                        <option value="custom_stas">Daftar STA Tertentu (Multi-STA)</option>
                        <option value="all">Semua Station (Nasional)</option>
                    </select>
                </div>
                @if($staScopeMode === 'custom_stas')
                    <div>
                        <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Kode STA Diizinkan (pisahkan koma)</label>
                        <input type="text" wire:model="customStationsInput" class="cbm-input" placeholder="Contoh: CGK, SUB, DPS" style="width:100%;text-transform:uppercase;" />
                    </div>
                @endif
                <div>
                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Keterangan</label>
                    <input type="text" wire:model="description" class="cbm-input" placeholder="Opsional" style="width:100%;" />
                </div>
                <div style="display:flex;align-items:center;gap:.5rem;padding-top:1.4rem;">
                    <input type="checkbox" id="isViewOnlyCheck" wire:model="isViewOnly" />
                    <label for="isViewOnlyCheck" style="font-size:.8rem;font-weight:700;cursor:pointer;">Kunci Mode View-Only (Blokir Tambah/Edit/Hapus)</label>
                </div>
            </div>

            <div style="margin-top:1rem;">
                <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.5rem;">Modul yang Boleh Dilihat (selain Dashboard):</label>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:.5rem;">
                    @foreach($permissionCatalog as $permKey => $permLabel)
                        <label style="display:flex;align-items:center;gap:.5rem;padding:.45rem .65rem;border:1px solid var(--cbm-card-border);border-radius:8px;cursor:pointer;font-size:.78rem;">
                            <input type="checkbox" value="{{ $permKey }}" wire:model="selectedPermissions" />
                            <span>{{ $permLabel }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div style="margin-top:1rem;display:flex;justify-content:flex-end;gap:.5rem;">
                @if($editingId)
                    <button type="button" wire:click="resetForm" class="mod-btn-outline">Batal Edit</button>
                @endif
                <button type="submit" class="mod-btn-primary">Simpan Tingkatan RBAC</button>
            </div>
        </form>
    </div>

    <div class="mod-card">
        <div class="mod-toolbar"><strong>Daftar Tingkatan RBAC Master ({{ $tiers->count() }})</strong></div>
        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th>TIER</th>
                        <th>ROLE</th>
                        <th>MODE</th>
                        <th>SCOPE STA</th>
                        <th>HAK AKSES MODUL</th>
                        <th style="text-align:right;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tiers as $t)
                        <tr>
                            <td><strong>Tier {{ $t->tier_level }}</strong><div class="mod-subtitle">{{ $t->tier_name }}</div></td>
                            <td><strong>{{ $t->role?->name ?? '-' }}</strong></td>
                            <td>
                                @if($t->is_view_only)
                                    <span class="mod-badge-open">View Only</span>
                                @else
                                    <span class="mod-badge-closed">Read / Write</span>
                                @endif
                            </td>
                            <td>
                                @if($t->sta_scope_mode === 'assigned_sta')
                                    STA User
                                @elseif($t->sta_scope_mode === 'custom_stas')
                                    {{ implode(', ', (array) ($t->allowed_stations ?? [])) ?: '-' }}
                                @else
                                    Semua STA
                                @endif
                            </td>
                            <td style="max-width:340px;">
                                <div style="display:flex;gap:.25rem;flex-wrap:wrap;">
                                    @foreach((array) ($t->module_permissions ?? []) as $p)
                                        <span class="ach-sta-chip" style="font-size:.66rem;">{{ $p }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td style="text-align:right;">
                                <button type="button" wire:click="editTier({{ $t->id }})" class="mod-btn-outline" style="padding:.25rem .6rem;font-size:.74rem;">Edit</button>
                                <button type="button" wire:click="deleteTier({{ $t->id }})" wire:confirm="Hapus tier ini?" class="mod-btn-outline" style="padding:.25rem .6rem;font-size:.74rem;color:#ef4444;">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="mod-subtitle" style="text-align:center;padding:1.25rem;">
                                Belum ada tingkatan RBAC kustom. Buat tier view-only di formulir atas untuk mengelola akses secara dinamis.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
