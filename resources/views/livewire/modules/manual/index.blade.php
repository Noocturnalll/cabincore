<div>
    <x-master.page-header title="Manual Reference AMM IPC CMM" subtitle="Cari isi dokumen PDF AMM, IPC, dan CMM halaman demi halaman serta indeks referensi Google Drive." accent="blue" eyebrow="Supporting">
        @if($canManagePdfs)
            <x-slot name="actions">
                <button type="button" wire:click="openUploadModal" class="mod-btn mod-btn-primary" style="display:inline-flex;align-items:center;gap:.45rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path d="M9.25 13.25a.75.75 0 001.5 0V4.636l2.955 3.129a.75.75 0 001.09-1.03l-4.25-4.5a.75.75 0 00-1.09 0l-4.25 4.5a.75.75 0 101.09 1.03L9.25 4.636v8.614z"/><path d="M3.5 12.75a.75.75 0 00-1.5 0v2.5A2.75 2.75 0 004.75 18h10.5A2.75 2.75 0 0018 15.25v-2.5a.75.75 0 00-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5z"/></svg>
                    Upload PDF AMM / IPC / CMM
                </button>
            </x-slot>
        @endif
    </x-master.page-header>

    {{-- ═══ SECTION 1: PDF FULL-TEXT QUERY & LIBRARY (AMM / IPC / CMM) ═══ --}}
    <div class="mod-card mod-card-accent-blue" style="margin-bottom:1.25rem;">
        <div style="padding:1.1rem 1.25rem; border-bottom:1px solid var(--cbm-card-border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.75rem;">
            <div>
                <div style="font-size:.95rem; font-weight:700; color:var(--cbm-text);">
                    Pencarian Dokumen PDF AMM IPC CMM
                </div>
                <div class="mod-subtitle" style="margin-top:.15rem;">
                    Ketik Part Number, ATA Chapter, komponen, atau prosedur untuk mencari langsung ke isi halaman PDF.
                </div>
            </div>
            <div style="display:flex; flex-wrap:wrap; gap:.4rem; align-items:center;">
                <span style="padding:.22rem .6rem; border-radius:999px; font-size:.72rem; font-weight:700; background:var(--cbm-status-info-bg); color:var(--cbm-status-info-text); border:1px solid rgba(59,130,246,.28);">
                    {{ number_format($pdfStats['total_docs']) }} Dokumen PDF
                </span>
                <span style="padding:.22rem .6rem; border-radius:999px; font-size:.72rem; font-weight:700; background:var(--cbm-status-success-bg); color:var(--cbm-status-success-text); border:1px solid rgba(16,185,129,.28);">
                    {{ number_format($pdfStats['total_pages']) }} Halaman Terindeks
                </span>
                @foreach(['AMM', 'IPC', 'CMM'] as $tCode)
                    @if(($pdfStats['by_type'][$tCode] ?? 0) > 0)
                        <span style="padding:.22rem .55rem; border-radius:999px; font-size:.7rem; font-weight:700; background:var(--cbm-bg-subtle); color:var(--cbm-text-muted); border:1px solid var(--cbm-card-border);">
                            {{ $tCode }}: {{ $pdfStats['by_type'][$tCode] }}
                        </span>
                    @endif
                @endforeach
            </div>
        </div>

        {{-- Search & Filter Bar --}}
        <div style="padding:1rem 1.25rem; display:grid; grid-template-columns: minmax(220px, 2fr) repeat(3, minmax(130px, 1fr)) auto; gap:.65rem; align-items:center; border-bottom:1px solid var(--cbm-divider);">
            <input type="search" wire:model.live.debounce.350ms="pdfQuery" class="cbm-form-input" placeholder="Query isi PDF: P/N, ATA 25-21, roller blind, tray table, torque ...">

            <select wire:model.live="docTypeFilter" class="cbm-form-input" aria-label="Filter tipe dokumen">
                <option value="">Semua Tipe — AMM/IPC/CMM</option>
                @foreach($docTypes as $code => $label)
                    <option value="{{ $code }}">{{ $code }}</option>
                @endforeach
            </select>

            <select wire:model.live="aircraftTypeFilter" class="cbm-form-input" aria-label="Filter tipe pesawat">
                <option value="">Semua Tipe Pesawat</option>
                @foreach($aircraftTypes as $acType)
                    <option value="{{ $acType }}">{{ $acType }}</option>
                @endforeach
            </select>

            <input type="text" wire:model.live.debounce.350ms="ataFilter" class="cbm-form-input" placeholder="ATA (mis. 25-20)">

            @if($pdfQuery !== '' || $docTypeFilter !== '' || $aircraftTypeFilter !== '' || $ataFilter !== '')
                <button type="button" wire:click="clearPdfFilters" class="mod-action-btn" style="white-space:nowrap;">Reset</button>
            @endif
        </div>

        {{-- Instant Full-Text Search Results per Page --}}
        @if(trim($pdfQuery) !== '')
            <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--cbm-card-border); background:var(--cbm-bg-subtle);">
                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:.75rem; flex-wrap:wrap; gap:.5rem;">
                    <div style="font-size:.82rem; font-weight:700; color:var(--cbm-text);">
                        Hasil Query untuk &ldquo;{{ trim($pdfQuery) }}&rdquo;
                        <span style="color:#2563eb; margin-left:.35rem;">({{ $pdfSearchResults['total'] }} kecocokan halaman)</span>
                    </div>
                </div>

                @forelse($pdfSearchResults['hits'] as $hit)
                    <div wire:key="pdf-hit-{{ $hit['document_id'] }}-{{ $hit['page_number'] }}" style="padding:.8rem .95rem; border-radius:.65rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); margin-bottom:.6rem;">
                        <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:.75rem; flex-wrap:wrap;">
                            <div style="min-width:0; flex:1;">
                                <div style="display:flex; align-items:center; gap:.4rem; flex-wrap:wrap; margin-bottom:.3rem;">
                                    <span style="padding:.12rem .45rem; border-radius:.35rem; font-size:.68rem; font-weight:800; background:rgba(37,99,235,.14); color:#2563eb;">
                                        {{ $hit['doc_type'] }}
                                    </span>
                                    <span style="padding:.12rem .45rem; border-radius:.35rem; font-size:.68rem; font-weight:700; background:var(--cbm-bg-subtle); color:var(--cbm-text); border:1px solid var(--cbm-card-border);">
                                        {{ $hit['aircraft_type'] }}
                                    </span>
                                    @if($hit['ata_chapter'])
                                        <span style="padding:.12rem .45rem; border-radius:.35rem; font-size:.68rem; font-weight:700; background:rgba(16,185,129,.12); color:#059669;">
                                            ATA {{ $hit['ata_chapter'] }}
                                        </span>
                                    @endif
                                    <span style="padding:.12rem .45rem; border-radius:.35rem; font-size:.68rem; font-weight:800; background:rgba(245,158,11,.15); color:#b45309;">
                                        Hal. {{ $hit['page_number'] }}@if($hit['page_count'] > 0) / {{ $hit['page_count'] }}@endif
                                    </span>
                                    @if($hit['revision_no'])
                                        <span style="font-size:.68rem; color:var(--cbm-text-muted);">Rev {{ $hit['revision_no'] }}</span>
                                    @endif
                                </div>
                                <div style="font-size:.86rem; font-weight:700; color:var(--cbm-text); margin-bottom:.3rem;">
                                    {{ $hit['title'] }}
                                    @if($hit['document_no'])
                                        <span style="font-weight:500; font-size:.76rem; color:var(--cbm-text-muted);">({{ $hit['document_no'] }})</span>
                                    @endif
                                </div>
                                @if(! empty($hit['snippet_segments']))
                                    <div style="font-size:.78rem; line-height:1.55; color:var(--cbm-text-muted);">
                                        @foreach($hit['snippet_segments'] as $seg)
                                            @if($seg['match'])
                                                <mark style="background:rgba(250,204,21,.45); color:var(--cbm-text); padding:0 .18rem; border-radius:.2rem; font-weight:700;">{{ $seg['text'] }}</mark>
                                            @else
                                                <span>{{ $seg['text'] }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div style="display:flex; gap:.4rem; flex-shrink:0;">
                                <button type="button" wire:click="previewPdf({{ $hit['document_id'] }}, {{ $hit['page_number'] }})" class="mod-action-btn" style="background:#2563eb; color:#fff; border-color:#2563eb;">
                                    Buka Hal. {{ $hit['page_number'] }}
                                </button>
                                <a href="{{ route('manual.pdfs.download', $hit['document_id']) }}" class="mod-action-btn">Unduh</a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div style="padding:1.25rem; text-align:center; font-size:.82rem; color:var(--cbm-text-muted);">
                        Tidak ditemukan teks yang cocok pada dokumen PDF AMM / IPC / CMM yang terunggah.
                    </div>
                @endforelse
            </div>
        @endif

        {{-- Indexed PDF Document Library Table --}}
        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th style="width:76px;">Tipe</th>
                        <th>Judul &amp; Nomor Dokumen</th>
                        <th>Pesawat</th>
                        <th>ATA</th>
                        <th>Revisi</th>
                        <th>Halaman / Status Indeks</th>
                        <th>Ukuran</th>
                        <th style="text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pdfDocuments as $doc)
                        <tr wire:key="pdf-doc-{{ $doc->id }}">
                            <td>
                                <span style="display:inline-block; padding:.15rem .5rem; border-radius:.35rem; font-size:.7rem; font-weight:800; background:rgba(37,99,235,.12); color:#2563eb;">
                                    {{ $doc->doc_type }}
                                </span>
                            </td>
                            <td>
                                <div style="font-weight:700; color:var(--cbm-text);">{{ $doc->title }}</div>
                                <div style="font-size:.72rem; color:var(--cbm-text-muted);">
                                    {{ $doc->document_no ? $doc->document_no.' · ' : '' }}{{ $doc->original_filename }}
                                </div>
                            </td>
                            <td>{{ $doc->aircraft_type }}</td>
                            <td style="font-weight:700;">{{ $doc->ata_chapter ?: '—' }}</td>
                            <td>{{ $doc->revision_no ?: '—' }}</td>
                            <td>
                                @if($doc->status === 'indexed')
                                    <span style="display:inline-flex; align-items:center; gap:.25rem; padding:.15rem .5rem; border-radius:999px; font-size:.7rem; font-weight:700; background:rgba(16,185,129,.12); color:#059669;">
                                        {{ $doc->indexed_pages }}/{{ $doc->page_count }} hal. terindeks
                                    </span>
                                @elseif($doc->status === 'empty_text')
                                    <span style="display:inline-flex; align-items:center; gap:.25rem; padding:.15rem .5rem; border-radius:999px; font-size:.7rem; font-weight:700; background:rgba(245,158,11,.15); color:#b45309;" title="{{ $doc->index_notes }}">
                                        {{ $doc->page_count }} hal. (Scan/Gambar)
                                    </span>
                                @else
                                    <span style="display:inline-flex; align-items:center; gap:.25rem; padding:.15rem .5rem; border-radius:999px; font-size:.7rem; font-weight:700; background:rgba(239,68,68,.12); color:#dc2626;" title="{{ $doc->index_notes }}">
                                        Gagal Indeks
                                    </span>
                                @endif
                            </td>
                            <td style="white-space:nowrap; font-size:.76rem; color:var(--cbm-text-muted);">{{ $doc->formattedSize() }}</td>
                            <td style="text-align:right; white-space:nowrap;">
                                <button type="button" wire:click="previewPdf({{ $doc->id }}, 1)" class="mod-action-btn">Buka PDF</button>
                                <a href="{{ route('manual.pdfs.download', $doc->id) }}" class="mod-action-btn">Unduh</a>
                                @if($canManagePdfs)
                                    <button type="button" wire:click="reindexPdf({{ $doc->id }})" class="mod-action-btn" title="Ekstrak ulang teks PDF">Re-index</button>
                                    <button type="button" wire:click="deletePdf({{ $doc->id }})" wire:confirm="Hapus dokumen PDF {{ $doc->title }} dan indeks pencariannya?" class="mod-action-btn" style="color:#dc2626;">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="mod-empty">
                                    <div class="mod-empty-title">Belum ada dokumen PDF AMM / IPC / CMM diunggah</div>
                                    <div class="mod-subtitle" style="margin-top:.25rem;">
                                        Unggah dokumen PDF resmi AMM, IPC, atau CMM agar seluruh isi halamannya dapat di-query langsung oleh tim teknis.
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($pdfDocuments->hasPages())
            <div class="mod-pagination">{{ $pdfDocuments->links('pagination::tailwind') }}</div>
        @endif
    </div>

    {{-- ═══ SECTION 2: LEGACY GOOGLE SHEET / GOOGLE DRIVE INDEX ═══ --}}
    <div class="mod-card">
        <div style="padding:.85rem 1.25rem; border-bottom:1px solid var(--cbm-card-border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.5rem;">
            <div style="font-size:.88rem; font-weight:700; color:var(--cbm-text);">Indeks Referensi Sheet / Google Drive</div>
            @if($syncedAt)<span class="mod-subtitle">Diperbarui {{ \Carbon\Carbon::parse($syncedAt)->diffForHumans() }}</span>@endif
        </div>

        <div class="cbm-tabs" style="flex-wrap:wrap;">
            @forelse($tabs as $name => $count)
                <button type="button" wire:click="pick(@js($name))" class="cbm-tab {{ $activeTab === $name ? 'active' : '' }}">
                    {{ $name }} <span class="cbm-tab-count">{{ $count }}</span>
                </button>
            @empty
                <span class="mod-subtitle" style="padding:.75rem 1rem;">Belum ada data. Sinkronkan sumber "Referensi Manual" di halaman Sumber Data.</span>
            @endforelse
        </div>

        <div style="padding:.9rem 1.25rem; display:flex; gap:.75rem; align-items:center; flex-wrap:wrap;">
            <input type="search" wire:model.live.debounce.300ms="search" class="cbm-form-input" style="max-width:26rem;" placeholder="Cari ATA, part number, registrasi, vendor ...">
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr wire:key="mr-{{ $row->id }}">
                            @foreach($headers as $h)
                                @php($link = $row->links[$h] ?? null)
                                <td>
                                    @if($link)
                                        <a href="{{ $link[1] }}" target="_blank" rel="noopener noreferrer" class="mod-action-btn">{{ $link[0] ?: 'Buka' }} ↗</a>
                                        @if(\App\Models\ManualReference::previewUrl($link[1]))
                                            <button type="button" wire:click="preview(@js($link[1]), @js($link[0]))" class="mod-action-btn" title="Pratinjau di halaman ini">Lihat</button>
                                        @endif
                                    @else
                                        <span style="white-space:pre-line;">{{ $row->cells[$h] ?? '' }}</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ max(1, count($headers)) }}"><div class="mod-empty"><div class="mod-empty-title">{{ $search ? 'Tidak ada yang cocok' : 'Tab ini belum berisi data' }}</div></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($rows->hasPages())<div class="mod-pagination">{{ $rows->links('pagination::tailwind') }}</div>@endif
    </div>

    {{-- ═══ MODAL: UPLOAD PDF AMM / IPC / CMM ═══ --}}
    @if($isUploadModalOpen)
        <div class="cbm-modal-overlay" style="display:flex;" x-data x-on:keydown.escape.window="$wire.closeUploadModal()" wire:click.self="closeUploadModal">
            <div class="cbm-modal-panel" style="width:min(620px, 95vw);" @click.stop>
                <div class="cbm-modal-header">
                    <div>
                        <div class="cbm-modal-title">Upload PDF AMM / IPC / CMM</div>
                        <div class="cbm-modal-subtitle">Teks tiap halaman otomatis diekstrak ke indeks query pencarian.</div>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closeUploadModal" aria-label="Tutup">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form wire:submit="uploadPdf" style="padding:1.15rem 1.25rem; display:flex; flex-direction:column; gap:.85rem;">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:.75rem;">
                        <div>
                            <label class="cbm-form-label">Tipe Dokumen *</label>
                            <select wire:model="uploadDocType" class="cbm-form-input">
                                @foreach($docTypes as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('uploadDocType')<div class="cbm-form-error">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="cbm-form-label">Tipe Pesawat *</label>
                            <select wire:model="uploadAircraftType" class="cbm-form-input">
                                @foreach($aircraftTypes as $acType)
                                    <option value="{{ $acType }}">{{ $acType }}</option>
                                @endforeach
                            </select>
                            @error('uploadAircraftType')<div class="cbm-form-error">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div>
                        <label class="cbm-form-label">Judul Dokumen *</label>
                        <input type="text" wire:model="uploadTitle" class="cbm-form-input" placeholder="Contoh: AMM ATA 25-21 Passenger Seats & Roller Blind B737NG">
                        @error('uploadTitle')<div class="cbm-form-error">{{ $message }}</div>@enderror
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:.75rem;">
                        <div>
                            <label class="cbm-form-label">ATA Chapter</label>
                            <input type="text" wire:model="uploadAtaChapter" class="cbm-form-input" placeholder="25-20">
                            @error('uploadAtaChapter')<div class="cbm-form-error">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="cbm-form-label">No. Dokumen</label>
                            <input type="text" wire:model="uploadDocumentNo" class="cbm-form-input" placeholder="CMM-25-21-04">
                            @error('uploadDocumentNo')<div class="cbm-form-error">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="cbm-form-label">Revisi</label>
                            <input type="text" wire:model="uploadRevisionNo" class="cbm-form-input" placeholder="Rev 12">
                            @error('uploadRevisionNo')<div class="cbm-form-error">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div>
                        <label class="cbm-form-label">File PDF — Maks. 50 MB *</label>
                        <input type="file" wire:model="uploadFile" accept="application/pdf,.pdf" class="cbm-form-input">
                        <div wire:loading wire:target="uploadFile" style="font-size:.75rem; color:#2563eb; margin-top:.3rem;">Mengunggah file PDF...</div>
                        @error('uploadFile')<div class="cbm-form-error">{{ $message }}</div>@enderror
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:.5rem; margin-top:.35rem; padding-top:.75rem; border-top:1px solid var(--cbm-divider);">
                        <button type="button" wire:click="closeUploadModal" class="mod-action-btn">Batal</button>
                        <button type="submit" class="mod-btn mod-btn-primary" wire:loading.attr="disabled" wire:target="uploadPdf,uploadFile">
                            <span wire:loading.remove wire:target="uploadPdf">Unggah &amp; Indeks PDF</span>
                            <span wire:loading wire:target="uploadPdf">Mengekstrak &amp; Mengindeks...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- ═══ MODAL: INLINE PDF / GOOGLE DRIVE PREVIEW ═══ --}}
    @if($previewUrl)
        <div class="cbm-modal-overlay" style="display:flex;" x-data x-on:keydown.escape.window="$wire.closePreview()" wire:click.self="closePreview">
            <div class="cbm-modal-panel" style="width:min(1140px,96vw); height:92vh; display:flex; flex-direction:column;" @click.stop>
                <div class="cbm-modal-header">
                    <div>
                        <div class="cbm-modal-title">{{ $previewTitle ?: 'Pratinjau Dokumen' }}</div>
                        <div class="cbm-modal-subtitle">{{ $previewSubtitle ?: 'Pratinjau Dokumen Manual' }}</div>
                    </div>
                    <button type="button" class="cbm-modal-close" wire:click="closePreview" aria-label="Tutup">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <iframe src="{{ $previewUrl }}" title="Pratinjau manual" style="flex:1; width:100%; border:0;" loading="lazy"></iframe>
            </div>
        </div>
    @endif
</div>
