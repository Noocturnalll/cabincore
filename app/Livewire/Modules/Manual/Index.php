<?php

namespace App\Livewire\Modules\Manual;

use App\Helpers\RoleHelper;
use App\Models\AuditLog;
use App\Models\ManualDocument;
use App\Models\ManualReference;
use App\Services\Auth\RbacTierService;
use App\Services\Manual\ManualPdfIndexerService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Technical Manual Reference Hub:
 *  1. AMM / IPC / CMM PDF Document Library & Page-Level Full-Text Query (private storage + FTS5).
 *  2. Legacy searchable Google Sheet / Google Drive index (ManualReference).
 */
class Index extends Component
{
    use WithFileUploads, WithPagination;

    // ─── PDF Library & Full-Text Query State ─────────────────────────────────
    #[Url(as: 'q')]
    public string $pdfQuery = '';

    #[Url(as: 'type')]
    public string $docTypeFilter = '';

    #[Url(as: 'ac')]
    public string $aircraftTypeFilter = '';

    #[Url(as: 'ata')]
    public string $ataFilter = '';

    // Upload PDF Modal Form
    public bool $isUploadModalOpen = false;

    public string $uploadDocType = 'AMM';

    public string $uploadTitle = '';

    public string $uploadAircraftType = 'B737-800 / 900ER';

    public string $uploadAtaChapter = '';

    public string $uploadDocumentNo = '';

    public string $uploadRevisionNo = '';

    public $uploadFile = null;

    // ─── Legacy Sheet / Google Drive Index State ─────────────────────────────
    #[Url]
    public string $tab = '';

    #[Url]
    public string $search = '';

    // ─── Unified Inline Preview Modal (Local PDF #page=N or Google Drive) ────
    public ?string $previewUrl = null;

    public ?string $previewTitle = null;

    public ?string $previewSubtitle = null;

