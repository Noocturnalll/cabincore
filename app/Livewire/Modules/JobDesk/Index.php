<?php

namespace App\Livewire\Modules\JobDesk;

use App\Models\CbmStation;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\WoLog;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Ims\PartStockLookupService;
use App\Services\JobDesk\StationJobAggregator;
use App\Services\JobDesk\StationJobEvidenceService;
use App\Services\JobDesk\StationJobModuleSyncService;
use App\Services\Master\MasterSettings;
use App\Support\DocNoNormalizer;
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

    // Unified Module Create / Edit Modal (LGT, ICT Findings, ACSC, Fumigation, AIEC Cleaning, PPO, CML/DBI)
    public bool $isModuleModalOpen = false;

    #[Locked]
    public string $moduleFormSource = '';

    #[Locked]
    public ?int $moduleFormId = null;

    public string $moduleFormFocus = '';

    public string $moduleFormTitle = '';

    public string $modStation = '';

    public string $modDate = '';

    public string $modAcReg = '';

    public string $modDocNo = '';

    public string $modStatus = 'Open';

    public string $modDescription = '';

    public string $modRemarks = '';

    public string $modCategory = '';

    public string $modArea = '';

    public string $modOperator = '';

    // LGT-specific fields
    public string $modLgtStaTime = '';

    public string $modLgtStdTime = '';

    public string $modLgtCbmAction = '';

    public string $modLgtCbmMp = '';

    public string $modLgtCbmStatus = 'OPEN';

    public string $modLgtAiecAction = '';

    public string $modLgtAiecMp = '';

    public string $modLgtAiecStatus = 'OPEN';

    public string $modLgtReason = '';

    // Fumigation / Cleaning / PPO extras
    public string $modChemical = 'Permethrin 10%';

    public string $modDosage = '';

    public string $modPerformedBy = '';

    public string $modShift = 'Night';

    public string $modCleaningType = 'DCI';

    public string $modSeverity = 'MODERATE';

    public function mount(): void
    {
        $user = auth()->user();
        ModulePermissionService::authorizeView($user, 'jobs');

        $this->stationFilter = strtoupper(trim($this->stationFilter));
        $this->divisionFilter = strtolower(trim($this->divisionFilter));
        $this->sourceFilter = strtolower(trim($this->sourceFilter));
        if (
            $this->sourceFilter !== ''
            && ! array_key_exists($this->sourceFilter, StationJobAggregator::SOURCES)
            && ! array_key_exists($this->sourceFilter, StationJobAggregator::SOURCE_GROUPS)
        ) {
            $this->sourceFilter = '';
        }
        $allowedDivisions = StationJobAggregator::allowedDivisionsForUser($user);
        if (count($allowedDivisions) === 1) {
            $this->divisionFilter = $allowedDivisions[0];
        } elseif ($this->divisionFilter !== '' && ! in_array($this->divisionFilter, $allowedDivisions, true)) {
            $this->divisionFilter = '';
        } elseif ($this->divisionFilter === '') {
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
        $allowedDivisions = StationJobAggregator::allowedDivisionsForUser(auth()->user());
        $clean = strtolower(trim($this->divisionFilter));
        if (count($allowedDivisions) === 1) {
            $this->divisionFilter = $allowedDivisions[0];
        } elseif ($clean !== '' && ! in_array($clean, $allowedDivisions, true)) {
            $this->divisionFilter = '';
        } else {
            $this->divisionFilter = $clean;
        }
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
        $clean = strtolower(trim($sourceKey));
        if (
            $clean !== ''
            && ! array_key_exists($clean, StationJobAggregator::SOURCES)
            && ! array_key_exists($clean, StationJobAggregator::SOURCE_GROUPS)
        ) {
            return;
        }

        $this->sourceFilter = $clean;
        $this->resetPage();
    }

    public function setDivision(string $division): void
    {
        $allowedDivisions = StationJobAggregator::allowedDivisionsForUser(auth()->user());
        if (count($allowedDivisions) === 1) {
            $this->divisionFilter = $allowedDivisions[0];
            $this->resetPage();

            return;
        }

        $clean = strtolower(trim($division));
        if ($clean === '' || ! in_array($clean, $allowedDivisions, true)) {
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
        $allowedDivisions = StationJobAggregator::allowedDivisionsForUser($user);

        $this->stationFilter = ($allowed !== null && count($allowed) === 1) ? $allowed[0] : '';
        $this->divisionFilter = count($allowedDivisions) === 1 ? $allowedDivisions[0] : $this->defaultDivisionForUser($user);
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
        $allowedDivisions = StationJobAggregator::allowedDivisionsForUser($user);
        $allowsNsrdiDiv = in_array('cbm', $allowedDivisions, true) || in_array('painting', $allowedDivisions, true);
        $canCreate = $user && $allowsNsrdiDiv && (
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
        $this->unplannedCategory = ! in_array('cbm', $allowedDivisions, true) ? 'PAINTING' : 'CBM';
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
        $user = auth()->user();
        $allowedDivisions = StationJobAggregator::allowedDivisionsForUser($user);
        $allowedCategories = array_values(array_filter([
            in_array('cbm', $allowedDivisions, true) ? 'CBM' : null,
            in_array('painting', $allowedDivisions, true) ? 'PAINTING' : null,
        ]));
        abort_unless($allowedCategories !== [], 403);

        $this->unplannedDocNo = DocNoNormalizer::normalizeOrEmpty($this->unplannedDocNo);

        $this->validate([
            'unplannedStation' => ['required', 'string', 'max:10'],
            'unplannedAcReg' => ['required', 'string', 'max:20'],
            'unplannedDocNo' => ['required', 'string', 'max:60'],
            'unplannedCategory' => ['required', Rule::in($allowedCategories)],
            'unplannedDescription' => ['required', 'string', 'min:3', 'max:1000'],
            'unplannedActionTaken' => ['nullable', 'string', 'max:1000'],
            'unplannedPhoto' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'unplannedStation.required' => 'Station wajib dipilih.',
            'unplannedAcReg.required' => 'Registrasi pesawat wajib diisi.',
            'unplannedDocNo.required' => 'Nomor NSRDI wajib diisi.',
            'unplannedCategory.in' => 'Kategori NSRDI berada di luar divisi Anda.',
            'unplannedDescription.required' => 'Deskripsi temuan wajib diisi.',
            'unplannedPhoto.required' => 'Foto evidence wajib diunggah.',
            'unplannedPhoto.image' => 'Foto evidence harus berupa gambar (JPG, PNG, WEBP).',
        ]);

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

    public function openCreateModuleModal(string $sourceKey): void
    {
        $user = auth()->user();
        $sourceKey = strtolower(trim($sourceKey));
        RbacTierService::authorizeWrite($user);

        $syncService = app(StationJobModuleSyncService::class);
        abort_unless(
            in_array($sourceKey, StationJobModuleSyncService::CREATABLE_SOURCES, true)
            && $syncService->canManageSource($user, $sourceKey),
            403,
            'Anda tidak memiliki izin menambah data untuk modul ini.'
        );

        $this->resetModuleForm();
        $allowedStations = CbmStation::operationalStationsForUser($user);
        $defaultStation = $this->stationFilter !== ''
            ? $this->stationFilter
            : ($allowedStations !== null ? ($allowedStations[0] ?? '') : 'CGK');

        $this->moduleFormSource = $sourceKey;
        $this->moduleFormId = null;
        $this->moduleFormFocus = '';
        $this->modStation = $defaultStation;
        $this->modDate = now()->toDateString();

        match ($sourceKey) {
            'lgt' => $this->initCreateLgtDefaults(),
            'ict' => $this->initCreateIctDefaults(),
            'fumigation' => $this->initCreateFumigationDefaults(),
            'cleaning' => $this->initCreateCleaningDefaults(),
            'ppo' => $this->initCreatePpoDefaults(),
            default => null,
        };

        $this->resetValidation();
        $this->isModuleModalOpen = true;
    }

    public function openEditModuleModal(string $sourceKey, int $recordId, string $focus = ''): void
    {
        $user = auth()->user();
        $sourceKey = strtolower(trim($sourceKey));
        $data = app(StationJobModuleSyncService::class)->findForEdit($user, $sourceKey, $recordId);

        $this->resetModuleForm();
        $this->moduleFormSource = (string) ($data['source'] ?? $sourceKey);
        $this->moduleFormId = (int) $data['id'];
        $this->moduleFormFocus = strtolower(trim($focus));
        $this->modStation = (string) ($data['station'] ?? '');
        $this->modDate = (string) ($data['date'] ?? now()->toDateString());
        $this->modAcReg = (string) ($data['aircraft_registration'] ?? '');
        $this->modDocNo = (string) ($data['doc_no'] ?? '');
        $this->modStatus = (string) ($data['status'] ?? 'Open');
        $this->modDescription = (string) ($data['description'] ?? '');
        $this->modRemarks = (string) ($data['remarks'] ?? '');
        $this->modCategory = (string) ($data['category'] ?? '');
        $this->modArea = (string) ($data['area'] ?? '');
        $this->modOperator = (string) ($data['operator'] ?? '');

        if ($this->moduleFormSource === 'lgt') {
            $this->moduleFormTitle = 'Update LGT — '.$this->modAcReg;
            $this->modLgtStaTime = (string) ($data['sta_time'] ?? '');
            $this->modLgtStdTime = (string) ($data['std_time'] ?? '');
            $this->modLgtCbmAction = (string) ($data['cbm_action'] ?? '');
            $this->modLgtCbmMp = (string) ($data['cbm_mp'] ?? '');
            $this->modLgtCbmStatus = (string) ($data['cbm_status'] ?? 'OPEN');
            $this->modLgtAiecAction = (string) ($data['aiec_action'] ?? '');
            $this->modLgtAiecMp = (string) ($data['aiec_mp'] ?? '');
            $this->modLgtAiecStatus = (string) ($data['aiec_status'] ?? 'OPEN');
            $this->modLgtReason = (string) ($data['reason'] ?? '');
        } elseif ($this->moduleFormSource === 'ict') {
            $this->moduleFormTitle = 'Update ICT Finding — '.($this->modDocNo ?: $this->modAcReg);
        } elseif ($this->moduleFormSource === 'acsc') {
            $this->moduleFormTitle = 'Update AC Surveillance — '.($this->modDocNo ?: $this->modAcReg);
        } elseif ($this->moduleFormSource === 'fumigation') {
            $this->moduleFormTitle = 'Update Fumigasi — '.($this->modDocNo ?: $this->modAcReg);
            $this->modChemical = (string) ($data['chemical_used'] ?? '');
            $this->modDosage = (string) ($data['dosage'] ?? '');
            $this->modPerformedBy = (string) ($data['performed_by'] ?? '');
        } elseif ($this->moduleFormSource === 'cleaning') {
            $this->moduleFormTitle = 'Update AIEC Cleaning — '.$this->modAcReg;
            $this->modShift = (string) ($data['shift'] ?? 'Night');
            $this->modCleaningType = (string) ($data['type'] ?? 'DCI');
        } elseif ($this->moduleFormSource === 'ppo') {
            $this->moduleFormTitle = 'Update PPO Painting — '.$this->modAcReg;
            $this->modSeverity = (string) ($data['severity'] ?? 'MODERATE');
        } else {
            $this->moduleFormTitle = 'Update '.strtoupper($this->moduleFormSource).' — '.($this->modDocNo ?: $this->modAcReg);
        }

        $this->resetValidation();
        $this->isModuleModalOpen = true;
    }

    public function closeModuleModal(): void
    {
        $this->isModuleModalOpen = false;
        $this->resetModuleForm();
        $this->resetValidation();
    }

    public function saveModuleRecord(): void
    {
        $user = auth()->user();
        $syncService = app(StationJobModuleSyncService::class);
        $source = $this->moduleFormSource;

        $this->modStation = strtoupper(trim($this->modStation));
        $this->modAcReg = strtoupper(trim($this->modAcReg));
        $this->modDocNo = strtoupper(trim($this->modDocNo));

        $moduleLabel = match ($source) {
            'lgt' => $this->saveModuleLgt($user, $syncService),
            'ict' => $this->saveModuleIct($user, $syncService),
            'acsc' => $this->saveModuleAcsc($user, $syncService),
            'fumigation' => $this->saveModuleFumigation($user, $syncService),
            'cleaning' => $this->saveModuleCleaning($user, $syncService),
            'ppo' => $this->saveModulePpo($user, $syncService),
            'cml', 'dbi' => $this->saveModuleCml($user, $syncService),
            default => abort(404, 'Sumber modul tidak didukung.'),
        };

        $regLabel = $this->modAcReg !== '' ? ' '.$this->modAcReg : '';
        app(DashboardSummarySyncService::class)->invalidateAll();
        $this->closeModuleModal();
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Data {$moduleLabel}{$regLabel} tersimpan & langsung tersinkron ke Modul {$moduleLabel}.",
        ]);
    }

    private function saveModuleLgt(\App\Models\User $user, StationJobModuleSyncService $syncService): string
    {
        $allowedDivisions = StationJobAggregator::allowedDivisionsForUser($user);
        $canCbm = in_array('cbm', $allowedDivisions, true);
        $canAiec = in_array('aiec', $allowedDivisions, true);

        $cbmActionRules = $canCbm && ! $canAiec
            ? ['required', 'string', 'max:250']
            : ($canCbm ? ['nullable', 'string', 'max:250', 'required_without:modLgtAiecAction'] : ['nullable', 'string', 'max:250']);
        $aiecActionRules = $canAiec && ! $canCbm
            ? ['required', 'string', 'max:250']
            : ['nullable', 'string', 'max:250'];

        $reasonRequired = ($canCbm && $this->modLgtCbmStatus === 'CANCEL') || ($canAiec && $this->modLgtAiecStatus === 'CANCEL');

        $this->validate([
            'modDate' => ['required', 'date'],
            'modStation' => ['required', 'string', 'max:10'],
            'modAcReg' => ['required', 'string', 'max:20'],
            'modLgtStaTime' => ['nullable', 'date_format:H:i'],
            'modLgtStdTime' => ['nullable', 'date_format:H:i'],
            'modLgtCbmAction' => $cbmActionRules,
            'modLgtAiecAction' => $aiecActionRules,
            'modLgtCbmMp' => ['nullable', 'string', 'max:250'],
            'modLgtAiecMp' => ['nullable', 'string', 'max:250'],
            'modLgtCbmStatus' => ['required', Rule::in(['OPEN', 'CLOSED', 'CANCEL'])],
            'modLgtAiecStatus' => ['required', Rule::in(['OPEN', 'CLOSED', 'CANCEL'])],
            'modLgtReason' => [$reasonRequired ? 'required' : 'nullable', 'string', 'max:250'],
        ], [
            'modLgtCbmAction.required' => 'Task CBM wajib diisi.',
            'modLgtAiecAction.required' => 'Task AIEC wajib diisi.',
            'modLgtCbmAction.required_without' => 'Isi task CBM atau task AIEC.',
            'modLgtReason.required' => 'Alasan wajib diisi bila ada task LGT yang dibatalkan.',
        ]);

        $syncService->saveLgt($user, $this->moduleFormId, [
            'work_date' => $this->modDate,
            'station' => $this->modStation,
            'aircraft_registration' => $this->modAcReg,
            'sta_time' => $this->modLgtStaTime,
            'std_time' => $this->modLgtStdTime,
            'cbm_action' => $this->modLgtCbmAction,
            'cbm_mp' => $this->modLgtCbmMp,
            'cbm_status' => $this->modLgtCbmStatus,
            'aiec_action' => $this->modLgtAiecAction,
            'aiec_mp' => $this->modLgtAiecMp,
            'aiec_status' => $this->modLgtAiecStatus,
            'reason' => $this->modLgtReason,
        ]);

        return 'LGT';
    }

    private function saveModuleIct(\App\Models\User $user, StationJobModuleSyncService $syncService): string
    {
        $isCreate = $this->moduleFormId === null;
        $rules = [
            'modStation' => ['required', 'string', 'max:20'],
            'modStatus' => ['required', Rule::in(['Open', 'Closed'])],
            'modRemarks' => ['nullable', 'string', 'max:2000'],
            'modDescription' => [$isCreate ? 'required' : 'nullable', 'string', 'max:2000'],
        ];
        if ($isCreate) {
            $rules['modAcReg'] = ['required', 'string', 'min:3', 'max:20'];
            $rules['modDate'] = ['required', 'date'];
            $rules['modCategory'] = ['required', Rule::in(['PI', 'QAA'])];
            $rules['modDocNo'] = ['nullable', 'string', 'max:100'];
            $rules['modArea'] = ['nullable', 'string', 'max:100'];
            $rules['modOperator'] = ['nullable', 'string', 'max:20'];
        }
        $this->validate($rules);

        $syncService->saveIctFinding($user, $this->moduleFormId, [
            'station' => $this->modStation,
            'date' => $this->modDate,
            'aircraft_registration' => $this->modAcReg,
            'no_finding' => $this->modDocNo,
            'category' => $this->modCategory,
            'area_dept' => $this->modArea,
            'operator' => $this->modOperator,
            'defect_description' => $this->modDescription,
            'remarks' => $this->modRemarks,
            'status' => $this->modStatus,
        ]);

        return 'ICT Findings';
    }

    private function saveModuleAcsc(\App\Models\User $user, StationJobModuleSyncService $syncService): string
    {
        abort_if($this->moduleFormId === null, 404);
        $this->validate([
            'modStatus' => ['required', Rule::in(['Open', 'Closed'])],
            'modDescription' => ['nullable', 'string', 'max:2000'],
        ]);

        $syncService->updateAcscDefect($user, $this->moduleFormId, [
            'status' => $this->modStatus,
            'description' => $this->modDescription,
        ]);

        return 'AC Surveillance';
    }

    private function saveModuleFumigation(\App\Models\User $user, StationJobModuleSyncService $syncService): string
    {
        $this->validate([
            'modDocNo' => ['required', 'string', 'max:64'],
            'modAcReg' => ['required', 'string', 'max:32'],
            'modDate' => ['required', 'date'],
            'modStation' => ['required', 'string', 'max:10'],
            'modStatus' => ['required', Rule::in(['Open', 'In Progress', 'Closed'])],
            'modDescription' => ['nullable', 'string', 'max:1000'],
            'modChemical' => ['nullable', 'string', 'max:120'],
            'modDosage' => ['nullable', 'string', 'max:120'],
            'modPerformedBy' => ['nullable', 'string', 'max:120'],
            'modRemarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $syncService->saveFumigation($user, $this->moduleFormId, [
            'wo_number' => $this->modDocNo,
            'aircraft_registration' => $this->modAcReg,
            'date' => $this->modDate,
            'station' => $this->modStation,
            'chemical_used' => $this->modChemical,
            'dosage' => $this->modDosage,
            'performed_by' => $this->modPerformedBy,
            'description' => $this->modDescription,
            'remarks' => $this->modRemarks,
            'status' => $this->modStatus,
        ]);

        return 'Fumigasi';
    }

    private function saveModuleCleaning(\App\Models\User $user, StationJobModuleSyncService $syncService): string
    {
        $this->validate([
            'modAcReg' => ['required', 'string', 'max:32'],
            'modStation' => ['required', 'string', 'max:10'],
            'modDate' => ['required', 'date'],
            'modCleaningType' => ['required', Rule::in(['General', 'DCI', 'DCE', 'Transit', 'LGT'])],
            'modShift' => ['required', Rule::in(['Morning', 'Afternoon', 'Night'])],
            'modStatus' => ['required', Rule::in(['Open', 'Closed'])],
            'modDocNo' => ['nullable', 'string', 'max:100'],
            'modRemarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $syncService->saveCleaning($user, $this->moduleFormId, [
            'aircraft_registration' => $this->modAcReg,
            'station' => $this->modStation,
            'date' => $this->modDate,
            'type' => $this->modCleaningType,
            'shift' => $this->modShift,
            'ref_no' => $this->modDocNo,
            'remarks' => $this->modRemarks,
            'status' => $this->modStatus,
        ]);

        return 'AIEC Cleaning';
    }

    private function saveModulePpo(\App\Models\User $user, StationJobModuleSyncService $syncService): string
    {
        $this->validate([
            'modAcReg' => ['required', 'string', 'max:32'],
            'modStation' => ['required', 'string', 'max:10'],
            'modDate' => ['required', 'date'],
            'modStatus' => ['required', Rule::in(['PLANNED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'])],
            'modDescription' => ['nullable', 'string', 'max:1000'],
            'modArea' => ['nullable', 'string', 'max:120'],
            'modSeverity' => ['nullable', 'string', 'max:50'],
            'modOperator' => ['nullable', 'string', 'max:40'],
            'modRemarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $syncService->savePpo($user, $this->moduleFormId, [
            'ac_reg' => $this->modAcReg,
            'station' => $this->modStation,
            'plan_date' => $this->modDate,
            'operator' => $this->modOperator,
            'component_area' => $this->modArea,
            'severity' => $this->modSeverity,
            'work_scope' => $this->modDescription,
            'notes' => $this->modRemarks,
            'status' => $this->modStatus,
        ]);

        return 'PPO Painting';
    }

    private function saveModuleCml(\App\Models\User $user, StationJobModuleSyncService $syncService): string
    {
        abort_if($this->moduleFormId === null, 404);
        $this->validate([
            'modStatus' => ['required', Rule::in(['Open', 'Closed'])],
            'modDescription' => ['nullable', 'string', 'max:2000'],
            'modRemarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $syncService->updateCml($user, $this->moduleFormId, [
            'status' => $this->modStatus,
            'description' => $this->modDescription,
            'remarks' => $this->modRemarks,
        ]);

        return strtoupper($this->moduleFormSource);
    }

    private function initCreateLgtDefaults(): void
    {
        $this->moduleFormTitle = 'Input LGT Baru';
        $this->modLgtCbmStatus = 'OPEN';
        $this->modLgtAiecStatus = 'OPEN';
    }

    private function initCreateIctDefaults(): void
    {
        $this->moduleFormTitle = 'Input ICT Finding Baru';
        $this->modCategory = 'PI';
        $this->modArea = 'CABIN';
        $this->modOperator = 'JT';
        $this->modStatus = 'Open';
    }

    private function initCreateFumigationDefaults(): void
    {
        $this->moduleFormTitle = 'Input Fumigasi Baru';
        $this->modChemical = 'Permethrin 10%';
        $this->modDescription = 'Disinsection & Fumigasi Cockpit & Cabin Area';
        $this->modStatus = 'Open';
    }

    private function initCreateCleaningDefaults(): void
    {
        $this->moduleFormTitle = 'Input AIEC Cleaning Baru';
        $this->modCleaningType = 'DCI';
        $this->modShift = 'Night';
        $this->modStatus = 'Open';
    }

    private function initCreatePpoDefaults(): void
    {
        $this->moduleFormTitle = 'Input PPO Painting Baru';
        $this->modSeverity = 'MODERATE';
        $this->modStatus = 'PLANNED';
    }

    private function resetModuleForm(): void
    {
        $this->moduleFormSource = '';
        $this->moduleFormId = null;
        $this->moduleFormFocus = '';
        $this->moduleFormTitle = '';
        $this->modStation = '';
        $this->modDate = '';
        $this->modAcReg = '';
        $this->modDocNo = '';
        $this->modStatus = 'Open';
        $this->modDescription = '';
        $this->modRemarks = '';
        $this->modCategory = '';
        $this->modArea = '';
        $this->modOperator = '';
        $this->modLgtStaTime = '';
        $this->modLgtStdTime = '';
        $this->modLgtCbmAction = '';
        $this->modLgtCbmMp = '';
        $this->modLgtCbmStatus = 'OPEN';
        $this->modLgtAiecAction = '';
        $this->modLgtAiecMp = '';
        $this->modLgtAiecStatus = 'OPEN';
        $this->modLgtReason = '';
        $this->modChemical = 'Permethrin 10%';
        $this->modDosage = '';
        $this->modPerformedBy = '';
        $this->modShift = 'Night';
        $this->modCleaningType = 'DCI';
        $this->modSeverity = 'MODERATE';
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
        $pagePartNumbers = collect($paginated->items())
            ->flatMap(static fn (array $job): array => [
                $job['part_number'] ?? null,
                $job['pn_required'] ?? null,
            ]);
        $imsStockMap = app(PartStockLookupService::class)->lookupByPartNumbers($pagePartNumbers);

        $allowedStations = $result['allowed_stations'];
        $stationOptions = CbmStation::masterStationOptions($this->stationFilter ?: null)
            ->when($allowedStations !== null, fn ($c) => $c->filter(fn ($s) => in_array($s->kode, $allowedStations, true))->values());

        $allowedDivisions = $result['allowed_divisions'];
        $canWrite = $user
            && ! RbacTierService::isViewOnly($user)
            && ModulePermissionService::canManage($user, 'jobs');
        $canUnplannedNsrdi = $canWrite
            && (in_array('cbm', $allowedDivisions, true) || in_array('painting', $allowedDivisions, true))
            && (
                ModulePermissionService::canManage($user, 'jobs')
                || ModulePermissionService::canManage($user, 'nsrdi')
                || ModulePermissionService::canManage($user, 'painting_nsrdi')
            );

        $syncService = app(StationJobModuleSyncService::class);
        $canManageModules = [];
        foreach (StationJobModuleSyncService::EDITABLE_SOURCES as $srcKey) {
            $canManageModules[$srcKey] = $syncService->canManageSource($user, $srcKey);
        }

        $findingsCount = (int) (($result['source_counts']['ict'] ?? 0) + ($result['source_counts']['acsc'] ?? 0));

        return view('livewire.modules.job-desk.index', [
            'jobs' => $paginated,
            'imsStockMap' => $imsStockMap,
            'stationCounts' => $result['station_counts'],
            'planStaRecap' => $result['plan_sta_recap'],
            'unassignedPlanSta' => $result['unassigned_plan_sta'],
            'divisionCounts' => $result['division_counts'],
            'divisions' => StationJobAggregator::DIVISIONS,
            'allowedDivisions' => $allowedDivisions,
            'sourceCounts' => $result['source_counts'],
            'availableSources' => $result['available_sources'],
            'findingsCount' => $findingsCount,
            'summary' => $result['summary'],
            'allowedStations' => $allowedStations,
            'stationOptions' => $stationOptions,
            'sources' => StationJobAggregator::SOURCES,
            'openReasonCodes' => $this->openReasonCodes(),
            'canWrite' => $canWrite,
            'canUnplannedNsrdi' => $canUnplannedNsrdi,
            'canManageModules' => $canManageModules,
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
