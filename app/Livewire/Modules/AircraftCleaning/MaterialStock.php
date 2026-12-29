<?php

namespace App\Livewire\Modules\AircraftCleaning;

use App\Exports\AiecStockAllStationCompareExport;
use App\Exports\AiecStockMaterialExport;
use App\Exports\AiecStockMatrixExport;
use App\Exports\SpecialistProjectExport;
use App\Helpers\RoleHelper;
use App\Models\AiecDailyStockLog;
use App\Models\AiecMaterial;
use App\Models\AiecMaterialUsage;
use App\Models\AiecStationStock;
use App\Models\Aircraft;
use App\Models\CbmStation;
use App\Models\RosterEntry;
use App\Services\Aiec\AiecStockService;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use App\Services\Auth\StationScopeService;
use App\Support\SchemaCache;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;

class MaterialStock extends Component
{
    use WithPagination;

    public const CLEANING_TYPES = ['Transit', 'GCI', 'DCI', 'DCE', 'LGT', 'Other'];

    public const UNIT_OPTIONS = ['EA', 'LT', 'BOTTLE', 'KG', 'LEMBAR', 'PCS', 'SET', 'ROLL', 'BOX'];

    #[Url(as: 'tab')]
    public string $activeTab = 'stock';

    #[Url(as: 'sta')]
    public string $station = '';

    public string $stockSearch = '';

    public string $stockCriteriaFilter = '';

    public string $logDate = '';

    public string $updateMode = 'closing'; // 'stock_in' | 'closing'

    /** @var array<int|string, array{qty: string, usage_qty?: string, available_qty?: float, initial_qty?: string, initial_usage_qty?: string, add_qty?: string, is_nil?: bool, note: string}> */
    public array $stockEdits = [];

    public int $editVersion = 0;

    /** @var array<string, string> */
    public array $addMaterialSelection = [];

    // Station row quick-edit modal (qty + note for mobile/single row/matrix cell)
    public bool $isRowModalOpen = false;

    #[Locked]
    public ?int $editStockId = null;

    #[Locked]
    public string $rowEditStation = '';

    #[Locked]
    public ?int $editRowMaterialId = null;

    public string $rowEditName = '';

    public string $rowEditPartNumber = '';

    public string $rowEditUnit = 'EA';

    public string $rowEditQty = '0';

    public string $rowEditUsageQty = '0';

    public float $rowEditAvailable = 0.0;

    public bool $rowEditIsNil = false;

    public string $rowEditNote = '';

    // WhatsApp report modal
    public bool $isWhatsappModalOpen = false;

    public string $whatsappReportDate = '';

    public string $whatsappText = '';

    // Aircraft usage quick-entry & log filters
    public string $usagePeriod = 'monthly';

    public string $usageSearch = '';

    public string $usageDate = '';

    public string $usageAircraft = '';

    public string $usageCleaningType = 'GCI';

    public string $usageShift = '';

    public string $usageNotes = '';

    /** @var array<int, array{criteria: string, material_id: string, qty: string}> */
    public array $usageRows = [];

    // Usage edit modal
    public bool $isUsageModalOpen = false;

    #[Locked]
    public ?int $editUsageId = null;

    public string $editUsageDate = '';

    public string $editUsageAircraft = '';

    public string $editUsageCleaningType = 'GCI';

    public string $editUsageMaterialId = '';

    public string $editUsageQty = '';

    public string $editUsageShift = '';

    public string $editUsageNotes = '';

    // Item Master modal & search
    public string $masterSearch = '';

    public string $masterCriteriaFilter = '';

    // All-STA comparison filters
    public string $comparePeriod = 'monthly';

    public string $compareCriteriaFilter = '';

    public string $compareMaterialId = '';

    public string $compareSearch = '';

    // Item x STA matrix filters
    public string $matrixMetric = 'stock';

    public string $matrixPeriod = 'monthly';

    public string $matrixCriteriaFilter = '';

    public string $matrixKorhubFilter = '';

    public string $matrixSearch = '';

    public bool $matrixOnlyFilledStations = false;

    public bool $matrixOnlyNonZeroItems = false;

    public bool $isMasterModalOpen = false;

    #[Locked]
    public ?int $editMasterId = null;

    public string $masterCriteria = 'GENERAL PART';

    public string $masterNewCriteria = '';

    public string $masterName = '';

    public string $masterPartNumber = '';

    public string $masterUnit = 'EA';

    public string $masterMinStock = '0';

    public string $masterDefaultNote = '';

    public string $masterSortOrder = '100';

    public bool $masterIsActive = true;

    public bool $masterAlsoAddToStation = false;

    /** @var array<int, string>|null */
    private ?array $cachedAvailableStations = null;

    public function mount(AiecStockService $service): void
    {
        $user = auth()->user();
        ModulePermissionService::authorizeView($user, 'cleaning_materials');

        $validTabs = $this->canCompareAllStations($this->allowedStations())
            ? ['stock', 'matrix', 'usage', 'compare', 'master']
            : ['stock', 'usage', 'master'];

        if (! in_array($this->activeTab, $validTabs, true)) {
            $this->activeTab = 'stock';
        }

        if ($this->logDate === '') {
            $this->logDate = now()->toDateString();
        }
        if ($this->whatsappReportDate === '') {
            $this->whatsappReportDate = now()->toDateString();
        }
        if ($this->usageDate === '') {
            $this->usageDate = now()->toDateString();
        }
        if ($this->usageRows === []) {
            $this->usageRows = [
                ['criteria' => 'CHEMICAL', 'material_id' => '', 'qty' => ''],
            ];
        }

        $this->resolveStation($service);
    }

    public function setUpdateMode(string $mode): void
    {
        if (in_array($mode, ['closing', 'stock_in'], true)) {
            $this->updateMode = $mode;
            $this->loadStockEdits();
        }
    }

    public function goToStockInMode(?string $stationCode = null, ?AiecStockService $service = null): void
    {
        if ($stationCode !== null && trim($stationCode) !== '') {
            $target = strtoupper(trim($stationCode));
            $this->assertStationAllowed($target);
            if ($target !== $this->station) {
                $this->station = $target;
                $this->resolveStation($service ?? app(AiecStockService::class));
            }
        }

        $this->closeRowModal();
        $this->activeTab = 'stock';
        $this->updateMode = 'stock_in';
        $this->loadStockEdits();
        $this->resetAllPagination();
    }

    private function dispatchEmptyStockWarning(?string $itemName = null): void
    {
        $label = trim((string) ($itemName ?? ''));
        $subject = $label !== '' ? "Item {$label}" : 'Item ini';

        $this->dispatch('swal:modal', [
            'icon' => 'warning',
            'title' => 'Stok Belum Tersedia (Opening & Stock In = 0)',
            'text' => "{$subject} memiliki Opening = 0 dan Stock In = 0. Silakan isi + Penambahan Stock In terlebih dahulu sebelum mengisi Kepake (Usage).",
            'confirmButtonText' => 'Mengerti',
        ]);
    }

    public function updatedLogDate(): void
    {
        if ($this->logDate === '') {
            $this->logDate = now()->toDateString();
        }
        $this->loadStockEdits();
    }

    public function setTab(string $tab): void
    {
        $validTabs = $this->canCompareAllStations($this->allowedStations())
            ? ['stock', 'matrix', 'usage', 'compare', 'master']
            : ['stock', 'usage', 'master'];

        if (in_array($tab, $validTabs, true)) {
            $this->activeTab = $tab;
            $this->resetAllPagination();
        }
    }

    public function setMatrixMetric(string $metric): void
    {
        if (in_array($metric, ['stock', 'usage', 'stock_in'], true)) {
            $this->matrixMetric = $metric;
        }
    }

    public function updatedStation(AiecStockService $service): void
    {
        $this->station = strtoupper(trim($this->station));
        $this->resolveStation($service);
        $this->resetAllPagination();
    }

    public function updatedUsagePeriod(): void
    {
        $this->resetAllPagination();
    }

    public function updatedUsageSearch(): void
    {
        $this->resetAllPagination();
    }

    public function updatedMasterSearch(): void
    {
        $this->resetAllPagination();
    }

    public function updatedMasterCriteriaFilter(): void
    {
        $this->resetAllPagination();
    }

    public function updatedComparePeriod(): void
    {
        $this->resetPage();
    }