    public function canManagePdfs(): bool
    {
        $user = auth()->user();
        if (! $user || RbacTierService::isViewOnly($user)) {
            return false;
        }

        return $user->hasAnyRole(array_merge([
            RoleHelper::SUPER_ADMIN,
            RoleHelper::MANAGER,
            RoleHelper::DEPUTY,
            RoleHelper::PEMBINA,
            RoleHelper::COD,
            RoleHelper::ADMIN_CGK,
            RoleHelper::PIC_CABIN,
            RoleHelper::PIC_PAINTING,
            RoleHelper::PIC_AIC,
            RoleHelper::PIC_SUPPORTING,
            RoleHelper::PIC_FINISHING,
            RoleHelper::PIC_CBM_PRODUCTION,
            RoleHelper::PIC_CBM_DEVELOPMENT,
        ], RoleHelper::KORHUB_ROLES))
            || $user->canAny(['documents.master.view', 'menu.production', 'sources.sync']);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDocTypeFilter(): void
    {
        $this->resetPage('pdfPage');
    }

    public function updatedAircraftTypeFilter(): void
    {
        $this->resetPage('pdfPage');
    }

    public function updatedAtaFilter(): void
    {
        $this->resetPage('pdfPage');
    }

    public function clearPdfFilters(): void
    {
        $this->reset(['pdfQuery', 'docTypeFilter', 'aircraftTypeFilter', 'ataFilter']);
        $this->resetPage('pdfPage');
    }

    public function openUploadModal(): void
    {
        abort_unless($this->canManagePdfs(), 403, 'Anda tidak memiliki izin mengunggah dokumen PDF manual.');
        $this->resetUploadForm();
        $this->isUploadModalOpen = true;
    }

    public function closeUploadModal(): void
    {
        $this->isUploadModalOpen = false;
        $this->resetUploadForm();
    }

    public function uploadPdf(ManualPdfIndexerService $indexer): void
    {
        RbacTierService::authorizeWrite();
        abort_unless($this->canManagePdfs(), 403, 'Anda tidak memiliki izin mengunggah dokumen PDF manual.');

        $this->validate([
            'uploadDocType' => ['required', Rule::in(array_keys(ManualDocument::docTypes()))],
            'uploadTitle' => ['required', 'string', 'max:255'],
            'uploadAircraftType' => ['required', Rule::in(ManualDocument::aircraftTypes())],
            'uploadAtaChapter' => ['nullable', 'string', 'max:40'],
            'uploadDocumentNo' => ['nullable', 'string', 'max:100'],
            'uploadRevisionNo' => ['nullable', 'string', 'max:50'],
            'uploadFile' => ['required', 'file', 'extensions:pdf', 'mimes:pdf', 'max:'.ManualDocument::MAX_KB],
        ], [
            'uploadFile.required' => 'File PDF AMM / IPC / CMM wajib dipilih.',
            'uploadFile.extensions' => 'Hanya file berformat PDF yang diperbolehkan.',
            'uploadFile.mimes' => 'Konten file harus merupakan dokumen PDF yang valid.',
            'uploadFile.max' => 'Ukuran maksimal file PDF adalah '.(ManualDocument::MAX_KB / 1024).' MB.',
        ]);

        // Store privately outside public webroot
        $storedPath = $this->uploadFile->store('manuals', 'local');
        $absolutePath = Storage::disk('local')->path($storedPath);

        if (! $indexer->isValidPdfFile($absolutePath)) {
            Storage::disk('local')->delete($storedPath);
            $this->addError('uploadFile', 'File ditolak: signature biner bukan PDF yang valid.');

            return;
        }

        $document = ManualDocument::create([
            'doc_type' => $this->uploadDocType,
            'title' => trim($this->uploadTitle),
            'aircraft_type' => $this->uploadAircraftType,
            'ata_chapter' => trim($this->uploadAtaChapter) !== '' ? strtoupper(trim($this->uploadAtaChapter)) : null,
            'document_no' => trim($this->uploadDocumentNo) !== '' ? strtoupper(trim($this->uploadDocumentNo)) : null,
            'revision_no' => trim($this->uploadRevisionNo) !== '' ? trim($this->uploadRevisionNo) : null,
            'file_path' => $storedPath,
            'original_filename' => basename((string) $this->uploadFile->getClientOriginalName()),
            'file_size' => (int) $this->uploadFile->getSize(),
            'status' => 'indexed',
            'uploaded_by' => auth()->id(),
        ]);

        $document = $indexer->indexDocument($document);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Upload PDF Manual',
            'description' => "[{$document->doc_type}] {$document->title} ({$document->indexed_pages}/{$document->page_count} hal terindeks)",
            'ip_address' => request()->ip(),
        ]);

