<?php

namespace App\Support;

class DocNoNormalizer
{
    /**
     * Normalize a document number by stripping ALL whitespace (leading, middle, trailing,
     * including Unicode NBSP / zero-width / BOM), removing leading Excel apostrophe and
     * whole-number ".0" suffix, and uppercasing. Non-whitespace punctuation such as "-" or "/"
     * is preserved.
     */
    public static function normalize(mixed $value): ?string
    {
        if ($value === null || is_bool($value)) {
            return null;
        }

        if (is_float($value) && floor($value) === $value) {
            $value = sprintf('%.0f', $value);
        }

        $text = (string) preg_replace('/[\s\x{00A0}\x{200B}-\x{200D}\x{FEFF}]+/u', '', (string) $value);
        $text = ltrim($text, "'");
        $text = strtoupper($text);

        if (preg_match('/^\d+\.0+$/', $text) === 1) {
            $text = (string) preg_replace('/\.0+$/', '', $text);
        }

        return $text === '' ? null : $text;
    }

    public static function normalizeOrEmpty(mixed $value): string
    {
        return self::normalize($value) ?? '';
    }
}
