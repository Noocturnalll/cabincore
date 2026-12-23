<?php

namespace App\Services\Acsc;

use App\Models\Aircraft;

class AcscFleetService
{
    public const AOC_LIST = ['LION AIR', 'BATIK AIR', 'SUPER AIR JET', 'WINGS AIR'];

    public const GROUNDED_STATUSES = ['AOG', 'MAINTENANCE', 'GROUNDED', 'DEREG', 'NON-AKTIF', 'PARKED', 'STORED'];

    /** @var \Illuminate\Database\Eloquent\Collection<int, Aircraft>|null */
    private ?\Illuminate\Database\Eloquent\Collection $aircraftCache = null;

    public function __construct(
        protected AcscRotationStatusService $rotationStatusService,
    ) {}

    public function clearMemoryCache(): void
    {
        $this->aircraftCache = null;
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
        $map = [];
        foreach ($this->allAircraft() as $a) {
            $regKey = strtoupper(trim((string) $a->registration));
            if ($regKey === '') {
                continue;
            }
            $map[$regKey] = $this->rotationStatusService->resolveForAircraft($regKey, $a->status);
        }

        return $map;
    }

    /**
     * Get active fleet (Operate, Standby, Aktif) grouped by AOC.
     *
     * @return array<string, array<int, array{reg: string, operator: string, type: string, status: string, status_code: string, status_source: string, station: string, route: string, remarks: string, flight_count: int, rotation_date: ?string}>>
     */
    public function getActiveFleetByAoc(): array
    {
        $byAoc = [];
        foreach (self::AOC_LIST as $aoc) {
            $byAoc[$aoc] = [];
        }

        $aircrafts = $this->allAircraft();
        foreach ($aircrafts as $a) {
            $resolved = $this->rotationStatusService->resolveForAircraft($a->registration, $a->status);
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

        return $byAoc;
    }

    /**
     * Get grounded (AOG / Maintenance / Grounded / Dereg / Non-Aktif / Parked / Stored) fleet grouped by AOC.
     *
     * @return array<string, array<int, array{reg: string, operator: string, type: string, status: string, status_code: string, status_source: string, station: string, route: string, remarks: string, flight_count: int, rotation_date: ?string}>>
     */
    public function getGroundedFleetByAoc(): array
    {
        $byAoc = [];
        foreach (self::AOC_LIST as $aoc) {
            $byAoc[$aoc] = [];
        }

        $aircrafts = $this->allAircraft();
        foreach ($aircrafts as $a) {
            $resolved = $this->rotationStatusService->resolveForAircraft($a->registration, $a->status);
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

        return $byAoc;
    }
}