    public function updatedCompareCriteriaFilter(): void
    {
        if ($this->compareMaterialId !== '') {
            $mat = AiecMaterial::find((int) $this->compareMaterialId);
            if (! $mat || ($this->compareCriteriaFilter !== '' && strtoupper((string) $mat->criteria) !== strtoupper(trim($this->compareCriteriaFilter)))) {
                $this->compareMaterialId = '';
            }
        }
        $this->resetPage();
    }

    public function updatedCompareMaterialId(): void
    {
        $this->resetPage();
    }

    public function updatedCompareSearch(): void
    {
        $this->resetPage();
    }

    public function inspectStation(string $stationCode, AiecStockService $service): void
    {
        $this->assertStationAllowed($stationCode);
        $this->closeRowModal();
        $this->station = strtoupper(trim($stationCode));
        $this->resolveStation($service);
        $this->activeTab = 'stock';
        $this->resetAllPagination();
    }

    /**
     * @param  mixed  $value
     */
    public function updatedUsageRows($value, ?string $key = null): void
    {
        if ($key !== null && str_ends_with($key, '.criteria')) {
            [$index] = explode('.', $key);
            if (isset($this->usageRows[(int) $index])) {
                $this->usageRows[(int) $index]['material_id'] = '';
            }
        }
    }

    /**
     * @param  mixed  $value
     */
    public function updatedStockEdits($value, ?string $key = null): void
    {
        if ($key === null || ! str_contains($key, '.')) {
            return;
        }

        [$rowId, $field] = explode('.', $key, 2);
        if (! isset($this->stockEdits[$rowId])) {
            return;
        }

        $avail = (float) ($this->stockEdits[$rowId]['available_qty'] ?? 0.0);

        if ($field === 'is_nil') {
            if ($avail <= 0.0) {
                $this->stockEdits[$rowId]['is_nil'] = false;
                $this->stockEdits[$rowId]['qty'] = '0';
                $this->stockEdits[$rowId]['usage_qty'] = '0';

                return;
            }

            $isNil = (bool) $value;
            $this->stockEdits[$rowId]['is_nil'] = $isNil;
            if ($isNil) {
                $this->stockEdits[$rowId]['usage_qty'] = AiecMaterial::formatQty($avail);
                $this->stockEdits[$rowId]['qty'] = '0';
            } else {
                $this->stockEdits[$rowId]['usage_qty'] = '0';
                $this->stockEdits[$rowId]['qty'] = AiecMaterial::formatQty($avail);
            }

            return;
        }

        if ($field === 'usage_qty') {
            $rawUsed = max(0.0, AiecMaterial::parseDecimal($value));
            if ($avail <= 0.0) {
                $this->stockEdits[$rowId]['usage_qty'] = '0';
                $this->stockEdits[$rowId]['qty'] = '0';
                $this->stockEdits[$rowId]['is_nil'] = false;
                if ($rawUsed > 0.0) {
                    $this->dispatchEmptyStockWarning();
                }

                return;
            }

            $used = min($avail, $rawUsed);
            $closing = max(0.0, round($avail - $used, 2));
            $this->stockEdits[$rowId]['usage_qty'] = $used <= 0.0 ? '0' : AiecMaterial::formatQty($used);
            $this->stockEdits[$rowId]['qty'] = $closing <= 0.0 ? '0' : AiecMaterial::formatQty($closing);
            if ($closing > 0.0) {
                $this->stockEdits[$rowId]['is_nil'] = false;
            }

            return;
        }

        if ($field === 'qty') {
            $used = $avail <= 0.0
                ? 0.0
                : min($avail, max(0.0, AiecMaterial::parseDecimal($this->stockEdits[$rowId]['usage_qty'] ?? 0)));
            $closing = max(0.0, round($avail - $used, 2));
            $this->stockEdits[$rowId]['usage_qty'] = $used <= 0.0 ? '0' : AiecMaterial::formatQty($used);
            $this->stockEdits[$rowId]['qty'] = $closing <= 0.0 ? '0' : AiecMaterial::formatQty($closing);
        }
    }

    public function saveDailyUpdate(AiecStockService $service): void
    {
        $this->assertStationAllowed($this->station);
        $dateStr = $this->logDate !== '' ? $this->logDate : now()->toDateString();

        if ($this->updateMode === 'stock_in') {
            $updated = $service->recordDailyStockIn($this->station, $dateStr, $this->stockEdits, auth()->id());
            $this->loadStockEdits();
            $this->resetAllPagination();

            $msg = $updated > 0
                ? "Penambahan Stock In berhasil disimpan untuk {$updated} item di STA {$this->station} tanggal {$dateStr}."
                : "Tidak ada penambahan Stock In yang dicatat di STA {$this->station}.";
        } else {
            $hasEmptyUsageAttempt = false;
            foreach ($this->stockEdits as $rowId => $row) {
                $avail = (float) ($row['available_qty'] ?? 0.0);
                if ($avail <= 0.0 && AiecMaterial::parseDecimal($row['usage_qty'] ?? 0) > 0.0) {
                    $this->stockEdits[$rowId]['usage_qty'] = '0';
                    $this->stockEdits[$rowId]['qty'] = '0';
                    $this->stockEdits[$rowId]['is_nil'] = false;
                    $hasEmptyUsageAttempt = true;
                }
            }

            if ($hasEmptyUsageAttempt) {
                $this->dispatchEmptyStockWarning();

                return;
            }

            $updated = $service->recordDailyClosing(
                $this->station,
                $dateStr,
                $this->normalizedClosingRows(),
                auth()->id(),
                true
            );
            $this->loadStockEdits();
            $this->resetAllPagination();

            $msg = $updated > 0
                ? "Update stok akhir & kalkulasi usage berhasil disimpan untuk {$updated} item di STA {$this->station} tanggal {$dateStr}."
                : "Tidak ada perubahan stok di STA {$this->station}.";
        }

        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
    }

    public function saveAllStocks(AiecStockService $service): void
    {
        $this->saveDailyUpdate($service);
    }

    public function deleteDailyLog(int $logId, AiecStockService $service): void
    {
        $this->assertStationAllowed($this->station);

        $service->deleteDailyLog($logId, $this->station, auth()->id());
        $this->loadStockEdits();
        $this->resetPage('usagePage');

        $this->dispatch('notify', ['icon' => 'success', 'message' => "Catatan harian di STA {$this->station} berhasil dihapus dan saldo stok disesuaikan kembali."]);
    }

