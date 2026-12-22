<?php

namespace App\Services\Dja;

use App\Models\CmlLog;
use App\Models\DailyJobAssignment;
use App\Models\DjaSyncReview;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\WoLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Matches imported DJA assignments (and parked review candidates) with existing Daily Report logs
 * by normalized document number (ignoring spaces/separators or >=95% similarity) and calibrates
 * matched Daily Report document numbers to match DJA R01's canonical task_id.
 */
class DjaDailyReportMatcher
{
    public const SIMILARITY_THRESHOLD = 95.0;

    /** @var array<string, DailyJobAssignment>|null */
    private ?array $cachedDjaExact = null;

    /** @var array<string, array<int, DailyJobAssignment>> */
    private array $cachedDjaCompact = [];

    /** @var array<int, array<int, array{compact: string, reg: string, item: DailyJobAssignment}>> */
    private array $cachedDjaByLen = [];

    public static function normalizeDoc(?string $value): ?string
    {
        $clean = strtoupper(trim((string) preg_replace('/\s+/', ' ', (string) $value)));
        if ($clean === '' || $clean === '-' || $clean === '---' || $clean === 'N/A' || $clean === 'NA') {
            return null;
        }

        return $clean;
    }

    public static function compactDoc(?string $value): ?string
    {
        $norm = self::normalizeDoc($value);
        if ($norm === null) {
            return null;
        }

        $compact = (string) preg_replace('/\s+|[\-\/\._]+/', '', $norm);

        return $compact !== '' ? $compact : null;
    }

    public static function similarityPercent(?string $a, ?string $b): float
    {
        $ca = self::compactDoc($a);
        $cb = self::compactDoc($b);

        if ($ca === null || $cb === null) {
            return 0.0;
        }

        if ($ca === $cb) {
            return 100.0;
        }

        similar_text($ca, $cb, $simPct);
        $maxLen = max(strlen($ca), strlen($cb));
        $levPct = 0.0;

        if ($maxLen > 0 && strlen($ca) <= 255 && strlen($cb) <= 255) {
            $levPct = (1.0 - (levenshtein($ca, $cb) / $maxLen)) * 100.0;
        }

        return max((float) $simPct, $levPct);
    }

    public static function isDocMatch(?string $dailyDoc, ?string $djaDoc): bool
    {
        $na = self::normalizeDoc($dailyDoc);
        $nb = self::normalizeDoc($djaDoc);
        if ($na === null || $nb === null) {
            return false;
        }

        if ($na === $nb) {
            return true;
        }

        $ca = self::compactDoc($na);
        $cb = self::compactDoc($nb);
        if ($ca !== null && $cb !== null && $ca === $cb) {
            return true;
        }

        if ($ca === null || $cb === null || min(strlen($ca), strlen($cb)) < 10) {
            return false;
        }

        return self::similarityPercent($ca, $cb) >= self::SIMILARITY_THRESHOLD;
    }

    /**
     * Collects all existing non-empty document numbers from Daily Report tables.
     *
     * @return array<string, true>
     */
    public function collectExistingDocNumbers(): array
    {
        $docs = [];

        $collect = static function (iterable $values) use (&$docs): void {
            foreach ($values as $value) {
                $raw = $value !== null ? (string) $value : null;
                $norm = self::normalizeDoc($raw);
                if ($norm !== null) {
                    $docs[$norm] = true;
                }
                $compact = self::compactDoc($raw);
                if ($compact !== null) {
                    $docs[$compact] = true;
                }
            }
        };

        $collect(WoLog::query()->whereNotNull('wo_number')->pluck('wo_number'));
        $collect(DmiLog::query()->whereNotNull('dmi_number')->pluck('dmi_number'));
        $collect(NsrdiLog::query()->whereNotNull('nsrdi_number')->pluck('nsrdi_number'));
        $collect(CmlLog::query()->whereNotNull('no_doc')->pluck('no_doc'));

        return $docs;
    }

