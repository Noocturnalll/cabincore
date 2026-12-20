<?php

namespace App\Services\Export;

use GdImage;
use RuntimeException;

/**
 * Generates crisp, high-DPI executive PNG charts natively via PHP GD and TrueType fonts.
 * Designed for direct embedding in both ECMA-376 PowerPoint decks and printable PDF reports.
 */
class ExecutiveChartImageService
{
    private ?string $fontRegular = null;

    private ?string $fontBold = null;

    public function __construct()
    {
        $this->resolveFonts();
    }

    /**
     * Render a grouped bar + closure rate line combo chart (1300×680px).
     *
     * @param  array{bucket_label?: string, labels?: array<int, string>, total?: array<int, int>, closed?: array<int, int>, rate?: array<int, float>}  $trend
     * @param  array<string, string>  $palette
     */
    public function renderTrendComboChart(array $trend, array $palette = []): string
    {
        $w = 1300;
        $h = 680;
        $img = $this->canvas($w, $h, $palette);

        $bgText = $this->hex($img, $palette['text'] ?? '0F172A');
        $muted = $this->hex($img, $palette['muted'] ?? '64748B');
        $grid = $this->hex($img, 'E2E8F0');
        $barTotal = $this->hex($img, 'CBD5E1');
        $barClosed = $this->hex($img, '1D4ED8');
        $lineRate = $this->hex($img, '10B981');
        $white = $this->hex($img, 'FFFFFF');

        $bucketLabel = (string) ($trend['bucket_label'] ?? 'Periode');
        $this->text($img, 20, 44, 52, $bgText, "Tren Volume & Closure Rate — {$bucketLabel}", true);

        // Legend (top-right)
        $this->rect($img, 790, 34, 814, 52, $barTotal);
        $this->text($img, 14, 824, 50, $muted, 'Total', false);
        $this->rect($img, 905, 34, 929, 52, $barClosed);
        $this->text($img, 14, 939, 50, $muted, 'Closed', false);
        imagesetthickness($img, 4);
        imageline($img, 1030, 43, 1066, 43, $lineRate);
        imagesetthickness($img, 1);
        imagefilledellipse($img, 1048, 43, 12, 12, $lineRate);
        $this->text($img, 14, 1078, 50, $muted, 'Closure Rate (%)', false);

        $labels = array_values($trend['labels'] ?? []);
        $totals = array_values($trend['total'] ?? []);
        $closeds = array_values($trend['closed'] ?? []);
        $rates = array_values($trend['rate'] ?? []);

        if ($labels === []) {
            $this->centeredText($img, 18, $w / 2, $h / 2, $muted, 'Belum ada data tren untuk periode ini', false);

            return $this->exportPng($img);
        }

        $plotL = 88;
        $plotR = 1212;
        $plotT = 104;
        $plotB = 592;
        $plotW = $plotR - $plotL;
        $plotH = $plotB - $plotT;

        $maxVal = max(1, (int) max($totals ?: [0]));
        $yMax = (int) ceil($maxVal * 1.18);
        $steps = 4;

        for ($i = 0; $i <= $steps; $i++) {
            $y = (int) round($plotB - ($plotH * $i / $steps));
            imageline($img, $plotL, $y, $plotR, $y, $grid);
            $valLbl = number_format((int) round($yMax * $i / $steps));
            $this->rightText($img, 13, $plotL - 14, $y + 5, $muted, $valLbl, false);
            $pctLbl = ($i * 25).'%';
            $this->text($img, 13, $plotR + 12, $y + 5, $lineRate, $pctLbl, false);
        }

        $n = count($labels);
        $slotW = $plotW / $n;
        $barW = max(8, min(36, (int) floor($slotW * 0.31)));
        $gap = max(2, min(8, (int) floor($slotW * 0.06)));
        $points = [];

        for ($i = 0; $i < $n; $i++) {
            $cx = (int) round($plotL + ($i + 0.5) * $slotW);
            $tVal = (int) ($totals[$i] ?? 0);
            $cVal = (int) ($closeds[$i] ?? 0);
            $rVal = max(0.0, min(100.0, (float) ($rates[$i] ?? 0.0)));

            $tH = (int) round(($tVal / $yMax) * $plotH);
            $cH = (int) round(($cVal / $yMax) * $plotH);

            $x1 = (int) round($cx - $gap / 2 - $barW);
            $x2 = (int) round($cx + $gap / 2);

            if ($tH > 0) {
                $this->roundedTopBar($img, $x1, $plotB - $tH, $x1 + $barW, $plotB, 4, $barTotal);
            }
            if ($cH > 0) {
                $this->roundedTopBar($img, $x2, $plotB - $cH, $x2 + $barW, $plotB, 4, $barClosed);
            }

            if ($n <= 12 && $tVal > 0) {
                $this->centeredText($img, 11, $cx, $plotB - max($tH, $cH) - 10, $bgText, number_format($tVal), true);
            }

            $lbl = $labels[$i];
            $showLabel = $n <= 14 || $i % 2 === 0 || $i === $n - 1;
            if ($showLabel) {
                $fontSize = $n >= 12 ? 11 : 13;
                $this->centeredText($img, $fontSize, $cx, $plotB + 32, $muted, $lbl, false);
            }

            $py = (int) round($plotB - ($rVal / 100.0) * $plotH);
            $points[] = ['x' => $cx, 'y' => $py, 'r' => $rVal, 'has' => $tVal > 0];
        }

        // Rate polyline
        imagesetthickness($img, 4);
        for ($i = 0; $i < count($points) - 1; $i++) {
            imageline($img, $points[$i]['x'], $points[$i]['y'], $points[$i + 1]['x'], $points[$i + 1]['y'], $lineRate);
        }
        imagesetthickness($img, 1);

        foreach ($points as $idx => $pt) {
            imagefilledellipse($img, $pt['x'], $pt['y'], 14, 14, $white);
            imagefilledellipse($img, $pt['x'], $pt['y'], 10, 10, $lineRate);
            if ($pt['has'] && ($n <= 7 || $idx % 2 === 0 || $idx === $n - 1)) {
                $yLbl = max($plotT + 14, $pt['y'] - 14);
                $this->centeredText($img, 10, $pt['x'], $yLbl, $this->hex($img, '047857'), $pt['r'].'%', true);
            }
        }

        return $this->exportPng($img);
    }

