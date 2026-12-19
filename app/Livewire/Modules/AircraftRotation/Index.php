<?php

namespace App\Livewire\Modules\AircraftRotation;

use App\Models\LgtRecord;
use App\Models\Rotation;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use App\Services\FlightTracking\LiveAircraftTrackerService;
use App\Services\Rotation\RotationFlightSearchService;
use App\Services\Rotation\RotationLgtSyncService;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class Index extends Component
{
    /** How many uploads the history list shows before "Muat lebih banyak". */
    public int $limit = 20;

    public ?int $selectedRotationId = null;

    public string $flightSearch = '';

    public string $airlineFilter = '';

    public string $liveRadarQuery = '';

    /** @var array<string, mixed>|null */
    public ?array $liveRadarResult = null;

    /** @var array<string, array<string, mixed>> */
    public array $liveAircraftSnapshots = [];

    public string $radarZone = 'java';

    public bool $radarLionOnly = true;

    /** @var array<string, mixed>|null */
    public ?array $radarZoneData = null;

    public function mount(): void
    {
        $this->selectedRotationId = Rotation::latest()->latest('id')->value('id');
    }

    public function selectRotation(int $id): void
    {
        $this->selectedRotationId = $id;
    }

    public function setAirlineFilter(string $code): void
    {
        $upper = strtoupper(trim($code));
        $this->airlineFilter = $this->airlineFilter === $upper ? '' : $upper;
    }

    public function clearFlightSearch(): void
    {
        $this->flightSearch = '';
        $this->airlineFilter = '';
    }

    public function swapRoute(): void
    {
        $tokens = array_values(array_filter(
            preg_split('/[\s\-\/>→,]+/u', strtoupper(trim($this->flightSearch))) ?: [],
            fn (string $t): bool => $t !== ''
        ));

        if (count($tokens) === 2 && preg_match('/^[A-Z]{3}$/', $tokens[0]) && preg_match('/^[A-Z]{3}$/', $tokens[1])) {
            $this->flightSearch = "{$tokens[1]} {$tokens[0]}";
        }
    }

    public function loadMore(): void
    {
        $this->limit += 20;
    }

    /**
     * Live radar lookup by aircraft registration or flight number.
     * Never writes to rotations or LGT records.
     */
    public function checkLiveRadar(bool $forceRefresh = false): void
    {
        $rotation = $this->selectedRotationId
            ? Rotation::find($this->selectedRotationId)
            : Rotation::latest()->latest('id')->first();

        $tracker = app(LiveAircraftTrackerService::class);
        $result = $tracker->lookup($this->liveRadarQuery, $rotation, $forceRefresh);
        $this->liveRadarResult = $result;

        $regKey = $tracker->normalizeRegistration((string) ($result['registration'] ?? ''));
        if ($regKey !== '' && in_array($result['status'] ?? '', ['airborne', 'on_ground', 'not_found'], true)) {
            $this->storeLiveSnapshot($regKey, $result);
        }

        $this->dispatchRadarMapUpdate();
    }

    /**
     * Live radar lookup for a specific aircraft card/row registration.
     * Never modifies imported rotation schedules or LGT calculations.
     */
    public function checkLiveAircraft(string $registration, bool $forceRefresh = false): void
    {
        $rotation = $this->selectedRotationId
            ? Rotation::find($this->selectedRotationId)
            : Rotation::latest()->latest('id')->first();

        $tracker = app(LiveAircraftTrackerService::class);
        $regKey = $tracker->extractRegistrationToken($registration);
        if ($regKey === '') {
            return;
        }

        $result = $tracker->lookupByRegistration($regKey, $rotation, $forceRefresh);
        $this->storeLiveSnapshot($regKey, $result);
        $this->liveRadarQuery = $regKey;
        $this->liveRadarResult = $result;
        $this->dispatchRadarMapUpdate();
    }

    /**
     * Scan live traffic within a regional radar zone (Jawa, Sumatera, Bali, Kalimantan, Sulawesi, Papua).
     */
    public function loadRadarZone(?string $zone = null, bool $forceRefresh = false): void
    {
        if ($zone !== null && $zone !== '') {
            $this->radarZone = $zone;
        }

        $tracker = app(LiveAircraftTrackerService::class);
        $this->radarZoneData = $tracker->scanZone($this->radarZone, $this->radarLionOnly, $forceRefresh);
        $this->liveRadarResult = null;
        $this->dispatchRadarMapUpdate();
    }

    public function setRadarLionOnly(bool $lionOnly): void
    {
        $this->radarLionOnly = $lionOnly;
        if ($this->radarZoneData !== null) {
            $this->loadRadarZone($this->radarZone, false);
        }
    }

    public function selectRadarAircraft(string $identifier): void
    {
        $clean = trim($identifier);
        if ($clean === '') {
            return;
        }

        $this->liveRadarQuery = $clean;
        $this->checkLiveRadar(false);
    }

    public function clearLiveRadar(): void
    {
        $this->liveRadarQuery = '';
        $this->liveRadarResult = null;
        $this->dispatchRadarMapUpdate();
    }

    private function dispatchRadarMapUpdate(): void
    {
        $active = $this->liveRadarResult ? [
            'lat' => $this->liveRadarResult['lat'] ?? null,
            'lon' => $this->liveRadarResult['lon'] ?? null,
            'heading_deg' => $this->liveRadarResult['heading_deg'] ?? null,
            'status' => $this->liveRadarResult['status'] ?? null,
            'origin_coords' => $this->liveRadarResult['origin_coords'] ?? null,
            'destination_coords' => $this->liveRadarResult['destination_coords'] ?? null,
            'origin' => $this->liveRadarResult['origin'] ?? null,
            'destination' => $this->liveRadarResult['destination'] ?? null,
            'registration' => $this->liveRadarResult['registration'] ?? null,
            'flight_number' => $this->liveRadarResult['flight_number'] ?? null,
        ] : null;

        $zone = $this->radarZoneData ? [
            'center' => $this->radarZoneData['center'] ?? null,
            'aircraft' => $this->radarZoneData['aircraft'] ?? [],
        ] : null;

        $this->dispatch('radar-map-updated', payload: [
            'active' => $active,
            'zone' => $zone,
        ]);
    }

    /**
     * Keep at most 20 ephemeral live ADS-B snapshots in Livewire state.
     *
     * @param  array<string, mixed>  $snapshot
     */
    private function storeLiveSnapshot(string $regKey, array $snapshot): void
    {
        unset($this->liveAircraftSnapshots[$regKey]);
        $this->liveAircraftSnapshots[$regKey] = $snapshot;

        if (count($this->liveAircraftSnapshots) > 20) {
            $this->liveAircraftSnapshots = array_slice($this->liveAircraftSnapshots, -20, 20, true);
        }
    }

    public function syncBatikLgt(): void
    {
        RbacTierService::authorizeWrite();
        ModulePermissionService::authorizeManage(auth()->user(), 'aircraft_rotation');

        $rotation = $this->selectedRotationId
            ? Rotation::find($this->selectedRotationId)
            : Rotation::latest()->latest('id')->first();

        if (! $rotation) {
            $this->dispatch('notify', ['icon' => 'warning', 'message' => 'Pilih atau unggah file rotasi Excel terlebih dahulu.']);

            return;
        }

        $lgtSyncService = app(RotationLgtSyncService::class);
        $res = $lgtSyncService->syncFromRotation($rotation, auth()->id());

        $message = $lgtSyncService->formatSyncSummary($res);

        session()->flash('success', $message);
        $this->dispatch('notify', ['icon' => 'success', 'message' => $message]);
    }

    public function deleteRotation($id)
    {
        RbacTierService::authorizeWrite();
        ModulePermissionService::authorizeManage(auth()->user(), 'aircraft_rotation');

        $rotation = Rotation::findOrFail($id);

        // Storage::delete ignores files that are already gone, so a stale record can still be removed
        Storage::delete(array_filter([$rotation->file_path, $rotation->html_path, $rotation->pdf_path]));
        $rotation->delete();

        if ($this->selectedRotationId === (int) $id) {
            $this->selectedRotationId = Rotation::latest()->latest('id')->value('id');
        }

        session()->flash('success', 'File rotasi "'.$rotation->title.'" berhasil dihapus.');
        $this->dispatch('rotation-deleted', id: (int) $id);
    }

    private function fileSize(?string $path): ?int
    {
        try {
            return $path && Storage::exists($path) ? Storage::size($path) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function render()
    {
        $total = Rotation::count();
        $lgtSyncService = app(RotationLgtSyncService::class);
        $rotations = Rotation::latest()->latest('id')->take($this->limit)->get()
            ->each(function ($r) use ($lgtSyncService): void {
                $r->setAttribute('size_bytes', $this->fileSize($r->file_path));
                $scope = $lgtSyncService->detectRotationScope($r, false);
                $r->setAttribute('scope', $scope);
                $r->setAttribute('scope_label', $lgtSyncService->scopeLabel($scope));
            });

        $selectedRotation = $this->selectedRotationId
            ? ($rotations->firstWhere('id', $this->selectedRotationId) ?? Rotation::find($this->selectedRotationId))
            : $rotations->first();

        $searchResult = null;
        if ($selectedRotation && (trim($this->flightSearch) !== '' || $this->airlineFilter !== '')) {
            $searchResult = app(RotationFlightSearchService::class)->search(
                $selectedRotation,
                $this->flightSearch,
                $this->airlineFilter
            );
        }

        $batikLgtCandidates = [];
        $batikLgtDate = now()->toDateString();
        $batikLgtStatuses = [];
        $lgtExistingCount = 0;
        $lgtMatchedCount = 0;
        $lgtStaleDraftCount = 0;
        $selectedScope = '';
        $selectedScopeLabel = '';

        if ($selectedRotation) {
            $selectedScope = $lgtSyncService->detectRotationScope($selectedRotation, true);
            $selectedScopeLabel = $lgtSyncService->scopeLabel($selectedScope);
            $selectedRotation->setAttribute('scope', $selectedScope);
            $selectedRotation->setAttribute('scope_label', $selectedScopeLabel);

            $batikLgtDate = $lgtSyncService->resolveOperationDate($selectedRotation);
            $batikLgtCandidates = $lgtSyncService->extractBatikAirLgtCandidates($selectedRotation);
            $batikLgtStatuses = $lgtSyncService->evaluateCandidateStatuses($batikLgtCandidates, $batikLgtDate);

            $alignment = $lgtSyncService->summarizeLgtAlignment($batikLgtCandidates, $batikLgtDate);
            $lgtExistingCount = $alignment['existing_count'];
            $lgtMatchedCount = $alignment['matched_count'];
            $lgtStaleDraftCount = $alignment['stale_draft_count'];
        }

        $tracker = app(LiveAircraftTrackerService::class);

        return view('livewire.modules.aircraft-rotation.index', [
            'rotations' => $rotations,
            'total' => $total,
            'selectedRotation' => $selectedRotation,
            'searchResult' => $searchResult,
            'batikLgtCandidates' => $batikLgtCandidates,
            'batikLgtDate' => $batikLgtDate,
            'batikLgtStatuses' => $batikLgtStatuses,
            'lgtExistingCount' => $lgtExistingCount,
            'lgtMatchedCount' => $lgtMatchedCount,
            'lgtStaleDraftCount' => $lgtStaleDraftCount,
            'selectedScope' => $selectedScope,
            'selectedScopeLabel' => $selectedScopeLabel,
            'radarZones' => $tracker->radarZones(),
            'radarAirports' => $tracker->majorAirports(),
        ])->layout('components.layouts.app', ['title' => 'Aircraft Rotation']);
    }
}
