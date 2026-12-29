<?php

namespace App\Livewire\Modules\Assets;

use App\Exports\AssetRequestsExport;
use App\Exports\AssetRequestTemplateExport;
use App\Exports\AssetsExport;
use App\Exports\AssetTemplateExport;
use App\Helpers\RoleHelper;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetMaintenanceLog;
use App\Models\AssetRequest;
use App\Models\CbmStation;
use App\Models\Division;
use App\Models\Employee;
use App\Services\Asset\QrCodeService;
use App\Services\Auth\StationScopeService;
use App\Services\Hr\EmployeeSqlExporter;
use App\Services\Master\MasterSettings;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
class Index extends Component
{
    use WithFileUploads, WithPagination;

    public string $activeTab = 'inventory'; // 'inventory' | 'requests'

    // ==========================================
    // TAB 1: DATABASE INVENTARIS ASET
    // ==========================================
    public string $search = '';

    public string $categoryFilter = '';

    public string $conditionFilter = '';

    public string $itemStateFilter = '';

    public string $userTypeFilter = '';

    public string $stationFilter = '';

    // Asset CRUD Form Modal
    public bool $isOpen = false;

    #[Locked]
    public ?int $assetId = null;

    public string $code = '';

    public ?string $barcode = null;

    public string $name = '';

    public ?string $type = null;

    public ?string $brand = null;

    public ?string $color = null;

    public ?string $year = null;

    public string $user_type = 'PERSONAL'; // PERSONAL / PUBLIC

    public ?string $pic_name = null;

    public ?string $pic_id_number = null;

    public ?string $room_name = null;

    public ?string $room_code = null;

    public string $category = 'IT';

    public string $asset_category = '';

    public string $item_state = 'NEW'; // NEW / SECOND

    public string $condition = 'GOOD'; // GOOD / UNDER REPAIR / BAD / LOST

    public ?string $station = null;

    public $division_id = null;

    public int $qty_total = 1;

    public string $unit = 'unit';

    public ?string $serial_no = null;

    public ?string $acquired_at = null;

    public ?string $notes = null;

    // Asset Detail Modal ("Bentuk Dokumen" / Lembar Inventaris)
    public bool $isDetailOpen = false;

    public ?int $detailAssetId = null;

    public string $detailScanStatus = '';

    // Quick Update Condition Modal
    public bool $isConditionModalOpen = false;

    #[Locked]
    public ?int $updateConditionAssetId = null;

    public string $newCondition = 'GOOD';

    public string $newItemState = 'NEW';

    public ?string $conditionRemarks = null;

    // Asset Import Modal
    public bool $isImportAssetOpen = false;

    public $assetUploadFile;

    // Lending / Assignment Modal
    public bool $lendOpen = false;

    public ?int $lendAssetId = null;

    public string $holderType = 'employee';

    public string $employeeSearch = '';

    public ?int $employeeId = null;

    public ?string $holderStation = null;

    public int $lendQty = 1;

    public ?string $dueBack = null;

    public ?string $lendNotes = null;

    public ?int $historyAssetId = null;

    public $assetPhoto = null;

    // Maintenance / Service Logging
    public bool $isMaintenanceModalOpen = false;

    public ?int $maintenanceAssetId = null;

    public string $maintenanceType = 'CORRECTIVE';

    public string $mConditionBefore = 'GOOD';

    public string $mConditionAfter = 'UNDER REPAIR';

    public string $issueDescription = '';

    public string $actionTaken = '';

    public string $technicianVendor = '';

    public string $reporterName = '';

    public ?string $startedAt = null;

    public ?string $completedAt = null;

    public string $maintenanceStatus = 'IN_PROGRESS';

    public ?float $maintenanceCost = null;

    // Asset Label Sticker Modal
    public bool $isStickerModalOpen = false;

    public ?int $stickerAssetId = null;

    // BAST (Berita Acara Serah Terima) Modal
    public bool $isBastModalOpen = false;

    public ?int $bastAssignmentId = null;

    // In-App QR/Barcode Camera Scanner
    public bool $isScannerOpen = false;

    // ==========================================
    // TAB 2: PENGAJUAN ASET GENERAL
    // ==========================================
    public string $requestSearch = '';

    public string $requestStatusFilter = '';

    public string $requestUserTypeFilter = '';

    // Request Form Modal
    public bool $isRequestOpen = false;

    public ?int $requestId = null;

    public ?string $req_no = null;

    public ?string $req_date = null;

    public ?string $req_requester_name = null;

    public ?string $req_requester_id = null;

    public string $req_title = '';

    public ?string $req_item_type = null;

    public string $req_category = 'GENERAL';

    public ?string $req_brand = null;

    public ?string $req_color = null;

    public ?string $req_year = null;

    public ?string $req_room_name = null;

    public ?string $req_room_code = null;

    public string $req_user_type = 'PUBLIC';

    public string $req_status = 'PROSES PENGAJUAN';

    public ?string $req_remarks = null;

    // Request Detail Modal
    public bool $isRequestDetailOpen = false;

    public ?int $detailRequestId = null;

    // Request Import Modal
    public bool $isImportRequestOpen = false;

