<?php

namespace App\Livewire\Tools;

use App\Models\Airport;
use App\Models\ToolEquipment;
use App\Models\ToolPicAssignment;
use App\Models\ToolRequest;
use App\Models\ToolShipment;
use App\Services\Tools\ToolEquipmentService;
use Exception;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Equipment extends Component
{
    use WithPagination;

    #[Url(as: 'tab')]
    public string $tab = 'inventory'; // inventory, requests, hubs

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'sta')]
    public string $stationFilter = '';

    #[Url(as: 'div')]
    public string $divisionFilter = '';

    #[Url(as: 'type')]
    public string $typeFilter = '';

    #[Url(as: 'kind')]
    public string $kindFilter = '';

    #[Url(as: 'kondisi')]
    public string $conditionFilter = '';

    #[Url(as: 'alert')]
    public string $stockAlertFilter = ''; // low_stock, adequate

    #[Url(as: 'req_status')]
    public string $requestStatusFilter = '';

    #[Url(as: 'quick')]
    public string $quickFilter = ''; // '', 'my_action', 'ready_dispatch', 'in_transit', 'completed'

    // Item CRUD Modal
    public bool $isItemModalOpen = false;

    #[Locked]
    public ?int $selectedItemId = null;

    public string $nama = '';

    public string $serial_number = '';

    public string $type = ToolEquipment::TYPE_NON_CONSUMABLE;

    public string $item_kind = ToolEquipment::KIND_TOOLS;

    public string $division = 'CBM';

    public string $category = 'Hand Tools';

    public int $stok = 1;

    public string $unit = 'EA';

    public int $min_stock = 1;

    public ?int $airport_id = null;

    public string $kondisi = ToolEquipment::KONDISI_SERVICEABLE;

    public ?string $calibration_expiry = null;

    public ?string $useful_life_end = null;

    public string $status = 'Available';

    public string $location = '';

    // Create Request Modal
    public bool $isRequestModalOpen = false;

    public ?int $reqAirportId = null;

    public string $reqDivision = 'CBM';

    public string $reqUrgency = 'NORMAL';

    public string $reqReason = '';

    /** @var array<int, array<string, mixed>> */
    public array $reqItems = [];

    // Dispatch / Shipment Modal
    public bool $isShipmentModalOpen = false;

    #[Locked]
    public ?int $selectedRequestId = null;

    public string $shipToNumber = '';

    public string $shipReg = '';

    public string $shipFlightNumber = '';

    public string $shipDescription = '';

    public string $shipNotes = '';

    public bool $isDirectApproval = false;

    // Rejection Modal
    public bool $isRejectionModalOpen = false;

    #[Locked]
    public ?int $rejectionRequestId = null;

    public string $rejectionNote = '';

    // Receipt Confirmation Modal (Two-sided approval)
    public bool $isReceiptModalOpen = false;

    #[Locked]
    public ?int $receiptRequestId = null;

    public string $receiptStatus = ToolShipment::RECEIPT_RECEIVED;

    public string $receiptCondition = ToolEquipment::KONDISI_SERVICEABLE;

    public string $receiptNotes = '';

    /** @var array<int, int> */
    public array $receiptItemQty = [];

    // Detail Modal
    public bool $isDetailModalOpen = false;

    public ?int $detailRequestId = null;

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['inventory', 'requests', 'hubs'], true) ? $tab : 'inventory';
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStationFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDivisionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingKindFilter(): void
    {
        $this->resetPage();
    }

    public function updatingConditionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStockAlertFilter(): void
    {
        $this->resetPage();
    }

    public function updatingRequestStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingQuickFilter(): void
    {
        $this->resetPage();
    }

    public function setQuickFilter(string $filter): void
    {
        $this->quickFilter = $this->quickFilter === $filter ? '' : $filter;
        $this->resetPage();
    }

    // ──────────────────────────────────────────────
    // INVENTORY ITEM MANAGEMENT (CRUD)
    // ──────────────────────────────────────────────

    public function openCreateItemModal(): void
    {
        $this->resetItemForm();
        $this->isItemModalOpen = true;
    }

    public function openEditItemModal(int $id): void
    {
        $tool = ToolEquipment::findOrFail($id);
        $service = app(ToolEquipmentService::class);
        abort_unless($service->canUserManageInventory(auth()->user(), (int) $tool->airport_id), 403, 'Anda tidak memiliki hak akses untuk mengubah inventori station ini.');

        $this->selectedItemId = $tool->id;
        $this->nama = $tool->nama;
        $this->serial_number = $tool->serial_number ?? '';
        $this->type = $tool->type ?? ToolEquipment::TYPE_NON_CONSUMABLE;
        $this->item_kind = $tool->item_kind ?? ToolEquipment::KIND_TOOLS;
        $this->division = $tool->division ?? 'CBM';
        $this->category = $tool->category ?? 'Hand Tools';
        $this->stok = $tool->stok;
        $this->unit = $tool->unit ?? 'EA';
        $this->min_stock = $tool->min_stock ?? 1;
        $this->airport_id = $tool->airport_id;
        $this->kondisi = $tool->isServiceable() ? ToolEquipment::KONDISI_SERVICEABLE : ToolEquipment::KONDISI_UNSERVICEABLE;
        $this->calibration_expiry = $tool->calibration_expiry?->format('Y-m-d');
        $this->useful_life_end = $tool->useful_life_end?->format('Y-m-d');
        $this->status = $tool->status ?? 'Available';
        $this->location = $tool->location ?? '';

        $this->isItemModalOpen = true;
    }

    public function saveItem(): void
    {
        $this->validate([
            'nama' => 'required|string|max:255',
            'serial_number' => 'nullable|string|max:50|unique:tools_equipment,serial_number,'.($this->selectedItemId ?: 'NULL'),
            'type' => 'required|in:consumable,non_consumable',
            'item_kind' => 'required|in:tools,equipment',
            'division' => 'required|string|max:30',
            'category' => 'required|string|max:60',
            'stok' => 'required|integer|min:0',
            'unit' => 'required|string|max:20',
            'min_stock' => 'required|integer|min:0',
            'airport_id' => 'required|exists:airports,id',
            'kondisi' => 'required|string',
            'calibration_expiry' => 'nullable|date',
            'useful_life_end' => 'nullable|date',
            'status' => 'required|string',
            'location' => 'nullable|string|max:100',
        ]);

        $service = app(ToolEquipmentService::class);
        abort_unless(
            $service->canUserManageInventory(auth()->user(), (int) $this->airport_id),
            403,
            'Anda tidak memiliki hak akses untuk mengelola inventori station ini.'
        );

        $existingTool = null;
        if ($this->selectedItemId) {
            $existingTool = ToolEquipment::findOrFail($this->selectedItemId);
            abort_unless(
                $service->canUserManageInventory(auth()->user(), (int) $existingTool->airport_id),
                403,
                'Anda tidak memiliki hak akses untuk memindahkan atau mengubah inventori milik station lain.'
            );
        }

        $payload = [
            'nama' => $this->nama,
            'serial_number' => $this->type === ToolEquipment::TYPE_NON_CONSUMABLE && trim($this->serial_number) !== '' ? strtoupper(trim($this->serial_number)) : null,
            'type' => $this->type,
            'item_kind' => $this->item_kind,
            'division' => strtoupper(trim($this->division)),
            'category' => $this->category,
            'stok' => $this->stok,
            'unit' => strtoupper(trim($this->unit)),
            'min_stock' => $this->min_stock,
            'airport_id' => $this->airport_id,
            'kondisi' => $this->kondisi,
            'calibration_expiry' => $this->calibration_expiry ?: null,
            'useful_life_end' => $this->useful_life_end ?: null,
            'status' => $this->status,
            'location' => $this->location ?: null,
        ];

        if ($existingTool) {
            $existingTool->update($payload);
            $msg = 'Item berhasil diperbarui.';
        } else {
            ToolEquipment::create($payload);
            $msg = 'Item berhasil ditambahkan ke inventori.';
        }

        $this->closeItemModal();
        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
    }

    public function deleteItem(int $id): void
    {
        $tool = ToolEquipment::find($id);
        if (! $tool) {
            return;
        }

        $service = app(ToolEquipmentService::class);
        abort_unless(
            $service->canUserManageInventory(auth()->user(), $tool->airport_id),
            403,
            'Anda tidak memiliki hak akses untuk menghapus inventori station ini.'
        );

        $tool->delete();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Item berhasil dihapus dari inventori.']);
    }

    // ──────────────────────────────────────────────
    // MODAL VISIBILITY CONTROLS
    // ──────────────────────────────────────────────

    public function closeItemModal(): void
    {
        $this->isItemModalOpen = false;
        $this->resetItemForm();
    }

    public function closeRequestModal(): void
    {
        $this->isRequestModalOpen = false;
        $this->resetValidation();
    }

    public function closeShipmentModal(): void
    {
        $this->isShipmentModalOpen = false;
        $this->resetValidation();
    }

    public function closeRejectionModal(): void
    {
        $this->isRejectionModalOpen = false;
        $this->resetValidation();
    }

    public function closeReceiptModal(): void
    {
        $this->isReceiptModalOpen = false;
        $this->resetValidation();
    }

    public function closeDetailModal(): void
    {
        $this->isDetailModalOpen = false;
        $this->detailRequestId = null;
    }

    private function resetItemForm(): void
    {
        $this->selectedItemId = null;
        $this->nama = '';
        $this->serial_number = '';
        $this->type = ToolEquipment::TYPE_NON_CONSUMABLE;
        $this->item_kind = ToolEquipment::KIND_TOOLS;
        $this->division = 'CBM';
        $this->category = 'Hand Tools';
        $this->stok = 1;
        $this->unit = 'EA';
        $this->min_stock = 1;
        $this->airport_id = Airport::value('id');
        $this->kondisi = ToolEquipment::KONDISI_SERVICEABLE;
        $this->calibration_expiry = null;
        $this->useful_life_end = null;
        $this->status = 'Available';
        $this->location = '';
        $this->resetValidation();
    }

    // ──────────────────────────────────────────────
    // REQUEST CREATION & WORKFLOW
    // ──────────────────────────────────────────────

    public function openCreateRequestModal(?int $fromToolId = null): void
    {
        $this->resetValidation();
        $user = auth()->user();
        $accessibleAirports = app(ToolEquipmentService::class)->getAccessibleAirportIds($user);

        $this->reqAirportId = $fromToolId ? ToolEquipment::find($fromToolId)?->airport_id : ($accessibleAirports[0] ?? Airport::value('id'));
        $this->reqDivision = $user->hasRole('PIC AIEC') ? 'AIEC' : 'CBM';
        $this->reqUrgency = 'NORMAL';
        $this->reqReason = '';
        $this->reqItems = [];

        if ($fromToolId) {
            $tool = ToolEquipment::find($fromToolId);
            if ($tool) {
                $deficit = max(1, (int) $tool->min_stock - (int) $tool->stok);
                $this->reqDivision = $tool->division ?: ($user->hasRole('PIC AIEC') ? 'AIEC' : 'CBM');
                $this->reqItems[] = [
                    'tool_id' => $tool->id,
                    'item_name' => $tool->nama,
                    'type' => $tool->type,
                    'item_kind' => $tool->item_kind,
                    'category' => $tool->category,
                    'unit' => $tool->unit ?: 'EA',
                    'qty' => $deficit,
                    'notes' => 'Kebutuhan stok station (Stok saat ini: '.$tool->stok.', Min: '.$tool->min_stock.')',
                ];
            }
        }

        if (empty($this->reqItems)) {
            $this->addReqItemRow();
        }

        $this->isRequestModalOpen = true;
    }

    public function addReqItemRow(): void
    {
        $this->reqItems[] = [
            'tool_id' => null,
            'item_name' => '',
            'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
            'item_kind' => ToolEquipment::KIND_TOOLS,
            'category' => 'Hand Tools',
            'unit' => 'EA',
            'qty' => 1,
            'notes' => '',
        ];
    }

    public function removeReqItemRow(int $index): void
    {
        if (count($this->reqItems) > 1) {
            unset($this->reqItems[$index]);
            $this->reqItems = array_values($this->reqItems);
        } else {
            $this->reqItems = [[
                'tool_id' => null,
                'item_name' => '',
                'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_TOOLS,
                'category' => 'Hand Tools',
                'unit' => 'EA',
                'qty' => 1,
                'notes' => '',
            ]];
        }
    }

    public function onSelectCatalogItem(int $index, mixed $toolId): void
    {
        if (empty($toolId) || ! is_numeric($toolId)) {
            return;
        }

        $tool = ToolEquipment::find((int) $toolId);
        if ($tool && isset($this->reqItems[$index])) {
            $this->reqItems[$index]['tool_id'] = $tool->id;
            $this->reqItems[$index]['item_name'] = $tool->nama;
            $this->reqItems[$index]['type'] = $tool->type;
            $this->reqItems[$index]['item_kind'] = $tool->item_kind;
            $this->reqItems[$index]['category'] = $tool->category;
            $this->reqItems[$index]['unit'] = $tool->unit ?: 'EA';
            $this->reqItems[$index]['qty'] = max(1, (int) $tool->min_stock - (int) $tool->stok);
        }
    }

    public function submitRequest(ToolEquipmentService $service): void
    {
        $this->validate([
            'reqAirportId' => 'required|exists:airports,id',
            'reqDivision' => 'required|string|max:30',
            'reqUrgency' => 'required|in:NORMAL,URGENT,AOG',
            'reqReason' => 'nullable|string|max:500',
            'reqItems' => 'required|array|min:1',
            'reqItems.*.item_name' => 'required|string|max:255',
            'reqItems.*.qty' => 'required|integer|min:1',
        ]);

        try {
            $req = $service->createRequest(
                auth()->user(),
                $this->reqAirportId,
                $this->reqDivision,
                $this->reqItems,
                $this->reqUrgency,
                $this->reqReason
            );

            $this->isRequestModalOpen = false;
            $this->tab = 'requests';
            $this->dispatch('notify', ['icon' => 'success', 'message' => 'Request '.$req->request_no.' berhasil diajukan ke Korhub & Pusat.']);
        } catch (Exception $e) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => $e->getMessage()]);
        }
    }

    // ──────────────────────────────────────────────
    // APPROVALS & DISPATCH
    // ──────────────────────────────────────────────

    public function approveKorhub(int $requestId, ToolEquipmentService $service): void
    {
        $req = ToolRequest::findOrFail($requestId);
        try {
            $service->approveByKorhub($req, auth()->user());
            $this->dispatch('notify', ['icon' => 'success', 'message' => 'Request '.$req->request_no.' berhasil disetujui Korhub.']);
        } catch (Exception $e) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function openShipmentModal(int $requestId, bool $isDirect = false): void
    {
        $this->resetValidation();
        $req = ToolRequest::with('items')->findOrFail($requestId);
        $this->selectedRequestId = $req->id;
        $this->isDirectApproval = $isDirect;
        $this->shipToNumber = 'TO-TRAX-'.now()->format('Y').'-'.rand(1000, 9999);
        $this->shipReg = 'PK-LGP';
        $this->shipFlightNumber = 'ID6178';
        $this->shipDescription = 'Kirim perlengkapan '.$req->division.' station '.($req->airport?->kode ?? '-');
        $this->shipNotes = '';
        $this->isShipmentModalOpen = true;
    }

    public function dispatchShipment(ToolEquipmentService $service): void
    {
        $this->validate([
            'selectedRequestId' => 'required|exists:tool_requests,id',
            'shipToNumber' => 'required|string|max:60|unique:tool_shipments,to_number',
            'shipReg' => 'required|string|max:30',
            'shipFlightNumber' => 'required|string|max:30',
            'shipDescription' => 'nullable|string|max:500',
            'shipNotes' => 'nullable|string|max:500',
        ]);

        $req = ToolRequest::findOrFail($this->selectedRequestId);
        try {
            $wasDirectApproved = $this->isDirectApproval || $req->status === ToolRequest::STATUS_SUBMITTED;
            if ($wasDirectApproved) {
                $service->approveByPusat($req, auth()->user(), isDirect: true, note: 'Direct approval dan pengiriman oleh Pusat');
            }

            $service->dispatchShipment(
                $req,
                auth()->user(),
                $this->shipToNumber,
                $this->shipReg,
                $this->shipFlightNumber,
                $this->shipDescription,
                $this->shipNotes
            );

            $this->isShipmentModalOpen = false;
            if ($wasDirectApproved) {
                $this->dispatch('cbm-approved', ['title' => 'Approved & Dispatched', 'message' => 'Request '.$req->request_no.' disetujui Pusat dan pengiriman berhasil dijadwalkan.']);
            } else {
                $this->dispatch('notify', ['icon' => 'success', 'message' => 'Pengiriman request '.$req->request_no.' berhasil dijadwalkan.']);
            }
        } catch (Exception $e) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function openRejectionModal(int $requestId): void
    {
        $this->resetValidation();
        $this->rejectionRequestId = $requestId;
        $this->rejectionNote = '';
        $this->isRejectionModalOpen = true;
    }

    public function confirmRejection(ToolEquipmentService $service): void
    {
        $this->validate([
            'rejectionNote' => 'required|string|min:3|max:500',
        ]);

        $req = ToolRequest::findOrFail($this->rejectionRequestId);
        try {
            $service->rejectRequest($req, auth()->user(), $this->rejectionNote);
            $this->isRejectionModalOpen = false;
            $this->dispatch('notify', ['icon' => 'success', 'message' => 'Request '.$req->request_no.' telah ditolak.']);
        } catch (Exception $e) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => $e->getMessage()]);
        }
    }

    // ──────────────────────────────────────────────
    // RECEIPT CONFIRMATION (TWO-SIDED APPROVAL)
    // ──────────────────────────────────────────────

    public function openReceiptModal(int $requestId): void
    {
        $this->resetValidation();
        $req = ToolRequest::with(['items', 'latestShipment'])->findOrFail($requestId);
        $this->receiptRequestId = $req->id;
        $this->receiptStatus = ToolShipment::RECEIPT_RECEIVED;
        $this->receiptCondition = ToolEquipment::KONDISI_SERVICEABLE;
        $this->receiptNotes = '';
        $this->receiptItemQty = [];

        foreach ($req->items as $item) {
            $this->receiptItemQty[$item->id] = (int) ($item->qty_approved ?: $item->qty_requested);
        }

        $this->isReceiptModalOpen = true;
    }

    public function confirmReceipt(ToolEquipmentService $service): void
    {
        $this->validate([
            'receiptStatus' => 'required|in:RECEIVED,PARTIAL',
            'receiptCondition' => 'required|string',
            'receiptNotes' => 'nullable|string|max:500',
            'receiptItemQty' => 'nullable|array',
            'receiptItemQty.*' => 'nullable|integer|min:0',
        ]);

        $req = ToolRequest::with('items')->findOrFail($this->receiptRequestId);
        try {
            $service->confirmReceipt(
                $req,
                auth()->user(),
                $this->receiptStatus,
                $this->receiptCondition,
                $this->receiptNotes,
                $this->receiptItemQty
            );

            $this->isReceiptModalOpen = false;
            $this->dispatch('notify', ['icon' => 'success', 'message' => 'Penerimaan request '.$req->request_no.' dikonfirmasi. Stok inventori station diperbarui.']);
        } catch (Exception $e) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function openDetailModal(int $requestId): void
    {
        $this->detailRequestId = $requestId;
        $this->isDetailModalOpen = true;
    }

    // ──────────────────────────────────────────────
    // RENDER
    // ──────────────────────────────────────────────

    public function render(ToolEquipmentService $service)
    {
        $user = auth()->user();
        $airports = Airport::where('status', 'Aktif')->orderBy('kode')->get();
        $accessibleAirportIds = $service->getAccessibleAirportIds($user);

        // 1. Tab Inventory Query
        $invQuery = ToolEquipment::query()
            ->with('airport')
            ->when(! empty($accessibleAirportIds), fn ($q) => $q->whereIn('airport_id', $accessibleAirportIds))
            ->when($this->search !== '', fn ($q) => $q->where(function ($sq) {
                $sq->where('nama', 'like', '%'.$this->search.'%')
                    ->orWhere('serial_number', 'like', '%'.$this->search.'%')
                    ->orWhere('location', 'like', '%'.$this->search.'%');
            }))
            ->when($this->stationFilter !== '', fn ($q) => $q->whereHas('airport', fn ($aq) => $aq->where('kode', $this->stationFilter)))
            ->when($this->divisionFilter !== '', fn ($q) => $q->whereRaw('UPPER(division) = ?', [strtoupper(trim($this->divisionFilter))]))
            ->when($this->typeFilter !== '', fn ($q) => $q->where('type', $this->typeFilter))
            ->when($this->kindFilter !== '', fn ($q) => $q->where('item_kind', $this->kindFilter))
            ->when($this->conditionFilter !== '', fn ($q) => $q->where('kondisi', $this->conditionFilter))
            ->when($this->stockAlertFilter === 'low_stock', fn ($q) => $q->whereColumn('stok', '<', 'min_stock'))
            ->when($this->stockAlertFilter === 'adequate', fn ($q) => $q->whereColumn('stok', '>=', 'min_stock'));

        $tools = $invQuery->orderBy('nama')->scrollPaginate(25);

        // Stats calculation
        $airportIdFilter = $this->stationFilter !== '' ? Airport::where('kode', $this->stationFilter)->value('id') : null;
        $stats = $service->inventorySummary($airportIdFilter, $this->divisionFilter ?: null);

        // 2. Tab Requests Query
        $isPusatUser = $service->canUserDispatchAsPusat($user);
        $isKorhubUser = $user->hasRole(['Manager', 'Deputy']) || ToolPicAssignment::where('user_id', $user->id)->where('role_type', ToolPicAssignment::ROLE_KORHUB)->exists();

        // Smart counts for B1 Quick Action Pills
        if ($isPusatUser) {
            $myActionCount = ToolRequest::whereIn('status', [ToolRequest::STATUS_SUBMITTED, ToolRequest::STATUS_KORHUB_APPROVED])->count();
        } elseif ($isKorhubUser) {
            $myActionCount = ToolRequest::where('status', ToolRequest::STATUS_SUBMITTED)->whereIn('airport_id', $accessibleAirportIds)->count();
        } else {
            $myActionCount = ToolRequest::where('status', ToolRequest::STATUS_SHIPPED)->whereIn('airport_id', $accessibleAirportIds)->count();
        }

        $readyDispatchCount = ToolRequest::whereIn('status', [ToolRequest::STATUS_KORHUB_APPROVED, ToolRequest::STATUS_PUSAT_APPROVED])->count();
        $inTransitCount = ToolRequest::where('status', ToolRequest::STATUS_SHIPPED)->count();
        $completedCount = ToolRequest::whereIn('status', [ToolRequest::STATUS_RECEIVED, ToolRequest::STATUS_PARTIALLY_RECEIVED])->count();

        $reqQuery = ToolRequest::query()
            ->with(['airport', 'requester', 'items', 'latestShipment.shipper', 'latestShipment.receiver', 'korhubApprover', 'pusatApprover'])
            ->when(! empty($accessibleAirportIds), fn ($q) => $q->whereIn('airport_id', $accessibleAirportIds))
            ->when($this->stationFilter !== '', fn ($q) => $q->whereHas('airport', fn ($aq) => $aq->where('kode', $this->stationFilter)))
            ->when($this->divisionFilter !== '', fn ($q) => $q->where('division', $this->divisionFilter))
            ->when($this->requestStatusFilter !== '', fn ($q) => $q->where('status', $this->requestStatusFilter))
            ->when($this->quickFilter === 'my_action', function ($q) use ($isPusatUser, $isKorhubUser, $accessibleAirportIds) {
                if ($isPusatUser) {
                    $q->whereIn('status', [ToolRequest::STATUS_SUBMITTED, ToolRequest::STATUS_KORHUB_APPROVED]);
                } elseif ($isKorhubUser) {
                    $q->where('status', ToolRequest::STATUS_SUBMITTED)->whereIn('airport_id', $accessibleAirportIds);
                } else {
                    $q->where('status', ToolRequest::STATUS_SHIPPED)->whereIn('airport_id', $accessibleAirportIds);
                }
            })
            ->when($this->quickFilter === 'ready_dispatch', fn ($q) => $q->whereIn('status', [ToolRequest::STATUS_KORHUB_APPROVED, ToolRequest::STATUS_PUSAT_APPROVED]))
            ->when($this->quickFilter === 'in_transit', fn ($q) => $q->where('status', ToolRequest::STATUS_SHIPPED))
            ->when($this->quickFilter === 'completed', fn ($q) => $q->whereIn('status', [ToolRequest::STATUS_RECEIVED, ToolRequest::STATUS_PARTIALLY_RECEIVED]))
            ->when($this->search !== '', fn ($q) => $q->where(function ($sq) {
                $sq->where('request_no', 'like', '%'.$this->search.'%')
                    ->orWhere('reason', 'like', '%'.$this->search.'%')
                    ->orWhereHas('items', fn ($iq) => $iq->where('item_name', 'like', '%'.$this->search.'%'));
            }));

        $requests = $reqQuery->orderByDesc('created_at')->scrollPaginate(25);

        $reqStats = [
            'total' => ToolRequest::count(),
            'submitted' => ToolRequest::where('status', ToolRequest::STATUS_SUBMITTED)->count(),
            'korhub_approved' => ToolRequest::where('status', ToolRequest::STATUS_KORHUB_APPROVED)->count(),
            'shipped' => ToolRequest::where('status', ToolRequest::STATUS_SHIPPED)->count(),
            'received' => ToolRequest::whereIn('status', [ToolRequest::STATUS_RECEIVED, ToolRequest::STATUS_PARTIALLY_RECEIVED])->count(),
            'rejected' => ToolRequest::where('status', ToolRequest::STATUS_REJECTED)->count(),
        ];

        // 3. Tab Hubs Matrix & Leadership Structure
        $hubMatrix = $service->getHubMatrix();
        $leadershipStructure = $service->getLeadershipStructure();

        $detailRequest = $this->detailRequestId
            ? ToolRequest::with(['airport', 'requester', 'items.catalogTool', 'shipments.shipper', 'shipments.receiver', 'logs.user', 'korhubApprover', 'pusatApprover', 'rejecter'])->find($this->detailRequestId)
            : null;

        $userCanApproveDetail = $detailRequest ? $service->canUserApproveAsKorhub($user, $detailRequest) : false;
        $userCanDispatchDetail = $detailRequest ? $service->canUserDispatchAsPusat($user) : false;
        $userCanReceiveDetail = $detailRequest ? $service->canUserConfirmReceipt($user, $detailRequest) : false;

        $catalogOptions = ToolEquipment::query()
            ->when($this->reqAirportId, fn ($q) => $q->where('airport_id', $this->reqAirportId))
            ->orderBy('nama')
            ->get(['id', 'nama', 'type', 'item_kind', 'category', 'unit', 'stok', 'min_stock']);

        return view('livewire.tools.equipment', [
            'tools' => $tools,
            'stats' => $stats,
            'requests' => $requests,
            'reqStats' => $reqStats,
            'hubMatrix' => $hubMatrix,
            'leadershipStructure' => $leadershipStructure,
            'airports' => $airports,
            'detailRequest' => $detailRequest,
            'catalogOptions' => $catalogOptions,
            'isPusatUser' => $isPusatUser,
            'quickFilter' => $this->quickFilter,
            'myActionCount' => $myActionCount,
            'readyDispatchCount' => $readyDispatchCount,
            'inTransitCount' => $inTransitCount,
            'completedCount' => $completedCount,
            'userCanApproveDetail' => $userCanApproveDetail,
            'userCanDispatchDetail' => $userCanDispatchDetail,
            'userCanReceiveDetail' => $userCanReceiveDetail,
        ])->layout('components.layouts.app', ['title' => 'Tools & Equipment Management']);
    }
}
