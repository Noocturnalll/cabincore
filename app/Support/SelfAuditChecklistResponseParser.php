<?php

namespace App\Support;

/**
 * Parses serialized Lion Air Self Audit CHECK_LIST_RESPONS payloads such as:
 * <1-1>SAT|GOOD CONDITION||</1-1><5-2>UNSAT|WASH BASHIN AT LAVATORY E FOUND CLOGGED|(3113075)|</5-2>
 * and multi-defect entries separated by <+>:
 * <1-1>UNSAT|Fuselage...|(3113034)|<+>UNSAT|Wings...|(3113066)|</1-1>
 */
class SelfAuditChecklistResponseParser
{
    public static function isSerialized(?string $raw): bool
    {
        if ($raw === null) {
            return false;
        }

        $trimmed = trim($raw);
        if ($trimmed === '' || ! str_contains($trimmed, '<') || ! str_contains($trimmed, '</')) {
            return false;
        }

        return preg_match('/<\d+-\d+>.*<\/\d+-\d+>/s', $trimmed) === 1;
    }

    /**
     * @return array{
     *     items: array<string, string>,
     *     defects: array<int, array{
     *         category_code: string,
     *         item_no: int,
     *         item_key: string,
     *         description: string,
     *         ref: string
     *     }>
     * }
     */
    public static function parse(string $raw): array
    {
        $items = [];
        $defects = [];

        if (! preg_match_all('/<(\d+)-(\d+)>(.*?)<\/\1-\2>/s', $raw, $matches, PREG_SET_ORDER)) {
            return ['items' => $items, 'defects' => $defects];
        }

        $maxByGroup = [];
        foreach ($matches as $m) {
            $groupNo = (int) $m[1];
            $itemNo = (int) $m[2];
            $maxByGroup[$groupNo] = max($maxByGroup[$groupNo] ?? 0, $itemNo);
        }

        // Lion Air's 23-item form uses group 4 (8 items) for Cabin (E in CBM) and group 5 (4 items) for Lavatory (D in CBM).
        $groupMap = ($maxByGroup[4] ?? 0) > 4
            ? [1 => 'A', 2 => 'B', 3 => 'C', 4 => 'E', 5 => 'D']
            : [1 => 'A', 2 => 'B', 3 => 'C', 4 => 'D', 5 => 'E'];

        foreach ($matches as $m) {
            $groupNo = (int) $m[1];
            $itemNo = (int) $m[2];
            $body = trim($m[3]);

            $catCode = $groupMap[$groupNo] ?? chr(64 + max(1, min(26, $groupNo)));
            $itemKey = "{$catCode}_{$itemNo}";

            $entries = preg_split('/\s*<\+>\s*/', $body) ?: [$body];
            $resolvedStatus = $items[$itemKey] ?? null;

            foreach ($entries as $entry) {
                $entry = trim($entry);
                if ($entry === '') {
                    continue;
                }

                $parts = explode('|', $entry);
                $statusRaw = strtoupper(trim($parts[0] ?? ''));
                $descRaw = trim($parts[1] ?? '');
                $refRaw = trim($parts[2] ?? '');

                $normalized = match (true) {
                    in_array($statusRaw, ['SAT', 'SATISFIED', 'OK', 'PASS', 'PASSED', 'YES', 'COMPLY'], true) => 'SAT',
                    in_array($statusRaw, ['N/A', 'NA', 'NOT APPLICABLE'], true) => 'N/A',
                    in_array($statusRaw, ['NP', 'NOT PERFORMED'], true) => 'NP',
                    in_array($statusRaw, ['UNSAT', 'UNSATISFIED', 'UN', 'FAIL', 'FAILED', 'NO', 'DEFECT', 'FINDING', 'OPEN'], true) => 'UN',
                    default => null,
                };

                if ($normalized === 'UN') {
                    $resolvedStatus = 'UN';
                    $cleanRef = trim($refRaw, " \t\n\r\0\x0B()");
                    $defects[] = [
                        'category_code' => $catCode,
                        'item_no' => $itemNo,
                        'item_key' => $itemKey,
                        'description' => $descRaw,
                        'ref' => $cleanRef,
                    ];
                } elseif ($normalized !== null && $resolvedStatus !== 'UN') {
                    $resolvedStatus = $normalized;
                }
            }

            if ($resolvedStatus !== null) {
                $items[$itemKey] = $resolvedStatus;
            }
        }

        return [
            'items' => $items,
            'defects' => $defects,
        ];
    }

    public static function extractReadableDescription(?string $raw): string
    {
        if ($raw === null) {
            return '';
        }

        $trimmed = trim($raw);
        if (! self::isSerialized($trimmed)) {
            return $trimmed;
        }

        $parsed = self::parse($trimmed);
        $descriptions = [];
        $seen = [];

        foreach ($parsed['defects'] as $defect) {
            $desc = trim($defect['description']);
            if ($desc === '') {
                continue;
            }
            $key = strtoupper($desc);
            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $descriptions[] = $desc;
            }
        }

        return implode('; ', $descriptions);
    }

    /**
     * @return array<int, string>
     */
    public static function extractRefs(?string $raw): array
    {
        if ($raw === null || ! self::isSerialized($raw)) {
            return [];
        }

        $parsed = self::parse($raw);
        $refs = [];
        $seen = [];

        foreach ($parsed['defects'] as $defect) {
            $ref = trim($defect['ref']);
            if ($ref === '') {
                continue;
            }
            $key = strtoupper($ref);
            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $refs[] = $ref;
            }
        }

        return $refs;
    }
}