    /**
     * Render horizontal division achievement bars with target marker ticks (1240×680px).
     *
     * @param  array<int, array<string, mixed>>  $divisions
     * @param  array<string, string>  $palette
     */
    public function renderDivisionAchievementChart(array $divisions, array $palette = []): string
    {
        $w = 1240;
        $h = 680;
        $img = $this->canvas($w, $h, $palette);

        $textColor = $this->hex($img, $palette['text'] ?? '0F172A');
        $muted = $this->hex($img, $palette['muted'] ?? '64748B');
        $track = $this->hex($img, 'E2E8F0');
        $grid = $this->hex($img, 'F1F5F9');
        $targetColor = $this->hex($img, '0F172A');

        $statusColors = [
            'HIT' => $this->hex($img, '10B981'),
            'WARN' => $this->hex($img, 'F59E0B'),
            'MISS' => $this->hex($img, 'EF4444'),
            'IDLE' => $this->hex($img, '94A3B8'),
        ];

        $this->text($img, 20, 42, 52, $textColor, 'Pencapaian Closure Rate vs Target per Divisi', true);
        $this->text($img, 13, 42, 78, $muted, 'Garis hitam vertikal menunjukkan target minimal masing-masing divisi', false);

        $barL = 300;
        $barR = 1015;
        $barW = $barR - $barL;
        $topY = 128;
        $rowH = 68;

        for ($p = 0; $p <= 100; $p += 25) {
            $gx = (int) round($barL + ($p / 100.0) * $barW);
            imageline($img, $gx, $topY - 12, $gx, $topY + count($divisions) * $rowH - 12, $grid);
            $this->centeredText($img, 12, $gx, $topY + count($divisions) * $rowH + 14, $muted, $p.'%', false);
        }

        foreach (array_values($divisions) as $i => $div) {
            $cy = $topY + $i * $rowH + 22;
            $label = (string) ($div['label'] ?? '-');
            $rate = max(0.0, min(100.0, (float) ($div['rate'] ?? 0.0)));
            $target = max(0.0, min(100.0, (float) ($div['target'] ?? 95.0)));
            $status = (string) ($div['status'] ?? 'IDLE');
            $tot = (int) ($div['total'] ?? 0);
            $cls = (int) ($div['closed'] ?? 0);

            $this->rightText($img, 15, $barL - 18, $cy + 6, $textColor, $label, true);

            $this->roundedRect($img, $barL, $cy - 16, $barR, $cy + 16, 8, $track);

            $fillW = (int) round(($rate / 100.0) * $barW);
            if ($fillW > 0) {
                $fillColor = $statusColors[$status] ?? $statusColors['IDLE'];
                $this->roundedRect($img, $barL, $cy - 16, min($barR, $barL + max(12, $fillW)), $cy + 16, 8, $fillColor);
            }

            $tx = (int) round($barL + ($target / 100.0) * $barW);
            imagesetthickness($img, 3);
            imageline($img, $tx, $cy - 22, $tx, $cy + 22, $targetColor);
            imagesetthickness($img, 1);

            $metricText = $tot > 0
                ? sprintf('%s%%  (%s/%s)', $rate, number_format($cls), number_format($tot))
                : 'Belum ada data';
            $metricColor = $tot > 0 ? ($statusColors[$status] ?? $textColor) : $muted;
            $this->text($img, 14, $barR + 18, $cy + 6, $metricColor, $metricText, $tot > 0);
        }

        return $this->exportPng($img);
    }

