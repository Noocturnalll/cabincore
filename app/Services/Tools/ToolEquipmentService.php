<?php

namespace App\Services\Tools;

use App\Models\Airport;
use App\Models\ApprovalAssignment;
use App\Models\CbmStation;
use App\Models\ToolEquipment;
use App\Models\ToolPicAssignment;
use App\Models\ToolRequest;
use App\Models\ToolRequestItem;
use App\Models\ToolRequestLog;
use App\Models\ToolShipment;
use App\Models\User;
use App\Notifications\SystemNotification;
use App\Services\ApprovalMatrixService;
use App\Services\Auth\StationScopeService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ToolEquipmentService
{
    /**
     * Get inventory summary stats across stations and divisions.
     *
     * @return array<string, mixed>
     */
    public function inventorySummary(?int $airportId = null, ?string $division = null): array
    {
        $query = ToolEquipment::query()
            ->when($airportId, fn (Builder $q) => $q->where('airport_id', $airportId))
            ->when($division, fn (Builder $q) => $q->whereRaw('UPPER(division) = ?', [strtoupper(trim($division))]));

        $all = $query->get();
        $now = Carbon::now();

        $totalItems = $all->count();
        $totalUnits = $all->sum('stok');

        $toolsUnits = $all->where('item_kind', ToolEquipment::KIND_TOOLS)->sum('stok');
        $equipmentUnits = $all->where('item_kind', ToolEquipment::KIND_EQUIPMENT)->sum('stok');

        $consumableUnits = $all->where('type', ToolEquipment::TYPE_CONSUMABLE)->sum('stok');
        $nonConsumableUnits = $all->where('type', ToolEquipment::TYPE_NON_CONSUMABLE)->sum('stok');

        $serviceable = $all->filter(fn (ToolEquipment $t): bool => $t->isServiceable())->count();
        $unserviceable = $totalItems - $serviceable;

        $lowStockItems = $all->filter(fn (ToolEquipment $t): bool => $t->isLowStock())->values();

        $calibrated = $all->filter(fn (ToolEquipment $t): bool => $t->calibration_expiry && $t->calibration_expiry->isFuture())->count();
        $calibrationExpiringSoon = $all->filter(fn (ToolEquipment $t): bool => $t->isCalibrationExpiringSoon(60))->count();
        $calibrationExpired = $all->filter(fn (ToolEquipment $t): bool => $t->isCalibrationExpired())->count();

        return [
            'total_items' => $totalItems,
            'total_units' => $totalUnits,
            'tools_units' => $toolsUnits,
            'equipment_units' => $equipmentUnits,
            'consumable_units' => $consumableUnits,
            'non_consumable_units' => $nonConsumableUnits,
            'serviceable_count' => $serviceable,
            'unserviceable_count' => $unserviceable,
            'low_stock_count' => $lowStockItems->count(),
            'low_stock_items' => $lowStockItems,
            'calibrated_count' => $calibrated,
            'cal_expiring_soon_count' => $calibrationExpiringSoon,
            'cal_expired_count' => $calibrationExpired,
        ];
    }

    /**
     * Generate unique Tool Request Number: REQ-TE-YYYYMM-XXXX
     */
    public function generateRequestNo(): string
    {
        $prefix = 'REQ-TE-'.now()->format('Ym');
        $last = ToolRequest::withTrashed()
            ->where('request_no', 'like', $prefix.'-%')
            ->orderByDesc('id')
            ->value('request_no');

        $seq = 1;
        if ($last && preg_match('/-(\d+)$/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        }

        return sprintf('%s-%04d', $prefix, $seq);
    }

    /**
     * Create a new Tool/Equipment request from a station PIC.
     *
     * @param  array<int, array{item_name: string, item_kind?: string, type?: string, category?: string, unit?: string, qty: int, tool_id?: int|null, notes?: string|null}>  $items
     */
    public function createRequest(
        User $requester,
        int $airportId,
        string $division,
        array $items,
        string $urgency = 'NORMAL',
        ?string $reason = null
    ): ToolRequest {
        if (empty($items)) {
            throw new InvalidArgumentException('Request harus memiliki minimal 1 item.');
        }

        return DB::transaction(function () use ($requester, $airportId, $division, $items, $urgency, $reason): ToolRequest {
            $req = ToolRequest::create([
                'request_no' => $this->generateRequestNo(),
                'airport_id' => $airportId,
                'division' => strtoupper(trim($division)),
                'requested_by' => $requester->id,
                'status' => ToolRequest::STATUS_SUBMITTED,
                'urgency' => strtoupper(trim($urgency)),
                'reason' => $reason,
            ]);

            foreach ($items as $item) {
                ToolRequestItem::create([
                    'tool_request_id' => $req->id,
                    'tool_equipment_id' => $item['tool_id'] ?? null,
                    'item_name' => $item['item_name'],
                    'item_kind' => $item['item_kind'] ?? ToolEquipment::KIND_TOOLS,
                    'type' => $item['type'] ?? ToolEquipment::TYPE_NON_CONSUMABLE,
                    'category' => $item['category'] ?? 'Hand Tools',
                    'unit' => $item['unit'] ?? 'EA',
                    'qty_requested' => max(1, (int) ($item['qty'] ?? 1)),
                    'qty_approved' => max(1, (int) ($item['qty'] ?? 1)),
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            ToolRequestLog::create([
                'tool_request_id' => $req->id,
                'user_id' => $requester->id,
                'action' => 'submitted',
                'status_from' => null,
                'status_to' => ToolRequest::STATUS_SUBMITTED,
                'note' => 'Pengajuan request dibuat oleh '.$requester->name,
                'ip_address' => request()->ip(),
            ]);

            $this->notifyAdminsAndKorhub($req, 'Request Baru Diajukan', 'Request '.$req->request_no.' untuk station '.($req->airport?->kode ?? '-').' (Divisi '.$req->division.') menunggu verifikasi.');

            return $req->fresh(['items', 'airport', 'requester']);
        });
    }

    /**
     * Level 1 Approval by Korhub.
     */
    public function approveByKorhub(ToolRequest $request, User $korhubUser, ?string $note = null): ToolRequest
    {
        if (! $this->canUserApproveAsKorhub($korhubUser, $request)) {
            throw new InvalidArgumentException('Anda tidak memiliki wewenang otorisasi sebagai Korhub untuk station ini.');
        }

        if (! $korhubUser->hasRole('Super Admin') && $request->requested_by !== null && (int) $request->requested_by === (int) $korhubUser->id) {
            throw new InvalidArgumentException('Anda tidak diperbolehkan menyetujui request yang Anda ajukan sendiri (Self-Approval diblokir).');
        }

        if ($request->status !== ToolRequest::STATUS_SUBMITTED) {
            throw new InvalidArgumentException('Hanya request berstatus submitted yang dapat disetujui Korhub.');
        }

        return DB::transaction(function () use ($request, $korhubUser, $note): ToolRequest {
            $locked = ToolRequest::where('id', $request->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== ToolRequest::STATUS_SUBMITTED) {
                throw new InvalidArgumentException('Status request telah berubah atau diproses sebelumnya.');
            }

            $from = $locked->status;
            $locked->update([
                'status' => ToolRequest::STATUS_KORHUB_APPROVED,
                'korhub_approved_by' => $korhubUser->id,
                'korhub_approved_at' => now(),
            ]);

            ToolRequestLog::create([
                'tool_request_id' => $locked->id,
                'user_id' => $korhubUser->id,
                'action' => 'korhub_approved',
                'status_from' => $from,
                'status_to' => ToolRequest::STATUS_KORHUB_APPROVED,
                'note' => $note ?: 'Disetujui oleh Korhub: '.$korhubUser->name,
                'ip_address' => request()->ip(),
            ]);

            $this->notifyPusat($locked, 'Request Disetujui Korhub', 'Request '.$locked->request_no.' telah disetujui Korhub dan siap diverifikasi Pusat.');

            return $locked->fresh();
        });
    }

    /**
     * Level 2 Approval by Pusat (or direct bypass).
     */
    public function approveByPusat(ToolRequest $request, User $pusatUser, bool $isDirect = false, ?string $note = null): ToolRequest
    {
        if (! $this->canUserDispatchAsPusat($pusatUser)) {
            throw new InvalidArgumentException('Hanya personel Pusat yang berwenang menyetujui request ini.');
        }

        if (! $pusatUser->hasRole('Super Admin') && $request->requested_by !== null && (int) $request->requested_by === (int) $pusatUser->id) {
            throw new InvalidArgumentException('Anda tidak diperbolehkan menyetujui request yang Anda ajukan sendiri (Self-Approval diblokir).');
        }

        if (! in_array($request->status, [ToolRequest::STATUS_SUBMITTED, ToolRequest::STATUS_KORHUB_APPROVED], true)) {
            throw new InvalidArgumentException('Request tidak dalam status yang dapat disetujui Pusat.');
        }

        return DB::transaction(function () use ($request, $pusatUser, $isDirect, $note): ToolRequest {
            $locked = ToolRequest::where('id', $request->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, [ToolRequest::STATUS_SUBMITTED, ToolRequest::STATUS_KORHUB_APPROVED], true)) {
                throw new InvalidArgumentException('Status request telah berubah atau diproses sebelumnya.');
            }

            $from = $locked->status;
            $locked->update([
                'status' => ToolRequest::STATUS_PUSAT_APPROVED,
                'pusat_approved_by' => $pusatUser->id,
                'pusat_approved_at' => now(),
                'is_direct_approval' => $isDirect,
            ]);

            ToolRequestLog::create([
                'tool_request_id' => $locked->id,
                'user_id' => $pusatUser->id,
                'action' => 'pusat_approved',
                'status_from' => $from,
                'status_to' => ToolRequest::STATUS_PUSAT_APPROVED,
                'note' => $note ?: ($isDirect ? 'Direct approval oleh Pusat: '.$pusatUser->name : 'Disetujui oleh Pusat: '.$pusatUser->name),
                'ip_address' => request()->ip(),
            ]);

            $this->notifyUser($locked->requester, 'Request Disetujui Pusat', 'Request '.$locked->request_no.' telah disetujui Pusat dan siap dijadwalkan pengiriman.');

            return $locked->fresh();
        });
    }

    /**
     * Reject request by Korhub or Pusat.
     */
    public function rejectRequest(ToolRequest $request, User $rejecter, string $rejectionNote): ToolRequest
    {
        if (! $this->canUserApproveAsKorhub($rejecter, $request) && ! $this->canUserDispatchAsPusat($rejecter)) {
            throw new InvalidArgumentException('Anda tidak memiliki wewenang untuk menolak request ini.');
        }

        if (trim($rejectionNote) === '') {
            throw new InvalidArgumentException('Alasan penolakan (rejection note) wajib diisi.');
        }

        return DB::transaction(function () use ($request, $rejecter, $rejectionNote): ToolRequest {
            $locked = ToolRequest::where('id', $request->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;
            $locked->update([
                'status' => ToolRequest::STATUS_REJECTED,
                'rejection_note' => $rejectionNote,
                'rejected_by' => $rejecter->id,
                'rejected_at' => now(),
            ]);

            ToolRequestLog::create([
                'tool_request_id' => $locked->id,
                'user_id' => $rejecter->id,
                'action' => 'rejected',
                'status_from' => $from,
                'status_to' => ToolRequest::STATUS_REJECTED,
                'note' => 'Ditolak oleh '.$rejecter->name.'. Alasan: '.$rejectionNote,
                'ip_address' => request()->ip(),
            ]);

            $this->notifyUser($locked->requester, 'Request Ditolak', 'Request '.$locked->request_no.' ditolak oleh '.$rejecter->name.': '.$rejectionNote);

            return $locked->fresh();
        });
    }

    /**
     * Dispatch shipment from Pusat with Emro TO Number, Aircraft Reg, and Flight Number.
     */
    public function dispatchShipment(
        ToolRequest $request,
        User $shipper,
        string $toNumber,
        string $reg,
        string $flightNumber,
        ?string $description = null,
        ?string $notes = null
    ): ToolShipment {
        if (! $this->canUserDispatchAsPusat($shipper)) {
            throw new InvalidArgumentException('Hanya personel Pusat yang berwenang menjadwalkan pengiriman.');
        }

        $cleanTo = trim($toNumber);
        $cleanReg = strtoupper(trim($reg));
        $cleanFlight = strtoupper(trim($flightNumber));

        if ($cleanTo === '' || $cleanReg === '' || $cleanFlight === '') {
            throw new InvalidArgumentException('Nomor TO, Registrasi Pesawat, dan Flight Number wajib diisi.');
        }

        // Check TO number uniqueness
        $exists = ToolShipment::where('to_number', $cleanTo)->exists();
        if ($exists) {
            throw new InvalidArgumentException('Nomor TO "'.$cleanTo.'" sudah pernah digunakan sebelumnya.');
        }

        return DB::transaction(function () use ($request, $shipper, $cleanTo, $cleanReg, $cleanFlight, $description, $notes): ToolShipment {
            $locked = ToolRequest::where('id', $request->id)->lockForUpdate()->firstOrFail();

            $shipment = ToolShipment::create([
                'tool_request_id' => $locked->id,
                'to_number' => $cleanTo,
                'reg' => $cleanReg,
                'flight_number' => $cleanFlight,
                'description' => $description,
                'notes' => $notes,
                'shipped_by' => $shipper->id,
                'shipped_at' => now(),
                'receipt_status' => ToolShipment::RECEIPT_PENDING,
                'receipt_condition' => ToolEquipment::KONDISI_SERVICEABLE,
            ]);

            $from = $locked->status;
            $locked->update([
                'status' => ToolRequest::STATUS_SHIPPED,
                'pusat_approved_by' => $locked->pusat_approved_by ?: $shipper->id,
                'pusat_approved_at' => $locked->pusat_approved_at ?: now(),
            ]);

            ToolRequestLog::create([
                'tool_request_id' => $locked->id,
                'user_id' => $shipper->id,
                'action' => 'shipped',
                'status_from' => $from,
                'status_to' => ToolRequest::STATUS_SHIPPED,
                'note' => 'Dikirim via Flight '.$cleanFlight.' (Reg: '.$cleanReg.'), No TO: '.$cleanTo,
                'ip_address' => request()->ip(),
            ]);

            $this->notifyUser($locked->requester, 'Barang Telah Dikirim', 'Barang untuk request '.$locked->request_no.' telah dikirim via Flight '.$cleanFlight.' (Reg: '.$cleanReg.', TO: '.$cleanTo.'). Mohon konfirmasi saat diterima.');

            return $shipment;
        });
    }

    /**
     * Station confirmation of goods receipt (Two-sided approval).
     * Automatically increments or registers inventory in the station's tools_equipment!
     *
     * @param  array<int, int>  $receivedQuantities  [item_id => qty_received]
     */
    public function confirmReceipt(
        ToolRequest $request,
        User $receiver,
        string $receiptStatus = ToolShipment::RECEIPT_RECEIVED,
        string $receiptCondition = ToolEquipment::KONDISI_SERVICEABLE,
        ?string $receiptNotes = null,
        array $receivedQuantities = []
    ): ToolRequest {
        if (! $this->canUserConfirmReceipt($receiver, $request)) {
            throw new InvalidArgumentException('Hanya PIC atau petugas station tujuan yang berwenang mengonfirmasi penerimaan barang.');
        }

        return DB::transaction(function () use ($request, $receiver, $receiptStatus, $receiptCondition, $receiptNotes, $receivedQuantities): ToolRequest {
            $locked = ToolRequest::where('id', $request->id)->lockForUpdate()->firstOrFail();

            $shipment = $locked->latestShipment;
            if ($shipment) {
                $shipment->update([
                    'received_by' => $receiver->id,
                    'received_at' => now(),
                    'receipt_status' => $receiptStatus,
                    'receipt_condition' => $receiptCondition,
                    'receipt_notes' => $receiptNotes,
                ]);
            }

            $allMet = true;
            foreach ($locked->items as $item) {
                $recQty = isset($receivedQuantities[$item->id])
                    ? max(0, (int) $receivedQuantities[$item->id])
                    : (int) ($item->qty_approved ?: $item->qty_requested);

                $item->update(['qty_received' => $recQty]);

                if ($recQty < ($item->qty_approved ?: $item->qty_requested)) {
                    $allMet = false;
                }

                // Increment or add stock to station inventory
                if ($recQty > 0) {
                    $this->applyReceivedItemToInventory($locked->airport_id, $locked->division, $item, $recQty, $receiptCondition);
                }
            }

            $newStatus = ($receiptStatus === ToolShipment::RECEIPT_PARTIAL || ! $allMet)
                ? ToolRequest::STATUS_PARTIALLY_RECEIVED
                : ToolRequest::STATUS_RECEIVED;

            $from = $locked->status;
            $locked->update(['status' => $newStatus]);

            ToolRequestLog::create([
                'tool_request_id' => $locked->id,
                'user_id' => $receiver->id,
                'action' => 'received',
                'status_from' => $from,
                'status_to' => $newStatus,
                'note' => 'Barang dikonfirmasi '.$newStatus.' oleh '.$receiver->name.'. Kondisi: '.$receiptCondition.'. Catatan: '.($receiptNotes ?: '-'),
                'ip_address' => request()->ip(),
            ]);

            $this->notifyPusat($locked, 'Konfirmasi Penerimaan Barang', 'Request '.$locked->request_no.' telah dikonfirmasi '.$newStatus.' oleh '.$receiver->name.' di station '.($locked->airport?->kode ?? '-').'. Stok otomatis diperbarui.');

            return $locked->fresh(['items', 'shipments']);
        });
    }

    /**
     * Apply received quantities directly to station inventory (tools_equipment).
     */
    private function applyReceivedItemToInventory(int $airportId, string $division, ToolRequestItem $item, int $qty, string $condition): void
    {
        if ($item->tool_equipment_id) {
            $tool = ToolEquipment::find($item->tool_equipment_id);
            if ($tool && $tool->airport_id === $airportId) {
                $tool->increment('stok', $qty);
                $tool->update(['kondisi' => $condition]);

                return;
            }
        }

        // Find existing matching catalog item in that station
        $existing = ToolEquipment::where('airport_id', $airportId)
            ->whereRaw('UPPER(nama) = ?', [strtoupper(trim($item->item_name))])
            ->where('item_kind', $item->item_kind)
            ->where('type', $item->type)
            ->first();

        if ($existing) {
            $existing->increment('stok', $qty);
            $existing->update(['kondisi' => $condition]);
        } else {
            ToolEquipment::create([
                'nama' => $item->item_name,
                'serial_number' => $item->type === ToolEquipment::TYPE_NON_CONSUMABLE ? 'SN-'.strtoupper(substr(md5(uniqid()), 0, 8)) : null,
                'type' => $item->type,
                'item_kind' => $item->item_kind,
                'division' => $division,
                'category' => $item->category,
                'stok' => $qty,
                'unit' => $item->unit,
                'min_stock' => max(1, (int) round($qty * 0.5)),
                'airport_id' => $airportId,
                'kondisi' => $condition,
                'status' => 'Available',
            ]);
        }
    }

    /**
     * Check if user is authorized to approve as Korhub.
     */
    public function canUserApproveAsKorhub(User $user, ToolRequest $request): bool
    {
        $reqStation = strtoupper(trim((string) ($request->airport?->kode ?? '')));

        return app(ApprovalMatrixService::class)->can(
            $user,
            ApprovalAssignment::CAP_APPROVE_TOOLS,
            $reqStation !== '' ? $reqStation : null,
            function () use ($user, $request, $reqStation): bool {
                if ($user->can('tools.manage_all') || $user->hasRole(['Super Admin', 'Manager', 'Deputy', 'Pembina', 'PIC CBM Production'])) {
                    return true;
                }

                if ($reqStation !== '') {
                    $korhubMap = CbmStation::korhubStationMap();
                    $userKorhubs = CbmStation::korhubsForUser($user);
                    foreach ($userKorhubs as $kh) {
                        if (in_array($reqStation, $korhubMap[$kh] ?? [], true)) {
                            return true;
                        }
                    }
                }

                return ToolPicAssignment::where('user_id', $user->id)
                    ->where('role_type', ToolPicAssignment::ROLE_KORHUB)
                    ->where('airport_id', $request->airport_id)
                    ->exists();
            }
        );
    }

    /**
     * Check if user is authorized to dispatch shipment from Pusat.
     */
    public function canUserDispatchAsPusat(User $user): bool
    {
        return app(ApprovalMatrixService::class)->can(
            $user,
            ApprovalAssignment::CAP_APPROVE_TOOLS,
            null,
            fn (): bool => $user->can('tools.manage_all') || $user->hasRole(['Super Admin', 'Manager', 'Deputy', 'Admin CGK', 'Pembina', 'PIC CBM Production'])
        );
    }

    /**
     * Check if user is authorized to confirm receipt for the destination station.
     */
    public function canUserConfirmReceipt(User $user, ToolRequest $request): bool
    {
        $explicit = StationScopeService::resolveExplicitScope($user);
        if ($explicit['explicit']) {
            if ($explicit['stations'] === null) {
                return true;
            }
            $reqStation = strtoupper(trim((string) ($request->airport?->kode ?? '')));

            return $request->requested_by === $user->id
                || ($reqStation !== '' && in_array($reqStation, $explicit['stations'], true));
        }

        if ($user->can('tools.manage_all') || $user->hasRole(['Super Admin', 'Manager', 'Deputy', 'Pembina', 'PIC CBM Production'])) {
            return true;
        }

        if ($request->requested_by === $user->id) {
            return true;
        }

        $assigned = ToolPicAssignment::where('user_id', $user->id)
            ->where('airport_id', $request->airport_id)
            ->exists();

        if ($assigned) {
            return true;
        }

        $reqStation = strtoupper(trim((string) ($request->airport?->kode ?? '')));
        if ($reqStation !== '') {
            $korhubMap = CbmStation::korhubStationMap();
            $userKorhubs = CbmStation::korhubsForUser($user);
            foreach ($userKorhubs as $kh) {
                if (in_array($reqStation, $korhubMap[$kh] ?? [], true)) {
                    return true;
                }
            }
        }

        if (! empty($user->station) && $request->airport && strtoupper(trim($user->station)) === strtoupper(trim($request->airport->kode))) {
            return true;
        }

        return false;
    }

    /**
     * Check if user is authorized to manage inventory items.
     */
    public function canUserManageInventory(User $user, ?int $airportId = null): bool
    {
        if (StationScopeService::isExplicitAllStations($user)) {
            return true;
        }

        if ($user->can('tools.manage_all') || $user->hasRole(['Super Admin', 'Manager', 'Deputy', 'Admin CGK', 'Pembina', 'PIC CBM Production'])) {
            return true;
        }

        if (! $airportId) {
            return false;
        }

        return in_array($airportId, $this->getAccessibleAirportIds($user), true);
    }

    /**
     * Get accessible airport IDs for a user based on Korhub role or PIC/Korhub assignments.
     *
     * @return array<int, int>
     */
    public function getAccessibleAirportIds(User $user, ?string $division = null): array
    {
        $explicit = StationScopeService::resolveExplicitScope($user);
        if ($explicit['explicit']) {
            if ($explicit['stations'] === null) {
                return Airport::pluck('id')->all();
            }

            $codes = array_values(array_filter($explicit['stations'], static fn (string $s): bool => $s !== '__NO_STATION__'));

            return $codes !== [] ? Airport::whereIn('kode', $codes)->pluck('id')->all() : [];
        }

        // Central users, Super Admin, Manager, Pembina, PIC CBM Production see all airports
        if ($user->can('tools.manage_all') || $user->hasRole(['Super Admin', 'Manager', 'Deputy', 'Pembina', 'PIC CBM Production'])) {
            return Airport::pluck('id')->all();
        }

        // Check Spatie KORHUB roles first
        $korhubMap = CbmStation::korhubStationMap();
        $userKorhubs = CbmStation::korhubsForUser($user);
        $korhubStationCodes = [];
        foreach ($userKorhubs as $kh) {
            $korhubStationCodes = array_merge($korhubStationCodes, $korhubMap[$kh] ?? []);
        }
        $korhubAirportIds = ! empty($korhubStationCodes)
            ? Airport::whereIn('kode', array_unique($korhubStationCodes))->pluck('id')->all()
            : [];

        $query = ToolPicAssignment::where('user_id', $user->id);
        if ($division) {
            $query->where(function ($q) use ($division) {
                $q->whereNull('division')->orWhere('division', strtoupper(trim($division)));
            });
        }

        $assignedIds = array_values(array_unique(array_merge($korhubAirportIds, $query->pluck('airport_id')->unique()->all())));

        // Fallback: if user has station string on user record
        if (empty($assignedIds) && ! empty($user->station)) {
            $apId = Airport::where('kode', strtoupper(trim($user->station)))->value('id');
            if ($apId) {
                $assignedIds[] = $apId;
            }
        }

        return $assignedIds ?: Airport::pluck('id')->all();
    }

    /**
     * Official 7 Korhub units matching Cabin Maintenance organizational structure:
     * KORHUB 1..6 (Cabin Maintenance & Cleaning) and KORHUB 7 (KUL, SZB & Aircraft Painting).
     */
    public const KORHUB_STRUCTURE = [
        [
            'code' => 'KORHUB_1',
            'name' => 'KORHUB 1',
            'stations' => ['CGK', 'HLP', 'CBN'],
            'is_painting_hub' => false,
        ],
        [
            'code' => 'KORHUB_2',
            'name' => 'KORHUB 2',
            'stations' => ['KNO', 'BTH', 'PLM', 'PDG', 'PKU'],
            'is_painting_hub' => false,
        ],
        [
            'code' => 'KORHUB_3',
            'name' => 'KORHUB 3',
            'stations' => ['SUB', 'SRG', 'SOC', 'YIA', 'PNK'],
            'is_painting_hub' => false,
        ],
        [
            'code' => 'KORHUB_4',
            'name' => 'KORHUB 4',
            'stations' => ['DPS', 'LOP', 'KOE', 'BDJ'],
            'is_painting_hub' => false,
        ],
        [
            'code' => 'KORHUB_5',
            'name' => 'KORHUB 5',
            'stations' => ['UPG', 'BPN', 'MDC', 'AMQ'],
            'is_painting_hub' => false,
        ],
        [
            'code' => 'KORHUB_6',
            'name' => 'KORHUB 6',
            'stations' => ['DMK'],
            'is_painting_hub' => false,
        ],
        [
            'code' => 'KORHUB_7',
            'name' => 'KORHUB 7 (Painting & KUL/SZB)',
            'stations' => ['KUL', 'SZB', 'CGK', 'SUB', 'KNO', 'UPG'],
            'is_painting_hub' => true,
        ],
    ];

    /**
     * Get top-level Cabin Maintenance organizational leadership structure.
     *
     * @return array<string, array{title: string, subtitle: string, users: Collection<int, User>}>
     */
    public function getLeadershipStructure(): array
    {
        return [
            'pembina' => [
                'title' => 'Pembina',
                'subtitle' => 'Cabin Maintenance',
                'users' => User::role(['Manager'])->where('status', 'active')->get(),
            ],
            'pic_production' => [
                'title' => 'PIC',
                'subtitle' => 'CBM Production',
                'users' => User::role(['PIC CBM', 'COD'])->where('status', 'active')->get(),
            ],
            'pic_development' => [
                'title' => 'PIC',
                'subtitle' => 'CBM Development & General',
                'users' => User::role(['PIC Supporting', 'Deputy'])->where('status', 'active')->get(),
            ],
        ];
    }

    /**
     * Get 8 Korhub structural grouping matrix (KORHUB 1–7 + KORHUB A/C PAINTING).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getHubMatrix(): Collection
    {
        return collect(self::KORHUB_STRUCTURE)->map(function (array $h): array {
            $airports = Airport::whereIn('kode', $h['stations'])->get();
            $airportIds = $airports->pluck('id')->all();
            $isPainting = (bool) ($h['is_painting_hub'] ?? false);

            $korhubQuery = ToolPicAssignment::with('user')
                ->where('role_type', ToolPicAssignment::ROLE_KORHUB)
                ->whereIn('airport_id', $airportIds);

            if ($isPainting) {
                $korhubQuery->where('division', 'PAINTING');
            } else {
                $korhubQuery->where(fn ($q) => $q->whereNull('division')->orWhere('division', '!=', 'PAINTING'));
            }

            $korhubs = $korhubQuery->get()->unique('user_id')->pluck('user')->filter()->values();

            $picCbm = $isPainting
                ? collect()
                : ToolPicAssignment::with('user')
                    ->where('role_type', ToolPicAssignment::ROLE_PIC)
                    ->where('division', 'CBM')
                    ->whereIn('airport_id', $airportIds)
                    ->get()
                    ->unique('user_id')
                    ->pluck('user')
                    ->filter()
                    ->values();

            $picAiec = $isPainting
                ? collect()
                : ToolPicAssignment::with('user')
                    ->where('role_type', ToolPicAssignment::ROLE_PIC)
                    ->where('division', 'AIEC')
                    ->whereIn('airport_id', $airportIds)
                    ->get()
                    ->unique('user_id')
                    ->pluck('user')
                    ->filter()
                    ->values();

            $picPainting = $isPainting
                ? ToolPicAssignment::with('user')
                    ->where('role_type', ToolPicAssignment::ROLE_PIC)
                    ->where('division', 'PAINTING')
                    ->whereIn('airport_id', $airportIds)
                    ->get()
                    ->unique('user_id')
                    ->pluck('user')
                    ->filter()
                    ->values()
                : collect();

            return [
                'code' => $h['code'],
                'hub_name' => $h['name'],
                'station_codes' => $h['stations'],
                'is_painting_hub' => $isPainting,
                'airports' => $airports,
                'korhubs' => $korhubs,
                'pic_cbm' => $picCbm,
                'pic_aiec' => $picAiec,
                'pic_painting' => $picPainting,
            ];
        });
    }

    private function notifyUser(?User $user, string $title, string $message): void
    {
        if (! $user) {
            return;
        }

        $user->notify(new SystemNotification([
            'title' => $title,
            'message' => $message,
            'type' => 'info',
            'domain' => 'tools_equipment',
            'url' => route('tools.equipment', ['tab' => 'requests']),
        ]));
    }

    private function notifyAdminsAndKorhub(ToolRequest $req, string $title, string $message): void
    {
        $pusatUsers = User::role(['Super Admin', 'Manager', 'Deputy'])->get();
        foreach ($pusatUsers as $u) {
            $this->notifyUser($u, $title, $message);
        }

        // Notify Korhub assigned to this airport
        $korhubUserIds = ToolPicAssignment::where('airport_id', $req->airport_id)
            ->where('role_type', ToolPicAssignment::ROLE_KORHUB)
            ->pluck('user_id');

        $korhubs = User::whereIn('id', $korhubUserIds)->get();
        foreach ($korhubs as $k) {
            $this->notifyUser($k, $title, $message);
        }
    }

    private function notifyPusat(ToolRequest $req, string $title, string $message): void
    {
        $pusatUsers = User::role(['Super Admin', 'Manager', 'Deputy'])->get();
        foreach ($pusatUsers as $u) {
            $this->notifyUser($u, $title, $message);
        }
    }
}