        $this->closeUploadModal();
        $this->dispatch('notify', [
            'icon' => $document->status === 'indexed' ? 'success' : 'warning',
            'message' => $document->index_notes ?: 'Dokumen PDF berhasil diunggah dan diindeks.',
        ]);
    }

    public function reindexPdf(int $documentId, ManualPdfIndexerService $indexer): void
    {
        RbacTierService::authorizeWrite();
        abort_unless($this->canManagePdfs(), 403);

        $document = ManualDocument::findOrFail($documentId);
        $document = $indexer->indexDocument($document);

        $this->dispatch('notify', [
            'icon' => $document->status === 'indexed' ? 'success' : 'warning',
            'message' => $document->index_notes ?: 'Indeks PDF diperbarui.',
        ]);
    }

    public function deletePdf(int $documentId, ManualPdfIndexerService $indexer): void
    {
        RbacTierService::authorizeWrite();
        abort_unless($this->canManagePdfs(), 403);

        $document = ManualDocument::findOrFail($documentId);
        $title = "[{$document->doc_type}] {$document->title}";
        $indexer->deleteDocument($document);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Hapus PDF Manual',
            'description' => $title,
            'ip_address' => request()->ip(),
        ]);

        $this->dispatch('notify', ['icon' => 'success', 'message' => "Dokumen {$title} berhasil dihapus."]);
    }

    public function previewPdf(int $documentId, int $page = 1): void
    {
        $document = ManualDocument::findOrFail($documentId);
        abort_unless($document->fileExists(), 404);

        $safePage = max(1, $page);
        $this->previewUrl = route('manual.pdfs.view', $document).'#page='.$safePage;
        $this->previewTitle = "[{$document->doc_type}] {$document->title}";
        $this->previewSubtitle = trim(implode(' · ', array_filter([
            $document->aircraft_type,
            $document->ata_chapter ? 'ATA '.$document->ata_chapter : null,
            $document->revision_no ? 'Rev '.$document->revision_no : null,
            "Halaman {$safePage}",
        ])));
    }

    public function pick(string $tab): void
    {
        $this->tab = $tab;
        $this->search = '';
        $this->resetPage();
    }

    public function preview(string $url, string $title = ''): void
    {
        $embed = ManualReference::previewUrl($url);
        if ($embed) {
            $this->previewUrl = $embed;
            $this->previewTitle = $title;
            $this->previewSubtitle = 'Dimuat langsung dari Google Drive';
        }
    }

    public function closePreview(): void
    {
        $this->previewUrl = null;
        $this->previewTitle = null;
        $this->previewSubtitle = null;
    }

    private function resetUploadForm(): void
    {
        $this->uploadDocType = 'AMM';
        $this->uploadTitle = '';
        $this->uploadAircraftType = 'B737-800 / 900ER';
        $this->uploadAtaChapter = '';
        $this->uploadDocumentNo = '';
        $this->uploadRevisionNo = '';
        $this->uploadFile = null;
        $this->resetValidation();
    }

    public function render(ManualPdfIndexerService $indexer)
    {
        // 1. PDF Library & Full-Text Query
        $trimmedPdfQuery = trim($this->pdfQuery);
        $pdfSearchResults = $trimmedPdfQuery !== ''
            ? $indexer->search($trimmedPdfQuery, $this->docTypeFilter, $this->aircraftTypeFilter, $this->ataFilter, 40)
            : ['hits' => [], 'total' => 0];

        $pdfDocuments = ManualDocument::query()
            ->with('uploader:id,name')
            ->when($this->docTypeFilter !== '', fn ($q) => $q->where('doc_type', $this->docTypeFilter))
            ->when($this->aircraftTypeFilter !== '', fn ($q) => $q->where('aircraft_type', $this->aircraftTypeFilter))
            ->when($this->ataFilter !== '', fn ($q) => $q->where('ata_chapter', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim($this->ataFilter)).'%'))
            ->orderByDesc('created_at')
            ->scrollPaginate(50, ['*'], 'pdfPage');

        $pdfStats = [
            'total_docs' => ManualDocument::count(),
            'total_pages' => (int) ManualDocument::sum('indexed_pages'),
            'by_type' => ManualDocument::query()
                ->selectRaw('doc_type, COUNT(*) as n')
                ->groupBy('doc_type')
                ->pluck('n', 'doc_type')
                ->all(),
        ];

        // 2. Legacy Google Sheet / Drive Index
        $tabs = ManualReference::query()->select('tab')->selectRaw('COUNT(*) as n')->groupBy('tab')->orderBy('tab')->pluck('n', 'tab');
        $tab = $tabs->has($this->tab) ? $this->tab : (string) $tabs->keys()->first();

        $query = ManualReference::where('tab', $tab)->orderBy('row_no');
        foreach (preg_split('/\s+/', mb_strtolower(trim($this->search)), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $query->where('search', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $word).'%');
        }

        $rows = $query->scrollPaginate(50);
        $headers = array_keys($rows->first()?->cells ?? ManualReference::where('tab', $tab)->orderBy('row_no')->value('cells') ?? []);

        return view('livewire.modules.manual.index', [
            'pdfStats' => $pdfStats,
            'pdfDocuments' => $pdfDocuments,
            'pdfSearchResults' => $pdfSearchResults,
            'canManagePdfs' => $this->canManagePdfs(),
            'docTypes' => ManualDocument::docTypes(),
            'aircraftTypes' => ManualDocument::aircraftTypes(),
            'tabs' => $tabs,
            'activeTab' => $tab,
            'rows' => $rows,
            'headers' => $headers,
            'syncedAt' => ManualReference::max('synced_at'),
        ])->layout('components.layouts.app', ['title' => 'Referensi Manual — AMM / IPC / CMM Query']);
    }
}
