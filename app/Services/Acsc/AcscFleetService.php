<?php

namespace App\Services\Acsc;

use App\Models\AcscInspection;
use App\Models\Aircraft;
use App\Services\Ict\IctFindingMatcher;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AcscFleetService
{
    public const AOC_LIST = ['LION AIR', 'BATIK AIR', 'SUPER AIR JET', 'WINGS AIR'];

    public const GROUNDED_STATUSES = ['AOG', 'MAINTENANCE', 'GROUNDED', 'DEREG', 'NON-AKTIF', 'PARKED', 'STORED'];

    /** @var \Illuminate\Database\Eloquent\Collection<int, Aircraft>|null */
    private ?\Illuminate\Database\Eloquent\Collection $aircraftCache = null;

    /** @var array<string, array<string, mixed>>|null */
    private ?array $resolvedStatusMapCache = null;

    /** @var array<string, array<int, array<string, mixed>>>|null */
    private ?array $activeFleetByAocCache = null;

    /** @var array<string, array<int, array<string, mixed>>>|null */
    private ?array $groundedFleetByAocCache = null;

    public function __construct(
        protected AcscRotationStatusService $rotationStatusService,
    ) {}

    public function clearMemoryCache(): void
    {
        $this->aircraftCache = null;
        $this->resolvedStatusMapCache = null;
        $this->activeFleetByAocCache = null;
        $this->groundedFleetByAocCache = null;
        $this->rotationStatusService->clearMemoryCache();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Aircraft>
     */
    private function allAircraft(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->aircraftCache ??= Aircraft::query()
            ->get(['registration', 'maskapai', 'tipe', 'type_raw', 'status']);
    }

    /**
     * Map operator/maskapai string to one of the 4 core AOCs, or null if outside.
     */
    public function getAocGroup(?string $operator): ?string
    {
        if (! $operator) {
            return null;
        }
        $op = strtoupper(trim($operator));
        if (str_starts_with($op, 'LION AIR')) {
            return 'LION AIR';
        }
        if (str_starts_with($op, 'BATIK AIR')) {
            return 'BATIK AIR';
        }
        if (str_starts_with($op, 'SUPER AIR JET') || str_starts_with($op, 'SAJ')) {
            return 'SUPER AIR JET';
        }
        if (str_starts_with($op, 'WINGS AIR')) {
            return 'WINGS AIR';
        }

        return null;
    }

    public static function isGroundedStatus(?string $status): bool
    {
        if (! $status) {
            return false;
        }
        $st = strtoupper(trim($status));

        return in_array($st, self::GROUNDED_STATUSES, true);
    }

    public function isGrounded(?string $status): bool
    {
        return self::isGroundedStatus($status);
    }

    /**
     * Return snapshot metadata and statuses from the latest AC Rotation workbook(s).
     *
     * @return array{
     *     has_rotation: bool,
     *     latest_date: ?string,
     *     rotations: array<int, array{id: int, title: string, scope: string, date: string}>,
     *     statuses: array<string, array<string, mixed>>,
     *     statuses_norm: array<string, string>,
     *     tracked_count: int
     * }
     */
    public function getRotationStatusSnapshot(): array
    {
        return $this->rotationStatusService->getSnapshot();
    }

    /**
     * Resolve live operational status for a single registration with Master Fleet fallback.
     *
     * @return array{
     *     status: string,
     *     code: string,
     *     is_grounded: bool,
     *     station: string,
     *     route: string,
     *     remarks: string,
     *     flight_count: int,
     *     rotation_id: ?int,
     *     rotation_date: ?string,
     *     rotation_title: ?string,
     *     source: string
     * }
     */
    public function resolveAircraftStatus(string $registration, ?string $fallbackStatus = 'Aktif'): array
    {
        return $this->rotationStatusService->resolveForAircraft($registration, $fallbackStatus);
    }

    /**
     * Return resolved status info for every aircraft in Master Fleet keyed by uppercase registration.
     *
     * @return array<string, array{
     *     status: string,
     *     code: string,
     *     is_grounded: bool,
     *     station: string,
     *     route: string,
     *     remarks: string,
     *     flight_count: int,
     *     rotation_id: ?int,
     *     rotation_date: ?string,
     *     rotation_title: ?string,
     *     source: string
     * }>
     */
    public function getResolvedStatusMap(): array
    {
        if ($this->resolvedStatusMapCache !== null) {
            return $this->resolvedStatusMapCache;
        }

        $map = [];
        foreach ($this->allAircraft() as $a) {
            $regKey = strtoupper(trim((string) $a->registration));
            if ($regKey === '') {
                continue;
            }
            $map[$regKey] = $this->rotationStatusService->resolveForAircraft($regKey, $a->status);
        }

        return $this->resolvedStatusMapCache = $map;
    }

    /**
     * Determine whether an aircraft registration appears in the active AC Rotation snapshot.
     */
    public function isTrackedInRotation(string $registration): bool
    {
        $snapshot = $this->rotationStatusService->getSnapshot();
        if (! $snapshot['has_rotation']) {
            return false;
        }

        $regUpper = strtoupper(trim($registration));
        if ($regUpper === '') {
            return false;
        }

        if (isset($snapshot['statuses'][$regUpper])) {
            return true;
        }

        $norm = IctFindingMatcher::normalizeRegistration($regUpper);

        return $norm !== '' && isset($snapshot['statuses_norm'][$norm]);
    }

    /**
     * Sorted list of aircraft registrations available for AC Surveillance Input / Plan dropdowns.
     * When AC Rotation exists, strictly returns rotated aircraft; otherwise falls back to Master Fleet.
     *
     * @return array<int, string>
     */
    public function getRotationRegistrations(): array
    {
        $snapshot = $this->rotationStatusService->getSnapshot();
        if (! $snapshot['has_rotation']) {
            return $this->allAircraft()
                ->pluck('registration')
                ->filter()
                ->map(static fn ($r): string => strtoupper(trim((string) $r)))
                ->unique()
                ->sort()
                ->values()
                ->all();
        }

        $regs = [];
        foreach (array_keys($snapshot['statuses']) as $regKey) {
            $clean = strtoupper(trim((string) $regKey));
            if ($clean !== '') {
                $regs[$clean] = $clean;
            }
        }

        $sorted = array_values($regs);
        sort($sorted);

        return $sorted;
    }

    /**
     * Get active fleet (Operate, Standby, Aktif) grouped by AOC.
     * When an AC Rotation snapshot exists, only aircraft listed in the rotation are included.
     *
     * @return array<string, array<int, array{reg: string, operator: string, type: string, status: string, status_code: string, status_source: string, station: string, route: string, remarks: string, flight_count: int, rotation_date: ?string}>>
     */
    public function getActiveFleetByAoc(): array
    {
        if ($this->activeFleetByAocCache !== null) {
            return $this->activeFleetByAocCache;
        }

        $byAoc = [];
        foreach (self::AOC_LIST as $aoc) {
            $byAoc[$aoc] = [];
        }

        $snapshot = $this->rotationStatusService->getSnapshot();
        $hasRotation = (bool) ($snapshot['has_rotation'] ?? false);

        $aircrafts = $this->allAircraft();
        foreach ($aircrafts as $a) {
            $resolved = $this->rotationStatusService->resolveForAircraft($a->registration, $a->status);
            if ($hasRotation && $resolved['source'] !== 'rotation') {
                continue;
            }
            if ($this->isGrounded($resolved['status'])) {
                continue;
            }
            $aoc = $this->getAocGroup($a->maskapai);
            if ($aoc && isset($byAoc[$aoc])) {
                $byAoc[$aoc][] = [
                    'reg' => $a->registration,
                    'operator' => $a->maskapai,
                    'type' => $a->tipe ?? $a->type_raw ?? '',
                    'status' => $resolved['status'],
                    'status_code' => $resolved['code'],
                    'status_source' => $resolved['source'],
                    'station' => $resolved['station'],
                    'route' => $resolved['route'],
                    'remarks' => $resolved['remarks'],
                    'flight_count' => $resolved['flight_count'],
                    'rotation_date' => $resolved['rotation_date'],
                ];
            }
        }

        return $this->activeFleetByAocCache = $byAoc;
    }

    /**
     * Get grounded (AOG / Maintenance / Grounded / Dereg / Non-Aktif / Parked / Stored) fleet grouped by AOC.
     * When an AC Rotation snapshot exists, only aircraft listed in the rotation are included.
     *
     * @return array<string, array<int, array{reg: string, operator: string, type: string, status: string, status_code: string, status_source: string, station: string, route: string, remarks: string, flight_count: int, rotation_date: ?string}>>
     */
    public function getGroundedFleetByAoc(): array
    {
        if ($this->groundedFleetByAocCache !== null) {
            return $this->groundedFleetByAocCache;
        }

        $byAoc = [];
        foreach (self::AOC_LIST as $aoc) {
            $byAoc[$aoc] = [];
        }

        $snapshot = $this->rotationStatusService->getSnapshot();
        $hasRotation = (bool) ($snapshot['has_rotation'] ?? false);

        $aircrafts = $this->allAircraft();
        foreach ($aircrafts as $a) {
            $resolved = $this->rotationStatusService->resolveForAircraft($a->registration, $a->status);
            if ($hasRotation && $resolved['source'] !== 'rotation') {
                continue;
            }
            if (! $this->isGrounded($resolved['status'])) {
                continue;
            }
            $aoc = $this->getAocGroup($a->maskapai);
            if ($aoc && isset($byAoc[$aoc])) {
                $byAoc[$aoc][] = [
                    'reg' => $a->registration,
                    'operator' => $a->maskapai,
                    'type' => $a->tipe ?? $a->type_raw ?? '',
                    'status' => $resolved['status'],
                    'status_code' => $resolved['code'],
                    'status_source' => $resolved['source'],
                    'station' => $resolved['station'],
                    'route' => $resolved['route'],
                    'remarks' => $resolved['remarks'],
                    'flight_count' => $resolved['flight_count'],
                    'rotation_date' => $resolved['rotation_date'],
                ];
            }
        }

        return $this->groundedFleetByAocCache = $byAoc;
    }

    /**
     * Lightweight count of core-AOC Master Fleet aircraft not present in the active AC Rotation.
     */
    public function countNonRotationFleet(): int
    {
        $snapshot = $this->rotationStatusService->getSnapshot();
        if (! $snapshot['has_rotation']) {
            return 0;
        }

        $count = 0;
        foreach ($this->allAircraft() as $a) {
            if ($this->getAocGroup($a->maskapai) === null) {
                continue;
            }
            $resolved = $this->rotationStatusService->resolveForAircraft($a->registration, $a->status);
            if ($resolved['source'] !== 'rotation') {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Aircraft in Master Fleet (4 core AOCs) that do not appear in the active AC Rotation workbook,
     * enriched with batched last-inspection and last-activity dates (zero N+1 queries).
     *
     * @return array<int, array{
     *     id: int,
     *     reg: string,
     *     operator: string,
     *     aoc: string,
     *     type: string,
     *     status: string,
     *     last_inspection_date: ?string,
     *     last_activity_date: ?string,
     *     idle_days: ?int,
     *     idle_label: string
     * }>
     */
    public function getNonRotationFleet(string $search = '', string $aocFilter = ''): array
    {
        $snapshot = $this->rotationStatusService->getSnapshot();
        if (! $snapshot['has_rotation']) {
            return [];
        }

        $rows = Aircraft::query()
            ->orderBy('registration')
            ->get(['id', 'registration', 'maskapai', 'tipe', 'type_raw', 'status']);

        $searchNorm = strtoupper(trim($search));
        $aocNorm = strtoupper(trim($aocFilter));

        $candidates = [];
        foreach ($rows as $a) {
            $aoc = $this->getAocGroup($a->maskapai);
            if ($aoc === null) {
                continue;
            }

            $resolved = $this->rotationStatusService->resolveForAircraft($a->registration, $a->status);
            if ($resolved['source'] === 'rotation') {
                continue;
            }

            if ($aocNorm !== '' && $aoc !== $aocNorm) {
                continue;
            }

            $reg = strtoupper(trim((string) $a->registration));
            $type = trim((string) ($a->tipe ?: ($a->type_raw ?: '-')));
            $op = trim((string) ($a->maskapai ?: $aoc));

            if (
                $searchNorm !== ''
                && ! str_contains($reg, $searchNorm)
                && ! str_contains(strtoupper($type), $searchNorm)
                && ! str_contains(strtoupper($op), $searchNorm)
            ) {
                continue;
            }

            $candidates[] = [
                'id' => (int) $a->id,
                'reg' => $reg,
                'reg_norm' => IctFindingMatcher::normalizeRegistration($reg),
                'operator' => $op,
                'aoc' => $aoc,
                'type' => $type,
                'status' => trim((string) ($a->status ?: 'Aktif')),
            ];
        }

        if ($candidates === []) {
            return [];
        }

        // Batched lookup: last ACSC inspection date per normalized registration
        $lastInspByNorm = [];
        if (Schema::hasTable('acsc_inspections')) {
            $inspAgg = AcscInspection::query()
                ->selectRaw('ac_reg, MAX(date) as max_date')
                ->groupBy('ac_reg')
                ->get();
            foreach ($inspAgg as $item) {
                $norm = IctFindingMatcher::normalizeRegistration((string) $item->ac_reg);
                $d = $item->max_date ? substr((string) $item->max_date, 0, 10) : null;
                if ($norm !== '' && $d && (! isset($lastInspByNorm[$norm]) || $d > $lastInspByNorm[$norm])) {
                    $lastInspByNorm[$norm] = $d;
                }
            }
        }

        // Batched lookup: last operational log date per normalized registration
        $lastActivityByNorm = $lastInspByNorm;
        foreach ([
            ['table' => 'wo_logs', 'reg' => 'aircraft_registration', 'date' => 'date'],
            ['table' => 'cml_logs', 'reg' => 'aircraft_registration', 'date' => 'date'],
            ['table' => 'aircraft_cleanings', 'reg' => 'aircraft_registration', 'date' => 'date'],
        ] as $src) {
            if (! Schema::hasTable($src['table'])) {
                continue;
            }
            $agg = DB::table($src['table'])
                ->whereNotNull($src['reg'])
                ->whereRaw("TRIM({$src['reg']}) != ''")
                ->selectRaw("{$src['reg']} as reg_val, MAX({$src['date']}) as max_date")
                ->groupBy($src['reg'])
                ->get();
            foreach ($agg as $row) {
                $norm = IctFindingMatcher::normalizeRegistration((string) $row->reg_val);
                $d = $row->max_date ? substr((string) $row->max_date, 0, 10) : null;
                if ($norm !== '' && $d && (! isset($lastActivityByNorm[$norm]) || $d > $lastActivityByNorm[$norm])) {
                    $lastActivityByNorm[$norm] = $d;
                }
            }
        }

        $today = Carbon::today();
        $result = [];
        foreach ($candidates as $c) {
            $norm = $c['reg_norm'];
            $lastInsp = $lastInspByNorm[$norm] ?? null;
            $lastAct = $lastActivityByNorm[$norm] ?? null;
            $idleDays = null;
            $idleLabel = 'Belum ada log';

            if ($lastAct !== null) {
                try {
                    $idleDays = max(0, (int) Carbon::parse($lastAct)->startOfDay()->diffInDays($today, false));
                    if ($idleDays >= 60) {
                        $months = (int) floor($idleDays / 30);
                        $idleLabel = "{$months} bulan lalu ({$idleDays} hr)";
                    } elseif ($idleDays === 0) {
                        $idleLabel = 'Hari ini';
                    } else {
                        $idleLabel = "{$idleDays} hari lalu";
                    }
                } catch (\Throwable) {
                    $idleLabel = $lastAct;
                }
            }

            $result[] = [
                'id' => $c['id'],
                'reg' => $c['reg'],
                'operator' => $c['operator'],
                'aoc' => $c['aoc'],
                'type' => $c['type'],
                'status' => $c['status'],
                'last_inspection_date' => $lastInsp,
                'last_activity_date' => $lastAct,
                'idle_days' => $idleDays,
                'idle_label' => $idleLabel,
            ];
        }

        return $result;
    }
}