    /**
     * @param  array<string, true>  $existingDocs
     */
    public function hasMatchingDoc(array $existingDocs, ?string $djaTaskId): bool
    {
        $norm = self::normalizeDoc($djaTaskId);
        if ($norm !== null && isset($existingDocs[$norm])) {
            return true;
        }

        $compact = self::compactDoc($djaTaskId);
        if ($compact === null) {
            return false;
        }

        if (isset($existingDocs[$compact])) {
            return true;
        }

        $len = strlen($compact);
        if ($len < 10) {
            return false;
        }

        $maxDiff = max(1, (int) ceil($len * 0.05));

        foreach ($existingDocs as $key => $_) {
            if (preg_match('/[\s\-\/\._]/', (string) $key) === 1) {
                continue;
            }
            if (abs(strlen((string) $key) - $len) > $maxDiff) {
                continue;
            }
            if (self::similarityPercent((string) $key, $compact) >= self::SIMILARITY_THRESHOLD) {
                return true;
            }
        }

        return false;
    }

    public function findDjaForDoc(?string $docNumber, ?string $aircraftRegistration = null): ?DailyJobAssignment
    {
        $norm = self::normalizeDoc($docNumber);
        if ($norm === null) {
            return null;
        }

        if ($this->cachedDjaExact === null) {
            $this->cachedDjaExact = [];
            $this->cachedDjaCompact = [];
            $this->cachedDjaByLen = [];

            DailyJobAssignment::query()
                ->orderByDesc('id')
                ->get(['id', 'task_id', 'date', 'station', 'description', 'aircraft_registration'])
                ->each(function (DailyJobAssignment $dja): void {
                    $this->registerIndexEntry(
                        $dja,
                        (string) $dja->task_id,
                        $dja->aircraft_registration,
                        $this->cachedDjaExact,
                        $this->cachedDjaCompact,
                        $this->cachedDjaByLen
                    );
                });
        }

        return $this->resolveFromIndex(
            $norm,
            $aircraftRegistration,
            $this->cachedDjaExact,
            $this->cachedDjaCompact,
            $this->cachedDjaByLen
        );
    }

    public function rememberDja(DailyJobAssignment $dja): void
    {
        if ($this->cachedDjaExact === null) {
            return;
        }

        $this->registerIndexEntry(
            $dja,
            (string) $dja->task_id,
            $dja->aircraft_registration,
            $this->cachedDjaExact,
            $this->cachedDjaCompact,
            $this->cachedDjaByLen
        );
    }

