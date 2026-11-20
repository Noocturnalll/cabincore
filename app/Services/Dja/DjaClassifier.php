<?php

namespace App\Services\Dja;

/**
 * Clean, deterministic classifier for planner-sheet DJA rows (WO / DMI / NSRDI).
 *
 * Automatic keyword-based filtering is intentionally omitted:
 * - WO and DMI rows are accepted directly without keyword rules (manual human decisions still take precedence in DjaIngestor).
 * - NSRDI rows are classified strictly by their explicit CATEGORY column.
 */
class DjaClassifier
{
    public const ACCEPT = 'accept';

    public const REVIEW = 'review';

    public const REJECT = 'reject';

    /** @var array<string, mixed> */
    private array $config;

    /**
     * @param  array<string, mixed>|null  $config
     */
    public function __construct(?array $config = null)
    {
        $this->config = $config ?? (array) config('dja', []);
    }

    /**
     * @param  string  $kind  'wo' | 'dmi' | 'nsrdi'
     * @return array{action: string, rule: string, reason: string}
     */
    public function classify(string $kind, ?string $ata, ?string $category, ?string $description, ?string $workGroup = null): array
    {
        if (strtolower(trim($kind)) === 'nsrdi') {
            return $this->classifyNsrdi($category);
        }

        return $this->result(
            self::ACCEPT,
            'dja.direct',
            'Diterima langsung tanpa filter keyword otomatis.'
        );
    }

    /**
     * Classify NSRDI rows solely by their explicit category value.
     *
     * @return array{action: string, rule: string, reason: string}
     */
    private function classifyNsrdi(?string $category): array
    {
        $normalizedCategory = strtoupper(trim((string) $category));
        $allowed = array_map(
            static fn (mixed $item): string => strtoupper(trim((string) $item)),
            (array) ($this->config['nsrdi_categories'] ?? ['CBM', 'PAINTING', 'CABIN', 'INTERIOR', 'CABIN MAINTENANCE', 'AOC', 'NSRDI'])
        );

        if ($normalizedCategory === '') {
            return $this->result(self::REVIEW, 'nsrdi.no_category', 'Kolom CATEGORY kosong, perlu konfirmasi manual.');
        }

        if (in_array($normalizedCategory, $allowed, true)) {
            return $this->result(self::ACCEPT, 'nsrdi.category', "Kategori {$normalizedCategory}.");
        }

        return $this->result(
            self::REJECT,
            'nsrdi.category_excluded',
            "Kategori {$normalizedCategory} bukan ".implode('/', $allowed).'.'
        );
    }

    /**
     * Return default NSRDI category without keyword-based guessing.
     *
     * @return array{category: ?string, check: bool}
     */
    public function nsrdiCategory(?string $description): array
    {
        if ($this->normalise((string) $description) === '') {
            return ['category' => null, 'check' => false];
        }

        return ['category' => 'CBM', 'check' => false];
    }

    public function inferNsrdiCategory(?string $description): ?string
    {
        return $this->nsrdiCategory($description)['category'];
    }

    /**
     * Extract a two-digit ATA chapter prefix from a task card code when present.
     */
    public static function ataFromTaskCard(?string $taskCard): ?string
    {
        $card = strtoupper(trim((string) $taskCard));
        if ($card === '' || str_starts_with($card, '999999')) {
            return null;
        }

        foreach (['/^(\d{2})\d{4}-/', '/^[A-Z0-9]+-(\d{2})\d{4}-/', '/-(\d{2})-\d{2,4}(?:-|$)/'] as $pattern) {
            if (preg_match($pattern, $card, $m)) {
                return $m[1];
            }
        }

        return null;
    }

    /**
     * Normalise text to uppercase alphanumeric words separated by single spaces.
     */
    public function normalise(string $text): string
    {
        return trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/[^A-Z0-9]+/', ' ', strtoupper($text))));
    }

    /**
     * @return array{action: string, rule: string, reason: string}
     */
    private function result(string $action, string $rule, string $reason): array
    {
        return [
            'action' => $action,
            'rule' => $rule,
            'reason' => $reason,
        ];
    }
}