    public function exportExcel()
    {
        $this->assertStationAllowed($this->station);
        $dateStr = $this->logDate !== '' ? $this->logDate : now()->toDateString();
        [$fromDate, $toDate] = $this->usagePeriodBounds();
        $filename = 'AIEC Stock Material '.AiecStockService::formatStationLabel($this->station).' '.$dateStr.'.xlsx';

        return Excel::download(
            new AiecStockMaterialExport(
                $this->station,
                $dateStr,
                $fromDate,
                $toDate,
                $this->stockCriteriaFilter,
                $this->stockSearch
            ),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    public function exportCompareExcel()
    {
        $allowed = $this->allowedStations();
        abort_unless($this->canCompareAllStations($allowed), 403, 'Anda tidak memiliki akses perbandingan antar station.');

        $stations = $this->availableStations($allowed);
        [$fromDate, $toDate] = $this->periodBoundsFor($this->comparePeriod);
        $matId = $this->compareMaterialId !== '' ? (int) $this->compareMaterialId : null;
        $filename = "AIEC Compare All STA {$fromDate} to {$toDate}.xlsx";

        return Excel::download(
            new AiecStockAllStationCompareExport(
                $stations,
                $fromDate,
                $toDate,
                $this->compareCriteriaFilter,
                $matId,
                $this->compareSearch
            ),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    public function exportMatrixExcel()
    {
        $allowed = $this->allowedStations();
        abort_unless($this->canCompareAllStations($allowed), 403, 'Anda tidak memiliki akses matrix stok antar station.');

        $stations = $this->resolveMatrixStations($this->availableStations($allowed));
        [$fromDate, $toDate] = $this->periodBoundsFor($this->matrixPeriod);
        $metricSlug = match ($this->matrixMetric) {
            'usage' => 'Usage',
            'stock_in' => 'Stock-In',
            default => 'Stok',
        };
        $dateSuffix = $this->matrixMetric === 'stock'
            ? now()->toDateString()
            : "{$fromDate}-to-{$toDate}";
        $filename = 'AIEC Matrix '.str_replace(['_', '-'], ' ', $metricSlug).' All STA '.str_replace('-to-', ' to ', $dateSuffix).'.xlsx';

        return Excel::download(
            new AiecStockMatrixExport(
                $stations,
                $this->matrixMetric,
                $fromDate,
                $toDate,
                $this->matrixCriteriaFilter,
                $this->matrixSearch,
                $this->matrixOnlyFilledStations,
                $this->matrixOnlyNonZeroItems
            ),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    public function addItemFromDropdown(string $criteria, AiecStockService $service): void
    {
        $this->assertStationAllowed($this->station);

        $selected = trim((string) ($this->addMaterialSelection[$criteria] ?? ''));
        if ($selected === '') {
            return;
        }

        if ($selected === '__new__') {
            $this->addMaterialSelection[$criteria] = '';
            $this->openMasterModal(null, $criteria, true);

            return;
        }

        $materialId = (int) $selected;
        if ($materialId <= 0) {
            return;
        }

        $stock = $service->addMaterialToStation($this->station, $materialId, 0.0, null, auth()->id());
        $this->addMaterialSelection[$criteria] = '';
        $this->loadStockEdits();

        $name = $stock->material?->name ?? 'Item';
        $this->dispatch('notify', ['icon' => 'success', 'message' => "{$name} ditambahkan ke STA {$this->station}."]);
    }

    public function removeStockRow(int $stockId, AiecStockService $service): void
    {
        $this->assertStationAllowed($this->station);

        $service->removeStationStock($this->station, $stockId);
        unset($this->stockEdits[$stockId]);

        $this->dispatch('notify', ['icon' => 'success', 'message' => "Baris dihapus dari STA {$this->station}. Item tetap aman di Item Master."]);
    }

    public function syncMasterItems(AiecStockService $service): void
    {
        $this->assertStationAllowed($this->station);

        $added = $service->syncMissingMasterItems($this->station, auth()->id());
        $this->loadStockEdits();

        $msg = $added > 0
            ? "{$added} item baru dari Item Master ditambahkan ke STA {$this->station}."
            : "Seluruh item aktif dari Item Master sudah ada di STA {$this->station}.";

        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
    }

    public function openRowModal(int $stockId): void
    {
        $this->assertStationAllowed($this->station);

        $stock = AiecStationStock::with('material')
            ->where('station', $this->station)
            ->findOrFail($stockId);

        $dateStr = $this->logDate !== '' ? $this->logDate : now()->toDateString();
        $openingMap = app(AiecStockService::class)->resolveOpeningMap($this->station, $dateStr, collect([$stock]));
        $dailyLog = AiecDailyStockLog::query()
            ->where('station', $this->station)
            ->where('aiec_material_id', $stock->aiec_material_id)
            ->whereDate('log_date', $dateStr)
            ->first();

        $openingVal = $dailyLog ? (float) $dailyLog->opening_qty : ($openingMap[$stock->aiec_material_id] ?? (float) $stock->qty);
        $stockInVal = $dailyLog ? (float) $dailyLog->stock_in_qty : 0.0;
        $availVal = round($openingVal + $stockInVal, 2);
        $closingVal = $dailyLog && $dailyLog->closing_qty !== null ? (float) $dailyLog->closing_qty : $availVal;
        $usageVal = $dailyLog ? (float) $dailyLog->usage_qty : ($closingVal <= $availVal ? max(0.0, round($availVal - $closingVal, 2)) : 0.0);

        $this->resetValidation();
        $this->editStockId = $stock->id;
        $this->editRowMaterialId = (int) $stock->aiec_material_id;
        $this->rowEditStation = $this->station;
        $this->rowEditName = (string) ($stock->material?->name ?? '');
        $this->rowEditPartNumber = (string) ($stock->material?->part_number ?? '');
        $this->rowEditUnit = (string) ($stock->material?->unit ?? 'EA');
        $this->rowEditAvailable = $availVal;
        $this->rowEditQty = $closingVal <= 0.0 ? '0' : AiecMaterial::formatQty($closingVal);
        $this->rowEditUsageQty = $usageVal <= 0.0 ? '0' : AiecMaterial::formatQty($usageVal);
        $this->rowEditIsNil = false;
        $this->rowEditNote = (string) ($dailyLog?->note ?? $stock->note ?? '');
        $this->isRowModalOpen = true;
    }

    public function openMatrixCellModal(string $stationCode, int $materialId): void
    {
        $targetStation = strtoupper(trim($stationCode));
        $this->assertStationAllowed($targetStation);

        $material = AiecMaterial::findOrFail($materialId);
        $stock = AiecStationStock::query()
            ->where('station', $targetStation)
            ->where('aiec_material_id', $material->id)
            ->first();

        $dateStr = $this->logDate !== '' ? $this->logDate : now()->toDateString();
        $openingMap = $stock ? app(AiecStockService::class)->resolveOpeningMap($targetStation, $dateStr, collect([$stock])) : [];
        $dailyLog = AiecDailyStockLog::query()
            ->where('station', $targetStation)
            ->where('aiec_material_id', $material->id)
            ->whereDate('log_date', $dateStr)
            ->first();

        $qty = $stock ? (float) $stock->qty : 0.0;
        $openingVal = $dailyLog ? (float) $dailyLog->opening_qty : ($openingMap[$material->id] ?? $qty);
        $stockInVal = $dailyLog ? (float) $dailyLog->stock_in_qty : 0.0;
        $availVal = round($openingVal + $stockInVal, 2);
        $closingVal = $dailyLog && $dailyLog->closing_qty !== null ? (float) $dailyLog->closing_qty : $availVal;
        $usageVal = $dailyLog ? (float) $dailyLog->usage_qty : ($closingVal <= $availVal ? max(0.0, round($availVal - $closingVal, 2)) : 0.0);

        $this->resetValidation();
        $this->editStockId = $stock?->id;
        $this->editRowMaterialId = $material->id;
        $this->rowEditStation = $targetStation;
        $this->rowEditName = (string) $material->name;
        $this->rowEditPartNumber = (string) ($material->part_number ?? '');
        $this->rowEditUnit = (string) $material->unit;
        $this->rowEditAvailable = $availVal;
        $this->rowEditQty = $closingVal <= 0.0 ? '0' : AiecMaterial::formatQty($closingVal);
        $this->rowEditUsageQty = $usageVal <= 0.0 ? '0' : AiecMaterial::formatQty($usageVal);
        $this->rowEditIsNil = false;
        $this->rowEditNote = (string) ($dailyLog?->note ?? $stock?->note ?? $material->default_note ?? '');
        $this->isRowModalOpen = true;
    }

    public function updatedRowEditIsNil(bool $value): void
    {
        if ($this->rowEditAvailable <= 0.0) {
            $this->rowEditIsNil = false;
            $this->rowEditUsageQty = '0';
            $this->rowEditQty = '0';

            return;
        }

        if ($value) {
            $this->rowEditUsageQty = AiecMaterial::formatQty($this->rowEditAvailable);
            $this->rowEditQty = '0';
        } else {
            $this->rowEditUsageQty = '0';
            $this->rowEditQty = AiecMaterial::formatQty($this->rowEditAvailable);
        }
    }

    public function updatedRowEditUsageQty(string $value): void
    {
        $rawUsed = max(0.0, AiecMaterial::parseDecimal($value));
        if ($this->rowEditAvailable <= 0.0) {
            $this->rowEditUsageQty = '0';
            $this->rowEditQty = '0';
            $this->rowEditIsNil = false;
            if ($rawUsed > 0.0) {
                $this->dispatchEmptyStockWarning($this->rowEditName);
            }

            return;
        }

        $used = min($this->rowEditAvailable, $rawUsed);
        $closing = max(0.0, round($this->rowEditAvailable - $used, 2));
        $this->rowEditUsageQty = $used <= 0.0 ? '0' : AiecMaterial::formatQty($used);
        $this->rowEditQty = $closing <= 0.0 ? '0' : AiecMaterial::formatQty($closing);
        if ($closing > 0.0) {
            $this->rowEditIsNil = false;
        }
    }

    public function updatedRowEditQty(string $value): void
    {
        $used = $this->rowEditAvailable <= 0.0
            ? 0.0
            : min($this->rowEditAvailable, max(0.0, AiecMaterial::parseDecimal($this->rowEditUsageQty)));
        $closing = max(0.0, round($this->rowEditAvailable - $used, 2));
        $this->rowEditUsageQty = $used <= 0.0 ? '0' : AiecMaterial::formatQty($used);
        $this->rowEditQty = $closing <= 0.0 ? '0' : AiecMaterial::formatQty($closing);
    }

    public function closeRowModal(): void
    {
        $this->isRowModalOpen = false;
        $this->editStockId = null;
        $this->editRowMaterialId = null;
        $this->rowEditStation = '';
        $this->rowEditAvailable = 0.0;
        $this->rowEditUsageQty = '0';
        $this->rowEditIsNil = false;
        $this->resetValidation();
    }

    public function saveRowEdit(AiecStockService $service): void
    {
        $targetStation = $this->rowEditStation !== ''
            ? strtoupper(trim($this->rowEditStation))
            : $this->station;
        $this->assertStationAllowed($targetStation);

        $this->validate([
            'rowEditUsageQty' => ['nullable', 'string', 'max:30'],
            'rowEditNote' => ['nullable', 'string', 'max:255'],
        ]);

        $rawUsed = max(0.0, AiecMaterial::parseDecimal($this->rowEditUsageQty));
        if ($this->rowEditAvailable <= 0.0 && ($rawUsed > 0.0 || $this->rowEditIsNil)) {
            $this->rowEditUsageQty = '0';
            $this->rowEditQty = '0';
            $this->rowEditIsNil = false;
            $this->dispatchEmptyStockWarning($this->rowEditName);

            return;
        }

        $stockId = $this->editStockId;
        if ($stockId === null && $this->editRowMaterialId !== null) {
            $stock = $service->addMaterialToStation($targetStation, $this->editRowMaterialId, 0.0, null, auth()->id());
            $stockId = $stock->id;
        }

        if (! $stockId) {
            return;
        }

        if ($this->rowEditAvailable <= 0.0) {
            $used = 0.0;
            $closing = 0.0;
        } else {
            $used = $this->rowEditIsNil ? $this->rowEditAvailable : min($this->rowEditAvailable, $rawUsed);
            $closing = max(0.0, round($this->rowEditAvailable - $used, 2));
        }

        $dateStr = $this->logDate !== '' ? $this->logDate : now()->toDateString();
        $service->recordDailyClosing($targetStation, $dateStr, [
            $stockId => [
                'usage_qty' => $used <= 0.0 ? '0' : AiecMaterial::formatQty($used),
                'qty' => $closing <= 0.0 ? '0' : AiecMaterial::formatQty($closing),
                'note' => $this->rowEditNote,
            ],
        ], auth()->id());

        if ($targetStation === $this->station) {
            $this->loadStockEdits();
        }
        $this->closeRowModal();
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Stok STA {$targetStation} berhasil diperbarui dan usage harian dikalkulasi otomatis."]);
    }

    public function openWhatsappModal(AiecStockService $service): void
    {
        $this->assertStationAllowed($this->station);

        // Save any unsaved inline edits before generating the WA report so copied numbers match screen
        if ($this->stockEdits !== []) {
            $dateStr = $this->logDate !== '' ? $this->logDate : now()->toDateString();
            if ($this->updateMode === 'stock_in') {
                $service->recordDailyStockIn($this->station, $dateStr, $this->stockEdits, auth()->id());
            } else {
                $service->recordDailyClosing($this->station, $dateStr, $this->normalizedClosingRows(), auth()->id());
            }
            $this->loadStockEdits();
        }

        $date = $this->whatsappReportDate !== '' ? $this->whatsappReportDate : now()->toDateString();
        $this->whatsappReportDate = $date;
        $this->whatsappText = $service->buildWhatsappReport($this->station, $date);
        $this->isWhatsappModalOpen = true;
    }

    public function updatedWhatsappReportDate(AiecStockService $service): void
    {
        if ($this->station !== '' && $this->whatsappReportDate !== '') {
            $this->whatsappText = $service->buildWhatsappReport($this->station, $this->whatsappReportDate);
        }
    }

    public function closeWhatsappModal(): void
    {
        $this->isWhatsappModalOpen = false;
    }

    // ==================== AIRCRAFT USAGE CRUD ====================

    public function addUsageRow(): void
    {
        $this->usageRows[] = ['criteria' => 'CHEMICAL', 'material_id' => '', 'qty' => ''];
    }

    public function removeUsageRow(int $index): void
    {
        if (count($this->usageRows) <= 1) {
            $this->usageRows = [['criteria' => 'CHEMICAL', 'material_id' => '', 'qty' => '']];

            return;
        }

        unset($this->usageRows[$index]);
        $this->usageRows = array_values($this->usageRows);
    }

    public function submitUsage(AiecStockService $service): void
    {
        $this->assertStationAllowed($this->station);

        $this->validate([
            'usageDate' => ['required', 'date'],
            'usageAircraft' => ['required', 'string', 'max:20'],
            'usageCleaningType' => ['required', 'string', Rule::in(self::CLEANING_TYPES)],
            'usageShift' => ['nullable', 'string', 'max:20'],
            'usageNotes' => ['nullable', 'string', 'max:255'],
        ], [], [
            'usageDate' => 'tanggal',
            'usageAircraft' => 'registrasi pesawat',
            'usageCleaningType' => 'tipe pekerjaan',
        ]);

        $lines = [];
        foreach ($this->usageRows as $row) {
            $matId = (int) ($row['material_id'] ?? 0);
            $qty = AiecMaterial::parseDecimal($row['qty'] ?? 0);
            if ($matId > 0 && $qty > 0.0) {
                $lines[] = [
                    'aiec_material_id' => $matId,
                    'qty' => $qty,
                ];
            }
        }

        if ($lines === []) {
            $this->addError('usageRows', 'Pilih minimal 1 material dengan qty lebih dari 0.');

            return;
        }

        $created = $service->recordUsages(
            $this->station,
            $this->usageDate,
            $this->usageAircraft,
            $this->usageCleaningType,
            $this->usageShift,
            $this->usageNotes,
            $lines,
            auth()->id()
        );

        $this->usageAircraft = '';
        $this->usageNotes = '';
        $this->usageRows = [['criteria' => 'CHEMICAL', 'material_id' => '', 'qty' => '']];
        $this->loadStockEdits();
        $this->resetAllPagination();

        $count = count($created);
        $this->dispatch('notify', ['icon' => 'success', 'message' => "{$count} item pemakaian pesawat berhasil dicatat dan stok STA {$this->station} terpotong."]);
    }

    public function editUsage(int $id): void
    {
        $usage = AiecMaterialUsage::findOrFail($id);
        $this->assertStationAllowed((string) $usage->station);

        $this->resetValidation();
        $this->editUsageId = $usage->id;
        $this->editUsageDate = $usage->usage_date?->toDateString() ?? now()->toDateString();
        $this->editUsageAircraft = (string) $usage->aircraft_registration;
        $this->editUsageCleaningType = (string) $usage->cleaning_type;
        $this->editUsageMaterialId = (string) $usage->aiec_material_id;
        $this->editUsageQty = AiecMaterial::formatQty((float) $usage->qty) === 'NIL'
            ? '0'
            : AiecMaterial::formatQty((float) $usage->qty);
        $this->editUsageShift = (string) ($usage->shift ?? '');
        $this->editUsageNotes = (string) ($usage->notes ?? '');
        $this->isUsageModalOpen = true;
    }

    public function closeUsageModal(): void
    {
        $this->isUsageModalOpen = false;
        $this->editUsageId = null;
        $this->resetValidation();
    }

    public function saveUsageEdit(AiecStockService $service): void
    {
        if (! $this->editUsageId) {
            return;
        }

        $usage = AiecMaterialUsage::findOrFail($this->editUsageId);
        $this->assertStationAllowed((string) $usage->station);

        $this->validate([
            'editUsageDate' => ['required', 'date'],
            'editUsageAircraft' => ['required', 'string', 'max:20'],
            'editUsageCleaningType' => ['required', 'string', Rule::in(self::CLEANING_TYPES)],
            'editUsageMaterialId' => ['required', 'integer', 'exists:aiec_materials,id'],
            'editUsageQty' => ['required', 'string', 'max:30'],
            'editUsageShift' => ['nullable', 'string', 'max:20'],
            'editUsageNotes' => ['nullable', 'string', 'max:255'],
        ]);

        $qty = AiecMaterial::parseDecimal($this->editUsageQty);
        if ($qty <= 0.0) {
            $this->addError('editUsageQty', 'Qty pemakaian harus lebih dari 0.');

            return;
        }

        $service->updateUsage($usage, [
            'usage_date' => $this->editUsageDate,
            'aiec_material_id' => (int) $this->editUsageMaterialId,
            'aircraft_registration' => $this->editUsageAircraft,
            'cleaning_type' => $this->editUsageCleaningType,
            'qty' => $qty,
            'shift' => $this->editUsageShift,
            'notes' => $this->editUsageNotes,
        ], auth()->id());

        $this->loadStockEdits();
        $this->closeUsageModal();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Data pemakaian diperbarui dan saldo stok STA disesuaikan otomatis.']);
    }

    public function deleteUsage(int $id, AiecStockService $service): void
    {
        $usage = AiecMaterialUsage::findOrFail($id);
        $this->assertStationAllowed((string) $usage->station);

        $service->deleteUsage($usage, auth()->id());
        $this->loadStockEdits();
        $this->resetAllPagination();

        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Catatan pemakaian dihapus dan qty dikembalikan ke stok STA.']);
    }

    // ==================== SHARED ITEM MASTER CRUD (ALL USERS) ====================

    public function openMasterModal(
        ?int $materialId = null,
        ?string $presetCriteria = null,
        bool $alsoAddToStation = false
    ): void {
        $this->resetValidation();
        $this->editMasterId = $materialId;
        $this->masterNewCriteria = '';
        $this->masterAlsoAddToStation = $alsoAddToStation;

        if ($materialId !== null) {
            $mat = AiecMaterial::findOrFail($materialId);
            $this->masterCriteria = (string) $mat->criteria;
            $this->masterName = (string) $mat->name;
            $this->masterPartNumber = (string) ($mat->part_number ?? '');
            $this->masterUnit = (string) $mat->unit;
            $this->masterMinStock = AiecMaterial::formatQty((float) $mat->min_stock) === 'NIL'
                ? '0'
                : AiecMaterial::formatQty((float) $mat->min_stock);
            $this->masterDefaultNote = (string) ($mat->default_note ?? '');
            $this->masterSortOrder = (string) $mat->sort_order;
            $this->masterIsActive = (bool) $mat->is_active;
        } else {
            $nextSort = ((int) AiecMaterial::max('sort_order')) + 10;
            $this->masterCriteria = $presetCriteria && trim($presetCriteria) !== ''
                ? strtoupper(trim($presetCriteria))
                : 'GENERAL PART';
            $this->masterName = '';
            $this->masterPartNumber = '';
            $this->masterUnit = $this->masterCriteria === 'CHEMICAL' ? 'LT' : 'EA';
            $this->masterMinStock = '0';
            $this->masterDefaultNote = '';
            $this->masterSortOrder = (string) max(10, $nextSort);
            $this->masterIsActive = true;
        }

        $this->isMasterModalOpen = true;
    }

    public function closeMasterModal(): void
    {
        $this->isMasterModalOpen = false;
        $this->editMasterId = null;
        $this->masterAlsoAddToStation = false;
        $this->resetValidation();
    }

    private function authorizeMasterManage(): void
    {
        $user = auth()->user();
        RbacTierService::authorizeWrite($user);

        if (Role::count() === 0) {
            return;
        }

        abort_unless(
            $user !== null && (
                $user->hasAnyRole([
                    RoleHelper::SUPER_ADMIN,
                    RoleHelper::MANAGER,
                    RoleHelper::DEPUTY,
                    RoleHelper::PEMBINA,
                    RoleHelper::PIC_AIEC,
                    RoleHelper::ADMIN_AIEC,
                    RoleHelper::ADMIN_CGK,
                    RoleHelper::PIC_CBM,
                    RoleHelper::PIC_CBM_PRODUCTION,
                ]) || ModulePermissionService::canManage($user, 'cleaning_materials_master')
            ),
            403,
            'Hanya Admin / PIC AIEC atau Manajemen yang berwenang mengubah Item Master global.'
        );
    }

    public function saveMasterItem(AiecStockService $service): void
    {
        $this->authorizeMasterManage();

        $this->validate([
            'masterCriteria' => ['required', 'string', 'max:80'],
            'masterNewCriteria' => ['nullable', 'string', 'max:80'],
            'masterName' => ['required', 'string', 'max:255'],
            'masterPartNumber' => ['nullable', 'string', 'max:120'],
            'masterUnit' => ['required', 'string', 'max:30'],
            'masterMinStock' => ['nullable', 'string', 'max:30'],
            'masterDefaultNote' => ['nullable', 'string', 'max:255'],
            'masterSortOrder' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'masterIsActive' => ['boolean'],
        ], [], [
            'masterName' => 'nama item',
            'masterUnit' => 'satuan',
        ]);

        $finalCriteria = $this->masterCriteria === '__custom__'
            ? strtoupper(trim($this->masterNewCriteria))
            : strtoupper(trim($this->masterCriteria));

        if ($finalCriteria === '') {
            $this->addError('masterNewCriteria', 'Nama kriteria baru wajib diisi.');

            return;
        }

        $payload = [
            'criteria' => $finalCriteria,
            'name' => strtoupper(trim($this->masterName)),
            'part_number' => trim($this->masterPartNumber) !== '' ? strtoupper(trim($this->masterPartNumber)) : null,
            'unit' => strtoupper(trim($this->masterUnit)),
            'min_stock' => AiecMaterial::parseDecimal($this->masterMinStock),
            'default_note' => trim($this->masterDefaultNote) !== '' ? strtoupper(trim($this->masterDefaultNote)) : null,
            'sort_order' => (int) ($this->masterSortOrder !== '' ? $this->masterSortOrder : 100),
            'is_active' => $this->masterIsActive,
            'updated_by' => auth()->id(),
        ];

        $isNew = $this->editMasterId === null;
        if ($isNew) {
            $payload['created_by'] = auth()->id();
            $material = AiecMaterial::create($payload);
        } else {
            $material = AiecMaterial::findOrFail($this->editMasterId);
            $material->update($payload);
        }

        if ($this->masterAlsoAddToStation && $this->station !== '') {
            $this->assertStationAllowed($this->station);
            $service->addMaterialToStation($this->station, $material->id, 0.0, $material->default_note, auth()->id());
        }

        $this->loadStockEdits();
        $this->closeMasterModal();

        $msg = $isNew
            ? "Item {$material->name} berhasil ditambahkan ke Item Master."
            : "Item Master {$material->name} diperbarui untuk seluruh station.";

        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
    }

    public function deleteMasterItem(int $materialId): void
    {
        $this->authorizeMasterManage();

        $material = AiecMaterial::findOrFail($materialId);
        $inUse = AiecStationStock::where('aiec_material_id', $material->id)->exists()
            || AiecMaterialUsage::where('aiec_material_id', $material->id)->exists();
        if ($inUse) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => "Item Master {$material->name} tidak dapat dihapus karena masih digunakan di stok atau riwayat pemakaian."]);

            return;
        }

        $name = $material->name;
        $material->delete();

        $this->loadStockEdits();
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Item Master {$name} berhasil dihapus."]);
    }

    public function render()
    {
        $allowed = $this->allowedStations();
        $stations = $this->availableStations($allowed);

        $allMaterials = AiecMaterial::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $criteriaList = $this->orderedCriteriaList($allMaterials->pluck('criteria'));

        $criteriaSections = [];
        $openingByMat = [];
        $dailyLogsByMat = collect();
        $totalActiveRows = 0;
        $readyRows = 0;
        $nilRows = 0;
        $belowMinRows = 0;

        if ($this->activeTab === 'stock') {
            $stationStocks = AiecStationStock::query()
                ->with('material')
                ->where('station', $this->station)
                ->whereHas('material', fn ($q) => $q->where('is_active', true))
                ->get()
                ->sortBy(fn (AiecStationStock $s): array => [
                    $this->criteriaWeight((string) ($s->material?->criteria ?? ''), $criteriaList),
                    (int) ($s->material?->sort_order ?? 999999),
                    (int) ($s->material?->id ?? 0),
                ])
                ->values();

            // Group stocks & identify missing master items per criteria for "+ Add Item" dropdown
            $presentMaterialIds = $stationStocks->pluck('aiec_material_id')->all();
            $searchStock = strtoupper(trim($this->stockSearch));
            $criteriaFilter = strtoupper(trim($this->stockCriteriaFilter));

            foreach ($criteriaList as $criteria) {
                if ($criteriaFilter !== '' && $criteria !== $criteriaFilter) {
                    continue;
                }

                $rowsForCriteria = $stationStocks->filter(function (AiecStationStock $s) use ($criteria, $searchStock): bool {
                    if (strtoupper((string) ($s->material?->criteria ?? '')) !== $criteria) {
                        return false;
                    }
                    if ($searchStock === '') {
                        return true;
                    }
                    $haystack = strtoupper(
                        ($s->material?->name ?? '').' '.($s->material?->part_number ?? '').' '.($s->note ?? '')
                    );

                    return str_contains($haystack, $searchStock);
                })->values();

                $availableToAdd = $allMaterials->filter(function (AiecMaterial $m) use ($criteria, $presentMaterialIds): bool {
                    return strtoupper((string) $m->criteria) === $criteria
                        && ! in_array($m->id, $presentMaterialIds, true);
                })->values();

                $criteriaSections[] = [
                    'criteria' => $criteria,
                    'stocks' => $rowsForCriteria,
                    'availableToAdd' => $availableToAdd,
                ];
            }

            // Station summary KPIs
            $totalActiveRows = $stationStocks->count();
            $readyRows = $stationStocks->filter(fn (AiecStationStock $s): bool => (float) $s->qty > 0.0)->count();
            $nilRows = $totalActiveRows - $readyRows;
            $belowMinRows = $stationStocks->filter(function (AiecStationStock $s): bool {
                $min = (float) ($s->material?->min_stock ?? 0);

                return $min > 0 && (float) $s->qty < $min;
            })->count();

            $activeLogDate = $this->logDate !== '' ? $this->logDate : now()->toDateString();
            $activeLogNext = Carbon::parse($activeLogDate)->addDay()->toDateString();
            $openingByMat = app(AiecStockService::class)->resolveOpeningMap($this->station, $activeLogDate, $stationStocks);
            $dailyLogsByMat = AiecDailyStockLog::query()
                ->where('station', $this->station)
                ->where('log_date', '>=', $activeLogDate)
                ->where('log_date', '<', $activeLogNext)
                ->get()
                ->keyBy('aiec_material_id');
        }

        // Usage recap queries (only needed when Usage tab is active)
        [$fromDate, $toDate, $periodLabel] = $this->usagePeriodBounds();
        $toDateNext = Carbon::parse($toDate)->addDay()->toDateString();
        $dailyRecapLogs = new LengthAwarePaginator([], 0, 25, 1);
        $dailyUsageSummary = [
            'entries' => 0,
            'total_stock_in' => 0.0,
            'total_usage' => 0.0,
            'items_used' => 0,
            'days_recorded' => 0,
            'top_items' => [],
        ];
        $usageLogs = new LengthAwarePaginator([], 0, 25, 1);
        $usageSummary = [
            'entries' => 0,
            'aircraft_count' => 0,
            'top_items' => [],
        ];
        $aircraftOptions = [];

        if ($this->activeTab === 'usage') {
            $dailyRecapBase = AiecDailyStockLog::query()
                ->with(['material', 'stockInUser:id,name', 'closingUser:id,name'])
                ->where('station', $this->station)
                ->where('log_date', '>=', $fromDate)
                ->where('log_date', '<', $toDateNext);

            if (trim($this->usageSearch) !== '') {
                $term = '%'.trim($this->usageSearch).'%';
                $dailyRecapBase->where(function ($q) use ($term): void {
                    $q->where('note', 'like', $term)
                        ->orWhereHas('material', fn ($m) => $m->where('name', 'like', $term)->orWhere('part_number', 'like', $term)->orWhere('criteria', 'like', $term))
                        ->orWhereHas('stockInUser', fn ($u) => $u->where('name', 'like', $term))
                        ->orWhereHas('closingUser', fn ($u) => $u->where('name', 'like', $term));
                });
            }

            $dailyRecapLogs = (clone $dailyRecapBase)
                ->orderByDesc('log_date')
                ->orderByDesc('id')
                ->scrollPaginate(25, ['*'], 'usagePage');

            $dailyRecapAll = (clone $dailyRecapBase)->get();
            $dailyUsageSummary = [
                'entries' => $dailyRecapAll->count(),
                'total_stock_in' => round((float) $dailyRecapAll->sum('stock_in_qty'), 2),
                'total_usage' => round((float) $dailyRecapAll->sum('usage_qty'), 2),
                'items_used' => $dailyRecapAll->filter(fn (AiecDailyStockLog $l): bool => (float) $l->usage_qty > 0)->pluck('aiec_material_id')->unique()->count(),
                'days_recorded' => $dailyRecapAll->pluck('log_date')->map(fn ($d) => $d?->toDateString())->filter()->unique()->count(),
                'top_items' => $dailyRecapAll
                    ->filter(fn (AiecDailyStockLog $l): bool => (float) $l->usage_qty > 0)
                    ->groupBy('aiec_material_id')
                    ->map(function (Collection $group): array {
                        $first = $group->first();

                        return [
                            'name' => (string) ($first?->material?->name ?? '-'),
                            'unit' => (string) ($first?->material?->unit ?? 'EA'),
                            'total_qty' => round((float) $group->sum('usage_qty'), 2),
                            'stock_in_qty' => round((float) $group->sum('stock_in_qty'), 2),
                        ];
                    })->sortByDesc('total_qty')->take(5)->values()->all(),
            ];

            $usageBase = AiecMaterialUsage::query()
                ->with(['material', 'recorder'])
                ->where('station', $this->station)
                ->where('usage_date', '>=', $fromDate)
                ->where('usage_date', '<', $toDateNext);

            if (trim($this->usageSearch) !== '') {
                $term = '%'.trim($this->usageSearch).'%';
                $usageBase->where(function ($q) use ($term): void {
                    $q->where('aircraft_registration', 'like', $term)
                        ->orWhere('cleaning_type', 'like', $term)
                        ->orWhere('notes', 'like', $term)
                        ->orWhereHas('material', fn ($m) => $m->where('name', 'like', $term)->orWhere('part_number', 'like', $term));
                });
            }

            $usageLogs = (clone $usageBase)
                ->orderByDesc('usage_date')
                ->orderByDesc('id')
                ->scrollPaginate(25, ['*'], 'legacyUsagePage');

            $usageAll = (clone $usageBase)->get();
            $usageSummary = [
                'entries' => $usageAll->count(),
                'aircraft_count' => $usageAll->pluck('aircraft_registration')->unique()->count(),
                'top_items' => $usageAll->groupBy('aiec_material_id')->map(function (Collection $group): array {
                    $first = $group->first();

                    return [
                        'name' => (string) ($first?->material?->name ?? '-'),
                        'unit' => (string) ($first?->material?->unit ?? 'EA'),
                        'total_qty' => round((float) $group->sum('qty'), 2),
                        'flights' => $group->pluck('aircraft_registration')->unique()->count(),
                    ];
                })->sortByDesc('total_qty')->take(5)->values()->all(),
            ];

            $aircraftOptions = SchemaCache::hasTable('aircrafts')
                ? Aircraft::query()->orderBy('registration')->pluck('registration')->all()
                : [];
        }

        // Materials grouped by criteria for usage row dropdowns
        $materialsByCriteria = $allMaterials->groupBy(fn (AiecMaterial $m): string => strtoupper((string) $m->criteria));

        // Master tab query (only needed when Master tab is active)
        $masterMaterials = $this->activeTab === 'master'
            ? AiecMaterial::query()
                ->when($this->masterCriteriaFilter !== '', fn ($q) => $q->where('criteria', $this->masterCriteriaFilter))
                ->when(trim($this->masterSearch) !== '', function ($q): void {
                    $term = '%'.trim($this->masterSearch).'%';
                    $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('part_number', 'like', $term));
                })
                ->orderBy('sort_order')
                ->orderBy('id')
                ->scrollPaginate(25, ['*'], 'masterPage')
            : new LengthAwarePaginator([], 0, 25, 1);

        $canCompareAllStations = $this->canCompareAllStations($allowed);
        $isAllStationScope = $allowed === null;
        $compareData = null;
        $comparePeriodLabel = '';
        $matrixData = null;
        $matrixPeriodLabel = '';
        $matrixKorhubOptions = $canCompareAllStations ? $this->matrixKorhubOptions($stations) : [];
        $compareMaterialOptions = $allMaterials->when(
            trim($this->compareCriteriaFilter) !== '',
            fn (Collection $items): Collection => $items->filter(
                fn (AiecMaterial $m): bool => strtoupper((string) $m->criteria) === strtoupper(trim($this->compareCriteriaFilter))
            )
        )->values();

        if ($this->activeTab === 'compare' && $canCompareAllStations) {
            [$compareFrom, $compareTo, $comparePeriodLabel] = $this->periodBoundsFor($this->comparePeriod);
            $compareMatId = $this->compareMaterialId !== '' ? (int) $this->compareMaterialId : null;
            $compareData = app(AiecStockService::class)->buildAllStationComparison(
                $stations,
                $compareFrom,
                $compareTo,
                $this->compareCriteriaFilter,
                $compareMatId,
                $this->compareSearch
            );
        }

        if ($this->activeTab === 'matrix' && $canCompareAllStations) {
            [$matrixFrom, $matrixTo, $matrixPeriodLabel] = $this->periodBoundsFor($this->matrixPeriod);
            $matrixStations = $this->resolveMatrixStations($stations);
            $matrixData = app(AiecStockService::class)->buildStationItemMatrix(
                $matrixStations,
                $this->matrixMetric,
                $matrixFrom,
                $matrixTo,
                $this->matrixCriteriaFilter,
                $this->matrixSearch,
                $this->matrixOnlyFilledStations,
                $this->matrixOnlyNonZeroItems,
                true
            );
        }

        return view('livewire.modules.aircraft-cleaning.material-stock', [
            'stations' => $stations,
            'canSwitchStation' => $canCompareAllStations,
            'canCompareAllStations' => $canCompareAllStations,
            'isAllStationScope' => $isAllStationScope,
            'compareData' => $compareData,
            'comparePeriodLabel' => $comparePeriodLabel,
            'compareMaterialOptions' => $compareMaterialOptions,
            'matrixData' => $matrixData,
            'matrixPeriodLabel' => $matrixPeriodLabel,
            'matrixKorhubOptions' => $matrixKorhubOptions,
            'criteriaList' => $criteriaList,
            'criteriaSections' => $criteriaSections,
            'dailyLogsByMat' => $dailyLogsByMat,
            'openingByMat' => $openingByMat,
            'stockStats' => [
                'total' => $totalActiveRows,
                'ready' => $readyRows,
                'nil' => $nilRows,
                'low' => $belowMinRows,
            ],
            'dailyRecapLogs' => $dailyRecapLogs,
            'dailyUsageSummary' => $dailyUsageSummary,
            'usageLogs' => $usageLogs,
            'usageSummary' => $usageSummary,
            'usagePeriodLabel' => $periodLabel,
            'materialsByCriteria' => $materialsByCriteria,
            'allMaterials' => $allMaterials,
            'masterMaterials' => $masterMaterials,
            'aircraftOptions' => $aircraftOptions,
            'cleaningTypes' => self::CLEANING_TYPES,
            'unitOptions' => self::UNIT_OPTIONS,
        ])->layout('components.layouts.app', [
            'title' => 'AIEC Stock Material',
        ]);
    }

    /** @param array<int, string>|null $allowed */
    private function canCompareAllStations(?array $allowed): bool
    {
        return $allowed === null || count($allowed) > 1;
    }

    /** @return array<int, string>|null null = all stations */
    private function allowedStations(): ?array
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        $explicit = StationScopeService::resolveExplicitScope($user);
        if ($explicit['explicit']) {
            if ($explicit['stations'] === null) {
                return null;
            }
            if (
                $explicit['mode'] === StationScopeService::MODE_ASSIGNED_STA
                && $explicit['stations'] === ['CGK']
                && $user->normalizedAiecAoc() !== null
            ) {
                return ['CGK-'.$user->normalizedAiecAoc()];
            }

            return AiecStockService::expandStations($explicit['stations']);
        }

        if (
            $user->hasAnyRole(array_merge(RoleHelper::GENERAL_SCOPE_ROLES, [RoleHelper::DEPUTY]))
            || $user->can('registry.view_all')
        ) {
            return null;
        }

        $tierScope = RbacTierService::stationScopeFor($user);
        if ($tierScope['has_tier']) {
            return $tierScope['stations'] === null
                ? null
                : AiecStockService::expandStations($tierScope['stations']);
        }

        if (RoleHelper::isStokerAiec($user)) {
            $userSta = strtoupper(trim((string) ($user->station ?? '')));
            if ($userSta === 'CGK') {
                $aoc = $user->normalizedAiecAoc();

                return $aoc !== null ? ['CGK-'.$aoc] : AiecStockService::CGK_STOCK_STATIONS;
            }

            return $userSta !== '' ? [$userSta] : [];
        }

        $korhubs = CbmStation::korhubsForUser($user);
        if (! empty($korhubs) || $user->hasAnyRole([RoleHelper::PIC_OUT_STA_A, RoleHelper::PIC_OUT_STA_B])) {
            $stations = CbmStation::stationsForUser($user);
            if (is_array($stations) && $stations !== []) {
                return AiecStockService::expandStations($stations);
            }
        }

        if (RoleHelper::isSingleStationLeader($user)) {
            $stations = CbmStation::stationsForUser($user);
            if (! is_array($stations)) {
                return $stations;
            }

            $expanded = [];
            foreach ($stations as $rawSta) {
                $staCode = strtoupper(trim((string) $rawSta));
                if ($staCode === 'CGK') {
                    $aoc = $user->normalizedAiecAoc();
                    if ($aoc !== null) {
                        $expanded[] = 'CGK-'.$aoc;
                    } else {
                        foreach (AiecStockService::CGK_STOCK_STATIONS as $sub) {
                            $expanded[] = $sub;
                        }
                    }
                } elseif ($staCode !== '') {
                    $expanded[] = $staCode;
                }
            }

            return AiecStockService::expandStations($expanded);
        }

        if ($user->hasAnyRole([RoleHelper::PIC_AIEC, RoleHelper::ADMIN_AIEC, RoleHelper::PIC_SUPPORTING])) {
            return null;
        }

        if ($user->hasRole(RoleHelper::ADMIN_CGK)) {
            $aoc = $user->normalizedAiecAoc();

            return $aoc !== null ? ['CGK-'.$aoc] : AiecStockService::CGK_STOCK_STATIONS;
        }

        $sta = strtoupper(trim((string) ($user->station ?? '')));
        if ($sta === 'CGK') {
            $aoc = $user->normalizedAiecAoc();

            return $aoc !== null ? ['CGK-'.$aoc] : AiecStockService::CGK_STOCK_STATIONS;
        }

        return $sta !== '' ? [$sta] : null;
    }

    /** @return array<int, string>|null null = all stations writable */
    private function writableStations(): ?array
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        $work = StationScopeService::resolveExplicitWorkScope($user);
        if ($work['explicit']) {
            if ($work['read_only']) {
                return [];
            }

            if ($work['stations'] === null) {
                return null;
            }

            if (
                $work['mode'] === StationScopeService::MODE_ASSIGNED_STA
                && $work['stations'] === ['CGK']
                && $user->normalizedAiecAoc() !== null
            ) {
                return ['CGK-'.$user->normalizedAiecAoc()];
            }

            return AiecStockService::expandStations($work['stations']);
        }

        return $this->allowedStations();
    }

