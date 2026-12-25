<?php

namespace App\Services\Rotation;

use App\Livewire\Modules\Lgt\Index as LgtIndex;
use App\Models\LgtRecord;
use App\Models\Rotation;
use App\Services\Audit\AocResolver;
use App\Support\StationTimezone;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Extracts consecutive flight legs from uploaded Aircraft Rotation Excel workbooks,
 * auto-classifies workbook scope (Batik Air · LGT vs All AOC), and syncs Batik Air (ID)
 * turnarounds >= 90 minutes into LGT safely across multi-stage daily revisions.
 */
class RotationLgtSyncService
{
    public const BATIK_AIR_CODE = 'ID';

    public const BATIK_AIR_MIN_GROUND_MINUTES = 90;

    public const SCOPE_BATIK_LGT = 'batik_lgt';

    public const SCOPE_ALL_AOC = 'all_aoc';

    public const SCOPE_PDF = 'pdf';

    public function __construct(
        protected RotationFlightSearchService $searchService,
        protected AocResolver $aocResolver,
    ) {}

    /**
     * Detect whether an uploaded rotation is a dedicated Batik Air LGT sheet, an All AOC workbook, or PDF.
     */
    public function detectRotationScope(Rotation $rotation, bool $parseIfUncached = false): string
    {
        $filePath = (string) $rotation->file_path;
        if ($filePath === '' || str_ends_with(strtolower($filePath), '.pdf')) {
            return self::SCOPE_PDF;
        }

        $mtime = 0;
        if (Storage::exists($filePath)) {
            $mtime = @filemtime(Storage::path($filePath)) ?: 0;
        }
        $cacheKey = "rotation_scope_v4_{$rotation->id}_{$mtime}";

        $cached = Cache::get($cacheKey);
        if (is_string($cached) && in_array($cached, [self::SCOPE_BATIK_LGT, self::SCOPE_ALL_AOC, self::SCOPE_PDF], true)) {
            return $cached;
        }

        if ($parseIfUncached) {
            $legs = $this->searchService->extractLegs($rotation);
            if ($legs !== []) {
                $airlines = [];
                foreach ($legs as $leg) {
                    $code = strtoupper(trim((string) ($leg['airline_code'] ?? '')));
                    if ($code !== '') {
                        $airlines[$code] = true;
                    }
                }

                $scope = array_keys($airlines) === [self::BATIK_AIR_CODE]
                    ? self::SCOPE_BATIK_LGT
                    : self::SCOPE_ALL_AOC;

                Cache::put($cacheKey, $scope, 86400);

                return $scope;
            }
        }

        $upperTitle = strtoupper(trim((string) $rotation->title));
        if (str_contains($upperTitle, 'BATIK') && ! str_contains($upperTitle, 'LION') && ! str_contains($upperTitle, 'ALL AOC')) {
            return self::SCOPE_BATIK_LGT;
        }

        return self::SCOPE_ALL_AOC;
    }

    public function scopeLabel(string $scope): string
    {
        return match ($scope) {
            self::SCOPE_BATIK_LGT => 'Batik Air · LGT',
            self::SCOPE_ALL_AOC => 'All AOC',
            default => 'PDF',
        };
    }

    /**
     * Resolve operation date from rotation title, falling back to created_at / today.
     */
    public function resolveOperationDate(Rotation $rotation): string
    {
        return $this->searchService->resolveOperationDate($rotation);
    }