    /**
     * Render an anti-aliased donut chart with centered KPI and right-hand legend (960×560px).
     *
     * @param  array<int, array{label: string, value: int|float, color: string}>  $slices
     * @param  array<string, string>  $palette
     */
    public function renderDonutChart(
        string $title,
        array $slices,
        string $centerValue,
        string $centerLabel,
        array $palette = []
    ): string {
        $scale = 2;
        $w = 960;
        $h = 560;
        $hi = imagecreatetruecolor($w * $scale, $h * $scale);
        imageantialias($hi, true);
        $whiteHi = $this->hex($hi, 'FFFFFF');
        imagefill($hi, 0, 0, $whiteHi);

        $filtered = array_values(array_filter($slices, static fn (array $s): bool => ((float) ($s['value'] ?? 0)) > 0));
        $total = array_sum(array_map(static fn (array $s): float => (float) $s['value'], $filtered));

        $cx = 280 * $scale;
        $cy = 315 * $scale;
        $outerD = 340 * $scale;
        $innerD = 210 * $scale;

        if ($total <= 0) {
            imagefilledellipse($hi, $cx, $cy, $outerD, $outerD, $this->hex($hi, 'E2E8F0'));
            imagefilledellipse($hi, $cx, $cy, $innerD, $innerD, $whiteHi);
        } else {
            $startAngle = -90.0;
            foreach ($filtered as $slice) {
                $sweep = ((float) $slice['value'] / $total) * 360.0;
                $endAngle = $startAngle + $sweep;
                $col = $this->hex($hi, ltrim((string) ($slice['color'] ?? '3B82F6'), '#'));
                if ($sweep >= 359.9) {
                    imagefilledellipse($hi, $cx, $cy, $outerD, $outerD, $col);
                } elseif ($sweep > 0.2) {
                    imagefilledarc($hi, $cx, $cy, $outerD, $outerD, (int) round($startAngle), (int) round($endAngle), $col, IMG_ARC_PIE);
                }
                $startAngle = $endAngle;
            }
            imagefilledellipse($hi, $cx, $cy, $innerD, $innerD, $whiteHi);
        }

        $img = $this->canvas($w, $h, $palette);
        imagecopyresampled($img, $hi, 0, 0, 0, 0, $w, $h, $w * $scale, $h * $scale);
        imagedestroy($hi);

        $textColor = $this->hex($img, $palette['text'] ?? '0F172A');
        $muted = $this->hex($img, $palette['muted'] ?? '64748B');

        $this->text($img, 20, 38, 52, $textColor, $title, true);
        $this->centeredText($img, 28, 280, 314, $textColor, $centerValue, true);
        $this->centeredText($img, 13, 280, 344, $muted, $centerLabel, false);

        // Legend
        $legX = 525;
        $legY = 148;
        $stepY = 58;
        if ($filtered === []) {
            $this->text($img, 14, $legX, $legY + 60, $muted, 'Belum ada data periode ini', false);
        } else {
            foreach (array_slice($filtered, 0, 6) as $i => $slice) {
                $y = $legY + $i * $stepY;
                $col = $this->hex($img, ltrim((string) ($slice['color'] ?? '3B82F6'), '#'));
                $val = (float) $slice['value'];
                $pct = $total > 0 ? round(($val / $total) * 100, 1) : 0.0;
                $this->roundedRect($img, $legX, $y - 12, $legX + 22, $y + 10, 4, $col);
                $this->text($img, 15, $legX + 34, $y + 5, $textColor, (string) $slice['label'], true);
                $this->text($img, 13, $legX + 34, $y + 27, $muted, sprintf('%s  (%s%%)', number_format($val), $pct), false);
            }
        }

        return $this->exportPng($img);
    }