    private function assertStationAllowed(string $stationCode): void
    {
        $target = strtoupper(trim($stationCode));
        RbacTierService::authorizeWrite(auth()->user());
        $allowed = $this->writableStations();

        abort_unless($target !== '', 422, 'Station wajib dipilih.');
        if ($allowed !== null) {
            abort_unless(in_array($target, $allowed, true), 403, "Anda tidak memiliki akses pengerjaan ke station {$target}.");
        }
    }

    private function resolveStation(AiecStockService $service): void
    {
        $allowed = $this->allowedStations();
        $stations = $this->availableStations($allowed);

        $requested = strtoupper(trim($this->station));
        if ($requested === 'CGK') {
            $requested = AiecStockService::cgkStationForAoc(auth()->user()?->normalizedAiecAoc()) ?? 'CGK-JT';
        }
        if ($requested !== '' && ($allowed === null || in_array($requested, $allowed, true))) {
            $this->station = $requested;
        } else {
            $userAocSta = AiecStockService::cgkStationForAoc(auth()->user()?->normalizedAiecAoc());
            $userSta = strtoupper(trim((string) (auth()->user()?->station ?? '')));
            if ($userAocSta !== null && in_array($userAocSta, $stations, true)) {
                $this->station = $userAocSta;
            } elseif ($userSta !== '' && in_array($userSta, $stations, true)) {
                $this->station = $userSta;
            } elseif (in_array('CGK-JT', $stations, true)) {
                $this->station = 'CGK-JT';
            } else {
                $this->station = $stations[0] ?? 'CGK-JT';
            }
        }

        $service->ensureStationInitialized($this->station, auth()->id());
        $this->loadStockEdits();
    }

