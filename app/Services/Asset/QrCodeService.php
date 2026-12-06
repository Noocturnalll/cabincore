<?php

namespace App\Services\Asset;

use App\Models\Asset;

/**
 * Pure PHP ISO/IEC 18004 QR Code SVG Generator (Versions 1-10, ECC Level L, Mask 0-7)
 * with HMAC verification helpers for official Asset Passport URLs.
 */
class QrCodeService
{
    /** @var array<int, string> Level L format info strings (masked with 0x5412) indexed by mask 0..7 */
    private const FORMAT_BITS_L = [
        0 => '111011111000100',
        1 => '111001011110011',
        2 => '111110110101010',
        3 => '111100010011101',
        4 => '110011000101111',
        5 => '110001100011000',
        6 => '110110001000001',
        7 => '110100101110110',
    ];

    /** @var array<int, int> 18-bit BCH(18,6) Version Info bitmasks for Versions 7-10 */
    private const VERSION_BITS = [
        7 => 0x07C94,
        8 => 0x085BC,
        9 => 0x09A99,
        10 => 0x0A4D3,
    ];

    /** @var array<int, array{0: int, 1: array<int, array{0: int, 1: int}>}> Level L EC spec [ecPerBlock, [[count, dataLen], ...]] */
    private const EC_SPECS_L = [
        1 => [7, [[1, 19]]],
        2 => [10, [[1, 34]]],
        3 => [15, [[1, 55]]],
        4 => [20, [[1, 80]]],
        5 => [26, [[1, 108]]],
        6 => [18, [[2, 68]]],
        7 => [20, [[2, 78]]],
        8 => [24, [[2, 97]]],
        9 => [30, [[2, 116]]],
        10 => [18, [[2, 68], [2, 69]]],
    ];

    /** @var array<int, array<int, int>> Alignment pattern centers per Version */
    private const ALIGN_COORDS = [
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    /**
     * Build the signed track URL encoded in CBM Asset QR codes.
     */
    public static function assetTrackUrl(Asset $asset): string
    {
        return route('assets.track', [
            'code' => $asset->code,
            'sig' => self::signatureForAsset($asset),
        ]);
    }

    /**
     * Compute a deterministic HMAC verification token bound to asset ID and code.
     */
    public static function signatureForAsset(Asset $asset): string
    {
        $payload = 'cbm-asset-v1|'.$asset->id.'|'.strtoupper(trim((string) $asset->code));

        return substr(hash_hmac('sha256', $payload, (string) config('app.key')), 0, 12);
    }

    /**
     * Verify a scanned signature token against the asset in constant time.
     */
    public static function verifyAssetSignature(Asset $asset, ?string $signature): bool
    {
        $sig = strtolower(trim((string) $signature));
        if ($sig === '') {
            return false;
        }

        return hash_equals(self::signatureForAsset($asset), $sig);
    }

    /**
     * Generate inline SVG string of an ISO/IEC 18004 QR code with quiet zone >= 4 modules.
     */
    public static function svg(string $data, int $size = 200, int $margin = 4): string
    {
        $margin = max(4, $margin);
        $matrix = self::encodeToMatrix($data);
        $count = count($matrix);
        $totalSize = $count + ($margin * 2);

        // Merge consecutive dark modules horizontally to avoid subpixel seams on scaled SVG rasterization
        $paths = [];
        for ($r = 0; $r < $count; $r++) {
            $y = $r + $margin;
            $c = 0;
            while ($c < $count) {
                if (! $matrix[$r][$c]) {
                    $c++;

                    continue;
                }
                $startX = $c + $margin;
                $runLen = 1;
                while ($c + $runLen < $count && $matrix[$r][$c + $runLen]) {
                    $runLen++;
                }
                $paths[] = "M{$startX},{$y}h{$runLen}v1h-{$runLen}z";
                $c += $runLen;
            }
        }
        $pathData = implode('', $paths);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {$totalSize} {$totalSize}" width="{$size}" height="{$size}" shape-rendering="geometricPrecision" style="display:block;max-width:100%;height:auto;aspect-ratio:1/1;">
    <rect width="100%" height="100%" fill="#ffffff"/>
    <path fill="#000000" d="{$pathData}"/>
</svg>
SVG;
    }

    /**
     * Generate crisp integer-scaled PNG data URI for universal camera / Google Lens scanning.
     */
    public static function pngDataUri(string $data, int $size = 240, int $margin = 4): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return self::dataUri($data, $size);
        }

        $margin = max(4, $margin);
        $matrix = self::encodeToMatrix($data);
        $count = count($matrix);
        $totalSize = $count + ($margin * 2);
        $scale = max(6, (int) ceil($size / max(1, $totalSize)));
        $imgSize = $totalSize * $scale;

