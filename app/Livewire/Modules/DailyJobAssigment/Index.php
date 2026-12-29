<?php

namespace App\Livewire\Modules\DailyJobAssigment;

use App\Exports\DjaExport;
use App\Exports\SpecialistProjectExport;
use App\Helpers\RoleHelper;
use App\Imports\DjaImport;
use App\Livewire\Traits\WithLogTable;
use App\Models\CbmStation;
use App\Models\ClassificationMemoryEntry;
use App\Models\DailyJobAssignment;
use App\Models\DjaDescriptionFilter;
use App\Models\DjaFilterIgnore;
use App\Models\DjaSyncReview;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\SyncSetting;
use App\Models\WoLog;
use App\Notifications\SystemNotification;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Dja\ClassificationMemory;
use App\Services\Dja\DailyReportArchiver;
use App\Services\Dja\DjaDailyReportMatcher;
use App\Services\Dja\DjaIngestor;
use App\Services\Dja\DjaPersister;
use App\Services\Dja\DjaWorkbookImporter;
use App\Services\Dja\UnplannedSheetPusher;
use App\Services\GoogleSheetsSyncService;
use App\Support\ChunkUploadResolver;
use App\Support\DashboardScope;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    use WithFileUploads, WithLogTable, WithPagination;

    /** Roles that may overrule the classification rules. */
    public const REVIEW_ROLES = [RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::ADMIN_CGK, RoleHelper::COD, RoleHelper::ADMIN_COD];

    /** 'data' = daftar DJA, 'sortir' = sortir checkbox deskripsi WO & DMI, 'review' = baris yang tidak otomatis diterima, 'sync' = import & sinkronisasi */
    public $activeTab = 'data';

    /** review tab: 'review' (perlu dicek) | 'reject' (ditolak aturan) | 'decided' (sudah diputuskan manusia) */
    public $reviewFilter = 'review';

    /** sortir tab: 'wo' | 'dmi' | 'unplanned_collect' */
    public string $sortirKind = 'wo';

    /** sortir status: 'pending' | 'accepted' | 'rejected' | 'all' */
    public string $sortirStatus = 'pending';

    /** Selected review IDs in the wide checkbox description sorter */
    public array $selectedSortIds = [];

    public bool $selectAllSort = false;

    /** Selected unplanned WO/DMI IDs to collect into daily report */
    public array $selectedUnplannedCollect = [];

    public array $selectedReviews = [];

    public bool $selectAllReviews = false;

    public array $selectedDjas = [];

    public bool $selectAllDjas = false;

    public $sheetUrl = '';

    public $file;

    public string $djaChunkToken = '';

    public string $djaChunkFilename = '';

    /** @var array<int, array{token: string, filename?: string}> */
    public array $djaChunkItems = [];

    public $search = '';

    public $dateFilter = '';

    // Quick Filter Modal (WO Task Card from Sheet & DMI Description)
    public bool $isQuickFilterOpen = false;

    public string $quickFilterKind = 'wo';

    public string $quickFilterSearch = '';

    /** @var array<int, string> */
    public array $quickFilterCheckedKeys = [];

    public function updatingReviewFilter(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function updatedActiveTab(): void
    {
        $this->resetPage();
        $this->resetSelection();
    }

    public function resetSelection(): void
    {
        $this->selectedReviews = [];
        $this->selectAllReviews = false;
        $this->selectedDjas = [];
        $this->selectAllDjas = false;
        $this->selectedSortIds = [];
        $this->selectAllSort = false;
        $this->selectedUnplannedCollect = [];
    }

    public function setSortirKind(string $kind): void
    {
        $this->sortirKind = in_array($kind, ['wo', 'dmi', 'unplanned_collect'], true) ? $kind : 'wo';
        $this->selectedSortIds = [];
        $this->selectAllSort = false;
        $this->selectedUnplannedCollect = [];
        $this->resetPage();
    }

    public function setSortirStatus(string $status): void
    {
        $this->sortirStatus = in_array($status, ['pending', 'accepted', 'rejected', 'all'], true) ? $status : 'pending';
        $this->selectedSortIds = [];
        $this->selectAllSort = false;
        $this->resetPage();
    }

    public function updatedSelectAllSort($value): void
    {
        if ($value) {
            $this->selectedSortIds = $this->sortirQuery()
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->toArray();
        } else {
            $this->selectedSortIds = [];
        }
    }

    public function updatedSelectAllReviews($value): void
    {
        if ($value) {
            $this->selectedReviews = $this->reviewQuery()
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->toArray();
        } else {
            $this->selectedReviews = [];
        }
    }

    public function updatedSelectAllDjas($value): void
    {
        if ($value) {
            $this->selectedDjas = $this->dataQuery()
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->toArray();
        } else {
            $this->selectedDjas = [];
        }
    }

    public function canReview(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if (ModulePermissionService::hasGranularMatrix($user)) {
            return ModulePermissionService::canManage($user, 'dja');
        }

        return $user->hasAnyRole(self::REVIEW_ROLES) && ModulePermissionService::canManage($user, 'dja');
    }

    public function import(DjaWorkbookImporter $importer): void
    {
        RbacTierService::authorizeWrite();

        if ($this->djaChunkItems !== []) {
            $totalFiles = count($this->djaChunkItems);
            $successFiles = 0;
            $failedFiles = 0;
            $totalSheets = 0;
            $totalStored = 0;
            $totalCreated = 0;
            $totalUpdated = 0;
            $totalMatched = 0;
            $totalReview = 0;
            $totalRejected = 0;
            $totalRonStations = 0;
            $totalUnplanned = 0;

            foreach ($this->djaChunkItems as $item) {
                $token = (string) ($item['token'] ?? '');
                $filename = (string) ($item['filename'] ?? '');
                $res = $this->importSingleChunk($token, $filename, $importer);

                if (! empty($res['ok'])) {
                    $successFiles++;
                    $totalSheets += (int) ($res['sheets'] ?? 0);
                    $totalStored += (int) ($res['stored'] ?? 0);
                    $totalCreated += (int) ($res['created'] ?? 0);
                    $totalUpdated += (int) ($res['updated'] ?? 0);
                    $totalMatched += (int) ($res['matched_total'] ?? 0);
                    $totalReview += (int) ($res['review'] ?? 0);
                    $totalRejected += (int) ($res['rejected'] ?? 0);
                    $totalRonStations += (int) ($res['ron_stations'] ?? 0);
                    $totalUnplanned += (int) ($res['unplanned_created'] ?? 0) + (int) ($res['unplanned_updated'] ?? 0);
                } else {
                    $failedFiles++;
                }
            }

            $this->finishBatchImport(
                $totalFiles,
                $successFiles,
                $failedFiles,
                $totalSheets,
                $totalStored,
                $totalCreated,
                $totalUpdated,
                $totalMatched,
                $totalReview,
                $totalRejected,
                $totalRonStations,
                $totalUnplanned,
            );

            return;
        }

        $resolved = null;

        try {
            @ini_set('memory_limit', '1024M');
            @set_time_limit(300);

            if ($this->djaChunkToken !== '') {
                $chunkResolved = ChunkUploadResolver::resolveForUser($this->djaChunkToken, (int) auth()->id());
                if ($chunkResolved === null) {
                    $this->notifyUser('error', 'File unggahan sementara tidak ditemukan atau sudah kedaluwarsa. Silakan pilih ulang workbook Excel DJA.');

                    return;
                }
                $resolved = $chunkResolved;
                $originalName = $this->djaChunkFilename !== '' ? $this->djaChunkFilename : basename($resolved['path']);
                $ext = $chunkResolved['extension'];
            } else {
                $this->validate([
                    'file' => 'required|file|extensions:xlsx,xls,xlsm,csv|max:51200',
                ], [], ['file' => 'file Excel DJA']);

                $resolved = $this->resolveUploadedFilePath($this->file);
                $originalName = method_exists($this->file, 'getClientOriginalName')
                    ? (string) $this->file->getClientOriginalName()
                    : basename($resolved['path']);
                $ext = method_exists($this->file, 'getClientOriginalExtension')
                    ? (string) $this->file->getClientOriginalExtension()
                    : pathinfo($resolved['path'], PATHINFO_EXTENSION);
            }

            $s = $importer->import($resolved['path'], $originalName, $ext);
            $stored = $s['created'] + $s['updated'] + $s['unchanged'];
            $unplannedCreated = (int) ($s['unplanned_created'] ?? 0);
            $unplannedUpdated = (int) ($s['unplanned_updated'] ?? 0);
            $unplannedImported = $unplannedCreated + $unplannedUpdated;
            $sheetCount = count($s['sheets_imported']);

            if ($stored === 0 && $s['review'] === 0 && $s['ron_stations'] === 0 && $unplannedImported === 0) {
                $this->notifyUser('error', 'Tidak ada data DJA yang terbaca dari sheet Excel. Pastikan sheet memiliki kolom AC REG serta WO, DMI NO, NSRDI, atau TASK ID.');

                return;
            }

            $message = "Import all sheets selesai dari {$sheetCount} sheet: {$stored} task masuk DJA, baru {$s['created']}, diperbarui {$s['updated']}";
            if ($unplannedImported > 0) {
                $message .= ", {$unplannedImported} unplanned ({$unplannedCreated} baru, {$unplannedUpdated} diperbarui)";
            }
            if ($s['matched_total'] > 0) {
                $message .= ", {$s['matched_total']} dokumen Daily Report cocok menjadi Planned";
            }
            $message .= ", {$s['remaining_unplanned']} dokumen tetap Unplanned";
            if ($s['review'] + $s['rejected'] > 0) {
                $message .= ", {$s['review']} perlu review, {$s['rejected']} ditolak aturan";
            }
            if ($s['ron_stations'] > 0) {
                $message .= ", data RON {$s['ron_stations']} station diperbarui";
            }

            $this->notifyUser('success', $message.'.');
            app(DashboardSummarySyncService::class)->invalidateAll();
            $this->reset(['file', 'djaChunkToken', 'djaChunkFilename', 'djaChunkItems']);
            $this->activeTab = 'data';
            $this->resetPage();
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('DJA Excel import failed: '.$e->getMessage());
            $this->notifyUser('error', 'Gagal mengimport data Excel DJA: '.$e->getMessage());
        } finally {
            if (is_array($resolved) && ! empty($resolved['cleanup']) && is_string($resolved['path'] ?? null)) {
                @unlink($resolved['path']);
            }
        }
    }

    /**
     * Import a single assembled chunk upload for batch multi-file DJA processing.
     *
     * @return array{
     *     ok: bool,
     *     filename: string,
     *     message: string,
     *     sheets: int,
     *     stored: int,
     *     created: int,
     *     updated: int,
     *     unchanged: int,
     *     matched_total: int,
     *     remaining_unplanned: int,
     *     review: int,
     *     rejected: int,
     *     ron_stations: int
     * }
     */
    public function importSingleChunk(string $token, string $filename, DjaWorkbookImporter $importer): array
    {
        RbacTierService::authorizeWrite();
        @ini_set('memory_limit', '1024M');
        @set_time_limit(300);

        $chunkResolved = ChunkUploadResolver::resolveForUser($token, (int) auth()->id());
        if ($chunkResolved === null) {
            return $this->emptyChunkResult(false, $filename, 'File unggahan sementara tidak ditemukan atau sudah kedaluwarsa. Silakan pilih ulang workbook Excel DJA.');
        }

        $originalName = trim($filename) !== '' ? $filename : basename($chunkResolved['path']);

        try {
            return $this->importResolvedWorkbook($chunkResolved['path'], $originalName, $chunkResolved['extension'], $importer);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('DJA Excel import failed: '.$e->getMessage(), ['file' => $originalName]);

            return $this->emptyChunkResult(false, $originalName, 'Gagal mengimport data Excel DJA: '.$e->getMessage());
        } finally {
            if (! empty($chunkResolved['cleanup']) && is_string($chunkResolved['path'] ?? null)) {
                @unlink($chunkResolved['path']);
            }
        }
    }

    public function finishBatchImport(
        int $totalFiles,
        int $successFiles,
        int $failedFiles,
        int $totalSheets,
        int $totalStored,
        int $totalCreated,
        int $totalUpdated,
        int $totalMatched,
        int $totalReview,
        int $totalRejected,
        int $totalRonStations,
        int $totalUnplanned = 0,
    ): void {
        RbacTierService::authorizeWrite();

        if ($successFiles <= 0) {
            $this->notifyUser('error', "Import DJA gagal untuk {$failedFiles} file. Periksa detail error pada daftar file.");
            $this->reset(['file', 'djaChunkToken', 'djaChunkFilename', 'djaChunkItems']);

            return;
        }

        $prefix = $totalFiles > 1
            ? "Import batch selesai ({$successFiles}/{$totalFiles} file berhasil) dari {$totalSheets} sheet"
            : "Import all sheets selesai dari {$totalSheets} sheet";

        $message = "{$prefix}: {$totalStored} task masuk DJA, baru {$totalCreated}, diperbarui {$totalUpdated}";
        if ($totalUnplanned > 0) {
            $message .= ", {$totalUnplanned} unplanned masuk log";
        }
        if ($totalMatched > 0) {
            $message .= ", {$totalMatched} dokumen Daily Report cocok menjadi Planned";
        }
        if ($totalReview + $totalRejected > 0) {
            $message .= ", {$totalReview} perlu review, {$totalRejected} ditolak aturan";
        }
        if ($totalRonStations > 0) {
            $message .= ", data RON {$totalRonStations} station diperbarui";
        }
        if ($failedFiles > 0) {
            $message .= ", {$failedFiles} file gagal";
        }

        $this->notifyUser('success', $message.'.');
        app(DashboardSummarySyncService::class)->invalidateAll();
        $this->reset(['file', 'djaChunkToken', 'djaChunkFilename', 'djaChunkItems']);
        $this->resetPage();
        if ($failedFiles === 0) {
            $this->activeTab = 'data';
        }
    }

    /**
     * @return array{
     *     ok: bool,
     *     filename: string,
     *     message: string,
     *     sheets: int,
     *     stored: int,
     *     created: int,
     *     updated: int,
     *     unchanged: int,
     *     matched_total: int,
     *     remaining_unplanned: int,
     *     review: int,
     *     rejected: int,
     *     ron_stations: int
     * }
     */
    private function importResolvedWorkbook(string $filePath, string $originalName, string $ext, DjaWorkbookImporter $importer): array
    {
        $s = $importer->import($filePath, $originalName, $ext);
        $stored = $s['created'] + $s['updated'] + $s['unchanged'];
        $unplannedCreated = (int) ($s['unplanned_created'] ?? 0);
        $unplannedUpdated = (int) ($s['unplanned_updated'] ?? 0);
        $unplannedImported = $unplannedCreated + $unplannedUpdated;
        $sheetCount = count($s['sheets_imported']);

        if ($stored === 0 && $s['review'] === 0 && $s['ron_stations'] === 0 && $unplannedImported === 0) {
            return [
                'ok' => false,
                'filename' => $originalName,
                'message' => 'Tidak ada data DJA yang terbaca dari sheet Excel. Pastikan sheet memiliki kolom AC REG serta WO, DMI NO, NSRDI, atau TASK ID.',
                'sheets' => $sheetCount,
                'stored' => 0,
                'created' => 0,
                'updated' => 0,
                'unchanged' => 0,
                'matched_total' => 0,
                'remaining_unplanned' => (int) ($s['remaining_unplanned'] ?? 0),
                'unplanned_created' => 0,
                'unplanned_updated' => 0,
                'review' => 0,
                'rejected' => (int) ($s['rejected'] ?? 0),
                'ron_stations' => 0,
            ];
        }

        $chunkMsg = "{$sheetCount} sheet, {$stored} task ({$s['created']} baru, {$s['updated']} diperbarui)";
        if ($unplannedImported > 0) {
            $chunkMsg .= ", {$unplannedImported} unplanned ({$unplannedCreated} baru, {$unplannedUpdated} diperbarui)";
        }

        return [
            'ok' => true,
            'filename' => $originalName,
            'message' => $chunkMsg,
            'sheets' => $sheetCount,
            'stored' => $stored,
            'created' => (int) $s['created'],
            'updated' => (int) $s['updated'],
            'unchanged' => (int) $s['unchanged'],
            'matched_total' => (int) $s['matched_total'],
            'remaining_unplanned' => (int) $s['remaining_unplanned'],
            'unplanned_created' => $unplannedCreated,
            'unplanned_updated' => $unplannedUpdated,
            'review' => (int) $s['review'],
            'rejected' => (int) $s['rejected'],
            'ron_stations' => (int) $s['ron_stations'],
        ];
    }

    /**
     * @return array{
     *     ok: bool,
     *     filename: string,
     *     message: string,
     *     sheets: int,
     *     stored: int,
     *     created: int,
     *     updated: int,
     *     unchanged: int,
     *     matched_total: int,
     *     remaining_unplanned: int,
     *     review: int,
     *     rejected: int,
     *     ron_stations: int
     * }
     */
    private function emptyChunkResult(bool $ok, string $filename, string $message): array
    {
        return [
            'ok' => $ok,
            'filename' => $filename,
            'message' => $message,
            'sheets' => 0,
            'stored' => 0,
            'created' => 0,
            'updated' => 0,
            'unchanged' => 0,
            'matched_total' => 0,
            'remaining_unplanned' => 0,
            'unplanned_created' => 0,
            'unplanned_updated' => 0,
            'review' => 0,
            'rejected' => 0,
            'ron_stations' => 0,
        ];
    }

    public function matchDailyReport(DjaDailyReportMatcher $matcher): void
    {
        RbacTierService::authorizeWrite();
        $stats = $matcher->reconcile();

        $message = $stats['matched_total'] > 0
            ? "Matching selesai: {$stats['matched_total']} dokumen Daily Report berhasil ditarik menjadi Planned, WO {$stats['matched_wo']}, DMI {$stats['matched_dmi']}, NSRDI {$stats['matched_nsrdi']}, CML {$stats['matched_cml']}, dan {$stats['remaining_unplanned']} dokumen tetap Unplanned."
            : "Tidak ada dokumen baru yang cocok dengan DJA. Sisa dokumen berstatus Unplanned: {$stats['remaining_unplanned']}.";

        app(DashboardSummarySyncService::class)->invalidateAll();
        $this->notifyUser('success', $message);
        $this->resetPage();
    }

    /**
     * Resolves a Livewire temporary upload into a readable local path across disk drivers.
     *
     * @return array{path: string, cleanup: bool}
     */
    private function resolveUploadedFilePath(mixed $uploadedFile): array
    {
        if (method_exists($uploadedFile, 'getRealPath')) {
            $realPath = $uploadedFile->getRealPath();
            if (is_string($realPath) && $realPath !== '' && is_file($realPath) && is_readable($realPath)) {
                return ['path' => $realPath, 'cleanup' => false];
            }
        }

        $ext = method_exists($uploadedFile, 'getClientOriginalExtension')
            ? trim((string) $uploadedFile->getClientOriginalExtension())
            : 'xlsx';
        $base = tempnam(sys_get_temp_dir(), 'cbm_dja_');
        if (! is_string($base)) {
            throw new \RuntimeException('Gagal membuat file sementara untuk import Excel DJA.');
        }

        $tmpPath = $base.($ext !== '' ? '.'.$ext : '.xlsx');
        @rename($base, $tmpPath);

        if (method_exists($uploadedFile, 'readStream') && is_resource($stream = $uploadedFile->readStream())) {
            $out = fopen($tmpPath, 'wb');
            if (! is_resource($out)) {
                fclose($stream);
                @unlink($tmpPath);
                throw new \RuntimeException('Gagal menulis stream file sementara DJA.');
            }
            stream_copy_to_stream($stream, $out);
            fclose($out);
            fclose($stream);

            return ['path' => $tmpPath, 'cleanup' => true];
        }

        if (method_exists($uploadedFile, 'get')) {
            file_put_contents($tmpPath, (string) $uploadedFile->get());

            return ['path' => $tmpPath, 'cleanup' => true];
        }

        @unlink($tmpPath);
        throw new \RuntimeException('File upload sementara tidak dapat dibaca.');
    }

    public function mount(): void
    {
        $this->sheetUrl = SyncSetting::canOverrideSheet()
            ? (SyncSetting::for(SyncSetting::Dja)->sheetUrl() ?? '')
            : '';

        if (in_array(request('tab'), ['data', 'sortir', 'review', 'sync'], true)) {
            $this->activeTab = (string) request('tab');
        }
        if (in_array(request('kind'), ['wo', 'dmi', 'unplanned_collect'], true)) {
            $this->sortirKind = (string) request('kind');
        }

        $hour = now()->hour;
        if ($hour >= 7 && $hour <= 9) {
            $activeDate = now()->hour >= 18 ? now()->format('Y-m-d') : now()->subDays(1)->format('Y-m-d');
            $missingCount = WoLog::where('is_submitted', false)->where('status', '!=', 'Closed')
                ->whereDate('date', '<=', $activeDate)
                ->where(fn ($q) => $q->whereNull('hold_reason_category')->orWhere('hold_reason_category', ''))
                ->count();
            if ($missingCount > 0) {
                $this->dispatch('swal:modal', [
                    'title' => 'Pengingat Pukul 07:00 - 09:00',
                    'text' => "Terdapat {$missingCount} log DJA berstatus Open yang belum dilengkapi alasan (reason). Harap segera dilengkapi sebelum batas waktu.",
                    'icon' => 'warning',
                ]);
            }
        }
    }

    public function syncNow(GoogleSheetsSyncService $syncService)
    {
        SyncSetting::authorizeSheetOverride();

        $this->validate([
            'sheetUrl' => 'required|string',
        ]);

        $spreadsheetId = SyncSetting::extractSpreadsheetId($this->sheetUrl);

        if (! $spreadsheetId) {
            $this->notifyUser('error', 'Link / ID Google Sheet tidak valid.');

            return;
        }

        // Sheet DJA berganti tiap hari: link terakhir yang di-sync menjadi sheet aktif untuk auto-sync.
        $setting = SyncSetting::saveSpreadsheetId(SyncSetting::Dja, $spreadsheetId);
        $this->sheetUrl = $setting->sheetUrl();

        $result = $syncService->syncDja($spreadsheetId);

        $this->notifyUser($result['success'] ? 'success' : 'error', $result['message']);

        if ($result['success']) {
            app(DashboardSummarySyncService::class)->invalidateAll();
            $this->activeTab = 'data';
            $this->resetPage();
        }
    }

    // ── Review queue ──────────────────────────────────────────────────────

    private function authorizeReview(): void
    {
        RbacTierService::authorizeWrite();
        abort_unless($this->canReview(), 403, 'Hanya Super Admin, Manager, atau Admin yang dapat memutuskan review DJA.');
    }

    public function acceptReview($id, DjaPersister $persister)
    {
        $this->authorizeReview();
        $review = DjaSyncReview::findOrFail($id);
        $targetDate = $this->dateFilter !== '' ? trim((string) $this->dateFilter) : null;

        DB::transaction(function () use ($review, $persister, $targetDate) {
            $persister->store($review->payload, $review->spreadsheet_id, $targetDate);
            $review->update(['decision' => 'accepted', 'decided_by' => auth()->id(), 'decided_at' => now()]);
        });
        app(ClassificationMemory::class)->remember($review->kind, $review->payload['task_card'] ?? null, $review->description, ClassificationMemory::CBM, auth()->id());
        $taskCard = $review->payload['log']['task_card'] ?? ($review->payload['task_card'] ?? null);
        DjaDescriptionFilter::register(
            $review->kind,
            DjaDescriptionFilter::primaryDescription($review->kind, $review->payload['log']['task_card_description'] ?? null, $review->description, $taskCard),
            auth()->id()
        );

        $stations = $this->extractStationsFromPayload($review->payload);
        $staNote = $stations !== [] ? ' (Plan STA: '.implode(', ', $stations).' -> Modul Job)' : '';

        app(DailyReportArchiver::class)->run();
        app(DashboardSummarySyncService::class)->invalidateAll();
        $this->dispatch('notify', ['icon' => 'success', 'message' => ($review->task_id ?: 'Baris').' diterima dan masuk ke '.strtoupper($review->kind).$staNote.'.']);
    }

    public function rejectReview($id)
    {
        $this->authorizeReview();
        $review = DjaSyncReview::findOrFail($id);
        $review->update(['decision' => 'rejected', 'decided_by' => auth()->id(), 'decided_at' => now()]);
        app(ClassificationMemory::class)->remember($review->kind, $review->payload['task_card'] ?? null, $review->description, ClassificationMemory::LINE, auth()->id());

        $this->dispatch('notify', ['icon' => 'success', 'message' => ($review->task_id ?: 'Baris').' ditolak. Tidak akan ditanyakan lagi pada sync berikutnya.']);
    }

    /** Take back a human decision: the rules decide again on the next sync. */
    public function resetReview($id)
    {
        $this->authorizeReview();
        DjaSyncReview::findOrFail($id)->update(['decision' => null, 'decided_by' => null, 'decided_at' => null]);

        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Keputusan dibatalkan. Aturan akan menilai ulang pada sync berikutnya.']);
    }

    public function bulkAcceptReviews(DjaPersister $persister): void
    {
        $this->authorizeReview();
        if (empty($this->selectedReviews)) {
            return;
        }

        $reviews = DjaSyncReview::whereIn('id', $this->selectedReviews)->get();
        $count = 0;
        $stationCounts = [];
        $targetDate = $this->dateFilter !== '' ? trim((string) $this->dateFilter) : null;

        DB::transaction(function () use ($reviews, $persister, $targetDate, &$count, &$stationCounts) {
            foreach ($reviews as $review) {
                $persister->store($review->payload, $review->spreadsheet_id, $targetDate);
                foreach ($this->extractStationsFromPayload($review->payload) as $sta) {
                    $stationCounts[$sta] = ($stationCounts[$sta] ?? 0) + 1;
                }
                $review->update([
                    'decision' => 'accepted',
                    'decided_by' => auth()->id(),
                    'decided_at' => now(),
                ]);
                app(ClassificationMemory::class)->remember(
                    $review->kind,
                    $review->payload['task_card'] ?? null,
                    $review->description,
                    ClassificationMemory::CBM,
                    auth()->id()
                );
                $taskCard = $review->payload['log']['task_card'] ?? ($review->payload['task_card'] ?? null);
                DjaDescriptionFilter::register(
                    $review->kind,
                    DjaDescriptionFilter::primaryDescription($review->kind, $review->payload['log']['task_card_description'] ?? null, $review->description, $taskCard),
                    auth()->id()
                );
                $count++;
            }
        });

        app(DailyReportArchiver::class)->run();
        app(DashboardSummarySyncService::class)->invalidateAll();
        $this->resetSelection();
        $staSummary = $this->formatStationSummary($stationCounts);
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "{$count} baris berhasil diterima dan masuk ke Modul Job".($staSummary !== '' ? " sesuai Plan STA: {$staSummary}." : '.'),
        ]);
    }

    public function bulkRejectReviews(): void
    {
        $this->authorizeReview();
        if (empty($this->selectedReviews)) {
            return;
        }

        $reviews = DjaSyncReview::whereIn('id', $this->selectedReviews)->get();
        $count = 0;

        DB::transaction(function () use ($reviews, &$count) {
            foreach ($reviews as $review) {
                $review->update([
                    'decision' => 'rejected',
                    'decided_by' => auth()->id(),
                    'decided_at' => now(),
                ]);
                app(ClassificationMemory::class)->remember(
                    $review->kind,
                    $review->payload['task_card'] ?? null,
                    $review->description,
                    ClassificationMemory::LINE,
                    auth()->id()
                );
                $count++;
            }
        });

        $this->resetSelection();
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "{$count} baris berhasil ditolak.",
        ]);
    }

    public function clearCurrentReviewBucket(): void
    {
        $this->authorizeReview();

        $rows = $this->reviewQuery()->get();
        if ($rows->isEmpty()) {
            $this->dispatch('notify', [
                'icon' => 'info',
                'message' => 'Tidak ada item di tab Review Sync ini untuk dibersihkan.',
            ]);

            return;
        }

        $cleared = 0;

        DB::transaction(function () use ($rows, &$cleared): void {
            foreach ($rows as $review) {
                if ($review->decision === null) {
                    $kind = strtolower(trim((string) $review->kind));
                    $canonicalTab = match ($kind) {
                        'dmi' => 'DJA DMI',
                        'nsrdi' => 'DJA NSRD',
                        default => 'DJA',
                    };
                    $canonicalKey = DjaSyncReview::keyFor(
                        $canonicalTab,
                        $review->task_id,
                        $review->aircraft_registration,
                        $review->description
                    );

                    $payload = is_array($review->payload) ? $review->payload : [
                        'task_card' => null,
                        'task_card_description' => null,
                        'description' => $review->description,
                        'category' => $review->category,
                        'station' => null,
                    ];

                    $contentHash = DjaFilterIgnore::contentHashFor($payload);
                    $taskCard = $payload['log']['task_card'] ?? ($payload['task_card'] ?? null);
                    $tcDesc = $payload['log']['task_card_description'] ?? ($payload['task_card_description'] ?? null);
                    $ignoreDesc = DjaDescriptionFilter::primaryDescription($kind, $tcDesc, $review->description, $taskCard) ?: $review->description;

                    foreach (array_values(array_unique(array_filter([$review->row_key, $canonicalKey]))) as $ignoreKey) {
                        DjaFilterIgnore::updateOrCreate(
                            ['row_key' => $ignoreKey],
                            [
                                'kind' => $kind,
                                'content_hash' => $contentHash,
                                'description' => $ignoreDesc,
                                'ignored_by' => auth()->id(),
                                'ignored_at' => now(),
                            ]
                        );
                    }
                }

                $review->delete();
                $cleared++;
            }
        });

        $this->resetSelection();
        $this->resetPage();

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "{$cleared} item pada tab Review Sync ini berhasil dibersihkan.",
        ]);
    }

    public function bulkRemoveFromDja(): void
    {
        $this->authorizeReview();
        if (empty($this->selectedDjas)) {
            return;
        }

        $djas = DailyJobAssignment::whereIn('id', $this->selectedDjas)
            ->with(['woLogs', 'dmiLogs', 'nsrdiLogs', 'cmlLogs'])
            ->get();
        $count = 0;

        DB::transaction(function () use ($djas, &$count) {
            foreach ($djas as $dja) {
                foreach (['woLogs', 'dmiLogs', 'nsrdiLogs', 'cmlLogs'] as $relation) {
                    foreach ($dja->$relation as $child) {
                        if (! $child->is_submitted) {
                            $child->delete();
                        } else {
                            $child->update(['dja_id' => null]);
                        }
                    }
                }

                $kind = match ($dja->job_type) {
                    'AOC/NSRDI' => 'nsrdi',
                    'DMI' => 'dmi',
                    default => 'wo',
                };
                $tab = strtoupper($kind);
                $rowKey = DjaSyncReview::keyFor($tab, $dja->task_id, $dja->aircraft_registration, $dja->description);

                DjaSyncReview::updateOrCreate(
                    [
                        'row_key' => $rowKey,
                    ],
                    [
                        'tab' => $tab,
                        'kind' => $kind,
                        'task_id' => $dja->task_id,
                        'aircraft_registration' => $dja->aircraft_registration,
                        'description' => $dja->description,
                        'bucket' => 'reject',
                        'decision' => 'rejected',
                        'decided_by' => auth()->id(),
                        'decided_at' => now(),
                        'rule' => 'manual.removed_from_dja',
                        'reason' => 'Dikeluarkan dari DJA oleh '.(auth()->user()?->name ?? 'User'),
                        'payload' => [
                            'kind' => $kind,
                            'tab' => $tab,
                            'task_id' => $dja->task_id,
                            'ac_reg' => $dja->aircraft_registration,
                            'description' => $dja->description,
                            'station' => $dja->station,
                            'job_type' => $dja->job_type,
                        ],
                        'last_seen_at' => now(),
                    ]
                );

                app(ClassificationMemory::class)->remember(
                    $kind,
                    null,
                    $dja->description,
                    ClassificationMemory::LINE,
                    auth()->id()
                );

                $dja->delete();
                $count++;
            }
        });

        app(DashboardSummarySyncService::class)->invalidateAll();
        $this->resetSelection();
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "{$count} tugas berhasil dikeluarkan dari DJA dan ditandai sebagai ditolak.",
        ]);
    }

    protected function notifyUser(string $type, string $message): void
    {
        $this->dispatch('notify', ['icon' => $type, 'message' => $message, 'timer' => 6000]);
        auth()->user()->notify(new SystemNotification(['type' => $type, 'title' => 'Sistem', 'message' => $message]));
    }

    public function exportExcel()
    {
        return Excel::download(
            new DjaExport($this->search, $this->dateFilter, $this->activeTab),
            'DJA Export '.date('Y-m-d').'.xlsx',
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    /** DJA rows the user may see (same station rule as the dashboard), with the current filters. */
    private function dataQuery()
    {
        $query = DailyJobAssignment::query();
        CbmStation::applyOperationalStationScope($query, auth()->user(), 'station');

        return $query
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($w) => $w->where('aircraft_registration', 'like', $term)
                    ->orWhere('task_id', 'like', $term)
                    ->orWhere('job_type', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('station', 'like', $term));
            })
            ->when($this->dateFilter, fn ($q) => $q->where(function ($d) {
                $d->whereDate('date', $this->dateFilter)
                    ->orWhereDate('last_dja_date', $this->dateFilter);
            }));
    }

    private function reviewQuery()
    {
        return DjaSyncReview::query()
            ->when($this->reviewFilter === 'decided', fn ($q) => $q->whereNotNull('decision'))
            ->when($this->reviewFilter === 'review', fn ($q) => $q->whereNull('decision')->where('bucket', 'review'))
            ->when($this->reviewFilter === 'reject', fn ($q) => $q->whereNull('decision')->where('bucket', 'reject'))
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($w) => $w->where('aircraft_registration', 'like', $term)
                    ->orWhere('task_id', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('reason', 'like', $term));
            });
    }

    private function sortirQuery()
    {
        $kind = in_array($this->sortirKind, ['wo', 'dmi'], true) ? $this->sortirKind : 'wo';
        $date = trim((string) $this->dateFilter);

        return DjaSyncReview::query()
            ->where('kind', $kind)
            ->when($this->sortirStatus === 'pending', fn ($q) => $q->whereNull('decision'))
            ->when($this->sortirStatus === 'accepted', fn ($q) => $q->where('decision', 'accepted'))
            ->when($this->sortirStatus === 'rejected', fn ($q) => $q->where('decision', 'rejected'))
            ->when($date !== '', fn ($q) => $this->applyReviewDateFilter($q, $date))
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($w) => $w->where('aircraft_registration', 'like', $term)
                    ->orWhere('task_id', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('ata', 'like', $term)
                    ->orWhere('payload', 'like', $term));
            });
    }

    /**
     * Filter DjaSyncReview rows by operational plan/DJA date stored inside JSON payload.
     */
    private function applyReviewDateFilter(\Illuminate\Database\Eloquent\Builder $query, string $date): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where(function (\Illuminate\Database\Eloquent\Builder $w) use ($date): void {
            $w->where('payload', 'like', '%"date":"'.$date.'"%')
                ->orWhere('payload', 'like', '%"plan_date":"'.$date.'"%')
                ->orWhere('payload', 'like', '%"date": "'.$date.'"%')
                ->orWhere('payload', 'like', '%"plan_date": "'.$date.'"%');
        });
    }

    /**
     * Extract canonical station tokens from a DjaSyncReview / DjaPersister payload.
     *
     * @param  array<string, mixed>|null  $payload
     * @return array<int, string>
     */
    private function extractStationsFromPayload(?array $payload): array
    {
        if (! is_array($payload)) {
            return [];
        }

        $raw = (string) ($payload['log']['plan_station'] ?? ($payload['station'] ?? ''));
        $normalized = preg_replace('/\s*-\s*/', ' ', strtoupper(trim($raw))) ?? '';
        $parts = preg_split('/[\s\/,;|&+]+/', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter(array_map('trim', $parts))));
    }

    /**
     * @param  array<string, int>  $stationCounts
     */
    private function formatStationSummary(array $stationCounts): string
    {
        if ($stationCounts === []) {
            return '';
        }

        arsort($stationCounts);
        $parts = [];
        foreach ($stationCounts as $sta => $cnt) {
            $parts[] = "{$sta} ({$cnt})";
        }

        return implode(', ', $parts);
    }

    /**
     * Checkbox Description Sorting: Accept checked WO / DMI descriptions into DJA CBM
     * and also auto-accept any other pending rows of the same kind with the exact same description.
     */
    public function acceptSelectedSort(DjaPersister $persister): void
    {
        $this->authorizeReview();
        if (empty($this->selectedSortIds)) {
            return;
        }

        $selected = DjaSyncReview::whereIn('id', $this->selectedSortIds)->get();
        if ($selected->isEmpty()) {
            return;
        }

        $allReviews = $this->expandSelectedSortReviews($selected);
        $count = 0;
        $plannedCount = 0;
        $unplannedCount = 0;
        $stationCounts = [];
        $targetDate = $this->dateFilter !== '' ? trim((string) $this->dateFilter) : null;

        DB::transaction(function () use ($allReviews, $persister, $targetDate, &$count, &$plannedCount, &$unplannedCount, &$stationCounts) {
            foreach ($allReviews as $review) {
                if (! empty($review->payload) && is_array($review->payload)) {
                    $persister->store($review->payload, $review->spreadsheet_id, $targetDate);
                    if (! str_starts_with((string) $review->spreadsheet_id, 'excel:')) {
                        foreach ($this->extractStationsFromPayload($review->payload) as $sta) {
                            $stationCounts[$sta] = ($stationCounts[$sta] ?? 0) + 1;
                        }
                    }
                }
                if ($this->isUnplannedReview($review)) {
                    $unplannedCount++;
                } else {
                    $plannedCount++;
                }
                $review->update([
                    'decision' => 'accepted',
                    'decided_by' => auth()->id(),
                    'decided_at' => now(),
                ]);
                $taskCard = $review->payload['log']['task_card'] ?? ($review->payload['task_card'] ?? null);
                if (! empty($review->description) || ! empty($taskCard)) {
                    app(ClassificationMemory::class)->remember(
                        $review->kind,
                        $taskCard ?: $review->ata,
                        $review->description,
                        ClassificationMemory::CBM,
                        auth()->id()
                    );
                    DjaDescriptionFilter::register(
                        $review->kind,
                        DjaDescriptionFilter::primaryDescription($review->kind, $review->payload['log']['task_card_description'] ?? null, $review->description, $taskCard),
                        auth()->id()
                    );
                }
                $count++;
            }
        });

        app(DailyReportArchiver::class)->run();
        app(DashboardSummarySyncService::class)->invalidateAll();
        $this->resetSelection();
        $staSummary = $this->formatStationSummary($stationCounts);
        $kindLabel = strtoupper($this->sortirKind);
        $destination = match (true) {
            $plannedCount > 0 && $unplannedCount > 0 => "{$plannedCount} baris masuk DJA Planned {$kindLabel} & {$unplannedCount} baris masuk Unplanned CBM {$kindLabel}",
            $unplannedCount > 0 => "{$unplannedCount} baris masuk Unplanned CBM {$kindLabel}",
            default => "{$count} baris pekerjaan CBM berhasil disortir dan masuk ke DJA {$kindLabel}",
        };
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => $destination.($staSummary !== '' ? " serta Modul Job (Plan STA: {$staSummary})." : '.'),
        ]);
    }

    /**
     * Checkbox Description Sorting: Mark checked WO / DMI descriptions as Non-CBM (Rejected).
     */
    public function rejectSelectedSort(): void
    {
        $this->authorizeReview();
        if (empty($this->selectedSortIds)) {
            return;
        }

        $selected = DjaSyncReview::whereIn('id', $this->selectedSortIds)->get();
        if ($selected->isEmpty()) {
            return;
        }

        $allReviews = $this->expandSelectedSortReviews($selected);
        $count = 0;

        DB::transaction(function () use ($allReviews, &$count) {
            foreach ($allReviews as $review) {
                $review->update([
                    'decision' => 'rejected',
                    'decided_by' => auth()->id(),
                    'decided_at' => now(),
                ]);
                if (! empty($review->description)) {
                    app(ClassificationMemory::class)->remember(
                        $review->kind,
                        $review->payload['task_card'] ?? $review->ata,
                        $review->description,
                        ClassificationMemory::LINE,
                        auth()->id()
                    );
                }
                $count++;
            }
        });

        $this->resetSelection();
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "{$count} baris ditandai Bukan CBM dan disembunyikan untuk sync berikutnya.",
        ]);
    }

    /**
     * Expand selected Sortir Checkbox rows to sibling rows sharing the same Task Card (for WO)
     * or same description (fallback / DMI).
     *
     * @param  \Illuminate\Support\Collection<int, DjaSyncReview>  $selected
     * @return \Illuminate\Support\Collection<int, DjaSyncReview>
     */
    private function expandSelectedSortReviews(\Illuminate\Support\Collection $selected): \Illuminate\Support\Collection
    {
        $allReviews = collect($selected);

        foreach ($selected->groupBy('kind') as $kind => $items) {
            $taskCardKeys = [];
            $fallbackDescriptions = [];

            foreach ($items as $item) {
                $tc = $kind === 'wo'
                    ? trim((string) ($item->payload['log']['task_card'] ?? ($item->payload['task_card'] ?? '')))
                    : '';

                if ($tc !== '' && $tc !== '-') {
                    $taskCardKeys[DjaDescriptionFilter::normalizeKey($tc)] = true;
                } elseif (! empty($item->description)) {
                    $fallbackDescriptions[] = $item->description;
                }
            }

            if ($taskCardKeys !== []) {
                $candidates = DjaSyncReview::where('kind', $kind)
                    ->whereNull('decision')
                    ->when($this->dateFilter !== '', fn ($q) => $this->applyReviewDateFilter($q, trim((string) $this->dateFilter)))
                    ->get();
                foreach ($candidates as $cand) {
                    $candTc = trim((string) ($cand->payload['log']['task_card'] ?? ($cand->payload['task_card'] ?? '')));
                    $candKey = DjaDescriptionFilter::normalizeKey($candTc);
                    if ($candKey !== '' && isset($taskCardKeys[$candKey])) {
                        $allReviews->push($cand);
                    }
                }
            }

            $fallbackDescriptions = array_values(array_unique(array_filter($fallbackDescriptions)));
            if ($fallbackDescriptions !== []) {
                $matching = DjaSyncReview::where('kind', $kind)
                    ->whereNull('decision')
                    ->when($this->dateFilter !== '', fn ($q) => $this->applyReviewDateFilter($q, trim((string) $this->dateFilter)))
                    ->whereIn('description', $fallbackDescriptions)
                    ->get();
                $allReviews = $allReviews->merge($matching);
            }
        }

        return $allReviews->unique('id');
    }

    /**
     * Collect selected Unplanned WO / DMI rows from R01 into Daily Report & Production Insights.
     */
    public function collectSelectedUnplanned(): void
    {
        RbacTierService::authorizeWrite();
        if (empty($this->selectedUnplannedCollect)) {
            return;
        }

        $user = auth()->user();
        $collected = 0;
        foreach ($this->selectedUnplannedCollect as $token) {
            [$type, $id] = array_pad(explode(':', (string) $token, 2), 2, null);
            if ($type === 'wo' && $id) {
                $q = WoLog::where('id', (int) $id)->whereNull('dja_id');
                CbmStation::applyOperationalStationScope($q, $user, ['act_station', 'plan_station'], false);
                $collected += $q->update(['is_submitted' => true]);
            } elseif ($type === 'dmi' && $id) {
                $q = DmiLog::where('id', (int) $id)->whereNull('dja_id');
                CbmStation::applyOperationalStationScope($q, $user, ['act_station', 'plan_station'], false);
                $collected += $q->update(['is_submitted' => true]);
            }
        }

        $this->selectedUnplannedCollect = [];
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "{$collected} data Unplanned WO/DMI berhasil dikoleksi ke Laporan Harian.",
        ]);
    }

    /**
     * 1-Click Collect & Push R01:
     *  1. Pushes Closed/Open status updates for DJA NSRDI only.
     *  2. Pushes new Unplanned NSRDI to R01 'Unplaned NSRD' (with duplicate check).
     *  3. Marks Closed logs (WO, DMI, NSRDI) as collected (is_submitted = true) for Daily Report & Insights.
     */
    public function collectAndPushR01(GoogleSheetsSyncService $syncService, UnplannedSheetPusher $pusher): void
    {
        RbacTierService::authorizeWrite();
        $user = auth()->user();
        $pushedUnplannedNsrdi = 0;
        $pushedDjaNsrdi = 0;
        $collectedLogs = 0;

        // 1. Push Unplanned NSRDI (Closed, dja_id IS NULL) to R01 Unplaned NSRD
        $unplannedQuery = NsrdiLog::whereNull('dja_id')->whereRaw("LOWER(COALESCE(status, '')) = ?", ['closed']);
        CbmStation::applyOperationalStationScope($unplannedQuery, $user, ['act_station', 'plan_station'], false);
        $unplannedNsrdiLogs = $unplannedQuery->orderByDesc('id')->limit(100)->get();
        foreach ($unplannedNsrdiLogs as $uLog) {
            if ($pusher->push($uLog) === true) {
                $pushedUnplannedNsrdi++;
            }
            if (! $uLog->is_submitted || empty($uLog->close_date)) {
                $uLog->update([
                    'is_submitted' => true,
                    'close_date' => $uLog->close_date ?: DjaPersister::activeDate(),
                ]);
                $collectedLogs++;
            }
        }
        $pusher->retryFailed();

        // 2. Push DJA NSRDI status updates (Closed/Open) to R01 DJA NSRDI tab
        $djaQuery = NsrdiLog::whereNotNull('dja_id')->with('dailyJobAssignment');
        CbmStation::applyOperationalStationScope($djaQuery, $user, ['act_station', 'plan_station'], true);
        $djaNsrdiLogs = $djaQuery->orderByDesc('id')->limit(100)->get();
        foreach ($djaNsrdiLogs as $dLog) {
            $dja = $dLog->dailyJobAssignment;
            if ($dja && $dja->source_spreadsheet_id) {
                $ok = $syncService->pushSync(
                    $dja->source_spreadsheet_id,
                    'DJA NSRD',
                    $dja->task_id,
                    $dLog->status ?? 'Open',
                    $dLog->hold_remarks ?? $dLog->reason_open,
                    $dLog->hold_reason_category ?? $dLog->code_open
                );
                if ($ok) {
                    $pushedDjaNsrdi++;
                }
            }
            if (strcasecmp(trim((string) $dLog->status), 'closed') === 0 && (! $dLog->is_submitted || empty($dLog->close_date))) {
                $dLog->update([
                    'is_submitted' => true,
                    'close_date' => $dLog->close_date ?: DjaPersister::activeDate(),
                ]);
                $collectedLogs++;
            }
        }

        // 3. Collect Closed WO & DMI logs locally for Daily Report & Insights (never pushed to R01)
        $woCollect = WoLog::whereRaw("LOWER(COALESCE(status, '')) = ?", ['closed'])->where('is_submitted', false);
        CbmStation::applyOperationalStationScope($woCollect, $user, ['act_station', 'plan_station'], true);
        $collectedLogs += $woCollect->update(['is_submitted' => true]);

        $dmiCollect = DmiLog::whereRaw("LOWER(COALESCE(status, '')) = ?", ['closed'])->where('is_submitted', false);
        CbmStation::applyOperationalStationScope($dmiCollect, $user, ['act_station', 'plan_station'], true);
        $collectedLogs += $dmiCollect->update(['is_submitted' => true]);

        app(DashboardSummarySyncService::class)->invalidateAll();
        $msg = "Collect & Push R01 selesai: {$pushedDjaNsrdi} DJA NSRDI tersinkron, {$pushedUnplannedNsrdi} Unplanned NSRDI dikirim ke R01, {$collectedLogs} data dikoleksi ke Laporan Harian.";
        $this->notifyUser('success', $msg);
    }

    // ── Quick Filter Modal (WO Task Card & DMI Descriptions) ──────────────

    public function openQuickFilterModal(string $kind = 'wo'): void
    {
        $this->authorizeReview();
        $this->quickFilterKind = in_array($kind, ['wo', 'dmi'], true) ? $kind : 'wo';
        $this->quickFilterSearch = '';
        $this->syncQuickFilterCheckedFromSaved();
        $this->resetValidation();
        $this->isQuickFilterOpen = true;
    }

    public function setQuickFilterKind(string $kind): void
    {
        $this->authorizeReview();
        $this->quickFilterKind = in_array($kind, ['wo', 'dmi'], true) ? $kind : 'wo';
        $this->quickFilterSearch = '';
        $this->syncQuickFilterCheckedFromSaved();
        $this->resetValidation();
    }

    public function closeQuickFilterModal(): void
    {
        $this->isQuickFilterOpen = false;
        $this->quickFilterSearch = '';
        $this->resetValidation();
    }

    public function selectAllQuickFilterQueue(): void
    {
        $this->authorizeReview();
        $data = $this->buildQuickFilterData();
        $keys = $this->quickFilterCheckedKeys;

        foreach ($data['queue_groups'] as $group) {
            $keys[] = $group['normalized_key'];
        }
        foreach ($data['saved_filters'] as $filter) {
            $keys[] = $filter->normalized_key;
        }

        $this->quickFilterCheckedKeys = array_values(array_unique(array_filter($keys)));
    }

    public function clearQuickFilterSelection(): void
    {
        $this->authorizeReview();
        $this->quickFilterCheckedKeys = [];
    }

    public function removeQuickFilterItem(int $filterId): void
    {
        $this->authorizeReview();
        $filter = DjaDescriptionFilter::findOrFail($filterId);
        $kind = (string) $filter->kind;
        $normKey = (string) $filter->normalized_key;
        $desc = (string) $filter->description;

        $this->quickFilterCheckedKeys = array_values(array_filter(
            $this->quickFilterCheckedKeys,
            static fn (string $k): bool => $k !== $normKey
        ));

        $this->forgetCbmMemory($kind, $kind === 'wo' ? $desc : null, $desc);

        $filter->delete();
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Filter \"{$desc}\" dihapus dari daftar ".strtoupper($kind).' CBM.',
        ]);
    }

    public function applyQuickFilter(bool $compareDailyReport = false): void
    {
        $this->authorizeReview();
        $persister = app(DjaPersister::class);
        $matcher = app(DjaDailyReportMatcher::class);
        $kind = in_array($this->quickFilterKind, ['wo', 'dmi'], true) ? $this->quickFilterKind : 'wo';
        $canonicalTab = $kind === 'dmi' ? 'DJA DMI' : 'DJA';

        $checkedKeys = array_values(array_unique(array_filter(array_map(
            static fn (mixed $k): string => DjaDescriptionFilter::normalizeKey((string) $k),
            $this->quickFilterCheckedKeys
        ))));
        $checkedSet = array_flip($checkedKeys);

        $targetDate = $this->dateFilter !== '' ? trim((string) $this->dateFilter) : null;

        $pendingRows = DjaSyncReview::query()
            ->where('kind', $kind)
            ->whereNull('decision')
            ->when($targetDate !== null, fn ($q) => $this->applyReviewDateFilter($q, $targetDate))
            ->get();

        $importedDjas = $this->importedDjaQueryForKind($kind)
            ->with(['woLogs', 'dmiLogs', 'nsrdiLogs', 'cmlLogs'])
            ->get();

        // Collect representative display text for every normalized key in pending queue and already-imported DJA
        $displayByKey = [];
        foreach ($pendingRows as $row) {
            $taskCard = $row->payload['log']['task_card'] ?? ($row->payload['task_card'] ?? null);
            $tcDesc = $row->payload['log']['task_card_description'] ?? ($row->payload['task_card_description'] ?? null);
            $primary = DjaDescriptionFilter::primaryDescription($kind, $tcDesc, $row->description, $taskCard);
            $primaryKey = DjaDescriptionFilter::normalizeKey($primary);
            if ($primaryKey !== '' && ! isset($displayByKey[$primaryKey])) {
                $displayByKey[$primaryKey] = $primary;
            }
            $descKey = DjaDescriptionFilter::normalizeKey($row->description);
            if ($descKey !== '' && ! isset($displayByKey[$descKey])) {
                $displayByKey[$descKey] = (string) $row->description;
            }
        }

        foreach ($importedDjas as $dja) {
            $meta = $this->extractImportedDjaMeta($dja, $kind);
            $primaryKey = DjaDescriptionFilter::normalizeKey($meta['primary']);
            if ($primaryKey !== '' && ! isset($displayByKey[$primaryKey])) {
                $displayByKey[$primaryKey] = $meta['primary'];
            }
            $descKey = DjaDescriptionFilter::normalizeKey($meta['description']);
            if ($descKey !== '' && ! isset($displayByKey[$descKey])) {
                $displayByKey[$descKey] = (string) $meta['description'];
            }
        }

        $acceptedCount = 0;
        $acceptedPlannedCount = 0;
        $acceptedUnplannedCount = 0;
        $deletedCount = 0;
        $purgedDjaCount = 0;
        $protectedCount = 0;
        $stationCounts = [];

        DB::transaction(function () use (
            $kind,
            $canonicalTab,
            $checkedKeys,
            $checkedSet,
            $pendingRows,
            $importedDjas,
            $displayByKey,
            $persister,
            $targetDate,
            &$acceptedCount,
            &$acceptedPlannedCount,
            &$acceptedUnplannedCount,
            &$deletedCount,
            &$purgedDjaCount,
            &$protectedCount,
            &$stationCounts
        ): void {
            // 1. Sync saved active filters: deactivate/remove unchecked saved filters, register checked ones
            $existingFilters = DjaDescriptionFilter::where('kind', $kind)->get();
            foreach ($existingFilters as $ef) {
                if (! isset($checkedSet[$ef->normalized_key])) {
                    $this->forgetCbmMemory($kind, $kind === 'wo' ? $ef->description : null, $ef->description);
                    $ef->delete();
                }
            }

            foreach ($checkedKeys as $normKey) {
                if ($normKey === 'TANPA TASK CARD') {
                    continue;
                }
                $display = $displayByKey[$normKey] ?? $normKey;
                DjaDescriptionFilter::register($kind, $display, auth()->id());
            }

            $activeSearchNeedle = mb_strtolower(trim((string) $this->quickFilterSearch));
            $matchesHaystacks = static function (array $haystacks) use ($activeSearchNeedle): bool {
                if ($activeSearchNeedle === '') {
                    return true;
                }

                foreach ($haystacks as $value) {
                    $text = mb_strtolower(trim((string) $value));
                    if ($text !== '' && str_contains($text, $activeSearchNeedle)) {
                        return true;
                    }
                }

                return false;
            };

            // 2. Process pending queue rows: checked -> enter DJA directly; unchecked -> delete from queue & record ignore hash
            foreach ($pendingRows as $review) {
                $taskCard = $review->payload['log']['task_card'] ?? ($review->payload['task_card'] ?? null);
                $tcDesc = $review->payload['log']['task_card_description'] ?? ($review->payload['task_card_description'] ?? null);
                $primary = DjaDescriptionFilter::primaryDescription($kind, $tcDesc, $review->description, $taskCard);
                $fallbackKey = $primary === ''
                    ? DjaDescriptionFilter::normalizeKey($review->task_id ?: 'TANPA TASK CARD')
                    : '';
                $candidates = array_filter([
                    $kind === 'wo' ? DjaDescriptionFilter::normalizeKey($taskCard) : '',
                    $kind === 'wo' ? DjaDescriptionFilter::normalizeKey($tcDesc) : '',
                    DjaDescriptionFilter::normalizeKey($review->description),
                    $fallbackKey,
                ]);

                $isMatched = false;
                foreach ($candidates as $cand) {
                    if (isset($checkedSet[$cand])) {
                        $isMatched = true;
                        break;
                    }
                }

                $payloadLog = is_array($review->payload['log'] ?? null) ? $review->payload['log'] : [];
                $matchesActiveSearch = $matchesHaystacks([
                    $payloadLog['task_card'] ?? ($review->payload['task_card'] ?? ''),
                    $payloadLog['task_card_description'] ?? ($review->payload['task_card_description'] ?? ''),
                    $review->description ?? '',
                    $review->task_id ?? '',
                    $review->aircraft_registration ?? ($payloadLog['aircraft_registration'] ?? ''),
                ]);

                if ($isMatched) {
                    if (! empty($review->payload) && is_array($review->payload)) {
                        $persister->store($review->payload, $review->spreadsheet_id, $targetDate);
                        if (! str_starts_with((string) $review->spreadsheet_id, 'excel:')) {
                            foreach ($this->extractStationsFromPayload($review->payload) as $sta) {
                                $stationCounts[$sta] = ($stationCounts[$sta] ?? 0) + 1;
                            }
                        }
                    }
                    $canonicalRowKey = DjaSyncReview::keyFor($canonicalTab, $review->task_id, $review->aircraft_registration, $review->description);
                    DjaFilterIgnore::whereIn('row_key', array_values(array_unique([$review->row_key, $canonicalRowKey])))->delete();
                    if ($this->isUnplannedReview($review)) {
                        $acceptedUnplannedCount++;
                    } else {
                        $acceptedPlannedCount++;
                    }
                    $review->delete();
                    $acceptedCount++;
                } elseif (! $matchesActiveSearch) {
                    continue;
                } else {
                    $payload = is_array($review->payload) ? $review->payload : [
                        'task_card' => $taskCard,
                        'task_card_description' => $tcDesc,
                        'description' => $review->description,
                        'category' => $review->category,
                        'station' => null,
                    ];

                    DjaFilterIgnore::updateOrCreate(
                        ['row_key' => $review->row_key],
                        [
                            'kind' => $kind,
                            'content_hash' => DjaFilterIgnore::contentHashFor($payload),
                            'description' => DjaDescriptionFilter::primaryDescription($kind, $tcDesc, $review->description, $taskCard) ?: $review->description,
                            'ignored_by' => auth()->id(),
                            'ignored_at' => now(),
                        ]
                    );
                    $review->delete();
                    $deletedCount++;
                }
            }

            // 3. Process already-imported DJA rows: checked -> keep; unchecked & unsubmitted -> purge DJA + child logs + record ignore hash
            foreach ($importedDjas as $dja) {
                $meta = $this->extractImportedDjaMeta($dja, $kind);
                $fallbackKey = $meta['primary'] === ''
                    ? DjaDescriptionFilter::normalizeKey($dja->task_id ?: 'TANPA TASK CARD')
                    : '';
                $candidates = array_filter([
                    $kind === 'wo' ? DjaDescriptionFilter::normalizeKey($meta['task_card']) : '',
                    $kind === 'wo' ? DjaDescriptionFilter::normalizeKey($meta['task_card_description']) : '',
                    DjaDescriptionFilter::normalizeKey($meta['description']),
                    DjaDescriptionFilter::normalizeKey($dja->description),
                    $fallbackKey,
                ]);

                $isMatched = false;
                foreach ($candidates as $cand) {
                    if (isset($checkedSet[$cand])) {
                        $isMatched = true;
                        break;
                    }
                }

                $canonicalRowKey = DjaSyncReview::keyFor($canonicalTab, $dja->task_id, $dja->aircraft_registration, $meta['description']);

                if ($isMatched) {
                    DjaFilterIgnore::where('row_key', $canonicalRowKey)->delete();

                    continue;
                }

                $matchesActiveSearch = $matchesHaystacks([
                    $meta['task_card'] ?? '',
                    $meta['task_card_description'] ?? '',
                    $meta['description'] ?? '',
                    $dja->description ?? '',
                    $dja->task_id ?? '',
                    $dja->aircraft_registration ?? '',
                ]);

                if (! $matchesActiveSearch) {
                    continue;
                }

                if ($meta['is_protected']) {
                    $protectedCount++;

                    continue;
                }

                foreach (['woLogs', 'dmiLogs', 'nsrdiLogs', 'cmlLogs'] as $relation) {
                    foreach ($dja->$relation as $child) {
                        $child->delete();
                    }
                }

                $reviewRowKeys = [];
                $normalizedTaskId = strtoupper(trim((string) $dja->task_id));
                if ($normalizedTaskId !== '') {
                    $matchingReviews = DjaSyncReview::query()
                        ->where('kind', $kind)
                        ->whereRaw('UPPER(TRIM(task_id)) = ?', [$normalizedTaskId])
                        ->get(['id', 'row_key']);

                    if ($matchingReviews->isNotEmpty()) {
                        $reviewRowKeys = $matchingReviews->pluck('row_key')->filter()->all();
                        DjaSyncReview::whereIn('id', $matchingReviews->pluck('id'))->delete();
                    }
                }

                $contentHash = DjaFilterIgnore::contentHashFor([
                    'task_card' => $meta['task_card'],
                    'task_card_description' => $meta['task_card_description'],
                    'description' => $meta['description'],
                    'category' => $meta['category'],
                    'station' => $meta['station'],
                ]);
                $ignoreDesc = $meta['primary'] !== '' ? $meta['primary'] : $meta['description'];

                foreach (array_values(array_unique(array_filter([$canonicalRowKey, ...$reviewRowKeys]))) as $ignoreKey) {
                    DjaFilterIgnore::updateOrCreate(
                        ['row_key' => $ignoreKey],
                        [
                            'kind' => $kind,
                            'content_hash' => $contentHash,
                            'description' => $ignoreDesc,
                            'ignored_by' => auth()->id(),
                            'ignored_at' => now(),
                        ]
                    );
                }

                $this->forgetCbmMemory($kind, $meta['task_card'], $meta['description']);
                $dja->delete();
                $purgedDjaCount++;
            }
        });

        $matchedDaily = 0;
        if ($compareDailyReport) {
            $matchStats = $matcher->reconcile();
            $matchedDaily = (int) ($matchStats['matched_total'] ?? 0);
        }

        app(DashboardSummarySyncService::class)->invalidateAll();
        $this->closeQuickFilterModal();
        $this->resetSelection();
        $this->resetPage();

        $staSummary = $this->formatStationSummary($stationCounts);
        $acceptedSummary = match (true) {
            $acceptedPlannedCount > 0 && $acceptedUnplannedCount > 0 => "{$acceptedPlannedCount} antrian masuk DJA Planned & {$acceptedUnplannedCount} antrian masuk Unplanned CBM",
            $acceptedUnplannedCount > 0 => "{$acceptedUnplannedCount} antrian masuk Unplanned CBM",
            default => "{$acceptedCount} antrian masuk DJA CBM",
        };
        $msg = 'Filter '.strtoupper($kind)." diterapkan: {$acceptedSummary}".($staSummary !== '' ? " (Modul Job Plan STA: {$staSummary})" : '').", {$deletedCount} antrian non-CBM terhapus, {$purgedDjaCount} data ".strtoupper($kind).' terimport yang tidak dipilih otomatis terbuang.';
        if ($protectedCount > 0) {
            $msg .= " ({$protectedCount} data sudah disubmit ke Daily Report tetap dilindungi).";
        }
        $otherKind = $kind === 'wo' ? 'dmi' : 'wo';
        $otherPending = DjaSyncReview::where('kind', $otherKind)->whereNull('decision')->count();
        if ($otherPending > 0) {
            $msg .= ' Sisa antrian '.strtoupper($otherKind).": {$otherPending} item — buka Quick Filter ".strtoupper($otherKind).' untuk menyaringnya.';
        }
        if ($compareDailyReport) {
            $msg .= " Compare Daily Report: {$matchedDaily} dokumen cocok menjadi Planned.";
        }

        $this->notifyUser('success', $msg);
    }

    private function syncQuickFilterCheckedFromSaved(): void
    {
        $this->quickFilterCheckedKeys = DjaDescriptionFilter::query()
            ->where('kind', $this->quickFilterKind)
            ->where('is_active', true)
            ->pluck('normalized_key')
            ->all();
    }

    private function importedDjaQueryForKind(string $kind): \Illuminate\Database\Eloquent\Builder
    {
        $jobType = $kind === 'dmi' ? 'DMI' : 'R01/WO';
        $query = DailyJobAssignment::query()->where('job_type', $jobType);
        CbmStation::applyOperationalStationScope($query, auth()->user(), 'station');

        return $query;
    }

    /**
     * @return array{
     *     task_card: ?string,
     *     task_card_description: ?string,
     *     description: ?string,
     *     category: ?string,
     *     station: ?string,
     *     primary: string,
     *     is_protected: bool
     * }
     */
    private function extractImportedDjaMeta(DailyJobAssignment $dja, string $kind): array
    {
        if ($kind === 'wo') {
            $primaryLog = $dja->woLogs->first();
            $taskCard = $primaryLog?->task_card;
            $tcDesc = $primaryLog?->task_card_description;
            $desc = $primaryLog?->description ?: $dja->description;
            $category = $primaryLog?->wo_category;
            $station = $primaryLog?->plan_station ?: $dja->station;
        } else {
            $primaryLog = $dja->dmiLogs->first();
            $taskCard = null;
            $tcDesc = null;
            $desc = $primaryLog?->description ?: $dja->description;
            $category = $primaryLog?->dmi_category ?: $primaryLog?->category;
            $station = $primaryLog?->plan_station ?: $dja->station;
        }

        $primary = DjaDescriptionFilter::primaryDescription($kind, $tcDesc, $desc, $taskCard);
        $isProtected = $dja->woLogs->contains(static fn ($l): bool => (bool) $l->is_submitted)
            || $dja->dmiLogs->contains(static fn ($l): bool => (bool) $l->is_submitted)
            || $dja->nsrdiLogs->contains(static fn ($l): bool => (bool) $l->is_submitted)
            || $dja->cmlLogs->contains(static fn ($l): bool => (bool) $l->is_submitted);

        return [
            'task_card' => $taskCard,
            'task_card_description' => $tcDesc,
            'description' => $desc,
            'category' => $category,
            'station' => $station,
            'primary' => $primary,
            'is_protected' => $isProtected,
        ];
    }

    private function forgetCbmMemory(string $kind, ?string $taskCard, ?string $description): void
    {
        $signatures = [];
        foreach ([[$taskCard, null], [null, $description], [$description, null]] as [$tc, $desc]) {
            [$sig] = ClassificationMemory::signature($tc, $desc);
            if ($sig !== null) {
                $signatures[] = $sig;
            }
        }

        $signatures = array_values(array_unique($signatures));
        if ($signatures !== []) {
            ClassificationMemoryEntry::where('kind', $kind)
                ->where('category', ClassificationMemory::CBM)
                ->whereIn('signature', $signatures)
                ->delete();
        }
    }

    private function isUnplannedReview(DjaSyncReview $review): bool
    {
        return ! empty($review->payload['is_unplanned']) || stripos((string) $review->tab, 'UNPLAN') !== false;
    }

    /**
     * @return array{
     *     saved_filters: \Illuminate\Support\Collection<int, DjaDescriptionFilter>,
     *     queue_groups: array<int, array{normalized_key: string, primary_description: string, is_task_card: bool, secondary_descriptions: array<int, string>, sample_tasks: array<int, string>, queue_count: int, planned_queue_count: int, unplanned_queue_count: int, imported_count: int, protected_count: int, total_count: int, is_saved: bool}>,
     *     total_queue_rows: int,
     *     total_planned_queue_rows: int,
     *     total_unplanned_queue_rows: int,
     *     total_imported_rows: int,
     *     total_protected_rows: int
     * }
     */
    private function buildQuickFilterData(): array
    {
        $kind = in_array($this->quickFilterKind, ['wo', 'dmi'], true) ? $this->quickFilterKind : 'wo';
        $search = strtoupper(trim($this->quickFilterSearch));

        $savedFilters = DjaDescriptionFilter::query()
            ->where('kind', $kind)
            ->where('is_active', true)
            ->orderBy('description')
            ->get();

        $savedKeySet = $savedFilters->pluck('normalized_key')->flip()->all();

        $pendingRows = DjaSyncReview::query()
            ->where('kind', $kind)
            ->whereNull('decision')
            ->orderByDesc('last_seen_at')
            ->orderBy('id')
            ->get();

        $importedDjas = $this->importedDjaQueryForKind($kind)
            ->with(['woLogs', 'dmiLogs', 'nsrdiLogs', 'cmlLogs'])
            ->orderByDesc('date')
            ->orderBy('id')
            ->get();

        $groups = [];
        $ensureGroup = static function (string $normKey, string $primary, bool $isTaskCard) use (&$groups, $savedKeySet): void {
            if (! isset($groups[$normKey])) {
                $groups[$normKey] = [
                    'normalized_key' => $normKey,
                    'primary_description' => $primary,
                    'is_task_card' => $isTaskCard,
                    'secondary_descriptions' => [],
                    'sample_tasks' => [],
                    'queue_count' => 0,
                    'planned_queue_count' => 0,
                    'unplanned_queue_count' => 0,
                    'imported_count' => 0,
                    'protected_count' => 0,
                    'total_count' => 0,
                    'is_saved' => isset($savedKeySet[$normKey]),
                ];
            }
        };

        $appendDetails = static function (string $normKey, string $primary, array $descCandidates, ?string $taskId, ?string $acReg) use (&$groups): void {
            foreach ($descCandidates as $rawCandidate) {
                $descCandidate = trim((string) $rawCandidate);
                if (
                    $descCandidate !== ''
                    && $descCandidate !== '-'
                    && strtoupper($descCandidate) !== strtoupper($primary)
                    && count($groups[$normKey]['secondary_descriptions']) < 3
                    && ! in_array($descCandidate, $groups[$normKey]['secondary_descriptions'], true)
                ) {
                    $groups[$normKey]['secondary_descriptions'][] = $descCandidate;
                }
            }

            $sampleLabel = trim(($taskId ?: '-').($acReg ? ' · '.$acReg : ''));
            if ($sampleLabel !== '' && count($groups[$normKey]['sample_tasks']) < 3) {
                if (! in_array($sampleLabel, $groups[$normKey]['sample_tasks'], true)) {
                    $groups[$normKey]['sample_tasks'][] = $sampleLabel;
                }
            }
        };

        $totalPlannedQueueRows = 0;
        $totalUnplannedQueueRows = 0;

        foreach ($pendingRows as $row) {
            $taskCard = $row->payload['log']['task_card'] ?? ($row->payload['task_card'] ?? null);
            $tcDesc = $row->payload['log']['task_card_description'] ?? ($row->payload['task_card_description'] ?? null);
            $primary = DjaDescriptionFilter::primaryDescription($kind, $tcDesc, $row->description, $taskCard);
            if ($primary === '') {
                $primary = trim((string) ($row->task_id ?: 'TANPA TASK CARD'));
            }
            $normKey = DjaDescriptionFilter::normalizeKey($primary);
            if ($normKey === '') {
                continue;
            }

            $isTaskCard = $kind === 'wo' && trim((string) $taskCard) !== '' && trim((string) $taskCard) !== '-';
            $ensureGroup($normKey, $primary, $isTaskCard);
            $groups[$normKey]['queue_count']++;
            if ($this->isUnplannedReview($row)) {
                $groups[$normKey]['unplanned_queue_count']++;
                $totalUnplannedQueueRows++;
            } else {
                $groups[$normKey]['planned_queue_count']++;
                $totalPlannedQueueRows++;
            }
            $groups[$normKey]['total_count']++;
            $appendDetails($normKey, $primary, [$tcDesc, $row->description], $row->task_id, $row->aircraft_registration);
        }

        $totalImportedRows = 0;
        $totalProtectedRows = 0;

        foreach ($importedDjas as $dja) {
            $meta = $this->extractImportedDjaMeta($dja, $kind);
            $primary = $meta['primary'] !== '' ? $meta['primary'] : trim((string) ($dja->task_id ?: 'TANPA TASK CARD'));
            $normKey = DjaDescriptionFilter::normalizeKey($primary);
            if ($normKey === '') {
                continue;
            }

            $isTaskCard = $kind === 'wo' && trim((string) $meta['task_card']) !== '' && trim((string) $meta['task_card']) !== '-';
            $ensureGroup($normKey, $primary, $isTaskCard);
            if ($meta['is_protected']) {
                $groups[$normKey]['protected_count']++;
                $totalProtectedRows++;
            } else {
                $groups[$normKey]['imported_count']++;
                $totalImportedRows++;
            }
            $groups[$normKey]['total_count']++;
            $appendDetails($normKey, $primary, [$meta['task_card_description'], $meta['description'], $dja->description], $dja->task_id, $dja->aircraft_registration);
        }

        $queueGroups = array_values($groups);
        usort($queueGroups, static fn (array $a, array $b): int => strnatcasecmp($a['primary_description'], $b['primary_description']));

        if ($search !== '') {
            $savedFilters = $savedFilters->filter(fn (DjaDescriptionFilter $f): bool => str_contains(strtoupper($f->description), $search))->values();
            $queueGroups = array_values(array_filter($queueGroups, static function (array $g) use ($search): bool {
                if (str_contains(strtoupper($g['primary_description']), $search)) {
                    return true;
                }
                foreach ($g['secondary_descriptions'] as $sec) {
                    if (str_contains(strtoupper($sec), $search)) {
                        return true;
                    }
                }
                foreach ($g['sample_tasks'] as $smp) {
                    if (str_contains(strtoupper($smp), $search)) {
                        return true;
                    }
                }

                return false;
            }));
        }

        return [
            'saved_filters' => $savedFilters,
            'queue_groups' => $queueGroups,
            'total_queue_rows' => $pendingRows->count(),
            'total_planned_queue_rows' => $totalPlannedQueueRows,
            'total_unplanned_queue_rows' => $totalUnplannedQueueRows,
            'total_imported_rows' => $totalImportedRows,
            'total_protected_rows' => $totalProtectedRows,
        ];
    }

    /** @return array{minutes: int|null, stale: bool, failed: bool} */
    private function freshness(SyncSetting $setting): array
    {
        $minutes = $setting->last_synced_at ? (int) $setting->last_synced_at->diffInMinutes(now(), true) : null;

        return [
            'minutes' => $minutes,
            'failed' => $setting->last_status === 'failed',
            'stale' => $setting->spreadsheet_id !== null
                && ($minutes === null || $minutes > config('dja.stale_after_minutes', 20)),
        ];
    }

    public function render()
    {
        $rows = null;
        $reviews = null;
        $sortirRows = null;
        $unplannedCollectRows = collect();
        $stats = ['total' => 0, 'stations' => 0, 'aircraft' => 0, 'latest' => null];

        if ($this->activeTab === 'data') {
            $rows = $this->dataQuery()
                ->with(['woLogs', 'dmiLogs', 'nsrdiLogs', 'cmlLogs'])
                ->withCount(['woLogs', 'dmiLogs', 'nsrdiLogs', 'cmlLogs'])
                ->orderByDesc('date')
                ->orderBy('station')
                ->orderBy('id')
                ->scrollPaginate($this->perPage);

            $filtered = $this->dataQuery();
            $stats = [
                'total' => (clone $filtered)->count(),
                'stations' => (clone $filtered)->whereNotNull('station')->distinct()->count('station'),
                'aircraft' => (clone $filtered)->distinct()->count('aircraft_registration'),
                'latest' => (clone $filtered)->max('date'),
            ];
        } elseif ($this->activeTab === 'sortir') {
            if ($this->sortirKind === 'unplanned_collect') {
                $uWo = WoLog::whereNull('dja_id')->where('is_submitted', false)->orderByDesc('id')->limit(100)->get()
                    ->map(fn ($l) => (object) [
                        'token' => 'wo:'.$l->id,
                        'kind' => 'WO',
                        'doc_no' => $l->wo_number,
                        'ac_reg' => $l->aircraft_registration,
                        'station' => $l->act_station ?: $l->plan_station,
                        'description' => $l->description,
                        'status' => $l->status,
                        'date' => $l->date?->format('d M Y'),
                    ]);
                $uDmi = DmiLog::whereNull('dja_id')->where('is_submitted', false)->orderByDesc('id')->limit(100)->get()
                    ->map(fn ($l) => (object) [
                        'token' => 'dmi:'.$l->id,
                        'kind' => 'DMI',
                        'doc_no' => $l->dmi_number,
                        'ac_reg' => $l->aircraft_registration,
                        'station' => $l->act_station ?: $l->plan_station,
                        'description' => $l->description,
                        'status' => $l->status,
                        'date' => $l->date?->format('d M Y'),
                    ]);
                $unplannedCollectRows = $uWo->concat($uDmi);
            } else {
                $sortirRows = $this->sortirQuery()
                    ->with('decider')
                    ->orderByRaw('CASE WHEN decision IS NULL THEN 0 ELSE 1 END')
                    ->orderByDesc('last_seen_at')
                    ->orderBy('id')
                    ->scrollPaginate($this->perPage);
            }
        } elseif ($this->activeTab === 'review') {
            $reviews = $this->reviewQuery()->with('decider')->orderByDesc('last_seen_at')->orderBy('id')->scrollPaginate($this->perPage);
        }

        $setting = SyncSetting::for(SyncSetting::Dja);
        $newWoSortir = DjaSyncReview::whereNull('decision')->where('kind', 'wo')->count();
        $newDmiSortir = DjaSyncReview::whereNull('decision')->where('kind', 'dmi')->count();
        $unplannedCollectCount = WoLog::whereNull('dja_id')->where('is_submitted', false)->count()
            + DmiLog::whereNull('dja_id')->where('is_submitted', false)->count();
        $quickFilterData = $this->isQuickFilterOpen ? $this->buildQuickFilterData() : null;

        return view('livewire.modules.daily-job-assigment.index', [
            'syncSetting' => $setting,
            'freshness' => $this->freshness($setting),
            'rows' => $rows,
            'reviews' => $reviews,
            'sortirRows' => $sortirRows,
            'unplannedCollectRows' => $unplannedCollectRows,
            'stats' => $stats,
            'newSortirCounts' => [
                'wo' => $newWoSortir,
                'dmi' => $newDmiSortir,
                'total' => $newWoSortir + $newDmiSortir,
                'unplanned_collect' => $unplannedCollectCount,
            ],
            'reviewCounts' => [
                'review' => DjaSyncReview::whereNull('decision')->where('bucket', 'review')->count(),
                'reject' => DjaSyncReview::whereNull('decision')->where('bucket', 'reject')->count(),
                'decided' => DjaSyncReview::whereNotNull('decision')->count(),
            ],
            'quickFilterData' => $quickFilterData,
            'savedFilterCounts' => [
                'wo' => DjaDescriptionFilter::where('kind', 'wo')->where('is_active', true)->count(),
                'dmi' => DjaDescriptionFilter::where('kind', 'dmi')->where('is_active', true)->count(),
            ],
            'importedDjaCounts' => [
                'wo' => $this->importedDjaQueryForKind('wo')->count(),
                'dmi' => $this->importedDjaQueryForKind('dmi')->count(),
            ],
            'canReview' => $this->canReview(),
            'canManage' => ModulePermissionService::canManage(auth()->user(), 'dja'),
            'canViewJobs' => ModulePermissionService::canView(auth()->user(), 'jobs'),
        ])->layout('components.layouts.app', ['title' => 'Daily Job Assignment']);
    }
}
