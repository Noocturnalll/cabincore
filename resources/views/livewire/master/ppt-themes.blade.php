<div class="cbm-page-container">
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-blue">Master Data</div>
            <div class="mod-title">Tema &amp; Background PPT Perusahaan</div>
            <div class="mod-subtitle">Unggah background slide atau template .pptx wajib perusahaan untuk rapat. Export PowerPoint dari Dashboard otomatis mengikuti tema aktif tanpa ubah backend.</div>
        </div>
        <div class="mod-actions">
            <a href="{{ route('dashboard.export.pptx') }}" class="mod-btn-primary" style="text-decoration:none;">
                Uji Export PPTX
            </a>
        </div>
    </div>

    @if($flashMessage !== '')
        <div class="cbm-flash cbm-flash-success" style="margin-bottom:1rem;">{{ $flashMessage }}</div>
    @endif

    <div class="mod-card mod-card-accent-blue" style="margin-bottom:1.25rem;">
        <div class="mod-toolbar"><strong>Unggah Tema PPT Baru</strong></div>
        <form wire:submit="saveTheme" style="padding:1.25rem;">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;">
                <div>
                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Nama Tema *</label>
                    <input type="text" wire:model="name" class="cbm-input" placeholder="Contoh: Tema Rapat BAT 2026" style="width:100%;" required />
                    @error('name') <div style="color:#ef4444;font-size:.74rem;margin-top:.2rem;">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Keterangan</label>
                    <input type="text" wire:model="description" class="cbm-input" placeholder="Digunakan untuk paparan KPI bulanan" style="width:100%;" />
                </div>
                <div>
                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Background Slide (.png / .jpg 16:9)</label>
                    <input type="file" wire:model="backgroundImage" accept=".png,.jpg,.jpeg" class="cbm-input" style="width:100%;" />
                    @error('backgroundImage') <div style="color:#ef4444;font-size:.74rem;margin-top:.2rem;">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Template Corporate (.pptx opsional)</label>
                    <input type="file" wire:model="pptxTemplate" accept=".pptx" class="cbm-input" style="width:100%;" />
                    @error('pptxTemplate') <div style="color:#ef4444;font-size:.74rem;margin-top:.2rem;">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Logo Perusahaan (.png / .jpg opsional)</label>
                    <input type="file" wire:model="logoFile" accept=".png,.jpg,.jpeg" class="cbm-input" style="width:100%;" />
                    @error('logoFile') <div style="color:#ef4444;font-size:.74rem;margin-top:.2rem;">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Warna Dasar Slide</label>
                    <input type="color" wire:model="primaryColor" style="width:100%;height:38px;border-radius:6px;border:1px solid var(--cbm-card-border);" />
                </div>
                <div>
                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Warna Aksen Banner</label>
                    <input type="color" wire:model="accentColor" style="width:100%;height:38px;border-radius:6px;border:1px solid var(--cbm-card-border);" />
                </div>
                <div>
                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.35rem;">Warna Teks Slide</label>
                    <input type="color" wire:model="textColor" style="width:100%;height:38px;border-radius:6px;border:1px solid var(--cbm-card-border);" />
                </div>
                <div style="display:flex;align-items:center;gap:.5rem;padding-top:1.4rem;">
                    <input type="checkbox" id="setAsActive" wire:model="setAsActive" />
                    <label for="setAsActive" style="font-size:.8rem;font-weight:700;cursor:pointer;">Jadikan Tema Aktif Sekarang</label>
                </div>
            </div>
            <div style="margin-top:1rem;display:flex;justify-content:flex-end;">
                <button type="submit" class="mod-btn-primary">Simpan Tema PPT</button>
            </div>
        </form>
    </div>

    <div class="mod-card">
        <div class="mod-toolbar"><strong>Daftar Tema PPT Tersimpan ({{ $themes->count() }})</strong></div>
        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th>NAMA TEMA</th>
                        <th>PREVIEW PALET &amp; FILE</th>
                        <th>STATUS</th>
                        <th>DIUNGGAH OLEH</th>
                        <th style="text-align:right;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($themes as $theme)
                        <tr>
                            <td>
                                <strong>{{ $theme->name }}</strong>
                                @if($theme->description)
                                    <div class="mod-subtitle">{{ $theme->description }}</div>
                                @endif
                            </td>
                            <td>
                                <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                                    <span style="display:inline-block;width:18px;height:18px;border-radius:4px;background:{{ $theme->primary_color }};border:1px solid #94a3b8;" title="Primary {{ $theme->primary_color }}"></span>
                                    <span style="display:inline-block;width:18px;height:18px;border-radius:4px;background:{{ $theme->accent_color }};border:1px solid #94a3b8;" title="Accent {{ $theme->accent_color }}"></span>
                                    <span style="display:inline-block;width:18px;height:18px;border-radius:4px;background:{{ $theme->text_color }};border:1px solid #94a3b8;" title="Text {{ $theme->text_color }}"></span>
                                    @if($theme->background_image_path)
                                        <span class="mod-badge-closed">BG Image</span>
                                    @endif
                                    @if($theme->pptx_template_path)
                                        <span class="mod-badge-closed">PPTX Template</span>
                                    @endif
                                    @if($theme->logo_path)
                                        <span class="mod-badge-closed">Logo</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if($theme->is_active)
                                    <span class="mod-badge-closed">Aktif</span>
                                @else
                                    <span class="mod-subtitle">Nonaktif</span>
                                @endif
                            </td>
                            <td>{{ $theme->uploader?->name ?? '-' }}</td>
                            <td style="text-align:right;">
                                @if(! $theme->is_active)
                                    <button type="button" wire:click="activate({{ $theme->id }})" class="mod-btn-outline" style="padding:.25rem .6rem;font-size:.74rem;">Aktifkan</button>
                                @endif
                                <button type="button" wire:click="deleteTheme({{ $theme->id }})" wire:confirm="Hapus tema PPT ini?" class="mod-btn-outline" style="padding:.25rem .6rem;font-size:.74rem;color:#ef4444;">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="mod-subtitle" style="text-align:center;padding:1.25rem;">
                                Belum ada tema PPT perusahaan yang diunggah. Sistem akan menggunakan tema standar sampai Anda mengunggah background perusahaan di atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