    /**
     * @param  array<int, string>|null  $allowed
     * @return array<int, string>
     */
    private function availableStations(?array $allowed): array
    {
        if ($allowed !== null && $allowed !== []) {
            return AiecStockService::expandStations($allowed);
        }

        if ($this->cachedAvailableStations !== null) {
            return $this->cachedAvailableStations;
        }

        $resolver = static function (): array {
            $codes = collect();
            if (SchemaCache::hasTable('cbm_stations')) {
                $codes = $codes->merge(CbmStation::query()->where('status', 'Aktif')->pluck('station_code'));
            }
            if (SchemaCache::hasTable('roster_entries')) {
                $codes = $codes->merge(RosterEntry::query()->distinct()->pluck('station'));
            }
            if (SchemaCache::hasTable('aiec_station_stocks')) {
                $codes = $codes->merge(AiecStationStock::query()->distinct()->pluck('station'));
            }
            if (SchemaCache::hasTable('aiec_material_usages')) {
                $codes = $codes->merge(AiecMaterialUsage::query()->distinct()->pluck('station'));
            }

            $list = AiecStockService::expandStations($codes->all());

            return $list !== [] ? $list : AiecStockService::CGK_STOCK_STATIONS;
        };

        $this->cachedAvailableStations = app()->runningUnitTests()
            ? $resolver()
            : Cache::remember('aiec:available_stations:v2:'.md5(DB::connection()->getDatabaseName()), 300, $resolver);

        return $this->cachedAvailableStations;
    }

