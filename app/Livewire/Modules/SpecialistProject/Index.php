<?php

namespace App\Livewire\Modules\SpecialistProject;

use App\Exports\SpecialistProjectExport;
use App\Models\Aircraft;
use App\Models\Asset;
use App\Models\CbmStation;
use App\Models\Ims\Category as ImsCategory;
use App\Models\Ims\Item as ImsItem;
use App\Models\Ims\Location as ImsLocation;
use App\Models\Ims\RepairCompleted;
use App\Models\Ims\RepairInProgress;
use App\Models\Ims\RepairWaiting;
use App\Models\Ims\Unit as ImsUnit;
use App\Models\SpecialistProject;
use App\Models\SpecialistUsDailyCheck;
use App\Models\WorkshopCatalogItem;
use App\Models\WorkshopRack;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Ims\RepairService;
use App\Services\Specialist\SpecialistSummaryService;
use App\Support\DocNoNormalizer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    use WithPagination;

    #[Url(as: 'tab')]
    public string $activeTab = 'in_repair'; // incoming, in_repair, robbing, ready, daily_us

    #[Url]
    public string $search = '';

    #[Url]
    public string $stationFilter = '';

    #[Url]
    public string $priorityFilter = '';

    // Modals
    public bool $showIncomingModal = false;

    public bool $showRobbingModal = false;

    public bool $showProgressModal = false;

    public bool $showDispatchModal = false;

    public bool $showEditModal = false;

    public bool $showDailyCheckModal = false;

    public ?int $selectedProjectId = null;

    public ?int $dailyCheckProjectId = null;

    public ?int $selected_catalog_id = null;

    public string $m_code = '';

    public string $m_ro_number = '';

    public string $m_us_tag_number = '';

    public string $m_storage_zone = 'Quarantine U/S Rack';

    public string $m_removed_date = '';

    public string $m_removal_reason = 'Defect / Unserviceable';

    public string $m_source_doc_ref = '';

    public string $m_handed_over_by = '';

    public string $m_received_by = '';

    public bool $m_has_physical_label = true;

    public string $m_qc_inspector = '';

    // Daily Control Barang U/S state
    public string $dailyCheckDate = '';

    public string $dailyCheckShift = 'Pagi';

    public string $dailyCheckFilter = 'all'; // all, unchecked, issue, ok

    public bool $dc_label_attached = true;

    public bool $dc_location_verified = true;

    public string $dc_physical_status = SpecialistUsDailyCheck::STATUS_OK_TAGGED;

    public string $dc_actual_rack_location = '';

    public string $dc_remarks = '';

    public string $m_category = SpecialistProject::CAT_INCOMING;

    public string $m_condition = SpecialistProject::COND_UNSERVICEABLE;

    // Form fields - Incoming Repair
    public string $m_title = '';

    public string $m_wo_number = '';

    public string $m_part_name = '';

    public string $m_part_number = '';

    public string $m_serial_number = '';

    public int $m_quantity = 1;

    public string $m_reg = '';

    public string $m_donor_reg = '';

    public string $m_recipient_reg = '';

    public string $m_type = 'Cabin Component Repair';

    public string $m_station = 'BTH';

    public string $m_rack_location = '';

    public string $m_start_date = '';

    public string $m_target_date = '';

    public int $m_progress = 0;

    public string $m_lead = '';

    public string $m_status = SpecialistProject::STATUS_IN_PROGRESS;

    public string $m_priority = SpecialistProject::PRIORITY_NORMAL;

    public string $m_description = '';

    public string $m_damage_description = '';

    public string $m_repair_action = '';

    // Dispatch / Install Form
    public string $dispatch_action = 'INSTALL'; // INSTALL or WAREHOUSE

    public string $dispatch_target_reg = '';

    public string $dispatch_rack = '';

    public string $dispatch_notes = '';

    public function mount(): void
    {
        $this->m_start_date = now()->toDateString();
        $this->m_removed_date = now()->toDateString();
        $this->m_target_date = now()->addDays(3)->toDateString();
        $this->dailyCheckDate = now()->toDateString();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['incoming', 'in_repair', 'robbing', 'ready', 'daily_us'], true)) {
            $this->activeTab = $tab;
            $this->resetPage();
        }
    }

    public function updatedDailyCheckDate(): void
    {
        $this->resetPage();
    }

    public function updatedDailyCheckFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStationFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPriorityFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedCatalogId(?int $val): void
    {
        if ($val && $cat = WorkshopCatalogItem::find($val)) {
            $this->m_part_name = $cat->part_name;
            $this->m_part_number = $cat->part_number ?? '';
            if (empty($this->m_title)) {
                $this->m_title = 'Repair '.$cat->part_name;
            }
            if ($cat->standard_lead_time_days > 0) {
                $this->m_target_date = now()->addDays($cat->standard_lead_time_days)->toDateString();
            }
        }
    }

    // ──────────────────────────────────────────────
    // 1. INCOMING REPAIR MODAL
    // ──────────────────────────────────────────────

    public function openIncomingModal(): void
    {
        $this->resetValidation();
        $this->selectedProjectId = null;
        $this->selected_catalog_id = null;
        $this->m_title = '';
        $this->m_wo_number = '';
        $this->m_ro_number = '';
        $this->m_us_tag_number = '';
        $this->m_storage_zone = 'Quarantine U/S Rack';
        $this->m_removed_date = now()->toDateString();
        $this->m_removal_reason = 'Defect / Unserviceable';
        $this->m_source_doc_ref = '';
        $this->m_handed_over_by = '';
        $this->m_received_by = auth()->user()?->name ?? '';
        $this->m_has_physical_label = true;
        $this->m_qc_inspector = '';
        $this->m_part_name = '';
        $this->m_part_number = '';
        $this->m_serial_number = '';
        $this->m_quantity = 1;
        $this->m_reg = '';
        $this->m_donor_reg = '';
        $this->m_recipient_reg = '';
        $this->m_type = 'Cabin Component Repair';
        $this->m_station = 'BTH (Hanggar 2)';
        $this->m_rack_location = 'Inflow Staging Area A-1';
        $this->m_start_date = now()->toDateString();
        $this->m_target_date = now()->addDays(4)->toDateString();
        $this->m_progress = 0;
        $this->m_lead = auth()->user()?->name ?? 'Ahmad Fauzi';
        $this->m_status = SpecialistProject::STATUS_QUEUED;
        $this->m_priority = SpecialistProject::PRIORITY_NORMAL;
        $this->m_description = '';
        $this->m_damage_description = '';
        $this->m_repair_action = '';

        $this->showIncomingModal = true;
    }

    public function closeIncomingModal(): void
    {
        $this->showIncomingModal = false;
        $this->resetValidation();
    }

    public function saveIncomingItem(): void
    {
        $this->m_wo_number = DocNoNormalizer::normalizeOrEmpty($this->m_wo_number);
        $this->m_source_doc_ref = DocNoNormalizer::normalizeOrEmpty($this->m_source_doc_ref);

        $this->validate([
            'm_title' => 'required|string|max:150',
            'm_part_name' => 'required|string|max:120',
            'm_part_number' => 'nullable|string|max:60',
            'm_serial_number' => 'nullable|string|max:60',
            'm_quantity' => 'required|integer|min:1|max:500',
            'm_donor_reg' => 'required|string|max:30',
            'm_station' => 'required|string|max:60',
            'm_priority' => 'required|in:NORMAL,URGENT,AOG',
            'm_damage_description' => 'required|string|max:1000',
        ]);

        $code = $this->generateUniqueCode('SP-INC');

        $roNumber = trim($this->m_ro_number) !== '' ? strtoupper(trim($this->m_ro_number)) : SpecialistProject::generateRoNumber();
        $usTagNumber = trim($this->m_us_tag_number) !== '' ? strtoupper(trim($this->m_us_tag_number)) : SpecialistProject::generateUsTagNumber();

        SpecialistProject::create([
            'code' => $code,
            'wo_number' => $this->m_wo_number ? strtoupper(trim($this->m_wo_number)) : null,
            'ro_number' => $roNumber,
            'ro_stage' => SpecialistProject::RO_ISSUED,
            'us_tag_number' => $usTagNumber,
            'has_physical_label' => $this->m_has_physical_label,
            'title' => $this->m_title,
            'part_name' => $this->m_part_name,
            'part_number' => $this->m_part_number ?: null,
            'serial_number' => $this->m_serial_number ?: null,
            'quantity' => $this->m_quantity,
            'reg' => strtoupper(trim($this->m_donor_reg)),
            'donor_reg' => strtoupper(trim($this->m_donor_reg)),
            'recipient_reg' => null,
            'type' => $this->m_type,
            'category' => SpecialistProject::CAT_INCOMING,
            'station' => $this->m_station,
            'rack_location' => $this->m_rack_location ?: 'Inflow Staging Area',
            'storage_zone' => trim($this->m_storage_zone) ?: 'Quarantine U/S Rack',
            'start_date' => $this->m_start_date ?: now()->toDateString(),
            'removed_date' => $this->m_removed_date ?: now()->toDateString(),
            'removal_reason' => trim($this->m_removal_reason) ?: 'Defect / Unserviceable',
            'source_doc_ref' => trim($this->m_source_doc_ref) !== '' ? strtoupper(trim($this->m_source_doc_ref)) : null,
            'target_date' => $this->m_target_date ?: now()->addDays(3)->toDateString(),
            'progress' => 0,
            'lead' => $this->m_lead,
            'handed_over_by' => trim($this->m_handed_over_by) ?: null,
            'received_by' => trim($this->m_received_by) ?: (auth()->user()?->name ?? null),
            'status' => SpecialistProject::STATUS_QUEUED,
            'condition' => SpecialistProject::COND_UNSERVICEABLE,
            'priority' => $this->m_priority,
            'description' => $this->m_description ?: 'Barang unserviceable masuk workshop untuk perbaikan.',
            'damage_description' => $this->m_damage_description,
            'repair_action' => null,
            'created_by' => auth()->id(),
        ]);

        $this->closeIncomingModal();
        $this->invalidateDashboardCache();
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Repair Order {$roNumber} & Tag {$usTagNumber} berhasil dicatat dalam antrean U/S.",
        ]);
    }

    // ──────────────────────────────────────────────
    // 2. PROJECT ROBBING MODAL (KANIBALISASI)
    // ──────────────────────────────────────────────

    public function openRobbingModal(): void
    {
        $this->resetValidation();
        $this->selectedProjectId = null;
        $this->selected_catalog_id = null;
        $this->m_title = '';
        $this->m_wo_number = 'WO-ROB-'.now()->format('Y').'-'.rand(1000, 9999);
        $this->m_part_name = '';
        $this->m_part_number = '';
        $this->m_serial_number = '';
        $this->m_quantity = 1;
        $this->m_donor_reg = '';
        $this->m_recipient_reg = '';
        $this->m_station = 'CGK (Line Maintenance)';
        $this->m_start_date = now()->toDateString();
        $this->m_target_date = now()->toDateString();
        $this->m_progress = 100;
        $this->m_lead = auth()->user()?->name ?? 'Gunawan Wibisono';
        $this->m_status = SpecialistProject::STATUS_INSTALLED;
        $this->m_priority = SpecialistProject::PRIORITY_AOG;
        $this->m_description = '';
        $this->m_repair_action = '';

        $this->showRobbingModal = true;
    }

    public function closeRobbingModal(): void
    {
        $this->showRobbingModal = false;
        $this->resetValidation();
    }

    public function saveRobbingProject(): void
    {
        $this->m_wo_number = DocNoNormalizer::normalizeOrEmpty($this->m_wo_number);

        $this->validate([
            'm_title' => 'required|string|max:150',
            'm_wo_number' => 'required|string|max:60',
            'm_part_name' => 'required|string|max:120',
            'm_donor_reg' => 'required|string|max:30',
            'm_recipient_reg' => 'required|string|max:30|different:m_donor_reg',
            'm_station' => 'required|string|max:60',
            'm_description' => 'required|string|max:1000',
        ]);

        $code = $this->generateUniqueCode('SP-ROB');
        $donor = strtoupper(trim($this->m_donor_reg));
        $recipient = strtoupper(trim($this->m_recipient_reg));

        SpecialistProject::create([
            'code' => $code,
            'wo_number' => strtoupper(trim($this->m_wo_number)),
            'title' => $this->m_title,
            'part_name' => $this->m_part_name,
            'part_number' => $this->m_part_number ?: null,
            'serial_number' => $this->m_serial_number ?: null,
            'quantity' => $this->m_quantity,
            'reg' => $recipient,
            'donor_reg' => $donor,
            'recipient_reg' => $recipient,
            'type' => 'Part Robbing (Cannibalization)',
            'category' => SpecialistProject::CAT_ROBBING,
            'station' => $this->m_station,
            'rack_location' => null,
            'start_date' => $this->m_start_date ?: now()->toDateString(),
            'target_date' => $this->m_target_date ?: now()->toDateString(),
            'completed_at' => now(),
            'progress' => $this->m_progress,
            'lead' => $this->m_lead,
            'status' => $this->m_status,
            'condition' => $this->m_status === SpecialistProject::STATUS_INSTALLED ? SpecialistProject::COND_INSTALLED : SpecialistProject::COND_IN_REPAIR,
            'priority' => SpecialistProject::PRIORITY_AOG,
            'description' => $this->m_description,
            'damage_description' => 'Part dipinjam/dikanibalisasi dari pesawat donor '.$donor.' untuk mengatasi AOG pada pesawat '.$recipient.'. No WO: '.strtoupper(trim($this->m_wo_number)),
            'repair_action' => $this->m_repair_action ?: 'Pelepasan part dari '.$donor.' dan instalasi langsung ke '.$recipient.' sesuai AMM (WO: '.strtoupper(trim($this->m_wo_number)).').',
            'created_by' => auth()->id(),
        ]);

        $this->closeRobbingModal();
        $this->invalidateDashboardCache();
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => 'Proyek robbing part '.$this->m_part_name.' ('.$donor.' &rarr; '.$recipient.') dengan No WO '.$this->m_wo_number.' berhasil dicatat.',
        ]);
    }

    // ──────────────────────────────────────────────
    // 3. PROGRESS UPDATE & FINISH TO READY INVENTORY
    // ──────────────────────────────────────────────

    public function startRepair(int $id): void
    {
        $item = SpecialistProject::findOrFail($id);
        $item->update([
            'category' => SpecialistProject::CAT_REPAIR,
            'ro_stage' => SpecialistProject::RO_IN_REPAIR,
            'status' => SpecialistProject::STATUS_IN_PROGRESS,
            'condition' => SpecialistProject::COND_IN_REPAIR,
            'start_date' => now()->toDateString(),
        ]);

        $this->invalidateDashboardCache();
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => 'Barang '.$item->part_name.' dipindahkan ke pengerjaan aktif workshop.',
        ]);
    }

    public function openProgressModal(int $id): void
    {
        $this->resetValidation();
        $this->selectedProjectId = $id;
        $item = SpecialistProject::findOrFail($id);

        $this->m_title = $item->title;
        $this->m_part_name = $item->part_name ?: $item->title;
        $this->m_progress = $item->progress;
        $this->m_status = $item->status;
        $this->m_repair_action = $item->repair_action ?: '';
        $this->m_rack_location = $item->rack_location ?: 'Rak Serviceable Ready R-01';

        $this->showProgressModal = true;
    }

    public function closeProgressModal(): void
    {
        $this->showProgressModal = false;
        $this->resetValidation();
    }

    public function saveProgress(): void
    {
        $this->validate([
            'm_progress' => 'required|integer|min:0|max:100',
            'm_status' => 'required|string',
            'm_repair_action' => 'nullable|string|max:1000',
        ]);

        $item = SpecialistProject::findOrFail($this->selectedProjectId);

        $isCompleted = ($this->m_progress === 100 || $this->m_status === SpecialistProject::STATUS_COMPLETED);

        $payload = [
            'progress' => $this->m_progress,
            'status' => $this->m_status,
            'repair_action' => $this->m_repair_action,
        ];

        if ($isCompleted) {
            // Selesai repair -> otomatis beralih menjadi Hasil Produksi Ready (Ready Stock Inventory)
            $payload['category'] = SpecialistProject::CAT_READY;
            $payload['ro_stage'] = SpecialistProject::RO_QC_RELEASE;
            $payload['qc_inspector'] = trim($this->m_qc_inspector) ?: (auth()->user()?->name ?? 'Inspector');
            $payload['release_cert_no'] = $item->release_cert_no ?: SpecialistProject::generateReleaseCertNo();
            $payload['status'] = SpecialistProject::STATUS_COMPLETED;
            $payload['condition'] = SpecialistProject::COND_SERVICEABLE;
            $payload['rack_location'] = $this->m_rack_location ?: 'Rak Gudang Siap Pakai';
            $payload['completed_at'] = now();
            $msg = 'Perbaikan selesai! '.$item->part_name.' kini berstatus SERVICEABLE dan masuk daftar Hasil Produksi Siap Pakai.';
        } else {
            $msg = 'Progress perbaikan '.$item->part_name.' berhasil diperbarui ke '.$this->m_progress.'%.';
        }

        $item->update($payload);

        $this->closeProgressModal();
        $this->invalidateDashboardCache();
        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
    }

    // ──────────────────────────────────────────────
    // 4. DISPATCH / INSTALL TO AIRCRAFT OR WAREHOUSE
    // ──────────────────────────────────────────────

    public function openDispatchModal(int $id): void
    {
        $this->resetValidation();
        $this->selectedProjectId = $id;
        $item = SpecialistProject::findOrFail($id);

        $this->m_part_name = $item->part_name ?: $item->title;
        $this->dispatch_action = 'INSTALL';
        $this->dispatch_target_reg = '';
        $this->dispatch_rack = $item->rack_location ?: 'Gudang Utama CBM';
        $this->dispatch_notes = '';

        $this->showDispatchModal = true;
    }

    public function closeDispatchModal(): void
    {
        $this->showDispatchModal = false;
        $this->resetValidation();
    }

    public function saveDispatch(): void
    {
        $item = SpecialistProject::findOrFail($this->selectedProjectId);

        if ($this->dispatch_action === 'INSTALL') {
            $this->validate([
                'dispatch_target_reg' => 'required|string|max:30',
            ]);

            $targetReg = strtoupper(trim($this->dispatch_target_reg));
            $item->update([
                'recipient_reg' => $targetReg,
                'ro_stage' => SpecialistProject::RO_CLOSED,
                'status' => SpecialistProject::STATUS_INSTALLED,
                'condition' => SpecialistProject::COND_INSTALLED,
                'description' => ($item->description ? $item->description."\n" : '').'Barang hasil repair dipasang ke pesawat '.$targetReg.' pada '.now()->format('d M Y H:i').'. Catatan: '.$this->dispatch_notes,
            ]);

            $msg = 'Part '.$item->part_name.' berhasil dicatat terpasang pada pesawat '.$targetReg.'.';
        } else {
            $stationCode = 'CGK';
            if (str_contains($item->station, 'BTH')) {
                $stationCode = 'BTH';
            } elseif (str_contains($item->station, 'SUB')) {
                $stationCode = 'SUB';
            } elseif (str_contains($item->station, 'DPS')) {
                $stationCode = 'DPS';
            }

            $assetCode = 'AST-CBM-'.now()->format('y').'-'.str_pad((string) (Asset::count() + 1), 4, '0', STR_PAD_LEFT);
            $asset = Asset::create([
                'code' => $assetCode,
                'barcode' => $assetCode,
                'name' => strtoupper($item->part_name ?: $item->title),
                'category' => 'GENERAL',
                'type' => 'Cabin Component',
                'brand' => 'Aircraft Cabin OEM',
                'serial_no' => $item->serial_number ?: null,
                'station' => $stationCode,
                'condition' => 'GOOD',
                'item_state' => 'NEW',
                'qty_total' => $item->quantity ?: 1,
                'unit' => 'unit',
                'room_name' => $this->dispatch_rack ?: 'Gudang Utama CBM',
                'room_code' => 'RCK-'.substr(md5($this->dispatch_rack ?: 'MAIN'), 0, 6),
                'user_type' => 'GENERAL',
                'acquired_at' => now(),
                'notes' => 'Hasil produksi workshop repair '.$item->code.' (P/N: '.($item->part_number ?: '-').'). '.($this->dispatch_notes ? 'Catatan: '.$this->dispatch_notes : ''),
            ]);

            $item->update([
                'asset_id' => $asset->id,
                'ro_stage' => SpecialistProject::RO_CLOSED,
                'rack_location' => $this->dispatch_rack,
                'description' => ($item->description ? $item->description."\n" : '').'Diserahkan ke Gudang Inventory di '.$this->dispatch_rack.' (Auto-sync Asset: '.$asset->code.') pada '.now()->format('d M Y H:i').'. Catatan: '.$this->dispatch_notes,
            ]);

            $msg = 'Part '.$item->part_name.' berhasil diserahkan ke gudang inventory & otomatis tersinkron ke Master Asset ('.$asset->code.').';
        }

        $this->closeDispatchModal();
        $this->invalidateDashboardCache();
        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
    }

    // ──────────────────────────────────────────────
    // 5. FULL EDIT & DELETE CRUD
    // ──────────────────────────────────────────────

    public function openEditModal(int $id): void
    {
        $this->resetValidation();
        $item = SpecialistProject::findOrFail($id);

        $this->selectedProjectId = $item->id;
        $this->m_code = (string) ($item->code ?? '');
        $this->m_wo_number = (string) ($item->wo_number ?? '');
        $this->m_ro_number = (string) ($item->ro_number ?? '');
        $this->m_us_tag_number = (string) ($item->us_tag_number ?? '');
        $this->m_storage_zone = (string) ($item->storage_zone ?: 'Quarantine U/S Rack');
        $this->m_has_physical_label = (bool) $item->has_physical_label;
        $this->m_removal_reason = (string) ($item->removal_reason ?: 'Defect / Unserviceable');
        $this->m_source_doc_ref = (string) ($item->source_doc_ref ?? '');
        $this->m_handed_over_by = (string) ($item->handed_over_by ?? '');
        $this->m_received_by = (string) ($item->received_by ?? '');
        $this->m_title = (string) ($item->title ?? '');
        $this->m_part_name = (string) ($item->part_name ?? '');
        $this->m_part_number = (string) ($item->part_number ?? '');
        $this->m_serial_number = (string) ($item->serial_number ?? '');
        $this->m_quantity = (int) ($item->quantity ?: 1);
        $this->m_donor_reg = (string) ($item->donor_reg ?: ($item->reg ?? ''));
        $this->m_recipient_reg = (string) ($item->recipient_reg ?? '');
        $this->m_type = (string) ($item->type ?: 'Cabin Component Repair');
        $this->m_category = (string) ($item->category ?: SpecialistProject::CAT_INCOMING);
        $this->m_station = (string) ($item->station ?? '');
        $this->m_rack_location = (string) ($item->rack_location ?? '');
        $this->m_start_date = $item->start_date?->toDateString() ?? now()->toDateString();
        $this->m_target_date = $item->target_date?->toDateString() ?? now()->toDateString();
        $this->m_progress = (int) ($item->progress ?? 0);
        $this->m_lead = (string) ($item->lead ?? '');
        $this->m_status = (string) ($item->status ?: SpecialistProject::STATUS_QUEUED);
        $this->m_condition = (string) ($item->condition ?: SpecialistProject::COND_UNSERVICEABLE);
        $this->m_priority = (string) ($item->priority ?: SpecialistProject::PRIORITY_NORMAL);
        $this->m_description = (string) ($item->description ?? '');
        $this->m_damage_description = (string) ($item->damage_description ?? '');
        $this->m_repair_action = (string) ($item->repair_action ?? '');

        $this->showEditModal = true;
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->selectedProjectId = null;
        $this->resetValidation();
    }

    public function saveEditItem(): void
    {
        $item = SpecialistProject::findOrFail($this->selectedProjectId);
        $this->m_wo_number = DocNoNormalizer::normalizeOrEmpty($this->m_wo_number);
        $this->m_source_doc_ref = DocNoNormalizer::normalizeOrEmpty($this->m_source_doc_ref);

        $this->validate([
            'm_title' => 'required|string|max:150',
            'm_wo_number' => 'nullable|string|max:60',
            'm_part_name' => 'required|string|max:120',
            'm_part_number' => 'nullable|string|max:60',
            'm_serial_number' => 'nullable|string|max:60',
            'm_quantity' => 'required|integer|min:1|max:500',
            'm_category' => 'required|in:INCOMING_REPAIR,WORKSHOP_REPAIR,ROBBING,READY_STOCK',
            'm_donor_reg' => 'nullable|string|max:30',
            'm_recipient_reg' => 'nullable|string|max:30',
            'm_station' => 'required|string|max:60',
            'm_rack_location' => 'nullable|string|max:120',
            'm_priority' => 'required|in:NORMAL,URGENT,AOG',
            'm_condition' => 'required|in:UNSERVICEABLE,IN_REPAIR,SERVICEABLE,INSTALLED',
            'm_status' => 'required|string|max:40',
            'm_progress' => 'required|integer|min:0|max:100',
            'm_start_date' => 'nullable|date',
            'm_target_date' => 'nullable|date',
            'm_lead' => 'required|string|max:100',
            'm_damage_description' => 'nullable|string|max:1000',
            'm_repair_action' => 'nullable|string|max:1000',
            'm_description' => 'nullable|string|max:2000',
        ]);

        $donor = trim($this->m_donor_reg) !== '' ? strtoupper(trim($this->m_donor_reg)) : null;
        $recipient = trim($this->m_recipient_reg) !== '' ? strtoupper(trim($this->m_recipient_reg)) : null;
        $isFinished = in_array($this->m_status, [SpecialistProject::STATUS_COMPLETED, SpecialistProject::STATUS_INSTALLED], true)
            || $this->m_progress === 100;

        $item->update([
            'wo_number' => trim($this->m_wo_number) !== '' ? strtoupper(trim($this->m_wo_number)) : null,
            'ro_number' => trim($this->m_ro_number) !== '' ? strtoupper(trim($this->m_ro_number)) : $item->ro_number,
            'us_tag_number' => trim($this->m_us_tag_number) !== '' ? strtoupper(trim($this->m_us_tag_number)) : $item->us_tag_number,
            'storage_zone' => trim($this->m_storage_zone) !== '' ? trim($this->m_storage_zone) : $item->storage_zone,
            'has_physical_label' => $this->m_has_physical_label,
            'removal_reason' => trim($this->m_removal_reason) !== '' ? trim($this->m_removal_reason) : $item->removal_reason,
            'source_doc_ref' => trim($this->m_source_doc_ref) !== '' ? strtoupper(trim($this->m_source_doc_ref)) : null,
            'handed_over_by' => trim($this->m_handed_over_by) !== '' ? trim($this->m_handed_over_by) : null,
            'received_by' => trim($this->m_received_by) !== '' ? trim($this->m_received_by) : null,
            'title' => trim($this->m_title),
            'part_name' => trim($this->m_part_name),
            'part_number' => trim($this->m_part_number) !== '' ? trim($this->m_part_number) : null,
            'serial_number' => trim($this->m_serial_number) !== '' ? trim($this->m_serial_number) : null,
            'quantity' => $this->m_quantity,
            'reg' => $recipient ?: ($donor ?: $item->reg),
            'donor_reg' => $donor,
            'recipient_reg' => $recipient,
            'category' => $this->m_category,
            'station' => trim($this->m_station),
            'rack_location' => trim($this->m_rack_location) !== '' ? trim($this->m_rack_location) : null,
            'priority' => $this->m_priority,
            'condition' => $this->m_condition,
            'status' => $this->m_status,
            'progress' => $this->m_progress,
            'start_date' => $this->m_start_date ?: $item->start_date,
            'target_date' => $this->m_target_date ?: $item->target_date,
            'completed_at' => $isFinished ? ($item->completed_at ?? now()) : null,
            'lead' => trim($this->m_lead),
            'damage_description' => trim($this->m_damage_description) !== '' ? trim($this->m_damage_description) : null,
            'repair_action' => trim($this->m_repair_action) !== '' ? trim($this->m_repair_action) : null,
            'description' => trim($this->m_description) !== '' ? trim($this->m_description) : null,
        ]);

        $code = $item->code;
        $this->closeEditModal();
        $this->invalidateDashboardCache();
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Data {$code} berhasil diperbarui.",
        ]);
    }

    public function deleteItem(int $id): void
    {
        $item = SpecialistProject::findOrFail($id);
        $code = $item->code ?: ('#'.$item->id);
        $item->delete();

        if ($this->selectedProjectId === $id) {
            $this->closeEditModal();
        }

        $this->resetPage();
        $this->invalidateDashboardCache();
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Data {$code} berhasil dihapus.",
        ]);
    }

    // ──────────────────────────────────────────────
    // 6. DAILY CONTROL BARANG U/S (LABEL & LOKASI)
    // ──────────────────────────────────────────────

    public function quickCheckUsItem(int $id): void
    {
        $item = SpecialistProject::findOrFail($id);
        $checkDate = $this->dailyCheckDate ?: now()->toDateString();
        $checkerName = auth()->user()?->name ?? 'Irreg Specialist';

        $existing = SpecialistUsDailyCheck::query()
            ->where('specialist_project_id', $item->id)
            ->whereDate('check_date', $checkDate)
            ->first();

        $payload = [
            'shift' => $this->dailyCheckShift ?: 'Pagi',
            'label_attached' => true,
            'location_verified' => true,
            'physical_status' => SpecialistUsDailyCheck::STATUS_OK_TAGGED,
            'actual_rack_location' => $item->rack_location,
            'remarks' => 'Label terpasang, lokasi rak sesuai.',
            'checked_by' => auth()->id(),
            'checked_by_name' => $checkerName,
        ];

        if ($existing) {
            $existing->update($payload);
        } else {
            SpecialistUsDailyCheck::create($payload + [
                'specialist_project_id' => $item->id,
                'check_date' => $checkDate,
            ]);
        }

        $item->update([
            'has_physical_label' => true,
            'last_daily_check_at' => now(),
            'last_daily_check_by' => $checkerName,
            'last_daily_check_status' => SpecialistUsDailyCheck::STATUS_OK_TAGGED,
        ]);

        $this->invalidateDashboardCache();
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Cek harian OK: {$item->part_name} · {$item->us_tag_number}.",
        ]);
    }

    public function openDailyCheckModal(int $id): void
    {
        $this->resetValidation();
        $item = SpecialistProject::findOrFail($id);
        $checkDate = $this->dailyCheckDate ?: now()->toDateString();
        $existing = SpecialistUsDailyCheck::where('specialist_project_id', $item->id)
            ->whereDate('check_date', $checkDate)
            ->first();

        $this->dailyCheckProjectId = $item->id;
        $this->m_part_name = (string) ($item->part_name ?: $item->title);
        $this->m_us_tag_number = (string) ($item->us_tag_number ?? '');
        $this->dc_label_attached = $existing ? (bool) $existing->label_attached : (bool) $item->has_physical_label;
        $this->dc_location_verified = $existing ? (bool) $existing->location_verified : true;
        $this->dc_physical_status = $existing ? $existing->physical_status : SpecialistUsDailyCheck::STATUS_OK_TAGGED;
        $this->dc_actual_rack_location = $existing?->actual_rack_location ?: (string) ($item->rack_location ?? '');
        $this->dc_remarks = (string) ($existing?->remarks ?? '');

        $this->showDailyCheckModal = true;
    }

    public function closeDailyCheckModal(): void
    {
        $this->showDailyCheckModal = false;
        $this->dailyCheckProjectId = null;
        $this->resetValidation();
    }

    public function saveDailyCheck(): void
    {
        $item = SpecialistProject::findOrFail($this->dailyCheckProjectId);

        $this->validate([
            'dc_physical_status' => 'required|in:OK_TAGGED,MISSING_LABEL,MISPLACED,MISSING_PART',
            'dc_actual_rack_location' => 'nullable|string|max:120',
            'dc_remarks' => 'nullable|string|max:1000',
        ]);

        $checkDate = $this->dailyCheckDate ?: now()->toDateString();
        $checkerName = auth()->user()?->name ?? 'Irreg Specialist';

        $labelAttached = $this->dc_physical_status === SpecialistUsDailyCheck::STATUS_MISSING_LABEL
            ? false
            : $this->dc_label_attached;
        $locationVerified = $this->dc_physical_status === SpecialistUsDailyCheck::STATUS_MISPLACED
            ? false
            : $this->dc_location_verified;

        $existing = SpecialistUsDailyCheck::query()
            ->where('specialist_project_id', $item->id)
            ->whereDate('check_date', $checkDate)
            ->first();

        $payload = [
            'shift' => $this->dailyCheckShift ?: 'Pagi',
            'label_attached' => $labelAttached,
            'location_verified' => $locationVerified,
            'physical_status' => $this->dc_physical_status,
            'actual_rack_location' => trim($this->dc_actual_rack_location) ?: $item->rack_location,
            'remarks' => trim($this->dc_remarks) ?: null,
            'checked_by' => auth()->id(),
            'checked_by_name' => $checkerName,
        ];

        if ($existing) {
            $existing->update($payload);
        } else {
            SpecialistUsDailyCheck::create($payload + [
                'specialist_project_id' => $item->id,
                'check_date' => $checkDate,
            ]);
        }

        $updates = [
            'has_physical_label' => $labelAttached,
            'last_daily_check_at' => now(),
            'last_daily_check_by' => $checkerName,
            'last_daily_check_status' => $this->dc_physical_status,
        ];
        if (trim($this->dc_actual_rack_location) !== '') {
            $updates['rack_location'] = trim($this->dc_actual_rack_location);
        }
        $item->update($updates);

        $label = SpecialistUsDailyCheck::STATUS_LABELS[$this->dc_physical_status] ?? $this->dc_physical_status;
        $this->closeDailyCheckModal();
        $this->invalidateDashboardCache();
        $this->dispatch('notify', [
            'icon' => $this->dc_physical_status === SpecialistUsDailyCheck::STATUS_OK_TAGGED ? 'success' : 'warning',
            'message' => "Hasil Daily Control {$item->part_name} disimpan: {$label}.",
        ]);
    }

    private function invalidateDashboardCache(): void
    {
        app(DashboardSummarySyncService::class)->invalidateModules([
            DashboardSummarySyncService::MODULE_SUPPORT,
            DashboardSummarySyncService::MODULE_OPERATIONS,
            DashboardSummarySyncService::MODULE_KPI_DASHBOARD,
        ]);
    }

    private function generateUniqueCode(string $prefix): string
    {
        $year = now()->format('Y');
        $seq = ((int) SpecialistProject::max('id')) + 1;

        do {
            $candidate = $prefix.'-'.$year.'-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            $seq++;
        } while (SpecialistProject::where('code', $candidate)->exists());

        return $candidate;
    }

    // ──────────────────────────────────────────────
    // EXPORT EXCEL (UNIFIED 20-COLUMN SCHEMA)
    // ──────────────────────────────────────────────

    public function exportExcel()
    {
        $filename = 'Specialist Project '.str_replace('_', ' ', $this->activeTab).' '.now()->format('Y-m-d').'.xlsx';

        return Excel::download(
            new SpecialistProjectExport(
                'current',
                $this->activeTab,
                $this->search,
                $this->stationFilter,
                $this->priorityFilter,
                $this->dailyCheckDate,
                $this->dailyCheckFilter
            ),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    public function exportAllTabs()
    {
        $filename = 'Specialist Project All Tabs '.now()->format('Y-m-d').'.xlsx';

        return Excel::download(
            new SpecialistProjectExport(
                'all',
                $this->activeTab,
                $this->search,
                $this->stationFilter,
                $this->priorityFilter,
                $this->dailyCheckDate,
                $this->dailyCheckFilter
            ),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    // ──────────────────────────────────────────────
    // IMS REPAIR INTEGRATION
    // ──────────────────────────────────────────────

    public function sendToImsRepair(int $projectId, RepairService $repairService): void
    {
        $project = SpecialistProject::findOrFail($projectId);

        if (filled($project->ims_repair_code)) {
            $this->dispatch('notify', ['icon' => 'info', 'message' => "Item {$project->code} sudah terhubung ke IMS Repair {$project->ims_repair_code}."]);

            return;
        }

        if (! Schema::hasTable('ims_items') || ! Schema::hasTable('ims_repair_waiting')) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => 'Tabel IMS Repair belum tersedia.']);

            return;
        }

        $pn = strtoupper(trim((string) ($project->part_number ?? '')));
        $imsItem = null;
        if ($pn !== '') {
            $imsItem = ImsItem::query()
                ->whereRaw('UPPER(TRIM(part_number)) = ?', [$pn])
                ->first();
        }

        if (! $imsItem) {
            $category = ImsCategory::firstOrCreate(
                ['code' => 'WORKSHOP'],
                ['name' => 'Workshop / Specialist', 'is_active' => true]
            );
            $unit = ImsUnit::firstOrCreate(
                ['code' => 'EA'],
                ['name' => 'Each', 'is_active' => true]
            );
            $fallbackPn = $pn !== '' ? $pn : strtoupper((string) ($project->code ?: 'SP-'.$project->id));
            $imsItem = ImsItem::firstOrCreate(
                ['part_number' => $fallbackPn],
                [
                    'name' => $project->part_name ?: ($project->title ?: $fallbackPn),
                    'description' => $project->damage_description ?: ($project->description ?: ($project->part_name ?: $fallbackPn)),
                    'category_id' => $category->id,
                    'unit_id' => $unit->id,
                    'is_active' => true,
                ]
            );
        }

        $faultText = trim(collect([
            $project->ro_number ? 'RO '.$project->ro_number : null,
            $project->damage_description ?: ($project->description ?: $project->title),
        ])->filter()->implode(' — '));

        $notesText = trim(collect([
            $project->ro_number ? 'RO: '.$project->ro_number : null,
            $project->us_tag_number ? 'Tag U/S: '.$project->us_tag_number : null,
            $project->code ? 'Workshop: '.$project->code : null,
            $project->station ? 'STA: '.$project->station : null,
        ])->filter()->implode(' | '));

        $priority = in_array($project->priority, [SpecialistProject::PRIORITY_AOG, SpecialistProject::PRIORITY_URGENT], true)
            ? 'high'
            : 'normal';

        $locationId = $imsItem->default_location_id
            ?? ImsLocation::query()->where('is_active', true)->whereIn('type', ['repair_area', 'quarantine'])->orderBy('id')->value('id')
            ?? ImsLocation::query()->where('is_active', true)->orderBy('id')->value('id')
            ?? ImsLocation::firstOrCreate(
                ['code' => 'REPAIR-WS'],
                ['name' => 'Workshop Repair Staging', 'type' => 'repair_area', 'is_active' => true]
            )->id;

        $waiting = $repairService->receive([
            'item_id' => $imsItem->id,
            'location_id' => $locationId,
            'qty' => max(1, (int) ($project->quantity ?: 1)),
            'fault_description' => $faultText !== '' ? $faultText : 'Unserviceable part from Specialist Workshop',
            'priority' => $priority,
            'source' => 'aircraft',
            'aircraft_registration' => $project->donor_reg ?: ($project->reg ?: null),
            'notes' => $notesText !== '' ? $notesText : null,
        ]);

        $project->update(['ims_repair_code' => $waiting->repair_code]);

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Terkirim ke antrean IMS Repair dengan kode {$waiting->repair_code}.",
        ]);
    }

    /**
     * @param  iterable<int, SpecialistProject>  $items
     * @return array<string, array{stage: string, result: ?string, tone: string}>
     */
    private function loadImsRepairMap(iterable $items): array
    {
        if (! Schema::hasTable('ims_repair_waiting')) {
            return [];
        }

        $codes = [];
        foreach ($items as $item) {
            $code = trim((string) ($item->ims_repair_code ?? ''));
            if ($code !== '') {
                $codes[$code] = $code;
            }
        }

        if ($codes === []) {
            return [];
        }

        $codeList = array_values($codes);
        $map = [];

        foreach (RepairWaiting::query()->whereIn('repair_code', $codeList)->get(['repair_code', 'accepted_at']) as $row) {
            $map[$row->repair_code] = [
                'stage' => $row->accepted_at ? 'Rak Repair 1' : 'Intake IMS',
                'result' => null,
                'tone' => 'warning',
            ];
        }

        if (Schema::hasTable('ims_repair_in_progress')) {
            foreach (RepairInProgress::query()->whereIn('repair_code', $codeList)->get(['repair_code']) as $row) {
                $map[$row->repair_code] = [
                    'stage' => 'Rak Repair 2',
                    'result' => null,
                    'tone' => 'info',
                ];
            }
        }

        if (Schema::hasTable('ims_repair_completed')) {
            foreach (RepairCompleted::query()->whereIn('repair_code', $codeList)->get(['repair_code', 'result']) as $row) {
                $map[$row->repair_code] = [
                    'stage' => 'Selesai IMS',
                    'result' => $row->result,
                    'tone' => $row->result === 'serviceable' ? 'success' : 'warning',
                ];
            }
        }

        return $map;
    }

    // ──────────────────────────────────────────────
    // RENDER
    // ──────────────────────────────────────────────

    private function baseQuery(string $category): Builder
    {
        return SpecialistProject::query()
            ->where('category', $category)
            ->when($this->search !== '', fn (Builder $q) => $q->where(function (Builder $sq): void {
                $sq->where('title', 'like', '%'.$this->search.'%')
                    ->orWhere('code', 'like', '%'.$this->search.'%')
                    ->orWhere('wo_number', 'like', '%'.$this->search.'%')
                    ->orWhere('part_name', 'like', '%'.$this->search.'%')
                    ->orWhere('part_number', 'like', '%'.$this->search.'%')
                    ->orWhere('serial_number', 'like', '%'.$this->search.'%')
                    ->orWhere('donor_reg', 'like', '%'.$this->search.'%')
                    ->orWhere('recipient_reg', 'like', '%'.$this->search.'%')
                    ->orWhere('lead', 'like', '%'.$this->search.'%')
                    ->orWhere('description', 'like', '%'.$this->search.'%')
                    ->orWhere('damage_description', 'like', '%'.$this->search.'%')
                    ->orWhere('repair_action', 'like', '%'.$this->search.'%');
            }))
            ->when($this->stationFilter !== '', fn (Builder $q) => $q->where('station', 'like', '%'.$this->stationFilter.'%'))
            ->when($this->priorityFilter !== '', fn (Builder $q) => $q->where('priority', $this->priorityFilter))
            ->orderByDesc('id');
    }

    public function render()
    {
        $checkDate = $this->dailyCheckDate ?: now()->toDateString();

        $activeUsBase = SpecialistProject::query()
            ->whereIn('condition', [SpecialistProject::COND_UNSERVICEABLE, SpecialistProject::COND_IN_REPAIR]);

        $usTotal = (clone $activeUsBase)->count();
        $usCheckedToday = (clone $activeUsBase)
            ->whereHas('dailyChecks', fn (Builder $q) => $q->whereDate('check_date', $checkDate))
            ->count();
        $usIssues = (clone $activeUsBase)
            ->where(function (Builder $q): void {
                $q->where('has_physical_label', false)
                    ->orWhereIn('last_daily_check_status', [
                        SpecialistUsDailyCheck::STATUS_MISSING_LABEL,
                        SpecialistUsDailyCheck::STATUS_MISPLACED,
                        SpecialistUsDailyCheck::STATUS_MISSING_PART,
                    ]);
            })
            ->count();

        if ($this->activeTab === 'daily_us') {
            $items = (clone $activeUsBase)
                ->with(['dailyChecks' => fn ($q) => $q->whereDate('check_date', $checkDate)])
                ->when($this->search !== '', fn (Builder $q) => $q->where(function (Builder $sq): void {
                    $sq->where('title', 'like', '%'.$this->search.'%')
                        ->orWhere('code', 'like', '%'.$this->search.'%')
                        ->orWhere('ro_number', 'like', '%'.$this->search.'%')
                        ->orWhere('us_tag_number', 'like', '%'.$this->search.'%')
                        ->orWhere('wo_number', 'like', '%'.$this->search.'%')
                        ->orWhere('part_name', 'like', '%'.$this->search.'%')
                        ->orWhere('part_number', 'like', '%'.$this->search.'%')
                        ->orWhere('serial_number', 'like', '%'.$this->search.'%')
                        ->orWhere('donor_reg', 'like', '%'.$this->search.'%')
                        ->orWhere('rack_location', 'like', '%'.$this->search.'%');
                }))
                ->when($this->stationFilter !== '', fn (Builder $q) => $q->where('station', 'like', '%'.$this->stationFilter.'%'))
                ->when($this->priorityFilter !== '', fn (Builder $q) => $q->where('priority', $this->priorityFilter))
                ->when($this->dailyCheckFilter === 'unchecked', fn (Builder $q) => $q->whereDoesntHave('dailyChecks', fn (Builder $dq) => $dq->whereDate('check_date', $checkDate)))
                ->when($this->dailyCheckFilter === 'ok', fn (Builder $q) => $q->whereHas('dailyChecks', fn (Builder $dq) => $dq->whereDate('check_date', $checkDate)->where('physical_status', SpecialistUsDailyCheck::STATUS_OK_TAGGED)))
                ->when($this->dailyCheckFilter === 'issue', function (Builder $q) use ($checkDate): void {
                    $q->where(function (Builder $sq) use ($checkDate): void {
                        $sq->where('has_physical_label', false)
                            ->orWhereHas('dailyChecks', fn (Builder $dq) => $dq->whereDate('check_date', $checkDate)->where('physical_status', '!=', SpecialistUsDailyCheck::STATUS_OK_TAGGED))
                            ->orWhereIn('last_daily_check_status', [
                                SpecialistUsDailyCheck::STATUS_MISSING_LABEL,
                                SpecialistUsDailyCheck::STATUS_MISPLACED,
                                SpecialistUsDailyCheck::STATUS_MISSING_PART,
                            ]);
                    });
                })
                ->orderByRaw('CASE WHEN has_physical_label = 0 THEN 0 ELSE 1 END')
                ->orderByDesc('id')
                ->scrollPaginate(25);
        } else {
            $cat = match ($this->activeTab) {
                'incoming' => SpecialistProject::CAT_INCOMING,
                'robbing' => SpecialistProject::CAT_ROBBING,
                'ready' => SpecialistProject::CAT_READY,
                default => SpecialistProject::CAT_REPAIR,
            };

            $items = $this->baseQuery($cat)->scrollPaginate(25);
        }

        // Stats across all operational states + Daily U/S Control
        $stats = [
            'incoming' => SpecialistProject::where('category', SpecialistProject::CAT_INCOMING)->count(),
            'in_repair' => SpecialistProject::where('category', SpecialistProject::CAT_REPAIR)->count(),
            'robbing' => SpecialistProject::where('category', SpecialistProject::CAT_ROBBING)->count(),
            'ready' => SpecialistProject::where('category', SpecialistProject::CAT_READY)->where('condition', SpecialistProject::COND_SERVICEABLE)->count(),
            'aog_active' => SpecialistProject::where('priority', SpecialistProject::PRIORITY_AOG)->whereIn('status', [SpecialistProject::STATUS_QUEUED, SpecialistProject::STATUS_IN_PROGRESS])->count(),
            'us_total' => $usTotal,
            'us_checked_today' => $usCheckedToday,
            'us_issues' => $usIssues,
        ];

        $catalogItems = WorkshopCatalogItem::orderBy('category')->orderBy('part_name')->get();
        $workshopRacks = WorkshopRack::orderBy('zone')->orderBy('rack_code')->get();
        $imsRepairMap = $this->loadImsRepairMap($items);
        $productionSummary = app(SpecialistSummaryService::class)->summary(null, Carbon::parse($checkDate))['production'];

        return view('livewire.modules.specialist-project.index', [
            'items' => $items,
            'imsRepairMap' => $imsRepairMap,
            'stats' => $stats,
            'productionSummary' => $productionSummary,
            'tableHeadings' => SpecialistProjectExport::HEADINGS,
            'aircraftList' => Aircraft::orderBy('registration')->pluck('registration'),
            'catalogItems' => $catalogItems,
            'workshopRacks' => $workshopRacks,
            'stationOptions' => CbmStation::masterStationOptions(),
            'storageZones' => SpecialistProject::STORAGE_ZONES,
            'removalReasons' => SpecialistProject::REMOVAL_REASONS,
            'dailyCheckStatuses' => SpecialistUsDailyCheck::STATUS_LABELS,
        ])->layout('components.layouts.app', ['title' => 'Specialist Project Workshop']);
    }
}
