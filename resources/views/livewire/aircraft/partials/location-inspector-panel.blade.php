@php
    $showExpr = match ($panelScope) {
        'exterior' => "selectedKind === 'ext_area' || selectedKind === 'ext_group'",
        'carpet' => "selectedKind === 'carpet' || (selectedKind === 'zone' && selectedKey === 'carpet')",
        default => "selectedKind === 'seat' || (selectedKind === 'zone' && selectedKey !== 'carpet')",
    };
@endphp
{{-- Instant 0ms Client-Side Location Defect & History Inspector Panel --}}
<div
    x-show="selectedKind !== '' && ({{ $showExpr }})"
    x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 -translate-y-1"
    x-transition:enter-end="opacity-100 translate-y-0"
    id="ach-inspector-{{ $panelScope }}"
    style="margin-top: 0.9rem; border: 1.5px solid var(--cbm-blue, #355BF5); border-radius: 1rem; background: var(--cbm-card-bg); box-shadow: 0 8px 24px rgba(53, 91, 245, 0.12); overflow: hidden;"
>
    {{-- Header --}}
    <div style="display:flex; align-items:center; justify-content:space-between; gap:.75rem; flex-wrap:wrap; padding:.8rem 1.1rem; background: rgba(53, 91, 245, 0.08); border-bottom: 1px solid var(--cbm-card-border);">
        <div style="display:flex; align-items:center; gap:.55rem; flex-wrap:wrap;">
            <span style="display:inline-flex; align-items:center; gap:.35rem; padding:.24rem .65rem; border-radius:999px; background:var(--cbm-blue, #355BF5); color:#fff; font-size:.74rem; font-weight:800;">
                <span x-text="selectedLabel"></span>
            </span>
            <span style="font-size:.76rem; font-weight:800; color:var(--cbm-text);">
                <span x-text="matchedAll.length"></span> Pengerjaan / Temuan
            </span>
            <span
                x-show="matchedOpenCount > 0"
                style="font-size:.7rem; font-weight:800; padding:.16rem .5rem; border-radius:999px; background:rgba(245,158,11,.18); color:#d97706;"
            >
                <span x-text="matchedOpenCount"></span> Open
            </span>
            <span
                x-show="matchedClosedCount > 0"
                style="font-size:.7rem; font-weight:800; padding:.16rem .5rem; border-radius:999px; background:rgba(16,185,129,.16); color:#10b981;"
            >
                <span x-text="matchedClosedCount"></span> Selesai (Closed)
            </span>
        </div>

        <div style="display:flex; align-items:center; gap:.4rem; flex-wrap:wrap;">
            <div style="display:inline-flex; gap:.15rem; padding:.15rem; border-radius:999px; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border);">
                <button type="button" @click="panelFilter = 'all'" :style="{ background: panelFilter === 'all' ? 'var(--cbm-blue,#355BF5)' : 'transparent', color: panelFilter === 'all' ? '#fff' : 'var(--cbm-text-muted)' }" style="border:none; border-radius:999px; padding:.22rem .62rem; font-size:.7rem; font-weight:700; cursor:pointer; transition:all .15s ease;">Semua</button>
                <button type="button" @click="panelFilter = 'open'" :style="{ background: panelFilter === 'open' ? '#d97706' : 'transparent', color: panelFilter === 'open' ? '#fff' : 'var(--cbm-text-muted)' }" style="border:none; border-radius:999px; padding:.22rem .62rem; font-size:.7rem; font-weight:700; cursor:pointer; transition:all .15s ease;">Open</button>
                <button type="button" @click="panelFilter = 'closed'" :style="{ background: panelFilter === 'closed' ? '#10b981' : 'transparent', color: panelFilter === 'closed' ? '#fff' : 'var(--cbm-text-muted)' }" style="border:none; border-radius:999px; padding:.22rem .62rem; font-size:.7rem; font-weight:700; cursor:pointer; transition:all .15s ease;">Closed</button>
            </div>
            <button
                type="button"
                @click="clearPicked()"
                class="mod-btn-outline"
                style="padding:.24rem .6rem; font-size:.72rem;"
            >
                Tutup &times;
            </button>
        </div>
    </div>

    {{-- Body: Scrollable Defect / History List --}}
    <div style="max-height: 24rem; overflow-y: auto; padding: .85rem 1.1rem;">
        <template x-if="filteredMatched.length === 0">
            <div style="text-align:center; padding:1.25rem .75rem; color:var(--cbm-text-muted); font-size:.82rem;">
                Belum ada catatan defect atau pengerjaan pada <strong x-text="selectedLabel"></strong> untuk filter status ini di periode terpilih.
            </div>
        </template>

        <div style="display:flex; flex-direction:column; gap:.65rem;">
            <template x-for="rec in filteredMatched" :key="rec.uid">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:.85rem; flex-wrap:wrap; padding:.75rem .95rem; border:1px solid var(--cbm-card-border); border-radius:.75rem; background:var(--cbm-bg-subtle, rgba(255,255,255,.02));">
                    <div style="flex:1; min-width:16rem;">
                        <div style="display:flex; align-items:center; gap:.4rem; flex-wrap:wrap; margin-bottom:.3rem;">
                            <span style="font-size:.72rem; font-weight:800; color:var(--cbm-text-muted);" x-text="rec.date_display"></span>
                            <span class="ach-mod-pill" :class="'ach-mod-' + rec.module" x-text="rec.module"></span>
                            <span style="font-family:monospace; font-size:.78rem; font-weight:800; color:var(--cbm-blue);" x-text="rec.doc_no"></span>
                            <span class="ach-sta-chip" style="font-size:.68rem;" x-text="'STA ' + rec.station"></span>
                            <span
                                style="font-size:.68rem; font-weight:800; padding:.14rem .48rem; border-radius:999px;"
                                :style="{ background: rec.state === 'open' ? 'rgba(245,158,11,.18)' : 'rgba(16,185,129,.16)', color: rec.state === 'open' ? '#d97706' : '#10b981' }"
                                x-text="rec.status || (rec.state === 'open' ? 'OPEN' : 'CLOSED')"
                            ></span>
                        </div>

                        <div style="font-size:.84rem; font-weight:700; color:var(--cbm-text); line-height:1.45;" x-text="rec.description"></div>

                        <template x-if="rec.remarks && rec.remarks !== '-'">
                            <div style="font-size:.75rem; color:var(--cbm-text-muted); margin-top:.25rem;">
                                <strong>Tindak lanjut / Catatan:</strong> <span x-text="rec.remarks"></span>
                            </div>
                        </template>

                        <template x-if="rec.performers && rec.performers.length > 0">
                            <div style="font-size:.72rem; color:var(--cbm-text-muted); margin-top:.2rem;">
                                <strong>Teknisi / Inspector:</strong> <span x-text="rec.performers.join(', ')"></span>
                            </div>
                        </template>
                    </div>

                    <div style="display:flex; align-items:center; gap:.4rem; flex-shrink:0;">
                        <button
                            type="button"
                            @click="$wire.openJobByUid(rec.uid)"
                            class="mod-action-btn"
                            style="font-size:.74rem; padding:.32rem .68rem; font-weight:700;"
                        >
                            Rincian &amp; Foto
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
