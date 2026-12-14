<?php

namespace App\Services\Dja;

use App\Models\DjaDescriptionFilter;
use App\Models\DjaFilterIgnore;
use App\Models\DjaSyncReview;
use Illuminate\Support\Facades\Schema;

/**
 * One pipeline for a planner row: map -> (Quick Filter | human decision | rules) -> store, or park in the review queue.
 * Shared by the Google Sheets sync and the Excel import so both behave identically.
 */
class DjaIngestor
{
    /** @var array<string, string> row_key => accepted|rejected */
    private array $decisions = [];

    /** @var array<string, array<string, true>> kind => [normalized_key => true] */
    private array $filtersByKind = [
        'wo' => [],
        'dmi' => [],
    ];

    /** @var array<string, string> row_key => content_hash */
    private array $ignoredHashes = [];

    /** @var array<string, int> */
    private array $stats = [];

    private bool $ready = false;

    public function __construct(
        private DjaRowMapper $mapper,
        private DjaClassifier $classifier,
        private DjaPersister $persister,
    ) {}

    /** Reset counters and reload the human decisions, saved description filters, and ignored hashes. Call once per sync run. */
    public function begin(): void
    {
        $this->decisions = DjaSyncReview::whereNotNull('decision')->pluck('decision', 'row_key')->all();

        $this->filtersByKind = ['wo' => [], 'dmi' => []];
        if (Schema::hasTable('dja_description_filters')) {
            $filters = DjaDescriptionFilter::query()
                ->where('is_active', true)
                ->get(['kind', 'normalized_key']);

            foreach ($filters as $filter) {
                $kind = strtolower(trim((string) $filter->kind));
                $normKey = (string) $filter->normalized_key;
                if ($normKey !== '' && isset($this->filtersByKind[$kind])) {
                    $this->filtersByKind[$kind][$normKey] = true;
                }
            }
        }

        $this->ignoredHashes = Schema::hasTable('dja_filter_ignores')
            ? DjaFilterIgnore::query()->pluck('content_hash', 'row_key')->all()
            : [];

        $this->stats = [
            'created' => 0, 'updated' => 0, 'unchanged' => 0,
            'review' => 0, 'rejected' => 0, 'manual_accepted' => 0, 'manual_rejected' => 0,
            'filtered' => 0, 'ignored' => 0,
        ];
        $this->ready = true;
    }