        $img = imagecreatetruecolor($imgSize, $imgSize);
        if ($img === false) {
            return self::dataUri($data, $size);
        }

        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        imagefilledrectangle($img, 0, 0, $imgSize - 1, $imgSize - 1, $white);

        for ($r = 0; $r < $count; $r++) {
            for ($c = 0; $c < $count; $c++) {
                if ($matrix[$r][$c]) {
                    $x1 = ($c + $margin) * $scale;
                    $y1 = ($r + $margin) * $scale;
                    imagefilledrectangle($img, $x1, $y1, $x1 + $scale - 1, $y1 + $scale - 1, $black);
                }
            }
        }

        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);

        if (! is_string($png) || $png === '') {
            return self::dataUri($data, $size);
        }

        return 'data:image/png;base64,'.base64_encode($png);
    }

    /**
     * Generate data:image/svg+xml;base64 string.
     */
    public static function dataUri(string $data, int $size = 200): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($data, $size));
    }

    /**
     * Encode text into an ISO/IEC 18004 boolean 2D matrix (true = dark, false = light).
     *
     * @return array<int, array<int, bool>>
     */
    public static function encodeToMatrix(string $text): array
    {
        $len = strlen($text);

        $capacities = [
            1 => 17, 2 => 32, 3 => 53, 4 => 78, 5 => 106,
            6 => 134, 7 => 154, 8 => 192, 9 => 230, 10 => 271,
        ];
        $version = 10;
        foreach ($capacities as $v => $cap) {
            if ($len <= $cap) {
                $version = $v;
                break;
            }
        }

        // Clamp oversized inputs to V10 max capacity to keep encoder deterministic
        if ($len > 271) {
            $text = substr($text, 0, 271);
            $len = 271;
        }

        $size = 17 + ($version * 4);
        $baseMatrix = array_fill(0, $size, array_fill(0, $size, null));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        // 1. Finder Patterns & Separators
        self::addFinderPattern($baseMatrix, $reserved, 0, 0);
        self::addFinderPattern($baseMatrix, $reserved, $size - 7, 0);
        self::addFinderPattern($baseMatrix, $reserved, 0, $size - 7);

        // 2. Alignment Patterns (Version >= 2)
        if ($version >= 2) {
            $alignCoords = self::ALIGN_COORDS[$version] ?? [6, $size - 7];
            foreach ($alignCoords as $ax) {
                foreach ($alignCoords as $ay) {
                    if (
                        ($ax === 6 && $ay === 6) ||
                        ($ax === 6 && $ay === $size - 7) ||
                        ($ax === $size - 7 && $ay === 6)
                    ) {
                        continue;
                    }
                    self::addAlignmentPattern($baseMatrix, $reserved, $ax - 2, $ay - 2);
                }
            }
        }

        // 3. Timing Patterns
        for ($i = 8; $i < $size - 8; $i++) {
            $bit = ($i % 2 === 0);
            if (! $reserved[6][$i]) {
                $baseMatrix[6][$i] = $bit;
                $reserved[6][$i] = true;
            }
            if (! $reserved[$i][6]) {
                $baseMatrix[$i][6] = $bit;
                $reserved[$i][6] = true;
            }
        }

        // 4. Dark Module
        $baseMatrix[4 * $version + 9][8] = true;
        $reserved[4 * $version + 9][8] = true;

        // 5. Reserve Format Information Areas
        for ($i = 0; $i < 9; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
        for ($i = 0; $i < 8; $i++) {
            $reserved[8][$size - 1 - $i] = true;
            $reserved[$size - 1 - $i][8] = true;
        }

        // 6. Version Information (Versions 7-10)
        if ($version >= 7 && isset(self::VERSION_BITS[$version])) {
            self::applyVersionBits($baseMatrix, $reserved, self::VERSION_BITS[$version], $size);
        }

        // 7. Byte-Mode Data Encoding + Terminator + Pad Bytes
        [$ecPerBlock, $blockGroups] = self::EC_SPECS_L[$version];
        $totalDataBytes = 0;
        foreach ($blockGroups as [$cnt, $dLen]) {
            $totalDataBytes += $cnt * $dLen;
        }
        $totalDataBits = $totalDataBytes * 8;

        $bits = '0100';
        $charCountBits = ($version < 10) ? 8 : 16;
        $bits .= str_pad(decbin($len), $charCountBits, '0', STR_PAD_LEFT);
        for ($i = 0; $i < $len; $i++) {
            $bits .= str_pad(decbin(ord($text[$i])), 8, '0', STR_PAD_LEFT);
        }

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

        $dataCodewords = [];
        for ($i = 0; $i < $totalDataBits; $i += 8) {
            $dataCodewords[] = bindec(substr($bits, $i, 8));
        }

        // 8. Split into Blocks, Compute Reed-Solomon EC Codewords, and Interleave
        $dataBlocks = [];
        $ecBlocks = [];
        $offset = 0;
        foreach ($blockGroups as [$blockCount, $blockDataLen]) {
            for ($b = 0; $b < $blockCount; $b++) {
                $slice = array_slice($dataCodewords, $offset, $blockDataLen);
                $offset += $blockDataLen;
                $dataBlocks[] = $slice;
                $ecBlocks[] = self::computeReedSolomon($slice, $ecPerBlock);
            }
        }

        $finalCodewords = [];
        $maxDataBlockLen = max(array_map('count', $dataBlocks));
        for ($c = 0; $c < $maxDataBlockLen; $c++) {
            foreach ($dataBlocks as $blk) {
                if (isset($blk[$c])) {
                    $finalCodewords[] = $blk[$c];
                }
            }
        }
        for ($c = 0; $c < $ecPerBlock; $c++) {
            foreach ($ecBlocks as $ecBlk) {
                $finalCodewords[] = $ecBlk[$c];
            }
        }

        $finalBits = '';
        foreach ($finalCodewords as $cw) {
            $finalBits .= str_pad(decbin($cw), 8, '0', STR_PAD_LEFT);
        }

        // 9. Evaluate Mask Patterns 0..7 and Keep Lowest-Penalty Matrix
        $bestMatrix = null;
        $bestPenalty = PHP_INT_MAX;

        for ($maskId = 0; $maskId <= 7; $maskId++) {
            $candidate = self::placeMaskedData($baseMatrix, $reserved, $finalBits, $size, $maskId);
            self::applyFormatBits($candidate, self::FORMAT_BITS_L[$maskId], $size);
            $penalty = self::calculatePenalty($candidate, $size);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMatrix = $candidate;
            }
        }

        return $bestMatrix ?? [];
    }

    /**
     * Place encoded data/EC bits onto the base matrix using the specified mask pattern (0-7).
     *
     * @param  array<int, array<int, bool|null>>  $baseMatrix
     * @param  array<int, array<int, bool>>  $reserved
     * @return array<int, array<int, bool>>
     */
    private static function placeMaskedData(array $baseMatrix, array $reserved, string $finalBits, int $size, int $maskId): array
    {
        $matrix = $baseMatrix;
        $bitIdx = 0;
        $totalBits = strlen($finalBits);
        $right = $size - 1;
        $dir = -1;

        while ($right > 0) {
            if ($right === 6) {
                $right--;
            }
            $rowRange = $dir === -1 ? range($size - 1, 0, -1) : range(0, $size - 1);
            foreach ($rowRange as $r) {
                for ($c = 0; $c < 2; $c++) {
                    $col = $right - $c;
                    if (! $reserved[$r][$col]) {
                        $bit = ($bitIdx < $totalBits) ? ($finalBits[$bitIdx] === '1') : false;
                        $mask = match ($maskId) {
                            0 => (($r + $col) % 2) === 0,
                            1 => ($r % 2) === 0,
                            2 => ($col % 3) === 0,
                            3 => (($r + $col) % 3) === 0,
                            4 => ((intdiv($r, 2) + intdiv($col, 3)) % 2) === 0,
                            5 => ((($r * $col) % 2) + (($r * $col) % 3)) === 0,
                            6 => (((($r * $col) % 2) + (($r * $col) % 3)) % 2) === 0,
                            7 => (((($r + $col) % 2) + (($r * $col) % 3)) % 2) === 0,
                        };
                        $matrix[$r][$col] = $mask ? ! $bit : $bit;
                        $bitIdx++;
                    }
                }
            }
            $right -= 2;
            $dir = -$dir;
        }

        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matrix[$r][$c] === null) {
                    $matrix[$r][$c] = false;
                }
            }
        }

        return $matrix;
    }

    /**
     * Evaluate ISO/IEC 18004 mask penalty rules (N1..N4).
     *
     * @param  array<int, array<int, bool>>  $matrix
     */
    private static function calculatePenalty(array $matrix, int $size): int
    {
        $penalty = 0;

        // N1: 5+ consecutive modules of same color in rows and columns
        for ($r = 0; $r < $size; $r++) {
            $runRow = 1;
            $runCol = 1;
            for ($c = 1; $c < $size; $c++) {
                if ($matrix[$r][$c] === $matrix[$r][$c - 1]) {
                    $runRow++;
                    if ($runRow === 5) {
                        $penalty += 3;
                    } elseif ($runRow > 5) {
                        $penalty++;
                    }
                } else {
                    $runRow = 1;
                }

                if ($matrix[$c][$r] === $matrix[$c - 1][$r]) {
                    $runCol++;
                    if ($runCol === 5) {
                        $penalty += 3;
                    } elseif ($runCol > 5) {
                        $penalty++;
                    }
                } else {
                    $runCol = 1;
                }
            }
        }

        // N2: 2x2 uniform blocks
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $v = $matrix[$r][$c];
                if ($v === $matrix[$r][$c + 1] && $v === $matrix[$r + 1][$c] && $v === $matrix[$r + 1][$c + 1]) {
                    $penalty += 3;
                }
            }
        }

        // N3: 1:1:3:1:1 finder-like patterns in rows or columns
        $patA = [true, false, true, true, true, false, true, false, false, false, false];
        $patB = [false, false, false, false, true, false, true, true, true, false, true];
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c <= $size - 11; $c++) {
                $matchRowA = true;
                $matchRowB = true;
                $matchColA = true;
                $matchColB = true;
                for ($k = 0; $k < 11; $k++) {
                    if ($matrix[$r][$c + $k] !== $patA[$k]) {
                        $matchRowA = false;
                    }
                    if ($matrix[$r][$c + $k] !== $patB[$k]) {
                        $matchRowB = false;
                    }
                    if ($matrix[$c + $k][$r] !== $patA[$k]) {
                        $matchColA = false;
                    }
                    if ($matrix[$c + $k][$r] !== $patB[$k]) {
                        $matchColB = false;
                    }
                }
                if ($matchRowA || $matchRowB) {
                    $penalty += 40;
                }
                if ($matchColA || $matchColB) {
                    $penalty += 40;
                }
            }
        }

        // N4: dark ratio deviation from 50%
        $dark = 0;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matrix[$r][$c]) {
                    $dark++;
                }
            }
        }
        $percent = ($dark * 100) / ($size * $size);
        $prevMultiple = (int) (floor($percent / 5) * 5);
        $nextMultiple = (int) (ceil($percent / 5) * 5);
        $penalty += min(abs($prevMultiple - 50), abs($nextMultiple - 50)) * 2;

        return $penalty;
    }

    /**
     * @param  array<int, array<int, bool|null>>  $matrix
     * @param  array<int, array<int, bool>>  $reserved
     */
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

    /**
     * @param  array<int, array<int, bool|null>>  $matrix
     * @param  array<int, array<int, bool>>  $reserved
     */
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

    /**
     * @param  array<int, array<int, bool|null>>  $matrix
     * @param  array<int, array<int, bool>>  $reserved
     */
    private static function applyVersionBits(array &$matrix, array &$reserved, int $versionBits, int $size): void
    {
        for ($k = 0; $k < 18; $k++) {
            $bit = (($versionBits >> $k) & 1) === 1;
            $a = intdiv($k, 3);
            $b = $k % 3;

            $matrix[$size - 11 + $b][$a] = $bit;
            $reserved[$size - 11 + $b][$a] = true;

            $matrix[$a][$size - 11 + $b] = $bit;
            $reserved[$a][$size - 11 + $b] = true;
        }
    }

    /**
     * @param  array<int, array<int, bool>>  $matrix
     */
    private static function applyFormatBits(array &$matrix, string $formatBits, int $size): void
    {
        $coordsTopLeft = [
            [8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 7], [8, 8],
            [7, 8], [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8],
        ];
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
     * Compute Reed-Solomon EC codewords over GF(256) with generator polynomial in descending degree order.
     *
     * @param  array<int, int>  $data
     * @return array<int, int>
     */
    public static function computeReedSolomon(array $data, int $ecCount): array
    {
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

        // Build generator polynomial in descending degree: gen[0] * x^ecCount + ... + gen[ecCount]
        $gen = [1];
        for ($i = 0; $i < $ecCount; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            foreach ($gen as $idx => $coef) {
                $next[$idx] ^= $coef;
                if ($coef !== 0) {
                    $next[$idx + 1] ^= $exp[($log[$coef] + $i) % 255];
                }
            }
            $gen = $next;
        }

        $dataLen = count($data);
        $msg = array_merge($data, array_fill(0, $ecCount, 0));
        for ($i = 0; $i < $dataLen; $i++) {
            $coef = $msg[$i];
            if ($coef !== 0) {
                $leadLog = $log[$coef];
                for ($j = 0; $j < count($gen); $j++) {
                    $g = $gen[$j];
                    if ($g !== 0) {
                        $msg[$i + $j] ^= $exp[($leadLog + $log[$g]) % 255];
                    }
                }
            }
        }

        return array_slice($msg, $dataLen, $ecCount);
    }
}
