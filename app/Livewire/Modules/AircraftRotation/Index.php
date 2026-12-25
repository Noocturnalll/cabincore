<?php

namespace App\Livewire\Modules\AircraftRotation;

use App\Models\LgtRecord;
use App\Models\Rotation;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use App\Services\FlightTracking\LiveAircraftTrackerService;
use App\Services\Rotation\RotationFlightSearchService;
use App\Services\Rotation\RotationLgtSyncService;
use Illuminate\Support\Facades\Cache;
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

    public string $radarAirlineFilter = '';

    public string $radarStatusFilter = '';

    public string $radarListSearch = '';

    public string $radarStationFocus = '';

    public bool $radarAutoRefresh = false;

    /** @var array<int, array{lat: float, lon: float, alt: ?int}> */
    public array $liveRadarTrail = [];

    /** @var array<string, mixed>|null */
    public ?array $radarZoneData = null;

    public function mount(): void
    {
        $this->selectedRotationId = Rotation::latest()->latest('id')->value('id');
    }

    public function selectRotation(int $id): void
    {
        $this->selectedRotationId = $id;
        $this->liveRadarResult = null;
        $this->liveAircraftSnapshots = [];
        $this->liveRadarTrail = [];
        $this->dispatchRadarMapUpdate();
    }

    public function onRotationUploaded(int $rotationId, string $message = ''): void
    {
        $this->selectedRotationId = $rotationId;
        $this->flightSearch = '';
        $this->airlineFilter = '';
        $this->liveRadarResult = null;
        $this->liveAircraftSnapshots = [];
        $this->liveRadarTrail = [];
        $this->dispatchRadarMapUpdate();

        if ($message !== '') {
            session()->flash('message', $message);
            $this->dispatch('notify', ['icon' => 'success', 'message' => $message, 'timer' => 6000]);
        }
    }

    public function syncSearchFromRadar(string $query): void
    {
        $clean = trim($query);
        if ($clean === '') {
            return;
        }

        $this->flightSearch = $clean;
        $this->airlineFilter = '';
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

        $previousKey = strtoupper(trim((string) ($this->liveRadarResult['registration'] ?? $this->liveRadarResult['callsign'] ?? '')));

        $tracker = app(LiveAircraftTrackerService::class);
        $result = $tracker->lookup($this->liveRadarQuery, $rotation, $forceRefresh);
        $this->liveRadarResult = $result;

        $newKey = strtoupper(trim((string) ($result['registration'] ?? $result['callsign'] ?? '')));
        $this->updateLiveRadarTrail($result, $previousKey !== '' && $previousKey === $newKey);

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

        $previousKey = strtoupper(trim((string) ($this->liveRadarResult['registration'] ?? '')));
        $result = $tracker->lookupByRegistration($regKey, $rotation, $forceRefresh);
        $this->storeLiveSnapshot($regKey, $result);
        $this->liveRadarQuery = $regKey;
        $this->liveRadarResult = $result;
        $this->updateLiveRadarTrail($result, $previousKey !== '' && $previousKey === $regKey);
        $this->dispatchRadarMapUpdate();
    }

    /**
     * Scan live traffic within a regional radar zone (or All Indonesia).
     */
    public function loadRadarZone(?string $zone = null, bool $forceRefresh = false): void
    {
        if ($zone !== null && $zone !== '') {
            $this->radarZone = $zone;
        }

        $tracker = app(LiveAircraftTrackerService::class);
        $this->radarZoneData = $tracker->scanZone($this->radarZone, $this->radarLionOnly, $forceRefresh);
        $this->liveRadarResult = null;
        $this->liveRadarTrail = [];
        $this->dispatchRadarMapUpdate();
    }

    public function setRadarLionOnly(bool $lionOnly): void
    {
        $this->radarLionOnly = $lionOnly;
        if ($lionOnly && ! in_array($this->radarAirlineFilter, ['', 'JT', 'ID', 'IU', 'IW', 'OD', 'SL'], true)) {
            $this->radarAirlineFilter = '';
        }
        if ($this->radarZoneData !== null) {
            $this->loadRadarZone($this->radarZone, false);
        }
    }

    public function setRadarAirlineFilter(string $code): void
    {
        $upper = strtoupper(trim($code));
        $this->radarAirlineFilter = $this->radarAirlineFilter === $upper ? '' : $upper;
        $this->dispatchRadarMapUpdate();
    }

    public function setRadarStatusFilter(string $status): void
    {
        $clean = strtolower(trim($status));
        if (! in_array($clean, ['', 'airborne', 'on_ground'], true)) {
            $clean = '';
        }
        $this->radarStatusFilter = $this->radarStatusFilter === $clean ? '' : $clean;
        $this->dispatchRadarMapUpdate();
    }

    public function updatedRadarListSearch(): void
    {
        $this->dispatchRadarMapUpdate();
    }

    public function focusRadarAirport(string $iata): void
    {
        $code = strtoupper(trim($iata));
        if ($code === '') {
            return;
        }

        if ($this->radarStationFocus === $code && $this->liveRadarResult === null) {
            $this->radarStationFocus = '';
            $this->dispatchRadarMapUpdate();

            return;
        }

        $this->radarStationFocus = $code;
        $this->liveRadarResult = null;
        $this->liveRadarTrail = [];

        if ($this->radarZoneData === null) {
            $tracker = app(LiveAircraftTrackerService::class);
            $this->radarZoneData = $tracker->scanZone($this->radarZone, $this->radarLionOnly, false);
        }

        $this->dispatchRadarMapUpdate();
    }

    public function clearRadarStationFocus(): void
    {
        $this->radarStationFocus = '';
        $this->dispatchRadarMapUpdate();
    }

    public function backToRadarZone(): void
    {
        $this->liveRadarResult = null;
        $this->liveRadarTrail = [];
        $this->dispatchRadarMapUpdate();
    }

    public function toggleRadarAutoRefresh(): void
    {
        $this->radarAutoRefresh = ! $this->radarAutoRefresh;
    }

    public function refreshActiveRadar(): void
    {
        if ($this->liveRadarResult !== null && trim($this->liveRadarQuery) !== '') {
            $this->checkLiveRadar(true);

            return;
        }

        if ($this->radarZoneData !== null) {
            $tracker = app(LiveAircraftTrackerService::class);
            $this->radarZoneData = $tracker->scanZone($this->radarZone, $this->radarLionOnly, true);
            $this->dispatchRadarMapUpdate();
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
        $this->liveRadarTrail = [];
        $this->radarStationFocus = '';
        $this->radarAirlineFilter = '';
        $this->radarStatusFilter = '';
        $this->radarListSearch = '';
        $this->radarAutoRefresh = false;
        $this->dispatchRadarMapUpdate();
    }

    /**
     * Filter zone radar aircraft according to airline, status, station focus, and quick search.
     *
     * @return array<int, array<string, mixed>>
     */
    private function filteredZoneAircraft(): array
    {
        $list = $this->radarZoneData['aircraft'] ?? [];
        if (! is_array($list) || $list === []) {
            return [];
        }

        $airline = strtoupper(trim($this->radarAirlineFilter));
        $status = strtolower(trim($this->radarStatusFilter));
        $station = strtoupper(trim($this->radarStationFocus));
        $needle = mb_strtolower(trim($this->radarListSearch));

        return array_values(array_filter($list, static function (array $ac) use ($airline, $status, $station, $needle): bool {
            if ($airline !== '' && strtoupper((string) ($ac['airline_code'] ?? '')) !== $airline) {
                return false;
            }
            if ($status !== '' && strtolower((string) ($ac['status'] ?? '')) !== $status) {
                return false;
            }
            if ($station !== '') {
                $nearestCode = strtoupper((string) ($ac['nearest_code'] ?? ''));
                $nearestKm = $ac['nearest_km'] ?? null;
                if ($nearestCode !== $station || ($nearestKm !== null && (float) $nearestKm > 180.0)) {
                    return false;
                }
            }
            if ($needle !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    (string) ($ac['registration'] ?? ''),
                    (string) ($ac['flight_number'] ?? ''),
                    (string) ($ac['callsign'] ?? ''),
                    (string) ($ac['aircraft_type'] ?? ''),
                    (string) ($ac['airline_name'] ?? ''),
                    (string) ($ac['nearest_code'] ?? ''),
                ]));
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function updateLiveRadarTrail(array $result, bool $sameAircraft): void
    {
        if (! $sameAircraft) {
            $this->liveRadarTrail = [];
        }

        $lat = $result['lat'] ?? null;
        $lon = $result['lon'] ?? null;
        if (! is_numeric($lat) || ! is_numeric($lon)) {
            return;
        }

        $point = [
            'lat' => round((float) $lat, 4),
            'lon' => round((float) $lon, 4),
            'alt' => isset($result['altitude_ft']) && is_numeric($result['altitude_ft']) ? (int) $result['altitude_ft'] : null,
        ];

        $last = $this->liveRadarTrail !== [] ? $this->liveRadarTrail[count($this->liveRadarTrail) - 1] : null;
        if ($last === null || abs($last['lat'] - $point['lat']) > 0.0005 || abs($last['lon'] - $point['lon']) > 0.0005) {
            $this->liveRadarTrail[] = $point;
            if (count($this->liveRadarTrail) > 40) {
                $this->liveRadarTrail = array_slice($this->liveRadarTrail, -40);
            }
        }
    }

    private function dispatchRadarMapUpdate(): void
    {
        $active = $this->liveRadarResult ? [
            'lat' => $this->liveRadarResult['lat'] ?? null,
            'lon' => $this->liveRadarResult['lon'] ?? null,
            'heading_deg' => $this->liveRadarResult['heading_deg'] ?? null,
            'status' => $this->liveRadarResult['status'] ?? null,
            'altitude_band' => $this->liveRadarResult['altitude_band'] ?? null,
            'altitude_ft' => $this->liveRadarResult['altitude_ft'] ?? null,
            'flight_level' => $this->liveRadarResult['flight_level'] ?? null,
            'ground_speed_kt' => $this->liveRadarResult['ground_speed_kt'] ?? null,
            'vertical_rate_fpm' => $this->liveRadarResult['vertical_rate_fpm'] ?? null,
            'aircraft_type' => $this->liveRadarResult['aircraft_type'] ?? null,
            'airline_code' => $this->liveRadarResult['airline_code'] ?? null,
            'origin_coords' => $this->liveRadarResult['origin_coords'] ?? null,
            'destination_coords' => $this->liveRadarResult['destination_coords'] ?? null,
            'origin' => $this->liveRadarResult['origin'] ?? null,
            'destination' => $this->liveRadarResult['destination'] ?? null,
            'registration' => $this->liveRadarResult['registration'] ?? null,
            'flight_number' => $this->liveRadarResult['flight_number'] ?? null,
            'nearest_airport' => $this->liveRadarResult['nearest_airport'] ?? null,
        ] : null;

        $zone = $this->radarZoneData ? [
            'center' => $this->radarZoneData['center'] ?? null,
            'aircraft' => $this->filteredZoneAircraft(),
        ] : null;

        $this->dispatch('radar-map-updated', payload: [
            'active' => $active,
            'zone' => $zone,
            'trail' => $this->liveRadarTrail,
            'station_focus' => $this->radarStationFocus,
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
        $this->forgetBatikLgtCache($rotation, $lgtSyncService->resolveOperationDate($rotation));

        $message = $lgtSyncService->formatSyncSummary($res);

        session()->flash('success', $message);
        $this->dispatch('notify', ['icon' => 'success', 'message' => $message]);
    }

    public function deleteRotation($id)
    {
        RbacTierService::authorizeWrite();
        ModulePermissionService::authorizeManage(auth()->user(), 'aircraft_rotation');

        $rotation = Rotation::findOrFail($id);

        $this->forgetBatikLgtCache($rotation, app(RotationLgtSyncService::class)->resolveOperationDate($rotation));

        // Storage::delete ignores files that are already gone, so a stale record can still be removed
        Storage::delete(array_filter([$rotation->file_path, $rotation->html_path, $rotation->pdf_path]));
        $rotation->delete();

        if ($this->selectedRotationId === (int) $id) {
            $this->selectedRotationId = Rotation::latest()->latest('id')->value('id');
        }

        session()->flash('success', 'File rotasi "'.$rotation->title.'" berhasil dihapus.');
        $this->dispatch('rotation-deleted', id: (int) $id);
    }

    private function batikLgtCacheKey(Rotation $rotation, string $workDate): string
    {
        $mtime = 0;
        try {
            if ($rotation->file_path && Storage::exists($rotation->file_path)) {
                $mtime = (int) (@filemtime(Storage::path($rotation->file_path)) ?: 0);
            }
        } catch (\Throwable) {
            $mtime = 0;
        }

        return "rotation_batik_lgt_cands_v1_{$rotation->id}_{$mtime}_{$workDate}";
    }

    private function forgetBatikLgtCache(Rotation $rotation, string $workDate): void
    {
        Cache::forget($this->batikLgtCacheKey($rotation, $workDate));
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
            $lgtCacheKey = $this->batikLgtCacheKey($selectedRotation, $batikLgtDate);
            $batikLgtCandidates = Cache::remember(
                $lgtCacheKey,
                300,
                static fn (): array => $lgtSyncService->extractBatikAirLgtCandidates($selectedRotation)
            );
            $batikLgtStatuses = $lgtSyncService->evaluateCandidateStatuses($batikLgtCandidates, $batikLgtDate);

            $alignment = $lgtSyncService->summarizeLgtAlignment($batikLgtCandidates, $batikLgtDate);
            $lgtExistingCount = $alignment['existing_count'];
            $lgtMatchedCount = $alignment['matched_count'];
            $lgtStaleDraftCount = $alignment['stale_draft_count'];
        }

        $tracker = app(LiveAircraftTrackerService::class);
        $rawZoneAircraft = $this->radarZoneData['aircraft'] ?? [];
        $filteredRadarAircraft = $this->filteredZoneAircraft();
        $byAirline = [];
        foreach (is_array($rawZoneAircraft) ? $rawZoneAircraft : [] as $ac) {
            $acCode = strtoupper(trim((string) ($ac['airline_code'] ?? '')));
            if ($acCode !== '') {
                $byAirline[$acCode] = ($byAirline[$acCode] ?? 0) + 1;
            }
        }
        arsort($byAirline);

        $radarSummary = [
            'total' => is_array($rawZoneAircraft) ? count($rawZoneAircraft) : 0,
            'shown' => count($filteredRadarAircraft),
            'airborne' => count(array_filter($filteredRadarAircraft, static fn (array $a): bool => ($a['status'] ?? '') === 'airborne')),
            'on_ground' => count(array_filter($filteredRadarAircraft, static fn (array $a): bool => ($a['status'] ?? '') === 'on_ground')),
            'by_airline' => $byAirline,
        ];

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
            'filteredRadarAircraft' => $filteredRadarAircraft,
            'radarSummary' => $radarSummary,
        ])->layout('components.layouts.app', ['title' => 'Aircraft Rotation']);
    }
}
