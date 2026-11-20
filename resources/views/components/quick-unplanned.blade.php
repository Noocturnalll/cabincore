@props(['open' => false, 'columns' => []])
<div>
    <button type="button" wire:click="$set('isQuickOpen', true)" class="mod-btn-primary"
            style="position:fixed; right:1.25rem; bottom:1.25rem; z-index:40; box-shadow:0 6px 20px rgba(0,0,0,.35);">
        + Unplanned Cepat
    </button>

    @if($open)
        <div class="cbm-modal-overlay" style="display:flex;" x-data
             x-on:keydown.escape.window="$wire.set('isQuickOpen', false)"
             wire:click.self="$set('isQuickOpen', false)">
            <div class="cbm-modal-panel" @click.stop>
                <div class="cbm-modal-header">
                    <div>
                        <div class="cbm-modal-title">Input Unplanned Cepat</div>
                        <div class="cbm-modal-subtitle">Tempel banyak baris sekaligus (satu baris = satu dokumen). Status otomatis Closed.</div>
                    </div>
                    <button class="cbm-modal-close" wire:click="$set('isQuickOpen', false)">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <form wire:submit="saveQuick">
                    <div class="cbm-modal-body">
                        <div class="mod-hint" style="margin-bottom:.75rem;">
                            Urutan kolom (pisahkan dengan Tab dari Excel / GSS, atau titik koma):<br>
                            <strong>{{ implode('  |  ', $columns) }}</strong><br>
                            WG, operator, dan tipe pesawat diisi otomatis dari master pesawat. Dokumen yang sudah ada dilewati.
                        </div>

                        @php
                            $defectCodes = \App\Models\StandardDefectCode::orderBy('ata_chapter')->orderBy('code')->get();
                        @endphp
                        <div x-data="{ showDefects: false }" style="margin-bottom: 0.75rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                <button type="button" @click="showDefects = !showDefects" class="mod-btn-outline" style="font-size: 0.76rem; padding: 0.28rem 0.7rem; display: inline-flex; align-items: center; gap: 0.35rem; cursor: pointer;">
                                    <span>Master Kode Defect Standar (ATA 25)</span>
                                    <span x-text="showDefects ? 'Tutup' : 'Pilih'" style="color: var(--cbm-blue, #5B7FFF); font-weight: 700;"></span>
                                </button>
                                <span style="font-size: 0.72rem; color: var(--cbm-text-muted, #A09FAB);">
                                    Kode cacat pada kolom Description otomatis terisi deskripsi standar.
                                </span>
                            </div>

                            <div x-show="showDefects" x-cloak style="margin-top: 0.5rem; background: var(--cbm-input-bg, #17161B); border: 1px solid var(--cbm-border, #34333C); border-radius: 0.65rem; padding: 0.65rem; max-height: 180px; overflow-y: auto;">
                                <div style="font-size: 0.72rem; color: var(--cbm-text-muted, #A09FAB); margin-bottom: 0.45rem;">
                                    Klik kode di bawah untuk menambahkan baris ke area input:
                                </div>
                                <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
                                    @foreach($defectCodes as $dc)
                                        <button type="button"
                                                @click="$wire.set('quickText', ($wire.quickText ? $wire.quickText + '\n' : '') + 'PK-LFF;DOC-001;{{ $dc->code }};CGK')"
                                                style="cursor: pointer; background: var(--cbm-lavender-surface, #2E2D4D); color: var(--cbm-lavender-text, #DAD9FB); border: 1px solid var(--cbm-lavender-border, #423F73); font-size: 0.72rem; text-align: left; padding: 0.22rem 0.5rem; border-radius: 0.4rem;"
                                                title="{{ $dc->item_group }} ({{ $dc->severity }}): {{ $dc->defect_title }}">
                                            <span style="font-weight: 800; color: var(--cbm-blue, #5B7FFF);">{{ $dc->code }}</span>: {{ \Illuminate\Support\Str::limit($dc->defect_title, 36) }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <textarea wire:model="quickText" rows="10" class="cbm-form-textarea mod-input" style="width:100%; font-family:monospace;"
                                  placeholder="PK-LQA;DOC-12345;Replace seat cover;CGK"></textarea>
                    </div>
                    <div class="cbm-modal-footer">
                        <button type="button" wire:click="$set('isQuickOpen', false)" class="mod-btn-outline">Batal</button>
                        <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="saveQuick">
                            <span wire:loading.remove wire:target="saveQuick">Simpan</span>
                            <span wire:loading wire:target="saveQuick">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
