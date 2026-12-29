<?php

namespace App\Livewire\Aircraft;

use App\Models\AcscAircraftSummary;
use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Models\Aircraft;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Models\DmiLog;
use App\Models\Employee;
use App\Models\IctFinding;
use App\Models\JobCrew;
use App\Models\NsrdiLog;
use App\Models\PpoSchedule;
use App\Models\TransitCheck;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Acsc\AcscDefectStatusResolver;
use App\Services\Acsc\AcscFleetService;
use App\Services\Acsc\AcscInspectionService;
use App\Services\Acsc\AcscRotationStatusService;
use App\Services\Acsc\AcscScoreCalculator;
use App\Services\Audit\AircraftTypeNormalizer;
use App\Services\Crew\CrewWriter;
use App\Services\Ict\IctFindingMatcher;
use App\Services\Inspection\AircraftConditionScoringService;
use App\Services\Master\MasterSettings;
use App\Support\AircraftCountryResolver;
use App\Support\AircraftExteriorSchema;
use App\Support\AircraftLiverySchema;
use App\Support\AircraftLopaCarpetSchema;
use App\Support\ManHours;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class History extends Component
{
    use WithPagination;

    #[Url(as: 'view')]
    public string $viewMode = 'list'; // 'list' | 'detail'

    #[Url(as: 'reg')]
    public string $selectedReg = '';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'aoc')]
    public string $filterAoc = '';

    #[Url(as: 'type')]
    public string $filterType = '';

    #[Url(as: 'region')]
    public string $region = '';

    #[Url(as: 'rot')]
    public string $filterRotationStatus = '';

    public bool $includeForeignInRegion = false;

    #[Url(as: 'days')]
    public int $periodDays = 7; // Default 1 minggu (7 hari) untuk histori closed; item Open selalu tampil

    #[Url(as: 'tab')]
    public string $activeTab = 'all'; // 'all' | 'open' | 'closed' | 'findings' | 'nsrdi_open' | 'cml_open'

    #[Url(as: 'mod')]
    public string $detailModule = ''; // '' | 'FINDING' | 'CML' | 'WO' | 'DMI' | 'NSRDI' | 'DBI' | 'PPO' | 'CLEANING' | 'TRANSIT' | 'SURVEILLANCE'

    #[Url(as: 'sta')]
    public string $detailStation = ''; // '' | 'CGK' | 'SUB' | ...

    #[Url(as: 'zone')]
    public string $detailZone = ''; // '' | 'zone_a' | 'zone_b' | 'zone_c' | 'fwd_lav' | 'aft_lav' | 'fwd_galley' | 'aft_galley' | 'cockpit'

    #[Url(as: 'seat')]
    public string $detailSeat = ''; // '' | '08F' | '12A' | ...

    #[Url(as: 'ext_group')]
    public string $detailExteriorGroup = ''; // '' | 'landing_gear' | 'fuselage' | 'empennage' | 'wings' | 'powerplant'

    #[Url(as: 'ext_area')]
    public string $detailExteriorArea = ''; // '' | 'radome' | 'belly' | 'upper_wing' | 'cowling' | ...

    public string $cabinViewMode = 'all'; // 'all' (Blueprint + Table) | 'blueprint' | 'table'

    #[Url(as: 'layout')]
    public string $layoutOverride = '';

    public string $detailSearch = '';

    // Modal Inspect Job Detail State
    public bool $showDetailModal = false;

    public ?array $activeJob = null;

    // Photo Preview Lightbox State
    public ?string $previewPhotoUrl = null;

    public ?string $previewPhotoLabel = null;

    protected array $renderedTimeline = [];

    protected ?Collection $cachedTimelineRecords = null;

    protected ?string $cachedTimelineKey = null;

    private const CLOSED_STATUSES = [
        'CLOSED',
        'CLOSE',
        'DONE',
        'COMPLETED',
        'COMPLETE',
        'SELESAI',
        'PASS',
        'PASSED',
        'SERVICEABLE',
        'RESOLVED',
        'OK',
        'FINISHED',
        'CLEARED',
    ];

    public function mount(?string $reg = null): void
    {
        if ($this->region === '') {
            $this->region = AircraftCountryResolver::resolveRegionForUser(auth()->user());
        } else {
            $this->region = strtoupper(trim($this->region));
        }

        if ($reg) {
            $this->selectedReg = strtoupper(trim($reg));
            $this->viewMode = 'detail';
        } elseif ($this->selectedReg !== '') {
            $this->selectedReg = strtoupper(trim($this->selectedReg));
            $this->viewMode = 'detail';
        }
    }

    public function setRegion(string $code): void
    {
        $this->region = strtoupper(trim($code)) ?: 'ALL';
        $this->filterAoc = '';
        $this->filterType = '';
        $this->includeForeignInRegion = false;
        $this->resetPage();
    }

    public function toggleForeignInRegion(): void
    {
        $this->includeForeignInRegion = ! $this->includeForeignInRegion;
        $this->resetPage();
    }

    public function updatingFilterRotationStatus(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterAoc(): void
    {
        $this->resetPage();
    }

    public function updatedFilterAoc(): void
    {
        if ($this->filterType === '') {
            return;
        }

        $allowed = $this->resolveAvailableTypesForOperator($this->filterAoc);
        if (! $allowed->contains($this->filterType)) {
            $this->filterType = '';
        }
    }

    public function updatingFilterType(): void
    {
        $this->resetPage();
    }

    /**
     * Classify raw aircraft type strings into clean, normalized fleet-variant labels.
     */
    private function canonicalAircraftType(
        ?string $tipe,
        ?string $typeRaw = null,
        ?string $fleet = null,
        ?string $variant = null
    ): string {
        $raw = trim((string) ($tipe ?: $typeRaw ?: ''));
        $norm = (new AircraftTypeNormalizer)->normalize($raw);
        $resolvedFleet = strtoupper(trim((string) ($norm['fleet'] ?? $fleet ?? '')));
        $resolvedVariant = $norm['variant'] ?? $variant;

        if ($resolvedFleet === 'B737') {
            if ($resolvedVariant === '800') {
                return 'B737-800';
            }
            if ($resolvedVariant === '900ER') {
                return 'B737-900ER';
            }
            if (is_string($resolvedVariant) && str_starts_with($resolvedVariant, 'MAX')) {
                return 'B737 '.$resolvedVariant;
            }

            return 'B737';
        }

        if ($resolvedFleet === 'A320') {
            return $resolvedVariant === 'NEO' ? 'A320 NEO' : 'A320';
        }

        if (in_array($resolvedFleet, ['A330', 'ATR72'], true)) {
            return $resolvedFleet;
        }

        if ($resolvedFleet !== '') {
            return $resolvedFleet;
        }

        return strtoupper($raw);
    }

    /**
     * @return Collection<int, string>
     */
    private function resolveAvailableTypesForOperator(string $operator = ''): Collection
    {
        if (! Schema::hasTable('aircrafts')) {
            return collect();
        }

        return Aircraft::query()
            ->when($operator !== '', fn (Builder $q) => $q->where('maskapai', $operator))
            ->get(['tipe', 'type_raw', 'fleet', 'variant'])
            ->map(fn (Aircraft $ac): string => $this->canonicalAircraftType($ac->tipe, $ac->type_raw, $ac->fleet, $ac->variant))
            ->filter(static fn (string $label): bool => $label !== '' && $label !== 'GENERAL')
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    public function inspectAircraft(string $reg): void
    {
        $this->selectedReg = strtoupper(trim($reg));
        $this->viewMode = 'detail';
        $this->activeTab = 'all';
        $this->detailModule = '';
        $this->detailStation = '';
        $this->detailZone = '';
        $this->detailSeat = '';
        $this->detailExteriorGroup = '';
        $this->detailExteriorArea = '';
        $this->cabinViewMode = 'all';
        $this->detailSearch = '';
        $this->showDetailModal = false;
        $this->activeJob = null;
        $this->previewPhotoUrl = null;
        $this->layoutOverride = '';
        $this->cachedTimelineRecords = null;
        $this->cachedTimelineKey = null;
    }

    public function selectAircraft(string $reg): void
    {
        $this->inspectAircraft($reg);
    }

    public function backToList(): void
    {
        $this->viewMode = 'list';
        $this->detailModule = '';
        $this->detailStation = '';
        $this->detailZone = '';
        $this->detailSeat = '';
        $this->detailExteriorGroup = '';
        $this->detailExteriorArea = '';
        $this->cabinViewMode = 'all';
        $this->detailSearch = '';
        $this->showDetailModal = false;
        $this->activeJob = null;
        $this->previewPhotoUrl = null;
        $this->layoutOverride = '';
        $this->cachedTimelineRecords = null;
        $this->cachedTimelineKey = null;
    }

    public function setDetailTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['all', 'open', 'closed', 'findings', 'nsrdi_open', 'cml_open'], true) ? $tab : 'all';
    }

    public function selectStation(string $sta): void
    {
        $staUpper = strtoupper(trim($sta));
        $this->detailStation = ($this->detailStation === $staUpper) ? '' : $staUpper;
    }

    public function selectCabinZone(string $zone): void
    {
        $this->detailZone = ($this->detailZone === $zone) ? '' : $zone;
        $this->detailSeat = '';
        $this->detailExteriorGroup = '';
        $this->detailExteriorArea = '';
        if ($this->detailZone !== '' && $this->activeTab !== 'all') {
            $this->activeTab = 'all';
        }
    }

    public function selectCabinSeat(string $seat): void
    {
        $sUpper = strtoupper(trim($seat));
        $this->detailSeat = ($this->detailSeat === $sUpper) ? '' : $sUpper;
        $this->detailZone = '';
        $this->detailExteriorGroup = '';
        $this->detailExteriorArea = '';
        if ($this->detailSeat !== '' && $this->activeTab !== 'all') {
            $this->activeTab = 'all';
        }
    }

    public function resetCabinLocation(): void
    {
        $this->detailZone = '';
        $this->detailSeat = '';
    }

    public function setLayoutOverride(string $override): void
    {
        if ($this->selectedReg !== '' && $this->resolveDatabaseAircraftType($this->selectedReg) !== '') {
            $this->layoutOverride = '';

            return;
        }

        $this->layoutOverride = in_array($override, ['B738', 'B739', 'A320', 'A330', 'ATR72', 'GA'], true) ? $override : '';
        $this->detailZone = '';
        $this->detailSeat = '';
    }

    /**
     * Resolve authoritative aircraft type stored in database (aircrafts or ACSC summary) for a tail number.
     */
    protected function resolveDatabaseAircraftType(string $reg): string
    {
        $normalized = strtoupper(trim($reg));
        if ($normalized === '') {
            return '';
        }

        $aircraft = Schema::hasTable('aircrafts')
            ? $this->whereRegMatches(Aircraft::query(), 'registration', $normalized)->first()
            : null;

        $dbType = trim((string) ($aircraft?->tipe ?: ($aircraft?->type_raw ?: '')));
        if ($dbType !== '' && $dbType !== '-') {
            return $dbType;
        }

        $acsc = Schema::hasTable('acsc_aircraft_summaries')
            ? $this->whereRegMatches(AcscAircraftSummary::query(), 'ac_reg', $normalized)->first()
            : null;

        $acscType = trim((string) ($acsc?->type ?: ''));

        return $acscType !== '-' ? $acscType : '';
    }

    public function setCabinViewMode(string $mode): void
    {
        $this->cabinViewMode = in_array($mode, ['all', 'blueprint', 'table'], true) ? $mode : 'all';
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->filterAoc = '';
        $this->filterType = '';
        $this->filterRotationStatus = '';
        $this->includeForeignInRegion = false;
        $this->resetPage();
    }

    public function selectExteriorGroup(string $group): void
    {
        $g = trim($group);
        $this->detailExteriorGroup = ($this->detailExteriorGroup === $g) ? '' : $g;
        $this->detailExteriorArea = '';
        $this->detailZone = '';
        $this->detailSeat = '';
        if ($this->detailExteriorGroup !== '' && $this->activeTab !== 'all') {
            $this->activeTab = 'all';
        }
    }

    public function selectExteriorArea(string $area): void
    {
        $a = trim($area);
        $this->detailExteriorArea = ($this->detailExteriorArea === $a) ? '' : $a;
        $this->detailExteriorGroup = '';
        $this->detailZone = '';
        $this->detailSeat = '';
        if ($this->detailExteriorArea !== '' && $this->activeTab !== 'all') {
            $this->activeTab = 'all';
        }
    }

    public function resetExteriorLocation(): void
    {
        $this->detailExteriorGroup = '';
        $this->detailExteriorArea = '';
    }

    public function resetDetailFilters(): void
    {
        $this->detailSearch = '';
        $this->detailModule = '';
        $this->detailStation = '';
        $this->detailZone = '';
        $this->detailSeat = '';
        $this->detailExteriorGroup = '';
        $this->detailExteriorArea = '';
    }

    public function openJobDetail(int $index): void
    {
        if (isset($this->renderedTimeline[$index])) {
            $this->activeJob = $this->renderedTimeline[$index];
            $this->showDetailModal = true;

            return;
        }

        if ($this->selectedReg === '') {
            return;
        }

        $reg = strtoupper(trim($this->selectedReg));
        $allowedStations = CbmStation::operationalStationsForUser(auth()->user());
        [$startDate] = $this->resolveDateWindow($reg);
        $allRecords = $this->getAircraftDetailTimelineCached($reg, $startDate, $allowedStations);
        $filtered = $this->filterDetailTimeline($allRecords)->values()->all();
        $this->renderedTimeline = $filtered;

        if (isset($filtered[$index])) {
            $this->activeJob = $filtered[$index];
            $this->showDetailModal = true;
        }
    }

    public function openJobByUid(string $uid): void
    {
        if ($this->selectedReg === '' || $uid === '') {
            return;
        }

        $reg = strtoupper(trim($this->selectedReg));
        $allowedStations = CbmStation::operationalStationsForUser(auth()->user());
        [$startDate] = $this->resolveDateWindow($reg);
        $allRecords = $this->getAircraftDetailTimelineCached($reg, $startDate, $allowedStations);

        $found = $allRecords->firstWhere('uid', $uid);
        if ($found) {
            $this->activeJob = $found;
            $this->showDetailModal = true;
        }
    }

    public function closeJobDetail(): void
    {
        $this->showDetailModal = false;
        $this->activeJob = null;
    }

    public function openPhotoPreview(string $url, string $label): void
    {
        $this->previewPhotoUrl = $url;
        $this->previewPhotoLabel = $label;
    }

    public function closePhotoPreview(): void
    {
        $this->previewPhotoUrl = null;
        $this->previewPhotoLabel = null;
    }

    /**
     * Resolve photo paths or URLs into direct web-accessible links.
     */
    protected function resolvePhotoUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        $trimmed = trim($path);
        if ($trimmed === '' || in_array(strtoupper($trimmed), ['-', 'N/A', 'NONE', 'NULL', 'NIL'], true)) {
            return null;
        }
        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }
        if (str_starts_with($trimmed, '/storage/') || str_starts_with($trimmed, 'storage/')) {
            return asset(ltrim($trimmed, '/'));
        }

        try {
            return Storage::url($trimmed);
        } catch (\Throwable) {
            return asset('storage/'.ltrim($trimmed, '/'));
        }
    }

    /**
     * Normalize any raw status string into 'open' or 'closed' for monitoring tabs.
     */
    protected function classifyState(?string $rawStatus): string
    {
        $upper = strtoupper(trim((string) $rawStatus));
        if ($upper === '' || in_array($upper, self::CLOSED_STATUSES, true)) {
            return 'closed';
        }

        return 'open';
    }

    /**
     * Build lookup maps from master employees table so every NIK/Name resolves cleanly to both Name and ID (NIK).
     *
     * @return array{
     *     byId: array<int, array{name: string, nik: string}>,
     *     byNik: array<string, array{name: string, nik: string}>,
     *     byName: array<string, array{name: string, nik: string}>
     * }
     */
    protected function buildEmployeeIndex(): array
    {
        $index = ['byId' => [], 'byNik' => [], 'byName' => []];

        if (! Schema::hasTable('employees')) {
            return $index;
        }

        $rows = Employee::query()->get(['id', 'nik', 'name']);
        foreach ($rows as $e) {
            $name = trim((string) $e->name);
            $nik = trim((string) $e->nik);
            $entry = ['name' => $name, 'nik' => $nik];

            $index['byId'][(int) $e->id] = $entry;
            if ($nik !== '') {
                $index['byNik'][strtoupper($nik)] = $entry;
            }
            if ($name !== '') {
                $key = strtoupper($name);
                if (! isset($index['byName'][$key])) {
                    $index['byName'][$key] = $entry;
                }
            }
        }

        return $index;
    }

    /**
     * Resolve a single raw reference (NIK, Name, or "Name (NIK)") against the employee catalog.
     *
     * @param  array{byId: array<int, array{name: string, nik: string}>, byNik: array<string, array{name: string, nik: string}>, byName: array<string, array{name: string, nik: string}>}  $empIndex
     * @return array{name: ?string, nik: ?string}|null
     */
    protected function resolveSinglePerson(?string $rawRef, ?int $employeeId, array $empIndex): ?array
    {
        if ($employeeId !== null && isset($empIndex['byId'][$employeeId])) {
            $emp = $empIndex['byId'][$employeeId];

            return [
                'name' => $emp['name'] !== '' ? $emp['name'] : null,
                'nik' => $emp['nik'] !== '' ? $emp['nik'] : null,
            ];
        }

        $clean = trim((string) $rawRef);
        if ($clean === '' || in_array(strtoupper($clean), ['-', 'N/A', 'NA', 'NONE', 'NIL', 'NULL'], true)) {
            return null;
        }

        $upper = strtoupper($clean);

        if (isset($empIndex['byNik'][$upper])) {
            $emp = $empIndex['byNik'][$upper];

            return [
                'name' => $emp['name'] !== '' ? $emp['name'] : null,
                'nik' => $emp['nik'] !== '' ? $emp['nik'] : $clean,
            ];
        }

        if (isset($empIndex['byName'][$upper])) {
            $emp = $empIndex['byName'][$upper];

            return [
                'name' => $emp['name'] !== '' ? $emp['name'] : $clean,
                'nik' => $emp['nik'] !== '' ? $emp['nik'] : null,
            ];
        }

        // Handle combined strings like "250409 - AHMAD FAUZI" or "AHMAD FAUZI (250409)"
        if (preg_match('/\b(\d{5,12})\b/', $clean, $m)) {
            $extractedNik = $m[1];
            if (isset($empIndex['byNik'][$extractedNik])) {
                $emp = $empIndex['byNik'][$extractedNik];

                return [
                    'name' => $emp['name'] !== '' ? $emp['name'] : null,
                    'nik' => $emp['nik'] !== '' ? $emp['nik'] : $extractedNik,
                ];
            }
            $nameOnly = trim((string) preg_replace('/[\(\)\[\]\-\/]*\b'.preg_quote($extractedNik, '/').'\b[\(\)\[\]\-\/]*/', '', $clean));

            return [
                'name' => $nameOnly !== '' ? $nameOnly : null,
                'nik' => $extractedNik,
            ];
        }

        // Pure numeric ID/NIK not yet in master employees
        if (preg_match('/^\d{4,15}$/', $clean)) {
            return ['name' => null, 'nik' => $clean];
        }

        return ['name' => $clean, 'nik' => null];
    }

    /**
     * Batch-load job_crew rows for all jobable types & IDs belonging to the inspected aircraft.
     *
     * @param  array<string, array<int, int>>  $idsByType
     * @param  array{byId: array<int, array{name: string, nik: string}>, byNik: array<string, array{name: string, nik: string}>, byName: array<string, array{name: string, nik: string}>}  $empIndex
     * @return array<string, array<int, array{name: ?string, nik: ?string}>>
     */
    protected function loadJobCrewMap(array $idsByType, array $empIndex): array
    {
        if (! Schema::hasTable('job_crew')) {
            return [];
        }

        $nonEmpty = array_filter($idsByType, fn (array $ids) => $ids !== []);
        if ($nonEmpty === []) {
            return [];
        }

        $rows = JobCrew::query()
            ->where(function ($q) use ($nonEmpty) {
                foreach ($nonEmpty as $type => $ids) {
                    $q->orWhere(function ($sub) use ($type, $ids) {
                        $sub->where('jobable_type', $type)
                            ->whereIn('jobable_id', array_values(array_unique($ids)));
                    });
                }
            })
            ->get(['jobable_type', 'jobable_id', 'employee_ref', 'employee_id']);

        $map = [];
        foreach ($rows as $jc) {
            $key = $jc->jobable_type.':'.$jc->jobable_id;
            $person = $this->resolveSinglePerson($jc->employee_ref, $jc->employee_id ? (int) $jc->employee_id : null, $empIndex);
            if ($person !== null) {
                $map[$key][] = $person;
            }
        }

        return $map;
    }

    /**
     * Merge job_crew records and fallback inline employee refs into a clean, deduplicated list of Nama + ID.
     *
     * @param  array<string, array<int, array{name: ?string, nik: ?string}>>  $crewMap
     * @param  array<int, string|null>  $fallbackRawRefs
     * @param  array{byId: array<int, array{name: string, nik: string}>, byNik: array<string, array{name: string, nik: string}>, byName: array<string, array{name: string, nik: string}>}  $empIndex
     * @return array<int, array{name: ?string, nik: ?string}>
     */
    protected function collectPerformers(?string $jobableType, ?int $jobableId, array $crewMap, array $fallbackRawRefs, array $empIndex): array
    {
        $list = [];
        $seen = [];

        $append = function (?array $person) use (&$list, &$seen): void {
            if ($person === null) {
                return;
            }
            if (($person['name'] === null || $person['name'] === '') && ($person['nik'] === null || $person['nik'] === '')) {
                return;
            }
            $dedupeKey = strtoupper((string) ($person['nik'] ?: '')).'|'.strtoupper((string) ($person['name'] ?: ''));
            if (isset($seen[$dedupeKey])) {
                return;
            }
            $seen[$dedupeKey] = true;
            $list[] = $person;
        };

        if ($jobableType !== null && $jobableId !== null) {
            $key = $jobableType.':'.$jobableId;
            foreach ($crewMap[$key] ?? [] as $p) {
                $append($p);
            }
        }

        foreach ($fallbackRawRefs as $raw) {
            $rawStr = trim((string) $raw);
            if ($rawStr === '') {
                continue;
            }
            $normalized = (string) preg_replace('/\s*[\/|]+\s*/', ', ', $rawStr);
            $parts = CrewWriter::refs($normalized);
            foreach ($parts as $part) {
                $append($this->resolveSinglePerson($part, null, $empIndex));
            }
        }

        return $list;
    }

    /**
     * Build searchable string from resolved performers (both Name and NIK).
     *
     * @param  array<int, array{name: ?string, nik: ?string}>  $performers
     */
    protected function performersSearchText(array $performers): string
    {
        return implode(' ', array_map(
            fn (array $p): string => trim(($p['name'] ?? '').' '.($p['nik'] ?? '')),
            $performers
        ));
    }

    /**
     * Apply case-insensitive, whitespace-tolerant aircraft registration filter.
     *
     * @param  Builder|\Illuminate\Database\Query\Builder  $query
     * @return Builder|\Illuminate\Database\Query\Builder
     */
    protected function whereRegMatches($query, string $column, string $reg)
    {
        return $query->whereRaw("UPPER(TRIM({$column})) = ?", [$reg]);
    }

    /**
     * Resolve effective date cutoff based on $this->periodDays for a specific aircraft.
     *
     * @return array{0: ?Carbon, 1: Carbon}
     */
    protected function resolveDateWindow(string $reg): array
    {
        $end = Carbon::now()->endOfDay();

        if ($this->periodDays <= 0) {
            return [null, $end];
        }

        $candidateStart = $end->copy()->subDays($this->periodDays - 1)->startOfDay();
        $candidateStr = $candidateStart->toDateString();

        $hasRecent = false;
        if (Schema::hasTable('wo_logs')) {
            $hasRecent = $this->whereRegMatches(WoLog::query(), 'aircraft_registration', $reg)
                ->whereDate('date', '>=', $candidateStr)
                ->exists();
        }
        if (! $hasRecent && Schema::hasTable('cml_logs')) {
            $hasRecent = $this->whereRegMatches(CmlLog::query(), 'aircraft_registration', $reg)
                ->whereDate('date', '>=', $candidateStr)
                ->exists();
        }
        if (! $hasRecent && Schema::hasTable('acsc_inspections')) {
            $hasRecent = $this->whereRegMatches(AcscInspection::query(), 'ac_reg', $reg)
                ->whereDate('date', '>=', $candidateStr)
                ->exists();
        }
        if (! $hasRecent && Schema::hasTable('ict_findings')) {
            $hasRecent = $this->whereRegMatches(IctFinding::query(), 'aircraft_registration', $reg)
                ->whereDate('date', '>=', $candidateStr)
                ->exists();
        }

        if (! $hasRecent) {
            $latestDates = [];
            if (Schema::hasTable('wo_logs')) {
                $d = $this->whereRegMatches(WoLog::query(), 'aircraft_registration', $reg)->max('date');
                if ($d) {
                    $latestDates[] = Carbon::parse($d);
                }
            }
            if (Schema::hasTable('cml_logs')) {
                $d = $this->whereRegMatches(CmlLog::query(), 'aircraft_registration', $reg)->max('date');
                if ($d) {
                    $latestDates[] = Carbon::parse($d);
                }
            }
            if (Schema::hasTable('nsrdi_logs')) {
                $dRep = $this->whereRegMatches(NsrdiLog::query(), 'aircraft_registration', $reg)->max('report_date');
                if ($dRep) {
                    $latestDates[] = Carbon::parse($dRep);
                }
                $dPlan = $this->whereRegMatches(NsrdiLog::query(), 'aircraft_registration', $reg)->max('plan_date');
                if ($dPlan) {
                    $latestDates[] = Carbon::parse($dPlan);
                }
            }
            if (Schema::hasTable('dmi_logs')) {
                $d = $this->whereRegMatches(DmiLog::query(), 'aircraft_registration', $reg)->max('date');
                if ($d) {
                    $latestDates[] = Carbon::parse($d);
                }
            }
            if (Schema::hasTable('acsc_inspections')) {
                $d = $this->whereRegMatches(AcscInspection::query(), 'ac_reg', $reg)->max('date');
                if ($d) {
                    $latestDates[] = Carbon::parse($d);
                }
            }
            if (Schema::hasTable('ict_findings')) {
                $d = $this->whereRegMatches(IctFinding::query(), 'aircraft_registration', $reg)->max('date');
                if ($d) {
                    $latestDates[] = Carbon::parse($d);
                }
            }

            // Fallback to cleaning / PPO / transit dates when primary maintenance tables have no rows
            if (empty($latestDates)) {
                if (Schema::hasTable('aircraft_cleanings')) {
                    $d = $this->whereRegMatches(DB::table('aircraft_cleanings'), 'aircraft_registration', $reg)->max('date');
                    if ($d) {
                        $latestDates[] = Carbon::parse($d);
                    }
                }
                if (Schema::hasTable('ppo_schedules')) {
                    $d = $this->whereRegMatches(PpoSchedule::query(), 'ac_reg', $reg)->max('plan_date');
                    if ($d) {
                        $latestDates[] = Carbon::parse($d);
                    }
                }
                if (Schema::hasTable('transit_checks')) {
                    $d = $this->whereRegMatches(TransitCheck::query(), 'reg', $reg)->max('created_at');
                    if ($d) {
                        $latestDates[] = Carbon::parse($d);
                    }
                }
            }

            if (! empty($latestDates)) {
                $maxDate = collect($latestDates)->sortByDesc(fn (Carbon $c) => $c->timestamp)->first();
                $end = $maxDate->copy()->endOfDay();
                $candidateStart = $end->copy()->subDays($this->periodDays - 1)->startOfDay();
            }
        }

        return [$candidateStart, $end];
    }

    /**
     * Request-scoped cache wrapper around buildAircraftDetailTimeline to avoid duplicate queries
     * when openJobDetail() and render() execute in the same Livewire roundtrip.
     *
     * @param  array<int, string>|null  $allowedStations
     */
    protected function getAircraftDetailTimelineCached(string $reg, ?Carbon $startDate, ?array $allowedStations): Collection
    {
        $cacheKey = $reg.'|'.($startDate?->toDateString() ?? 'all').'|'.json_encode($allowedStations);

        if ($this->cachedTimelineRecords !== null && $this->cachedTimelineKey === $cacheKey) {
            return $this->cachedTimelineRecords;
        }

        $storeKey = 'ach_timeline_v4_'.md5($cacheKey);
        if (app()->runningUnitTests()) {
            $rows = $this->buildAircraftDetailTimeline($reg, $startDate, $allowedStations)->all();
        } else {
            $rows = Cache::remember(
                $storeKey,
                60,
                fn (): array => $this->buildAircraftDetailTimeline($reg, $startDate, $allowedStations)->all()
            );
        }

        $this->cachedTimelineRecords = collect(is_array($rows) ? $rows : []);
        $this->cachedTimelineKey = $cacheKey;

        return $this->cachedTimelineRecords;
    }

    /**
     * Load canonical document closure lookup used by AC Surveillance defect status resolution.
     *
     * @return array<string, string>
     */
    protected function getAcscDefectStatusLookup(): array
    {
        if (! Schema::hasTable('nsrdi_logs') || ! Schema::hasTable('nsrdi_overdues') || ! Schema::hasTable('cml_logs')) {
            return [];
        }

        if (app()->runningUnitTests()) {
            return app(AcscDefectStatusResolver::class)->lookup();
        }

        return Cache::remember(
            'ach_acsc_status_lookup_v1',
            60,
            fn (): array => app(AcscDefectStatusResolver::class)->lookup()
        );
    }

    /**
     * Resolve aircraft assessment using AC Surveillance (ACSC) scoring rules without NSRDI overdue penalties.
     *
     * @return array{
     *     has_surveillance: bool,
     *     score: ?float,
     *     grade: string,
     *     grade_letter: string,
     *     status: string,
     *     color: string,
     *     open_findings: int,
     *     total_findings: int,
     *     open_ict: int,
     *     last_acsc_score: ?float,
     *     last_acsc_grade: ?string,
     *     last_date: ?string,
     *     surveyor: string
     * }
     */
    protected function resolveSurveillanceAssessment(string $reg, ?AcscAircraftSummary $acscSummary): array
    {
        $master = app(MasterSettings::class);
        $gradeAThreshold = (float) $master->operationalRule('ACSC_GRADE_A', (float) config('acsc.grades.A', 90));
        $gradeBThreshold = (float) $master->operationalRule('ACSC_GRADE_B', (float) config('acsc.grades.B', 80));
        $gradeCThreshold = (float) $master->operationalRule('ACSC_GRADE_C', (float) config('acsc.grades.C', 60));

        $gradeFromScore = static function (float $score) use ($gradeAThreshold, $gradeBThreshold, $gradeCThreshold): string {
            return match (true) {
                $score >= $gradeAThreshold => 'A',
                $score >= $gradeBThreshold => 'B',
                $score >= $gradeCThreshold => 'C',
                default => 'D',
            };
        };

        $metaForGrade = static function (string $letter): array {
            return match (strtoupper(trim($letter))) {
                'A' => ['grade_letter' => 'A', 'grade' => 'GRADE A', 'status' => 'READY FOR SERVICE', 'color' => '#10b981'],
                'B' => ['grade_letter' => 'B', 'grade' => 'GRADE B', 'status' => 'CONDITIONAL SERVICE', 'color' => '#f59e0b'],
                'C' => ['grade_letter' => 'C', 'grade' => 'GRADE C', 'status' => 'MAINTENANCE REQUIRED', 'color' => '#ef4444'],
                default => ['grade_letter' => 'D', 'grade' => 'GRADE D', 'status' => 'CRITICAL ATTENTION', 'color' => '#991b1b'],
            };
        };

        $latestInspection = Schema::hasTable('acsc_inspections')
            ? $this->whereRegMatches(AcscInspection::with(['items', 'defects']), 'ac_reg', $reg)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->first()
            : null;

        if ($latestInspection !== null) {
            $hasDefects = $latestInspection->defects->isNotEmpty();
            $statusResolver = $hasDefects ? app(AcscDefectStatusResolver::class) : null;
            $lookup = $hasDefects ? $this->getAcscDefectStatusLookup() : [];

            $directDefects = [];
            $knownDocKeys = [];
            $directOpenCount = 0;

            foreach ($latestInspection->defects as $df) {
                $resolvedStatus = $statusResolver
                    ? $statusResolver->resolve($df->no_doc, $df->status, $lookup)
                    : AcscDefectStatusResolver::normalizeStatus($df->status);

                $directDefects[] = [
                    'area' => $df->area,
                    'noDoc' => $df->no_doc,
                    'status' => $resolvedStatus,
                ];

                $docKey = AcscDefectStatusResolver::canonicalDocNo($df->no_doc);
                if ($docKey !== '') {
                    $knownDocKeys[$docKey] = true;
                }

                if ($resolvedStatus === AcscDefect::STATUS_OPEN) {
                    $directOpenCount++;
                }
            }

            $directTotalCount = count($directDefects);
            $ictOpenDefects = [];
            $ictTotalCount = 0;
            $ictOpenCount = 0;

            if (Schema::hasTable('ict_findings')) {
                $ictFindings = app(AcscInspectionService::class)
                    ->getIctFindingsForRegistration($reg)
                    ->filter(function (IctFinding $finding) use ($knownDocKeys): bool {
                        $docKey = AcscDefectStatusResolver::canonicalDocNo($finding->no_doc);

                        return $docKey === '' || ! isset($knownDocKeys[$docKey]);
                    });

                $ictTotalCount = $ictFindings->count();
                foreach ($ictFindings as $finding) {
                    if ($finding->isPhysicallyOpenOnAircraft()) {
                        $ictOpenCount++;
                        $ictOpenDefects[] = [
                            'area' => $finding->resolveAcscArea(),
                            'status' => AcscDefect::STATUS_OPEN,
                        ];
                    }
                }
            }

            if ($latestInspection->items->isNotEmpty()) {
                $itemsPayload = $latestInspection->items->map(fn ($item): array => [
                    'area' => (string) $item->area,
                    'item' => (string) $item->item,
                    'func' => (int) $item->func,
                    'appearance' => (int) $item->appearance,
                ])->all();

                $scoring = app(AcscScoreCalculator::class)->computeScore(
                    $itemsPayload,
                    array_merge($directDefects, $ictOpenDefects)
                );
                $score = round((float) $scoring['finalScore'], 2);
                $gradeLetter = strtoupper(trim((string) $scoring['grade']));
            } else {
                $score = round((float) $latestInspection->score_total, 2);
                $storedGrade = strtoupper(trim((string) ($latestInspection->grade ?? '')));
                $gradeLetter = in_array($storedGrade, ['A', 'B', 'C', 'D'], true)
                    ? $storedGrade
                    : $gradeFromScore($score);
            }

            $meta = $metaForGrade($gradeLetter);

            return [
                'has_surveillance' => true,
                'score' => $score,
                'grade' => $meta['grade'],
                'grade_letter' => $meta['grade_letter'],
                'status' => $meta['status'],
                'color' => $meta['color'],
                'open_findings' => $directOpenCount + $ictOpenCount,
                'total_findings' => $directTotalCount + $ictTotalCount,
                'open_ict' => $ictOpenCount,
                'last_acsc_score' => $score,
                'last_acsc_grade' => $meta['grade_letter'],
                'last_date' => $latestInspection->date?->format('d M Y'),
                'surveyor' => trim((string) ($latestInspection->surveyor ?? '')),
            ];
        }

        if ($acscSummary !== null) {
            $score = round((float) ($acscSummary->last_score ?? 0.0), 2);
            $storedGrade = strtoupper(trim((string) ($acscSummary->last_grade ?? '')));
            $gradeLetter = in_array($storedGrade, ['A', 'B', 'C', 'D'], true)
                ? $storedGrade
                : $gradeFromScore($score);
            $meta = $metaForGrade($gradeLetter);

            return [
                'has_surveillance' => true,
                'score' => $score,
                'grade' => $meta['grade'],
                'grade_letter' => $meta['grade_letter'],
                'status' => $meta['status'],
                'color' => $meta['color'],
                'open_findings' => (int) ($acscSummary->last_open_defect_count ?? 0),
                'total_findings' => (int) ($acscSummary->last_defect_count ?? 0),
                'open_ict' => 0,
                'last_acsc_score' => $score,
                'last_acsc_grade' => $meta['grade_letter'],
                'last_date' => $acscSummary->last_date?->format('d M Y'),
                'surveyor' => '',
            ];
        }

        $openIctCount = 0;
        if (Schema::hasTable('ict_findings')) {
            $openIctCount = app(AcscInspectionService::class)
                ->getIctFindingsForRegistration($reg)
                ->filter(fn (IctFinding $finding): bool => $finding->isPhysicallyOpenOnAircraft())
                ->count();
        }

        return [
            'has_surveillance' => false,
            'score' => null,
            'grade' => 'BELUM SURVEI',
            'grade_letter' => '-',
            'status' => 'BELUM DISURVEI',
            'color' => '#64748b',
            'open_findings' => $openIctCount,
            'total_findings' => $openIctCount,
            'open_ict' => $openIctCount,
            'last_acsc_score' => null,
            'last_acsc_grade' => null,
            'last_date' => null,
            'surveyor' => '',
        ];
    }

    /**
     * Build unified maintenance & findings timeline for a specific aircraft.
     * Open/Active items are always included regardless of the period window so they stay monitored.
     *
     * @param  array<int, string>|null  $allowedStations
     */
    protected function buildAircraftDetailTimeline(string $reg, ?Carbon $startDate, ?array $allowedStations): Collection
    {
        $items = collect();
        $startStr = $startDate?->toDateString();

        $inWindowOrOpen = function (?string $dateYmd, string $state) use ($startStr): bool {
            if ($state === 'open' || $startStr === null) {
                return true;
            }
            if (! $dateYmd || $dateYmd === '-') {
                return true;
            }

            return $dateYmd >= $startStr;
        };

        // Prefetch rows across log tables so we can batch-load job_crew in 1 single query.
        // Always include every Open CML/NSRDI row regardless of age or recent row limit.
        $closedInSql = "'CLOSED','CLOSE','DONE','COMPLETED','COMPLETE','SELESAI','PASS','PASSED','SERVICEABLE','RESOLVED','OK','FINISHED','CLEARED'";

        $cmlRows = Schema::hasTable('cml_logs')
            ? $this->whereRegMatches(CmlLog::with('dailyJobAssignment'), 'aircraft_registration', $reg)
                ->whereRaw("TRIM(COALESCE(status, '')) != '' AND UPPER(TRIM(COALESCE(status, ''))) NOT IN ({$closedInSql})")
                ->orderByDesc('date')
                ->get()
                ->merge(
                    $this->whereRegMatches(CmlLog::with('dailyJobAssignment'), 'aircraft_registration', $reg)
                        ->orderByDesc('date')
                        ->limit(250)
                        ->get()
                )
                ->unique('id')
                ->values()
            : collect();

        $woRows = Schema::hasTable('wo_logs')
            ? $this->whereRegMatches(WoLog::with('dailyJobAssignment'), 'aircraft_registration', $reg)->orderByDesc('date')->limit(250)->get()
            : collect();

        $dmiRows = Schema::hasTable('dmi_logs')
            ? $this->whereRegMatches(DmiLog::with('dailyJobAssignment'), 'aircraft_registration', $reg)->orderByDesc('date')->limit(200)->get()
            : collect();

        $nsrdiRows = Schema::hasTable('nsrdi_logs')
            ? $this->whereRegMatches(NsrdiLog::with('dailyJobAssignment'), 'aircraft_registration', $reg)
                ->whereRaw("UPPER(TRIM(COALESCE(status, ''))) NOT IN ({$closedInSql})")
                ->orderByDesc('report_date')
                ->get()
                ->merge(
                    $this->whereRegMatches(NsrdiLog::with('dailyJobAssignment'), 'aircraft_registration', $reg)
                        ->orderByDesc('report_date')
                        ->limit(200)
                        ->get()
                )
                ->unique('id')
                ->values()
            : collect();

        $cleaningRows = Schema::hasTable('aircraft_cleanings')
            ? $this->whereRegMatches(DB::table('aircraft_cleanings'), 'aircraft_registration', $reg)->orderByDesc('date')->limit(120)->get()
            : collect();

        $empIndex = $this->buildEmployeeIndex();
        $crewMap = $this->loadJobCrewMap([
            'cml_log' => $cmlRows->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'wo_log' => $woRows->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'dmi_log' => $dmiRows->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'nsrdi_log' => $nsrdiRows->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'aircraft_cleaning' => $cleaningRows->pluck('id')->map(fn ($id) => (int) $id)->all(),
        ], $empIndex);

        // 1. CML & DBI Logs
        foreach ($cmlRows as $c) {
            $sta = strtoupper(trim((string) ($c->station ?: ($c->dailyJobAssignment?->station ?? ''))));
            if ($allowedStations !== null && $sta !== '' && ! in_array($sta, $allowedStations, true)) {
                continue;
            }
            $statusRaw = strtoupper(trim((string) ($c->status ?: 'CLOSED')));
            $state = $this->classifyState($statusRaw);
            $dateYmd = $c->date ? Carbon::parse($c->date)->format('Y-m-d') : '-';

            if (! $inWindowOrOpen($dateYmd, $state)) {
                continue;
            }

            $mod = strtoupper((string) $c->kind) === 'DBI' ? 'DBI' : 'CML';
            $isInsp = ($mod === 'DBI');
            $performers = $this->collectPerformers(
                'cml_log',
                (int) $c->id,
                $crewMap,
                [$c->mp1, $c->mp2, $c->mp3, $c->mp4, $c->mp5],
                $empIndex
            );
            $namedMp = collect([$c->mp1, $c->mp2, $c->mp3, $c->mp4, $c->mp5])
                ->filter(fn (mixed $name): bool => trim((string) $name) !== '')
                ->count();
            $resolvedMp = $c->man_power ? (int) $c->man_power : ($namedMp > 0 ? $namedMp : null);
            $resolvedMh = $c->man_hour !== null ? round((float) $c->man_hour, 2) : null;
            if ($resolvedMh === null && $c->start_perform && $c->finish_perform) {
                $dur = ManHours::duration($c->start_perform, $c->finish_perform);
                if ($dur !== null) {
                    $resolvedMh = round($dur * max(1, (int) ($resolvedMp ?: 1)), 2);
                }
            }

            $mpMeta = array_filter([
                $resolvedMp ? $resolvedMp.' MP' : null,
                $resolvedMh !== null && $resolvedMh > 0 ? $resolvedMh.' MH' : null,
            ]);

            $photos = [];
            if ($c->photo_evidence_path) {
                $u = $this->resolvePhotoUrl($c->photo_evidence_path);
                if ($u) {
                    $photos[] = ['url' => $u, 'label' => 'Bukti Foto CML'];
                }
            }
            if ($c->evidence_path && $c->evidence_path !== $c->photo_evidence_path) {
                $u = $this->resolvePhotoUrl($c->evidence_path);
                if ($u) {
                    $photos[] = ['url' => $u, 'label' => 'Bukti Foto CML'];
                }
            }

            $startFmt = $this->formatTimeValue($c->start_perform);
            $finishFmt = $this->formatTimeValue($c->finish_perform);

            $items->push([
                'date' => $dateYmd,
                'date_display' => $c->date ? Carbon::parse($c->date)->format('d M Y') : '-',
                'time_meta' => ($startFmt && $finishFmt)
                    ? ($startFmt.' - '.$finishFmt)
                    : ($startFmt ?: ($finishFmt ?: ($c->shift ?: 'Daily'))),
                'source_type' => $isInsp ? 'inspection' : 'daily',
                'source_label' => $isInsp ? 'Inspection' : 'Daily Report',
                'module' => $mod,
                'is_finding' => $mod === 'CML',
                'doc_no' => $c->no_doc ?: ($c->doc_type ?: $mod),
                'category' => $c->task_type ?: ($c->doc_type ?: 'Cabin Maintenance Log'),
                'description' => $c->description ?: '-',
                'remarks' => $c->hold_remarks ?: ($c->ac_status ?: null),
                'station' => $sta ?: '-',
                'found_station' => $sta ?: '-',
                'resolved_station' => ($state === 'closed') ? ($sta ?: '-') : null,
                'personnel_label' => $isInsp ? 'Inspector / Surveillance' : 'Technician',
                'korhub' => $sta ? CbmStation::korhubForStation($sta) : null,
                'performers' => $performers,
                'performed_by_search' => $this->performersSearchText($performers),
                'manpower_meta' => ! empty($mpMeta) ? implode(' • ', $mpMeta) : null,
                'status' => $statusRaw,
                'state' => $state,
                'photos' => $photos,
                'ata' => null,
                'part_number' => null,
                'due_date' => null,
                'man_hour' => $resolvedMh,
                'man_power' => $resolvedMp,
            ]);
        }

        // 2. WO Logs
        foreach ($woRows as $w) {
            $sta = strtoupper(trim((string) ($w->act_station ?: ($w->plan_station ?: ($w->dailyJobAssignment?->station ?? '')))));
            if ($allowedStations !== null && $sta !== '' && ! in_array($sta, $allowedStations, true)) {
                continue;
            }
            $statusRaw = strtoupper(trim((string) ($w->status ?: 'CLOSED')));
            $state = $this->classifyState($statusRaw);
            $d = $w->date ?: ($w->refresh_date ?: $w->close_date);
            $dateYmd = $d ? Carbon::parse($d)->format('Y-m-d') : '-';

            if (! $inWindowOrOpen($dateYmd, $state)) {
                continue;
            }

            $planSta = strtoupper(trim((string) $w->plan_station));
            $actSta = strtoupper(trim((string) $w->act_station));
            $foundSta = $planSta ?: ($actSta ?: $sta);
            $resolvedSta = ($state === 'closed') ? ($actSta ?: ($planSta ?: $sta)) : null;

            $performers = $this->collectPerformers(
                'wo_log',
                (int) $w->id,
                $crewMap,
                [],
                $empIndex
            );
            $mpMeta = array_filter([
                $w->man_power ? $w->man_power.' MP' : null,
                $w->man_hour ? $w->man_hour.' MH' : null,
                $w->dja_id ? 'Planned DJA' : 'Unplanned',
            ]);

            $photos = [];
            if ($w->photo_evidence_path) {
                $u = $this->resolvePhotoUrl($w->photo_evidence_path);
                if ($u) {
                    $photos[] = ['url' => $u, 'label' => 'Bukti Foto WO'];
                }
            }
            if ($w->evidence_path && $w->evidence_path !== $w->photo_evidence_path) {
                $u = $this->resolvePhotoUrl($w->evidence_path);
                if ($u) {
                    $photos[] = ['url' => $u, 'label' => 'Bukti Foto WO'];
                }
            }

            $items->push([
                'date' => $dateYmd,
                'date_display' => $d ? Carbon::parse($d)->format('d M Y') : '-',
                'time_meta' => $w->wo_category ?: 'Work Order',
                'source_type' => 'daily',
                'source_label' => 'Daily Report',
                'module' => 'WO',
                'is_finding' => false,
                'doc_no' => $w->wo_number ?: ($w->task_card ?: 'WO'),
                'category' => trim(($w->wo_category ?: 'WO').($w->task_card ? ' • '.$w->task_card : '')),
                'description' => $w->description ?: ($w->task_card_description ?: '-'),
                'remarks' => $w->hold_remarks ?: ($w->reason_open ?: ($w->remarks_ppc_to_lm ?: null)),
                'station' => $sta ?: '-',
                'found_station' => $foundSta ?: '-',
                'resolved_station' => $resolvedSta,
                'personnel_label' => 'Technician',
                'korhub' => $sta ? CbmStation::korhubForStation($sta) : null,
                'performers' => $performers,
                'performed_by_search' => $this->performersSearchText($performers),
                'manpower_meta' => ! empty($mpMeta) ? implode(' • ', $mpMeta) : null,
                'status' => $statusRaw,
                'state' => $state,
                'photos' => $photos,
                'ata' => $w->ata,
                'part_number' => $w->pn_picklist,
                'due_date' => $w->due_date_wo ? Carbon::parse($w->due_date_wo)->format('d M Y') : null,
                'man_hour' => $w->man_hour,
                'man_power' => $w->man_power,
                'materials' => $w->materials,
                'tools' => $w->tools,
            ]);
        }

        // 3. DMI Logs (Deferred Maintenance Findings)
        foreach ($dmiRows as $dmi) {
            $sta = strtoupper(trim((string) ($dmi->act_station ?: ($dmi->plan_station ?: ($dmi->dailyJobAssignment?->station ?? '')))));
            if ($allowedStations !== null && $sta !== '' && ! in_array($sta, $allowedStations, true)) {
                continue;
            }
            $statusRaw = strtoupper(trim((string) ($dmi->status ?: 'OPEN')));
            $state = $this->classifyState($statusRaw);
            $d = $dmi->date ?: ($dmi->refresh_date ?: $dmi->close_date);
            $dateYmd = $d ? Carbon::parse($d)->format('Y-m-d') : '-';

            if (! $inWindowOrOpen($dateYmd, $state)) {
                continue;
            }

            $performers = $this->collectPerformers(
                'dmi_log',
                (int) $dmi->id,
                $crewMap,
                [],
                $empIndex
            );
            $mpMeta = array_filter([
                $dmi->man_power ? $dmi->man_power.' MP' : null,
                $dmi->man_hour ? $dmi->man_hour.' MH' : null,
                $dmi->ata ? 'ATA '.$dmi->ata : null,
            ]);

            $photos = [];
            if ($dmi->photo_evidence_path) {
                $u = $this->resolvePhotoUrl($dmi->photo_evidence_path);
                if ($u) {
                    $photos[] = ['url' => $u, 'label' => 'Bukti Foto DMI'];
                }
            }
            if ($dmi->evidence_path && $dmi->evidence_path !== $dmi->photo_evidence_path) {
                $u = $this->resolvePhotoUrl($dmi->evidence_path);
                if ($u) {
                    $photos[] = ['url' => $u, 'label' => 'Bukti Foto DMI'];
                }
            }

            $foundSta = strtoupper(trim((string) $dmi->station)) ?: $sta;
            $rectSta = strtoupper(trim((string) ($dmi->rectification_station ?: $dmi->act_station)));
            $resolvedSta = ($state === 'closed') ? ($rectSta ?: $foundSta) : null;

            $items->push([
                'date' => $dateYmd,
                'date_display' => $d ? Carbon::parse($d)->format('d M Y') : '-',
                'time_meta' => $dmi->defer_type ?: 'Deferred Maintenance',
                'source_type' => 'daily',
                'source_label' => 'Daily Report',
                'module' => 'DMI',
                'is_finding' => true,
                'doc_no' => $dmi->dmi_number ?: 'DMI',
                'category' => trim(($dmi->dmi_category ?: 'DMI').($dmi->pn_required ? ' • PN: '.$dmi->pn_required : '')),
                'description' => $dmi->description ?: '-',
                'remarks' => $dmi->hold_remarks ?: ($dmi->remarks ?: null),
                'station' => $sta ?: '-',
                'found_station' => $foundSta ?: '-',
                'resolved_station' => $resolvedSta,
                'personnel_label' => 'Technician',
                'korhub' => $sta ? CbmStation::korhubForStation($sta) : null,
                'performers' => $performers,
                'performed_by_search' => $this->performersSearchText($performers),
                'manpower_meta' => ! empty($mpMeta) ? implode(' • ', $mpMeta) : null,
                'status' => $statusRaw,
                'state' => $state,
                'photos' => $photos,
                'ata' => $dmi->ata,
                'part_number' => $dmi->pn_required,
                'due_date' => $dmi->due_date_dmi ? Carbon::parse($dmi->due_date_dmi)->format('d M Y') : null,
                'picklist_number' => $dmi->picklist_number,
                'man_hour' => $dmi->man_hour,
                'man_power' => $dmi->man_power,
            ]);
        }

        // 4. NSRDI Logs (Non-Serviceable / Cabin Defect Findings)
        foreach ($nsrdiRows as $n) {
            $sta = strtoupper(trim((string) ($n->act_station ?: ($n->plan_station ?: ($n->dailyJobAssignment?->station ?? '')))));
            if ($allowedStations !== null && $sta !== '' && ! in_array($sta, $allowedStations, true)) {
                continue;
            }
            $statusRaw = strtoupper(trim((string) ($n->status ?: 'OPEN')));
            $state = $this->classifyState($statusRaw);
            $d = $n->plan_date ?: ($n->report_date ?: $n->refresh_date);
            $dateYmd = $d ? Carbon::parse($d)->format('Y-m-d') : '-';

            if (! $inWindowOrOpen($dateYmd, $state)) {
                continue;
            }

            $planSta = strtoupper(trim((string) $n->plan_station));
            $actSta = strtoupper(trim((string) $n->act_station));
            $foundSta = $planSta ?: ($actSta ?: $sta);
            $resolvedSta = ($state === 'closed') ? ($actSta ?: ($planSta ?: $sta)) : null;

            $performers = $this->collectPerformers(
                'nsrdi_log',
                (int) $n->id,
                $crewMap,
                [$n->mp_1, $n->mp_2, $n->mp_3, $n->mp_4, $n->mp_5, $n->mp_6],
                $empIndex
            );
            $namedMp = collect([$n->mp_1, $n->mp_2, $n->mp_3, $n->mp_4, $n->mp_5, $n->mp_6])
                ->filter(fn (mixed $name): bool => trim((string) $name) !== '')
                ->count();
            $resolvedMp = $n->man_power ? (int) $n->man_power : ($namedMp > 0 ? $namedMp : null);
            $resolvedMh = $n->man_hour !== null ? round((float) $n->man_hour, 2) : null;
            if ($resolvedMh === null && ($n->start_time || $n->start_at) && ($n->finish_time || $n->end_at)) {
                $dur = ManHours::duration($n->start_time ?: $n->start_at, $n->finish_time ?: $n->end_at);
                if ($dur !== null) {
                    $resolvedMh = round($dur * max(1, (int) ($resolvedMp ?: 1)), 2);
                }
            }
            $mpMeta = array_filter([
                $resolvedMp ? $resolvedMp.' MP' : null,
                $resolvedMh !== null && $resolvedMh > 0 ? $resolvedMh.' MH' : null,
                $n->part_number ? 'PN: '.$n->part_number : null,
            ]);

            $photos = [];
            if ($n->photo_evidence_path) {
                $u = $this->resolvePhotoUrl($n->photo_evidence_path);
                if ($u) {
                    $photos[] = ['url' => $u, 'label' => 'Bukti Foto NSRDI'];
                }
            }
            if ($n->evidence_path && $n->evidence_path !== $n->photo_evidence_path) {
                $u = $this->resolvePhotoUrl($n->evidence_path);
                if ($u) {
                    $photos[] = ['url' => $u, 'label' => 'Bukti Foto NSRDI'];
                }
            }

            $items->push([
                'date' => $dateYmd,
                'date_display' => $d ? Carbon::parse($d)->format('d M Y') : '-',
                'time_meta' => $n->category ?: 'NSRDI',
                'source_type' => 'inspection',
                'source_label' => 'Inspection',
                'module' => 'NSRDI',
                'is_finding' => true,
                'nsrdi_category' => strtoupper(trim((string) ($n->category ?? ''))),
                'doc_no' => $n->nsrdi_number ?: 'NSRDI',
                'category' => trim(($n->category ?: 'NSRDI').($n->part_number ? ' • PN: '.$n->part_number : '')),
                'description' => $n->description ?: ($n->part_description ?: '-'),
                'remarks' => $n->hold_remarks ?: ($n->remarks ?: ($n->reason_open ?: null)),
                'station' => $sta ?: '-',
                'found_station' => $foundSta ?: '-',
                'resolved_station' => $resolvedSta,
                'personnel_label' => 'Inspector / Surveillance',
                'korhub' => $sta ? CbmStation::korhubForStation($sta) : null,
                'performers' => $performers,
                'performed_by_search' => $this->performersSearchText($performers),
                'manpower_meta' => ! empty($mpMeta) ? implode(' • ', $mpMeta) : null,
                'status' => $statusRaw,
                'state' => $state,
                'photos' => $photos,
                'ata' => null,
                'part_number' => $n->part_number,
                'due_date' => $n->due_date ? Carbon::parse($n->due_date)->format('d M Y') : null,
                'defer' => $n->defer,
                'man_hour' => $resolvedMh,
                'man_power' => $resolvedMp,
            ]);
        }

        // 5. PPO Painting Schedules
        if (Schema::hasTable('ppo_schedules')) {
            $rows = $this->whereRegMatches(PpoSchedule::query(), 'ac_reg', $reg)
                ->orderByDesc('plan_date')
                ->limit(100)
                ->get();

            foreach ($rows as $p) {
                $sta = strtoupper(trim((string) $p->station));
                if ($allowedStations !== null && $sta !== '' && ! in_array($sta, $allowedStations, true)) {
                    continue;
                }
                $statusRaw = strtoupper(trim((string) $p->statusLabel()));
                $state = $this->classifyState($statusRaw);
                $dateYmd = $p->plan_date ? $p->plan_date->format('Y-m-d') : '-';

                if (! $inWindowOrOpen($dateYmd, $state)) {
                    continue;
                }

                $performers = $this->collectPerformers(null, null, $crewMap, [$p->technician_lead], $empIndex);

                $photos = [];
                if (! empty($p->photo_before)) {
                    $u = $this->resolvePhotoUrl($p->photo_before);
                    if ($u) {
                        $photos[] = ['url' => $u, 'label' => 'Foto Before (Cat Mengelupas)'];
                    }
                }
                if (! empty($p->photo_after)) {
                    $u = $this->resolvePhotoUrl($p->photo_after);
                    if ($u) {
                        $photos[] = ['url' => $u, 'label' => 'Foto After (Hasil Touch-up)'];
                    }
                }

                $items->push([
                    'date' => $dateYmd,
                    'date_display' => $p->plan_date ? $p->plan_date->format('d M Y') : '-',
                    'time_meta' => $p->slot ?: 'Painting Slot',
                    'source_type' => 'daily',
                    'source_label' => 'Daily Report',
                    'module' => 'PPO',
                    'is_finding' => false,
                    'doc_no' => $p->component_area ?: 'PPO',
                    'category' => 'PPO Touch-up • '.($p->severity ?: 'Medium'),
                    'description' => $p->work_scope ?: '-',
                    'remarks' => $p->notes,
                    'station' => $sta ?: '-',
                    'found_station' => $sta ?: '-',
                    'resolved_station' => ($state === 'closed') ? ($sta ?: '-') : null,
                    'personnel_label' => 'Technician',
                    'korhub' => $sta ? CbmStation::korhubForStation($sta) : null,
                    'performers' => $performers,
                    'performed_by_search' => $this->performersSearchText($performers),
                    'manpower_meta' => ($p->manpower_count ?: 2).' MP • GT '.($p->ground_time_hours ?: 8).'h',
                    'status' => $statusRaw,
                    'state' => $state,
                    'photos' => $photos,
                    'ata' => null,
                    'part_number' => null,
                    'due_date' => null,
                    'slot' => $p->slot,
                    'severity' => $p->severity,
                    'component_area' => $p->component_area,
                    'ground_time_hours' => $p->ground_time_hours ?? 8,
                ]);
            }
        }

        // 6. AIEC Aircraft Cleanings
        foreach ($cleaningRows as $cl) {
            $sta = strtoupper(trim((string) $cl->station));
            if ($allowedStations !== null && $sta !== '' && ! in_array($sta, $allowedStations, true)) {
                continue;
            }
            $statusRaw = strtoupper(trim((string) ($cl->status ?: 'CLOSED')));
            $state = $this->classifyState($statusRaw);
            $dateYmd = $cl->date ? Carbon::parse($cl->date)->format('Y-m-d') : '-';

            if (! $inWindowOrOpen($dateYmd, $state)) {
                continue;
            }

            $mod = strtoupper((string) $cl->type) === 'DBI' ? 'DBI' : 'CLEANING';
            $isInsp = ($mod === 'DBI');
            $performers = $this->collectPerformers(
                'aircraft_cleaning',
                (int) $cl->id,
                $crewMap,
                [property_exists($cl, 'mp_ids') ? $cl->mp_ids : null],
                $empIndex
            );
            $mpMeta = array_filter([
                $cl->man_power ? $cl->man_power.' MP' : null,
                (property_exists($cl, 'man_hour') && $cl->man_hour) ? $cl->man_hour.' MH' : null,
            ]);

            $items->push([
                'date' => $dateYmd,
                'date_display' => $cl->date ? Carbon::parse($cl->date)->format('d M Y') : '-',
                'time_meta' => $cl->shift ? 'Shift '.$cl->shift : 'Cleaning',
                'source_type' => $isInsp ? 'inspection' : 'daily',
                'source_label' => $isInsp ? 'Inspection' : 'Daily Report',
                'module' => $mod,
                'is_finding' => false,
                'doc_no' => $cl->type ?: 'CLEANING',
                'category' => 'Aircraft Cleaning • '.($cl->type ?: 'General'),
                'description' => $cl->remarks ?: ('Pengerjaan '.$cl->type.' Aircraft Cleaning'),
                'remarks' => null,
                'station' => $sta ?: '-',
                'found_station' => $sta ?: '-',
                'resolved_station' => ($state === 'closed') ? ($sta ?: '-') : null,
                'personnel_label' => $isInsp ? 'Inspector / Surveillance' : 'Technician',
                'korhub' => $sta ? CbmStation::korhubForStation($sta) : null,
                'performers' => $performers,
                'performed_by_search' => $this->performersSearchText($performers),
                'manpower_meta' => ! empty($mpMeta) ? implode(' • ', $mpMeta) : null,
                'status' => $statusRaw,
                'state' => $state,
                'photos' => [],
                'ata' => null,
                'part_number' => null,
                'due_date' => null,
            ]);
        }

        // 7. Transit Checks
        if (Schema::hasTable('transit_checks')) {
            $rows = $this->whereRegMatches(TransitCheck::query(), 'reg', $reg)
                ->orderByDesc('created_at')
                ->limit(80)
                ->get();

            foreach ($rows as $tc) {
                $sta = strtoupper(trim((string) $tc->station));
                if ($allowedStations !== null && $sta !== '' && ! in_array($sta, $allowedStations, true)) {
                    continue;
                }
                $statusRaw = strtoupper(trim((string) ($tc->status ?: 'CLOSED')));
                $state = $this->classifyState($statusRaw);
                $dateYmd = $tc->created_at ? $tc->created_at->format('Y-m-d') : '-';

                if (! $inWindowOrOpen($dateYmd, $state)) {
                    continue;
                }

                $hasDefect = trim((string) $tc->defects) !== '' && strtoupper(trim((string) $tc->defects)) !== 'NIL';
                $performers = $this->collectPerformers(null, null, $crewMap, [$tc->technician], $empIndex);

                $items->push([
                    'date' => $dateYmd,
                    'date_display' => $tc->created_at ? $tc->created_at->format('d M Y') : '-',
                    'time_meta' => $this->formatTimeValue($tc->time) ?: 'Transit',
                    'source_type' => 'daily',
                    'source_label' => 'Daily Report',
                    'module' => 'TRANSIT',
                    'is_finding' => $hasDefect,
                    'doc_no' => $tc->flight ?: 'TRANSIT',
                    'category' => trim(($tc->category ?: 'Transit Check').($tc->route ? ' • '.$tc->route : '')),
                    'description' => $tc->defects ?: ('Transit Check ('.($tc->items_checked ?: 0).' items checked)'),
                    'remarks' => null,
                    'station' => $sta ?: '-',
                    'found_station' => $sta ?: '-',
                    'resolved_station' => ($state === 'closed') ? ($sta ?: '-') : null,
                    'personnel_label' => 'Technician',
                    'korhub' => $sta ? CbmStation::korhubForStation($sta) : null,
                    'performers' => $performers,
                    'performed_by_search' => $this->performersSearchText($performers),
                    'manpower_meta' => $tc->manpower ? $tc->manpower.' MP' : null,
                    'status' => $statusRaw,
                    'state' => $state,
                    'photos' => [],
                    'ata' => null,
                    'part_number' => null,
                    'due_date' => null,
                ]);
            }
        }

        // 8. Cabin Surveillance (ACSC) + Individual Defect Findings (Open & Closed)
        if (Schema::hasTable('acsc_inspections')) {
            $rows = $this->whereRegMatches(AcscInspection::with('defects'), 'ac_reg', $reg)
                ->orderByDesc('date')
                ->limit(80)
                ->get();

            $hasAnyDefects = $rows->contains(fn (AcscInspection $r): bool => $r->defects->isNotEmpty());
            $statusResolver = $hasAnyDefects ? app(AcscDefectStatusResolver::class) : null;
            $acscStatusLookup = $hasAnyDefects ? $this->getAcscDefectStatusLookup() : [];

            foreach ($rows as $insp) {
                $sta = strtoupper(trim((string) $insp->sta_sector));
                if ($allowedStations !== null && $sta !== '' && ! in_array($sta, $allowedStations, true)) {
                    continue;
                }
                $dateYmd = $insp->date ? $insp->date->format('Y-m-d') : '-';
                $dateDisp = $insp->date ? $insp->date->format('d M Y') : '-';
                $korhub = $sta ? CbmStation::korhubForStation($sta) : null;
                $pdfUrl = route('modules.inspection.acsc.pdf', $insp->id);
                $performers = $this->collectPerformers(null, null, $crewMap, [$insp->surveyor], $empIndex);
                $perfSearch = $this->performersSearchText($performers);
                $resolvedDefStatuses = [];

                foreach ($insp->defects as $def) {
                    $resolvedDefStatus = $statusResolver
                        ? $statusResolver->resolve($def->no_doc, $def->status ?: AcscDefect::STATUS_OPEN, $acscStatusLookup)
                        : ($def->status ?: AcscDefect::STATUS_OPEN);
                    $resolvedDefStatuses[] = $resolvedDefStatus;
                    $defStatus = strtoupper(trim($resolvedDefStatus));
                    $defState = $this->classifyState($defStatus);

                    if (! $inWindowOrOpen($dateYmd, $defState)) {
                        continue;
                    }

                    $defPhotos = [];
                    if (! empty($def->photos) && is_array($def->photos)) {
                        foreach ($def->photos as $idx => $ph) {
                            if (is_array($ph)) {
                                $u = $ph['url'] ?? (isset($ph['id']) ? route('modules.inspection.acsc.photo', $ph['id']) : null);
                                if ($u) {
                                    $defPhotos[] = [
                                        'url' => $u,
                                        'label' => $ph['label'] ?? ('Foto Defect #'.($idx + 1)),
                                    ];
                                }
                            } elseif (is_string($ph)) {
                                $u = $this->resolvePhotoUrl($ph);
                                if ($u) {
                                    $defPhotos[] = [
                                        'url' => $u,
                                        'label' => 'Foto Defect #'.($idx + 1),
                                    ];
                                }
                            }
                        }
                    }

                    $items->push([
                        'date' => $dateYmd,
                        'date_display' => $dateDisp,
                        'time_meta' => 'ACSC Defect',
                        'source_type' => 'inspection',
                        'source_label' => 'Inspection',
                        'module' => 'FINDING',
                        'is_finding' => true,
                        'doc_no' => $def->no_doc ?: ($def->doc_type ?: 'DEFECT'),
                        'category' => trim(($def->area ?: 'Cabin Area').($def->doc_type ? ' • '.$def->doc_type : '')),
                        'description' => $def->description ?: '-',
                        'remarks' => 'Surveillance Grade '.$insp->grade.' (Score '.$insp->score_total.')',
                        'station' => $sta ?: '-',
                        'found_station' => $sta ?: '-',
                        'resolved_station' => ($defState === 'closed') ? ($sta ?: '-') : null,
                        'personnel_label' => 'Inspector / Surveillance',
                        'korhub' => $korhub,
                        'performers' => $performers,
                        'performed_by_search' => $perfSearch,
                        'manpower_meta' => null,
                        'status' => $defStatus,
                        'state' => $defState,
                        'pdf_url' => $pdfUrl,
                        'photos' => $defPhotos,
                        'ata' => null,
                        'part_number' => null,
                        'due_date' => null,
                    ]);
                }

                if ($inWindowOrOpen($dateYmd, 'closed')) {
                    $openDefCount = collect($resolvedDefStatuses)
                        ->filter(fn (string $st): bool => $this->classifyState($st) === 'open')
                        ->count();
                    $closedDefCount = count($resolvedDefStatuses) - $openDefCount;

                    $items->push([
                        'date' => $dateYmd,
                        'date_display' => $dateDisp,
                        'time_meta' => 'Grade '.$insp->grade,
                        'source_type' => 'inspection',
                        'source_label' => 'Inspection',
                        'module' => 'SURVEILLANCE',
                        'is_finding' => false,
                        'doc_no' => 'Score '.$insp->score_total,
                        'category' => 'Cabin Surveillance • Grade '.$insp->grade,
                        'description' => $insp->remarks ?: ('Inspeksi Cabin Surveillance ('.$openDefCount.' Open, '.$closedDefCount.' Closed findings)'),
                        'remarks' => null,
                        'station' => $sta ?: '-',
                        'found_station' => $sta ?: '-',
                        'resolved_station' => $sta ?: '-',
                        'personnel_label' => 'Inspector / Surveillance',
                        'korhub' => $korhub,
                        'performers' => $performers,
                        'performed_by_search' => $perfSearch,
                        'manpower_meta' => $insp->defects->count().' Findings',
                        'status' => 'CLOSED',
                        'state' => 'closed',
                        'pdf_url' => $pdfUrl,
                        'photos' => [],
                        'ata' => null,
                        'part_number' => null,
                        'due_date' => null,
                    ]);
                }
            }
        }

        // 9. ICT Findings (PI / QAA / Self-Audit)
        if (Schema::hasTable('ict_findings')) {
            $ictRows = $this->whereRegMatches(IctFinding::query(), 'aircraft_registration', $reg)
                ->orderByDesc('date')
                ->limit(150)
                ->get();

            foreach ($ictRows as $ict) {
                $sta = strtoupper(trim((string) ($ict->closed_sta ?: ($ict->station ?: ''))));
                if ($allowedStations !== null && $sta !== '' && ! in_array($sta, $allowedStations, true)) {
                    continue;
                }
                $statusRaw = strtoupper(trim((string) ($ict->status ?: 'OPEN')));
                $state = $this->classifyState($statusRaw);
                $d = $ict->date ?: ($ict->perform_date ?: $ict->created_at);
                $dateYmd = $d ? Carbon::parse($d)->format('Y-m-d') : '-';

                if (! $inWindowOrOpen($dateYmd, $state)) {
                    continue;
                }

                $foundSta = strtoupper(trim((string) $ict->station)) ?: $sta;
                $resolvedSta = ($state === 'closed') ? (strtoupper(trim((string) $ict->closed_sta)) ?: $foundSta) : null;
                $performers = $this->collectPerformers(null, null, $crewMap, [$ict->inspector_name, $ict->inspector_id], $empIndex);

                $ictPhotos = [];
                if (! empty($ict->photo_path)) {
                    $u = $this->resolvePhotoUrl($ict->photo_path);
                    if ($u) {
                        $ictPhotos[] = ['url' => $u, 'label' => 'Foto Temuan ICT'];
                    }
                }
                if (! empty($ict->photos) && is_array($ict->photos)) {
                    foreach ($ict->photos as $idx => $ph) {
                        $path = is_array($ph) ? ($ph['url'] ?? ($ph['path'] ?? null)) : (is_string($ph) ? $ph : null);
                        $u = $this->resolvePhotoUrl($path);
                        if ($u && ! collect($ictPhotos)->contains('url', $u)) {
                            $ictPhotos[] = ['url' => $u, 'label' => 'Foto Temuan ICT #'.($idx + 1)];
                        }
                    }
                }

                $items->push([
                    'date' => $dateYmd,
                    'date_display' => $d ? Carbon::parse($d)->format('d M Y') : '-',
                    'time_meta' => $ict->category ?: 'ICT Finding',
                    'source_type' => 'inspection',
                    'source_label' => 'Inspection',
                    'module' => 'ICT',
                    'is_finding' => true,
                    'doc_no' => $ict->no_finding ?: ($ict->no_doc ?: 'ICT'),
                    'category' => trim(($ict->category ?: 'ICT').($ict->area_dept ? ' • '.$ict->area_dept : '')),
                    'description' => $ict->defect_description ?: '-',
                    'remarks' => $ict->remarks ?: ($ict->no_doc ? 'Ref Doc: '.$ict->no_doc : null),
                    'station' => $sta ?: '-',
                    'found_station' => $foundSta ?: '-',
                    'resolved_station' => $resolvedSta,
                    'personnel_label' => 'Inspector / Surveillance',
                    'korhub' => $sta ? CbmStation::korhubForStation($sta) : null,
                    'performers' => $performers,
                    'performed_by_search' => $this->performersSearchText($performers),
                    'manpower_meta' => $ict->finding_class ?: null,
                    'status' => $statusRaw,
                    'state' => $state,
                    'photos' => $ictPhotos,
                    'ata' => null,
                    'part_number' => null,
                    'due_date' => $ict->due_date ? Carbon::parse($ict->due_date)->format('d M Y') : null,
                ]);
            }
        }

        $items = $items->map(function (array $it) {
            $loc = $this->parseCabinLocation($it['description'], $it['category']);
            $it['cabin_zone'] = $loc['zone'];
            $it['cabin_zone_label'] = $loc['zone_label'];
            $it['seat_no'] = $loc['seat_no'];
            $it['seat_row'] = $loc['row'];
            $it['seat_col'] = $loc['col'];
            $it['cabin_component'] = $loc['component'];
            $it['cabin_component_label'] = $loc['component_label'];

            $ext = AircraftExteriorSchema::parse(
                $it['description'] ?? null,
                $it['category'] ?? null,
                $it['component_area'] ?? null,
                $it['module'] ?? null,
                $it['nsrdi_category'] ?? null,
            );
            $it['exterior_group'] = $ext['group'];
            $it['exterior_group_label'] = $ext['group_label'];
            $it['exterior_area'] = $ext['area'];
            $it['exterior_area_label'] = $ext['area_label'];
            $it['is_painting'] = $ext['is_painting'];

            return $it;
        });

        // Sort: Open items first, then newest date first
        return $items->sort(function (array $a, array $b) {
            if ($a['state'] !== $b['state']) {
                return $a['state'] === 'open' ? -1 : 1;
            }

            return strcmp((string) $b['date'], (string) $a['date']);
        })->values()->map(function (array $it, int $idx): array {
            $it['uid'] = 'job_'.$idx.'_'.substr(md5(($it['module'] ?? '').'|'.($it['doc_no'] ?? '').'|'.($it['date'] ?? '').'|'.($it['description'] ?? '')), 0, 10);

            return $it;
        });
    }

    /**
     * Parse cabin zone, seat coordinates, and interior components from free-text descriptions or area labels.
     *
     * @return array{
     *     zone: string,
     *     zone_label: string,
     *     seat_no: ?string,
     *     row: ?int,
     *     col: ?string,
     *     component: ?string,
     *     component_label: ?string
     * }
     */
    protected function parseCabinLocation(?string $text, ?string $area = null): array
    {
        $combined = strtoupper(trim(($text ?? '').' '.($area ?? '')));
        $seatNo = null;
        $row = null;
        $col = null;
        $component = null;
        $componentLabel = null;
        $zone = 'general';
        $zoneLabel = 'Kabin Umum';

        // 1. Check for specific Seat regex: e.g. "12A", "08F", "8F", "32C", "42H", "SEAT 14D", "ROW 5B", "S/N 3DEF"
        if (preg_match('/\b(?:SEAT|KURSI|ROW|NO\.?|S\/N)?\s*0?([1-5]?[0-9])\s*([A-K])\b/i', $combined, $m)) {
            $rowNum = (int) $m[1];
            if ($rowNum >= 1 && $rowNum <= 56) {
                $row = $rowNum;
                $col = strtoupper($m[2]);
                $seatNo = sprintf('%02d%s', $row, $col);
            }
        } elseif (preg_match('/\b(?:ROW|BARIS)\s*0?([1-5]?[0-9])\b/i', $combined, $m)) {
            $rowNum = (int) $m[1];
            if ($rowNum >= 1 && $rowNum <= 56) {
                $row = $rowNum;
            }
        }

        // 2. Identify Functional Components & Compartments
        // 2a. Cabin Lighting (Window, Ceiling, Entry)
        if (str_contains($combined, 'WINDOW LIGHT') || str_contains($combined, 'WINDOW LAMP') || str_contains($combined, 'TUBE LAMP WINDOW') || str_contains($combined, 'LAMPU JENDELA')) {
            $hasLh = str_contains($combined, 'LH') || str_contains($combined, 'L/H') || str_contains($combined, 'PORT') || str_contains($combined, 'KIRI') || (str_contains($combined, 'ABC') && ! str_contains($combined, 'DEF'));
            $hasRh = str_contains($combined, 'RH') || str_contains($combined, 'R/H') || str_contains($combined, 'STARBOARD') || str_contains($combined, 'KANAN') || (str_contains($combined, 'DEF') && ! str_contains($combined, 'ABC'));
            if ($hasLh) {
                $component = 'window_light_lh';
                $componentLabel = 'Window Light LH (Port)';
            } elseif ($hasRh) {
                $component = 'window_light_rh';
                $componentLabel = 'Window Light RH (Starboard)';
            } else {
                $component = 'window_light';
                $componentLabel = 'Window Light Track';
            }
            $zone = 'lighting';
            $zoneLabel = 'Cabin Lighting';
        } elseif (str_contains($combined, 'CEILING LIGHT') || str_contains($combined, 'CEILLING LIGHT') || str_contains($combined, 'LAMPU PLAFON') || str_contains($combined, 'CEILING LAMP') || str_contains($combined, 'CEILLING LAMP') || ((str_contains($combined, 'CEILING') || str_contains($combined, 'CEILLING')) && (str_contains($combined, 'LIGHT') || str_contains($combined, 'LAMP') || str_contains($combined, 'ILLUMINATE')))) {
            $component = 'ceiling_light';
            $componentLabel = 'Ceiling Light (Overhead Aisle)';
            $zone = 'lighting';
            $zoneLabel = 'Cabin Lighting';
        } elseif (str_contains($combined, 'ENTRY LIGHT') || str_contains($combined, 'ENTRANCE LIGHT') || str_contains($combined, 'DOOR LIGHT') || str_contains($combined, 'LAMPU ENTRY') || str_contains($combined, 'LAMPU PINTU')) {
            if (str_contains($combined, 'L2') || str_contains($combined, 'R2') || str_contains($combined, 'AFT') || str_contains($combined, 'BELAKANG')) {
                $component = 'entry_light_aft';
                $componentLabel = 'Entry Light AFT (L2/R2)';
            } else {
                $component = 'entry_light_fwd';
                $componentLabel = 'Entry Light FWD (L1/R1)';
            }
            $zone = 'lighting';
            $zoneLabel = 'Cabin Lighting';
        }
        // 2b. Emergency Equipment (FAK, POB, Life Vests, Escape Slides, Halon)
        elseif (preg_match('/\b(?:FAK|P3K)\b/i', $combined) || str_contains($combined, '"FAK"') || str_contains($combined, 'FIRST AID KIT') || str_contains($combined, 'KOTAK P3K')) {
            if (str_contains($combined, 'AFT') || str_contains($combined, 'BELAKANG') || str_contains($combined, 'L2') || str_contains($combined, 'R2')) {
                $component = 'fak_aft';
                $componentLabel = 'First Aid Kit AFT (FAK)';
            } else {
                $component = 'fak_fwd';
                $componentLabel = 'First Aid Kit FWD (FAK)';
            }
            $zone = 'emergency';
            $zoneLabel = 'Emergency Equipment';
        } elseif (preg_match('/\bPOB\b/i', $combined) || str_contains($combined, 'PORTABLE OXYGEN') || str_contains($combined, 'OXYGEN BOTTLE') || str_contains($combined, 'BOTOL OKSIGEN')) {
            if (str_contains($combined, 'AFT') || str_contains($combined, 'BELAKANG') || str_contains($combined, 'FA3') || str_contains($combined, 'FA4') || str_contains($combined, 'L2') || str_contains($combined, 'R2')) {
                $component = 'pob_aft';
                $componentLabel = 'Portable Oxygen Bottle AFT (POB)';
            } else {
                $component = 'pob_fwd';
                $componentLabel = 'Portable Oxygen Bottle FWD (POB)';
            }
            $zone = 'emergency';
            $zoneLabel = 'Emergency Equipment';
        } elseif (str_contains($combined, 'LIFE VEST') || str_contains($combined, 'LIFEVEST') || str_contains($combined, 'LIFE-VEST') || str_contains($combined, 'PELAMPUNG') || str_contains($combined, 'ESCAPE SLIDE') || preg_match('/\bSLIDE\b/i', $combined) || preg_match('/\bHALON\b/i', $combined) || str_contains($combined, 'FIRE EXTINGUISHER') || preg_match('/\bTORCH\b/i', $combined) || str_contains($combined, 'MEGAPHONE') || str_contains($combined, 'CRASH AXE')) {
            $component = 'emergency_gear';
            $componentLabel = 'Emergency Equipment';
            $zone = 'emergency';
            $zoneLabel = 'Emergency Equipment';
        }
        // 2c. Curtains & Class Dividers
        elseif (str_contains($combined, 'CURTAIN') || str_contains($combined, 'TIRAI') || str_contains($combined, 'CLASS DIVIDER') || str_contains($combined, 'DIVIDER')) {
            if (str_contains($combined, 'AFT') || str_contains($combined, 'BELAKANG') || str_contains($combined, 'L2') || str_contains($combined, 'R2')) {
                $component = 'curtain_aft';
                $componentLabel = 'AFT Galley Curtain';
            } elseif (str_contains($combined, 'FWD') || str_contains($combined, 'DEPAN') || str_contains($combined, 'G1') || str_contains($combined, 'L1') || str_contains($combined, 'R1')) {
                $component = 'curtain_fwd';
                $componentLabel = 'FWD Galley Curtain';
            } else {
                $component = 'curtain_divider';
                $componentLabel = 'Class Divider Curtain';
            }
            $zone = 'curtain';
            $zoneLabel = 'Curtain & Partition';
        }
        // 2d. Attendant Jumpseats (FA1-FA4)
        elseif (preg_match('/\bFA\s*1\b/i', $combined)) {
            $component = 'fa1';
            $componentLabel = 'FA 1 Jumpseat (FWD L1)';
            $zone = 'jumpseat';
            $zoneLabel = 'Crew Jumpseat';
        } elseif (preg_match('/\bFA\s*2\b/i', $combined)) {
            $component = 'fa2';
            $componentLabel = 'FA 2 Jumpseat (FWD R1)';
            $zone = 'jumpseat';
            $zoneLabel = 'Crew Jumpseat';
        } elseif (preg_match('/\bFA\s*3\b/i', $combined)) {
            $component = 'fa3';
            $componentLabel = 'FA 3 Jumpseat (AFT L2)';
            $zone = 'jumpseat';
            $zoneLabel = 'Crew Jumpseat';
        } elseif (preg_match('/\bFA\s*4\b/i', $combined)) {
            $component = 'fa4';
            $componentLabel = 'FA 4 Jumpseat (AFT R2)';
            $zone = 'jumpseat';
            $zoneLabel = 'Crew Jumpseat';
        } elseif (str_contains($combined, 'JUMPSEAT') || str_contains($combined, 'JUMP SEAT') || str_contains($combined, 'ATTENDANT SEAT') || str_contains($combined, 'CREW SEAT')) {
            $component = 'jumpseat';
            $componentLabel = 'Attendant Jumpseat';
            $zone = 'jumpseat';
            $zoneLabel = 'Crew Jumpseat';
        }
        // 2e. Lavatories (L & R, FWD & AFT)
        elseif (str_contains($combined, 'LAV A') || str_contains($combined, 'FWD LAV') || str_contains($combined, 'TOILET DEPAN') || str_contains($combined, 'LAVATORY DEPAN') || str_contains($combined, 'MIRROR LIGHT LA')) {
            $component = 'lav_a';
            $componentLabel = 'FWD Lavatory A (LH)';
            $zone = 'fwd_lav';
            $zoneLabel = 'Forward Lavatory A';
        } elseif (str_contains($combined, 'LAV B') || str_contains($combined, 'AFT LAV LH') || str_contains($combined, 'AFT LAV L/H') || str_contains($combined, 'TOILET BELAKANG KIRI') || str_contains($combined, 'LAVATORY BELAKANG KIRI')) {
            $component = 'lav_b';
            $componentLabel = 'AFT Lavatory B (LH)';
            $zone = 'aft_lav';
            $zoneLabel = 'AFT Lavatory B (LH)';
        } elseif (str_contains($combined, 'LAV C') || str_contains($combined, 'AFT LAV RH') || str_contains($combined, 'AFT LAV R/H') || str_contains($combined, 'TOILET BELAKANG KANAN') || str_contains($combined, 'LAVATORY BELAKANG KANAN')) {
            $component = 'lav_c';
            $componentLabel = 'AFT Lavatory C (RH)';
            $zone = 'aft_lav';
            $zoneLabel = 'AFT Lavatory C (RH)';
        } elseif (str_contains($combined, 'LAV D') || str_contains($combined, 'LAV E') || str_contains($combined, 'AFT LAV') || str_contains($combined, 'TOILET BELAKANG') || str_contains($combined, 'LAVATORY BELAKANG')) {
            $component = 'aft_lav';
            $componentLabel = 'AFT Lavatories';
            $zone = 'aft_lav';
            $zoneLabel = 'AFT Lavatories';
        } elseif (str_contains($combined, 'LAVATORY') || str_contains($combined, 'TOILET') || preg_match('/\bLAV\b/i', $combined)) {
            $component = 'lavatory';
            $componentLabel = 'Lavatory';
            $zone = 'aft_lav';
            $zoneLabel = 'Lavatory Area';
        }
        // 2f. Galleys & Doors
        elseif (str_contains($combined, 'FWD GALLEY') || str_contains($combined, 'GALLEY 1') || preg_match('/\bG1\b/i', $combined) || str_contains($combined, 'GALLEY DEPAN') || str_contains($combined, 'L1') || str_contains($combined, 'R1')) {
            $component = 'fwd_galley';
            $componentLabel = 'Forward Galley & Entry L1/R1';
            $zone = 'fwd_galley';
            $zoneLabel = 'Forward Galley & Entry L1/R1';
        } elseif (str_contains($combined, 'AFT GALLEY') || str_contains($combined, 'GALLEY 2') || str_contains($combined, 'GALLEY 4') || preg_match('/\bG2\b/i', $combined) || str_contains($combined, 'GALLEY BELAKANG') || str_contains($combined, 'L2') || str_contains($combined, 'R2')) {
            $component = 'aft_galley';
            $componentLabel = 'Aft Galley & Service L2/R2';
            $zone = 'aft_galley';
            $zoneLabel = 'Aft Galley & Service L2/R2';
        }
        // 2g. Cockpit
        elseif (str_contains($combined, 'COCKPIT') || str_contains($combined, 'FLIGHT DECK') || str_contains($combined, 'PILOT')) {
            $component = 'cockpit';
            $componentLabel = 'Cockpit & Flight Deck';
            $zone = 'cockpit';
            $zoneLabel = 'Cockpit / Flight Deck';
        }
        // 2h. ATR FWD Cargo & Propeller Clearance
        elseif (str_contains($combined, 'CARGO') || str_contains($combined, 'BAGGAGE') || str_contains($combined, 'BAGASI') || str_contains($combined, 'PROP') || str_contains($combined, 'PROPELLER')) {
            $component = 'fwd_cargo';
            $componentLabel = 'FWD Cargo & Propeller';
            $zone = 'fwd_cargo';
            $zoneLabel = 'FWD Cargo & Propeller';
        }
        // 2i. Boeing 737-900ER / MAX 9 Mid-Cabin Emergency Exit Door (Door 3L/3R)
        elseif (str_contains($combined, 'MID EXIT') || str_contains($combined, 'MID-EXIT') || str_contains($combined, 'DOOR 3L') || str_contains($combined, 'DOOR 3R') || str_contains($combined, 'PINTU DARURAT TENGAH')) {
            $component = 'mid_exit';
            $componentLabel = 'Mid-Cabin Exit Door 3L/3R';
            $zone = 'mid_exit';
            $zoneLabel = 'Mid Exit Door (Row 28)';
        }
        // 2j. Airbus A330 Mid-Cabin Lavatories (Doors 2/3)
        elseif (str_contains($combined, 'MID LAV') || str_contains($combined, 'LAV 2') || str_contains($combined, 'LAV 3') || str_contains($combined, 'TOILET TENGAH')) {
            $component = 'mid_lav';
            $componentLabel = 'Mid Lavatories (Doors 2/3)';
            $zone = 'mid_lav';
            $zoneLabel = 'Mid Lavatories';
        }
        // 2k. Overwing Exit
        elseif (str_contains($combined, 'OVERWING') || str_contains($combined, 'EMERGENCY EXIT') || str_contains($combined, 'PINTU DARURAT')) {
            $component = 'overwing';
            $componentLabel = 'Overwing Emergency Exits';
            $zone = 'overwing';
            $zoneLabel = 'Overwing Emergency Exits';
        }
        // 2i. Overhead Bin / Hatrack
        elseif (str_contains($combined, 'OVERHEAD BIN') || str_contains($combined, 'BIN LIGHT') || str_contains($combined, 'HATRACK') || str_contains($combined, 'COMPARTMENT') || str_contains($combined, 'LATCH')) {
            $component = 'overhead_bin';
            $componentLabel = 'Overhead Stowage Bin';
            $zone = 'overhead_bin';
            $zoneLabel = 'Overhead Bin';
        }
        // 2j. Carpet (including specific official panel codes like D1, EFG2, C5, A320-25-0171-xxx, A330-25-0536-xxxx)
        elseif (str_contains($combined, 'CARPET') || str_contains($combined, 'KARPET') || str_contains($combined, 'RUNNER') || str_contains($combined, 'FLOOR COVERING') || str_contains($combined, 'A320-25-0171') || str_contains($combined, 'A330-25-0536') || preg_match('/\bNTF\b/i', $combined)) {
            $component = 'carpet';
            $componentLabel = 'Cabin Carpet & Flooring';
            if (preg_match('/\b(ABC[126]|EFG[125689]|IJK[16]|[A-L](?:1[0-4]|[1-9]))\b/', $combined, $cm)) {
                $panelCode = strtoupper($cm[1]);
                $component = 'carpet_'.strtolower($panelCode);
                $componentLabel = "Carpet Panel {$panelCode}";
            } elseif (str_contains($combined, 'AISLE') || str_contains($combined, 'LORONG')) {
                $component = 'carpet_aisle';
                $componentLabel = 'Carpet Aisle Runner';
            }
            $zone = 'carpet';
            $zoneLabel = 'Carpet & Flooring';
        }

        // 3. Fallback: Check for Business Class keywords or row ranges
        if ($zone === 'general' || $zone === 'lighting' || $zone === 'emergency' || $zone === 'curtain') {
            if (str_contains($combined, 'BUSINESS') || str_contains($combined, 'BISNIS') || str_contains($combined, 'KELAS BISNIS')) {
                if ($zone === 'general') {
                    $zone = 'business';
                    $zoneLabel = 'Business Class (Row 1-3)';
                }
                $component = $component ?: 'business';
                $componentLabel = $componentLabel ?: 'Business Class (Row 1-3)';
            } elseif ($row !== null) {
                if ($row <= 3) {
                    if ($zone === 'general') {
                        $zone = 'business';
                        $zoneLabel = 'Business Class (Row 1-3)';
                    }
                    $component = $component ?: 'business';
                    $componentLabel = $componentLabel ?: 'Business Class (Row 1-3)';
                } elseif ($row <= 12) {
                    if ($zone === 'general') {
                        $zone = 'zone_a';
                        $zoneLabel = 'Zone A (Row 4-12)';
                    }
                } elseif ($row <= 28) {
                    if ($zone === 'general') {
                        $zone = 'zone_b';
                        $zoneLabel = 'Zone B (Row 13-28)';
                    }
                } else {
                    if ($zone === 'general') {
                        $zone = 'zone_c';
                        $zoneLabel = 'Zone C (Row 29+)';
                    }
                }
            }
        }

        return [
            'zone' => $zone,
            'zone_label' => $zoneLabel,
            'seat_no' => $seatNo,
            'row' => $row,
            'col' => $col,
            'component' => $component,
            'component_label' => $componentLabel,
        ];
    }

    public function render()
    {
        $allowedStations = CbmStation::operationalStationsForUser(auth()->user());
        $fleetService = app(AcscFleetService::class);
        $rotationSnapshot = $fleetService->getRotationStatusSnapshot();
        $hasRotation = (bool) ($rotationSnapshot['has_rotation'] ?? false);

        if ($this->region === '') {
            $this->region = AircraftCountryResolver::resolveRegionForUser(auth()->user());
        }
        $activeRegion = strtoupper(trim($this->region));

        $pagedFleet = new LengthAwarePaginator([], 0, 1, 1);
        $fleetOpenStats = [];
        $fleetConditionMap = [];
        $fleetRotationMap = [];
        $regionTabs = [];
        $foreignRegsInRegion = [];
        $isCrossRegionSearch = false;
        $availableAocs = collect();
        $availableTypes = collect();

        if ($this->viewMode === 'list' && Schema::hasTable('aircrafts')) {
            $allMaster = Aircraft::query()
                ->orderBy('registration')
                ->get()
                ->each(function (Aircraft $ac) use ($fleetService, $hasRotation, &$fleetRotationMap): void {
                    $ac->setAttribute('canonical_type', $this->canonicalAircraftType($ac->tipe, $ac->type_raw, $ac->fleet, $ac->variant));
                    $country = AircraftCountryResolver::resolve($ac->registration);
                    $ac->setAttribute('country_code', $country['code']);
                    $ac->setAttribute('country_name', $country['name']);
                    $ac->setAttribute('country_prefix', $country['prefix']);
                    $ac->setAttribute('country_label', $country['label']);

                    $regKey = strtoupper(trim((string) $ac->registration));
                    $resolvedRot = $fleetService->resolveAircraftStatus($regKey, $ac->status);
                    $fleetRotationMap[$regKey] = [
                        ...$resolvedRot,
                        'is_non_rotation' => $hasRotation && $resolvedRot['source'] !== 'rotation',
                    ];
                });

            // Build region tab counts across full master fleet
            $countryBuckets = [];
            foreach ($allMaster as $ac) {
                $cCode = (string) $ac->country_code;
                if (! isset($countryBuckets[$cCode])) {
                    $countryBuckets[$cCode] = [
                        'code' => $cCode,
                        'name' => (string) $ac->country_name,
                        'prefix' => (string) $ac->country_prefix,
                        'label' => (string) $ac->country_label,
                        'count' => 0,
                    ];
                }
                $countryBuckets[$cCode]['count']++;
            }
            $regionTabs = AircraftCountryResolver::sortCountryOptions(array_values($countryBuckets));
            $regionTabs[] = [
                'code' => 'ALL',
                'name' => 'Semua Region',
                'prefix' => '',
                'label' => 'Semua Region',
                'count' => $allMaster->count(),
            ];

            // Ensure activeRegion is valid (if user's default has 0 aircraft and ALL has items, keep ALL or ID tab cleanly)
            $knownCodes = array_column($regionTabs, 'code');
            if (! in_array($activeRegion, $knownCodes, true)) {
                $activeRegion = 'ALL';
                $this->region = 'ALL';
            }

            // Detect foreign-registered aircraft (e.g. 9M/HS) that have open/recent work at stations in activeRegion
            if ($activeRegion !== 'ALL') {
                $foreignRegsInRegion = $this->findForeignRegsWorkedInRegion($activeRegion, $allMaster);
            }
            $foreignLookup = array_flip($foreignRegsInRegion);

            // Filter operator & type dropdown options to active region (unless searching cross-region or ALL)
            $regionFleetForDropdowns = ($activeRegion === 'ALL' || $this->search !== '')
                ? $allMaster
                : $allMaster->filter(fn (Aircraft $ac): bool => $ac->country_code === $activeRegion || ($this->includeForeignInRegion && isset($foreignLookup[strtoupper(trim((string) $ac->registration))])));

            $availableAocs = $regionFleetForDropdowns
                ->pluck('maskapai')
                ->filter(fn ($m): bool => is_string($m) && trim($m) !== '')
                ->unique()
                ->sort()
                ->values();

            $availableTypes = $regionFleetForDropdowns
                ->when($this->filterAoc !== '', fn (Collection $c) => $c->where('maskapai', $this->filterAoc))
                ->pluck('canonical_type')
                ->filter(fn ($t): bool => is_string($t) && trim($t) !== '' && $t !== '-')
                ->unique()
                ->sort()
                ->values();

            if ($this->filterType !== '' && ! $availableTypes->contains($this->filterType)) {
                $this->filterType = '';
            }

            $allFleet = $allMaster;

            // Smart Cross-Region Search: when search query is typed, search across ALL regions so 9M-LRP is found immediately from ID tab
            $searchTrim = trim($this->search);
            if ($searchTrim !== '') {
                $sLow = strtolower($searchTrim);
                $allFleet = $allFleet->filter(function (Aircraft $ac) use ($sLow): bool {
                    return str_contains(strtolower((string) $ac->registration), $sLow)
                        || str_contains(strtolower((string) $ac->tipe), $sLow)
                        || str_contains(strtolower((string) $ac->type_raw), $sLow)
                        || str_contains(strtolower((string) $ac->maskapai), $sLow);
                })->values();

                if ($activeRegion !== 'ALL') {
                    $isCrossRegionSearch = $allFleet->contains(fn (Aircraft $ac): bool => $ac->country_code !== $activeRegion);
                }
            } elseif ($activeRegion !== 'ALL') {
                $allFleet = $allFleet->filter(function (Aircraft $ac) use ($activeRegion, $foreignLookup): bool {
                    if ($ac->country_code === $activeRegion) {
                        return true;
                    }

                    return $this->includeForeignInRegion
                        && isset($foreignLookup[strtoupper(trim((string) $ac->registration))]);
                })->values();
            }

            if ($this->filterAoc !== '') {
                $allFleet = $allFleet->where('maskapai', $this->filterAoc)->values();
            }

            if ($this->filterType !== '') {
                $selectedType = $this->filterType;
                $allFleet = $allFleet->filter(function (Aircraft $ac) use ($selectedType): bool {
                    return $ac->canonical_type === $selectedType
                        || strcasecmp((string) $ac->tipe, $selectedType) === 0
                        || strcasecmp((string) $ac->type_raw, $selectedType) === 0;
                })->values();
            }

            if ($this->filterRotationStatus !== '' && $hasRotation) {
                $rotFilter = $this->filterRotationStatus;
                $allFleet = $allFleet->filter(function (Aircraft $ac) use ($rotFilter, $fleetRotationMap): bool {
                    $regKey = strtoupper(trim((string) $ac->registration));
                    $info = $fleetRotationMap[$regKey] ?? null;
                    if (! $info) {
                        return $rotFilter === 'non_rotation';
                    }
                    $isNonRot = (bool) ($info['is_non_rotation'] ?? false);
                    $code = strtoupper((string) ($info['code'] ?? ''));

                    return match ($rotFilter) {
                        'in_rotation' => ! $isNonRot,
                        'non_rotation' => $isNonRot,
                        'operate' => ! $isNonRot && $code === 'OPERATE',
                        'standby' => ! $isNonRot && in_array($code, ['STBY', 'STANDBY'], true),
                        'aog_maint' => ! $isNonRot && AcscFleetService::isGroundedStatus($code),
                        default => true,
                    };
                })->values();
            }

            $allFleet->each(function (Aircraft $ac) use ($foreignLookup): void {
                $ac->setAttribute('worked_in_region', isset($foreignLookup[strtoupper(trim((string) $ac->registration))]));
            });

            $pagedFleet = \App\Support\ScrollPaginator::fromCollection($allFleet, 36);

            if ($allFleet->isNotEmpty()) {
                $fleetOpenStats = $this->buildFleetOpenStats();
                $fleetConditionMap = app(AircraftConditionScoringService::class)->getCurrentWeekConditionMap();
            }
        } else {
            $availableAocs = Schema::hasTable('aircrafts')
                ? Aircraft::whereNotNull('maskapai')->where('maskapai', '!=', '')->distinct()->orderBy('maskapai')->pluck('maskapai')
                : collect();
            $availableTypes = $this->resolveAvailableTypesForOperator($this->filterAoc);
        }

        $selectedAircraft = null;
        $acscSummary = null;
        $acCondition = null;
        $detailTimeline = collect();
        $windowLabel = 'Semua Riwayat';
        $detailStats = $this->emptyDetailStats();
        $detailModules = collect();
        $detailStations = collect();

        if ($this->viewMode === 'detail' && $this->selectedReg !== '') {
            $reg = strtoupper(trim($this->selectedReg));
            [$startDate, $endDate] = $this->resolveDateWindow($reg);
            $windowLabel = $startDate
                ? ($startDate->format('d M Y').' – '.$endDate->format('d M Y'))
                : 'Semua Riwayat';

            if (Schema::hasTable('aircrafts')) {
                $selectedAircraft = $this->whereRegMatches(Aircraft::query(), 'registration', $reg)->first();
            }
            if (Schema::hasTable('acsc_aircraft_summaries')) {
                $acscSummary = $this->whereRegMatches(AcscAircraftSummary::query(), 'ac_reg', $reg)->first();
            }

            $allRecords = $this->getAircraftDetailTimelineCached($reg, $startDate, $allowedStations);

            $detailStats = $this->computeDetailStats($allRecords);

            $detailModules = $allRecords->pluck('module')->unique()->sort()->values();
            $detailStations = $allRecords->pluck('station')->filter(fn ($s) => $s && $s !== '-')->unique()->sort()->values();

            // 1. Executive Cabin Health Index & Airworthiness Gauge (aligned with AC Surveillance)
            $healthData = $this->resolveSurveillanceAssessment($reg, $acscSummary);
            $acCondition = app(AircraftConditionScoringService::class)->getAircraftBreakdown($reg);

            // 2. Cabin Blueprint Seatmap, Component Map & Functional Zone Defect Map
            $cabinSeatMap = [];
            $cabinZoneStats = [
                'cockpit' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'fwd_galley' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'fwd_lav' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'mid_lav' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'mid_exit' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'fwd_cargo' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'business' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'zone_a' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'zone_b' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'overwing' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'zone_c' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'aft_lav' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'aft_galley' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'lighting' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'emergency' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'curtain' => ['open' => 0, 'closed' => 0, 'total' => 0],
            ];

            $cabinComponentMap = [
                'window_light_lh' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'window_light_rh' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'window_light' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'ceiling_light' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'entry_light_fwd' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'entry_light_aft' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'business' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'curtain_divider' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'curtain_fwd' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'curtain_aft' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'lav_a' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'lav_b' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'lav_c' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'mid_lav' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'mid_exit' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'fwd_cargo' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'fak_fwd' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'fak_aft' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'pob_fwd' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'pob_aft' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'fa1' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'fa2' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'fa3' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'fa4' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'overhead_bin' => ['open' => 0, 'closed' => 0, 'total' => 0],
                'carpet' => ['open' => 0, 'closed' => 0, 'total' => 0],
            ];

            foreach ($allRecords as $r) {
                $z = $r['cabin_zone'] ?? 'general';
                $cmp = $r['cabin_component'] ?? null;
                $isOpen = ($r['state'] === 'open');

                // Tally base zone
                if (isset($cabinZoneStats[$z])) {
                    $cabinZoneStats[$z]['total']++;
                    $isOpen ? $cabinZoneStats[$z]['open']++ : $cabinZoneStats[$z]['closed']++;
                }

                // Tally business class
                if ((isset($r['seat_row']) && $r['seat_row'] >= 1 && $r['seat_row'] <= 3) || $cmp === 'business') {
                    if ($z !== 'business') {
                        $cabinZoneStats['business']['total']++;
                        $isOpen ? $cabinZoneStats['business']['open']++ : $cabinZoneStats['business']['closed']++;
                    }
                }

                // Tally Zone A (inclusive of rows 1-10)
                if (isset($r['seat_row']) && $r['seat_row'] >= 1 && $r['seat_row'] <= 10) {
                    if ($z !== 'zone_a') {
                        $cabinZoneStats['zone_a']['total']++;
                        $isOpen ? $cabinZoneStats['zone_a']['open']++ : $cabinZoneStats['zone_a']['closed']++;
                    }
                }

                // Tally Lighting roll-up
                if (str_contains((string) $cmp, 'light') || $z === 'lighting') {
                    if ($z !== 'lighting') {
                        $cabinZoneStats['lighting']['total']++;
                        $isOpen ? $cabinZoneStats['lighting']['open']++ : $cabinZoneStats['lighting']['closed']++;
                    }
                }

                // Tally Emergency roll-up
                if (in_array($cmp, ['pob', 'pob_fwd', 'pob_aft', 'fak', 'fak_fwd', 'fak_aft', 'emergency_gear'], true) || $z === 'emergency') {
                    if ($z !== 'emergency') {
                        $cabinZoneStats['emergency']['total']++;
                        $isOpen ? $cabinZoneStats['emergency']['open']++ : $cabinZoneStats['emergency']['closed']++;
                    }
                }

                // Tally Curtain roll-up
                if (str_contains((string) $cmp, 'curtain') || $z === 'curtain') {
                    if ($z !== 'curtain') {
                        $cabinZoneStats['curtain']['total']++;
                        $isOpen ? $cabinZoneStats['curtain']['open']++ : $cabinZoneStats['curtain']['closed']++;
                    }
                }

                // Tally Mid Lavatories (A330)
                if ($cmp === 'mid_lav' || $z === 'mid_lav') {
                    if ($z !== 'mid_lav') {
                        $cabinZoneStats['mid_lav']['total']++;
                        $isOpen ? $cabinZoneStats['mid_lav']['open']++ : $cabinZoneStats['mid_lav']['closed']++;
                    }
                }

                // Tally Mid-Cabin Emergency Exit (B739ER)
                if ($cmp === 'mid_exit' || $z === 'mid_exit') {
                    if ($z !== 'mid_exit') {
                        $cabinZoneStats['mid_exit']['total']++;
                        $isOpen ? $cabinZoneStats['mid_exit']['open']++ : $cabinZoneStats['mid_exit']['closed']++;
                    }
                }

                // Tally FWD Cargo (ATR 72)
                if ($cmp === 'fwd_cargo' || $z === 'fwd_cargo') {
                    if ($z !== 'fwd_cargo') {
                        $cabinZoneStats['fwd_cargo']['total']++;
                        $isOpen ? $cabinZoneStats['fwd_cargo']['open']++ : $cabinZoneStats['fwd_cargo']['closed']++;
                    }
                }

                // Tally Component Map
                if ($cmp && isset($cabinComponentMap[$cmp])) {
                    $cabinComponentMap[$cmp]['total']++;
                    $isOpen ? $cabinComponentMap[$cmp]['open']++ : $cabinComponentMap[$cmp]['closed']++;
                }

                if ($cmp === 'window_light_lh' || $cmp === 'window_light_rh') {
                    $cabinComponentMap['window_light']['total']++;
                    $isOpen ? $cabinComponentMap['window_light']['open']++ : $cabinComponentMap['window_light']['closed']++;
                }

                if (! empty($r['seat_no'])) {
                    $s = $r['seat_no'];
                    if (! isset($cabinSeatMap[$s])) {
                        $cabinSeatMap[$s] = [
                            'open' => 0,
                            'closed' => 0,
                            'descriptions' => [],
                        ];
                    }
                    if ($isOpen) {
                        $cabinSeatMap[$s]['open']++;
                    } else {
                        $cabinSeatMap[$s]['closed']++;
                    }
                    $cabinSeatMap[$s]['descriptions'][] = $r['doc_no'].': '.$r['description'];
                }
            }

            // 2b. Exterior Blueprint Heatmap Aggregation (Landing Gear, Fuselage, Empennage, Wings, Powerplant)
            $exteriorGroupStats = [];
            $exteriorAreaMap = [];
            foreach (AircraftExteriorSchema::groups() as $gKey => $gDef) {
                $exteriorGroupStats[$gKey] = ['open' => 0, 'closed' => 0, 'total' => 0, 'painting_open' => 0];
                foreach (array_keys($gDef['areas']) as $aKey) {
                    $exteriorAreaMap[$aKey] = ['open' => 0, 'closed' => 0, 'total' => 0, 'painting_open' => 0];
                }
            }
            foreach ($allRecords as $r) {
                $eGroup = $r['exterior_group'] ?? null;
                $eArea = $r['exterior_area'] ?? null;
                if ($eGroup === null || $eArea === null) {
                    continue;
                }
                $isOpen = ($r['state'] === 'open');
                $isPaint = (bool) ($r['is_painting'] ?? false);

                if (isset($exteriorGroupStats[$eGroup])) {
                    $exteriorGroupStats[$eGroup]['total']++;
                    $isOpen ? $exteriorGroupStats[$eGroup]['open']++ : $exteriorGroupStats[$eGroup]['closed']++;
                    if ($isOpen && $isPaint) {
                        $exteriorGroupStats[$eGroup]['painting_open']++;
                    }
                }
                if (isset($exteriorAreaMap[$eArea])) {
                    $exteriorAreaMap[$eArea]['total']++;
                    $isOpen ? $exteriorAreaMap[$eArea]['open']++ : $exteriorAreaMap[$eArea]['closed']++;
                    if ($isOpen && $isPaint) {
                        $exteriorAreaMap[$eArea]['painting_open']++;
                    }
                }
            }

            // 3. Station Flight & Ground Journey (Chronological Trajectory)
            $stationJourney = $allRecords
                ->filter(fn ($r) => ! empty($r['station']) && $r['station'] !== '-')
                ->sortByDesc('date')
                ->groupBy(fn ($r) => $r['date'].'@'.$r['station'])
                ->map(function ($group) {
                    $first = $group->first();
                    $date = $first['date'];
                    $dateDisplay = $first['date_display'];
                    $station = $first['station'];
                    $korhub = $first['korhub'];
                    $hasOpen = $group->contains('state', 'open');
                    $totalItems = $group->count();
                    $openCount = $group->where('state', 'open')->count();
                    $closedCount = $group->where('state', 'closed')->count();
                    $modules = $group->pluck('module')->unique()->values()->all();
                    $techNames = $group->flatMap(fn ($r) => collect($r['performers'])->pluck('name'))
                        ->filter()->unique()->take(2)->values()->all();

                    return [
                        'date' => $date,
                        'date_display' => $dateDisplay,
                        'station' => $station,
                        'korhub' => $korhub,
                        'has_open' => $hasOpen,
                        'total_items' => $totalItems,
                        'open_count' => $openCount,
                        'closed_count' => $closedCount,
                        'modules' => $modules,
                        'technicians' => $techNames,
                    ];
                })
                ->values()
                ->take(6);

            $detailTimeline = $this->filterDetailTimeline($allRecords);
            $detailStats['filtered_man_hours'] = round((float) $detailTimeline->sum(fn (array $r): float => (float) ($r['man_hour'] ?? 0)), 2);

            $this->renderedTimeline = $detailTimeline->all();

            $allDetailRecordsForClient = $allRecords->map(fn (array $r): array => [
                'uid' => (string) ($r['uid'] ?? ''),
                'date_display' => (string) ($r['date_display'] ?? $r['date'] ?? '-'),
                'module' => (string) ($r['module'] ?? ''),
                'source_label' => (string) ($r['source_label'] ?? 'Daily Report'),
                'source_type' => (string) ($r['source_type'] ?? 'daily'),
                'doc_no' => (string) ($r['doc_no'] ?? '-'),
                'description' => (string) ($r['description'] ?? ''),
                'area' => (string) ($r['area'] ?? ''),
                'part_number' => (string) ($r['part_number'] ?? ''),
                'station' => (string) ($r['station'] ?? '-'),
                'status' => (string) ($r['status'] ?? ''),
                'state' => (string) ($r['state'] ?? 'closed'),
                'seat_no' => strtoupper(trim((string) ($r['seat_no'] ?? ''))),
                'seat_row' => (int) ($r['seat_row'] ?? 0),
                'cabin_zone' => (string) ($r['cabin_zone'] ?? ''),
                'cabin_zone_label' => (string) ($r['cabin_zone_label'] ?? ''),
                'cabin_component' => (string) ($r['cabin_component'] ?? ''),
                'cabin_component_label' => (string) ($r['cabin_component_label'] ?? ''),
                'exterior_group' => (string) ($r['exterior_group'] ?? ''),
                'exterior_group_label' => (string) ($r['exterior_group_label'] ?? ''),
                'exterior_area' => (string) ($r['exterior_area'] ?? ''),
                'exterior_area_label' => (string) ($r['exterior_area_label'] ?? ''),
                'remarks' => (string) ($r['remarks'] ?? ''),
                'performers' => collect($r['performers'] ?? [])->pluck('name')->filter()->take(3)->values()->all(),
            ])->values()->all();
        } else {
            $healthData = null;
            $cabinSeatMap = [];
            $cabinZoneStats = [];
            $cabinComponentMap = [];
            $exteriorGroupStats = [];
            $exteriorAreaMap = [];
            $stationJourney = collect();
            $allDetailRecordsForClient = [];
        }

        $rawDbType = trim((string) ($selectedAircraft?->tipe ?: ($selectedAircraft?->type_raw ?: ($acscSummary?->type ?: ''))));
        $hasKnownDbType = $rawDbType !== '' && $rawDbType !== '-';
        if ($hasKnownDbType && $this->layoutOverride !== '') {
            $this->layoutOverride = '';
        }
        $acType = $hasKnownDbType ? $rawDbType : 'B737-800';
        $activeLayoutType = $hasKnownDbType ? $rawDbType : ($this->layoutOverride !== '' ? $this->layoutOverride : $acType);
        $livery = AircraftLiverySchema::resolve($selectedAircraft?->maskapai, $this->selectedReg ?: null);
        $oemLayout = $this->getAircraftLayoutConfig($activeLayoutType, $livery['aoc'], $this->selectedReg ?: null);
        $carpetLayout = AircraftLopaCarpetSchema::resolveCarpetLayout($oemLayout['family'] ?? 'B738', $oemLayout['airline'] ?? null);

        $carpetPanelStats = [];
        $carpetGeneralStats = ['open' => 0, 'closed' => 0, 'total' => 0];
        foreach ($allDetailRecordsForClient as $rec) {
            $cz = (string) ($rec['cabin_zone'] ?? '');
            $cc = (string) ($rec['cabin_component'] ?? '');
            $descUp = strtoupper(
                (string) ($rec['description'] ?? '').' '.
                (string) ($rec['area'] ?? '').' '.
                (string) ($rec['part_number'] ?? '').' '.
                (string) ($rec['remarks'] ?? '')
            );
            $isCarpet = $cz === 'carpet' || str_starts_with($cc, 'carpet') || str_contains($descUp, 'CARPET') || str_contains($descUp, 'KARPET');
            if (! $isCarpet) {
                continue;
            }
            $isOpen = ($rec['state'] ?? '') === 'open';
            $carpetGeneralStats['total']++;
            if ($isOpen) {
                $carpetGeneralStats['open']++;
            } else {
                $carpetGeneralStats['closed']++;
            }
            foreach ($carpetLayout['panels'] as $p) {
                $pCode = strtoupper((string) $p['code']);
                $pPn = strtoupper((string) $p['pn']);
                $parts = array_filter(explode('/', $pCode));
                $matchedPanel = ($cc === 'carpet_'.strtolower($pCode))
                    || ($pPn !== '' && str_contains($descUp, $pPn));
                if (! $matchedPanel) {
                    foreach ($parts as $tok) {
                        if (preg_match('/\b'.preg_quote($tok, '/').'\b/', $descUp)) {
                            $matchedPanel = true;
                            break;
                        }
                    }
                }
                if ($matchedPanel) {
                    if (! isset($carpetPanelStats[$pCode])) {
                        $carpetPanelStats[$pCode] = ['open' => 0, 'closed' => 0, 'total' => 0];
                    }
                    $carpetPanelStats[$pCode]['total']++;
                    if ($isOpen) {
                        $carpetPanelStats[$pCode]['open']++;
                    } else {
                        $carpetPanelStats[$pCode]['closed']++;
                    }
                }
            }
        }

        $selectedRotationStatus = null;
        $selectedCountry = null;
        if ($this->viewMode === 'detail' && $this->selectedReg !== '') {
            $regKeyDetail = strtoupper(trim($this->selectedReg));
            $resolvedDetailRot = $fleetService->resolveAircraftStatus($regKeyDetail, $selectedAircraft?->status);
            $selectedRotationStatus = [
                ...$resolvedDetailRot,
                'is_non_rotation' => $hasRotation && $resolvedDetailRot['source'] !== 'rotation',
            ];
            $selectedCountry = AircraftCountryResolver::resolve($regKeyDetail);
        }

        $activeRegionMeta = collect($regionTabs)->firstWhere('code', $activeRegion);

        return view('livewire.aircraft.history', [
            'fleetList' => $pagedFleet,
            'fleetOpenStats' => $fleetOpenStats,
            'fleetConditionMap' => $fleetConditionMap,
            'fleetRotationMap' => $fleetRotationMap,
            'rotationSnapshot' => $rotationSnapshot,
            'regionTabs' => $regionTabs,
            'activeRegion' => $activeRegion,
            'activeRegionName' => (string) ($activeRegionMeta['name'] ?? ($activeRegion === 'ALL' ? 'Semua Region' : $activeRegion)),
            'foreignRegsInRegion' => $foreignRegsInRegion,
            'isCrossRegionSearch' => $isCrossRegionSearch,
            'selectedRotationStatus' => $selectedRotationStatus,
            'selectedCountry' => $selectedCountry,
            'availableAocs' => $availableAocs,
            'availableTypes' => $availableTypes,
            'windowLabel' => $windowLabel,
            'selectedAircraft' => $selectedAircraft,
            'acscSummary' => $acscSummary,
            'acCondition' => $acCondition,
            'detailTimeline' => $detailTimeline,
            'detailStats' => $detailStats,
            'detailModules' => $detailModules,
            'detailStations' => $detailStations,
            'healthData' => $healthData,
            'cabinSeatMap' => $cabinSeatMap,
            'cabinZoneStats' => $cabinZoneStats,
            'cabinComponentMap' => $cabinComponentMap,
            'exteriorGroupStats' => $exteriorGroupStats,
            'exteriorAreaMap' => $exteriorAreaMap,
            'stationJourney' => $stationJourney,
            'oemLayout' => $oemLayout,
            'carpetLayout' => $carpetLayout,
            'carpetPanelStats' => $carpetPanelStats,
            'carpetGeneralStats' => $carpetGeneralStats,
            'livery' => $livery,
            'layoutOverride' => $this->layoutOverride,
            'hasKnownDbType' => $hasKnownDbType,
            'acType' => $acType,
            'allDetailRecordsForClient' => $allDetailRecordsForClient,
        ])->layout('components.layouts.app', [
            'title' => $this->viewMode === 'detail' && $this->selectedReg
                ? 'Aircraft History — '.$this->selectedReg
                : 'Aircraft History',
        ]);
    }

    /**
     * Apply active detail view filters (tab, module, station, cabin zone/seat, exterior group/area, search).
     */
    protected function filterDetailTimeline(Collection $allRecords): Collection
    {
        return $allRecords
            ->when($this->activeTab === 'open', fn (Collection $c) => $c->where('state', 'open'))
            ->when($this->activeTab === 'closed', fn (Collection $c) => $c->where('state', 'closed'))
            ->when($this->activeTab === 'findings', fn (Collection $c) => $c->where('is_finding', true))
            ->when($this->activeTab === 'nsrdi_open', fn (Collection $c) => $c->where('module', 'NSRDI')->where('state', 'open'))
            ->when($this->activeTab === 'cml_open', fn (Collection $c) => $c->where('module', 'CML')->where('state', 'open'))
            ->when($this->detailModule !== '', fn (Collection $c) => $c->where('module', strtoupper($this->detailModule)))
            ->when($this->detailStation !== '', fn (Collection $c) => $c->where('station', strtoupper($this->detailStation)))
            ->when($this->detailZone !== '', function (Collection $c) {
                $z = $this->detailZone;

                return $c->filter(function (array $r) use ($z) {
                    if ($z === '' || $z === 'all') {
                        return true;
                    }
                    if ($z === 'business') {
                        return ($r['cabin_zone'] === 'business')
                            || (($r['seat_row'] ?? 0) >= 1 && ($r['seat_row'] ?? 0) <= 3)
                            || (($r['cabin_component'] ?? '') === 'business');
                    }
                    if ($z === 'zone_a') {
                        return ($r['cabin_zone'] === 'zone_a')
                            || ($r['cabin_zone'] === 'business')
                            || (($r['seat_row'] ?? 0) >= 1 && ($r['seat_row'] ?? 0) <= 10);
                    }
                    if ($z === 'zone_b') {
                        return ($r['cabin_zone'] === 'zone_b')
                            || (($r['seat_row'] ?? 0) >= 11 && ($r['seat_row'] ?? 0) <= 20);
                    }
                    if ($z === 'zone_c') {
                        return ($r['cabin_zone'] === 'zone_c')
                            || (($r['seat_row'] ?? 0) >= 21 && ($r['seat_row'] ?? 0) <= 56);
                    }
                    if ($z === 'lighting') {
                        return ($r['cabin_zone'] === 'lighting')
                            || str_contains((string) ($r['cabin_component'] ?? ''), 'light');
                    }
                    if ($z === 'window_light_lh') {
                        return ($r['cabin_component'] ?? '') === 'window_light_lh'
                            || ($r['cabin_component'] ?? '') === 'window_light';
                    }
                    if ($z === 'window_light_rh') {
                        return ($r['cabin_component'] ?? '') === 'window_light_rh'
                            || ($r['cabin_component'] ?? '') === 'window_light';
                    }
                    if ($z === 'ceiling_light') {
                        return ($r['cabin_component'] ?? '') === 'ceiling_light';
                    }
                    if ($z === 'entry_light_fwd') {
                        return ($r['cabin_component'] ?? '') === 'entry_light_fwd'
                            || str_contains((string) ($r['cabin_component'] ?? ''), 'entry_light');
                    }
                    if ($z === 'entry_light_aft') {
                        return ($r['cabin_component'] ?? '') === 'entry_light_aft'
                            || str_contains((string) ($r['cabin_component'] ?? ''), 'entry_light');
                    }
                    if ($z === 'emergency') {
                        return ($r['cabin_zone'] === 'emergency')
                            || in_array(($r['cabin_component'] ?? ''), ['pob', 'pob_fwd', 'pob_aft', 'fak', 'fak_fwd', 'fak_aft', 'emergency_gear'], true);
                    }
                    if ($z === 'fak') {
                        return in_array(($r['cabin_component'] ?? ''), ['fak', 'fak_fwd', 'fak_aft'], true);
                    }
                    if ($z === 'pob') {
                        return in_array(($r['cabin_component'] ?? ''), ['pob', 'pob_fwd', 'pob_aft'], true);
                    }
                    if (in_array($z, ['curtain', 'curtain_divider', 'curtain_fwd', 'curtain_aft'], true)) {
                        return ($r['cabin_zone'] === 'curtain')
                            || str_contains((string) ($r['cabin_component'] ?? ''), 'curtain');
                    }
                    if ($z === 'lav_a') {
                        return ($r['cabin_component'] ?? '') === 'lav_a' || ($r['cabin_zone'] ?? '') === 'fwd_lav';
                    }
                    if ($z === 'lav_b') {
                        return ($r['cabin_component'] ?? '') === 'lav_b' || ($r['cabin_zone'] ?? '') === 'aft_lav';
                    }
                    if ($z === 'lav_c') {
                        return ($r['cabin_component'] ?? '') === 'lav_c' || ($r['cabin_zone'] ?? '') === 'aft_lav';
                    }
                    if ($z === 'aft_lav') {
                        return in_array(($r['cabin_component'] ?? ''), ['lav_b', 'lav_c', 'aft_lav', 'lavatory'], true)
                            || ($r['cabin_zone'] ?? '') === 'aft_lav';
                    }
                    if ($z === 'jumpseat') {
                        return in_array(($r['cabin_component'] ?? ''), ['fa1', 'fa2', 'fa3', 'fa4', 'jumpseat'], true)
                            || ($r['cabin_zone'] ?? '') === 'jumpseat';
                    }
                    if ($z === 'mid_lav') {
                        return ($r['cabin_zone'] === 'mid_lav')
                            || str_contains((string) ($r['cabin_component'] ?? ''), 'mid_lav');
                    }
                    if ($z === 'mid_exit') {
                        return ($r['cabin_zone'] === 'mid_exit')
                            || ($r['cabin_component'] ?? '') === 'mid_exit';
                    }
                    if ($z === 'fwd_cargo') {
                        return ($r['cabin_zone'] === 'fwd_cargo')
                            || ($r['cabin_component'] ?? '') === 'fwd_cargo';
                    }

                    return ($r['cabin_zone'] ?? '') === $z || ($r['cabin_component'] ?? '') === $z;
                });
            })
            ->when($this->detailSeat !== '', fn (Collection $c) => $c->where('seat_no', $this->detailSeat))
            ->when($this->detailExteriorGroup !== '', fn (Collection $c) => $c->where('exterior_group', $this->detailExteriorGroup))
            ->when($this->detailExteriorArea !== '', fn (Collection $c) => $c->where('exterior_area', $this->detailExteriorArea))
            ->when($this->detailSearch !== '', function (Collection $c) {
                $q = strtolower(trim($this->detailSearch));

                return $c->filter(fn (array $r) => str_contains(strtolower((string) $r['doc_no']), $q)
                    || str_contains(strtolower((string) $r['description']), $q)
                    || str_contains(strtolower((string) $r['station']), $q)
                    || str_contains(strtolower((string) $r['performed_by_search']), $q)
                    || str_contains(strtolower((string) $r['category']), $q)
                    || str_contains(strtolower((string) ($r['remarks'] ?? '')), $q));
            })
            ->values();
    }

    /**
     * Resolves LOPA (Layout of Passenger Accommodations) configuration
     * based on Official BAT / Lion / Batik Engineering Drawings + AeroLOPA & SeatMaps.
     *
     * @return array<string, mixed>
     */
    public function getAircraftLayoutConfig(?string $typeRaw, ?string $aoc = null, ?string $registration = null): array
    {
        return AircraftLopaCarpetSchema::resolveLopa($typeRaw, $aoc, $registration);
    }

    /**
     * Build a structured export payload (metadata, summary stats, and filtered timeline)
     * for single-aircraft PDF/Excel summary reports.
     *
     * @return array{
     *     reg: string,
     *     aircraft: ?Aircraft,
     *     acsc_summary: ?AcscAircraftSummary,
     *     health_data: array{
     *         has_surveillance: bool,
     *         score: ?float,
     *         grade: string,
     *         grade_letter: string,
     *         status: string,
     *         color: string,
     *         open_findings: int,
     *         total_findings: int,
     *         open_ict: int,
     *         last_acsc_score: ?float,
     *         last_acsc_grade: ?string,
     *         last_date: ?string,
     *         surveyor: string
     *     },
     *     window_label: string,
     *     period_days: int,
     *     active_tab: string,
     *     module: string,
     *     station: string,
     *     stats: array{
     *         all: int,
     *         open: int,
     *         closed: int,
     *         findings: int,
     *         open_findings: int,
     *         closed_findings: int,
     *         nsrdi_open: int,
     *         cml_open: int,
     *         total_man_hours: float,
     *         open_man_hours: float,
     *         closed_man_hours: float,
     *         nsrdi_open_man_hours: float,
     *         cml_open_man_hours: float,
     *         filtered_man_hours: float
     *     },
     *     records: Collection<int, array<string, mixed>>
     * }
     */
    public function buildExportPayload(
        string $reg,
        int $periodDays = 7,
        string $tab = 'all',
        string $module = '',
        string $station = '',
        ?User $user = null,
    ): array {
        $normalizedReg = strtoupper(trim($reg));
        $this->selectedReg = $normalizedReg;
        $this->periodDays = in_array($periodDays, [0, 7, 14, 30, 90, 365], true) ? $periodDays : max(0, $periodDays);
        $this->activeTab = in_array($tab, ['all', 'open', 'closed', 'findings', 'nsrdi_open', 'cml_open'], true) ? $tab : 'all';
        $this->detailModule = strtoupper(trim($module));
        $this->detailStation = strtoupper(trim($station));

        $allowedStations = CbmStation::operationalStationsForUser($user ?? auth()->user());
        [$startDate, $endDate] = $this->resolveDateWindow($normalizedReg);
        $windowLabel = $startDate
            ? ($startDate->format('d M Y').' - '.$endDate->format('d M Y'))
            : 'Semua Riwayat';

        $aircraft = Schema::hasTable('aircrafts')
            ? $this->whereRegMatches(Aircraft::query(), 'registration', $normalizedReg)->first()
            : null;
        $acscSummary = Schema::hasTable('acsc_aircraft_summaries')
            ? $this->whereRegMatches(AcscAircraftSummary::query(), 'ac_reg', $normalizedReg)->first()
            : null;

        $healthData = $this->resolveSurveillanceAssessment($normalizedReg, $acscSummary);
        $allRecords = $this->buildAircraftDetailTimeline($normalizedReg, $startDate, $allowedStations);
        $filtered = $this->filterDetailTimeline($allRecords);

        return [
            'reg' => $normalizedReg,
            'aircraft' => $aircraft,
            'acsc_summary' => $acscSummary,
            'health_data' => $healthData,
            'window_label' => $windowLabel,
            'period_days' => $this->periodDays,
            'active_tab' => $this->activeTab,
            'module' => $this->detailModule,
            'station' => $this->detailStation,
            'stats' => $this->computeDetailStats($allRecords, $filtered),
            'records' => $filtered,
        ];
    }

    /**
     * @return array{
     *     all: int,
     *     open: int,
     *     closed: int,
     *     findings: int,
     *     open_findings: int,
     *     closed_findings: int,
     *     nsrdi_open: int,
     *     cml_open: int,
     *     total_man_hours: float,
     *     open_man_hours: float,
     *     closed_man_hours: float,
     *     nsrdi_open_man_hours: float,
     *     cml_open_man_hours: float,
     *     filtered_man_hours: float
     * }
     */
    private function emptyDetailStats(): array
    {
        return [
            'all' => 0,
            'open' => 0,
            'closed' => 0,
            'findings' => 0,
            'open_findings' => 0,
            'closed_findings' => 0,
            'nsrdi_open' => 0,
            'cml_open' => 0,
            'total_man_hours' => 0.0,
            'open_man_hours' => 0.0,
            'closed_man_hours' => 0.0,
            'nsrdi_open_man_hours' => 0.0,
            'cml_open_man_hours' => 0.0,
            'filtered_man_hours' => 0.0,
        ];
    }

    /**
     * Compute counts and man-hour aggregates for the aircraft detail timeline.
     *
     * @param  Collection<int, array<string, mixed>>  $allRecords
     * @param  ?Collection<int, array<string, mixed>>  $filteredRecords
     * @return array{
     *     all: int,
     *     open: int,
     *     closed: int,
     *     findings: int,
     *     open_findings: int,
     *     closed_findings: int,
     *     nsrdi_open: int,
     *     cml_open: int,
     *     total_man_hours: float,
     *     open_man_hours: float,
     *     closed_man_hours: float,
     *     nsrdi_open_man_hours: float,
     *     cml_open_man_hours: float,
     *     filtered_man_hours: float
     * }
     */
    private function computeDetailStats(Collection $allRecords, ?Collection $filteredRecords = null): array
    {
        $sumMh = static fn (Collection $rows): float => round((float) $rows->sum(fn (array $r): float => (float) ($r['man_hour'] ?? 0)), 2);

        $openRecords = $allRecords->where('state', 'open');
        $closedRecords = $allRecords->where('state', 'closed');
        $findingRecords = $allRecords->where('is_finding', true);
        $nsrdiOpen = $openRecords->where('module', 'NSRDI');
        $cmlOpen = $openRecords->where('module', 'CML');

        return [
            'all' => $allRecords->count(),
            'open' => $openRecords->count(),
            'closed' => $closedRecords->count(),
            'findings' => $findingRecords->count(),
            'open_findings' => $findingRecords->where('state', 'open')->count(),
            'closed_findings' => $findingRecords->where('state', 'closed')->count(),
            'nsrdi_open' => $nsrdiOpen->count(),
            'cml_open' => $cmlOpen->count(),
            'total_man_hours' => $sumMh($allRecords),
            'open_man_hours' => $sumMh($openRecords),
            'closed_man_hours' => $sumMh($closedRecords),
            'nsrdi_open_man_hours' => $sumMh($nsrdiOpen),
            'cml_open_man_hours' => $sumMh($cmlOpen),
            'filtered_man_hours' => $sumMh($filteredRecords ?? $allRecords),
        ];
    }

    /**
     * Aggregate NSRDI Open, CML Open counts and logged Man Hours per aircraft registration.
     *
     * @return array<string, array{nsrdi_open: int, cml_open: int, total_mh: float}>
     */
    private function buildFleetOpenStats(): array
    {
        $stats = [];
        $closedInSql = "'CLOSED','CLOSE','DONE','COMPLETED','COMPLETE','SELESAI','PASS','PASSED','SERVICEABLE','RESOLVED','OK','FINISHED','CLEARED'";

        $ensure = static function (string $reg) use (&$stats): void {
            if (! isset($stats[$reg])) {
                $stats[$reg] = ['nsrdi_open' => 0, 'cml_open' => 0, 'total_mh' => 0.0];
            }
        };

        if (Schema::hasTable('nsrdi_logs')) {
            $nsrdiAgg = DB::table('nsrdi_logs')
                ->whereNotNull('aircraft_registration')
                ->whereRaw("TRIM(aircraft_registration) != ''")
                ->selectRaw("UPPER(TRIM(aircraft_registration)) as reg_key, SUM(CASE WHEN UPPER(TRIM(COALESCE(status, ''))) NOT IN ({$closedInSql}) THEN 1 ELSE 0 END) as open_cnt, COALESCE(SUM(man_hour), 0) as sum_mh")
                ->groupBy('reg_key')
                ->get();

            foreach ($nsrdiAgg as $row) {
                $regKey = (string) $row->reg_key;
                $ensure($regKey);
                $stats[$regKey]['nsrdi_open'] += (int) $row->open_cnt;
                $stats[$regKey]['total_mh'] = round($stats[$regKey]['total_mh'] + (float) $row->sum_mh, 2);
            }
        }

        if (Schema::hasTable('cml_logs')) {
            $cmlAgg = DB::table('cml_logs')
                ->whereNotNull('aircraft_registration')
                ->whereRaw("TRIM(aircraft_registration) != ''")
                ->selectRaw("UPPER(TRIM(aircraft_registration)) as reg_key, SUM(CASE WHEN UPPER(TRIM(COALESCE(kind, 'CML'))) != 'DBI' AND TRIM(COALESCE(status, '')) != '' AND UPPER(TRIM(COALESCE(status, ''))) NOT IN ({$closedInSql}) THEN 1 ELSE 0 END) as open_cnt, COALESCE(SUM(man_hour), 0) as sum_mh")
                ->groupBy('reg_key')
                ->get();

            foreach ($cmlAgg as $row) {
                $regKey = (string) $row->reg_key;
                $ensure($regKey);
                $stats[$regKey]['cml_open'] += (int) $row->open_cnt;
                $stats[$regKey]['total_mh'] = round($stats[$regKey]['total_mh'] + (float) $row->sum_mh, 2);
            }
        }

        foreach (['wo_logs', 'dmi_logs'] as $tbl) {
            if (! Schema::hasTable($tbl)) {
                continue;
            }
            $mhRows = DB::table($tbl)
                ->whereNotNull('aircraft_registration')
                ->whereNotNull('man_hour')
                ->whereRaw("TRIM(aircraft_registration) != ''")
                ->selectRaw('UPPER(TRIM(aircraft_registration)) as reg_key, COALESCE(SUM(man_hour), 0) as sum_mh')
                ->groupBy('reg_key')
                ->get();

            foreach ($mhRows as $row) {
                $regKey = (string) $row->reg_key;
                $ensure($regKey);
                $stats[$regKey]['total_mh'] = round($stats[$regKey]['total_mh'] + (float) $row->sum_mh, 2);
            }
        }

        return $stats;
    }

    /**
     * Find foreign-registered aircraft (outside $regionCode) that have open items
     * or recent activity (last 30 days) at stations belonging to $regionCode.
     *
     * @param  Collection<int, Aircraft>  $allMasterFleet
     * @return array<int, string>
     */
    private function findForeignRegsWorkedInRegion(string $regionCode, Collection $allMasterFleet): array
    {
        $regionStations = AircraftCountryResolver::stationsForRegion($regionCode);
        if ($regionStations === []) {
            return [];
        }

        $masterForeignByNorm = [];
        foreach ($allMasterFleet as $ac) {
            if ((string) $ac->country_code === $regionCode) {
                continue;
            }
            $norm = IctFindingMatcher::normalizeRegistration((string) $ac->registration);
            if ($norm !== '') {
                $masterForeignByNorm[$norm] = strtoupper(trim((string) $ac->registration));
            }
        }

        if ($masterForeignByNorm === []) {
            return [];
        }

        $closedInSql = "'CLOSED','CLOSE','DONE','COMPLETED','COMPLETE','SELESAI','PASS','PASSED','SERVICEABLE','RESOLVED','OK','FINISHED','CLEARED'";
        $since = now()->subDays(30)->toDateString();
        $found = [];

        $sources = [
            ['table' => 'nsrdi_logs', 'staExpr' => "UPPER(TRIM(COALESCE(NULLIF(act_station, ''), NULLIF(plan_station, ''), '')))", 'hasStatus' => true],
            ['table' => 'cml_logs', 'staExpr' => "UPPER(TRIM(COALESCE(station, '')))", 'hasStatus' => true],
            ['table' => 'wo_logs', 'staExpr' => "UPPER(TRIM(COALESCE(NULLIF(act_station, ''), NULLIF(plan_station, ''), '')))", 'hasStatus' => true],
            ['table' => 'aircraft_cleanings', 'staExpr' => "UPPER(TRIM(COALESCE(station, '')))", 'hasStatus' => false],
        ];

        $placeholders = implode(', ', array_fill(0, count($regionStations), '?'));

        foreach ($sources as $src) {
            if (! Schema::hasTable($src['table'])) {
                continue;
            }

            $q = DB::table($src['table'])
                ->whereNotNull('aircraft_registration')
                ->whereRaw("TRIM(aircraft_registration) != ''")
                ->whereRaw("{$src['staExpr']} IN ({$placeholders})", $regionStations);

            if ($src['hasStatus']) {
                $q->where(function ($w) use ($since, $closedInSql): void {
                    $w->whereDate('date', '>=', $since)
                        ->orWhereRaw("UPPER(TRIM(COALESCE(status, ''))) NOT IN ({$closedInSql})");
                });
            } else {
                $q->whereDate('date', '>=', $since);
            }

            $regs = $q->distinct()->pluck('aircraft_registration');
            foreach ($regs as $rawReg) {
                $norm = IctFindingMatcher::normalizeRegistration((string) $rawReg);
                if ($norm !== '' && isset($masterForeignByNorm[$norm])) {
                    $found[$masterForeignByNorm[$norm]] = $masterForeignByNorm[$norm];
                }
            }
        }

        $list = array_values($found);
        sort($list);

        return $list;
    }

    private function formatTimeValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '' || $trimmed === '-') {
            return null;
        }

        if (is_numeric($trimmed)) {
            $num = (float) $trimmed;
            if ($num >= 0 && $num < 1) {
                $mins = (int) round($num * 1440) % 1440;

                return sprintf('%02d:%02d', intdiv($mins, 60), $mins % 60);
            }

            if ($num >= 25000 && $num < 70000 && fmod($num, 1) > 0) {
                $mins = (int) round(fmod($num, 1) * 1440) % 1440;

                return sprintf('%02d:%02d', intdiv($mins, 60), $mins % 60);
            }
        }

        if (preg_match('/^(\d{1,2})[:.](\d{2})(?::\d{2})?$/', $trimmed, $m)) {
            $hours = (int) $m[1];
            $minutes = (int) $m[2];
            if ($hours >= 0 && $hours <= 23 && $minutes >= 0 && $minutes <= 59) {
                return sprintf('%02d:%02d', $hours, $minutes);
            }
        }

        return $trimmed;
    }
}
