<div>
    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-blue">Documents &amp; Profile</div>
            <h1 class="mod-title">Task Card Library</h1>
            <p class="mod-subtitle">Arsip Task Card dari WO per tipe pesawat. Setelah tersimpan, data Task Card dikunci agar tidak tertimpa oleh WO berikutnya.</p>
        </div>
        <div class="mod-actions" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;">
            @if(! \App\Services\Auth\RbacTierService::isViewOnly(auth()->user()))
                <button type="button" wire:click="syncFromWo" class="mod-btn-outline" wire:loading.attr="disabled" wire:target="syncFromWo">
                    <span wire:loading.remove wire:target="syncFromWo" style="display:inline-flex;align-items:center;gap:.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M15.312 11.424a5.5 5.5 0 01-9.201 2.466l-.312-.311h2.433a.75.75 0 000-1.5H3.989a.75.75 0 00-.75.75v4.242a.75.75 0 001.5 0v-2.43l.31.31a7 7 0 0011.712-3.138.75.75 0 00-1.449-.39zm1.23-3.723a.75.75 0 00.219-.53V2.929a.75.75 0 00-1.5 0v2.43l-.31-.31A7 7 0 003.239 8.188a.75.75 0 101.448.389A5.5 5.5 0 0113.89 6.11l.311.31h-2.432a.75.75 0 000 1.5h4.243a.75.75 0 00.53-.219z" clip-rule="evenodd" /></svg>
                        Tarik dari WO
                    </span>
                    <span wire:loading wire:target="syncFromWo" style="display:inline-flex;align-items:center;gap:.4rem;">
                        <span class="cbm-spinner"></span> Menarik...
                    </span>
                </button>
            @endif
            <button type="button" wire:click="exportExcel" class="mod-btn-outline" wire:loading.attr="disabled" wire:target="exportExcel">
                <span wire:loading.remove wire:target="exportExcel" style="display:inline-flex;align-items:center;gap:.4rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                    Export Excel
                </span>
                <span wire:loading wire:target="exportExcel" style="display:inline-flex;align-items:center;gap:.4rem;">
                    <span class="cbm-spinner"></span> Mengexport...
                </span>
            </button>
            @if(! \App\Services\Auth\RbacTierService::isViewOnly(auth()->user()))
                <button type="button" wire:click="create" class="mod-btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" /></svg>
                    Tambah Task Card
                </button>
            @endif
        </div>
    </div>

    <div class="mod-hint" style="margin-bottom:1rem;">
        Setiap kombinasi <strong>Task Card &times; Tipe Pesawat</strong> disimpan permanen saat pertama kali ditarik dari WO. WO baru dengan kode Task Card &amp; tipe pesawat yang sama tidak akan mengubah data yang sudah tersimpan; jika tipe pesawat atau Task Card-nya berbeda (meski deskripsi/kategori WO sama), data baru tetap ditambahkan terpisah.
    </div>

    {{-- Aircraft Type Tabs --}}
    <div class="cbm-tabs" style="margin-bottom:1rem;border:1px solid var(--cbm-card-border);border-radius:1rem;background:var(--cbm-card-bg);padding-top:.25rem;flex-wrap:wrap;">
        <button type="button" wire:click="setAircraftTypeFilter('all')" class="cbm-tab {{ $aircraftTypeFilter === 'all' ? 'active' : '' }}">
            Semua Tipe <span class="cbm-tab-count">{{ number_format($totalAcrossTypes) }}</span>
        </button>
        @foreach($typeCounts as $typeKey => $cnt)
            <button type="button" wire:click="setAircraftTypeFilter('{{ $typeKey }}')" class="cbm-tab {{ $aircraftTypeFilter === $typeKey ? 'active' : '' }}">
                {{ $typeKey !== '' ? $typeKey : 'Tanpa Tipe' }} <span class="cbm-tab-count">{{ number_format($cnt) }}</span>
            </button>
        @endforeach
    </div>

    <div class="mod-card mod-card-accent-blue">
        <div class="mod-toolbar" style="flex-wrap:wrap;gap:.75rem;">
            <div class="mod-filters" style="flex-wrap:wrap;gap:.5rem;">
                <div class="mod-field mod-field-search" style="min-width:16rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input wire:model.live.debounce.300ms="search" class="mod-search-input" type="search" placeholder="Cari Task Card, deskripsi, ATA, material..." aria-label="Cari Task Card">
                    <button type="button" wire:click="$set('search', '')" class="mod-clear-btn" aria-label="Hapus pencarian" x-data x-show="$wire.search" x-cloak>&times;</button>
                </div>

                <label class="mod-field mod-field-labelled"><span>Operator</span>
                    <select wire:model.live="operatorFilter" class="mod-search-input mod-input-plain">
                        <option value="">Semua</option>
                        @foreach($operators as $op)<option value="{{ $op }}">{{ $op }}</option>@endforeach
                    </select>
                </label>

                <label class="mod-field mod-field-labelled"><span>WO Cat</span>
                    <select wire:model.live="woCategoryFilter" class="mod-search-input mod-input-plain">
                        <option value="">Semua</option>
                        @foreach($woCategories as $cat)<option value="{{ $cat }}">{{ $cat }}</option>@endforeach
                    </select>
                </label>

                <label class="mod-field mod-field-labelled"><span>ATA</span>
                    <select wire:model.live="ataFilter" class="mod-search-input mod-input-plain">
                        <option value="">Semua</option>
                        @foreach($atas as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
                    </select>
                </label>

                <label class="mod-field mod-field-labelled"><span>Dokumen</span>
                    <select wire:model.live="docFilter" class="mod-search-input mod-input-plain">
                        <option value="all">Semua</option>
                        <option value="with_file">Ada File</option>
                        <option value="without_file">Belum Ada File</option>
                    </select>
                </label>

                @if($search || $aircraftTypeFilter !== 'all' || $operatorFilter || $woCategoryFilter || $ataFilter || $docFilter !== 'all')
                    <button type="button" wire:click="resetTaskCardFilters" class="mod-btn-outline mod-btn-sm">Reset Filter</button>
                @endif
            </div>
            <div class="mod-meta" style="display:flex;align-items:center;gap:.65rem;">
                <span wire:loading wire:target="search, aircraftTypeFilter, operatorFilter, woCategoryFilter, ataFilter, docFilter, setAircraftTypeFilter" class="cbm-spinner" aria-label="Memuat"></span>
                <span class="mod-record-count">{{ number_format($cards->total()) }} Task Card</span>
            </div>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th>TASK CARD</th>
                        <th>A/C TYPE</th>
                        <th>TASK CARD DESCRIPTION</th>
                        <th>ATA</th>
                        <th>WO CAT</th>
                        <th>OPERATOR</th>
                        <th>MH</th>
                        <th>MATERIALS / TOOLS</th>
                        <th style="text-align:center;">WO</th>
                        <th>DOKUMEN</th>
                        <th style="text-align:right;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cards as $card)
                        @php
                            $compositeKey = $card->task_card_key.'|'.$card->aircraft_type_key;
                            $woCount = $woCounts[$compositeKey] ?? 0;
                        @endphp
                        <tr wire:key="tc-{{ $card->id }}">
                            <td style="white-space:nowrap;">
                                <div style="font-weight:700;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;color:var(--cbm-text);">
                                    {{ $card->task_card }}
                                </div>
                                <div style="font-size:.7rem;color:var(--cbm-text-muted);margin-top:.15rem;">
                                    @if($card->source === 'manual')
                                        <span class="mod-badge-inactive">Manual</span>
                                    @else
                                        <span>WO {{ $card->first_wo_number ? '#'.$card->first_wo_number : '' }}</span>
                                    @endif
                                </div>
                            </td>
                            <td style="white-space:nowrap;">
                                <span class="mod-badge-open" style="background:rgba(59,130,246,.14);color:#3b82f6;border-color:rgba(59,130,246,.3);">
                                    {{ $card->aircraftTypeLabel() }}
                                </span>
                            </td>
                            <td style="min-width:16rem;max-width:26rem;">
                                <x-text-popup :text="$card->task_card_description ?: ($card->wo_description ?: '-')" />
                            </td>
                            <td style="white-space:nowrap;">{{ $card->ata ?: '-' }}</td>
                            <td style="white-space:nowrap;">
                                @if($card->wo_category)
                                    <span class="mod-badge-inactive">{{ $card->wo_category }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td style="white-space:nowrap;">{{ $card->operator ?: '-' }}</td>
                            <td style="white-space:nowrap;">{{ $card->man_hour !== null ? number_format((float) $card->man_hour, 2) : '-' }}</td>
                            <td style="min-width:11rem;max-width:18rem;">
                                @php
                                    $matTool = trim(collect([
                                        $card->materials ? 'MAT: '.$card->materials : null,
                                        $card->tools ? 'TOOL: '.$card->tools : null,
                                    ])->filter()->implode(' | '));
                                @endphp
                                <x-text-popup :text="$matTool !== '' ? $matTool : '-'" />
                            </td>
                            <td style="text-align:center;white-space:nowrap;">
                                <button type="button" wire:click="openDetail({{ $card->id }})" class="mod-action-btn" title="Lihat detail & riwayat WO">
                                    {{ number_format($woCount) }} WO
                                </button>
                            </td>
                            <td style="white-space:nowrap;">
                                @if($card->fileExists())
                                    <a href="{{ route('documents.task-cards.download', $card) }}" class="mod-action-btn" style="text-decoration:none;display:inline-flex;align-items:center;gap:.3rem;">
                                        <span>{{ strtoupper($card->file_extension ?: 'FILE') }}</span>
                                    </a>
                                @else
                                    <span style="color:var(--cbm-text-muted);font-size:.78rem;">-</span>
                                @endif
                            </td>
                            <td style="text-align:right;white-space:nowrap;">
                                <div style="display:inline-flex;gap:.35rem;justify-content:flex-end;">
                                    <button type="button" wire:click="openDetail({{ $card->id }})" class="mod-action-btn">Detail</button>
                                    @if(! \App\Services\Auth\RbacTierService::isViewOnly(auth()->user()))
                                        <button type="button" wire:click="edit({{ $card->id }})" class="mod-action-btn">Edit</button>
                                        <button type="button" wire:click="delete({{ $card->id }})" wire:confirm="Hapus Task Card {{ $card->task_card }} ({{ $card->aircraftTypeLabel() }})?" class="mod-action-btn" style="color:#ef4444;border-color:rgba(239,68,68,.35);">Hapus</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11">
                                <div class="mod-empty">
                                    <div class="mod-empty-title">Belum ada Task Card</div>
                                    <div class="mod-empty-sub">Klik &ldquo;Tarik dari WO&rdquo; untuk mengambil kolom Task Card dari data WO, atau tambahkan secara manual.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($cards->hasPages())
            <div class="mod-pagination">{{ $cards->links('pagination::tailwind') }}</div>
        @endif
    </div>

    {{-- Create / Edit Modal --}}
    <x-master.modal :show="$isModalOpen" :title="$editingId ? 'Edit Task Card' : 'Tambah Task Card Baru'" submit="save" close="closeModal" max-width="44rem" submit-label="Simpan Task Card">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(12rem,1fr));gap:.85rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="tc-code">Kode Task Card *</label>
                <input id="tc-code" type="text" wire:model="taskCard" class="cbm-form-input" maxlength="120" placeholder="mis. GEN-INT-12-001-IDN">
                @error('taskCard') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="tc-type">Tipe Pesawat</label>
                <input id="tc-type" type="text" wire:model="aircraftType" class="cbm-form-input" maxlength="64" placeholder="mis. A320, B737, ATR72">
                @error('aircraftType') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(9rem,1fr));gap:.85rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="tc-ata">ATA</label>
                <input id="tc-ata" type="text" wire:model="ata" class="cbm-form-input" maxlength="32" placeholder="mis. 25, 38">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="tc-cat">WO Category</label>
                <input id="tc-cat" type="text" wire:model="woCategory" class="cbm-form-input" maxlength="32" placeholder="mis. OP, HT, CBMS">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="tc-op">Operator</label>
                <input id="tc-op" type="text" wire:model="operator" class="cbm-form-input" maxlength="32" placeholder="mis. JT, ID, IU">
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="tc-mh">Man Hours</label>
                <input id="tc-mh" type="number" step="0.01" wire:model="manHour" class="cbm-form-input" placeholder="0.00">
            </div>
        </div>

        <div class="cbm-form-group">
            <label class="cbm-form-label" for="tc-desc">Task Card Description</label>
            <textarea id="tc-desc" wire:model="taskCardDescription" rows="3" class="cbm-form-input" placeholder="Deskripsi resmi Task Card..."></textarea>
        </div>

        <div class="cbm-form-group">
            <label class="cbm-form-label" for="tc-wodesc">WO Description (Referensi Awal)</label>
            <textarea id="tc-wodesc" wire:model="woDescription" rows="2" class="cbm-form-input" placeholder="Deskripsi dari WO..."></textarea>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(14rem,1fr));gap:.85rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="tc-mat">Materials</label>
                <textarea id="tc-mat" wire:model="materials" rows="2" class="cbm-form-input"></textarea>
            </div>
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="tc-tools">Tools</label>
                <textarea id="tc-tools" wire:model="tools" rows="2" class="cbm-form-input"></textarea>
            </div>
        </div>

        <div class="cbm-form-group">
            <label class="cbm-form-label" for="tc-notes">Catatan Dokumen</label>
            <textarea id="tc-notes" wire:model="notes" rows="2" class="cbm-form-input" placeholder="Catatan tambahan / revisi..."></textarea>
        </div>

        <div class="cbm-form-group" style="margin-bottom:0;">
            <label class="cbm-form-label">Lampiran File Task Card (Opsional PDF/Office)</label>
            @if($existingFileName)
                <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;margin-bottom:.5rem;padding:.5rem .75rem;border:1px solid var(--cbm-card-border);border-radius:.5rem;">
                    <span style="font-size:.8125rem;color:var(--cbm-text);">File saat ini: <strong>{{ $existingFileName }}</strong></span>
                    <label style="display:inline-flex;align-items:center;gap:.35rem;font-size:.78rem;color:#ef4444;cursor:pointer;">
                        <input type="checkbox" wire:model="removeExistingFile"> Hapus file
                    </label>
                </div>
            @endif
            <div class="cbm-upload-zone">
                <input type="file" wire:model="file" accept=".{{ implode(',.', \App\Models\Document::ALLOWED_EXTENSIONS) }}">
                <div class="cbm-upload-title">{{ $file ? $file->getClientOriginalName() : 'Klik untuk pilih file (opsional)' }}</div>
                <div class="cbm-upload-sub">{{ $allowed }} &middot; maks. {{ $maxMb }} MB</div>
                <div wire:loading wire:target="file" style="margin-top:.5rem;font-size:.8125rem;color:var(--cbm-text-muted);">Mengunggah file...</div>
            </div>
            @error('file') <span class="mod-field-error">{{ $message }}</span> @enderror
        </div>
    </x-master.modal>

    {{-- Detail & WO History Modal --}}
    @if($isDetailModalOpen && $detailCard)
        <div class="cbm-modal-overlay" x-data x-on:keydown.escape.window="$wire.closeDetail()" wire:click.self="closeDetail" style="display:flex;">
            <div class="cbm-modal-panel" style="max-width:48rem;" @click.stop role="dialog" aria-modal="true">
                <div class="cbm-modal-header">
                    <div>
                        <h3 class="cbm-modal-title" style="margin:0;">{{ $detailCard->task_card }}</h3>
                        <div class="cbm-modal-subtitle">Tipe Pesawat: {{ $detailCard->aircraftTypeLabel() }} &middot; ATA {{ $detailCard->ata ?: '-' }}</div>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeDetail" aria-label="Tutup">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="cbm-modal-body" style="display:flex;flex-direction:column;gap:1rem;">
                    <div>
                        <div class="cbm-form-label">Task Card Description</div>
                        <div style="font-size:.85rem;white-space:pre-line;color:var(--cbm-text);">{{ $detailCard->task_card_description ?: '-' }}</div>
                    </div>
                    @if($detailCard->wo_description && $detailCard->wo_description !== $detailCard->task_card_description)
                        <div>
                            <div class="cbm-form-label">WO Description Awal</div>
                            <div style="font-size:.85rem;white-space:pre-line;color:var(--cbm-text-muted);">{{ $detailCard->wo_description }}</div>
                        </div>
                    @endif
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(12rem,1fr));gap:.75rem;">
                        <div>
                            <div class="cbm-form-label">Materials</div>
                            <div style="font-size:.8rem;white-space:pre-line;color:var(--cbm-text);">{{ $detailCard->materials ?: '-' }}</div>
                        </div>
                        <div>
                            <div class="cbm-form-label">Tools</div>
                            <div style="font-size:.8rem;white-space:pre-line;color:var(--cbm-text);">{{ $detailCard->tools ?: '-' }}</div>
                        </div>
                    </div>

                    <div>
                        <div class="cbm-form-label">Riwayat WO dengan Task Card &amp; Tipe Ini (Maks. 15 Terbaru)</div>
                        <div class="mod-table-wrap" style="max-height:15rem;">
                            <table class="mod-table">
                                <thead>
                                    <tr>
                                        <th>TANGGAL</th>
                                        <th>NO WO</th>
                                        <th>A/C REG</th>
                                        <th>TYPE</th>
                                        <th>STA</th>
                                        <th>STATUS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($detailWos as $w)
                                        <tr>
                                            <td>{{ $w->date ? $w->date->format('Y-m-d') : '-' }}</td>
                                            <td>{{ $w->wo_number ?: '-' }}</td>
                                            <td>{{ $w->aircraft_registration ?: '-' }}</td>
                                            <td>{{ $w->type ?: '-' }}</td>
                                            <td>{{ $w->act_station ?: ($w->plan_station ?: '-') }}</td>
                                            <td>{{ $w->status ?: '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" style="text-align:center;color:var(--cbm-text-muted);">Belum ada WO terkait di tabel WO Logs.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="cbm-modal-footer">
                    @if($detailCard->fileExists())
                        <a href="{{ route('documents.task-cards.download', $detailCard) }}" class="mod-btn-primary" style="text-decoration:none;">Unduh File</a>
                    @endif
                    <button type="button" wire:click="closeDetail" class="mod-btn-outline">Tutup</button>
                </div>
            </div>
        </div>
    @endif
</div>