    /**
     * Render horizontal stacked bar chart for Top 8 stations (Closed vs Open) (1260×680px).
     *
     * @param  array<int, array<string, mixed>>  $stations
     * @param  array<string, string>  $palette
     */
    public function renderStationComparisonChart(array $stations, array $palette = []): string
    {
        $w = 1260;
        $h = 680;
        $img = $this->canvas($w, $h, $palette);

        $textColor = $this->hex($img, $palette['text'] ?? '0F172A');
        $muted = $this->hex($img, $palette['muted'] ?? '64748B');
        $grid = $this->hex($img, 'E2E8F0');
        $closedCol = $this->hex($img, '1E3A8A');
        $openCol = $this->hex($img, 'F97316');

        $this->text($img, 20, 42, 52, $textColor, 'Volume Pekerjaan & Status Top Stations', true);

        $this->rect($img, 910, 34, 934, 52, $closedCol);
        $this->text($img, 14, 944, 50, $muted, 'Closed', false);
        $this->rect($img, 1055, 34, 1079, 52, $openCol);
        $this->text($img, 14, 1089, 50, $muted, 'Open', false);

        $top = array_slice(array_values($stations), 0, 8);
        if ($top === []) {
            $this->centeredText($img, 18, $w / 2, $h / 2, $muted, 'Belum ada data station pada periode ini', false);

            return $this->exportPng($img);
        }

        $barL = 130;
        $barR = 1040;
        $barW = $barR - $barL;
        $topY = 118;
        $rowH = 63;
        $maxTot = max(1, (int) max(array_column($top, 'total')));

        for ($i = 0; $i <= 4; $i++) {
            $gx = (int) round($barL + ($barW * $i / 4));
            imageline($img, $gx, $topY - 10, $gx, $topY + count($top) * $rowH - 8, $grid);
            $this->centeredText($img, 12, $gx, $topY + count($top) * $rowH + 16, $muted, number_format((int) round($maxTot * $i / 4)), false);
        }

        foreach ($top as $i => $sta) {
            $cy = $topY + $i * $rowH + 22;
            $tot = (int) ($sta['total'] ?? 0);
            $cls = (int) ($sta['closed'] ?? 0);
            $opn = (int) ($sta['open'] ?? 0);
            $rate = (float) ($sta['rate'] ?? 0.0);

            $this->rightText($img, 16, $barL - 18, $cy + 6, $textColor, (string) ($sta['station'] ?? '-'), true);

            $clsW = (int) round(($cls / $maxTot) * $barW);
            $opnW = (int) round(($opn / $maxTot) * $barW);

            if ($clsW > 0) {
                $this->roundedRect($img, $barL, $cy - 16, $barL + max(8, $clsW), $cy + 16, 4, $closedCol);
            }
            if ($opnW > 0) {
                $sx = $barL + $clsW + ($clsW > 0 ? 2 : 0);
                $this->roundedRect($img, $sx, $cy - 16, min($barR, $sx + max(8, $opnW)), $cy + 16, 4, $openCol);
            }

            $endX = min($barR + 12, $barL + $clsW + $opnW + 18);
            $rateColor = $rate >= 95 ? $this->hex($img, '059669') : ($rate >= 80 ? $this->hex($img, 'D97706') : $this->hex($img, 'DC2626'));
            $this->text($img, 14, max($barR + 14, $endX), $cy + 6, $rateColor, sprintf('%s  (%s%%)', number_format($tot), $rate), true);
        }

        return $this->exportPng($img);
    }