    /**
     * Extract Batik Air (ID) ground-time turnarounds >= 90 minutes from consecutive rotation legs.
     *
     * @return array<int, array{
     *     work_date: string,
     *     station: string,
     *     aircraft_registration: string,
     *     aoc: string,
     *     sta_time: string,
     *     std_time: string,
     *     ground_minutes: int,
     *     flight_in: string,
     *     flight_out: string,
     *     sheet_name: string
     * }>
     */
    public function extractBatikAirLgtCandidates(Rotation $rotation): array
    {
        $workDate = $this->resolveOperationDate($rotation);
        $legs = $this->searchService->extractLegs($rotation);
        if ($legs === []) {
            return [];
        }

        $grouped = [];
        foreach ($legs as $leg) {
            if (($leg['entry_type'] ?? 'flight') !== 'flight') {
                continue;
            }
            $rowKey = (string) ($leg['row_key'] ?? ($leg['sheet_name'] ?? '').'#'.($leg['registration'] ?? ''));
            $grouped[$rowKey][] = $leg;
        }

        $candidates = [];
        $seen = [];

        foreach ($grouped as $rowLegs) {
            $count = count($rowLegs);
            if ($count < 2) {
                continue;
            }

            for ($i = 0; $i < $count - 1; $i++) {
                $prev = $rowLegs[$i];
                $next = $rowLegs[$i + 1];

                if (($prev['airline_code'] ?? '') !== self::BATIK_AIR_CODE || ($next['airline_code'] ?? '') !== self::BATIK_AIR_CODE) {
                    continue;
                }

                $reg = strtoupper(trim((string) ($prev['registration'] ?? '')));
                if (! preg_match('/^PK-[A-Z]{3}$/', $reg)) {
                    continue;
                }

                $station = strtoupper(trim((string) ($prev['destination'] ?? '')));
                $nextOrigin = strtoupper(trim((string) ($next['origin'] ?? '')));
                if ($station === '' || $station !== $nextOrigin || StationTimezone::isInternational($station)) {
                    continue;
                }

                $sta = trim((string) ($prev['eta'] ?? ''));
                $std = trim((string) ($next['etd'] ?? ''));
                if (! preg_match('/^\d{2}:\d{2}$/', $sta) || ! preg_match('/^\d{2}:\d{2}$/', $std)) {
                    continue;
                }

                $groundMinutes = is_int($prev['next_ground_minutes'] ?? null)
                    ? $prev['next_ground_minutes']
                    : LgtIndex::groundMinutes($sta, $std);
                if ($groundMinutes === null || $groundMinutes < self::BATIK_AIR_MIN_GROUND_MINUTES || $groundMinutes > 1080) {
                    continue;
                }
                if (isset($prev['dest_col'], $next['origin_col']) && $prev['dest_col'] !== $next['origin_col']) {
                    continue;
                }

                $dedupKey = "{$station}|{$reg}|{$sta}|{$std}";
                if (isset($seen[$dedupKey])) {
                    continue;
                }
                $seen[$dedupKey] = true;

                $candidates[] = [
                    'work_date' => $workDate,
                    'station' => $station,
                    'aircraft_registration' => $reg,
                    'aoc' => 'Batik Air',
                    'sta_time' => $sta,
                    'std_time' => $std,
                    'ground_minutes' => $groundMinutes,
                    'flight_in' => (string) ($prev['full_flight_no'] ?? ''),
                    'flight_out' => (string) ($next['full_flight_no'] ?? ''),
                    'sheet_name' => (string) ($prev['sheet_name'] ?? ''),
                ];
            }
        }

        usort($candidates, static function (array $a, array $b): int {
            $staCmp = strcmp($a['station'], $b['station']);

            return $staCmp !== 0 ? $staCmp : strcmp($a['sta_time'], $b['sta_time']);
        });

        return $candidates;
    }

