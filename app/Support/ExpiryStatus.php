<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Legacy 5-state helper (`ok` / `yellow` / `red` / `expired` / `none`) preserved for compatibility,
 * paired with the unified 3-2-1 month escalation tiers (`safe` / `early_notice` / `attention` / `critical` / `expired` / `missing`).
 */
class ExpiryStatus
{
    public const NONE = 'none';

    public const OK = 'ok';

    public const YELLOW = 'yellow';

    public const RED = 'red';

    public const EXPIRED = 'expired';

    public const TIER_NONE = 'none';

    public const TIER_MISSING = 'missing';

    public const TIER_SAFE = 'safe';

    public const TIER_EARLY = 'early_notice';

    public const TIER_ATTENTION = 'attention';

    public const TIER_CRITICAL = 'critical';

    public const TIER_EXPIRED = 'expired';

    public static function for(?CarbonInterface $end, int $yellowMonths, int $redMonths, ?CarbonInterface $today = null): string
    {
        if (! $end) {
            return self::NONE;
        }
        $today = ($today ?? now())->copy()->startOfDay();
        $end = $end->copy()->startOfDay();

        if ($end->lt($today)) {
            return self::EXPIRED;
        }
        if ($end->lte($today->copy()->addMonthsNoOverflow($redMonths))) {
            return self::RED;
        }
        if ($end->lte($today->copy()->addMonthsNoOverflow($yellowMonths))) {
            return self::YELLOW;
        }

        return self::OK;
    }

    /**
     * Resolves graduated 3-2-1 month attention tier for any document or training expiry date.
     */
    public static function tier(
        ?CarbonInterface $end,
        int $earlyMonths = 3,
        int $attentionMonths = 2,
        int $criticalMonths = 1,
        ?CarbonInterface $today = null,
        bool $treatNullAsMissing = false
    ): string {
        if (! $end) {
            return $treatNullAsMissing ? self::TIER_MISSING : self::TIER_NONE;
        }

        $today = ($today ?? now())->copy()->startOfDay();
        $end = $end->copy()->startOfDay();

        if ($end->lt($today)) {
            return self::TIER_EXPIRED;
        }

        if ($end->lte($today->copy()->addMonthsNoOverflow($criticalMonths))) {
            return self::TIER_CRITICAL;
        }

        if ($end->lte($today->copy()->addMonthsNoOverflow($attentionMonths))) {
            return self::TIER_ATTENTION;
        }

        if ($end->lte($today->copy()->addMonthsNoOverflow($earlyMonths))) {
            return self::TIER_EARLY;
        }

        return self::TIER_SAFE;
    }

    public static function daysRemaining(?CarbonInterface $end, ?CarbonInterface $today = null): ?int
    {
        if (! $end) {
            return null;
        }

        $today = ($today ?? now())->copy()->startOfDay();
        $end = $end->copy()->startOfDay();

        return (int) $today->diffInDays($end, false);
    }

    public static function tierWeight(string $tier): int
    {
        return match ($tier) {
            self::TIER_EXPIRED => 100,
            self::TIER_CRITICAL => 85,
            self::TIER_ATTENTION => 60,
            self::TIER_EARLY => 25,
            self::TIER_MISSING => 15,
            default => 0,
        };
    }

    public static function isUrgentTier(string $tier): bool
    {
        return in_array($tier, [
            self::TIER_EXPIRED,
            self::TIER_CRITICAL,
            self::TIER_ATTENTION,
            self::TIER_EARLY,
        ], true);
    }

    /**
     * Metadata combining English labels/badges, WCAG non-color symbols, weight, and Indonesian explanatory notes.
     *
     * @return array{
     *   key: string,
     *   label: string,
     *   short_label: string,
     *   icon: string,
     *   weight: int,
     *   days_text: string,
     *   hint_id: string,
     *   badge_class: string,
     *   row_class: string
     * }
     */
    public static function tierMeta(string $tier, ?int $daysRemaining = null): array
    {
        $daysText = match (true) {
            $tier === self::TIER_MISSING => 'Data Missing',
            $tier === self::TIER_NONE => 'N/A',
            $daysRemaining === null => '',
            $daysRemaining < 0 => abs($daysRemaining).'d overdue',
            $daysRemaining === 0 => 'Expires today',
            default => $daysRemaining.'d left',
        };

        return match ($tier) {
            self::TIER_EXPIRED => [
                'key' => self::TIER_EXPIRED,
                'label' => 'Expired',
                'short_label' => 'Expired',
                'icon' => '✕',
                'weight' => 100,
                'days_text' => $daysText,
                'hint_id' => 'Masa berlaku telah habis — segera lakukan pembaruan atau penjadwalan.',
                'badge_class' => 'exp-tier-expired',
                'row_class' => 'exp-row-expired',
            ],
            self::TIER_CRITICAL => [
                'key' => self::TIER_CRITICAL,
                'label' => 'Critical (<= 1 Mo)',
                'short_label' => 'Critical',
                'icon' => '⚠',
                'weight' => 85,
                'days_text' => $daysText,
                'hint_id' => 'Kritis kurang dari 1 bulan — prioritaskan pengajuan perpanjangan / TR segera.',
                'badge_class' => 'exp-tier-critical',
                'row_class' => 'exp-row-critical',
            ],
            self::TIER_ATTENTION => [
                'key' => self::TIER_ATTENTION,
                'label' => 'Need Attention (2–1 Mo)',
                'short_label' => 'Need Attention',
                'icon' => '▲',
                'weight' => 60,
                'days_text' => $daysText,
                'hint_id' => 'Mendekati habis (2–1 bulan lagi) — siapkan berkas atau batch pelatihan.',
                'badge_class' => 'exp-tier-attention',
                'row_class' => 'exp-row-attention',
            ],
            self::TIER_EARLY => [
                'key' => self::TIER_EARLY,
                'label' => 'Early Notice (3–2 Mo)',
                'short_label' => 'Early Notice',
                'icon' => 'ⓘ',
                'weight' => 25,
                'days_text' => $daysText,
                'hint_id' => 'Pengingat awal 3–2 bulan sebelum habis — rekomendasikan slot terdekat.',
                'badge_class' => 'exp-tier-early',
                'row_class' => 'exp-row-early',
            ],
            self::TIER_MISSING => [
                'key' => self::TIER_MISSING,
                'label' => 'Data Missing',
                'short_label' => 'Missing',
                'icon' => '?',
                'weight' => 15,
                'days_text' => 'Missing',
                'hint_id' => 'Tanggal masa berlaku belum terisi di database.',
                'badge_class' => 'exp-tier-missing',
                'row_class' => '',
            ],
            self::TIER_NONE => [
                'key' => self::TIER_NONE,
                'label' => 'N/A',
                'short_label' => 'N/A',
                'icon' => '—',
                'weight' => 0,
                'days_text' => 'N/A',
                'hint_id' => 'Tidak memiliki batas masa berlaku.',
                'badge_class' => 'exp-tier-none',
                'row_class' => '',
            ],
            default => [
                'key' => self::TIER_SAFE,
                'label' => 'Safe (> 3 Mo)',
                'short_label' => 'Safe',
                'icon' => '✓',
                'weight' => 0,
                'days_text' => $daysText,
                'hint_id' => 'Masa berlaku aman lebih dari 3 bulan.',
                'badge_class' => 'exp-tier-safe',
                'row_class' => '',
            ],
        };
    }
}