    /**
     * Render 4 vertical rounded-top bars for open backlog aging (960×520px).
     *
     * @param  array<int, array{label: string, count: int}>  $aging
     * @param  array<string, string>  $palette
     */
    public function renderAgingBarChart(array $aging, array $palette = []): string
    {
        $w = 960;
        $h = 520;
        $img = $this->canvas($w, $h, $palette);

        $textColor = $this->hex($img, $palette['text'] ?? '0F172A');
        $muted = $this->hex($img, $palette['muted'] ?? '64748B');
        $grid = $this->hex($img, 'E2E8F0');
        $barHexes = ['3B82F6', 'F59E0B', 'F97316', 'DC2626'];

        $this->text($img, 20, 40, 52, $textColor, 'Distribusi Usia Backlog Open', true);

        $plotL = 80;
        $plotR = 900;
        $plotT = 110;
        $plotB = 438;
        $plotW = $plotR - $plotL;
        $plotH = $plotB - $plotT;

        $items = array_values($aging);
        $maxVal = max(1, (int) max(array_column($items, 'count') ?: [0]));
        $yMax = (int) ceil($maxVal * 1.2);

        for ($i = 0; $i <= 4; $i++) {
            $y = (int) round($plotB - ($plotH * $i / 4));
            imageline($img, $plotL, $y, $plotR, $y, $grid);
            $this->rightText($img, 12, $plotL - 12, $y + 5, $muted, number_format((int) round($yMax * $i / 4)), false);
        }

        $n = max(1, count($items));
        $slotW = $plotW / $n;
        $barW = min(115, (int) floor($slotW * 0.56));

        foreach ($items as $i => $item) {
            $cx = (int) round($plotL + ($i + 0.5) * $slotW);
            $cnt = (int) ($item['count'] ?? 0);
            $bh = (int) round(($cnt / $yMax) * $plotH);
            $col = $this->hex($img, $barHexes[$i % count($barHexes)]);

            $x1 = (int) round($cx - $barW / 2);
            $x2 = $x1 + $barW;
            if ($bh > 0) {
                $this->roundedTopBar($img, $x1, $plotB - max(8, $bh), $x2, $plotB, 10, $col);
            }

            $this->centeredText($img, 18, $cx, $plotB - max(12, $bh) - 14, $col, number_format($cnt), true);
            $this->centeredText($img, 15, $cx, $plotB + 36, $textColor, (string) ($item['label'] ?? '-'), true);
        }

        return $this->exportPng($img);
    }