    /**
     * @param  array<int, string>|string|null  $onlyStation
     * @return array{
     *     work_date: string,
     *     rotation_title: string,
     *     scope: string,
     *     scope_label: string,
     *     total_detected: int,
     *     created: int,
     *     updated: int,
     *     protected: int,
     *     skipped: int,
     *     pruned: int,
     *     candidates: array<int, array<string, mixed>>
     * }
     */
    public function syncFromRotation(Rotation $rotation, ?int $userId = null, array|string|null $onlyStation = null): array
    {
        $workDate = $this->resolveOperationDate($rotation);
        $scope = $this->detectRotationScope($rotation, true);
        $scopeLabel = $this->scopeLabel($scope);
        $candidates = $this->extractBatikAirLgtCandidates($rotation);

        $allowedStations = null;
        if (is_string($onlyStation)) {
            $clean = strtoupper(trim($onlyStation));
            $allowedStations = $clean !== '' ? [$clean] : null;
        } elseif (is_array($onlyStation)) {
            $allowedStations = array_values(array_unique(array_filter(array_map(
                static fn (mixed $s): string => strtoupper(trim((string) $s)),
                $onlyStation
            ))));
        }

        $scoped = $allowedStations !== null
            ? array_values(array_filter($candidates, static fn (array $c): bool => in_array($c['station'], $allowedStations, true)))
            : $candidates;

        $existingRows = LgtRecord::query()
            ->whereDate('work_date', $workDate)
            ->when($allowedStations !== null, fn ($q) => $q->whereIn('station', $allowedStations))
            ->orderBy('id')
            ->get();

        $matchedRecordIds = [];
        $created = 0;
        $updated = 0;
        $protected = 0;
        $skipped = 0;
        $pruned = 0;

        foreach ($scoped as $item) {
            $match = $this->matchCandidateToExisting($item, $existingRows, $matchedRecordIds);

            if ($match !== null) {
                /** @var LgtRecord $record */
                $record = $match['record'];
                $matchedRecordIds[$record->id] = true;

                if ($match['kind'] === 'exact') {
                    $patch = [];
                    if ($record->flight_in !== ($item['flight_in'] ?: null)) {
                        $patch['flight_in'] = $item['flight_in'] ?: null;
                    }
                    if ($record->flight_out !== ($item['flight_out'] ?: null)) {
                        $patch['flight_out'] = $item['flight_out'] ?: null;
                    }
                    if ((int) $record->source_rotation_id !== (int) $rotation->id) {
                        $patch['source_rotation_id'] = $rotation->id;
                    }
                    if ($record->import_source === 'excel_import') {
                        $patch['import_source'] = 'rotation_sync';
                    }
                    if (empty($record->cbm_action) && empty($record->aiec_action) && $record->aoc !== 'Batik Air') {
                        $patch['aoc'] = 'Batik Air';
                    }
                    if ($patch !== []) {
                        $record->update($patch);
                    }
                    $skipped++;

                    continue;
                }

                if ($match['kind'] === 'draft_revision') {
                    $record->update([
                        'aoc' => 'Batik Air',
                        'sta_time' => $item['sta_time'],
                        'std_time' => $item['std_time'],
                        'flight_in' => $item['flight_in'] ?: null,
                        'flight_out' => $item['flight_out'] ?: null,
                        'source_rotation_id' => $rotation->id,
                        'import_source' => 'rotation_sync',
                    ]);
                    $updated++;

                    continue;
                }

                // Task already filled by CBM/AIEC team: preserve jobs and times untouched
                $protectedPatch = [];
                if ((int) $record->source_rotation_id !== (int) $rotation->id) {
                    $protectedPatch['source_rotation_id'] = $rotation->id;
                }
                if ($record->import_source === 'excel_import') {
                    $protectedPatch['import_source'] = 'rotation_sync';
                }
                if ($protectedPatch !== []) {
                    $record->update($protectedPatch);
                }
                $protected++;

                continue;
            }

            $newRecord = LgtRecord::create([
                'work_date' => $item['work_date'],
                'station' => $item['station'],
                'aircraft_registration' => $item['aircraft_registration'],
                'aoc' => 'Batik Air',
                'sta_time' => $item['sta_time'],
                'std_time' => $item['std_time'],
                'flight_in' => $item['flight_in'] ?: null,
                'flight_out' => $item['flight_out'] ?: null,
                'drafted_by' => $userId,
                'source_rotation_id' => $rotation->id,
                'import_source' => 'rotation_sync',
            ]);
            $matchedRecordIds[$newRecord->id] = true;
            $existingRows->push($newRecord);

            $created++;
        }

        // Remove stale empty drafts from earlier uploads/revisions on this date that are no longer LGT in this Rotation
        if ($scoped !== []) {
            foreach ($existingRows as $rec) {
                if (isset($matchedRecordIds[$rec->id])) {
                    continue;
                }
                $isEmptyDraft = empty($rec->cbm_action)
                    && empty($rec->aiec_action)
                    && empty($rec->cbm_status)
                    && empty($rec->aiec_status);

                if ($isEmptyDraft) {
                    $rec->delete();
                    $pruned++;
                }
            }
        }

        return [
            'work_date' => $workDate,
            'rotation_title' => (string) $rotation->title,
            'scope' => $scope,
            'scope_label' => $scopeLabel,
            'total_detected' => count($scoped),
            'created' => $created,
            'updated' => $updated,
            'protected' => $protected,
            'skipped' => $skipped,
            'pruned' => $pruned,
            'candidates' => $scoped,
        ];
    }