    /** @return array<string, int> */
    public function stats(): array
    {
        return $this->stats;
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $headerMap
     * @return string|null the task id when the row is part of the DJA, null when it was skipped / parked
     */
    public function ingest(string $tab, array $row, array $headerMap, ?string $spreadsheetId, ?string $targetDate = null, bool $forceAccept = false): ?string
    {
        if (! $this->ready) {
            $this->begin();
        }

        $mapped = $this->mapper->map($tab, $row, $headerMap, $targetDate);
        if ($mapped === null) {
            return null;
        }

        return $this->ingestMapped($tab, $mapped, $spreadsheetId, $targetDate, $forceAccept);
    }

    /**
     * @param  array<string, mixed>  $mapped
     */
    public function ingestMapped(string $tab, array $mapped, ?string $spreadsheetId, ?string $targetDate = null, bool $forceAccept = false): ?string
    {
        if (! $this->ready) {
            $this->begin();
        }

        $key = DjaSyncReview::keyFor($tab, $mapped['task_id'], $mapped['ac_reg'], $mapped['description']);
        $kind = strtolower(trim((string) ($mapped['kind'] ?? '')));
        $canonicalKey = null;
        if (in_array($kind, ['wo', 'dmi', 'nsrdi'], true)) {
            $canonicalTab = match ($kind) {
                'dmi' => 'DJA DMI',
                'nsrdi' => 'DJA NSRD',
                default => 'DJA',
            };
            $canonicalKey = DjaSyncReview::keyFor($canonicalTab, $mapped['task_id'], $mapped['ac_reg'], $mapped['description']);
        }
        $decision = $this->decisions[$key] ?? null;
        $matchesFilter = $this->matchesQuickFilter($kind, $mapped);

        if ($forceAccept) {
            $verdict = ['action' => DjaClassifier::ACCEPT, 'rule' => 'matched.daily_report', 'reason' => 'Cocok dengan dokumen Daily Report.'];
        } elseif ($decision === 'accepted') {
            $verdict = ['action' => DjaClassifier::ACCEPT, 'rule' => 'manual.accepted', 'reason' => 'Diterima manual.'];
            $this->stats['manual_accepted']++;
        } elseif ($decision === 'rejected') {
            $this->stats['manual_rejected']++;
            DjaSyncReview::where('row_key', $key)->update(['last_seen_at' => now()]);

            return null;
        } elseif ($matchesFilter) {
            $verdict = ['action' => DjaClassifier::ACCEPT, 'rule' => 'filter.whitelist', 'reason' => 'Cocok dengan Quick Filter CBM.'];
            $this->stats['filtered']++;
        } else {
            if (in_array($kind, ['wo', 'dmi', 'nsrdi'], true)) {
                $contentHash = DjaFilterIgnore::contentHashFor($mapped);
                $isIgnored = (isset($this->ignoredHashes[$key]) && $this->ignoredHashes[$key] === $contentHash)
                    || ($canonicalKey !== null && isset($this->ignoredHashes[$canonicalKey]) && $this->ignoredHashes[$canonicalKey] === $contentHash);

                if ($isIgnored) {
                    $this->stats['ignored']++;

                    return null;
                }
            }

            $verdict = $this->remembered($mapped) ?? $this->classifier->classify($mapped['kind'], $mapped['ata'], $mapped['category'], $mapped['classify_text'] ?? $mapped['description'], $mapped['log']['work_group'] ?? null);
        }

        if ($verdict['action'] === DjaClassifier::ACCEPT) {
            $stored = $this->persister->store($mapped, $spreadsheetId, $targetDate);
            $this->stats[$stored['result']]++;

            // Drop any pending/ignored queue entries once accepted into DJA
            if ($decision === null || $forceAccept || $matchesFilter) {
                DjaSyncReview::where('row_key', $key)->whereNull('decision')->delete();
                $keysToDelete = [];
                if (isset($this->ignoredHashes[$key])) {
                    $keysToDelete[] = $key;
                    unset($this->ignoredHashes[$key]);
                }
                if ($canonicalKey !== null && $canonicalKey !== $key && isset($this->ignoredHashes[$canonicalKey])) {
                    $keysToDelete[] = $canonicalKey;
                    unset($this->ignoredHashes[$canonicalKey]);
                }
                if ($keysToDelete !== [] && Schema::hasTable('dja_filter_ignores')) {
                    DjaFilterIgnore::whereIn('row_key', $keysToDelete)->delete();
                }
            }

            return $stored['task_id'];
        }

        $this->park($key, $mapped, $verdict, $spreadsheetId);
        $this->stats[$verdict['action'] === DjaClassifier::REVIEW ? 'review' : 'rejected']++;

        return null;
    }

    /**
     * Check if a mapped WO/DMI row matches any active Quick Filter description whitelist.
     *
     * @param  array<string, mixed>  $mapped
     */
    private function matchesQuickFilter(string $kind, array $mapped): bool
    {
        $normKind = strtolower(trim($kind));
        if (! in_array($normKind, ['wo', 'dmi'], true) || empty($this->filtersByKind[$normKind])) {
            return false;
        }

        $candidates = [];
        if ($normKind === 'wo') {
            $taskCard = $mapped['task_card'] ?? ($mapped['log']['task_card'] ?? null);
            $candidates[] = DjaDescriptionFilter::normalizeKey($taskCard);
            $tcDesc = $mapped['task_card_description'] ?? ($mapped['log']['task_card_description'] ?? null);
            $candidates[] = DjaDescriptionFilter::normalizeKey($tcDesc);
        }
        $candidates[] = DjaDescriptionFilter::normalizeKey($mapped['description'] ?? null);

        foreach ($candidates as $candidate) {
            if ($candidate !== '' && isset($this->filtersByKind[$normKind][$candidate])) {
                return true;
            }
        }

        return false;
    }

    /** What people decided about the same job before (WO / DMI only): CBM accepts, LINE rejects, conflicting answers go to review. */
    private function remembered(array $mapped): ?array
    {
        if (! in_array($mapped['kind'], ['wo', 'dmi'], true)) {
            return null;
        }
        $memory = app(ClassificationMemory::class)->lookup($mapped['kind'], $mapped['task_card'] ?? null, $mapped['classify_text'] ?? $mapped['description']);
        if (! $memory) {
            return null;
        }

        return match ($memory['category']) {
            ClassificationMemory::CBM => ['action' => DjaClassifier::ACCEPT, 'rule' => 'memory.cbm', 'reason' => "Task serupa sebelumnya diputuskan CBM ({$memory['hits']}x)."],
            ClassificationMemory::LINE => ['action' => DjaClassifier::REJECT, 'rule' => 'memory.line', 'reason' => "Task serupa sebelumnya diputuskan line maintenance ({$memory['hits']}x)."],
            default => ['action' => DjaClassifier::REVIEW, 'rule' => 'memory.conflict', 'reason' => 'Task serupa pernah diputuskan CBM dan juga line: perlu dilihat lagi.'],
        };
    }

    private function park(string $key, array $mapped, array $verdict, ?string $spreadsheetId): void
    {
        $review = DjaSyncReview::firstOrNew(['row_key' => $key]);
        if (! $review->exists) {
            $review->first_seen_at = now();
        }

        $review->fill([
            'spreadsheet_id' => $spreadsheetId,
            'tab' => $mapped['tab'],
            'kind' => $mapped['kind'],
            'task_id' => $mapped['task_id'],
            'aircraft_registration' => $mapped['ac_reg'],
            'description' => $mapped['description'],
            'ata' => $mapped['ata'],
            'category' => $mapped['category'],
            'bucket' => $verdict['action'],
            'rule' => $verdict['rule'],
            'reason' => $verdict['reason'],
            'payload' => $mapped,
            'last_seen_at' => now(),
        ])->save();
    }

    /** Removes undecided entries that no sync has seen for a while. Returns how many were removed. */
    public function pruneStale(): int
    {
        return DjaSyncReview::whereNull('decision')
            ->where('last_seen_at', '<', now()->subDays(config('dja.review_retention_days', 3)))
            ->delete();
    }
}