    /**
     * Render a dual-panel AOC Monthly vs Quarterly Achievement bar chart (1320×440px).
     *
     * @param  array<int, array<string, mixed>>  $aocRows
     * @param  array<string, array<string, mixed>>  $quarters
     * @param  array<string, string>  $palette
     */
    public function renderAocQuarterlyPairChart(
        string $metricTitle,
        array $aocRows,
        array $quarters,
        float $targetPct,
        array $palette = []
    ): string {
        $w = 1320;
        $h = 440;
        $img = $this->canvas($w, $h, $palette);

        $textColor = $this->hex($img, $palette['text'] ?? 'FFFFFF');
        $muted = $this->hex($img, $palette['muted'] ?? '94A3B8');
        $grid = $this->hex($img, $palette['grid'] ?? '334155');
        $divider = $this->hex($img, $palette['grid'] ?? '334155');
        $hitCol = $this->hex($img, '10B981');
        $warnCol = $this->hex($img, 'F59E0B');
        $missCol = $this->hex($img, 'EF4444');
        $barBlue = $this->hex($img, '3B82F6');
        $targetCol = $this->hex($img, 'F59E0B');

        $visibleAocs = [];
        foreach ($aocRows as $r) {
            $code = (string) ($r['aoc'] ?? '');
            $hasData = ((int) ($r['deploy'] ?? 0) + (int) ($r['closed'] ?? 0) + (int) ($r['target'] ?? 0)) > 0;
            if (in_array($code, ['JT', 'IW', 'ID', 'IU'], true) || $hasData) {
                $visibleAocs[] = $r;
            }
        }
        $visibleAocs = array_slice($visibleAocs, 0, 6);

        // Center divider
        imageline($img, 660, 26, 660, $h - 24, $divider);

        $drawPanel = function (int $pLeft, int $pRight, string $panelTitle, array $items, bool $isQuarterly) use (
            $img, $textColor, $muted, $grid, $hitCol, $warnCol, $missCol, $barBlue, $targetCol, $targetPct
        ): void {
            $this->text($img, 16, $pLeft, 40, $textColor, $panelTitle, true);
            $this->rightText($img, 11, $pRight, 40, $targetCol, 'Target ≥ '.rtrim(rtrim(number_format($targetPct, 1), '0'), '.').'%', true);

            $plotL = $pLeft + 46;
            $plotR = $pRight - 10;
            $plotT = 76;
            $plotB = 370;
            $plotW = $plotR - $plotL;
            $plotH = $plotB - $plotT;

            $maxVal = 100.0;
            foreach ($items as $it) {
                if ((float) $it['rate'] > $maxVal) {
                    $maxVal = (float) $it['rate'];
                }
            }
            $yMax = max(100.0, ceil($maxVal / 20.0) * 20.0);

            foreach ([0, 0.25, 0.5, 0.75, 1.0] as $frac) {
                $y = (int) round($plotB - ($plotH * $frac));
                imageline($img, $plotL, $y, $plotR, $y, $grid);
                $lbl = (int) round($yMax * $frac).'%';
                $this->rightText($img, 10, $plotL - 8, $y + 4, $muted, $lbl, false);
            }

            // Dashed target line
            if ($targetPct > 0 && $targetPct <= $yMax) {
                $ty = (int) round($plotB - ($targetPct / $yMax) * $plotH);
                $style = [$targetCol, $targetCol, $targetCol, $targetCol, IMG_COLOR_TRANSPARENT, IMG_COLOR_TRANSPARENT, IMG_COLOR_TRANSPARENT];
                imagesetstyle($img, $style);
                imagesetthickness($img, 2);
                imageline($img, $plotL, $ty, $plotR, $ty, IMG_COLOR_STYLED);
                imagesetthickness($img, 1);
            }

            $n = max(1, count($items));
            $slotW = $plotW / $n;
            $barW = max(24, min(68, (int) floor($slotW * 0.52)));

            foreach ($items as $idx => $it) {
                $cx = (int) round($plotL + ($idx + 0.5) * $slotW);
                $rate = max(0.0, (float) $it['rate']);
                $hasDenom = (bool) $it['hasData'];
                $bh = $hasDenom ? (int) round(($rate / $yMax) * $plotH) : 0;
                $x1 = (int) round($cx - $barW / 2);
                $x2 = $x1 + $barW;

                $col = $isQuarterly
                    ? ($hasDenom ? ($rate >= $targetPct ? $hitCol : ($rate >= $targetPct - 10 ? $warnCol : $barBlue)) : $grid)
                    : ($hasDenom ? ($rate >= $targetPct ? $hitCol : ($rate >= $targetPct - 10 ? $warnCol : $missCol)) : $grid);

                if ($bh > 0) {
                    $this->roundedTopBar($img, $x1, $plotB - max(6, $bh), $x2, $plotB, 6, $col);
                }

                $valLabel = $hasDenom ? $rate.'%' : '-';
                $this->centeredText($img, 11, $cx, max($plotT + 10, $plotB - max(6, $bh) - 10), $hasDenom ? $textColor : $muted, $valLabel, true);
                $this->centeredText($img, 12, $cx, $plotB + 22, $textColor, (string) $it['label'], true);
                $this->centeredText($img, 9, $cx, $plotB + 42, $muted, (string) $it['sub'], false);
            }
        };

        $leftItems = [];
        foreach ($visibleAocs as $r) {
            $dep = (int) ($r['target'] ?? 0) > 0 ? (int) $r['target'] : (int) ($r['deploy'] ?? 0);
            $cls = (int) ($r['closed'] ?? 0);
            $leftItems[] = [
                'label' => (string) ($r['aoc'] ?? '-'),
                'rate' => (float) ($r['rate'] ?? 0.0),
                'hasData' => $dep > 0 || $cls > 0,
                'sub' => number_format($cls).'/'.number_format($dep),
            ];
        }

        $rightItems = [];
        foreach (['Q1', 'Q2', 'Q3', 'Q4'] as $qk) {
            $q = $quarters[$qk] ?? ['closed' => 0, 'deploy' => 0, 'rate' => 0.0, 'status' => '-'];
            $dep = (int) ($q['deploy'] ?? 0);
            $cls = (int) ($q['closed'] ?? 0);
            $rightItems[] = [
                'label' => $qk,
                'rate' => (float) ($q['rate'] ?? 0.0),
                'hasData' => $dep > 0 || $cls > 0,
                'sub' => number_format($cls).'/'.number_format($dep),
            ];
        }

        $drawPanel(30, 636, $metricTitle.' — AOC Monthly Achievement', $leftItems, false);
        $drawPanel(684, 1290, $metricTitle.' — Quarterly Achievement', $rightItems, true);

        return $this->exportPng($img);
    }