    public $requestUploadFile;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('asset.view'), 403);

        if (! app()->runningUnitTests() && Asset::withTrashed()->count() === 0) {
            try {
                app(\Database\Seeders\InitialAssetsSeeder::class)->run();
            } catch (\Throwable) {
                // Keep page available if auto-seeding encounters a transient issue.
            }
        }
    }

    public function syncInitialAssets(): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);

        $beforeAssets = Asset::count();
        $beforeRequests = AssetRequest::count();
        app(\Database\Seeders\InitialAssetsSeeder::class)->run();
        $afterAssets = Asset::count();
        $afterRequests = AssetRequest::count();

        $addedAssets = max(0, $afterAssets - $beforeAssets);
        $addedRequests = max(0, $afterRequests - $beforeRequests);

        $this->resetPage('assets_page');
        $this->resetPage('requests_page');

        $msg = $addedAssets > 0 || $addedRequests > 0
            ? "Berhasil menarik {$addedAssets} aset dan {$addedRequests} pengajuan aset. Total inventaris: {$afterAssets}."
            : "Data aset sudah sinkron. Total inventaris: {$afterAssets} dan pengajuan: {$afterRequests}.";

        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
        session()->flash('success', $msg);
    }

    public function exportSql(EmployeeSqlExporter $exporter): StreamedResponse
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);

        $sql = $exporter->buildAssetsMysqlDump();
        $filename = 'Assets Data MySQL '.now()->format('Y-m-d').'.sql';

        return response()->streamDownload(function () use ($sql): void {
            echo $sql;
        }, $filename, [
            'Content-Type' => 'application/sql; charset=UTF-8',
        ]);
    }

    public function updatingSearch(): void
    {
        $this->resetPage('assets_page');
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage('assets_page');
    }

    public function updatingConditionFilter(): void
    {
        $this->resetPage('assets_page');
    }

    public function updatingItemStateFilter(): void
    {
        $this->resetPage('assets_page');
    }

    public function updatingUserTypeFilter(): void
    {
        $this->resetPage('assets_page');
    }

    public function updatingStationFilter(): void
    {
        $this->resetPage('assets_page');
    }

    public function updatingRequestSearch(): void
    {
        $this->resetPage('requests_page');
    }

    public function updatingRequestStatusFilter(): void
    {
        $this->resetPage('requests_page');
    }

    public function updatingRequestUserTypeFilter(): void
    {
        $this->resetPage('requests_page');
    }

    public function switchTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetPage($tab === 'requests' ? 'requests_page' : 'assets_page');
    }

    private function seesAll(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if ($user->can('registry.view_all') || StationScopeService::isExplicitAllStations($user)) {
            return true;
        }

        $explicit = StationScopeService::resolveExplicitScope($user);
        if ($explicit['explicit']) {
            return false;
        }

        return $user->hasAnyRole(RoleHelper::GENERAL_SCOPE_ROLES);
    }

    private function scoped()
    {
        $user = auth()->user();
        if ($this->seesAll()) {
            return Asset::query();
        }

        $allowedStations = CbmStation::operationalStationsForUser($user);

        return Asset::query()->where(function ($w) use ($user, $allowedStations): void {
            if ($user->division_id) {
                $w->orWhere('division_id', $user->division_id);
            }
            if ($allowedStations !== null && $allowedStations !== []) {
                $w->orWhereIn('station', $allowedStations);
            } elseif ($allowedStations === null && filled($user->station)) {
                $w->orWhere('station', strtoupper(trim((string) $user->station)));
            }
            if (! $user->division_id && ($allowedStations === null ? ! filled($user->station) : $allowedStations === [])) {
                $w->whereRaw('1 = 0');
            }
        });
    }

    // ==========================================
    // TAB 1 METHODS: INVENTARIS ASET
    // ==========================================
    public function create(): void
    {
        $this->openCreate();
    }

    public function openCreate(): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $this->resetAssetForm();
        $this->division_id = $this->seesAll() ? null : auth()->user()->division_id;
        $this->station = $this->seesAll() ? null : auth()->user()->station;
        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->resetAssetForm();
    }

    public function edit(int $id): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $asset = $this->scoped()->findOrFail($id);

        $this->assetId = $asset->id;
        $this->code = $asset->code;
        $this->barcode = $asset->barcode;
        $this->name = $asset->name;
        $this->type = $asset->type;
        $this->brand = $asset->brand;
        $this->color = $asset->color;
        $this->year = $asset->year;
        $this->user_type = $asset->user_type ?? 'PERSONAL';
        $this->pic_name = $asset->pic_name;
        $this->pic_id_number = $asset->pic_id_number;
        $this->room_name = $asset->room_name;
        $this->room_code = $asset->room_code;
        $this->category = $asset->category ?? 'IT';
        $this->asset_category = $this->category;
        $this->item_state = $asset->item_state ?? 'NEW';
        $this->condition = $asset->condition ?? 'GOOD';
        $this->station = $asset->station;
        $this->division_id = $asset->division_id;
        $this->qty_total = $asset->qty_total ?? 1;
        $this->unit = $asset->unit ?? 'unit';
        $this->serial_no = $asset->serial_no;
        $this->acquired_at = $asset->acquired_at?->format('Y-m-d');
        $this->notes = $asset->notes;

        $this->isOpen = true;
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $master = app(MasterSettings::class);
        $this->code = strtoupper(trim($this->code));

        $catEntries = $master->entries('asset_category');
        if (! empty($this->asset_category) && ! empty($catEntries)) {
            $this->validate([
                'asset_category' => ['required', Rule::in(array_keys($catEntries))],
            ]);
        }

        $inUse = $this->assetId ? (int) AssetAssignment::where('asset_id', $this->assetId)->whereNull('returned_at')->sum('qty') : 0;

        $this->validate([
            'code' => ['required', 'string', 'max:60', Rule::unique('assets', 'code')->ignore($this->assetId)->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255'],
            'condition' => ['required', 'string', 'max:30'],
            'item_state' => ['required', 'in:NEW,SECOND'],
            'qty_total' => ['required', 'integer', 'min:'.max(1, $inUse)],
            'user_type' => ['required', 'in:PERSONAL,PUBLIC'],
        ]);

        $finalItemState = $this->item_state;
        $handoverNotes = '';
        $existing = null;

        if ($this->assetId) {
            $existing = $this->scoped()->findOrFail($this->assetId);
            $picChanged = ($existing->pic_name && $this->pic_name && trim((string) $existing->pic_name) !== trim((string) $this->pic_name))
                || ($existing->pic_id_number && $this->pic_id_number && trim((string) $existing->pic_id_number) !== trim((string) $this->pic_id_number));

            if ($picChanged) {
                $finalItemState = 'SECOND';
                $this->item_state = 'SECOND';
                $date = now()->format('d/m/Y H:i');
                $oldHolder = $existing->pic_name ?: ($existing->room_name ?: 'Sebelumnya');
                $newHolder = $this->pic_name ?: ($this->room_name ?: 'Baru');
                $handoverNotes = "[{$date}] Handover alih kepemilikan dari {$oldHolder} ke {$newHolder}. Status unit dialihkan menjadi SECOND.";
            }
        }

        if (! $this->seesAll()) {
            $actor = auth()->user();
            if ($actor?->division_id) {
                $this->division_id = $actor->division_id;
            }
            if ($actor?->station) {
                $this->station = strtoupper(trim((string) $actor->station));
            }
        }

        $allNotes = trim(($this->notes ? $this->notes."\n" : '').$handoverNotes);
        $barcodeVal = $this->barcode ?: $this->code;
        $categoryVal = $this->asset_category ?: $this->category;

        $photoPath = $existing?->photo_path ?? null;
        if ($this->assetPhoto) {
            $this->validate([
                'assetPhoto' => ['image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120'],
            ]);
            $photoPath = app(\App\Services\Cloud\ModuleMediaDriveService::class)->store($this->assetPhoto, 'assets-photos', 'assets/photos', true);
        }

        $asset = Asset::updateOrCreate(
            ['id' => $this->assetId],
            [
                'code' => $this->code,
                'barcode' => $barcodeVal,
                'name' => $this->name,
                'type' => $this->type,
                'brand' => $this->brand,
                'color' => $this->color,
                'year' => $this->year,
                'user_type' => $this->user_type,
                'pic_name' => $this->pic_name,
                'pic_id_number' => $this->pic_id_number,
                'room_name' => $this->room_name,
                'room_code' => $this->room_code,
                'category' => $categoryVal ?: 'IT',
                'item_state' => $finalItemState,
                'condition' => $this->condition,
                'station' => $this->station ? strtoupper($this->station) : null,
                'division_id' => $this->division_id,
                'qty_total' => $this->qty_total,
                'unit' => $this->unit ?: 'unit',
                'serial_no' => $this->serial_no,
                'acquired_at' => $this->acquired_at ?: null,
                'photo_path' => $photoPath,
                'notes' => $allNotes ?: null,
            ]
        );

        $this->isOpen = false;
        $this->resetAssetForm();
        session()->flash('success', "Aset {$asset->name} kode {$asset->code} berhasil disimpan.");
    }

    public function delete(int $id): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $asset = $this->scoped()->findOrFail($id);
        $inUse = (int) AssetAssignment::where('asset_id', $asset->id)->whereNull('returned_at')->sum('qty');
        if ($inUse > 0) {
            session()->flash('error', "Aset tidak dapat dihapus karena masih ada {$inUse} unit yang sedang digunakan.");

            return;
        }

        $name = $asset->name;
        $asset->delete();
        session()->flash('success', "Aset {$name} berhasil dihapus.");
    }

    public function showDetail(int $id): void
    {
        $asset = $this->scoped()->find($id);
        if (! $asset) {
            return;
        }

        $this->isStickerModalOpen = false;
        $this->isRequestDetailOpen = false;
        $this->isBastModalOpen = false;
        $this->isScannerOpen = false;
        $this->detailAssetId = $asset->id;
        $this->detailScanStatus = '';
        $this->isDetailOpen = true;
    }

    public function closeDetail(): void
    {
        $this->detailAssetId = null;
        $this->detailScanStatus = '';
        $this->isDetailOpen = false;
    }

    public function openUpdateCondition(int $id): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $asset = $this->scoped()->findOrFail($id);
        $this->updateConditionAssetId = $asset->id;
        $this->newCondition = $asset->condition ?? 'GOOD';
        $this->newItemState = $asset->item_state ?? 'NEW';
        $this->conditionRemarks = null;
        $this->isConditionModalOpen = true;
    }

    public function closeUpdateCondition(): void
    {
        $this->isConditionModalOpen = false;
        $this->updateConditionAssetId = null;
        $this->conditionRemarks = null;
    }

    public function saveCondition(): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $asset = $this->scoped()->findOrFail($this->updateConditionAssetId);

        $this->validate([
            'newCondition' => ['required', 'string', 'max:30'],
            'newItemState' => ['required', 'in:NEW,SECOND'],
            'conditionRemarks' => ['nullable', 'string', 'max:500'],
        ]);

        $oldCondition = $asset->condition;
        $oldState = $asset->item_state ?? 'NEW';
        $date = now()->format('d/m/Y H:i');

        $changes = [];
        if ($oldCondition !== $this->newCondition) {
            $changes[] = "Kondisi: {$oldCondition} -> {$this->newCondition}";
        }
        if ($oldState !== $this->newItemState) {
            $changes[] = "Status: {$oldState} -> {$this->newItemState}";
        }

        $logNote = '';
        if (! empty($changes) || $this->conditionRemarks) {
            $changeStr = ! empty($changes) ? implode(', ', $changes) : 'Pembaruan status';
            $rem = $this->conditionRemarks ? " - {$this->conditionRemarks}" : '';
            $logNote = "[{$date}] {$changeStr}{$rem}";
        }

        $newNotes = trim(($asset->notes ? $asset->notes."\n" : '').$logNote);

        $asset->update([
            'condition' => $this->newCondition,
            'item_state' => $this->newItemState,
            'notes' => $newNotes ?: $asset->notes,
        ]);

        $this->closeUpdateCondition();
        session()->flash('success', "Kondisi & status aset {$asset->name} kode {$asset->code} berhasil diperbarui.");
    }

    public function exportAssets()
    {
        $filename = 'Database Asset CBM '.date('Ymd His').'.xlsx';

        return Excel::download(new AssetsExport(
            search: $this->search,
            categoryFilter: $this->categoryFilter,
            stationFilter: $this->stationFilter,
            userTypeFilter: $this->userTypeFilter,
            conditionFilter: $this->conditionFilter,
            itemStateFilter: $this->itemStateFilter
        ), $filename);
    }

    public function downloadAssetTemplate()
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $filename = 'Template Import Asset CBM.xlsx';

        return Excel::download(new AssetTemplateExport, $filename);
    }

    public function downloadRequestTemplate()
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $filename = 'Template Import Pengajuan Asset General.xlsx';

        return Excel::download(new AssetRequestTemplateExport, $filename);
    }

    public function openMaintenanceModal(int $assetId): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $asset = Asset::findOrFail($assetId);
        $this->maintenanceAssetId = $asset->id;
        $this->mConditionBefore = $asset->condition ?? 'GOOD';
        $this->mConditionAfter = 'UNDER REPAIR';
        $this->issueDescription = '';
        $this->actionTaken = '';
        $this->technicianVendor = '';
        $this->reporterName = auth()->user()?->name ?? $asset->pic_name ?? '';
        $this->startedAt = now()->format('Y-m-d');
        $this->completedAt = null;
        $this->maintenanceStatus = 'IN_PROGRESS';
        $this->maintenanceCost = null;
        $this->isMaintenanceModalOpen = true;
    }

    public function closeMaintenanceModal(): void
    {
        $this->isMaintenanceModalOpen = false;
        $this->maintenanceAssetId = null;
    }

    public function saveMaintenance(): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $this->validate([
            'issueDescription' => 'required|string|min:5|max:1000',
            'mConditionAfter' => ['required', Rule::in(app(MasterSettings::class)->codes('asset_condition'))],
            'maintenanceStatus' => 'required|in:IN_PROGRESS,COMPLETED,WAITING_PARTS,CANCELLED',
        ]);

        $asset = Asset::findOrFail($this->maintenanceAssetId);
        $ticketNo = 'MT-'.date('Y').'-'.str_pad((string) (AssetMaintenanceLog::count() + 1), 4, '0', STR_PAD_LEFT);

        AssetMaintenanceLog::create([
            'asset_id' => $asset->id,
            'reported_by_id' => auth()->id(),
            'ticket_no' => $ticketNo,
            'reporter_name' => $this->reporterName ?: auth()->user()->name,
            'maintenance_type' => $this->maintenanceType,
            'condition_before' => $this->mConditionBefore,
            'condition_after' => $this->mConditionAfter,
            'issue_description' => $this->issueDescription,
            'action_taken' => $this->actionTaken,
            'technician_vendor' => $this->technicianVendor,
            'cost' => $this->maintenanceCost ?? 0,
            'started_at' => $this->startedAt ?: now()->toDateString(),
            'completed_at' => $this->maintenanceStatus === 'COMPLETED' ? ($this->completedAt ?: now()->toDateString()) : null,
            'status' => $this->maintenanceStatus,
        ]);

        $date = now()->format('d/m/Y H:i');
        $logNote = "[{$date}] Servis {$ticketNo} {$this->maintenanceStatus}: {$this->issueDescription}";
        $newNotes = trim(($asset->notes ? $asset->notes."\n" : '').$logNote);

        $asset->update([
            'condition' => $this->mConditionAfter,
            'notes' => $newNotes,
        ]);

        session()->flash('success', "Tiket servis {$ticketNo} dicatat & kondisi {$asset->name} diperbarui.");
        $this->closeMaintenanceModal();
    }

    public function openSticker(int $assetId): void
    {
        $this->stickerAssetId = $assetId;
        $this->isStickerModalOpen = true;
    }

    public function closeSticker(): void
    {
        $this->isStickerModalOpen = false;
        $this->stickerAssetId = null;
    }

    public function openBast(int $assignmentId): void
    {
        $this->bastAssignmentId = $assignmentId;
        $this->isBastModalOpen = true;
    }

    public function closeBast(): void
    {
        $this->isBastModalOpen = false;
        $this->bastAssignmentId = null;
    }

    public function openScanner(): void
    {
        $this->isScannerOpen = true;
    }

    public function closeScanner(): void
    {
        $this->isScannerOpen = false;
    }

    public function scanCode(string $code): void
    {
        $rawInput = trim($code);
        if ($rawInput === '') {
            return;
        }

        $this->isScannerOpen = false;
        $scannedSig = null;

        // Parse track URL and optional signature token
        if (preg_match('~/assets/track/([^/?#]+)~', $rawInput, $matches)) {
            $code = urldecode($matches[1]);
            $queryStr = parse_url($rawInput, PHP_URL_QUERY);
            if (is_string($queryStr) && $queryStr !== '') {
                parse_str($queryStr, $queryParams);
                $scannedSig = isset($queryParams['sig']) ? trim((string) $queryParams['sig']) : null;
            }
        } else {
            $code = $rawInput;
        }

        // 1. Search in Assets by code or barcode
        $asset = Asset::where('code', $code)
            ->orWhere('barcode', $code)
            ->first();

        if ($asset) {
            $this->isDetailOpen = true;
            $this->detailAssetId = $asset->id;

            if ($scannedSig !== null && $scannedSig !== '') {
                if (QrCodeService::verifyAssetSignature($asset, $scannedSig)) {
                    $this->detailScanStatus = 'verified';
                    session()->flash('success', "QR VALID · Aset {$asset->name} kode {$asset->code} terverifikasi resmi.");
                } else {
                    $this->detailScanStatus = 'tampered';
                    session()->flash('error', "PERINGATAN · Tanda tangan QR aset {$asset->code} tidak cocok.");
                }
            } else {
                $this->detailScanStatus = 'registered_legacy';
                session()->flash('success', "Aset {$asset->name} kode {$asset->code} ditemukan di database inventaris.");
            }

            return;
        }

        // 2. Search in Asset Requests by request_no or barcode
        $request = AssetRequest::where('request_no', $code)
            ->orWhere('barcode', $code)
            ->first();

        if ($request) {
            $this->isRequestDetailOpen = true;
            $this->detailRequestId = $request->id;
            session()->flash('success', "Pengajuan {$request->title} nomor {$request->request_no} berhasil dipindai.");

            return;
        }

        $this->detailScanStatus = '';
        session()->flash('error', "TIDAK VALID · Kode {$code} tidak terdaftar dalam sistem inventaris aset CBM.");
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->categoryFilter = '';
        $this->conditionFilter = '';
        $this->itemStateFilter = '';
        $this->userTypeFilter = '';
        $this->stationFilter = '';
        $this->resetPage('assets_page');
    }

    public function resetRequestFilters(): void
    {
        $this->requestSearch = '';
        $this->requestStatusFilter = '';
        $this->requestUserTypeFilter = '';
        $this->resetPage('requests_page');
    }

    public function quickFilterCondition(string $condition): void
    {
        $this->conditionFilter = ($this->conditionFilter === $condition) ? '' : $condition;
        $this->resetPage('assets_page');
    }

    public function quickFilterState(string $state): void
    {
        $this->itemStateFilter = ($this->itemStateFilter === $state) ? '' : $state;
        $this->resetPage('assets_page');
    }

    public function quickFilterUserType(string $userType): void
    {
        $this->userTypeFilter = ($this->userTypeFilter === $userType) ? '' : $userType;
        $this->resetPage('assets_page');
    }

    public function quickFilterRequestStatus(string $status): void
    {
        $this->requestStatusFilter = ($this->requestStatusFilter === $status) ? '' : $status;
        $this->resetPage('requests_page');
    }

    public function openImportAsset(): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $this->assetUploadFile = null;
        $this->isImportAssetOpen = true;
    }

    public function closeImportAsset(): void
    {
        $this->isImportAssetOpen = false;
        $this->assetUploadFile = null;
    }

    public function processImportAsset(): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $this->validate([
            'assetUploadFile' => ['required', 'file', 'extensions:xlsx,xls,xlsm,csv', 'max:51200'],
        ]);

        $path = $this->assetUploadFile->getRealPath();
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();

        $imported = 0;
        for ($r = 2; $r <= $highestRow; $r++) {
            $ts = $sheet->getCell('A'.$r)->getValue();
            $name = trim((string) $sheet->getCell('B'.$r)->getValue());
            $idNum = trim((string) $sheet->getCell('C'.$r)->getValue());
            $assetName = trim((string) $sheet->getCell('D'.$r)->getValue());
            $barcode = trim((string) $sheet->getCell('E'.$r)->getValue());
            $year = trim((string) $sheet->getCell('F'.$r)->getValue());
            $roomName = trim((string) $sheet->getCell('G'.$r)->getValue());
            $roomCode = trim((string) $sheet->getCell('H'.$r)->getValue());
            $color = trim((string) $sheet->getCell('I'.$r)->getValue());
            $brand = trim((string) $sheet->getCell('J'.$r)->getValue());
            $userType = trim((string) $sheet->getCell('K'.$r)->getValue());
            $type = trim((string) $sheet->getCell('L'.$r)->getValue());

            if (empty($assetName) && empty($barcode)) {
                continue;
            }

            $code = ! empty($barcode) && $barcode !== '-' ? $barcode : 'AST-'.($year ?: '2025').'-'.str_pad((string) $r, 4, '0', STR_PAD_LEFT);
            $acquiredAt = is_numeric($ts) ? Date::excelToDateTimeObject($ts)->format('Y-m-d') : ($year ? "{$year}-01-01" : null);

            Asset::updateOrCreate(
                ['code' => $code],
                [
                    'barcode' => ! empty($barcode) && $barcode !== '-' ? $barcode : $code,
                    'name' => $assetName ?: 'ASSET LAINNYA',
                    'type' => $type !== 'NO' && $type !== '-' ? $type : null,
                    'brand' => $brand !== 'NO' && $brand !== '-' ? $brand : null,
                    'color' => $color !== 'NO' && $color !== '-' ? $color : null,
                    'year' => $year ?: null,
                    'user_type' => strtoupper($userType) === 'PUBLIC' ? 'PUBLIC' : 'PERSONAL',
                    'pic_name' => $name ?: null,
                    'pic_id_number' => $idNum ?: null,
                    'room_name' => $roomName ?: null,
                    'room_code' => $roomCode ?: null,
                    'category' => 'IT',
                    'item_state' => 'NEW',
                    'condition' => 'GOOD',
                    'station' => 'CGK',
                    'qty_total' => 1,
                    'unit' => 'unit',
                    'acquired_at' => $acquiredAt,
                ]
            );
            $imported++;
        }

        $this->isImportAssetOpen = false;
        $this->assetUploadFile = null;
        session()->flash('success', "Berhasil mengimpor {$imported} baris data inventaris aset.");
    }

    // ==========================================
    // TAB 2 METHODS: PENGAJUAN ASET GENERAL
    // ==========================================
    public function openCreateRequest(): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $this->resetRequestForm();
        $this->isRequestOpen = true;
    }

    public function closeRequest(): void
    {
        $this->isRequestOpen = false;
        $this->resetRequestForm();
    }

    public function editRequest(int $id): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $req = AssetRequest::findOrFail($id);

        $this->requestId = $req->id;
        $this->req_no = $req->request_no;
        $this->req_date = $req->request_date?->format('Y-m-d\TH:i');
        $this->req_requester_name = $req->requester_name;
        $this->req_requester_id = $req->requester_id_number;
        $this->req_title = $req->title;
        $this->req_item_type = $req->item_type;
        $this->req_category = $req->category ?? 'GENERAL';
        $this->req_brand = $req->brand;
        $this->req_color = $req->color;
        $this->req_year = $req->year;
        $this->req_room_name = $req->room_name;
        $this->req_room_code = $req->room_code;
        $this->req_user_type = $req->user_type ?? 'PUBLIC';
        $this->req_status = $req->status ?? 'PROSES PENGAJUAN';
        $this->req_remarks = $req->remarks;

        $this->isRequestOpen = true;
    }

    public function saveRequest(): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);

        $this->validate([
            'req_title' => ['required', 'string', 'max:500'],
            'req_status' => ['required', 'string', 'max:50'],
        ]);

        $reqNo = $this->req_no ?: 'REQ-'.date('Ym').'-'.str_pad((string) (AssetRequest::count() + 1), 4, '0', STR_PAD_LEFT);

        $req = AssetRequest::updateOrCreate(
            ['id' => $this->requestId],
            [
                'request_no' => $reqNo,
                'request_date' => $this->req_date ?: now(),
                'requester_name' => $this->req_requester_name,
                'requester_id_number' => $this->req_requester_id,
                'title' => $this->req_title,
                'item_type' => $this->req_item_type,
                'category' => $this->req_category ?: 'GENERAL',
                'brand' => $this->req_brand,
                'color' => $this->req_color,
                'year' => $this->req_year ?: date('Y'),
                'room_name' => $this->req_room_name,
                'room_code' => $this->req_room_code,
                'user_type' => $this->req_user_type ?: 'PUBLIC',
                'status' => $this->req_status,
                'remarks' => $this->req_remarks,
            ]
        );

        $this->isRequestOpen = false;
        $this->resetRequestForm();
        session()->flash('success', "Pengajuan {$req->request_no} berhasil disimpan.");
    }

    public function deleteRequest(int $id): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $req = AssetRequest::findOrFail($id);
        $reqNo = $req->request_no;
        $req->delete();
        session()->flash('success', "Pengajuan {$reqNo} berhasil dihapus.");
    }

    public function showRequestDetail(int $id): void
    {
        $req = AssetRequest::find($id);
        if (! $req) {
            return;
        }

        $this->isDetailOpen = false;
        $this->isStickerModalOpen = false;
        $this->isBastModalOpen = false;
        $this->isScannerOpen = false;
        $this->detailRequestId = $req->id;
        $this->isRequestDetailOpen = true;
    }

    public function closeRequestDetail(): void
    {
        $this->detailRequestId = null;
        $this->isRequestDetailOpen = false;
    }

    /**
     * Konversi pengajuan yang sudah diterima menjadi data aset aktif di Database Aset.
     */
    public function convertToActiveAsset(int $id): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $req = AssetRequest::findOrFail($id);

        if ($req->converted_asset_id) {
            session()->flash('error', 'Pengajuan ini sudah pernah didaftarkan ke Database Aset.');

            return;
        }

        $code = 'AST-'.($req->year ?: date('Y')).'-'.str_pad((string) (Asset::count() + 1), 4, '0', STR_PAD_LEFT);

        $asset = Asset::create([
            'code' => $code,
            'barcode' => $req->request_no ?: $code,
            'name' => $req->title,
            'type' => $req->item_type,
            'brand' => $req->brand,
            'color' => $req->color,
            'year' => $req->year ?: date('Y'),
            'user_type' => $req->user_type,
            'pic_name' => $req->requester_name,
            'pic_id_number' => $req->requester_id_number,
            'room_name' => $req->room_name,
            'room_code' => $req->room_code,
            'category' => $req->category === 'IT' ? 'IT' : 'GENERAL',
            'item_state' => 'NEW',
            'condition' => 'GOOD',
            'station' => 'CGK',
            'qty_total' => 1,
            'unit' => 'unit',
            'acquired_at' => now()->toDateString(),
            'notes' => 'Didaftarkan dari pengajuan: '.$req->request_no.', '.$req->remarks,
        ]);

        $req->update([
            'converted_asset_id' => $asset->id,
            'status' => 'SUDAH DITERIMA',
        ]);

        session()->flash('success', "Berhasil mendaftarkan aset baru {$asset->name} kode {$asset->code} dari pengajuan {$req->request_no}!");
    }

    public function exportRequests()
    {
        $filename = 'Pengajuan Asset General CBM '.date('Ymd His').'.xlsx';

        return Excel::download(new AssetRequestsExport(
            search: $this->requestSearch,
            statusFilter: $this->requestStatusFilter,
            userTypeFilter: $this->requestUserTypeFilter
        ), $filename);
    }

    public function openImportRequest(): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $this->requestUploadFile = null;
        $this->isImportRequestOpen = true;
    }

    public function closeImportRequest(): void
    {
        $this->isImportRequestOpen = false;
        $this->requestUploadFile = null;
    }

    public function processImportRequest(): void
    {
        abort_unless(auth()->user()->can('asset.manage'), 403);
        $this->validate([
            'requestUploadFile' => ['required', 'file', 'extensions:xlsx,xls,xlsm,csv', 'max:51200'],
        ]);

        $path = $this->requestUploadFile->getRealPath();
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();

        $imported = 0;
        for ($r = 2; $r <= $highestRow; $r++) {
            $no = $sheet->getCell('A'.$r)->getValue();
            $ts = $sheet->getCell('B'.$r)->getValue();
            $name = trim((string) $sheet->getCell('C'.$r)->getValue());
            $idNum = trim((string) $sheet->getCell('D'.$r)->getValue());
            $assetName = trim((string) $sheet->getCell('E'.$r)->getValue());
            $barcode = trim((string) $sheet->getCell('F'.$r)->getValue());
            $barcode = ltrim($barcode, "'");
            $rawYear = trim((string) $sheet->getCell('G'.$r)->getValue());
            $year = preg_match('/^\d{4}$/', $rawYear) ? $rawYear : '2026';
            $roomName = trim((string) $sheet->getCell('H'.$r)->getValue());
            $roomCode = trim((string) $sheet->getCell('I'.$r)->getValue());
            $color = trim((string) $sheet->getCell('J'.$r)->getValue());
            $brand = trim((string) $sheet->getCell('K'.$r)->getValue());
            $userType = trim((string) $sheet->getCell('L'.$r)->getValue());
            $type = trim((string) $sheet->getCell('M'.$r)->getValue());
            $remarks = trim((string) $sheet->getCell('N'.$r)->getValue());

            if (empty($assetName) && empty($type)) {
                continue;
            }

            $reqNo = ! empty($barcode) && $barcode !== '-' ? $barcode : 'REQ-'.$year.'-'.str_pad((string) $no, 3, '0', STR_PAD_LEFT);
            $reqDate = is_numeric($ts) ? Date::excelToDateTimeObject($ts)->format('Y-m-d H:i:s') : "{$year}-01-01 00:00:00";

            $status = 'PROSES PENGAJUAN';
            $upperRem = strtoupper($remarks);
            if (str_contains($upperRem, 'SUDAH DITERIMA') && ! str_contains($upperRem, 'BELUM')) {
                $status = 'SUDAH DITERIMA';
            } elseif (str_contains($upperRem, 'BELUM') || str_contains($upperRem, 'SEBAGIAN')) {
                $status = 'SEBAGIAN DITERIMA';
            }

            AssetRequest::updateOrCreate(
                [
                    'request_no' => $reqNo,
                    'title' => $assetName ?: $type,
                ],
                [
                    'request_date' => $reqDate,
                    'requester_name' => $name ?: null,
                    'requester_id_number' => $idNum ?: null,
                    'item_type' => $type ?: null,
                    'category' => 'GENERAL',
                    'brand' => $brand !== '-' && $brand !== 'NO' ? $brand : null,
                    'color' => $color !== '-' && $color !== 'NO' ? $color : null,
                    'year' => $year,
                    'room_name' => $roomName ?: null,
                    'room_code' => $roomCode ?: null,
                    'user_type' => strtoupper($userType) === 'PERSONAL' || strtoupper($userType) === 'PERSONEL' ? 'PERSONAL' : 'PUBLIC',
                    'status' => $status,
                    'remarks' => $remarks ?: null,
                ]
            );
            $imported++;
        }

        $this->isImportRequestOpen = false;
        $this->requestUploadFile = null;
        session()->flash('success', "Berhasil mengimpor {$imported} baris data pengajuan aset general.");
    }

    // ==========================================
    // LENDING / ASSIGNMENT METHODS (EXISTING)
    // ==========================================
    public function openLend(int $id): void
    {
        abort_unless(auth()->user()->can('asset.assign'), 403);
        $this->lendAssetId = $id;
        $this->holderType = 'employee';
        $this->employeeSearch = '';
        $this->employeeId = null;
        $this->holderStation = auth()->user()->station ?? null;
        $this->lendQty = 1;
        $this->dueBack = null;
        $this->lendNotes = null;
        $this->lendOpen = true;
    }

    public function closeLend(): void
    {
        $this->lendOpen = false;
        $this->lendAssetId = null;
    }

    public function chooseEmployee(int $id): void
    {
        $e = Employee::find($id);
        if ($e) {
            $this->employeeId = $e->id;
            $this->employeeSearch = "{$e->name} {$e->nik}";
        }
    }

    public function lend(): void
    {
        abort_unless(auth()->user()->can('asset.assign'), 403);
        $asset = $this->scoped()->findOrFail($this->lendAssetId);

        $this->validate([
            'holderType' => ['required', 'in:employee,station'],
            'employeeId' => [Rule::requiredIf($this->holderType === 'employee'), 'nullable', 'exists:employees,id'],
            'holderStation' => [Rule::requiredIf($this->holderType === 'station'), 'nullable', 'string', 'max:10'],
            'lendQty' => ['required', 'integer', 'min:1', 'max:'.max(1, $asset->unitsAvailable())],
            'dueBack' => ['nullable', 'date'],
        ]);

        $holderName = null;
        if ($this->holderType === 'employee') {
            $emp = Employee::find($this->employeeId);
            $holderName = $emp?->name;
        } else {
            $holderName = 'Station '.strtoupper((string) $this->holderStation);
        }

        AssetAssignment::create([
            'asset_id' => $asset->id,
            'holder_type' => $this->holderType,
            'employee_id' => $this->holderType === 'employee' ? $this->employeeId : null,
            'holder_name' => $holderName,
            'qty' => $this->lendQty,
            'assigned_at' => now()->toDateString(),
            'due_back' => $this->dueBack ?: null,
            'assigned_by' => auth()->id(),
            'notes' => $this->lendNotes,
        ]);

        $this->closeLend();
        $this->historyAssetId = $asset->id;
        session()->flash('success', "Aset berhasil diserahkan ke {$holderName}.");
    }

    public function giveBack(int $assignmentId): void
    {
        abort_unless(auth()->user()->can('asset.assign'), 403);
        $a = AssetAssignment::whereNull('returned_at')->findOrFail($assignmentId);
        $this->scoped()->findOrFail($a->asset_id);
        $a->update(['returned_at' => now()->toDateString()]);
        session()->flash('success', 'Aset telah dikembalikan.');
    }

    public function showHistory(?int $id): void
    {
        $this->historyAssetId = $id === $this->historyAssetId ? null : $id;
    }

    private function resetAssetForm(): void
    {
        $this->assetId = null;
        $this->code = '';
        $this->barcode = null;
        $this->name = '';
        $this->type = null;
        $this->brand = null;
        $this->color = null;
        $this->year = date('Y');
        $this->user_type = 'PERSONAL';
        $this->pic_name = null;
        $this->pic_id_number = null;
        $this->room_name = null;
        $this->room_code = null;
        $this->category = 'IT';
        $this->item_state = 'NEW';
        $this->condition = 'GOOD';
        $this->station = auth()->user()->station ?? 'CGK';
        $this->division_id = auth()->user()->division_id ?? null;
        $this->qty_total = 1;
        $this->unit = 'unit';
        $this->serial_no = null;
        $this->acquired_at = null;
        $this->notes = null;
    }

    private function resetRequestForm(): void
    {
        $this->requestId = null;
        $this->req_no = null;
        $this->req_date = now()->format('Y-m-d\TH:i');
        $this->req_requester_name = auth()->user()->name ?? null;
        $this->req_requester_id = auth()->user()->nik ?? null;
        $this->req_title = '';
        $this->req_item_type = null;
        $this->req_category = 'GENERAL';
        $this->req_brand = null;
        $this->req_color = null;
        $this->req_year = date('Y');
        $this->req_room_name = null;
        $this->req_room_code = null;
        $this->req_user_type = 'PUBLIC';
        $this->req_status = 'PROSES PENGAJUAN';
        $this->req_remarks = null;
    }

    public function render()
    {
        $user = auth()->user();
        $seesAll = $this->seesAll();

        // Query Tab 1: Assets
        $assetQuery = $this->scoped();
        if ($this->search) {
            $s = trim($this->search);
            $assetQuery->where(function ($q) use ($s) {
                $q->where('code', 'like', "%{$s}%")
                    ->orWhere('barcode', 'like', "%{$s}%")
                    ->orWhere('name', 'like', "%{$s}%")
                    ->orWhere('type', 'like', "%{$s}%")
                    ->orWhere('brand', 'like', "%{$s}%")
                    ->orWhere('pic_name', 'like', "%{$s}%")
                    ->orWhere('pic_id_number', 'like', "%{$s}%")
                    ->orWhere('room_name', 'like', "%{$s}%")
                    ->orWhere('room_code', 'like', "%{$s}%")
                    ->orWhere('serial_no', 'like', "%{$s}%");
            });
        }
        if ($this->categoryFilter) {
            $assetQuery->where('category', $this->categoryFilter);
        }
        if ($this->conditionFilter) {
            $assetQuery->where('condition', $this->conditionFilter);
        }
        if ($this->itemStateFilter) {
            $assetQuery->where('item_state', $this->itemStateFilter);
        }
        if ($this->userTypeFilter) {
            $assetQuery->where('user_type', $this->userTypeFilter);
        }
        if ($this->stationFilter) {
            $assetQuery->where('station', $this->stationFilter);
        }

        $assets = $assetQuery->orderByDesc('id')->scrollPaginate(25, ['*'], 'assets_page');

        // Query Tab 2: Requests
        $requestQuery = AssetRequest::query();
        if ($this->requestSearch) {
            $rs = trim($this->requestSearch);
            $requestQuery->where(function ($q) use ($rs) {
                $q->where('request_no', 'like', "%{$rs}%")
                    ->orWhere('title', 'like', "%{$rs}%")
                    ->orWhere('item_type', 'like', "%{$rs}%")
                    ->orWhere('requester_name', 'like', "%{$rs}%")
                    ->orWhere('requester_id_number', 'like', "%{$rs}%")
                    ->orWhere('room_name', 'like', "%{$rs}%")
                    ->orWhere('remarks', 'like', "%{$rs}%");
            });
        }
        if ($this->requestStatusFilter) {
            $requestQuery->where('status', $this->requestStatusFilter);
        }
        if ($this->requestUserTypeFilter) {
            $requestQuery->where('user_type', $this->requestUserTypeFilter);
        }

        $requests = $requestQuery->orderByDesc('id')->scrollPaginate(25, ['*'], 'requests_page');

        // Summary KPI Metrics
        $totalAssets = Asset::count();
        $totalConditionGood = Asset::whereIn('condition', ['GOOD', 'BAIK'])->count();
        $totalConditionRepair = Asset::whereIn('condition', ['UNDER REPAIR', 'PERBAIKAN'])->count();
        $totalConditionBad = Asset::whereIn('condition', ['BAD', 'RUSAK', 'LOST', 'HILANG'])->count();
        $totalStateNew = Asset::where('item_state', 'NEW')->count();
        $totalStateSecond = Asset::where('item_state', 'SECOND')->count();
        $totalPersonal = Asset::where('user_type', 'PERSONAL')->count();
        $totalPublic = Asset::where('user_type', 'PUBLIC')->count();

        $totalRequests = AssetRequest::count();
        $totalReqDiterima = AssetRequest::where('status', 'SUDAH DITERIMA')->count();
        $totalReqSebagian = AssetRequest::where('status', 'SEBAGIAN DITERIMA')->count();
        $totalReqPending = AssetRequest::where('status', 'PROSES PENGAJUAN')->count();
        $totalActiveLoans = AssetAssignment::whereNull('returned_at')->count();
        $totalMaintenanceLogs = AssetMaintenanceLog::count();

        // Detail asset
        $detailAsset = $this->detailAssetId ? Asset::with(['assignments.employee', 'maintenanceLogs.reporter'])->find($this->detailAssetId) : null;
        $detailTrackUrl = $detailAsset ? QrCodeService::assetTrackUrl($detailAsset) : '';
        $detailQrSvg = $detailAsset ? QrCodeService::svg($detailTrackUrl, 180, 4) : '';
        $detailQrDataUri = $detailAsset ? QrCodeService::pngDataUri($detailTrackUrl, 240, 4) : '';
        $stickerAsset = $this->stickerAssetId ? Asset::find($this->stickerAssetId) : null;
        $stickerTrackUrl = $stickerAsset ? QrCodeService::assetTrackUrl($stickerAsset) : '';
        $stickerQrSvg = $stickerAsset ? QrCodeService::svg($stickerTrackUrl, 164, 4) : '';
        $stickerQrDataUri = $stickerAsset ? QrCodeService::pngDataUri($stickerTrackUrl, 240, 4) : '';
        $bastAssignment = $this->bastAssignmentId ? AssetAssignment::with(['asset', 'employee'])->find($this->bastAssignmentId) : null;
        $detailRequest = $this->detailRequestId ? AssetRequest::find($this->detailRequestId) : null;

        // Employee suggestions for lending
        $employees = collect();
        if ($this->lendOpen && $this->holderType === 'employee' && strlen($this->employeeSearch) >= 2) {
            $employees = Employee::query()
                ->where('name', 'like', "%{$this->employeeSearch}%")
                ->orWhere('nik', 'like', "%{$this->employeeSearch}%")
                ->limit(6)
                ->get();
        }

        $settings = app(MasterSettings::class);
        $categories = $settings->entries('asset_category');
        $conditions = $settings->entries('asset_condition');
        $lendable = $settings->lendableConditions();
        $divisions = Division::orderBy('name')->get();
        $stations = Asset::query()->whereNotNull('station')->distinct()->pluck('station')->filter()->values();

        $history = $this->historyAssetId
            ? AssetAssignment::with('employee')->where('asset_id', $this->historyAssetId)->orderByRaw('returned_at is not null')->orderByDesc('assigned_at')->limit(50)->get()
            : collect();
        $historyAsset = $this->historyAssetId ? Asset::find($this->historyAssetId) : null;

        return view('livewire.modules.assets.index', [
            'assets' => $assets,
            'requests' => $requests,
            'totalAssets' => $totalAssets,
            'totalConditionGood' => $totalConditionGood,
            'totalConditionRepair' => $totalConditionRepair,
            'totalConditionBad' => $totalConditionBad,
            'totalConditionBaik' => $totalConditionGood,
            'totalConditionPerbaikan' => $totalConditionRepair + $totalConditionBad,
            'totalStateNew' => $totalStateNew,
            'totalStateSecond' => $totalStateSecond,
            'totalPersonal' => $totalPersonal,
            'totalPublic' => $totalPublic,
            'totalRequests' => $totalRequests,
            'totalReqDiterima' => $totalReqDiterima,
            'totalReqSebagian' => $totalReqSebagian,
            'totalReqPending' => $totalReqPending,
            'totalActiveLoans' => $totalActiveLoans,
            'totalMaintenanceLogs' => $totalMaintenanceLogs,
            'detailAsset' => $detailAsset,
            'detailTrackUrl' => $detailTrackUrl,
            'detailQrSvg' => $detailQrSvg,
            'detailQrDataUri' => $detailQrDataUri,
            'stickerAsset' => $stickerAsset,
            'stickerTrackUrl' => $stickerTrackUrl,
            'stickerQrSvg' => $stickerQrSvg,
            'stickerQrDataUri' => $stickerQrDataUri,
            'bastAssignment' => $bastAssignment,
            'detailRequest' => $detailRequest,
            'employees' => $employees,
            'categories' => $categories,
            'conditions' => $conditions,
            'lendable' => $lendable,
            'divisions' => $divisions,
            'stations' => $stations,
            'history' => $history,
            'historyAsset' => $historyAsset,
            'seesAll' => $seesAll,
            'canManage' => $user->can('asset.manage'),
            'canAssign' => $user->can('asset.assign'),
        ])->layout('components.layouts.app', ['title' => 'Asset Data']);
    }
}
