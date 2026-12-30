<?php

namespace App\Livewire\Modules\Ppo;

use App\Helpers\RoleHelper;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\CbmStation;
use App\Models\PpoCapacityTarget;
use App\Models\PpoSchedule;
use App\Models\PpoStation;
use App\Models\ToolEquipment;
use App\Services\Auth\RbacTierService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Reports\CapacityMeetingRecapService;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    #[Url(as: 'tab')]
    public string $activeTab = 'schedule'; // schedule, quarterly, logs

    // ──────────────────────────────────────────────
    // 1. WEEKLY SCHEDULING (DRAG & DROP)
    // ──────────────────────────────────────────────
    #[Url(as: 'week')]
    public string $weekStart = ''; // Y-m-d of Monday

    #[Url(as: 'sta')]
    public string $stationFilter = ''; // '' = CGK & SUB (all), 'CGK', 'SUB'

    public string $poolSearch = '';

    public string $poolAocFilter = '';

    // Schedule Modal state
    public bool $showScheduleModal = false;

    #[Locked]
    public ?int $selectedScheduleId = null;

    public string $m_acreg = '';

    public string $m_station = PpoSchedule::STATION_CGK;

    public string $m_date = '';

    public string $m_slot = 'Night Transit';

    public float $m_ground_time = 8.0;

    public float $m_curing_time = 4.0;

    public string $m_status = PpoSchedule::STATUS_PLANNED;

    public string $m_scope = 'Paint Peel Off & Touch-up';

    public string $m_component_area = PpoSchedule::AREA_RADOME;

    public string $m_severity = 'Medium';

    public string $m_technician = '';

    public int $m_manpower = 2;

    public string $m_notes = '';

    // Photo uploads (Before & After)
    public $photo_before_upload = null;

    public $photo_after_upload = null;

    public ?string $m_photo_before = null;

    public ?string $m_photo_after = null;

    // Photo Preview Modal
    public bool $showPhotoModal = false;

    public ?string $photoModalUrl = null;

    public ?string $photoModalTitle = null;

    // Status Quick Change Modal
    public bool $showStatusModal = false;

    public ?int $statusScheduleId = null;

    public string $statusScheduleValue = PpoSchedule::STATUS_PLANNED;

    // ──────────────────────────────────────────────
    // 2. QUARTERLY PERFORMANCE & CAPACITY
    // ──────────────────────────────────────────────
    #[Url(as: 'year')]
    public int $quarterYear;

    #[Url(as: 'q')]
    public int $quarter;

    // Baseline Painting Capacity per Quarter (Fallback default)
    public int $baselineCapacityCgk = 24;

    public int $baselineCapacitySub = 20;

    // Dynamic Capacity Target Modal
    public bool $showCapacityModal = false;

    public int $inputCapacityCgk = 24;

    public int $inputCapacitySub = 20;

    public array $inputStationCapacities = [];

    public string $capacityNotes = '';

    // ──────────────────────────────────────────────
    // 3. LOGS & TEMUAN
    // ──────────────────────────────────────────────
    public string $search = '';

    public string $logStationFilter = '';

    public string $logStatusFilter = '';

    public string $logAreaFilter = '';

    public string $meetingWeekStart = '';

    // ──────────────────────────────────────────────
    // 4. DATA MASTER STATION PAINTING
    // ──────────────────────────────────────────────
    public bool $showStationManageModal = false;

    #[Locked]
    public ?int $editingStationId = null;

    public string $sta_code = '';

    public string $sta_name = '';

    public string $sta_hangar = '';

    public string $sta_pic_lead = '';

    public int $sta_baseline_capacity = 20;

    public bool $sta_is_active = true;

    public int $sta_sort_order = 0;

    public string $sta_notes = '';

    public function mount(): void
    {
        $now = Carbon::now();
        $this->weekStart = $now->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
        $this->meetingWeekStart = $this->weekStart;

        $this->quarterYear = $now->year;
        $this->quarter = (int) ceil($now->month / 3);

        $this->m_date = $now->toDateString();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['schedule', 'meeting', 'quarterly', 'logs'], true) ? $tab : 'schedule';
        $this->resetPage();
    }

    public function shiftMeetingWeek(int $days): void
    {
        $this->meetingWeekStart = Carbon::parse($this->meetingWeekStart ?: $this->weekStart)->addDays($days)->toDateString();
    }

    // ──────────────────────────────────────────────
    // WEEK NAVIGATION
    // ──────────────────────────────────────────────

    public function prevWeek(): void
    {
        $current = Carbon::parse($this->weekStart);
        $this->weekStart = $current->subWeek()->startOfWeek(Carbon::MONDAY)->toDateString();
    }

    public function nextWeek(): void
    {
        $current = Carbon::parse($this->weekStart);
        $this->weekStart = $current->addWeek()->startOfWeek(Carbon::MONDAY)->toDateString();
    }

    public function todayWeek(): void
    {
        $this->weekStart = Carbon::now()->startOfWeek(Carbon::MONDAY)->toDateString();
    }

    // ──────────────────────────────────────────────
    // DRAG AND DROP & SCHEDULE MANIPULATION
    // ──────────────────────────────────────────────

    /**
     * Move an existing schedule to another day or station.
     */
    public function moveSchedule(int $scheduleId, string $targetDate, string $targetStation): void
    {
        $validStations = PpoSchedule::stations();
        if (! in_array($targetStation, $validStations, true)) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => 'PPO Painting hanya tersedia di station aktif: '.implode(', ', $validStations).'.']);

            return;
        }

        $schedule = PpoSchedule::findOrFail($scheduleId);
        $date = Carbon::parse($targetDate);

        $schedule->update([
            'plan_date' => $date->toDateString(),
            'station' => $targetStation,
            'year' => $date->year,
            'quarter' => (int) ceil($date->month / 3),
            'week_number' => $date->weekOfYear,
        ]);

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => 'Pesawat '.$schedule->ac_reg.' dipindahkan ke '.$targetStation.' ('.$date->format('D, d M').').',
        ]);
    }

    /**
     * Drag & schedule an aircraft directly from the backlog pool into a day/station.
     */
    public function scheduleFromPool(string $reg, string $targetDate, string $targetStation): void
    {
        $reg = strtoupper(trim($reg));
        $validStations = PpoSchedule::stations();
        if (! in_array($targetStation, $validStations, true)) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => 'Station harus salah satu dari: '.implode(', ', $validStations).'.']);

            return;
        }

        $ac = Aircraft::where('registration', $reg)->first();
        if (! $ac) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => 'Data pesawat '.$reg.' tidak ditemukan.']);

            return;
        }

        $leadName = PpoStation::where('station_code', $targetStation)->value('pic_lead_name')
            ?: ($targetStation === 'CGK' ? 'Budi Santoso' : ($targetStation === 'SUB' ? 'Ahmad Fikri' : 'Painting Lead'));

        $date = Carbon::parse($targetDate);
        PpoSchedule::create([
            'ac_reg' => $ac->registration,
            'operator' => $ac->maskapai,
            'ac_type' => $ac->tipe ?: $ac->type_raw,
            'station' => $targetStation,
            'plan_date' => $date->toDateString(),
            'year' => $date->year,
            'quarter' => (int) ceil($date->month / 3),
            'week_number' => $date->weekOfYear,
            'slot' => 'Night Transit',
            'ground_time_hours' => 8.0,
            'curing_time_hours' => 4.0,
            'ground_time_status' => PpoSchedule::GT_SUFFICIENT,
            'status' => PpoSchedule::STATUS_PLANNED,
            'work_scope' => 'Paint Peel Off & Touch-up',
            'component_area' => PpoSchedule::AREA_RADOME,
            'severity' => 'Medium',
            'technician_lead' => $leadName,
            'manpower_count' => 2,
            'notes' => 'Dijadwalkan via drag & drop board',
            'created_by' => auth()->id(),
        ]);

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => 'Pesawat '.$ac->registration.' berhasil dijadwalkan di '.$targetStation.' ('.$date->format('D, d M').').',
        ]);
    }

    public function openScheduleModal(?int $id = null, ?string $defaultDate = null, ?string $defaultStation = 'CGK'): void
    {
        $this->resetValidation();
        $this->selectedScheduleId = $id;
        $this->photo_before_upload = null;
        $this->photo_after_upload = null;

        $validStations = PpoSchedule::stations();

        if ($id) {
            $item = PpoSchedule::findOrFail($id);
            $this->m_acreg = $item->ac_reg;
            $this->m_station = $item->station;
            $this->m_date = $item->plan_date->format('Y-m-d');
            $this->m_slot = $item->slot ?: 'Night Transit';
            $this->m_ground_time = (float) ($item->ground_time_hours ?? 8.0);
            $this->m_curing_time = (float) ($item->curing_time_hours ?? 4.0);
            $this->m_status = $item->status;
            $this->m_scope = $item->work_scope;
            $this->m_component_area = $item->component_area ?: PpoSchedule::AREA_RADOME;
            $this->m_severity = $item->severity;
            $this->m_technician = $item->technician_lead ?: '';
            $this->m_manpower = $item->manpower_count ?: 2;
            $this->m_notes = $item->notes ?: '';
            $this->m_photo_before = $item->photo_before;
            $this->m_photo_after = $item->photo_after;
        } else {
            $targetSta = in_array($defaultStation, $validStations, true) ? $defaultStation : ($validStations[0] ?? PpoSchedule::STATION_CGK);
            $this->m_acreg = '';
            $this->m_station = $targetSta;
            $this->m_date = $defaultDate ?: Carbon::parse($this->weekStart)->toDateString();
            $this->m_slot = 'Night Transit';
            $this->m_ground_time = 8.0;
            $this->m_curing_time = 4.0;
            $this->m_status = PpoSchedule::STATUS_PLANNED;
            $this->m_scope = 'Paint Peel Off & Touch-up';
            $this->m_component_area = PpoSchedule::AREA_RADOME;
            $this->m_severity = 'Medium';
            $this->m_technician = PpoStation::where('station_code', $targetSta)->value('pic_lead_name') ?: 'Painting Lead';
            $this->m_manpower = 2;
            $this->m_notes = '';
            $this->m_photo_before = null;
            $this->m_photo_after = null;
        }

        $this->showScheduleModal = true;
    }

    public function saveSchedule(): void
    {
        $this->authorizePpoAdmin();
        $validStations = PpoSchedule::stations();

        $this->validate([
            'm_acreg' => 'required|string|max:30',
            'm_station' => ['required', 'string', Rule::in($validStations)],
            'm_date' => 'required|date',
            'm_slot' => 'required|string|max:50',
            'm_ground_time' => 'required|numeric|min:0.5|max:96',
            'm_curing_time' => 'required|numeric|min:1|max:24',
            'm_status' => 'required|in:PLANNED,IN_PROGRESS,COMPLETED,DELAYED,CANCELLED',
            'm_scope' => 'required|string|max:150',
            'm_component_area' => 'required|string|max:80',
            'm_severity' => 'required|in:Minor,Medium,Major',
            'm_manpower' => 'required|integer|min:1|max:10',
            'm_notes' => 'nullable|string|max:500',
            'photo_before_upload' => 'nullable|image|max:5120',
            'photo_after_upload' => 'nullable|image|max:5120',
        ]);

        $allowedStations = CbmStation::writableStationsForUser(auth()->user());
        if ($allowedStations !== null) {
            abort_unless(
                in_array(strtoupper(trim($this->m_station)), $allowedStations, true),
                403,
                'Station jadwal PPO berada di luar kewenangan operasional Anda.'
            );
        }

        $existingSchedule = $this->selectedScheduleId ? PpoSchedule::findOrFail($this->selectedScheduleId) : null;
        if ($existingSchedule !== null && $allowedStations !== null) {
            abort_unless(
                in_array(strtoupper(trim((string) $existingSchedule->station)), $allowedStations, true),
                403,
                'Anda tidak memiliki akses untuk mengubah jadwal PPO milik station lain.'
            );
        }

        $reg = strtoupper(trim($this->m_acreg));
        $ac = Aircraft::where('registration', $reg)->first();
        $date = Carbon::parse($this->m_date);

        $mediaDrive = app(\App\Services\Cloud\ModuleMediaDriveService::class);
        // Handle Photo Before upload
        $photoBeforePath = $this->m_photo_before;
        if ($this->photo_before_upload) {
            $photoBeforePath = $mediaDrive->store($this->photo_before_upload, 'ppo-photos', 'ppo_photos', true);
        }

        // Handle Photo After upload
        $photoAfterPath = $this->m_photo_after;
        if ($this->photo_after_upload) {
            $photoAfterPath = $mediaDrive->store($this->photo_after_upload, 'ppo-photos', 'ppo_photos', true);
        }

        $leadFallback = PpoStation::where('station_code', $this->m_station)->value('pic_lead_name') ?: 'Painting Lead';

        $payload = [
            'ac_reg' => $reg,
            'operator' => $ac?->maskapai ?: 'LION GROUP',
            'ac_type' => $ac?->tipe ?: ($ac?->type_raw ?: 'B737'),
            'station' => $this->m_station,
            'plan_date' => $date->toDateString(),
            'year' => $date->year,
            'quarter' => (int) ceil($date->month / 3),
            'week_number' => $date->weekOfYear,
            'slot' => $this->m_slot,
            'ground_time_hours' => $this->m_ground_time,
            'curing_time_hours' => $this->m_curing_time,
            'ground_time_status' => $this->m_ground_time >= $this->m_curing_time ? PpoSchedule::GT_SUFFICIENT : PpoSchedule::GT_INSUFFICIENT,
            'status' => $this->m_status,
            'work_scope' => $this->m_scope,
            'component_area' => $this->m_component_area,
            'severity' => $this->m_severity,
            'technician_lead' => $this->m_technician ?: $leadFallback,
            'manpower_count' => $this->m_manpower,
            'notes' => $this->m_notes ?: null,
            'photo_before' => $photoBeforePath,
            'photo_after' => $photoAfterPath,
            'completed_at' => $this->m_status === PpoSchedule::STATUS_COMPLETED ? ($existingSchedule?->completed_at ?? now()) : null,
        ];

        if ($existingSchedule !== null) {
            $existingSchedule->update($payload);
            $msg = 'Jadwal PPO '.$reg.' berhasil diperbarui.';
        } else {
            $payload['created_by'] = auth()->id();
            PpoSchedule::create($payload);
            $msg = 'Pesawat '.$reg.' berhasil dijadwalkan PPO.';
        }

        app(DashboardSummarySyncService::class)->invalidateAll();
        $this->closeScheduleModal();
        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
    }

    private function authorizePpoAdmin(): void
    {
        $user = auth()->user();
        RbacTierService::authorizeWrite($user);
        if (Role::count() === 0) {
            return;
        }
        abort_unless(
            $user !== null && (
                $user->can('menu.painting')
                || $user->hasAnyRole([
                    RoleHelper::SUPER_ADMIN,
                    RoleHelper::MANAGER,
                    RoleHelper::DEPUTY,
                    RoleHelper::PEMBINA,
                    RoleHelper::PIC_PAINTING,
                    RoleHelper::PIC_CBM_PRODUCTION,
                    RoleHelper::KORHUB_PAINTING,
                ])
            ),
            403,
            'Hanya Tim Painting / Manajemen yang berwenang mengubah target kapasitas atau master station PPO.'
        );
    }

    public function deleteSchedule(int $id): void
    {
        $this->authorizePpoAdmin();
        PpoSchedule::findOrFail($id)->delete();
        app(DashboardSummarySyncService::class)->invalidateAll();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Jadwal PPO berhasil dihapus.']);
    }

    public function updateStatus(int $id, string $status): void
    {
        RbacTierService::authorizeWrite();
        abort_unless(
            in_array($status, [
                PpoSchedule::STATUS_PLANNED,
                PpoSchedule::STATUS_IN_PROGRESS,
                PpoSchedule::STATUS_COMPLETED,
                PpoSchedule::STATUS_DELAYED,
                PpoSchedule::STATUS_CANCELLED,
            ], true),
            422,
            'Status jadwal PPO tidak valid.'
        );

        $sched = PpoSchedule::findOrFail($id);
        $allowedStations = CbmStation::writableStationsForUser(auth()->user());
        if ($allowedStations !== null) {
            abort_unless(
                in_array(strtoupper(trim((string) $sched->station)), $allowedStations, true),
                403,
                'Anda tidak memiliki akses untuk mengubah status jadwal PPO milik station lain.'
            );
        }
        $sched->update([
            'status' => $status,
            'completed_at' => $status === PpoSchedule::STATUS_COMPLETED ? now() : null,
        ]);
        app(DashboardSummarySyncService::class)->invalidateAll();

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => 'Status '.$sched->ac_reg.' diubah ke '.$sched->statusLabel().'.',
        ]);
    }

    public function closeScheduleModal(): void
    {
        $this->showScheduleModal = false;
        $this->photo_before_upload = null;
        $this->photo_after_upload = null;
        $this->resetValidation();
    }

    // ──────────────────────────────────────────────
    // PHOTO PREVIEW MODAL
    // ──────────────────────────────────────────────

    public function viewPhoto(string $url, string $title): void
    {
        $this->photoModalUrl = $url;
        $this->photoModalTitle = $title;
        $this->showPhotoModal = true;
    }

    public function closePhotoModal(): void
    {
        $this->showPhotoModal = false;
        $this->photoModalUrl = null;
        $this->photoModalTitle = null;
    }

    // ──────────────────────────────────────────────
    // DYNAMIC QUARTERLY CAPACITY TARGET (ITEM 3)
    // ──────────────────────────────────────────────

    public function openCapacityModal(): void
    {
        $targets = PpoCapacityTarget::where('year', $this->quarterYear)
            ->where('quarter', $this->quarter)
            ->get()
            ->keyBy('station');

        $activeMap = PpoStation::activeMap();

        $this->inputCapacityCgk = $targets->get(PpoSchedule::STATION_CGK)?->target_capacity ?? ($activeMap->get(PpoSchedule::STATION_CGK)?->baseline_capacity ?? $this->baselineCapacityCgk);
        $this->inputCapacitySub = $targets->get(PpoSchedule::STATION_SUB)?->target_capacity ?? ($activeMap->get(PpoSchedule::STATION_SUB)?->baseline_capacity ?? $this->baselineCapacitySub);
        $this->capacityNotes = $targets->get(PpoSchedule::STATION_CGK)?->notes ?? '';

        $this->inputStationCapacities = [];
        foreach ($activeMap as $code => $st) {
            $this->inputStationCapacities[$code] = $targets->get($code)?->target_capacity ?? $st->baseline_capacity;
        }

        $this->showCapacityModal = true;
    }

    public function closeCapacityModal(): void
    {
        $this->showCapacityModal = false;
        $this->resetValidation();
    }

    public function saveQuarterCapacity(): void
    {
        $this->authorizePpoAdmin();
        $this->validate([
            'inputCapacityCgk' => 'required|integer|min:1|max:500',
            'inputCapacitySub' => 'required|integer|min:1|max:500',
            'inputStationCapacities.*' => 'nullable|integer|min:1|max:500',
            'capacityNotes' => 'nullable|string|max:255',
        ]);

        PpoCapacityTarget::updateOrCreate(
            ['year' => $this->quarterYear, 'quarter' => $this->quarter, 'station' => PpoSchedule::STATION_CGK],
            [
                'target_capacity' => $this->inputCapacityCgk,
                'notes' => $this->capacityNotes,
                'created_by' => auth()->id(),
            ]
        );

        PpoCapacityTarget::updateOrCreate(
            ['year' => $this->quarterYear, 'quarter' => $this->quarter, 'station' => PpoSchedule::STATION_SUB],
            [
                'target_capacity' => $this->inputCapacitySub,
                'notes' => $this->capacityNotes,
                'created_by' => auth()->id(),
            ]
        );

        // Update other dynamic stations
        foreach ($this->inputStationCapacities as $staCode => $cap) {
            $staCode = strtoupper(trim((string) $staCode));
            if (in_array($staCode, [PpoSchedule::STATION_CGK, PpoSchedule::STATION_SUB], true)) {
                continue;
            }
            if ((int) $cap > 0) {
                PpoCapacityTarget::updateOrCreate(
                    ['year' => $this->quarterYear, 'quarter' => $this->quarter, 'station' => $staCode],
                    [
                        'target_capacity' => (int) $cap,
                        'notes' => $this->capacityNotes,
                        'created_by' => auth()->id(),
                    ]
                );
            }
        }

        $this->closeCapacityModal();
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => 'Target kapasitas PPO Kuartal '.$this->quarter.' '.$this->quarterYear.' berhasil diperbarui.',
        ]);
    }

    // ──────────────────────────────────────────────
    // 4. DATA MASTER STATION PAINTING
    // ──────────────────────────────────────────────

    public function openStationManageModal(): void
    {
        $this->resetStationForm();
        $this->showStationManageModal = true;
    }

    public function closeStationManageModal(): void
    {
        $this->showStationManageModal = false;
        $this->resetStationForm();
    }

    public function resetStationForm(): void
    {
        $this->editingStationId = null;
        $this->sta_code = '';
        $this->sta_name = '';
        $this->sta_hangar = '';
        $this->sta_pic_lead = '';
        $this->sta_baseline_capacity = 20;
        $this->sta_is_active = true;
        $this->sta_sort_order = PpoStation::count() + 1;
        $this->sta_notes = '';
        $this->resetValidation();
    }

    public function editStation(int $id): void
    {
        $station = PpoStation::findOrFail($id);
        $this->editingStationId = $station->id;
        $this->sta_code = $station->station_code;
        $this->sta_name = $station->station_name;
        $this->sta_hangar = $station->hangar_facility ?: '';
        $this->sta_pic_lead = $station->pic_lead_name ?: '';
        $this->sta_baseline_capacity = (int) ($station->baseline_capacity ?: 20);
        $this->sta_is_active = (bool) $station->is_active;
        $this->sta_sort_order = (int) ($station->sort_order ?: 0);
        $this->sta_notes = $station->notes ?: '';
        $this->resetValidation();
    }

    public function saveStation(): void
    {
        $this->authorizePpoAdmin();
        $this->validate([
            'sta_code' => [
                'required',
                'string',
                'min:2',
                'max:10',
                Rule::unique('ppo_stations', 'station_code')->ignore($this->editingStationId),
            ],
            'sta_name' => ['required', 'string', 'max:100'],
            'sta_hangar' => ['nullable', 'string', 'max:100'],
            'sta_pic_lead' => ['nullable', 'string', 'max:100'],
            'sta_baseline_capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'sta_is_active' => ['boolean'],
            'sta_sort_order' => ['nullable', 'integer', 'min:0'],
            'sta_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $code = strtoupper(trim($this->sta_code));

        PpoStation::updateOrCreate(
            ['id' => $this->editingStationId],
            [
                'station_code' => $code,
                'station_name' => trim($this->sta_name),
                'hangar_facility' => trim($this->sta_hangar) ?: null,
                'pic_lead_name' => trim($this->sta_pic_lead) ?: null,
                'baseline_capacity' => $this->sta_baseline_capacity,
                'is_active' => $this->sta_is_active,
                'sort_order' => $this->sta_sort_order ?: 0,
                'notes' => trim($this->sta_notes) ?: null,
            ]
        );

        $msg = $this->editingStationId
            ? 'Station Painting '.$code.' berhasil diperbarui.'
            : 'Station Painting '.$code.' berhasil ditambahkan ke Data Master.';

        $this->resetStationForm();
        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
    }

    public function toggleStation(int $id): void
    {
        $this->authorizePpoAdmin();
        $station = PpoStation::findOrFail($id);
        $station->update(['is_active' => ! $station->is_active]);

        $statusStr = $station->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => 'Station '.$station->station_code.' berhasil '.$statusStr.'.',
        ]);
    }

    public function deleteStation(int $id): void
    {
        $this->authorizePpoAdmin();
        $station = PpoStation::findOrFail($id);

        $scheduleCount = PpoSchedule::where('station', $station->station_code)->count();
        if ($scheduleCount > 0) {
            $this->dispatch('notify', [
                'icon' => 'error',
                'message' => 'Station '.$station->station_code.' tidak dapat dihapus karena memiliki '.$scheduleCount.' jadwal PPO. Anda dapat menonaktifkannya.',
            ]);

            return;
        }

        $code = $station->station_code;
        $station->delete();

        if ($this->editingStationId === $id) {
            $this->resetStationForm();
        }

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => 'Station '.$code.' berhasil dihapus dari Data Master.',
        ]);
    }

    // ──────────────────────────────────────────────
    // RENDER & COMPUTED METRICS
    // ──────────────────────────────────────────────

    public function render()
    {
        $startOfWeek = Carbon::parse($this->weekStart)->startOfWeek(Carbon::MONDAY);
        $endOfWeek = $startOfWeek->copy()->endOfWeek(Carbon::SUNDAY);

        $activeStations = PpoSchedule::stations();
        $activeStationsMap = PpoStation::activeMap();

        // 1. Build 7 days of the week
        $weekDays = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $startOfWeek->copy()->addDays($i);
            $weekDays[] = [
                'date' => $d->toDateString(),
                'day_name' => $d->locale('id')->isoFormat('dddd'),
                'short_date' => $d->format('d M'),
                'is_today' => $d->isToday(),
            ];
        }

        // 2. Fetch PPO schedules for the selected week
        $schedules = PpoSchedule::query()
            ->whereDate('plan_date', '>=', $startOfWeek->toDateString())
            ->whereDate('plan_date', '<=', $endOfWeek->toDateString())
            ->when($this->stationFilter !== '', fn ($q) => $q->where('station', $this->stationFilter))
            ->orderBy('plan_date')
            ->get();

        // Group schedules dynamically by [station][date]
        $scheduleMatrix = [];
        foreach ($activeStations as $sta) {
            $scheduleMatrix[$sta] = [];
            foreach ($weekDays as $day) {
                $scheduleMatrix[$sta][$day['date']] = [];
            }
        }

        foreach ($schedules as $item) {
            $sta = $item->station;
            $dStr = $item->plan_date->format('Y-m-d');
            if (isset($scheduleMatrix[$sta][$dStr])) {
                $scheduleMatrix[$sta][$dStr][] = $item;
            }
        }

        // Weekly Summary Stats
        $weeklyStats = [
            'total_week' => $schedules->count(),
            'cgk_count' => $schedules->where('station', PpoSchedule::STATION_CGK)->count(),
            'sub_count' => $schedules->where('station', PpoSchedule::STATION_SUB)->count(),
            'completed' => $schedules->where('status', PpoSchedule::STATUS_COMPLETED)->count(),
            'in_progress' => $schedules->where('status', PpoSchedule::STATUS_IN_PROGRESS)->count(),
            'planned' => $schedules->where('status', PpoSchedule::STATUS_PLANNED)->count(),
            'has_photos' => $schedules->filter(fn ($s) => $s->hasPhotos())->count(),
        ];
        foreach ($activeStations as $sta) {
            $weeklyStats[strtolower($sta).'_count'] = $schedules->where('station', $sta)->count();
        }

        // 3. Aircraft Backlog Pool (Active fleet ready to be dragged/planned)
        if ($this->activeTab === 'schedule') {
            $scheduledRegsInWeek = $schedules->pluck('ac_reg')->all();

            $aircraftPool = Aircraft::query()
                ->where('status', 'Aktif')
                ->whereIn('maskapai', ['BATIK AIR', 'SUPER AIR JET', 'LION AIR', 'WINGS AIR', 'Batik Air', 'Super Air Jet', 'Lion Air', 'Wings Air'])
                ->whereNotIn('registration', $scheduledRegsInWeek)
                ->when($this->poolSearch !== '', fn ($q) => $q->where('registration', 'like', '%'.$this->poolSearch.'%'))
                ->when($this->poolAocFilter !== '', fn ($q) => $q->where('maskapai', $this->poolAocFilter))
                ->orderBy('registration')
                ->limit(18)
                ->get(['id', 'registration', 'maskapai', 'tipe', 'type_raw']);
        } else {
            $aircraftPool = collect();
        }

        // 4. Dynamic Capacity Targets & Quarterly Calculations (Tab: quarterly)
        $quarterData = [];
        if ($this->activeTab === 'quarterly') {
            $targets = PpoCapacityTarget::where('year', $this->quarterYear)
                ->where('quarter', $this->quarter)
                ->get()
                ->keyBy('station');

            $targetCgk = $targets->get(PpoSchedule::STATION_CGK)?->target_capacity ?? ($activeStationsMap->get(PpoSchedule::STATION_CGK)?->baseline_capacity ?? $this->baselineCapacityCgk);
            $targetSub = $targets->get(PpoSchedule::STATION_SUB)?->target_capacity ?? ($activeStationsMap->get(PpoSchedule::STATION_SUB)?->baseline_capacity ?? $this->baselineCapacitySub);

            $quarterMonths = match ($this->quarter) {
                1 => [1, 2, 3],
                2 => [4, 5, 6],
                3 => [7, 8, 9],
                4 => [10, 11, 12],
                default => [10, 11, 12],
            };

            $qStart = Carbon::createFromDate($this->quarterYear, $quarterMonths[0], 1)->startOfDay();
            $qEnd = Carbon::createFromDate($this->quarterYear, $quarterMonths[2], 1)->endOfMonth()->endOfDay();

            $qSchedules = PpoSchedule::query()
                ->where('year', $this->quarterYear)
                ->where('quarter', $this->quarter)
                ->get();

            $totalTarget = 0;
            $stationStats = [];
            foreach ($activeStations as $sta) {
                $staMeta = $activeStationsMap->get($sta);
                $staTarget = $targets->get($sta)?->target_capacity ?? ($staMeta?->baseline_capacity ?? 20);
                $staSchedules = $qSchedules->where('station', $sta);
                $staCompleted = $staSchedules->where('status', PpoSchedule::STATUS_COMPLETED)->count();
                $staPct = $staTarget > 0 ? min(100, round(($staCompleted / $staTarget) * 100, 1)) : 0;
                $totalTarget += $staTarget;

                $stationStats[$sta] = [
                    'code' => $sta,
                    'name' => $staMeta?->station_name ?? $sta,
                    'hangar' => $staMeta?->hangar_facility ?? 'Painting Bay',
                    'pic' => $staMeta?->pic_lead_name ?? 'Team Lead',
                    'target' => $staTarget,
                    'completed' => $staCompleted,
                    'percentage' => $staPct,
                ];
            }

            $totalCompleted = $qSchedules->where('status', PpoSchedule::STATUS_COMPLETED)->count();
            $totalInProgress = $qSchedules->where('status', PpoSchedule::STATUS_IN_PROGRESS)->count();
            $totalPlanned = $qSchedules->where('status', PpoSchedule::STATUS_PLANNED)->count();
            $totalHandled = $qSchedules->count();

            $achievementPct = $totalTarget > 0 ? min(100, round(($totalCompleted / $totalTarget) * 100, 1)) : 0;

            $cgkSchedules = $qSchedules->where('station', PpoSchedule::STATION_CGK);
            $subSchedules = $qSchedules->where('station', PpoSchedule::STATION_SUB);

            $cgkCompleted = $cgkSchedules->where('status', PpoSchedule::STATUS_COMPLETED)->count();
            $subCompleted = $subSchedules->where('status', PpoSchedule::STATUS_COMPLETED)->count();

            $cgkPct = $targetCgk > 0 ? min(100, round(($cgkCompleted / $targetCgk) * 100, 1)) : 0;
            $subPct = $targetSub > 0 ? min(100, round(($subCompleted / $targetSub) * 100, 1)) : 0;

            $aocList = ['BATIK AIR', 'SUPER AIR JET', 'LION AIR', 'WINGS AIR'];
            $aocBreakdown = [];
            foreach ($aocList as $aoc) {
                $filtered = $qSchedules->filter(fn ($s) => strtoupper(trim((string) $s->operator)) === $aoc);
                $aocBreakdown[$aoc] = [
                    'total' => $filtered->count(),
                    'completed' => $filtered->where('status', PpoSchedule::STATUS_COMPLETED)->count(),
                    'in_progress' => $filtered->where('status', PpoSchedule::STATUS_IN_PROGRESS)->count(),
                    'planned' => $filtered->where('status', PpoSchedule::STATUS_PLANNED)->count(),
                ];
            }

            $allAreas = PpoSchedule::componentAreas();
            $defectBreakdown = [];
            foreach ($allAreas as $areaKey => $areaLabel) {
                $areaItems = $qSchedules->where('component_area', $areaKey);
                $count = $areaItems->count();
                if ($count > 0 || in_array($areaKey, [PpoSchedule::AREA_RADOME, PpoSchedule::AREA_ENGINE_COWLING, PpoSchedule::AREA_WING_TIP], true)) {
                    $pct = $totalHandled > 0 ? round(($count / $totalHandled) * 100, 1) : 0;
                    $defectBreakdown[] = [
                        'key' => $areaKey,
                        'label' => $areaLabel,
                        'count' => $count,
                        'completed' => $areaItems->where('status', PpoSchedule::STATUS_COMPLETED)->count(),
                        'percentage' => $pct,
                    ];
                }
            }
            usort($defectBreakdown, fn ($a, $b) => $b['count'] <=> $a['count']);

            $quarterData = [
                'year' => $this->quarterYear,
                'quarter' => $this->quarter,
                'date_range' => $qStart->format('d M').' - '.$qEnd->format('d M Y'),
                'target_total' => $totalTarget,
                'target_cgk' => $targetCgk,
                'target_sub' => $targetSub,
                'total_handled' => $totalHandled,
                'total_completed' => $totalCompleted,
                'total_in_progress' => $totalInProgress,
                'total_planned' => $totalPlanned,
                'achievement_pct' => $achievementPct,
                'cgk_completed' => $cgkCompleted,
                'cgk_pct' => $cgkPct,
                'sub_completed' => $subCompleted,
                'sub_pct' => $subPct,
                'station_stats' => $stationStats,
                'aoc_breakdown' => $aocBreakdown,
                'defect_breakdown' => $defectBreakdown,
            ];
        }

        // 5. Tools & Material Cat Availability at CGK & SUB (Tab: schedule)
        if ($this->activeTab === 'schedule') {
            $cgkAirport = Airport::where('kode', 'CGK')->first();
            $subAirport = Airport::where('kode', 'SUB')->first();

            $cgkTools = $cgkAirport ? ToolEquipment::where('airport_id', $cgkAirport->id)
                ->where(function ($q) {
                    $q->where('category', 'like', '%Paint%')
                        ->orWhere('nama', 'like', '%Spray Gun%')
                        ->orWhere('nama', 'like', '%Paint%');
                })->get() : collect();

            $subTools = $subAirport ? ToolEquipment::where('airport_id', $subAirport->id)
                ->where(function ($q) {
                    $q->where('category', 'like', '%Paint%')
                        ->orWhere('nama', 'like', '%Spray Gun%')
                        ->orWhere('nama', 'like', '%Paint%');
                })->get() : collect();

            $paintingMaterials = [
                'cgk' => [
                    'items_count' => $cgkTools->count(),
                    'total_stock' => $cgkTools->sum('stok'),
                    'is_ready' => $cgkTools->where('kondisi', ToolEquipment::KONDISI_SERVICEABLE)->count() > 0,
                    'items' => $cgkTools,
                ],
                'sub' => [
                    'items_count' => $subTools->count(),
                    'total_stock' => $subTools->sum('stok'),
                    'is_ready' => $subTools->where('kondisi', ToolEquipment::KONDISI_SERVICEABLE)->count() > 0,
                    'items' => $subTools,
                ],
            ];
        } else {
            $paintingMaterials = [
                'cgk' => ['items_count' => 0, 'total_stock' => 0, 'is_ready' => false, 'items' => collect()],
                'sub' => ['items_count' => 0, 'total_stock' => 0, 'is_ready' => false, 'items' => collect()],
            ];
        }

        // 6. Existing defect records for Tab 3 (Logs)
        if ($this->activeTab === 'logs') {
            $sampleRecords = PpoSchedule::query()
                ->when($this->search !== '', fn ($q) => $q->where(function ($sq) {
                    $sq->where('ac_reg', 'like', '%'.$this->search.'%')
                        ->orWhere('work_scope', 'like', '%'.$this->search.'%')
                        ->orWhere('component_area', 'like', '%'.$this->search.'%')
                        ->orWhere('technician_lead', 'like', '%'.$this->search.'%')
                        ->orWhere('notes', 'like', '%'.$this->search.'%');
                }))
                ->when($this->logStationFilter !== '', fn ($q) => $q->where('station', $this->logStationFilter))
                ->when($this->logStatusFilter !== '', fn ($q) => $q->where('status', $this->logStatusFilter))
                ->when($this->logAreaFilter !== '', fn ($q) => $q->where('component_area', $this->logAreaFilter))
                ->orderByDesc('plan_date')
                ->scrollPaginate(25);
        } else {
            $sampleRecords = new LengthAwarePaginator([], 0, 25, 1);
        }

        if ($this->activeTab === 'meeting') {
            $recapService = app(CapacityMeetingRecapService::class);
            $meetingStart = Carbon::parse($this->meetingWeekStart ?: $this->weekStart)->startOfDay();
            $staFilter = $this->stationFilter !== '' ? $this->stationFilter : null;
            $meetingRecap = $recapService->ppoWeeklyMeetingRecap($meetingStart, $staFilter);
            $paintingCapacityMatrix = $recapService->paintingCapacityMatrix($meetingStart, $staFilter);
        } else {
            $meetingRecap = [];
            $paintingCapacityMatrix = [];
        }

        return view('livewire.modules.ppo.index', [
            'weekDays' => $weekDays,
            'weekRangeStr' => $startOfWeek->format('d M Y').' - '.$endOfWeek->format('d M Y'),
            'scheduleMatrix' => $scheduleMatrix,
            'weeklyStats' => $weeklyStats,
            'aircraftPool' => $aircraftPool,
            'quarterData' => $quarterData,
            'paintingMaterials' => $paintingMaterials,
            'records' => $sampleRecords,
            'componentAreas' => PpoSchedule::componentAreas(),
            'activeStations' => $activeStations,
            'activeStationsMap' => $activeStationsMap,
            'allMasterStations' => $this->showStationManageModal ? PpoStation::orderBy('sort_order')->get() : collect(),
            'meetingRecap' => $meetingRecap,
            'paintingCapacityMatrix' => $paintingCapacityMatrix,
        ])->layout('components.layouts.app', ['title' => 'Paint Peel Off (PPO)']);
    }
}
