<?php

namespace App\Services\Capacity;

use App\Models\AocStationCapacity;
use App\Models\CapacitySnapshot;
use App\Models\CapacityTarget;
use Carbon\Carbon;

class CapacitySnapshotService
{
    /**
     * Capture or freeze a snapshot for a specific date, station, and AOC.
     * Once recorded, historical dates will strictly use this snapshot.
     */
    public function captureDailySnapshot(
        string|Carbon $date,
        string $station = 'CGK',
        string $aoc = 'JT',
        ?int $overrideClosed = null,
        ?int $overrideTarget = null,
        ?string $notes = null
    ): CapacitySnapshot {
        $dateStr = Carbon::parse($date)->toDateString();

        $target = $overrideTarget ?? $this->resolveTargetCapacity($station, $aoc);
        $closed = $overrideClosed ?? 0;
        $open = 0;

        $achievement = $target > 0 ? round(($closed / $target) * 100, 2) : 100.0;
        $status = $this->determineIndicatorStatus($closed, $target);

        return CapacitySnapshot::updateOrCreate(
            [
                'date' => $dateStr,
                'station' => strtoupper($station),
                'aoc' => strtoupper($aoc),
            ],
            [
                'target_capacity' => $target,
                'actual_closed' => $closed,
                'actual_open' => $open,
                'achievement_percentage' => $achievement,
                'indicator_status' => $status,
                'notes' => $notes,
            ]
        );
    }

    /**
     * Get indicator status for a date.
     * If a snapshot exists in the past, returns frozen status.
     * Prevents changes on current target from altering past indicators (e.g. tgl 14 remains green).
     */
    public function getIndicatorForDate(
        string|Carbon $date,
        string $station = 'CGK',
        string $aoc = 'JT',
        ?int $currentClosed = null,
        ?int $currentTarget = null
    ): array {
        $dateStr = Carbon::parse($date)->toDateString();
        $station = strtoupper($station);
        $aoc = strtoupper($aoc);

        $snapshot = CapacitySnapshot::whereDate('date', $dateStr)
            ->where('station', $station)
            ->where('aoc', $aoc)
            ->first();

        if ($snapshot) {
            return [
                'is_frozen' => true,
                'target' => $snapshot->target_capacity,
                'closed' => $snapshot->actual_closed,
                'achievement_pct' => (float) $snapshot->achievement_percentage,
                'indicator_status' => $snapshot->indicator_status, // 'green', 'yellow', 'red'
                'notes' => $snapshot->notes,
            ];
        }

        // Live fallback if date is today or un-snapshotted
        $target = $currentTarget ?? $this->resolveTargetCapacity($station, $aoc);
        $closed = $currentClosed ?? 0;
        $achievement = $target > 0 ? round(($closed / $target) * 100, 2) : 100.0;
        $status = $this->determineIndicatorStatus($closed, $target);

        return [
            'is_frozen' => false,
            'target' => $target,
            'closed' => $closed,
            'achievement_pct' => $achievement,
            'indicator_status' => $status,
            'notes' => null,
        ];
    }

    /**
     * Resolve target capacity from existing capacity tables.
     */
    protected function resolveTargetCapacity(string $station, string $aoc): int
    {
        $stationAoc = AocStationCapacity::where('station', $station)
            ->where('aoc', $aoc)
            ->value('capacity');

        if ($stationAoc !== null) {
            return (int) $stationAoc;
        }

        $globalTarget = CapacityTarget::where('aoc', $aoc)->value('target_nsrdi');

        return (int) ($globalTarget ?? 10);
    }

    /**
     * Evaluate performance indicator color.
     */
    protected function determineIndicatorStatus(int $closed, int $target): string
    {
        if ($target <= 0) {
            return 'green';
        }

        if ($closed >= $target) {
            return 'green';
        }

        if ($closed >= ($target * 0.8)) {
            return 'yellow';
        }

        return 'red';
    }
}