    /**
     * Evaluate display statuses for each Batik Air candidate against existing LGT records on that date.
     *
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array<string, array{status: string, existing_sta: ?string, existing_std: ?string}>
     */
    public function evaluateCandidateStatuses(array $candidates, string $workDate): array
    {
        if ($candidates === []) {
            return [];
        }

        $existingRows = LgtRecord::query()
            ->whereDate('work_date', $workDate)
            ->orderBy('id')
            ->get();

        $matchedRecordIds = [];
        $statuses = [];

        foreach ($candidates as $item) {
            $key = $item['station'].'|'.$item['aircraft_registration'].'|'.$item['sta_time'].'|'.$item['std_time'];
            $match = $this->matchCandidateToExisting($item, $existingRows, $matchedRecordIds);

            if ($match === null) {
                $statuses[$key] = [
                    'status' => 'pending',
                    'existing_sta' => null,
                    'existing_std' => null,
                ];

                continue;
            }

            /** @var LgtRecord $record */
            $record = $match['record'];
            $matchedRecordIds[$record->id] = true;

            $statuses[$key] = [
                'status' => match ($match['kind']) {
                    'exact' => 'synced',
                    'draft_revision' => 'draft_revision',
                    default => 'protected_revision',
                },
                'existing_sta' => $record->sta_time,
                'existing_std' => $record->std_time,
            ];
        }

        return $statuses;
    }

    /**
     * Summarize how closely the current LGT database rows for a date align with the extracted Rotation candidates.
     *
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array{existing_count: int, matched_count: int, stale_draft_count: int}
     */
    public function summarizeLgtAlignment(array $candidates, string $workDate): array
    {
        $existingRows = LgtRecord::query()
            ->whereDate('work_date', $workDate)
            ->orderBy('id')
            ->get();

        $matchedRecordIds = [];
        foreach ($candidates as $item) {
            $match = $this->matchCandidateToExisting($item, $existingRows, $matchedRecordIds);
            if ($match !== null) {
                $matchedRecordIds[$match['record']->id] = true;
            }
        }

        $staleDraftCount = 0;
        if ($candidates !== []) {
            foreach ($existingRows as $rec) {
                if (isset($matchedRecordIds[$rec->id])) {
                    continue;
                }
                if (empty($rec->cbm_action) && empty($rec->aiec_action) && empty($rec->cbm_status) && empty($rec->aiec_status)) {
                    $staleDraftCount++;
                }
            }
        }

        return [
            'existing_count' => $existingRows->count(),
            'matched_count' => count($matchedRecordIds),
            'stale_draft_count' => $staleDraftCount,
        ];
    }

    /**
     * Select the best non-PDF rotation workbook for a date (preferring the newest file containing Batik Air LGT legs).
     */
    public function findBestRotationForDate(string $date): ?Rotation
    {
        $rotations = Rotation::query()->latest()->latest('id')->take(30)->get();
        $fallbackForDate = null;

        foreach ($rotations as $rotation) {
            if ($this->resolveOperationDate($rotation) !== $date) {
                continue;
            }
            if ($this->detectRotationScope($rotation, false) === self::SCOPE_PDF) {
                continue;
            }

            $fallbackForDate ??= $rotation;

            if ($this->extractBatikAirLgtCandidates($rotation) !== []) {
                return $rotation;
            }
        }

        return $fallbackForDate;
    }

    public function findRotationForDate(string $date): ?Rotation
    {
        return $this->findBestRotationForDate($date);
    }

    /**
     * Format a human-readable sync result summary with no parentheses.
     *
     * @param  array<string, mixed>  $res
     */
    public function formatSyncSummary(array $res): string
    {
        $scopeLabel = (string) ($res['scope_label'] ?? 'Rotasi');
        $workDate = (string) ($res['work_date'] ?? '');

        if ((int) ($res['total_detected'] ?? 0) === 0) {
            return "LGT Batik Air · {$scopeLabel} · Tidak ada ground time Batik Air minimal 1 jam 30 menit.";
        }

        $parts = ["LGT Batik Air · {$scopeLabel} · {$workDate}"];
        if ((int) ($res['created'] ?? 0) > 0) {
            $parts[] = "{$res['created']} baru";
        }
        if ((int) ($res['updated'] ?? 0) > 0) {
            $parts[] = "{$res['updated']} draft diperbarui";
        }
        if ((int) ($res['protected'] ?? 0) > 0) {
            $parts[] = "{$res['protected']} task terjaga";
        }
        if ((int) ($res['skipped'] ?? 0) > 0) {
            $parts[] = "{$res['skipped']} sudah sama";
        }
        if ((int) ($res['pruned'] ?? 0) > 0) {
            $parts[] = "{$res['pruned']} draft lama dibersihkan";
        }

        return implode(' · ', $parts).'.';
    }

