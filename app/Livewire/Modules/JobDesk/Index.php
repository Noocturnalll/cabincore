<?php

namespace App\Livewire\Modules\JobDesk;

use App\Models\CbmStation;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\WoLog;
use App\Services\Auth\RbacTierService;
use App\Services\JobDesk\StationJobAggregator;
use App\Services\JobDesk\StationJobEvidenceService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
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

    #[Url(as: 'src')]
    public string $sourceFilter = '';

    #[Url(as: 'tab')]
    public string $activeTab = 'active'; // 'active' | 'planned' | 'other' | 'all'

    #[Url(as: 'd')]
    public string $dateFilter = '';

    #[Url(as: 'q')]
    public string $search = '';

    public int $perPage = 25;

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
        abort_unless($user && $user->canAny([
            'menu.production',
            'menu.painting',
            'menu.cleaning',
            'lgt.view',
            'menu.ict',
            'kpi.view',
        ]), 403);

        $this->stationFilter = strtoupper(trim($this->stationFilter));

        $allowedStations = CbmStation::operationalStationsForUser($user);
        if ($allowedStations !== null) {
            if ($this->stationFilter !== '' && ! in_array($this->stationFilter, $allowedStations, true)) {
                $this->stationFilter = $allowedStations[0] ?? '';
            } elseif ($this->stationFilter === '' && count($allowedStations) === 1) {
                $this->stationFilter = $allowedStations[0];
            }
        }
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

    public function updatingDateFilter(): void
    {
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
        $this->sourceFilter = '';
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
            $this->evidenceItemStation = strtoupper(trim((string) ($log->act_station ?: $log->plan_station ?: $log->dailyJobAssignment?->station)));
            $this->evidenceRemarks = (string) ($log->remarks_ppc_to_lm ?? '');
        } elseif ($log instanceof DmiLog) {
            $this->evidenceSyncTarget = 'local_only';
            $this->evidenceItemLabel = trim(($log->dmi_number ?: 'DMI-'.$log->id).' — '.($log->aircraft_registration ?: '-'));
            $this->evidenceItemStation = strtoupper(trim((string) ($log->act_station ?: $log->plan_station ?: $log->dailyJobAssignment?->station)));
            $this->evidenceRemarks = (string) ($log->remarks ?? '');
        } elseif ($log instanceof NsrdiLog) {
            $this->evidenceSyncTarget = ! empty($log->dja_id) ? 'dja_nsrdi' : 'unplanned_nsrdi';
            $this->evidenceItemLabel = trim(($log->nsrdi_number ?: 'NSRDI-'.$log->id).' — '.($log->aircraft_registration ?: '-'));
            $this->evidenceItemStation = strtoupper(trim((string) ($log->act_station ?: $log->plan_station ?: $log->dailyJobAssignment?->station)));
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
        abort_unless($user && $user->canAny(['menu.production', 'menu.painting']), 403);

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

        $this->closeUnplannedNsrdiModal();
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Unplanned NSRDI {$docNo} ({$sta}) tersimpan dengan foto evidence, Closed, dan disinkronkan.",
        ]);
    }

    public function render()
    {
        $user = auth()->user();
        $aggregator = app(StationJobAggregator::class);

        $result = $aggregator->collect($user, [
            'station' => $this->stationFilter,
            'source' => $this->sourceFilter,
            'tab' => $this->activeTab,
            'date' => $this->dateFilter,
            'search' => $this->search,
        ]);

        $items = $result['items'];
        $currentPage = max(1, (int) Paginator::resolveCurrentPage('page'));
        $paginated = new LengthAwarePaginator(
            $items->forPage($currentPage, $this->perPage)->values(),
            $items->count(),
            $this->perPage,
            $currentPage,
            [
                'path' => Paginator::resolveCurrentPath(),
                'pageName' => 'page',
            ]
        );

        $allowedStations = $result['allowed_stations'];
        $stationOptions = CbmStation::masterStationOptions($this->stationFilter ?: null)
            ->when($allowedStations !== null, fn ($c) => $c->filter(fn ($s) => in_array($s->kode, $allowedStations, true))->values());

        $canWrite = $user && ! RbacTierService::isViewOnly($user);
        $canUnplannedNsrdi = $canWrite && $user->canAny(['menu.production', 'menu.painting']);

        return view('livewire.modules.job-desk.index', [
            'jobs' => $paginated,
            'stationCounts' => $result['station_counts'],
            'sourceCounts' => $result['source_counts'],
            'summary' => $result['summary'],
            'allowedStations' => $allowedStations,
            'stationOptions' => $stationOptions,
            'sources' => StationJobAggregator::SOURCES,
            'canWrite' => $canWrite,
            'canUnplannedNsrdi' => $canUnplannedNsrdi,
        ])->layout('components.layouts.app', ['title' => 'Modul Job — Jobdesk STA']);
    }
}