    /**
     * Links every unlinked Daily Report row (`dja_id IS NULL`) whose document number matches DJA
     * (or DjaSyncReview, promoting it into DJA first), calibrating matched Daily Report document
     * numbers to DJA R01's canonical task_id.
     *
     * @return array{
     *     matched_total: int,
     *     matched_wo: int,
     *     matched_dmi: int,
     *     matched_nsrdi: int,
     *     matched_cml: int,
     *     calibrated: int,
     *     remaining_unplanned: int
     * }
     */
    public function reconcile(): array
    {
        $djaExact = [];
        $djaCompact = [];
        $djaByLen = [];

        DailyJobAssignment::query()
            ->orderByDesc('id')
            ->get(['id', 'task_id', 'date', 'station', 'description', 'aircraft_registration'])
            ->each(function (DailyJobAssignment $dja) use (&$djaExact, &$djaCompact, &$djaByLen): void {
                $this->registerIndexEntry(
                    $dja,
                    (string) $dja->task_id,
                    $dja->aircraft_registration,
                    $djaExact,
                    $djaCompact,
                    $djaByLen
                );
            });

        $reviewExact = [];
        $reviewCompact = [];
        $reviewByLen = [];

        DjaSyncReview::query()
            ->whereNotNull('task_id')
            ->orderByRaw('CASE WHEN decision IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('last_seen_at')
            ->orderByDesc('id')
            ->get()
            ->each(function (DjaSyncReview $review) use (&$reviewExact, &$reviewCompact, &$reviewByLen): void {
                if (! empty($review->payload['is_unplanned']) || str_contains(strtoupper((string) $review->tab), 'UNPLAN')) {
                    return;
                }

                $this->registerIndexEntry(
                    $review,
                    (string) $review->task_id,
                    $review->aircraft_registration,
                    $reviewExact,
                    $reviewCompact,
                    $reviewByLen
                );
            });

        $persister = app(DjaPersister::class);

        $stats = [
            'matched_total' => 0,
            'matched_wo' => 0,
            'matched_dmi' => 0,
            'matched_nsrdi' => 0,
            'matched_cml' => 0,
            'calibrated' => 0,
            'remaining_unplanned' => 0,
        ];

        $matchTable = function (string $modelClass, string $docCol, string $statKey) use (&$djaExact, &$djaCompact, &$djaByLen, $reviewExact, $reviewCompact, $reviewByLen, $persister, &$stats): void {
            /** @var \Illuminate\Database\Eloquent\Collection<int, Model> $rows */
            $rows = $modelClass::query()->whereNull('dja_id')->whereNotNull($docCol)->get();

            foreach ($rows as $log) {
                $rawDoc = (string) $log->{$docCol};
                $key = self::normalizeDoc($rawDoc);
                if ($key === null) {
                    continue;
                }

                $acReg = isset($log->aircraft_registration) ? (string) $log->aircraft_registration : null;

                /** @var DailyJobAssignment|null $dja */
                $dja = $this->resolveFromIndex($rawDoc, $acReg, $djaExact, $djaCompact, $djaByLen);

                if (! $dja) {
                    /** @var DjaSyncReview|null $review */
                    $review = $this->resolveFromIndex($rawDoc, $acReg, $reviewExact, $reviewCompact, $reviewByLen);
                    if ($review !== null) {
                        $payload = is_array($review->payload) ? $review->payload : null;
                        if ($payload !== null && ! empty($payload['kind'])) {
                            $persister->store($payload, $review->spreadsheet_id);
                            $review->update([
                                'decision' => 'accepted',
                                'rule' => 'matched.daily_report',
                                'reason' => 'Ditarik ke Planned karena nomor dokumen cocok dengan Daily Report.',
                                'decided_by' => auth()->id(),
                                'decided_at' => now(),
                            ]);

                            $reviewKey = self::normalizeDoc((string) $review->task_id);
                            if ($reviewKey !== null) {
                                $dja = DailyJobAssignment::query()
                                    ->whereRaw('UPPER(TRIM(task_id)) = ?', [$reviewKey])
                                    ->latest('id')
                                    ->first();
                                if ($dja) {
                                    $this->registerIndexEntry(
                                        $dja,
                                        (string) $dja->task_id,
                                        $dja->aircraft_registration,
                                        $djaExact,
                                        $djaCompact,
                                        $djaByLen
                                    );
                                    $this->rememberDja($dja);
                                }
                            }
                        }
                    }
                }

                if (! $dja) {
                    continue;
                }

                $updates = ['dja_id' => $dja->id];
                $canonicalDoc = trim((string) $dja->task_id);
                if ($canonicalDoc !== '' && $rawDoc !== $canonicalDoc) {
                    $updates[$docCol] = $canonicalDoc;
                    $stats['calibrated']++;
                }

                $table = $log->getTable();
                if (Schema::hasColumn($table, 'plan_station') && empty($log->plan_station) && ! empty($dja->station)) {
                    $updates['plan_station'] = $dja->station;
                }
                if (Schema::hasColumn($table, 'plan_date') && empty($log->plan_date) && ! empty($dja->date)) {
                    $updates['plan_date'] = $dja->date;
                }
                if ($modelClass === NsrdiLog::class && empty($log->import_source)) {
                    $updates['import_source'] = 'dja';
                }

                $log->forceFill($updates)->save();

                $stats[$statKey]++;
                $stats['matched_total']++;
            }
        };

        $matchTable(WoLog::class, 'wo_number', 'matched_wo');
        $matchTable(DmiLog::class, 'dmi_number', 'matched_dmi');
        $matchTable(NsrdiLog::class, 'nsrdi_number', 'matched_nsrdi');
        $matchTable(CmlLog::class, 'no_doc', 'matched_cml');

        $stats['remaining_unplanned'] = WoLog::whereNull('dja_id')->count()
            + DmiLog::whereNull('dja_id')->count()
            + NsrdiLog::whereNull('dja_id')->count();

        return $stats;
    }

    /**
     * @param  array<string, mixed>  $exactMap
     * @param  array<string, array<int, mixed>>  $compactMap
     * @param  array<int, array<int, array{compact: string, reg: string, item: mixed}>>  $byLen
     */
    private function registerIndexEntry(
        mixed $item,
        string $taskId,
        ?string $acReg,
        array &$exactMap,
        array &$compactMap,
        array &$byLen
    ): void {
        $exactKey = self::normalizeDoc($taskId);
        if ($exactKey !== null && ! isset($exactMap[$exactKey])) {
            $exactMap[$exactKey] = $item;
        }

        $compactKey = self::compactDoc($taskId);
        if ($compactKey !== null) {
            $compactMap[$compactKey][] = $item;
            $byLen[strlen($compactKey)][] = [
                'compact' => $compactKey,
                'reg' => self::normalizeReg($acReg),
                'item' => $item,
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $exactMap
     * @param  array<string, array<int, mixed>>  $compactMap
     * @param  array<int, array<int, array{compact: string, reg: string, item: mixed}>>  $byLen
     */
    private function resolveFromIndex(
        string $rawDoc,
        ?string $acReg,
        array $exactMap,
        array $compactMap,
        array $byLen
    ): mixed {
        $exactKey = self::normalizeDoc($rawDoc);
        if ($exactKey === null) {
            return null;
        }

        if (isset($exactMap[$exactKey])) {
            return $exactMap[$exactKey];
        }

        $acRegNorm = self::normalizeReg($acReg);
        $compactKey = self::compactDoc($rawDoc);
        if ($compactKey === null) {
            return null;
        }

        if (isset($compactMap[$compactKey])) {
            $candidates = $compactMap[$compactKey];
            if ($acRegNorm !== '' && count($candidates) > 1) {
                foreach ($candidates as $candidate) {
                    $candReg = isset($candidate->aircraft_registration)
                        ? self::normalizeReg((string) $candidate->aircraft_registration)
                        : '';
                    if ($candReg === $acRegNorm) {
                        return $candidate;
                    }
                }
            }

            return $candidates[0];
        }

        $len = strlen($compactKey);
        if ($len < 10) {
            return null;
        }

        $maxDiff = max(1, (int) ceil($len * 0.05));
        $bestItem = null;
        $bestScore = 0.0;
        $bestRegMatch = false;

        for ($candLen = max(10, $len - $maxDiff); $candLen <= $len + $maxDiff; $candLen++) {
            if (! isset($byLen[$candLen])) {
                continue;
            }

            foreach ($byLen[$candLen] as $entry) {
                $score = self::similarityPercent($compactKey, $entry['compact']);
                if ($score < self::SIMILARITY_THRESHOLD) {
                    continue;
                }

                $regMatches = $acRegNorm !== '' && $entry['reg'] === $acRegNorm;
                if ($score > $bestScore || ($score === $bestScore && $regMatches && ! $bestRegMatch)) {
                    $bestItem = $entry['item'];
                    $bestScore = $score;
                    $bestRegMatch = $regMatches;
                }
            }
        }

        return $bestItem;
    }

    private static function normalizeReg(?string $reg): string
    {
        return (string) preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $reg));
    }
}
