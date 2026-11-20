<?php

namespace App\Services\Acsc;

use App\Models\Aircraft;

class AcscFleetService
{
    public const AOC_LIST = ['LION AIR', 'BATIK AIR', 'SUPER AIR JET', 'WINGS AIR'];

    public const GROUNDED_STATUSES = ['AOG', 'MAINTENANCE'];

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

    public function isGrounded(?string $status): bool
    {
        if (! $status) {
            return false;
        }
        $st = strtoupper(trim($status));

        return in_array($st, self::GROUNDED_STATUSES, true);
    }

    /**
     * Get active fleet grouped by AOC.
     *
     * @return array<string, array<int, array{reg: string, operator: string, type: string, status: string}>>
     */
    public function getActiveFleetByAoc(): array
    {
        $byAoc = [];
        foreach (self::AOC_LIST as $aoc) {
            $byAoc[$aoc] = [];
        }

        $aircrafts = Aircraft::all();
        foreach ($aircrafts as $a) {
            if ($this->isGrounded($a->status)) {
                continue;
            }
            $aoc = $this->getAocGroup($a->maskapai);
            if ($aoc && isset($byAoc[$aoc])) {
                $byAoc[$aoc][] = [
                    'reg' => $a->registration,
                    'operator' => $a->maskapai,
                    'type' => $a->tipe ?? $a->type_raw ?? '',
                    'status' => $a->status ?? 'Aktif',
                ];
            }
        }

        return $byAoc;
    }

    /**
     * Get grounded (AOG / Maintenance) fleet grouped by AOC.
     *
     * @return array<string, array<int, array{reg: string, operator: string, type: string, status: string}>>
     */
    public function getGroundedFleetByAoc(): array
    {
        $byAoc = [];
        foreach (self::AOC_LIST as $aoc) {
            $byAoc[$aoc] = [];
        }

        $aircrafts = Aircraft::all();
        foreach ($aircrafts as $a) {
            if (! $this->isGrounded($a->status)) {
                continue;
            }
            $aoc = $this->getAocGroup($a->maskapai);
            if ($aoc && isset($byAoc[$aoc])) {
                $byAoc[$aoc][] = [
                    'reg' => $a->registration,
                    'operator' => $a->maskapai,
                    'type' => $a->tipe ?? $a->type_raw ?? '',
                    'status' => $a->status,
                ];
            }
        }

        return $byAoc;
    }
}
