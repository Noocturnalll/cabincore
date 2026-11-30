<div>
    <x-master.page-header
        title="Pusat Master Data"
        subtitle="Kelola seluruh daftar maskapai, station, checklist, target, dan pilihan dropdown operasional dari satu tempat."
        accent="blue"
        eyebrow="Master Data"
    />

    <x-flash />

    <div class="mod-card mod-card-accent-blue" style="margin-bottom: 1.25rem;">
        <div class="mod-toolbar" style="flex-wrap: wrap; gap: .75rem;">
            <div class="mod-filters" style="flex-wrap: wrap; gap: .5rem; flex: 1;">
                <div class="mod-field mod-field-search" style="min-width: 16rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model.live.debounce.250ms="search" class="mod-search-input" type="search" placeholder="Cari master data (mis. Maskapai, Surveyor, Checklist, Alasan Open)..." aria-label="Cari master data">
                </div>

                @php
                    $tabs = [
                        'all' => 'Semua',
                        'inti' => 'Data Inti & Armada',
                        'operasional' => 'Operasional',
                        'inspeksi' => 'Inspeksi, Painting & KPI',
                        'hr' => 'HR & Workforce',
                        'sistem' => 'Dokumen, Aset & Sistem',
                    ];
                @endphp
                <div style="display:flex; flex-wrap:wrap; gap:.35rem;">
                    @foreach($tabs as $key => $label)
                        <button
                            type="button"
                            wire:click="$set('activeGroup', '{{ $key }}')"
                            class="mod-action-btn"
                            style="{{ $activeGroup === $key ? 'background: var(--cbm-blue, #3b82f6); color: #fff; border-color: var(--cbm-blue, #3b82f6); font-weight: 700;' : '' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>
            <div class="mod-meta"><span class="mod-record-count">{{ count($coreCards) + count($lookupCards) }} dari {{ $totalModules }} master</span></div>
        </div>
    </div>

    @if(count($coreCards) > 0)
        <div style="margin-bottom: 1.5rem;">
            <div style="font-size: .78rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: var(--cbm-text-muted); margin-bottom: .65rem;">
                Master Data Utama &amp; Konfigurasi Modul
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(18rem, 1fr)); gap: .85rem;">
                @foreach($coreCards as $card)
                    <a href="{{ $card['route'] }}" wire:navigate style="text-decoration: none; display: flex; flex-direction: column; justify-content: space-between; gap: .6rem; padding: 1rem 1.1rem; border-radius: .85rem; background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); transition: border-color .15s ease, transform .15s ease;" onmouseover="this.style.borderColor='var(--cbm-blue, #3b82f6)';this.style.transform='translateY(-1px)'" onmouseout="this.style.borderColor='var(--cbm-card-border)';this.style.transform='none'">
                        <div>
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: .4rem;">
                                <span class="mod-badge-info" style="font-size: .68rem;">{{ $card['badge'] }}</span>
                                <span style="font-size: .75rem; font-weight: 700; color: var(--cbm-text-muted);">{{ $card['count'] }} data</span>
                            </div>
                            <div style="font-size: .95rem; font-weight: 700; color: var(--cbm-text); margin-bottom: .25rem;">{{ $card['title'] }}</div>
                            <div style="font-size: .78rem; line-height: 1.45; color: var(--cbm-text-muted);">{{ $card['subtitle'] }}</div>
                        </div>
                        <div style="font-size: .76rem; font-weight: 700; color: var(--cbm-blue, #3b82f6);">Kelola Data &rarr;</div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if(count($lookupCards) > 0)
        <div>
            <div style="font-size: .78rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: var(--cbm-text-muted); margin-bottom: .65rem;">
                Daftar Pilihan Dropdown &amp; Aturan Referensi
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(18rem, 1fr)); gap: .85rem;">
                @foreach($lookupCards as $card)
                    <a href="{{ $card['route'] }}" wire:navigate style="text-decoration: none; display: flex; flex-direction: column; justify-content: space-between; gap: .6rem; padding: 1rem 1.1rem; border-radius: .85rem; background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); transition: border-color .15s ease, transform .15s ease;" onmouseover="this.style.borderColor='var(--cbm-blue, #3b82f6)';this.style.transform='translateY(-1px)'" onmouseout="this.style.borderColor='var(--cbm-card-border)';this.style.transform='none'">
                        <div>
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: .4rem;">
                                <span class="mod-badge-neutral" style="font-size: .68rem;">{{ $card['badge'] }}</span>
                                <span style="font-size: .75rem; font-weight: 700; color: var(--cbm-text-muted);">{{ $card['count'] }} aktif</span>
                            </div>
                            <div style="font-size: .92rem; font-weight: 700; color: var(--cbm-text); margin-bottom: .25rem;">{{ $card['title'] }}</div>
                            <div style="font-size: .78rem; line-height: 1.45; color: var(--cbm-text-muted);">{{ $card['subtitle'] }}</div>
                        </div>
                        <div style="font-size: .76rem; font-weight: 700; color: var(--cbm-blue, #3b82f6);">Buka Daftar &rarr;</div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if(count($coreCards) === 0 && count($lookupCards) === 0)
        <div class="mod-card">
            <div class="mod-empty">
                <div class="mod-empty-title">Master data tidak ditemukan</div>
                <div class="mod-empty-sub">Coba ubah kata kunci pencarian atau pilih tab "Semua".</div>
            </div>
        </div>
    @endif
</div>
