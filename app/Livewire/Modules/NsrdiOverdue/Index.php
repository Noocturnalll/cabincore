<?php

namespace App\Livewire\Modules\NsrdiOverdue;

use App\Exports\NsrdiOverdueExport;
use App\Exports\SpecialistProjectExport;
use App\Models\Aoc;
use App\Models\Ims\Category;
use App\Models\Ims\Item;
use App\Models\Ims\Location;
use App\Models\Ims\Stock;
use App\Models\Ims\Unit;
use App\Models\NsrdiOverdue;
use App\Services\Acsc\AcscRotationStatusService;
use App\Services\Auth\RbacTierService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Nsrdi\NsrdiOverdueSync;
use App\Support\ChunkUploadResolver;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    use WithFileUploads, WithPagination;

    public $activeTab = 'open';

    public $isImportModalOpen = false;

    public $isEditModalOpen = false;

    #[Locked]
    public $selectedId = null;

    public $editStatus = 'Open';

    public $editStatusFinal = '';

    public $editRemarks = '';

    public $file;

    public string $chunkToken = '';

    public string $chunkFilename = '';

    /** @var array<string, mixed>|null result of analyzing / importing the chosen file */
    public ?array $analysis = null;

    public bool $importDone = false;

    public $search = '';

    public $filterOperator = '';

    public $filterMonthDue = '';

    public $filterAcStatus = '';

    public $filterArea = '';

    public $filterStatusFinal = '';

    public bool $showPivotMatrix = true;

    public $sortBy = 'due_date_asc';

    // IMS Integration State
    public bool $isImsModalOpen = false;

    public ?string $selectedPartNumber = null;

    public ?Item $selectedImsItem = null;

    // Quick Register Part into IMS
    public bool $isQuickRegisterModalOpen = false;

    public string $newPartNumber = '';

    public string $newName = '';

    public string $newDescription = '';

    public ?int $newCategoryId = null;

    public ?int $newUnitId = null;

    public ?int $newLocationId = null;

    public int $newInitialStock = 0;

    public function mount(NsrdiOverdueSync $sync): void
    {
        if (NsrdiOverdueSync::scopeOpen(NsrdiOverdue::query())->exists()) {
            $sync->closeFromBank();
        }
    }

    public function setTab(string $tab)
    {
        $this->activeTab = in_array($tab, ['open', 'closed', 'all'], true) ? $tab : 'open';
        $this->resetPage();
    }

    public function togglePivotMatrix(): void
    {
        $this->showPivotMatrix = ! $this->showPivotMatrix;
    }

    public function filterByPivot(string $type, string $aoc, string $value): void
    {
        if ($aoc === 'GRAND TOTAL' || $aoc === 'TOTAL') {
            $this->filterOperator = '';
        } elseif ($aoc === 'OTHER') {
            $this->filterOperator = '__OTHER__';
        } else {
            $this->filterOperator = $aoc;
        }

        if ($type === 'month') {
            $this->filterStatusFinal = '';
            $this->filterMonthDue = $value !== 'Total' ? $value : '';
        } elseif ($type === 'status') {
            $this->filterMonthDue = '';
            $this->filterStatusFinal = $value !== 'Total' ? $value : '';
        }
        $this->activeTab = 'open';
        $this->resetPage();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFilterOperator()
    {
        $this->resetPage();
    }

    public function updatingFilterMonthDue()
    {
        $this->resetPage();
    }

    public function updatingFilterAcStatus()
    {
        $this->resetPage();
    }

    public function updatingFilterArea()
    {
        $this->resetPage();
    }

    public function updatingFilterStatusFinal()
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'filterOperator', 'filterMonthDue', 'filterAcStatus', 'filterArea', 'filterStatusFinal']);
        $this->resetPage();
    }

    public function updatingSortBy()
    {
        $this->resetPage();
    }

    public function openEditModal($id)
    {
        $overdue = NsrdiOverdue::findOrFail($id);
        $this->selectedId = $overdue->id;
        $this->editStatus = $overdue->status ?? 'Open';
        $this->editStatusFinal = $overdue->status_final ?? '';
        $this->editRemarks = $overdue->remarks ?? '';
        $this->isEditModalOpen = true;
    }

    public function updateOverdue()
    {
        RbacTierService::authorizeWrite();

        if (! $this->selectedId) {
            return;
        }

        $overdue = NsrdiOverdue::findOrFail($this->selectedId);

        $data = [
            'status' => $this->editStatus,
            'status_final' => $this->editStatusFinal,
            'remarks' => $this->editRemarks,
        ];

        if (strtolower(trim((string) $this->editStatus)) === 'closed') {
            if (! $overdue->closed_at) {
                $data['closed_at'] = now();
            }
            if (! $overdue->closed_via) {
                $data['closed_via'] = 'manual';
            }
        } else {
            $data['closed_at'] = null;
            $data['closed_via'] = null;
            $data['bank_ref'] = null;
        }

        $overdue->update($data);

        $this->isEditModalOpen = false;
        $this->selectedId = null;
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Data NSRDI Overdue berhasil diperbarui.']);
    }

    /** What importing the chosen file would do: counts and the documents the data bank would close. Nothing is written. */
    public function analyzeFile(NsrdiOverdueSync $sync): void
    {
        RbacTierService::authorizeWrite();

        $source = $this->resolveImportSource();
        if ($source === null) {
            return;
        }

        try {
            @ini_set('memory_limit', '1024M');
            @set_time_limit(300);
            $this->importDone = false;
            $this->analysis = $sync->analyze($source['path']);
        } catch (\Throwable $e) {
            $this->analysis = null;
            $this->addError('file', 'File tidak bisa dibaca: '.$e->getMessage());
        }
    }

    public function updatedFile(): void
    {
        $this->analysis = null;
        $this->importDone = false;
        $this->resetErrorBag('file');
    }

    public function updatedChunkToken(): void
    {
        $this->analysis = null;
        $this->importDone = false;
        $this->resetErrorBag('file');
    }

    public function importData(NsrdiOverdueSync $sync): void
    {
        RbacTierService::authorizeWrite();

        $source = $this->resolveImportSource();
        if ($source === null) {
            return;
        }

        try {
            @ini_set('memory_limit', '1024M');
            @set_time_limit(300);
            $report = $sync->apply($source['path']);
            // documents that were already in the list and have been closed in the bank since
            $later = $sync->closeFromBank();
            $report['closed_by_bank'] = array_merge($report['closed_by_bank'], $later);
            $sync->tagClosedFromBank();
            app(DashboardSummarySyncService::class)->invalidateAll();

            $this->analysis = $report;
            $this->importDone = true;
            $this->file = null;
            $this->chunkToken = '';
            $this->chunkFilename = '';
            $closed = count($report['closed_by_bank']);
            $this->dispatch('notify', ['icon' => 'success', 'message' => "{$report['created']} baru, {$report['updated']} diperbarui, {$closed} ditutup otomatis dari Bank Data / Daily Report.", 'timer' => 6000]);
        } catch (\Throwable $e) {
            $this->addError('file', 'Terjadi kesalahan saat mengimport data: '.$e->getMessage());
        } finally {
            if ($source['cleanup'] && is_file($source['path'])) {
                @unlink($source['path']);
            }
        }
    }

    public function closeImportModal(): void
    {
        if (trim($this->chunkToken) !== '') {
            $resolved = ChunkUploadResolver::resolveForUser($this->chunkToken, (int) auth()->id());
            if ($resolved !== null && is_file($resolved['path'])) {
                @unlink($resolved['path']);
            }
        }

        $this->isImportModalOpen = false;
        $this->analysis = null;
        $this->importDone = false;
        $this->file = null;
        $this->chunkToken = '';
        $this->chunkFilename = '';
        $this->resetErrorBag();
    }

    /**
     * @return array{path: string, cleanup: bool}|null
     */
    private function resolveImportSource(): ?array
    {
        if (trim($this->chunkToken) !== '') {
            $resolved = ChunkUploadResolver::resolveForUser($this->chunkToken, (int) auth()->id());
            if ($resolved === null) {
                $this->chunkToken = '';
                $this->chunkFilename = '';
                $this->dispatch('nsrdi-chunk-reset');
                $this->addError('file', 'File unggahan sementara tidak ditemukan di server. Silakan pilih file ulang.');

                return null;
            }

            return ['path' => $resolved['path'], 'cleanup' => true];
        }

        $this->validate(['file' => 'required|file|extensions:xlsx,xls,xlsm,csv|max:51200'], [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.extensions' => 'Format file harus xlsx, xls, xlsm, atau csv.',
            'file.max' => 'Ukuran file melebihi batas maksimal 50 MB.',
        ]);

        return ['path' => $this->file->getRealPath(), 'cleanup' => false];
    }

    /** Close every open document that the data bank / Daily Report has closed. */
    public function syncData(NsrdiOverdueSync $sync): void
    {
        RbacTierService::authorizeWrite();

        $closed = $sync->closeFromBank();
        $tagged = $sync->tagClosedFromBank();

        if ($closed !== [] || $tagged > 0) {
            app(DashboardSummarySyncService::class)->invalidateAll();
        }

        $this->dispatch('notify', ['icon' => 'success', 'message' => count($closed).' dokumen ditutup dari Bank Data / Daily Report'.($tagged ? " ({$tagged} catatan lama dilengkapi tanggal closenya)" : '').'.']);
    }

    public function exportData()
    {
        return Excel::download(
            new NsrdiOverdueExport(
                $this->search,
                $this->activeTab,
                $this->filterOperator,
                $this->filterMonthDue,
                $this->filterAcStatus,
                $this->filterArea,
                $this->filterStatusFinal
            ),
            'NSRDI Overdue '.str_replace(['_', '-'], ' ', $this->activeTab).' '.date('Y-m-d').'.xlsx',
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    public function showImsDetail(string $partNumber): void
    {
        $this->selectedPartNumber = strtoupper(trim($partNumber));
        $this->selectedImsItem = Item::with(['stocks.location', 'category', 'unit', 'location'])
            ->where('part_number', $this->selectedPartNumber)
            ->first();

        if (! $this->selectedImsItem) {
            $this->openQuickRegisterIms($this->selectedPartNumber);

            return;
        }

        $this->isImsModalOpen = true;
    }

    public function closeImsModal(): void
    {
        $this->isImsModalOpen = false;
        $this->selectedPartNumber = null;
        $this->selectedImsItem = null;
    }

    public function openQuickRegisterIms(string $partNumber, ?int $overdueId = null): void
    {
        $this->newPartNumber = strtoupper(trim($partNumber));
        $this->newName = '';
        $this->newDescription = '';

        if ($overdueId) {
            $overdue = NsrdiOverdue::find($overdueId);
            if ($overdue) {
                $this->newName = substr((string) ($overdue->description ?: "Part {$partNumber}"), 0, 100);
                $this->newDescription = (string) ($overdue->description ?? '');
            }
        }

        if (! $this->newName) {
            $this->newName = "Part {$this->newPartNumber}";
        }

        $this->newCategoryId = Category::where('is_active', true)->first()?->id;
        $this->newUnitId = Unit::where('is_active', true)->first()?->id;
        $this->newLocationId = Location::where('is_active', true)->first()?->id;
        $this->newInitialStock = 0;

        $this->isImsModalOpen = false;
        $this->isQuickRegisterModalOpen = true;
    }

    public function closeQuickRegisterModal(): void
    {
        $this->isQuickRegisterModalOpen = false;
        $this->newPartNumber = '';
        $this->newName = '';
        $this->newDescription = '';
        $this->newCategoryId = null;
        $this->newUnitId = null;
        $this->newLocationId = null;
        $this->newInitialStock = 0;
        $this->resetValidation();
    }

    public function saveQuickRegisterIms(): void
    {
        RbacTierService::authorizeWrite();

        $this->validate([
            'newPartNumber' => 'required|string|max:100|unique:ims_items,part_number',
            'newName' => 'required|string|max:255',
            'newCategoryId' => 'required|exists:ims_categories,id',
            'newUnitId' => 'required|exists:ims_units,id',
            'newLocationId' => 'nullable|exists:ims_locations,id',
            'newInitialStock' => 'nullable|integer|min:0',
        ], [
            'newPartNumber.required' => 'Part number wajib diisi.',
            'newPartNumber.unique' => 'Part number sudah terdaftar di IMS.',
            'newName.required' => 'Nama part wajib diisi.',
            'newCategoryId.required' => 'Pilih kategori IMS.',
            'newUnitId.required' => 'Pilih satuan (unit).',
        ]);

        $cleanPn = strtoupper(trim($this->newPartNumber));

        $item = Item::create([
            'part_number' => $cleanPn,
            'name' => trim($this->newName),
            'description' => trim($this->newDescription ?: $this->newName),
            'category_id' => $this->newCategoryId,
            'unit_id' => $this->newUnitId,
            'default_location_id' => $this->newLocationId,
            'is_active' => true,
            'tracking_type' => 'quantity',
            'created_by' => auth()->id(),
        ]);

        if ($this->newLocationId && (int) $this->newInitialStock > 0) {
            Stock::create([
                'item_id' => $item->id,
                'location_id' => $this->newLocationId,
                'qty_on_hand' => (int) $this->newInitialStock,
                'qty_reserved' => 0,
            ]);
        }

        $this->closeQuickRegisterModal();
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Part {$cleanPn} berhasil didaftarkan ke IMS!",
        ]);
    }

    public function render()
    {
        $tableAgg = NsrdiOverdue::visibleInTable()
            ->selectRaw("COUNT(*) as all_cnt, SUM(CASE WHEN LOWER(status) = 'closed' THEN 1 ELSE 0 END) as closed_cnt")
            ->first();
        $allCount = (int) ($tableAgg->all_cnt ?? 0);
        $closedCount = (int) ($tableAgg->closed_cnt ?? 0);

        $openAgg = NsrdiOverdueSync::scopeOpen(NsrdiOverdue::query())
            ->selectRaw('COUNT(*) as open_cnt, SUM(CASE WHEN due_date IS NOT NULL AND DATE(due_date) < ? THEN 1 ELSE 0 END) as overdue_cnt', [now()->toDateString()])
            ->first();
        $openCount = (int) ($openAgg->open_cnt ?? 0);
        $overduePassCount = (int) ($openAgg->overdue_cnt ?? 0);

        $operators = NsrdiOverdue::visibleInTable()
            ->whereNotNull('operator')
            ->where('operator', '!=', '')
            ->distinct()
            ->pluck('operator')
            ->sort()
            ->values();

        $availableMonthDues = NsrdiOverdue::visibleInTable()
            ->whereNotNull('month_due')
            ->where('month_due', '!=', '')
            ->distinct()
            ->orderBy('month_due')
            ->pluck('month_due')
            ->values();

        $availableStatusFinals = NsrdiOverdue::whereNotNull('status_final')
            ->where('status_final', '!=', '')
            ->distinct()
            ->orderBy('status_final')
            ->pluck('status_final')
            ->values();

        $rotationSnapshot = app(AcscRotationStatusService::class)->getSnapshot();
        $hasRotation = (bool) ($rotationSnapshot['has_rotation'] ?? false);

        $dbAcStatuses = NsrdiOverdue::visibleInTable()
            ->whereNotNull('ac_status')
            ->where('ac_status', '!=', '')
            ->distinct()
            ->orderBy('ac_status')
            ->pluck('ac_status')
            ->map(fn ($v) => strtoupper(trim((string) $v)));

        if ($hasRotation) {
            $normalizeCode = static function (string $val): string {
                $upper = strtoupper(trim($val));

                return match ($upper) {
                    'STBY' => 'STANDBY',
                    'MAINT' => 'MAINTENANCE',
                    default => $upper,
                };
            };

            $liveCodes = collect($rotationSnapshot['statuses'] ?? [])
                ->map(fn (array $entry): string => $normalizeCode((string) ($entry['code'] ?? ($entry['status'] ?? ''))));

            $availableAcStatuses = collect(['OPERATE', 'STANDBY', 'MAINTENANCE', 'AOG', 'GROUNDED', 'DEREG'])
                ->merge($liveCodes)
                ->merge($dbAcStatuses->map($normalizeCode))
                ->push('NON_ROTATION')
                ->filter()
                ->unique()
                ->values();
        } else {
            $availableAcStatuses = collect(['OPERATE', 'MAINT'])
                ->merge($dbAcStatuses)
                ->filter()
                ->unique()
                ->values();
        }

        $availableAreas = NsrdiOverdue::visibleInTable()
            ->whereNotNull('area')
            ->where('area', '!=', '')
            ->distinct()
            ->orderBy('area')
            ->pluck('area')
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique()
            ->values();

        // ── Sheet1 Pivot Calculation: Active Open Overdue distribution (SQL Aggregated) ──
        $pivotMonthCols = ['10. OCT', '11. NOV', '12. DEC', 'X1. JAN'];
        foreach ($availableMonthDues as $md) {
            if (! in_array($md, $pivotMonthCols, true)) {
                $pivotMonthCols[] = $md;
            }
        }

        $pivotStatusCols = ['WAITING PARTS PMA', 'WAITING PARTS PO/RO', 'WAITING PERFORM'];
        foreach ($availableStatusFinals as $sf) {
            $upperSf = strtoupper(trim((string) $sf));
            if (! in_array($upperSf, $pivotStatusCols, true) && $upperSf !== '') {
                $pivotStatusCols[] = $upperSf;
            }
        }

        $standardAocs = Aoc::activeCodes();

        // 1. Pivot Month-Due Matrix (Count of Open Overdue by Month)
        $monthMatrix = [];
        $monthColTotals = array_fill_keys($pivotMonthCols, 0);
        foreach ($standardAocs as $aoc) {
            $monthMatrix[$aoc] = array_fill_keys($pivotMonthCols, 0);
            $monthMatrix[$aoc]['total'] = 0;
        }
        $monthGrandTotal = 0;

        $monthAggRows = NsrdiOverdueSync::scopeOpen(NsrdiOverdue::query())
            ->whereNotNull('month_due')
            ->where('month_due', '!=', '')
            ->selectRaw('operator, month_due, COUNT(*) as cnt')
            ->groupBy('operator', 'month_due')
            ->get();

        foreach ($monthAggRows as $row) {
            $aoc = strtoupper(trim((string) $row->operator));
            if (! in_array($aoc, $standardAocs, true)) {
                $aoc = 'OTHER';
                if (! isset($monthMatrix['OTHER'])) {
                    $monthMatrix['OTHER'] = array_fill_keys($pivotMonthCols, 0);
                    $monthMatrix['OTHER']['total'] = 0;
                }
            }
            $md = trim((string) $row->month_due);
            $cnt = (int) $row->cnt;
            if ($md && isset($monthMatrix[$aoc][$md])) {
                $monthMatrix[$aoc][$md] += $cnt;
                $monthMatrix[$aoc]['total'] += $cnt;
                $monthColTotals[$md] += $cnt;
                $monthGrandTotal += $cnt;
            }
        }

        // 2. Pivot Status-Final Matrix (Count by Holding/Action Category)
        $statusMatrix = [];
        $statusColTotals = array_fill_keys($pivotStatusCols, 0);
        foreach ($standardAocs as $aoc) {
            $statusMatrix[$aoc] = array_fill_keys($pivotStatusCols, 0);
            $statusMatrix[$aoc]['total'] = 0;
        }
        $statusGrandTotal = 0;

        $statusAggRows = NsrdiOverdueSync::scopeOpen(NsrdiOverdue::query())
            ->whereNotNull('status_final')
            ->where('status_final', '!=', '')
            ->selectRaw('operator, status_final, COUNT(*) as cnt')
            ->groupBy('operator', 'status_final')
            ->get();

        foreach ($statusAggRows as $row) {
            $aoc = strtoupper(trim((string) $row->operator));
            if (! in_array($aoc, $standardAocs, true)) {
                $aoc = 'OTHER';
                if (! isset($statusMatrix['OTHER'])) {
                    $statusMatrix['OTHER'] = array_fill_keys($pivotStatusCols, 0);
                    $statusMatrix['OTHER']['total'] = 0;
                }
            }
            $sf = strtoupper(trim((string) $row->status_final));
            $cnt = (int) $row->cnt;
            if ($sf && isset($statusMatrix[$aoc][$sf])) {
                $statusMatrix[$aoc][$sf] += $cnt;
                $statusMatrix[$aoc]['total'] += $cnt;
                $statusColTotals[$sf] += $cnt;
                $statusGrandTotal += $cnt;
            }
        }

        $query = NsrdiOverdueSync::applyTableFilters(
            NsrdiOverdue::visibleInTable(),
            (string) $this->activeTab,
            [
                'operator' => $this->filterOperator,
                'monthDue' => $this->filterMonthDue,
                'acStatus' => $this->filterAcStatus,
                'area' => $this->filterArea,
                'statusFinal' => $this->filterStatusFinal,
                'search' => $this->search,
            ],
            $standardAocs,
            $rotationSnapshot
        );

        if ($this->sortBy === 'due_date_asc') {
            $query->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END, due_date ASC');
        } else {
            $query->latest('id');
        }

        $paginatedLogs = $query->scrollPaginate(25);

        $acStatusMap = [];
        foreach ($paginatedLogs as $log) {
            $acStatusMap[$log->id] = NsrdiOverdueSync::resolveLiveAcStatus(
                $log->aircraft_registration,
                $log->ac_status,
                $rotationSnapshot
            );
        }

        // Preload IMS items for part numbers in current page
        $partNumbers = $paginatedLogs->pluck('part_number')
            ->filter()
            ->map(fn ($p) => strtoupper(trim((string) $p)))
            ->unique()
            ->values();

        $imsItems = Item::with(['stocks.location', 'category', 'unit', 'location'])
            ->whereIn('part_number', $partNumbers)
            ->get()
            ->keyBy(fn ($item) => strtoupper(trim($item->part_number)));

        return view('livewire.modules.nsrdi-overdue.index', [
            'logs' => $paginatedLogs,
            'imsItems' => $imsItems,
            'imsCategories' => Category::where('is_active', true)->orderBy('name')->get(),
            'imsUnits' => Unit::where('is_active', true)->orderBy('name')->get(),
            'imsLocations' => Location::where('is_active', true)->orderBy('name')->get(),
            'openCount' => $openCount,
            'closedCount' => $closedCount,
            'allCount' => $allCount,
            'overduePassCount' => $overduePassCount,
            'operators' => $operators,
            'availableMonthDues' => $availableMonthDues,
            'availableAcStatuses' => $availableAcStatuses,
            'availableAreas' => $availableAreas,
            'availableStatusFinals' => $availableStatusFinals,
            'monthMatrix' => $monthMatrix,
            'monthColTotals' => $monthColTotals,
            'monthGrandTotal' => $monthGrandTotal,
            'pivotMonthCols' => $pivotMonthCols,
            'statusMatrix' => $statusMatrix,
            'statusColTotals' => $statusColTotals,
            'statusGrandTotal' => $statusGrandTotal,
            'pivotStatusCols' => $pivotStatusCols,
            'standardAocs' => $standardAocs,
            'acStatusMap' => $acStatusMap,
            'rotationSnapshot' => $rotationSnapshot,
        ])->layout('components.layouts.app', ['title' => 'NSRDI Overdue']);
    }
}