    private function loadStockEdits(): void
    {
        if ($this->station === '') {
            $this->stockEdits = [];

            return;
        }

        $dateStr = $this->logDate !== '' ? $this->logDate : now()->toDateString();
        $dateNext = Carbon::parse($dateStr)->addDay()->toDateString();
        $stocks = AiecStationStock::query()
            ->where('station', $this->station)
            ->get(['id', 'aiec_material_id', 'qty', 'note']);

        $logsByMat = AiecDailyStockLog::query()
            ->where('station', $this->station)
            ->where('log_date', '>=', $dateStr)
            ->where('log_date', '<', $dateNext)
            ->get()
            ->keyBy('aiec_material_id');

        $openingMap = app(AiecStockService::class)->resolveOpeningMap($this->station, $dateStr, $stocks);

        $edits = [];
        foreach ($stocks as $stock) {
            $log = $logsByMat->get($stock->aiec_material_id);
            $opening = $log ? (float) $log->opening_qty : ($openingMap[$stock->aiec_material_id] ?? (float) $stock->qty);
            $stockIn = $log ? (float) $log->stock_in_qty : 0.0;
            $avail = round($opening + $stockIn, 2);

            if ($log && $log->closing_qty !== null) {
                $qty = (float) $log->closing_qty;
            } elseif ($log) {
                $qty = $avail;
            } else {
                $qty = $opening;
            }

            $usage = $log
                ? (float) $log->usage_qty
                : ($qty <= $avail ? max(0.0, round($avail - $qty, 2)) : 0.0);

            $qtyText = $qty <= 0.0 ? '0' : AiecMaterial::formatQty($qty);
            $usageText = $usage <= 0.0 ? '0' : AiecMaterial::formatQty($usage);
            $edits[$stock->id] = [
                'qty' => $qtyText,
                'usage_qty' => $usageText,
                'available_qty' => $avail,
                'initial_qty' => $qtyText,
                'initial_usage_qty' => $usageText,
                'add_qty' => '',
                'is_nil' => false,
                'note' => (string) ($log?->note ?? $stock->note ?? ''),
            ];
        }

        $this->stockEdits = $edits;
        $this->editVersion++;
    }

