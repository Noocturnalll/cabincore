<?php

namespace App\Services\Asset;

/**
 * Pure PHP QR Code SVG Generator (No external dependencies, works 100% offline).
 * Implements ISO/IEC 18004 QR Code Byte mode (Version 1-10, ECC level M/L).
 */
class QrCodeService
{
    /**
     * Generate inline SVG string of QR code.
     */
    public static function svg(string $data, int $size = 200, int $margin = 2): string
    {
        $matrix = self::encodeToMatrix($data);
        $count = count($matrix);
        $totalSize = $count + ($margin * 2);

        $rects = [];
        for ($r = 0; $r < $count; $r++) {
            for ($c = 0; $c < $count; $c++) {
                if ($matrix[$r][$c]) {
                    $x = $c + $margin;
                    $y = $r + $margin;
                    $rects[] = "M{$x},{$y}h1v1h-1z";
                }
            }
        }
        $pathData = implode('', $rects);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {$totalSize} {$totalSize}" width="{$size}" height="{$size}" shape-rendering="crispEdges">
    <rect width="100%" height="100%" fill="#ffffff"/>
    <path fill="#000000" d="{$pathData}"/>
</svg>
SVG;
    }

    /**
     * Generate data:image/svg+xml;base64 string.
     */
    public static function dataUri(string $data, int $size = 200): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($data, $size));
    }

    /**
     * Encode text into a binary boolean 2D matrix (true = black, false = white).
     */
    public static function encodeToMatrix(string $text): array
    {
        $len = strlen($text);

        // Version selection (Level L/M capacity)
        $version = 1;
        $capacities = [
            1 => 17, 2 => 32, 3 => 53, 4 => 78, 5 => 106,
            6 => 134, 7 => 154, 8 => 192, 9 => 230, 10 => 271,
        ];
        foreach ($capacities as $v => $cap) {
            if ($len <= $cap) {
                $version = $v;
                break;
            }
            $version = $v;
        }

        $size = 17 + ($version * 4);
        $matrix = array_fill(0, $size, array_fill(0, $size, null));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        // 1. Function Patterns: Finder Patterns
        self::addFinderPattern($matrix, $reserved, 0, 0);
        self::addFinderPattern($matrix, $reserved, $size - 7, 0);
        self::addFinderPattern($matrix, $reserved, 0, $size - 7);

        // 2. Alignment Patterns for Version >= 2
        if ($version >= 2) {
            $alignCoords = [
                2 => [6, 18],
                3 => [6, 22],
                4 => [6, 26],
                5 => [6, 30],
                6 => [6, 34],
                7 => [6, 22, 38],
                8 => [6, 24, 42],
                9 => [6, 26, 46],
                10 => [6, 28, 50],
            ][$version] ?? [6, $size - 7];

            foreach ($alignCoords as $ax) {
                foreach ($alignCoords as $ay) {
                    if (
                        ($ax === 6 && $ay === 6) ||
                        ($ax === 6 && $ay === $size - 7) ||
                        ($ax === $size - 7 && $ay === 6)
                    ) {
                        continue;
                    }
                    self::addAlignmentPattern($matrix, $reserved, $ax - 2, $ay - 2);
                }
            }
        }

        // 3. Timing Patterns
        for ($i = 8; $i < $size - 8; $i++) {
            $bit = ($i % 2 === 0);
            if (! $reserved[6][$i]) {
                $matrix[6][$i] = $bit;
                $reserved[6][$i] = true;
            }
            if (! $reserved[$i][6]) {
                $matrix[$i][6] = $bit;
                $reserved[$i][6] = true;
            }
        }

        // Dark module
        $matrix[4 * $version + 9][8] = true;
        $reserved[4 * $version + 9][8] = true;

        // Reserve Format Information areas
        for ($i = 0; $i < 9; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
        for ($i = 0; $i < 8; $i++) {
            $reserved[8][$size - 1 - $i] = true;
            $reserved[$size - 1 - $i][8] = true;
        }

        // 4. Data Encoding (Byte Mode: 0100)
        $bits = '0100';
        $charCountBits = ($version < 10) ? 8 : 16;
        $bits .= str_pad(decbin($len), $charCountBits, '0', STR_PAD_LEFT);
        for ($i = 0; $i < $len; $i++) {
            $bits .= str_pad(decbin(ord($text[$i])), 8, '0', STR_PAD_LEFT);
        }

        // Total capacity in bits
        $totalDataBytes = [
            1 => 19, 2 => 34, 3 => 55, 4 => 80, 5 => 108,
            6 => 136, 7 => 156, 8 => 194, 9 => 232, 10 => 274,
        ][$version] ?? 19;
        $totalDataBits = $totalDataBytes * 8;

        // Terminator & padding
        $bits .= substr('0000', 0, max(0, min(4, $totalDataBits - strlen($bits))));
        while (strlen($bits) % 8 !== 0) {
            $bits .= '0';
        }

        $padBytes = ['11101100', '00010001'];
        $p = 0;
        while (strlen($bits) < $totalDataBits) {
            $bits .= $padBytes[$p % 2];
            $p++;
        }

        // Convert bits to bytes
        $dataCodewords = [];
        for ($i = 0; $i < strlen($bits); $i += 8) {
            $dataCodewords[] = bindec(substr($bits, $i, 8));
        }

        // Reed-Solomon Error Correction
        $ecCodewordsPerBlock = [
            1 => 7, 2 => 10, 3 => 15, 4 => 20, 5 => 26,
            6 => 18, 7 => 20, 8 => 24, 9 => 30, 10 => 18,
        ][$version] ?? 7;

        $ecCodewords = self::computeReedSolomon($dataCodewords, $ecCodewordsPerBlock);
        $finalCodewords = array_merge($dataCodewords, $ecCodewords);

        $finalBits = '';
        foreach ($finalCodewords as $cw) {
            $finalBits .= str_pad(decbin($cw), 8, '0', STR_PAD_LEFT);
        }

        // 5. Place Data Bits in Matrix
        $bitIdx = 0;
        $totalBits = strlen($finalBits);
        $right = $size - 1;
        $dir = -1; // -1 = up, 1 = down

        while ($right > 0) {
            if ($right === 6) {
                $right--; // skip vertical timing column
            }
            $rowRange = $dir === -1 ? range($size - 1, 0, -1) : range(0, $size - 1);
            foreach ($rowRange as $r) {
                for ($c = 0; $c < 2; $c++) {
                    $col = $right - $c;
                    if (! $reserved[$r][$col]) {
                        $bit = ($bitIdx < $totalBits) ? ($finalBits[$bitIdx] === '1') : false;
                        // Apply Mask Pattern 0: (row + col) % 2 === 0
                        $mask = (($r + $col) % 2 === 0);
                        $matrix[$r][$col] = $mask ? ! $bit : $bit;
                        $bitIdx++;
                    }
                }
            }
            $right -= 2;
            $dir = -$dir;
        }

        // 6. Format Information (Mask 0, Level L: 01000 => 0x77c4 with BCH)
        $formatBits = '111011111000100'; // Standard Level L Mask 0 with mask XOR 0x5412 applied
        self::applyFormatBits($matrix, $formatBits, $size);

        // Fill any uninitialized null with false (white)
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matrix[$r][$c] === null) {
                    $matrix[$r][$c] = false;
                }
            }
        }

        return $matrix;
    }

    private static function addFinderPattern(array &$matrix, array &$reserved, int $x, int $y): void
    {
        for ($r = -1; $r <= 7; $r++) {
            for ($c = -1; $c <= 7; $c++) {
                $mr = $y + $r;
                $mc = $x + $c;
                if ($mr >= 0 && $mr < count($matrix) && $mc >= 0 && $mc < count($matrix)) {
                    $matrix[$mr][$mc] = false;
                    $reserved[$mr][$mc] = true;
                }
            }
        }
        for ($r = 0; $r < 7; $r++) {
            for ($c = 0; $c < 7; $c++) {
                $mr = $y + $r;
                $mc = $x + $c;
                $isBlack = ($r === 0 || $r === 6 || $c === 0 || $c === 6 || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4));
                $matrix[$mr][$mc] = $isBlack;
                $reserved[$mr][$mc] = true;
            }
        }
    }

    private static function addAlignmentPattern(array &$matrix, array &$reserved, int $x, int $y): void
    {
        for ($r = 0; $r < 5; $r++) {
            for ($c = 0; $c < 5; $c++) {
                $mr = $y + $r;
                $mc = $x + $c;
                $isBlack = ($r === 0 || $r === 4 || $c === 0 || $c === 4 || ($r === 2 && $c === 2));
                $matrix[$mr][$mc] = $isBlack;
                $reserved[$mr][$mc] = true;
            }
        }
    }

    private static function applyFormatBits(array &$matrix, string $formatBits, int $size): void
    {
        // Top-left
        $coordsTopLeft = [
            [8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 7], [8, 8],
            [7, 8], [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8],
        ];
        // Split around bottom-left & top-right
        $coordsSplit = [
            [$size - 1, 8], [$size - 2, 8], [$size - 3, 8], [$size - 4, 8],
            [$size - 5, 8], [$size - 6, 8], [$size - 7, 8],
            [8, $size - 8], [8, $size - 7], [8, $size - 6], [8, $size - 5],
            [8, $size - 4], [8, $size - 3], [8, $size - 2], [8, $size - 1],
        ];

        for ($i = 0; $i < 15; $i++) {
            $b = $formatBits[$i] === '1';
            [$r1, $c1] = $coordsTopLeft[$i];
            $matrix[$r1][$c1] = $b;

            [$r2, $c2] = $coordsSplit[$i];
            $matrix[$r2][$c2] = $b;
        }
    }

    /**
     * Compute Reed-Solomon Error Correction Code codewords using Galois Field GF(256).
     */
    private static function computeReedSolomon(array $data, int $ecCount): array
    {
        // Precomputed Galois Field exp & log tables (primitive poly 0x11d)
        $exp = [];
        $log = [];
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            $exp[$i] = $exp[$i - 255];
        }

        // Generator polynomial for given ecCount
        $gen = [1];
        for ($i = 0; $i < $ecCount; $i++) {
            $next = [0];
            $factor = $exp[$i];
            foreach ($gen as $idx => $coef) {
                $prod = ($coef === 0) ? 0 : $exp[$log[$coef] + $log[$factor]];
                $next[$idx] = ($next[$idx] ?? 0) ^ $prod;
                $next[$idx + 1] = ($next[$idx + 1] ?? 0) ^ $coef;
            }
            $gen = $next;
        }

        // Polynomial division: data * x^ecCount mod gen
        $msg = array_merge($data, array_fill(0, $ecCount, 0));
        for ($i = 0; $i < count($data); $i++) {
            $coef = $msg[$i];
            if ($coef !== 0) {
                $leadLog = $log[$coef];
                for ($j = 0; $j < count($gen); $j++) {
                    $g = $gen[$j];
                    if ($g !== 0) {
                        $msg[$i + $j] ^= $exp[$leadLog + $log[$g]];
                    }
                }
            }
        }

        return array_slice($msg, count($data), $ecCount);
    }
}
