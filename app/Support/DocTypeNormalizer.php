<?php

namespace App\Support;

class DocTypeNormalizer
{
    /**
     * Normalizes whole numbers stored as ".0" floats or scientific notation strings by XMLReader/Excel.
     */
    public static function normalizeWholeNumeric(mixed $raw): string
    {
        if ($raw === null || is_bool($raw)) {
            return '';
        }

        if (is_int($raw)) {
            return (string) $raw;
        }

        if (is_float($raw)) {
            if (floor($raw) === $raw) {
                return sprintf('%.0f', $raw);
            }

            return trim((string) $raw);
        }

        $text = trim((string) $raw);
        if ($text === '') {
            return '';
        }

        if (preg_match('/^\d+\.0+$/', $text) === 1) {
            return (string) preg_replace('/\.0+$/', '', $text);
        }

        if (preg_match('/^\d+(?:\.\d+)?[eE][+\-]?\d+$/', $text) === 1 && is_numeric($text)) {
            $num = (float) $text;
            if (floor($num) === $num) {
                return sprintf('%.0f', $num);
            }
        }

        return $text;
    }

    /**
     * Checks whether a doc_type token represents WO (Work Order), including punctuation,
     * zero-substitution, and close typo variants while rejecting unrelated codes like WA or N/O.
     */
    public static function isWoLike(?string $value): bool
    {
        $raw = strtoupper(trim((string) $value));
        if ($raw === '') {
            return false;
        }

        $compact = (string) preg_replace('/\s+|[\/\.\-_\\\\:;,\(\)\[\]\{\}\'"]+/', '', $raw);
        if ($compact === '') {
            return false;
        }

        $oNorm = str_replace('0', 'O', $compact);

        if ($oNorm === 'WO' || in_array($oNorm, ['WOO', 'WWO', 'WLO', 'WORKORDER'], true)) {
            return true;
        }

        if (strlen($oNorm) >= 7 && str_starts_with($oNorm, 'W')) {
            similar_text($oNorm, 'WORKORDER', $pct);

            return $pct >= 85.0;
        }

        return false;
    }

    /**
     * Normalizes a single doc_type value, collapsing any WO/W/O/w.o variant to "WO".
     */
    public static function normalize(?string $docType): ?string
    {
        $clean = strtoupper(self::normalizeWholeNumeric((string) preg_replace('/\s+/', ' ', trim((string) $docType))));
        if (in_array($clean, ['', '-', 'N/A', 'NA', 'NONE'], true)) {
            return null;
        }

        if (self::isWoLike($clean)) {
            return 'WO';
        }

        if (in_array($clean, ['AIRCRAFT FLIGHT MAINTENANCE LOG', 'A/F/M/L'], true)) {
            return 'AFML';
        }

        return mb_substr($clean, 0, 60);
    }

    /**
     * Normalizes a paired DOC TYPE and NO. DOC input from Excel or UI forms.
     *
     * @return array{0: ?string, 1: ?string}
     */
    public static function normalizePair(mixed $rawDocType, mixed $rawNoDoc, ?string $cleaningType = null): array
    {
        $doc = strtoupper(self::normalizeWholeNumeric((string) preg_replace('/\s+/', ' ', trim((string) $rawDocType))));
        $no = self::normalizeWholeNumeric((string) preg_replace('/\s+/', ' ', trim((string) $rawNoDoc)));

        if (in_array($doc, ['', '-', 'N/A', 'NA', 'NONE'], true)) {
            $doc = '';
        }
        if (in_array(strtoupper($no), ['', '-', 'N/A', 'NA', 'NONE'], true)) {
            $no = '';
        }

        $isDeepCleaning = in_array($cleaningType, ['DCI', 'DCE'], true);

        if (
            preg_match('/^(?:W[\s\/\.\-_\\\\:]*[O0]|W[\s\/\.\-_]*L[\s\/\.\-_]*[O0]|WORK[\s\.\-_]*ORD(?:ER|R)|WORK[\s\.\-_]*ODER)[\s\/\.\-_:#]+([A-Z0-9][A-Z0-9\-\/]*)$/i', $doc, $m) === 1
            || preg_match('/^(?:W[\s\/\.\-_\\\\:]*[O0])(\d{4,10})$/i', $doc, $m) === 1
        ) {
            $doc = 'WO';
            if ($no === '' || ($isDeepCleaning && in_array(strtoupper($no), ['RON', 'TRANSIT'], true))) {
                $no = strtoupper(trim($m[1]));
            }
        } elseif ($doc !== '' && self::isWoLike($doc)) {
            $doc = 'WO';
        }

        if (
            preg_match('/^(?:W[\s\/\.\-_\\\\:]*[O0]|WORK[\s\.\-_]*ORDER)[\s\/\.\-_:#]+([A-Z0-9][A-Z0-9\-]*)$/i', $no, $m) === 1
            || preg_match('/^(?:W[\s\/\.\-_\\\\:]*[O0])(\d{4,10})$/i', $no, $m) === 1
        ) {
            $no = strtoupper(trim($m[1]));
            if ($doc === '') {
                $doc = 'WO';
            }
        }

        if ($isDeepCleaning && preg_match('/^\d{5,9}$/', $doc) === 1) {
            if ($no === '' || in_array(strtoupper($no), ['RON', 'TRANSIT'], true)) {
                $no = $doc;
                $doc = 'WO';
            }
        }

        if ($no !== '') {
            $no = DocNoNormalizer::normalizeOrEmpty($no);
        }

        return [
            $doc !== '' ? mb_substr($doc, 0, 60) : null,
            $no !== '' ? mb_substr($no, 0, 100) : null,
        ];
    }
}