    /**
     * Normalize `stockEdits` before saving closing stocks:
     * - Closing (`Sisa Stok`) is strictly read-only and derived from `(available - usage)`.
     * - If `available <= 0`, both usage and closing are locked to 0.
     * - If `is_nil` is ticked on an available item, forces usage = available and closing = 0.
     *
     * @return array<int|string, array{usage_qty: string, qty: string, note: mixed}>
     */
    private function normalizedClosingRows(): array
    {
        $rows = [];
        foreach ($this->stockEdits as $id => $row) {
            $avail = (float) ($row['available_qty'] ?? 0.0);
            if ($avail <= 0.0) {
                $rows[$id] = [
                    'usage_qty' => '0',
                    'qty' => '0',
                    'note' => $row['note'] ?? null,
                ];

                continue;
            }

            $isNil = ! empty($row['is_nil']);
            $used = $isNil
                ? $avail
                : min($avail, max(0.0, AiecMaterial::parseDecimal($row['usage_qty'] ?? 0)));
            $computedClosing = max(0.0, round($avail - $used, 2));

            $rows[$id] = [
                'usage_qty' => $used <= 0.0 ? '0' : AiecMaterial::formatQty($used),
                'qty' => $computedClosing <= 0.0 ? '0' : AiecMaterial::formatQty($computedClosing),
                'note' => $row['note'] ?? null,
            ];
        }

        return $rows;
    }

