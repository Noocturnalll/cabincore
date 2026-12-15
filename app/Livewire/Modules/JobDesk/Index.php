<?php

namespace App\Livewire\Modules\JobDesk;

use App\Models\CbmStation;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\WoLog;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\JobDesk\StationJobAggregator;
use App\Services\JobDesk\StationJobEvidenceService;
use App\Services\Master\MasterSettings;
use App\Support\ScrollPaginator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Index extends Component
{
    use WithFileUploads, WithPagination;

    #[Url(as: 'sta')]
    public string $stationFilter = '';

    #[Url(as: 'div')]
    public string $divisionFilter = '';

    #[Url(as: 'src')]
    public string $sourceFilter = '';

    #[Url(as: 'tab')]
    public string $activeTab = 'active'; // 'active' | 'planned' | 'other' | 'all'

    #[Url(as: 'd')]
    public string $dateFilter = '';

    #[Url(as: 'q')]
    public string $search = '';

    public bool $onlyEmptyStatus = false;

    public int $perPage = 25;

    // Open with Mandatory Reason Modal (WO, DMI, NSRDI)
    public bool $isOpenReasonModalOpen = false;

    #[Locked]
    public string $openReasonSourceKey = '';

    #[Locked]
    public ?int $openReasonLogId = null;

    public string $openReasonItemLabel = '';

    public string $openReasonItemStation = '';

    public string $holdReasonCategory = '';

    public string $holdRemarks = '';

    // Upload Evidence & Auto-Close Modal (WO, DMI, DJA NSRDI, Unplanned NSRDI)
    public bool $isEvidenceModalOpen = false;

    #[Locked]
    public string $evidenceSourceKey = '';

    #[Locked]
    public ?int $evidenceLogId = null;

    #[Locked]
    public string $evidenceSyncTarget = 'local_only';

    public string $evidenceItemLabel = '';

    public string $evidenceItemStation = '';

    public ?string $existingEvidenceUrl = null;

    public $evidencePhoto = null;

    public string $evidenceRemarks = '';

    // Create & Close Unplanned NSRDI with Photo Evidence
    public bool $isUnplannedNsrdiModalOpen = false;

    public string $unplannedStation = '';

    public string $unplannedAcReg = '';

    public string $unplannedDocNo = '';

    public string $unplannedCategory = 'CBM';

    public string $unplannedDescription = '';

    public string $unplannedActionTaken = '';

    public $unplannedPhoto = null;

    public function mount(): void
    {
        $user = auth()->user();
        ModulePermissionService::authorizeView($user, 'jobs');

        $this->stationFilter = strtoupper(trim($this->stationFilter));
        $this->divisionFilter = strtolower(trim($this->divisionFilter));
        if ($this->divisionFilter !== '' && ! array_key_exists($this->divisionFilter, StationJobAggregator::DIVISIONS)) {
            $this->divisionFilter = '';
        }
        if ($this->divisionFilter === '') {
            $this->divisionFilter = $this->defaultDivisionForUser($user);
        }

        $allowedStations = CbmStation::operationalStationsForUser($user);
        if ($allowedStations !== null) {
            if ($this->stationFilter !== '' && ! in_array($this->stationFilter, $allowedStations, true)) {
                $this->stationFilter = $allowedStations[0] ?? '';
            } elseif ($this->stationFilter === '' && count($allowedStations) === 1) {
                $this->stationFilter = $allowedStations[0];
            }
        }

        $initial = app(StationJobAggregator::class)->collect($user, [
            'station' => $this->stationFilter,
            'division' => $this->divisionFilter,
            'source' => $this->sourceFilter,
            'tab' => $this->activeTab,
            'date' => $this->dateFilter,
        ]);
        $pendingCount = (int) ($initial['summary']['pending_status'] ?? 0);
        if ($pendingCount > 0) {
            $this->dispatch('notify', [
                'icon' => 'warning',
                'message' => "Terdapat {$pendingCount} job WO/DMI/NSRDI yang statusnya masih kosong. Harap pilih Closed atau Open beserta reason.",
                'timer' => 6000,
            ]);
        }
    }

    /**
     * @return array<int, string>
     */
    public function openReasonCodes(): array
    {
        return app(MasterSettings::class)->codes('hold_reason', StationJobEvidenceService::REASON_CODES);
    }

    public function toggleOnlyEmptyStatus(): void
    {
        $this->onlyEmptyStatus = ! $this->onlyEmptyStatus;
        $this->resetPage();
    }

    public function updatingStationFilter(): void
    {
        $this->stationFilter = strtoupper(trim($this->stationFilter));
        $this->resetPage();
    }

    public function updatingSourceFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDivisionFilter(): void
    {
        $this->divisionFilter = strtolower(trim($this->divisionFilter));
        $this->resetPage();
    }

    public function updatingDateFilter(): void
    {
        $this->resetPage();
    }

    public function setDateToday(): void
    {
        $this->dateFilter = now()->toDateString();
        $this->resetPage();
    }

    public function clearDateFilter(): void
    {
        $this->dateFilter = '';
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStationFilter(string $value): void
    {
        $this->stationFilter = strtoupper(trim($value));
    }

    public function selectStation(string $stationCode): void
    {
        $this->stationFilter = strtoupper(trim($stationCode));
        $this->resetPage();
    }

    public function setSource(string $sourceKey): void
    {
        $this->sourceFilter = $this->sourceFilter === $sourceKey ? '' : $sourceKey;
        $this->resetPage();
    }

    public function setDivision(string $division): void
    {
        $clean = strtolower(trim($division));
        if ($clean === '' || ! array_key_exists($clean, StationJobAggregator::DIVISIONS)) {
            $this->divisionFilter = '';
        } else {
            $this->divisionFilter = $this->divisionFilter === $clean ? '' : $clean;
        }
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['active', 'planned', 'other', 'all'], true)) {
            $this->activeTab = $tab;
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $user = auth()->user();
        $allowed = CbmStation::operationalStationsForUser($user);

        $this->stationFilter = ($allowed !== null && count($allowed) === 1) ? $allowed[0] : '';
        $this->divisionFilter = $this->defaultDivisionForUser($user);
        $this->sourceFilter = '';
        $this->onlyEmptyStatus = false;
        $this->dateFilter = '';
        $this->search = '';
        $this->activeTab = 'active';
        $this->resetPage();
    }

    public function openEvidenceModal(string $sourceKey, int $logId): void
    {
        $user = auth()->user();
        $service = app(StationJobEvidenceService::class);
        $log = $service->findAuthorizedLog($user, $sourceKey, $logId);

        $this->evidenceSourceKey = strtolower(trim($sourceKey));
        $this->evidenceLogId = $log->id;
        $this->evidencePhoto = null;
        $this->existingEvidenceUrl = StationJobEvidenceService::resolvePhotoUrl($log->evidence_path ?: ($log->photo_evidence_path ?? null));

        if ($log instanceof WoLog) {
            $this->evidenceSyncTarget = 'local_only';
            $this->evidenceItemLabel = trim(($log->wo_number ?: 'WO-'.$log->id).' — '.($log->aircraft_registration ?: '-'));
            $this->evidenceItemStation = strtoupper(trim((string) ($log->plan_station ?: $log->dailyJobAssignment?->station ?: $log->act_station)));
            $this->evidenceRemarks = (string) ($log->remarks_ppc_to_lm ?? '');
        } elseif ($log instanceof DmiLog) {
            $this->evidenceSyncTarget = 'local_only';
            $this->evidenceItemLabel = trim(($log->dmi_number ?: 'DMI-'.$log->id).' — '.($log->aircraft_registration ?: '-'));
            $this->evidenceItemStation = strtoupper(trim((string) ($log->plan_station ?: $log->dailyJobAssignment?->station ?: $log->act_station)));
            $this->evidenceRemarks = (string) ($log->remarks ?? '');
        } elseif ($log instanceof NsrdiLog) {
            $this->evidenceSyncTarget = ! empty($log->dja_id) ? 'dja_nsrdi' : 'unplanned_nsrdi';
            $this->evidenceItemLabel = trim(($log->nsrdi_number ?: 'NSRDI-'.$log->id).' — '.($log->aircraft_registration ?: '-'));
            $this->evidenceItemStation = strtoupper(trim((string) ($log->plan_station ?: $log->dailyJobAssignment?->station ?: $log->act_station)));
            $this->evidenceRemarks = (string) ($log->action_taken ?: $log->remarks ?: '');
        }

        $this->resetValidation();
        $this->isEvidenceModalOpen = true;
    }

    public function closeEvidenceModal(): void
    {
        $this->isEvidenceModalOpen = false;
        $this->evidenceSourceKey = '';
        $this->evidenceLogId = null;
        $this->evidenceSyncTarget = 'local_only';
        $this->evidenceItemLabel = '';
        $this->evidenceItemStation = '';
        $this->existingEvidenceUrl = null;
        $this->evidencePhoto = null;
        $this->evidenceRemarks = '';
        $this->resetValidation();
    }

    public function submitEvidenceClose(): void
    {
        $this->validate([
            'evidencePhoto' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'evidenceRemarks' => ['nullable', 'string', 'max:1000'],
        ], [
            'evidencePhoto.required' => 'Foto evidence wajib diunggah sebelum menutup job.',
            'evidencePhoto.image' => 'File evidence harus berupa gambar (JPG, PNG, WEBP).',
            'evidencePhoto.max' => 'Ukuran foto evidence maksimal 10 MB.',
        ]);

        $user = auth()->user();
        $result = app(StationJobEvidenceService::class)->closeWithEvidence(
            $user,
            $this->evidenceSourceKey,
            (int) $this->evidenceLogId,
            $this->evidencePhoto,
            $this->evidenceRemarks
        );

        $syncMessage = match ($result['sync_target']) {
            'dja_nsrdi' => 'Status Closed & disinkronkan ke DJA NSRDI.',
            'unplanned_nsrdi' => 'Status Closed & dikirim ke Unplanned NSRDI (DJA R01 tidak berubah).',
            default => 'Status Closed di CBM (tidak mengubah DJA).',
        };

        $label = $this->evidenceItemLabel ?: 'Job';
        app(DashboardSummarySyncService::class)->invalidateAll();
        $this->closeEvidenceModal();
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "{$label}: Evidence tersimpan. {$syncMessage}",
        ]);
    }

    public function openUnplannedNsrdiModal(): void
    {
        $user = auth()->user();
        RbacTierService::authorizeWrite($user);
        $canCreate = $user && (
            ModulePermissionService::canManage($user, 'jobs')
            || ModulePermissionService::canManage($user, 'nsrdi')
            || ModulePermissionService::canManage($user, 'painting_nsrdi')
        );
        abort_unless($canCreate, 403);

        $allowedStations = CbmStation::operationalStationsForUser($user);
        $defaultStation = $this->stationFilter !== ''
            ? $this->stationFilter
            : ($allowedStations !== null ? ($allowedStations[0] ?? '') : 'CGK');

        $this->unplannedStation = $defaultStation;
        $this->unplannedAcReg = '';
        $this->unplannedDocNo = '';
        $this->unplannedCategory = (! $user->can('menu.production') && $user->can('menu.painting')) ? 'PAINTING' : 'CBM';
        $this->unplannedDescription = '';
        $this->unplannedActionTaken = '';
        $this->unplannedPhoto = null;
        $this->resetValidation();
        $this->isUnplannedNsrdiModalOpen = true;
    }

    public function closeUnplannedNsrdiModal(): void
    {
        $this->isUnplannedNsrdiModalOpen = false;
        $this->unplannedPhoto = null;
        $this->resetValidation();
    }

    public function saveUnplannedNsrdi(): void
    {
        $this->validate([
            'unplannedStation' => ['required', 'string', 'max:10'],
            'unplannedAcReg' => ['required', 'string', 'max:20'],
            'unplannedDocNo' => ['required', 'string', 'max:60'],
            'unplannedCategory' => ['required', 'in:CBM,PAINTING'],
            'unplannedDescription' => ['required', 'string', 'min:3', 'max:1000'],
            'unplannedActionTaken' => ['nullable', 'string', 'max:1000'],
            'unplannedPhoto' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'unplannedStation.required' => 'Station wajib dipilih.',
            'unplannedAcReg.required' => 'Registrasi pesawat wajib diisi.',
            'unplannedDocNo.required' => 'Nomor NSRDI wajib diisi.',
            'unplannedDescription.required' => 'Deskripsi temuan wajib diisi.',
            'unplannedPhoto.required' => 'Foto evidence wajib diunggah.',
            'unplannedPhoto.image' => 'Foto evidence harus berupa gambar (JPG, PNG, WEBP).',
        ]);

        $user = auth()->user();
        $result = app(StationJobEvidenceService::class)->createAndCloseUnplannedNsrdi($user, [
            'station' => $this->unplannedStation,
            'aircraft_registration' => $this->unplannedAcReg,
            'nsrdi_number' => $this->unplannedDocNo,
            'category' => $this->unplannedCategory,
            'description' => $this->unplannedDescription,
            'action_taken' => $this->unplannedActionTaken,
        ], $this->unplannedPhoto);

        $docNo = $result['log']->nsrdi_number;
        $sta = $result['log']->act_station;

        app(DashboardSummarySyncService::class)->invalidateAll();
        $this->closeUnplannedNsrdiModal();
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Unplanned NSRDI {$docNo} ({$sta}) tersimpan dengan foto evidence, Closed, dan disinkronkan.",
        ]);
    }

    public function openStatusOpenModal(string $sourceKey, int $logId): void
    {
        $user = auth()->user();
        $log = app(StationJobEvidenceService::class)->findAuthorizedLog($user, $sourceKey, $logId);

        $this->openReasonSourceKey = strtolower(trim($sourceKey));
        $this->openReasonLogId = $log->id;
        $this->holdReasonCategory = trim((string) ($log->hold_reason_category ?: ($log->code_open ?? '')));
        $this->holdRemarks = trim((string) ($log->hold_remarks ?: ($log->reason_open ?? '')));

        if ($log instanceof WoLog) {
            $this->openReasonItemLabel = trim(($log->wo_number ?: 'WO-'.$log->id).' — '.($log->aircraft_registration ?: '-'));
            $this->openReasonItemStation = strtoupper(trim((string) ($log->plan_station ?: $log->dailyJobAssignment?->station ?: $log->act_station)));
        } elseif ($log instanceof DmiLog) {
            $this->openReasonItemLabel = trim(($log->dmi_number ?: 'DMI-'.$log->id).' — '.($log->aircraft_registration ?: '-'));
            $this->openReasonItemStation = strtoupper(trim((string) ($log->plan_station ?: $log->dailyJobAssignment?->station ?: $log->act_station)));
        } elseif ($log instanceof NsrdiLog) {
            $this->openReasonItemLabel = trim(($log->nsrdi_number ?: 'NSRDI-'.$log->id).' — '.($log->aircraft_registration ?: '-'));
            $this->openReasonItemStation = strtoupper(trim((string) ($log->plan_station ?: $log->dailyJobAssignment?->station ?: $log->act_station)));
        }

        $this->resetValidation();
        $this->isOpenReasonModalOpen = true;
    }

    public function closeStatusOpenModal(): void
    {
        $this->isOpenReasonModalOpen = false;
        $this->openReasonSourceKey = '';
        $this->openReasonLogId = null;
        $this->openReasonItemLabel = '';
        $this->openReasonItemStation = '';
        $this->holdReasonCategory = '';
        $this->holdRemarks = '';
        $this->resetValidation();
    }

    public function submitOpenReason(): void
    {
        $this->holdRemarks = trim($this->holdRemarks);

        $this->validate([
            'holdReasonCategory' => ['required', Rule::in($this->openReasonCodes())],
            'holdRemarks' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'holdReasonCategory.required' => 'Code reason wajib dipilih jika status Open.',
            'holdReasonCategory.in' => 'Code reason tidak valid.',
            'holdRemarks.required' => 'Reason / keterangan Open wajib diisi.',
            'holdRemarks.min' => 'Reason / keterangan Open minimal 3 karakter.',
        ]);

        $user = auth()->user();
        app(StationJobEvidenceService::class)->markOpenWithReason(
            $user,
            $this->openReasonSourceKey,
            (int) $this->openReasonLogId,
            $this->holdReasonCategory,
            $this->holdRemarks
        );

        $label = $this->openReasonItemLabel ?: 'Job';
        $code = $this->holdReasonCategory;
        app(DashboardSummarySyncService::class)->invalidateAll();
        $this->closeStatusOpenModal();

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "{$label} ditandai Open (Reason: {$code}).",
        ]);
    }

    public function render()
    {
        $user = auth()->user();
        $aggregator = app(StationJobAggregator::class);

        $result = $aggregator->collect($user, [
            'station' => $this->stationFilter,
            'division' => $this->divisionFilter,
            'source' => $this->sourceFilter,
            'tab' => $this->activeTab,
            'date' => $this->dateFilter,
            'search' => $this->search,
            'only_empty_status' => $this->onlyEmptyStatus,
        ]);

        $items = $result['items'];
        $paginated = ScrollPaginator::fromCollection($items, $this->perPage);

        $allowedStations = $result['allowed_stations'];
        $stationOptions = CbmStation::masterStationOptions($this->stationFilter ?: null)
            ->when($allowedStations !== null, fn ($c) => $c->filter(fn ($s) => in_array($s->kode, $allowedStations, true))->values());

        $canWrite = $user
            && ! RbacTierService::isViewOnly($user)
            && ModulePermissionService::canManage($user, 'jobs');
        $canUnplannedNsrdi = $canWrite && (
            ModulePermissionService::canManage($user, 'jobs')
            || ModulePermissionService::canManage($user, 'nsrdi')
            || ModulePermissionService::canManage($user, 'painting_nsrdi')
        );

        return view('livewire.modules.job-desk.index', [
            'jobs' => $paginated,
            'stationCounts' => $result['station_counts'],
            'divisionCounts' => $result['division_counts'],
            'divisions' => StationJobAggregator::DIVISIONS,
            'sourceCounts' => $result['source_counts'],
            'summary' => $result['summary'],
            'allowedStations' => $allowedStations,
            'stationOptions' => $stationOptions,
            'sources' => StationJobAggregator::SOURCES,
            'openReasonCodes' => $this->openReasonCodes(),
            'canWrite' => $canWrite,
            'canUnplannedNsrdi' => $canUnplannedNsrdi,
        ])->layout('components.layouts.app', ['title' => 'Job — Jobdesk STA']);
    }

    private function defaultDivisionForUser(?\App\Models\User $user): string
    {
        if (! $user) {
            return '';
        }

        $canProd = $user->can('menu.production');
        $canCleaning = $user->can('menu.cleaning');
        $canPainting = $user->can('menu.painting');

        if (! $canProd && ! $canPainting && $canCleaning) {
            return 'aiec';
        }
        if (! $canProd && ! $canCleaning && $canPainting) {
            return 'painting';
        }

        return '';
    }
}