    /**
     * Render a clean vertical bar chart with optional dashed target line (1280×400px).
     *
     * @param  array<int, string>  $labels
     * @param  array<int, float|int>  $values
     * @param  array<string, string>  $palette
     */
    public function renderVerticalBarChart(
        string $title,
        array $labels,
        array $values,
        ?float $targetVal = null,
        string $unit = '',
        string $barHex = '3B82F6',
        array $palette = []
    ): string {
        $w = 1280;
        $h = 400;
        $img = $this->canvas($w, $h, $palette);

        $textColor = $this->hex($img, $palette['text'] ?? 'FFFFFF');
        $muted = $this->hex($img, $palette['muted'] ?? '94A3B8');
        $grid = $this->hex($img, $palette['grid'] ?? '334155');
        $barCol = $this->hex($img, $barHex);
        $targetCol = $this->hex($img, 'F59E0B');

        $this->text($img, 16, 36, 38, $textColor, $title, true);
        if ($targetVal !== null && $targetVal > 0) {
            $tDisp = (abs($targetVal - round($targetVal)) < 0.05 ? number_format((int) round($targetVal)) : number_format($targetVal, 1)).$unit;
            $this->rightText($img, 12, $w - 36, 38, $targetCol, 'Target: '.$tDisp, true);
        }

        $n = count($labels);
        if ($n === 0) {
            $this->centeredText($img, 15, $w / 2, (int) ($h / 2), $muted, 'Belum ada data untuk grafik ini', false);

            return $this->exportPng($img);
        }

        $plotL = 74;
        $plotR = $w - 36;
        $plotT = 74;
        $plotB = 342;
        $plotW = $plotR - $plotL;
        $plotH = $plotB - $plotT;

        $maxData = 0.0;
        foreach ($values as $v) {
            if ((float) $v > $maxData) {
                $maxData = (float) $v;
            }
        }
        $peak = max(1.0, $maxData, (float) ($targetVal ?? 0));
        $yMax = $unit === '%' && $peak <= 100.0 ? 100.0 : $peak * 1.18;

        for ($i = 0; $i <= 4; $i++) {
            $y = (int) round($plotB - ($plotH * $i / 4));
            imageline($img, $plotL, $y, $plotR, $y, $grid);
            $tickVal = $yMax * $i / 4;
            $tickLbl = ($tickVal >= 1000 ? number_format((int) round($tickVal)) : (abs($tickVal - round($tickVal)) < 0.05 ? (string) (int) round($tickVal) : number_format($tickVal, 1))).$unit;
            $this->rightText($img, 10, $plotL - 10, $y + 4, $muted, $tickLbl, false);
        }

        if ($targetVal !== null && $targetVal > 0 && $targetVal <= $yMax) {
            $ty = (int) round($plotB - ($targetVal / $yMax) * $plotH);
            $style = [$targetCol, $targetCol, $targetCol, $targetCol, IMG_COLOR_TRANSPARENT, IMG_COLOR_TRANSPARENT, IMG_COLOR_TRANSPARENT];
            imagesetstyle($img, $style);
            imagesetthickness($img, 2);
            imageline($img, $plotL, $ty, $plotR, $ty, IMG_COLOR_STYLED);
            imagesetthickness($img, 1);
        }

        $slotW = $plotW / $n;
        $barW = max(14, min(64, (int) floor($slotW * 0.56)));

        for ($i = 0; $i < $n; $i++) {
            $val = max(0.0, (float) ($values[$i] ?? 0.0));
            $cx = (int) round($plotL + ($i + 0.5) * $slotW);
            $bh = $val > 0 ? (int) round(($val / $yMax) * $plotH) : 0;
            $x1 = (int) round($cx - $barW / 2);
            $x2 = $x1 + $barW;

            if ($bh > 0) {
                $this->roundedTopBar($img, $x1, $plotB - max(5, $bh), $x2, $plotB, 6, $barCol);
                $vStr = (abs($val - round($val)) < 0.05 ? number_format((int) round($val)) : number_format($val, 1)).$unit;
                $this->centeredText($img, $n > 10 ? 9 : 11, $cx, max($plotT + 10, $plotB - max(5, $bh) - 8), $textColor, $vStr, true);
            }

            $lbl = (string) $labels[$i];
            $this->centeredText($img, $n > 10 ? 10 : 11, $cx, $plotB + 26, $muted, $lbl, true);
        }

        return $this->exportPng($img);
    }

    /** @param array<string, string> $palette */
    private function canvas(int $w, int $h, array $palette): GdImage
    {
        $img = imagecreatetruecolor($w, $h);
        if (! $img instanceof GdImage) {
            throw new RuntimeException('Gagal menginisialisasi kanvas gambar GD.');
        }
        imageantialias($img, true);
        imagefill($img, 0, 0, $this->hex($img, $palette['cardBg'] ?? 'FFFFFF'));

        return $img;
    }

    private function exportPng(GdImage $img): string
    {
        ob_start();
        imagepng($img, null, 6);
        $bytes = (string) ob_get_clean();
        imagedestroy($img);

        return $bytes;
    }