    /**
     * @param  Collection<int, string>  $presentCriteria
     * @return array<int, string>
     */
    private function orderedCriteriaList(Collection $presentCriteria): array
    {
        $list = AiecMaterial::DEFAULT_CRITERIA;
        foreach ($presentCriteria as $c) {
            $norm = strtoupper(trim((string) $c));
            if ($norm !== '' && ! in_array($norm, $list, true)) {
                $list[] = $norm;
            }
        }

        return $list;
    }

    /** @param array<int, string> $orderedCriteria */
    private function criteriaWeight(string $criteria, array $orderedCriteria): int
    {
        $idx = array_search(strtoupper(trim($criteria)), $orderedCriteria, true);

        return $idx === false ? 999 : $idx;
    }

    private function resetAllPagination(): void
    {
        $this->resetPage();
        $this->resetPage('usagePage');
        $this->resetPage('legacyUsagePage');
        $this->resetPage('masterPage');
    }

    /** @return array{0: string, 1: string, 2: string} */
    private function usagePeriodBounds(): array
    {
        return $this->periodBoundsFor($this->usagePeriod);
    }

    /** @return array{0: string, 1: string, 2: string} */
    private function periodBoundsFor(string $period): array
    {
        $now = Carbon::now();

        return match ($period) {
            'daily' => [$now->toDateString(), $now->toDateString(), $now->translatedFormat('d M Y')],
            'weekly' => [$now->copy()->startOfWeek()->toDateString(), $now->copy()->endOfWeek()->toDateString(), $now->copy()->startOfWeek()->format('d M').' - '.$now->copy()->endOfWeek()->format('d M Y')],
            'quarterly' => [$now->copy()->startOfQuarter()->toDateString(), $now->copy()->endOfQuarter()->toDateString(), 'Q'.$now->quarter.' '.$now->year],
            'yearly' => [$now->copy()->startOfYear()->toDateString(), $now->copy()->endOfYear()->toDateString(), 'Year '.$now->year],
            default => [$now->copy()->startOfMonth()->toDateString(), $now->copy()->endOfMonth()->toDateString(), $now->translatedFormat('F Y')],
        };
    }

    /**
     * @param  array<int, string>  $stations
     * @return array<string, array<int, string>>
     */
    private function matrixKorhubOptions(array $stations): array
    {
        $options = [];
        foreach (CbmStation::korhubStationMap() as $korhub => $khStations) {
            if ($korhub === RoleHelper::KORHUB_PAINTING) {
                continue;
            }
            $expandedKh = AiecStockService::expandStations($khStations);
            $intersect = array_values(array_intersect($stations, $expandedKh));
            if ($intersect !== []) {
                $options[$korhub] = $intersect;
            }
        }

        return $options;
    }

    /**
     * @param  array<int, string>  $stations
     * @return array<int, string>
     */
    private function resolveMatrixStations(array $stations): array
    {
        $korhub = trim($this->matrixKorhubFilter);
        if ($korhub === '') {
            return $stations;
        }

        $options = $this->matrixKorhubOptions($stations);
        if (! isset($options[$korhub])) {
            return $stations;
        }

        $filtered = array_values(array_intersect($stations, $options[$korhub]));
        sort($filtered);

        return $filtered;
    }
}