    /**
     * Match one candidate to an unmatched existing LGT row by exact timestamp, flight pair, or turnaround window.
     *
     * @param  array<string, mixed>  $candidate
     * @param  Collection<int, LgtRecord>  $existingRows
     * @param  array<int, bool>  $matchedRecordIds
     * @return array{kind: string, record: LgtRecord}|null
     */
    private function matchCandidateToExisting(array $candidate, Collection $existingRows, array $matchedRecordIds): ?array
    {
        $station = strtoupper(trim((string) ($candidate['station'] ?? '')));
        $reg = strtoupper(trim((string) ($candidate['aircraft_registration'] ?? '')));
        $sta = (string) ($candidate['sta_time'] ?? '');
        $std = (string) ($candidate['std_time'] ?? '');
        $flightIn = strtoupper(trim((string) ($candidate['flight_in'] ?? '')));
        $flightOut = strtoupper(trim((string) ($candidate['flight_out'] ?? '')));

        foreach ($existingRows as $rec) {
            if (isset($matchedRecordIds[$rec->id])) {
                continue;
            }
            if (strtoupper((string) $rec->station) !== $station || strtoupper((string) $rec->aircraft_registration) !== $reg) {
                continue;
            }
            if (($rec->sta_time ?? '') === $sta && ($rec->std_time ?? '') === $std) {
                return ['kind' => 'exact', 'record' => $rec];
            }
        }

        // Exact inbound/outbound flight-number pair identifies a revised turnaround even if STA/STD shifted
        if ($flightIn !== '' && $flightOut !== '') {
            foreach ($existingRows as $rec) {
                if (isset($matchedRecordIds[$rec->id])) {
                    continue;
                }
                if (strtoupper((string) $rec->station) !== $station || strtoupper((string) $rec->aircraft_registration) !== $reg) {
                    continue;
                }
                if (strtoupper(trim((string) $rec->flight_in)) === $flightIn
                    && strtoupper(trim((string) $rec->flight_out)) === $flightOut) {
                    $isDraft = empty($rec->cbm_action) && empty($rec->aiec_action) && empty($rec->cbm_status) && empty($rec->aiec_status);

                    return [
                        'kind' => $isDraft ? 'draft_revision' : 'protected_revision',
                        'record' => $rec,
                    ];
                }
            }
        }

        foreach ($existingRows as $rec) {
            if (isset($matchedRecordIds[$rec->id])) {
                continue;
            }
            if (strtoupper((string) $rec->station) !== $station || strtoupper((string) $rec->aircraft_registration) !== $reg) {
                continue;
            }
            // Do not merge into an existing row that explicitly belongs to a different flight-number pair
            if ($flightIn !== '' && $flightOut !== ''
                && trim((string) $rec->flight_in) !== '' && trim((string) $rec->flight_out) !== '') {
                continue;
            }
            if ($this->isSameTurnaroundWindow($rec->sta_time, $rec->std_time, $sta, $std)) {
                $isDraft = empty($rec->cbm_action) && empty($rec->aiec_action) && empty($rec->cbm_status) && empty($rec->aiec_status);

                return [
                    'kind' => $isDraft ? 'draft_revision' : 'protected_revision',
                    'record' => $rec,
                ];
            }
        }

        return null;
    }

    /**
     * Determine whether two STA-STD windows represent the same turnaround after schedule revision.
     */
    private function isSameTurnaroundWindow(?string $sta1, ?string $std1, string $sta2, string $std2): bool
    {
        $s1 = $this->toMinutes($sta1);
        $e1 = $this->toMinutes($std1);
        $s2 = $this->toMinutes($sta2);
        $e2 = $this->toMinutes($std2);

        if ($s1 === null || $e1 === null || $s2 === null || $e2 === null) {
            return false;
        }

        if ($e1 < $s1) {
            $e1 += 1440;
        }
        if ($e2 < $s2) {
            $e2 += 1440;
        }

        if ($s1 < $e2 && $s2 < $e1) {
            return true;
        }

        $diff = abs($s1 - $s2);

        return $diff <= 60;
    }

    private function toMinutes(?string $hhmm): ?int
    {
        if (! $hhmm || ! preg_match('/^(\d{1,2}):(\d{2})$/', trim($hhmm), $m)) {
            return null;
        }

        return ((int) $m[1] * 60) + (int) $m[2];
    }
}
