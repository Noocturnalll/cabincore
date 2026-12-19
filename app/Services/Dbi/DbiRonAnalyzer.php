<?php

namespace App\Services\Dbi;

use App\Models\Aircraft;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;

/**
 * Derives nightly RON (Remain Over Night) aircraft counts and aircraft lists per station
 * from unified DBI records (CML, WO, and Manual). Multiple DBI entries for the same
 * aircraft on the same night and station are deduplicated into one RON aircraft.
 */
class DbiRonAnalyzer
{
    /**
     * Analyze unified DBI records into RON summary KPIs, station counts, daily recap, and detail rows.
     *
     * @param  Collection<int, Fluent<string, mixed>>  $records
     * @return array{
     *     summary: array{
     *         total_ron: int,
     *         unique_aircraft: int,
     *         total_nights: int,
     *         avg_per_night: float,
     *         top_station: ?string,
     *         top_station_count: int
     *     },
     *     station_counts: array<string, int>,
     *     daily_recap: Collection<int, array<string, mixed>>,
     *     ron_rows: Collection<int, array<string, mixed>>
     * }
     */
    public function analyze(
        Collection $records,
        string $stationFilter = '',
        string $dateFilter = '',
        string $search = ''
    ): array {
        $staFilter = strtoupper(trim($stationFilter));
        $dateFilter = trim($dateFilter);
        $needle = mb_strtolower(trim($search));

        $scopedRecords = $records->filter(function (Fluent $item) use ($dateFilter, $needle): bool {
            $date = trim((string) ($item->date ?? ''));
            $reg = strtoupper(trim((string) ($item->aircraft_registration ?? '')));
            if ($date === '' || $reg === '' || $reg === '-') {
                return false;
            }

            if ($dateFilter !== '' && $date !== $dateFilter) {
                return false;
            }

            if ($needle !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    $reg,
                    (string) ($item->station ?? ''),
                    (string) ($item->ref_no ?? ''),
                    (string) ($item->operator ?? ''),
                    (string) ($item->technicians_display ?? ''),
                    (string) ($item->remarks ?? ''),
                    (string) ($item->source_label ?? ''),
                ]));
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();

        // Batch-load aircraft metadata in a single query (zero N+1)
        $allRegs = $scopedRecords
            ->map(static fn (Fluent $item): string => strtoupper(trim((string) ($item->aircraft_registration ?? ''))))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $aircraftMap = $allRegs !== []
            ? Aircraft::query()
                ->with('aoc')
                ->whereIn('registration', $allRegs)
                ->get()
                ->keyBy(static fn (Aircraft $ac): string => strtoupper(trim((string) $ac->registration)))
            : collect();

        $grouped = [];
        foreach ($scopedRecords as $item) {
            $date = trim((string) $item->date);
            $rawStation = strtoupper(trim((string) ($item->station ?? '')));
            $station = ($rawStation !== '' && $rawStation !== '-') ? $rawStation : 'UNSPECIFIED';
            $reg = strtoupper(trim((string) $item->aircraft_registration));
            $key = "{$date}|{$station}|{$reg}";

            if (! isset($grouped[$key])) {
                /** @var Aircraft|null $ac */
                $ac = $aircraftMap->get($reg);
                $grouped[$key] = [
                    'key' => $key,
                    'date' => $date,
                    'date_display' => Carbon::parse($date)->format('d M Y'),
                    'station' => $station,
                    'aircraft_registration' => $reg,
                    'aircraft_type' => trim((string) ($ac?->tipe ?: $ac?->type_raw ?: '')),
                    'airline' => trim((string) ($ac?->aoc?->name ?: $ac?->maskapai ?: '')),
                    'dbi_count' => 0,
                    'sources' => [],
                    'refs' => [],
                    'shifts' => [],
                    'time_windows' => [],
                    'technicians' => [],
                    'all_closed' => true,
                ];
            }

            $grouped[$key]['dbi_count']++;

            $srcLabel = trim((string) ($item->source_label ?? ''));
            if ($srcLabel !== '' && ! in_array($srcLabel, $grouped[$key]['sources'], true)) {
                $grouped[$key]['sources'][] = $srcLabel;
            }

            $ref = trim((string) ($item->ref_no ?? ''));
            if ($ref !== '' && ! in_array($ref, $grouped[$key]['refs'], true)) {
                $grouped[$key]['refs'][] = $ref;
            }

            $shift = trim((string) ($item->shift ?? ''));
            if ($shift !== '' && $shift !== '-' && ! in_array($shift, $grouped[$key]['shifts'], true)) {
                $grouped[$key]['shifts'][] = $shift;
            }

            $start = trim((string) ($item->start_display ?? ''));
            $finish = trim((string) ($item->finish_display ?? ''));
            if (($start !== '' && $start !== '-') || ($finish !== '' && $finish !== '-')) {
                $window = trim("{$start} - {$finish}");
                if (! in_array($window, $grouped[$key]['time_windows'], true)) {
                    $grouped[$key]['time_windows'][] = $window;
                }
            }

            $tech = trim((string) ($item->technicians_display ?? ''));
            $op = trim((string) ($item->operator ?? ''));
            $actor = ($tech !== '' && $tech !== '-') ? $tech : (($op !== '' && $op !== '-') ? $op : '');
            if ($actor !== '' && ! in_array($actor, $grouped[$key]['technicians'], true)) {
                $grouped[$key]['technicians'][] = $actor;
            }

            if ((string) ($item->status ?? 'Open') !== 'Closed') {
                $grouped[$key]['all_closed'] = false;
            }
        }

        $allRonRows = collect(array_values($grouped))->map(static function (array $row): array {
            $row['status'] = $row['all_closed'] ? 'Closed' : 'Open';
            $row['shift_display'] = $row['shifts'] !== [] ? implode(', ', $row['shifts']) : '-';
            $row['time_display'] = $row['time_windows'] !== [] ? implode(', ', $row['time_windows']) : '-';
            $row['technicians_display'] = $row['technicians'] !== [] ? implode(', ', $row['technicians']) : '-';
            unset($row['all_closed'], $row['shifts'], $row['time_windows'], $row['technicians']);

            return $row;
        });

        $stationCounts = [];
        foreach ($allRonRows as $row) {
            $sta = $row['station'];
            $stationCounts[$sta] = ($stationCounts[$sta] ?? 0) + 1;
        }
        arsort($stationCounts);

        $filteredRonRows = $staFilter !== ''
            ? $allRonRows->filter(static fn (array $row): bool => $row['station'] === $staFilter)->values()
            : $allRonRows;

        $sortedRonRows = $filteredRonRows->sort(static function (array $a, array $b): int {
            $dateCmp = strcmp($b['date'], $a['date']);
            if ($dateCmp !== 0) {
                return $dateCmp;
            }

            $staCmp = strcmp($a['station'], $b['station']);
            if ($staCmp !== 0) {
                return $staCmp;
            }

            return strcmp($a['aircraft_registration'], $b['aircraft_registration']);
        })->values();

        $dailyGrouped = [];
        foreach ($sortedRonRows as $row) {
            $dayKey = "{$row['date']}|{$row['station']}";
            if (! isset($dailyGrouped[$dayKey])) {
                $dailyGrouped[$dayKey] = [
                    'date' => $row['date'],
                    'date_display' => $row['date_display'],
                    'station' => $row['station'],
                    'ron_count' => 0,
                    'dbi_count' => 0,
                    'closed_count' => 0,
                    'open_count' => 0,
                    'aircraft_list' => [],
                ];
            }

            $dailyGrouped[$dayKey]['ron_count']++;
            $dailyGrouped[$dayKey]['dbi_count'] += (int) $row['dbi_count'];
            if ($row['status'] === 'Closed') {
                $dailyGrouped[$dayKey]['closed_count']++;
            } else {
                $dailyGrouped[$dayKey]['open_count']++;
            }
            $dailyGrouped[$dayKey]['aircraft_list'][] = $row['aircraft_registration'];
        }

        $dailyRecap = collect(array_values($dailyGrouped))->map(static function (array $day): array {
            sort($day['aircraft_list']);

            return $day;
        })->sort(static function (array $a, array $b): int {
            $dateCmp = strcmp($b['date'], $a['date']);
            if ($dateCmp !== 0) {
                return $dateCmp;
            }

            $countCmp = $b['ron_count'] <=> $a['ron_count'];
            if ($countCmp !== 0) {
                return $countCmp;
            }

            return strcmp($a['station'], $b['station']);
        })->values();

        $filteredStationCounts = [];
        foreach ($sortedRonRows as $row) {
            $sta = $row['station'];
            $filteredStationCounts[$sta] = ($filteredStationCounts[$sta] ?? 0) + 1;
        }
        arsort($filteredStationCounts);

        $totalRon = $sortedRonRows->count();
        $totalNights = $sortedRonRows->pluck('date')->unique()->count();
        $topStation = array_key_first($filteredStationCounts);
        $topStationCount = $topStation !== null ? (int) $filteredStationCounts[$topStation] : 0;

        return [
            'summary' => [
                'total_ron' => $totalRon,
                'unique_aircraft' => $sortedRonRows->pluck('aircraft_registration')->unique()->count(),
                'total_nights' => $totalNights,
                'avg_per_night' => $totalNights > 0 ? round($totalRon / $totalNights, 1) : 0.0,
                'top_station' => $topStation,
                'top_station_count' => $topStationCount,
            ],
            'station_counts' => $stationCounts,
            'daily_recap' => $dailyRecap,
            'ron_rows' => $sortedRonRows,
        ];
    }
}