    private function hex(GdImage $img, string $hex): int
    {
        $clean = ltrim($hex, '#');
        if (strlen($clean) !== 6) {
            $clean = '0F172A';
        }

        return (int) imagecolorallocate(
            $img,
            (int) hexdec(substr($clean, 0, 2)),
            (int) hexdec(substr($clean, 2, 2)),
            (int) hexdec(substr($clean, 4, 2))
        );
    }

    private function rect(GdImage $img, int $x1, int $y1, int $x2, int $y2, int $color): void
    {
        imagefilledrectangle($img, $x1, $y1, $x2, $y2, $color);
    }

    private function roundedRect(GdImage $img, int $x1, int $y1, int $x2, int $y2, int $r, int $color): void
    {
        if ($x2 <= $x1 || $y2 <= $y1) {
            return;
        }
        $r = max(0, min($r, (int) floor(($x2 - $x1) / 2), (int) floor(($y2 - $y1) / 2)));
        imagefilledrectangle($img, $x1 + $r, $y1, $x2 - $r, $y2, $color);
        imagefilledrectangle($img, $x1, $y1 + $r, $x2, $y2 - $r, $color);
        imagefilledellipse($img, $x1 + $r, $y1 + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($img, $x2 - $r, $y1 + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($img, $x1 + $r, $y2 - $r, $r * 2, $r * 2, $color);
        imagefilledellipse($img, $x2 - $r, $y2 - $r, $r * 2, $r * 2, $color);
    }

    private function roundedTopBar(GdImage $img, int $x1, int $y1, int $x2, int $y2, int $r, int $color): void
    {
        if ($x2 <= $x1 || $y2 <= $y1) {
            return;
        }
        $r = max(0, min($r, (int) floor(($x2 - $x1) / 2), (int) floor(($y2 - $y1) / 2)));
        imagefilledrectangle($img, $x1, $y1 + $r, $x2, $y2, $color);
        imagefilledrectangle($img, $x1 + $r, $y1, $x2 - $r, $y1 + $r, $color);
        imagefilledellipse($img, $x1 + $r, $y1 + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($img, $x2 - $r, $y1 + $r, $r * 2, $r * 2, $color);
    }

    private function text(GdImage $img, int $size, int $x, int $y, int $color, string $text, bool $bold): void
    {
        $font = $bold ? $this->fontBold : $this->fontRegular;
        if ($font !== null && function_exists('imagettftext')) {
            imagettftext($img, $size, 0, $x, $y, $color, $font, $text);

            return;
        }
        imagestring($img, $bold ? 5 : 4, $x, $y - 12, $text, $color);
    }

    private function centeredText(GdImage $img, int $size, float $cx, int $y, int $color, string $text, bool $bold): void
    {
        $font = $bold ? $this->fontBold : $this->fontRegular;
        if ($font !== null && function_exists('imagettfbbox')) {
            $box = imagettfbbox($size, 0, $font, $text);
            $tw = $box ? abs($box[2] - $box[0]) : 0;
            imagettftext($img, $size, 0, (int) round($cx - $tw / 2), $y, $color, $font, $text);

            return;
        }
        $tw = strlen($text) * 8;
        imagestring($img, $bold ? 4 : 3, (int) round($cx - $tw / 2), $y - 10, $text, $color);
    }

    private function rightText(GdImage $img, int $size, int $rightX, int $y, int $color, string $text, bool $bold): void
    {
        $font = $bold ? $this->fontBold : $this->fontRegular;
        if ($font !== null && function_exists('imagettfbbox')) {
            $box = imagettfbbox($size, 0, $font, $text);
            $tw = $box ? abs($box[2] - $box[0]) : 0;
            imagettftext($img, $size, 0, $rightX - $tw, $y, $color, $font, $text);

            return;
        }
        $tw = strlen($text) * 8;
        imagestring($img, $bold ? 4 : 3, $rightX - $tw, $y - 10, $text, $color);
    }

    private function resolveFonts(): void
    {
        $candidates = [
            ['C:\Windows\Fonts\arial.ttf', 'C:\Windows\Fonts\arialbd.ttf'],
            ['C:\Windows\Fonts\segoeui.ttf', 'C:\Windows\Fonts\segoeuib.ttf'],
            ['C:\Windows\Fonts\calibri.ttf', 'C:\Windows\Fonts\calibrib.ttf'],
            ['/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf'],
            ['/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf', '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf'],
        ];

        foreach ($candidates as [$reg, $bold]) {
            if (is_file($reg)) {
                $this->fontRegular = $reg;
                $this->fontBold = is_file($bold) ? $bold : $reg;

                return;
            }
        }
    }
}
