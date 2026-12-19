<?php

namespace App\Services\Export;

use App\Models\PptTheme;
use RuntimeException;
use ZipArchive;

/**
 * Generates an executive-grade, clean 9-slide 16:9 PowerPoint (.pptx) deck combining high-DPI GD PNG charts
 * with crisp executive Indonesian narratives, ready for management briefings across Daily/Weekly/Biweekly/Monthly/Yearly periods.
 */
class ExecutiveCleanPptxService
{
    private const SLIDE_W = 12192000;

    private const SLIDE_H = 6858000;

    private const MARGIN_X = 450000;

    private const USABLE_W = 11292000;

    private const TBL_STYLE_ID = '{5C22544A-7EE6-4342-B048-85BDC9FD1C3A}';

    public function __construct(private ?ExecutiveChartImageService $charts = null)
    {
        $this->charts ??= app(ExecutiveChartImageService::class);
    }

    /**
     * Generate a clean 9-slide executive .pptx file and return its absolute path.
     *
     * @param  array<string, mixed>  $data  Payload from DashboardPeriodReportBuilder::build()
     * @param  array<string, mixed>  $narrative  Payload from ExecutiveNarrativeService::build()
     */
    public function generate(array $data, array $narrative, ?PptTheme $theme = null): string
    {
        $theme ??= PptTheme::active();
        $primaryHex = $this->normalizeHex($theme?->primary_color ?? '#17161B', '17161B');
        $accentHex = $this->normalizeHex($theme?->accent_color ?? '#3F5FE0', '3F5FE0');
        $themeName = $theme?->name ?? 'Executive Clean';

        $palette = [
            'primary' => $primaryHex,
            'accent' => $accentHex,
            'canvas' => 'F6F7FB',
            'cardBg' => 'FFFFFF',
            'border' => 'D8DDEC',
            'text' => '17161B',
            'subtext' => '252943',
            'muted' => '5E6484',
            'hitBg' => 'DCFCE7',
            'hitFg' => '166534',
            'warnBg' => 'FEF3C7',
            'warnFg' => '92400E',
            'missBg' => 'FEE2E2',
            'missFg' => '991B1B',
            'blue' => '3F5FE0',
            'navy' => '17161B',
            'green' => '10B981',
            'orange' => 'F59E0B',
            'lime' => 'D2FC59',
        ];

        $period = $data['period'] ?? [];
        $headline = $data['headline'] ?? [];
        $divisions = $data['divisions'] ?? [];
        $stations = $data['stations'] ?? [];
        $backlog = $data['backlog'] ?? [];
        $support = $data['support_highlights'] ?? [];

        // Render high-DPI chart PNGs in memory
        $mediaFiles = [];
        $mediaFiles['chart_trend.png'] = $this->charts->renderTrendComboChart($data['trend'] ?? [], $palette);
        $mediaFiles['chart_divisions.png'] = $this->charts->renderDivisionAchievementChart($divisions, $palette);

        $workloadSlices = [];
        $slicePalette = ['1E3A8A', '2563EB', '0EA5E9', '10B981', 'F59E0B', '8B5CF6', 'EF4444'];
        foreach ($divisions as $idx => $div) {
            $tot = (int) ($div['total'] ?? 0);
            if ($tot > 0) {
                $workloadSlices[] = [
                    'label' => (string) ($div['short'] ?? $div['label']),
                    'value' => $tot,
                    'color' => $slicePalette[$idx % count($slicePalette)],
                ];
            }
        }
        $workloadTotal = array_sum(array_column($workloadSlices, 'value'));
        $mediaFiles['chart_workload.png'] = $this->charts->renderDonutChart(
            'Proporsi Output per Divisi',
            $workloadSlices,
            number_format($workloadTotal),
            'Total Item',
            $palette
        );

        $mediaFiles['chart_stations.png'] = $this->charts->renderStationComparisonChart($stations, $palette);
        $mediaFiles['chart_aging.png'] = $this->charts->renderAgingBarChart($backlog['aging'] ?? [], $palette);

        $reasonColors = ['DC2626', 'F97316', 'F59E0B', '3B82F6', '8B5CF6', '64748B'];
        $reasonSlices = [];
        foreach ($backlog['hold_reasons'] ?? [] as $idx => $r) {
            $reasonSlices[] = [
                'label' => (string) ($r['code'] ?? '-'),
                'value' => (int) ($r['count'] ?? 0),
                'color' => $reasonColors[$idx % count($reasonColors)],
            ];
        }
        $reasonTotal = array_sum(array_column($reasonSlices, 'value'));
        $mediaFiles['chart_reasons.png'] = $this->charts->renderDonutChart(
            'Top Hold Reasons',
            $reasonSlices,
            number_format($reasonTotal),
            'Item Open',
            $palette
        );

        $aiecMix = $support['aiec_breakdown'] ?? [];
        $aiecSlices = [
            ['label' => 'General (GCI)', 'value' => (int) ($aiecMix['General (GCI)'] ?? 0), 'color' => '1D4ED8'],
            ['label' => 'Transit', 'value' => (int) ($aiecMix['Transit'] ?? 0), 'color' => '10B981'],
            ['label' => 'DCI', 'value' => (int) ($aiecMix['DCI'] ?? 0), 'color' => 'F59E0B'],
            ['label' => 'DCE', 'value' => (int) ($aiecMix['DCE'] ?? 0), 'color' => '8B5CF6'],
        ];
        $aiecSum = array_sum(array_column($aiecSlices, 'value'));
        $mediaFiles['chart_aiec.png'] = $this->charts->renderDonutChart(
            'Komposisi Layanan AIEC Cleaning',
            $aiecSlices,
            number_format($aiecSum),
            'Layanan',
            $palette
        );

        // Optional company logo from active theme
        $logoEntry = null;
        $logoRatio = 2.5;
        $logoPath = $theme?->logoAbsolutePath();
        if ($logoPath !== null) {
            $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
                $bytes = @file_get_contents($logoPath);
                if (is_string($bytes) && $bytes !== '') {
                    $normExt = $ext === 'jpeg' ? 'jpg' : $ext;
                    $logoEntry = "logo.{$normExt}";
                    $mediaFiles[$logoEntry] = $bytes;
                    $size = @getimagesizefromstring($bytes);
                    if (is_array($size) && $size[0] > 0 && $size[1] > 0) {
                        $logoRatio = max(0.5, min(6.0, $size[0] / $size[1]));
                    }
                }
            }
        }

        $titlePrefix = (string) ($period['title_prefix'] ?? 'Monthly');
        $periodLabel = (string) ($period['label'] ?? now()->format('F Y'));
        $scopeLabel = (string) ($period['scope_label'] ?? 'Semua Station');
        $deckTitle = "CBM {$titlePrefix} Executive Report";

        $slides = [
            ['xml' => $this->slideCover($data, $narrative, $palette, $deckTitle, $logoEntry !== null ? 'rId2' : null, $logoRatio), 'media' => $logoEntry !== null ? ['rId2' => $logoEntry] : []],
            ['xml' => $this->slideExecutiveSummary($data, $narrative, $palette, $deckTitle, 2, 9), 'media' => []],
            ['xml' => $this->slideTrend($data, $narrative, $palette, $deckTitle, 3, 9, 'rId2'), 'media' => ['rId2' => 'chart_trend.png']],
            ['xml' => $this->slideDivisions($data, $narrative, $palette, $deckTitle, 4, 9, 'rId2', 'rId3'), 'media' => ['rId2' => 'chart_divisions.png', 'rId3' => 'chart_workload.png']],
            ['xml' => $this->slideStations($data, $narrative, $palette, $deckTitle, 5, 9, 'rId2'), 'media' => ['rId2' => 'chart_stations.png']],
            ['xml' => $this->slideBacklog($data, $narrative, $palette, $deckTitle, 6, 9, 'rId2', 'rId3'), 'media' => ['rId2' => 'chart_aging.png', 'rId3' => 'chart_reasons.png']],
            ['xml' => $this->slideSupport($data, $narrative, $palette, $deckTitle, 7, 9, 'rId2'), 'media' => ['rId2' => 'chart_aiec.png']],
            ['xml' => $this->slideActionPlan($data, $narrative, $palette, $deckTitle, 8, 9), 'media' => []],
            ['xml' => $this->slideClosing($data, $narrative, $palette, $deckTitle, $periodLabel, $scopeLabel, $logoEntry !== null ? 'rId2' : null, $logoRatio), 'media' => $logoEntry !== null ? ['rId2' => $logoEntry] : []],
        ];

        $dir = storage_path('app/tmp/exports');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = sprintf('CBM-Executive-%s-%s.pptx', $titlePrefix, bin2hex(random_bytes(5)));
        $path = $dir.DIRECTORY_SEPARATOR.$filename;

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Gagal membuat file PPTX: {$path}");
        }

        $slideCount = count($slides);
        $hasJpg = $logoEntry !== null && str_ends_with($logoEntry, '.jpg');

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml($slideCount, $hasJpg));
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('docProps/core.xml', $this->corePropsXml($deckTitle));
        $zip->addFromString('docProps/app.xml', $this->appPropsXml($slideCount));
        $zip->addFromString('ppt/presentation.xml', $this->presentationXml($slideCount));
        $zip->addFromString('ppt/_rels/presentation.xml.rels', $this->presentationRelsXml($slideCount));
        $zip->addFromString('ppt/presProps.xml', $this->presPropsXml());
        $zip->addFromString('ppt/viewProps.xml', $this->viewPropsXml());
        $zip->addFromString('ppt/tableStyles.xml', $this->tableStylesXml());
        $zip->addFromString('ppt/slideMasters/slideMaster1.xml', $this->slideMasterXml());
        $zip->addFromString('ppt/slideMasters/_rels/slideMaster1.xml.rels', $this->slideMasterRelsXml());
        $zip->addFromString('ppt/slideLayouts/slideLayout1.xml', $this->slideLayoutXml());
        $zip->addFromString('ppt/slideLayouts/_rels/slideLayout1.xml.rels', $this->slideLayoutRelsXml());
        $zip->addFromString('ppt/theme/theme1.xml', $this->themeXml($primaryHex, $accentHex, $themeName));

        foreach ($mediaFiles as $name => $bytes) {
            $zip->addFromString("ppt/media/{$name}", $bytes);
        }

        foreach ($slides as $idx => $s) {
            $num = $idx + 1;
            $zip->addFromString("ppt/slides/slide{$num}.xml", $s['xml']);
            $zip->addFromString("ppt/slides/_rels/slide{$num}.xml.rels", $this->slideRelsXml($s['media']));
        }

        $zip->close();

        return $path;
    }

    /**
     * Slide 1: Cover Slide.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $narrative
     * @param  array<string, string>  $p
     */
    private function slideCover(array $data, array $narrative, array $p, string $deckTitle, ?string $logoRelId, float $logoRatio): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $h = $data['headline'] ?? [];
        $shapes = [];

        // Left decorative accent rail
        $shapes[] = $this->rectShape($id, 'AccentRail', 0, 0, 140000, self::SLIDE_H, $p['accent']);
        // Subtle geometric overlay panel on right
        $shapes[] = $this->rectShape($id, 'HeroPanel', 8250000, 0, 3942000, self::SLIDE_H, '162238');
        $shapes[] = $this->rectShape($id, 'HeroLine', 8250000, 0, 28000, self::SLIDE_H, $p['accent']);

        if ($logoRelId !== null) {
            $lh = 520000;
            $lw = (int) min(2200000, round($lh * $logoRatio));
            $shapes[] = $this->picXml($id, 'CompanyLogo', $logoRelId, 680000, 620000, $lw, $lh);
        }

        $shapes[] = $this->textBox($id, 'Eyebrow', 680000, 1460000, 7200000, 360000, 'BATAM AERO TECHNIC  |  CLUSTER CABIN MAINTENANCE', 1100, $p['accent'], true);
        $shapes[] = $this->textBox($id, 'CoverTitle', 680000, 1880000, 7300000, 1720000, $deckTitle, 4000, 'FFFFFF', true);
        $shapes[] = $this->textBox($id, 'CoverPeriod', 680000, 3680000, 7100000, 480000, 'Periode: '.($period['label'] ?? '-'), 1800, 'E2E8F0', true);
        $shapes[] = $this->textBox($id, 'CoverScope', 680000, 4180000, 7100000, 400000, 'Scope: '.($period['scope_label'] ?? 'Semua Station').'   •   Dibuat: '.($period['generated_at'] ?? '-'), 1200, '94A3B8', false);

        $badgeText = 'Executive Briefing  •  Charts & Action Plan';
        $shapes[] = $this->roundRectShape($id, 'ModeBadge', 680000, 5040000, 4400000, 460000, '222127', '34333C');
        $shapes[] = $this->textBox($id, 'ModeBadgeTxt', 820000, 5110000, 4120000, 320000, $badgeText, 1100, $p['lime'], true, 'ctr');

        // Right-panel 4 sleek KPI preview pills
        $previewKpis = [
            ['TOTAL OUTPUT', number_format((int) ($h['total_work'] ?? 0)), 'WO + DMI + NSRDI CBM'],
            ['CLOSURE RATE', ((float) ($h['closure_rate'] ?? 0)).'%', 'vs '.((float) ($h['prev_closure_rate'] ?? 0)).'% periode lalu'],
            ['AIEC CLEANING', number_format((int) ($h['aiec_total'] ?? 0)), 'Layanan pesawat tercatat'],
            ['NSRDI OVERDUE', number_format((int) ($h['overdue_open'] ?? 0)), number_format((int) ($h['overdue_past_due'] ?? 0)).' melewati due date'],
        ];
        foreach ($previewKpis as $idx => [$lbl, $val, $sub]) {
            $y = 1100000 + $idx * 1240000;
            $shapes[] = $this->roundRectShape($id, "CoverKpi{$idx}", 8750000, $y, 2920000, 1020000, '1E293B', '334155');
            $shapes[] = $this->textBox($id, "CoverKpiL{$idx}", 8960000, $y + 130000, 2500000, 220000, $lbl, 950, '94A3B8', true);
            $shapes[] = $this->textBox($id, "CoverKpiV{$idx}", 8960000, $y + 340000, 2500000, 400000, $val, 2400, 'FFFFFF', true);
            $shapes[] = $this->textBox($id, "CoverKpiS{$idx}", 8960000, $y + 740000, 2500000, 210000, $sub, 950, '38BDF8', false);
        }

        return $this->wrapSlideXml($p['navy'], implode('', $shapes));
    }

    /**
     * Slide 2: Executive Summary & Key Takeaways.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $narrative
     * @param  array<string, string>  $p
     */
    private function slideExecutiveSummary(array $data, array $narrative, array $p, string $deckTitle, int $num, int $total): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $h = $data['headline'] ?? [];
        $shapes = $this->chrome($id, $p, '01  |  EXECUTIVE SUMMARY', 'Ringkasan Performa & Poin Kunci Manajemen', 'Periode '.($period['label'] ?? '-').' • Dibandingkan '.($period['previous_label'] ?? '-'), $deckTitle, $period['scope_label'] ?? 'Semua Station', $num, $total);

        $dWork = (float) ($h['delta_work_pct'] ?? 0.0);
        $dRate = (float) ($h['delta_rate_pts'] ?? 0.0);
        $workTrend = ($dWork >= 0 ? '▲ +' : '▼ ').$dWork.'% vs periode lalu';
        $rateTrend = ($dRate >= 0 ? '▲ +' : '▼ ').$dRate.' pts vs periode lalu';

        $cards = [
            ['TOTAL OUTPUT', number_format((int) ($h['total_work'] ?? 0)), $workTrend, $p['blue'], $dWork >= 0 ? '166534' : '991B1B'],
            ['CLOSURE RATE', ((float) ($h['closure_rate'] ?? 0)).'%', $rateTrend, $p['green'], $dRate >= 0 ? '166534' : '991B1B'],
            ['OPEN BACKLOG', number_format((int) ($h['total_open'] ?? 0)), number_format((int) ($h['total_closed'] ?? 0)).' telah Closed', $p['orange'], $p['muted']],
            ['NSRDI OVERDUE', number_format((int) ($h['overdue_open'] ?? 0)), number_format((int) ($h['overdue_past_due'] ?? 0)).' past due • '.number_format((int) ($h['overdue_closed_period'] ?? 0)).' closed', $p['accent'], '991B1B'],
        ];

        $cardW = 2673000;
        $gap = 200000;
        foreach ($cards as $i => [$lbl, $val, $sub, $topColor, $subColor]) {
            $x = self::MARGIN_X + $i * ($cardW + $gap);
            $shapes[] = $this->roundRectShape($id, "KpiCard{$i}", $x, 1260000, $cardW, 1340000, $p['cardBg'], $p['border']);
            $shapes[] = $this->rectShape($id, "KpiBar{$i}", $x + 180000, 1260000, $cardW - 360000, 58000, $topColor);
            $shapes[] = $this->textBox($id, "KpiLbl{$i}", $x + 210000, 1410000, $cardW - 420000, 250000, $lbl, 1000, $p['muted'], true);
            $shapes[] = $this->textBox($id, "KpiVal{$i}", $x + 210000, 1690000, $cardW - 420000, 500000, $val, 2800, $p['text'], true);
            $shapes[] = $this->textBox($id, "KpiSub{$i}", $x + 210000, 2220000, $cardW - 420000, 260000, $sub, 1000, $subColor, true);
        }

        // Bottom Left: Executive Summary & Wins
        $colW = 5520000;
        $shapes[] = $this->roundRectShape($id, 'WinsCard', self::MARGIN_X, 2820000, $colW, 3360000, $p['cardBg'], $p['border']);
        $shapes[] = $this->rectShape($id, 'WinsBar', self::MARGIN_X, 2820000, 68000, 3360000, $p['green']);
        $shapes[] = $this->textBox($id, 'WinsTitle', self::MARGIN_X + 240000, 2980000, $colW - 400000, 340000, 'Ringkasan Eksekutif & Capaian Utama', 1400, $p['text'], true);
        $shapes[] = $this->textBox($id, 'ExecPara', self::MARGIN_X + 240000, 3380000, $colW - 440000, 1080000, (string) ($narrative['headline_summary'] ?? '-'), 1120, $p['subtext'], false);
        $shapes[] = $this->rectShape($id, 'WinDiv', self::MARGIN_X + 240000, 4480000, $colW - 480000, 16000, $p['border']);
        $winsBullets = implode("\n", array_map(static fn (string $w): string => '✓  '.$w, $narrative['wins'] ?? []));
        $shapes[] = $this->textBox($id, 'WinsBullets', self::MARGIN_X + 240000, 4600000, $colW - 440000, 1450000, $winsBullets, 1050, $p['hitFg'], false);

        // Bottom Right: Risks & Focus
        $rx = self::MARGIN_X + $colW + 252000;
        $shapes[] = $this->roundRectShape($id, 'RisksCard', $rx, 2820000, $colW, 3360000, $p['cardBg'], $p['border']);
        $shapes[] = $this->rectShape($id, 'RisksBar', $rx, 2820000, 68000, 3360000, $p['accent']);
        $shapes[] = $this->textBox($id, 'RisksTitle', $rx + 240000, 2980000, $colW - 400000, 340000, 'Fokus Perhatian & Risiko Utama', 1400, $p['text'], true);
        $risksBullets = implode("\n\n", array_map(static fn (string $r): string => '⚠  '.$r, $narrative['risks'] ?? []));
        $shapes[] = $this->textBox($id, 'RisksBullets', $rx + 240000, 3420000, $colW - 440000, 1680000, $risksBullets, 1080, $p['missFg'], false);

        $shapes[] = $this->roundRectShape($id, 'FocusBox', $rx + 240000, 5140000, $colW - 480000, 820000, 'FEF2F2', 'FECACA');
        $shapes[] = $this->textBox($id, 'FocusLbl', $rx + 360000, 5240000, $colW - 720000, 200000, 'ARAHAN PRIORITAS', 900, $p['accent'], true);
        $shapes[] = $this->textBox($id, 'FocusTxt', $rx + 360000, 5440000, $colW - 720000, 440000, (string) ($narrative['closing_note'] ?? '-'), 960, $p['text'], false);

        return $this->wrapSlideXml($p['canvas'], implode('', $shapes));
    }

    /**
     * Slide 3: Production Trend Analysis.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $narrative
     * @param  array<string, string>  $p
     */
    private function slideTrend(array $data, array $narrative, array $p, string $deckTitle, int $num, int $total, string $trendRelId): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $trend = $data['trend'] ?? [];
        $h = $data['headline'] ?? [];
        $shapes = $this->chrome($id, $p, '02  |  PRODUCTION TREND', 'Tren Produksi & Stabilitas Penyelesaian', 'Kombinasi volume Total vs Closed & Closure Rate (%) • '.($trend['bucket_label'] ?? '-'), $deckTitle, $period['scope_label'] ?? 'Semua Station', $num, $total);

        // Chart Card (Left 66%)
        $chartCardW = 7350000;
        $shapes[] = $this->roundRectShape($id, 'TrendCard', self::MARGIN_X, 1280000, $chartCardW, 4880000, $p['cardBg'], $p['border']);
        $shapes[] = $this->picXml($id, 'TrendChart', $trendRelId, self::MARGIN_X + 120000, 1440000, $chartCardW - 240000, 3720000);

        // Stats Strip under chart
        $totals = $trend['total'] ?? [];
        $labels = $trend['labels'] ?? [];
        $maxVal = $totals !== [] ? max($totals) : 0;
        $maxIdx = $maxVal > 0 ? array_search($maxVal, $totals, true) : false;
        $peakLbl = $maxIdx !== false ? ($labels[$maxIdx] ?? '-') : '-';
        $avgVal = $totals !== [] ? round(array_sum($totals) / count($totals), 1) : 0.0;

        $shapes[] = $this->roundRectShape($id, 'TrendStat1', self::MARGIN_X + 200000, 5260000, 2180000, 720000, 'F1F5F9', $p['border']);
        $shapes[] = $this->textBox($id, 'TS1L', self::MARGIN_X + 340000, 5350000, 1900000, 200000, 'PUNCAK VOLUME', 900, $p['muted'], true);
        $shapes[] = $this->textBox($id, 'TS1V', self::MARGIN_X + 340000, 5560000, 1900000, 320000, number_format($maxVal)." ({$peakLbl})", 1400, $p['text'], true);

        $shapes[] = $this->roundRectShape($id, 'TrendStat2', self::MARGIN_X + 2580000, 5260000, 2180000, 720000, 'F1F5F9', $p['border']);
        $shapes[] = $this->textBox($id, 'TS2L', self::MARGIN_X + 2720000, 5350000, 1900000, 200000, 'RATA-RATA / BUCKET', 900, $p['muted'], true);
        $shapes[] = $this->textBox($id, 'TS2V', self::MARGIN_X + 2720000, 5560000, 1900000, 320000, number_format($avgVal, 1).' item', 1400, $p['blue'], true);

        $shapes[] = $this->roundRectShape($id, 'TrendStat3', self::MARGIN_X + 4960000, 5260000, 2180000, 720000, 'F1F5F9', $p['border']);
        $shapes[] = $this->textBox($id, 'TS3L', self::MARGIN_X + 5100000, 5350000, 1900000, 200000, 'PERIODE SEBELUMNYA', 900, $p['muted'], true);
        $shapes[] = $this->textBox($id, 'TS3V', self::MARGIN_X + 5100000, 5560000, 1900000, 320000, number_format((int) ($h['prev_total_work'] ?? 0)).' item', 1400, $p['subtext'], true);

        // Right Narrative Card
        $rx = self::MARGIN_X + $chartCardW + 240000;
        $rw = self::USABLE_W - $chartCardW - 240000;
        $shapes[] = $this->roundRectShape($id, 'TrendInsightCard', $rx, 1280000, $rw, 4880000, $p['cardBg'], $p['border']);
        $shapes[] = $this->rectShape($id, 'TrendInBar', $rx + 220000, 1280000, $rw - 440000, 56000, $p['blue']);
        $shapes[] = $this->textBox($id, 'TrendInTitle', $rx + 240000, 1520000, $rw - 480000, 340000, 'Analisis Tren & Catatan', 1500, $p['text'], true);
        $shapes[] = $this->textBox($id, 'TrendInBody', $rx + 240000, 1980000, $rw - 480000, 2100000, (string) ($narrative['trend_insight'] ?? '-'), 1150, $p['subtext'], false);

        $shapes[] = $this->roundRectShape($id, 'TrendTip', $rx + 240000, 4420000, $rw - 480000, 1460000, 'EFF6FF', 'BFDBFE');
        $shapes[] = $this->textBox($id, 'TrendTipL', $rx + 380000, 4560000, $rw - 760000, 240000, 'RINGKASAN PEMBANDING', 950, $p['blue'], true);
        $cmpText = sprintf(
            "Periode Saat Ini:\n%s (%s%%)\n\nPeriode Sebelumnya:\n%s (%s%%)",
            number_format((int) ($h['total_work'] ?? 0)).' item',
            (float) ($h['closure_rate'] ?? 0),
            number_format((int) ($h['prev_total_work'] ?? 0)).' item',
            (float) ($h['prev_closure_rate'] ?? 0)
        );
        $shapes[] = $this->textBox($id, 'TrendTipV', $rx + 380000, 4840000, $rw - 760000, 960000, $cmpText, 1020, $p['text'], false);

        return $this->wrapSlideXml($p['canvas'], implode('', $shapes));
    }

    /**
     * Slide 4: Cross-Division Performance.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $narrative
     * @param  array<string, string>  $p
     */
    private function slideDivisions(array $data, array $narrative, array $p, string $deckTitle, int $num, int $total, string $divRelId, string $donutRelId): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $shapes = $this->chrome($id, $p, '03  |  DIVISION PERFORMANCE', 'Performa Lintas Divisi (CBM, AIEC, Painting & LGT)', 'Perbandingan closure rate aktual terhadap target minimal masing-masing divisi', $deckTitle, $period['scope_label'] ?? 'Semua Station', $num, $total);

        // Left: Division Achievement Bar Chart
        $lw = 6550000;
        $shapes[] = $this->roundRectShape($id, 'DivCard', self::MARGIN_X, 1280000, $lw, 4880000, $p['cardBg'], $p['border']);
        $shapes[] = $this->picXml($id, 'DivChart', $divRelId, self::MARGIN_X + 120000, 1520000, $lw - 240000, 3460000);
        $shapes[] = $this->textBox($id, 'DivLegend', self::MARGIN_X + 240000, 5240000, $lw - 480000, 620000, '● Hijau (HIT): Mencapai target     ● Kuning (WARN): Gap ≤10 pts     ● Merah (MISS): Gap >10 pts     ● Abu (IDLE): Belum ada data', 980, $p['muted'], false, 'ctr');

        // Right Top: Workload Donut
        $rx = self::MARGIN_X + $lw + 240000;
        $rw = self::USABLE_W - $lw - 240000;
        $shapes[] = $this->roundRectShape($id, 'WorkDonutCard', $rx, 1280000, $rw, 2780000, $p['cardBg'], $p['border']);
        $shapes[] = $this->picXml($id, 'WorkDonut', $donutRelId, $rx + 140000, 1380000, $rw - 280000, 2460000);

        // Right Bottom: Narrative Insight
        $shapes[] = $this->roundRectShape($id, 'DivInCard', $rx, 4240000, $rw, 1920000, $p['cardBg'], $p['border']);
        $shapes[] = $this->rectShape($id, 'DivInBar', $rx, 4240000, 68000, 1920000, $p['accent']);
        $shapes[] = $this->textBox($id, 'DivInTitle', $rx + 220000, 4400000, $rw - 380000, 280000, 'Insight Lintas Divisi', 1350, $p['text'], true);
        $shapes[] = $this->textBox($id, 'DivInBody', $rx + 220000, 4740000, $rw - 400000, 1260000, (string) ($narrative['division_insight'] ?? '-'), 1080, $p['subtext'], false);

        return $this->wrapSlideXml($p['canvas'], implode('', $shapes));
    }

    /**
     * Slide 5: Station Performance (Top & Attention).
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $narrative
     * @param  array<string, string>  $p
     */
    private function slideStations(array $data, array $narrative, array $p, string $deckTitle, int $num, int $total, string $staRelId): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $top = $data['top_performers'] ?? [];
        $att = $data['attention_stations'] ?? [];
        $shapes = $this->chrome($id, $p, '04  |  STATION PERFORMANCE', 'Distribusi Output & Performa Station', 'Ranking 8 station dengan volume WO + DMI + NSRDI CBM terbesar', $deckTitle, $period['scope_label'] ?? 'Semua Station', $num, $total);

        $lw = 6950000;
        $shapes[] = $this->roundRectShape($id, 'StaCard', self::MARGIN_X, 1280000, $lw, 4880000, $p['cardBg'], $p['border']);
        $shapes[] = $this->picXml($id, 'StaChart', $staRelId, self::MARGIN_X + 120000, 1520000, $lw - 240000, 3620000);
        $shapes[] = $this->textBox($id, 'StaNote', self::MARGIN_X + 240000, 5360000, $lw - 480000, 520000, (string) ($narrative['station_insight'] ?? '-'), 1040, $p['subtext'], false);

        $rx = self::MARGIN_X + $lw + 240000;
        $rw = self::USABLE_W - $lw - 240000;

        // Top Performers Card
        $shapes[] = $this->roundRectShape($id, 'TopStaCard', $rx, 1280000, $rw, 2320000, $p['cardBg'], $p['border']);
        $shapes[] = $this->rectShape($id, 'TopStaBar', $rx, 1280000, 68000, 2320000, $p['green']);
        $shapes[] = $this->textBox($id, 'TopStaTitle', $rx + 220000, 1440000, $rw - 360000, 280000, '★  Top Performing Stations', 1350, $p['hitFg'], true);
        $topLines = $top !== []
            ? implode("\n\n", array_map(static fn (array $r): string => sprintf('%s   —   %s%%  (%s/%s closed)', $r['station'], $r['rate'], number_format((int) $r['closed']), number_format((int) $r['total'])), $top))
            : 'Belum ada station dengan volume minimum 3 item.';
        $shapes[] = $this->textBox($id, 'TopStaList', $rx + 220000, 1840000, $rw - 380000, 1560000, $topLines, 1120, $p['text'], true);

        // Attention Stations Card
        $shapes[] = $this->roundRectShape($id, 'AttStaCard', $rx, 3840000, $rw, 2320000, $p['cardBg'], $p['border']);
        $shapes[] = $this->rectShape($id, 'AttStaBar', $rx, 3840000, 68000, 2320000, $p['accent']);
        $shapes[] = $this->textBox($id, 'AttStaTitle', $rx + 220000, 4000000, $rw - 360000, 280000, '⚠  Stations Requiring Support', 1350, $p['missFg'], true);
        $attLines = $att !== []
            ? implode("\n\n", array_map(static fn (array $r): string => sprintf('%s   —   %s open  (rate %s%%)', $r['station'], number_format((int) $r['open']), $r['rate']), $att))
            : 'Tidak ada station dengan backlog Open menonjol.';
        $shapes[] = $this->textBox($id, 'AttStaList', $rx + 220000, 4400000, $rw - 380000, 1560000, $attLines, 1120, $p['text'], true);

        return $this->wrapSlideXml($p['canvas'], implode('', $shapes));
    }

    /**
     * Slide 6: Backlog Aging, Hold Reasons & NSRDI Overdue.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $narrative
     * @param  array<string, string>  $p
     */
    private function slideBacklog(array $data, array $narrative, array $p, string $deckTitle, int $num, int $total, string $agingRelId, string $reasonsRelId): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $overdue = $data['backlog']['nsrdi_overdue'] ?? [];
        $shapes = $this->chrome($id, $p, '05  |  BACKLOG & NSRDI OVERDUE', 'Usia Backlog, Akar Kendala & NSRDI Overdue', 'Pemetaan item Open berdasarkan aging, kode hold reason, dan status overdue', $deckTitle, $period['scope_label'] ?? 'Semua Station', $num, $total);

        $lw = 5950000;
        $shapes[] = $this->roundRectShape($id, 'AgingCard', self::MARGIN_X, 1280000, $lw, 2380000, $p['cardBg'], $p['border']);
        $shapes[] = $this->picXml($id, 'AgingChart', $agingRelId, self::MARGIN_X + 120000, 1370000, $lw - 240000, 2200000);

        $shapes[] = $this->roundRectShape($id, 'ReasonsCard', self::MARGIN_X, 3820000, $lw, 2380000, $p['cardBg'], $p['border']);
        $shapes[] = $this->picXml($id, 'ReasonsChart', $reasonsRelId, self::MARGIN_X + 120000, 3910000, $lw - 240000, 2200000);

        $rx = self::MARGIN_X + $lw + 240000;
        $rw = self::USABLE_W - $lw - 240000;

        // 3 Mini KPI cards for NSRDI Overdue
        $miniW = 1580000;
        $miniGap = 180000;
        $minis = [
            ['OVERDUE OPEN', number_format((int) ($overdue['open'] ?? 0)), $p['orange']],
            ['PAST DUE', number_format((int) ($overdue['past_due'] ?? 0)), $p['accent']],
            ['CLOSED PERIODE', number_format((int) ($overdue['closed_in_period'] ?? 0)), $p['green']],
        ];
        foreach ($minis as $i => [$lbl, $val, $col]) {
            $mx = $rx + $i * ($miniW + $miniGap);
            $shapes[] = $this->roundRectShape($id, "OvdMini{$i}", $mx, 1280000, $miniW, 1340000, $p['cardBg'], $p['border']);
            $shapes[] = $this->rectShape($id, "OvdMiniB{$i}", $mx + 140000, 1280000, $miniW - 280000, 56000, $col);
            $shapes[] = $this->textBox($id, "OvdMiniL{$i}", $mx + 100000, 1460000, $miniW - 200000, 240000, $lbl, 880, $p['muted'], true, 'ctr');
            $shapes[] = $this->textBox($id, "OvdMiniV{$i}", $mx + 100000, 1780000, $miniW - 200000, 500000, $val, 2400, $col, true, 'ctr');
        }

        // Narrative Box
        $shapes[] = $this->roundRectShape($id, 'BacklogInCard', $rx, 2860000, $rw, 3340000, $p['cardBg'], $p['border']);
        $shapes[] = $this->rectShape($id, 'BacklogInBar', $rx, 2860000, 68000, 3340000, $p['navy']);
        $shapes[] = $this->textBox($id, 'BacklogInTitle', $rx + 240000, 3060000, $rw - 420000, 320000, 'Analisis Backlog & NSRDI Overdue', 1450, $p['text'], true);
        $shapes[] = $this->textBox($id, 'BacklogInBody', $rx + 240000, 3520000, $rw - 440000, 1650000, (string) ($narrative['backlog_insight'] ?? '-'), 1140, $p['subtext'], false);
        $shapes[] = $this->roundRectShape($id, 'SyncHint', $rx + 240000, 5220000, $rw - 480000, 720000, 'F0FDF4', 'BBF7D0');
        $shapes[] = $this->textBox($id, 'SyncHintTxt', $rx + 360000, 5340000, $rw - 720000, 480000, '✓  Matching otomatis aktif: NSRDI Overdue yang berstatus Closed di Daily Report (NSRDI, CML, WO, DMI) otomatis berubah menjadi Closed.', 980, $p['hitFg'], true);

        return $this->wrapSlideXml($p['canvas'], implode('', $shapes));
    }

    /**
     * Slide 7: AIEC Cleaning, Painting KORHUB 7, Fumigasi & Quality.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $narrative
     * @param  array<string, string>  $p
     */
    private function slideSupport(array $data, array $narrative, array $p, string $deckTitle, int $num, int $total, string $aiecRelId): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $h = $data['headline'] ?? [];
        $s = $data['support_highlights'] ?? [];
        $shapes = $this->chrome($id, $p, '06  |  AIEC, PAINTING & QUALITY', 'AIEC Cleaning, Painting KORHUB 7, Fumigasi & Quality', 'Ringkasan layanan pendukung kabin, inspeksi, dan perawatan khusus pesawat', $deckTitle, $period['scope_label'] ?? 'Semua Station', $num, $total);

        $lw = 5550000;
        $shapes[] = $this->roundRectShape($id, 'AiecCard', self::MARGIN_X, 1280000, $lw, 4880000, $p['cardBg'], $p['border']);
        $shapes[] = $this->picXml($id, 'AiecChart', $aiecRelId, self::MARGIN_X + 120000, 1580000, $lw - 240000, 3080000);
        $shapes[] = $this->textBox($id, 'AiecSub', self::MARGIN_X + 240000, 4920000, $lw - 480000, 880000, sprintf("Total DBI: %s layanan\nTotal CML: %s pencatatan", number_format((int) ($s['dbi_count'] ?? 0)), number_format((int) ($s['cml_count'] ?? 0))), 1150, $p['subtext'], true, 'ctr');

        $rx = self::MARGIN_X + $lw + 240000;
        $rw = self::USABLE_W - $lw - 240000;

        $tiles = [
            ['PAINTING KORHUB 7', number_format((int) ($h['painting_total'] ?? 0)), sprintf('%s Schedule • %s Unschedule', number_format((int) ($s['painting_schedule'] ?? 0)), number_format((int) ($s['painting_unschedule'] ?? 0))), '7C3AED'],
            ['LONG GROUND TIME (LGT)', number_format((int) ($h['lgt_total'] ?? 0)), 'Target penyelesaian ≥ 97%', $p['blue']],
            ['ICT FINDINGS', number_format((int) ($s['ict_total'] ?? 0)), number_format((int) ($s['ict_closed'] ?? 0)).' temuan closed', $p['green']],
            ['WO FUMIGASI (CBM)', number_format((int) ($s['fumigation_total'] ?? 0)), number_format((int) ($s['fumigation_closed'] ?? 0)).' closed • PPO '.number_format((int) ($s['ppo_total'] ?? 0)), $p['orange']],
        ];

        $tileW = 2630000;
        $tileH = 1360000;
        $tGap = 240000;
        foreach ($tiles as $i => [$lbl, $val, $sub, $col]) {
            $tx = $rx + ($i % 2) * ($tileW + $tGap);
            $ty = 1280000 + intdiv($i, 2) * ($tileH + 220000);
            $shapes[] = $this->roundRectShape($id, "SupTile{$i}", $tx, $ty, $tileW, $tileH, $p['cardBg'], $p['border']);
            $shapes[] = $this->rectShape($id, "SupTileB{$i}", $tx + 160000, $ty, $tileW - 320000, 56000, $col);
            $shapes[] = $this->textBox($id, "SupTileL{$i}", $tx + 180000, $ty + 170000, $tileW - 360000, 240000, $lbl, 920, $p['muted'], true);
            $shapes[] = $this->textBox($id, "SupTileV{$i}", $tx + 180000, $ty + 460000, $tileW - 360000, 440000, $val, 2600, $col, true);
            $shapes[] = $this->textBox($id, "SupTileS{$i}", $tx + 180000, $ty + 940000, $tileW - 360000, 260000, $sub, 950, $p['subtext'], false);
        }

        // Narrative bottom-right
        $shapes[] = $this->roundRectShape($id, 'SupInCard', $rx, 4440000, $rw, 1720000, $p['cardBg'], $p['border']);
        $shapes[] = $this->rectShape($id, 'SupInBar', $rx, 4440000, 68000, 1720000, $p['blue']);
        $shapes[] = $this->textBox($id, 'SupInTitle', $rx + 220000, 4580000, $rw - 380000, 260000, 'Highlight Layanan Pendukung & Kualitas', 1300, $p['text'], true);
        $shapes[] = $this->textBox($id, 'SupInBody', $rx + 220000, 4900000, $rw - 400000, 1120000, (string) ($narrative['support_insight'] ?? '-'), 1050, $p['subtext'], false);

        return $this->wrapSlideXml($p['canvas'], implode('', $shapes));
    }

    /**
     * Slide 8: Executive Action Plan & Priority Matrix.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $narrative
     * @param  array<string, string>  $p
     */
    private function slideActionPlan(array $data, array $narrative, array $p, string $deckTitle, int $num, int $total): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $actions = array_slice($data['action_plan'] ?? [], 0, 7);
        $shapes = $this->chrome($id, $p, '07  |  ACTION PLAN', 'Matriks Tindak Lanjut & Prioritas Eksekusi', 'Rekomendasi konkret berdasarkan gap performa aktual periode '.($period['label'] ?? '-'), $deckTitle, $period['scope_label'] ?? 'Semua Station', $num, $total);

        $rows = [];
        foreach ($actions as $act) {
            $prio = strtoupper((string) ($act['priority'] ?? 'MEDIUM'));
            $prioCell = match ($prio) {
                'HIGH' => ['text' => 'HIGH', 'bg' => $p['missBg'], 'fg' => $p['missFg'], 'bold' => true],
                'MEDIUM' => ['text' => 'MEDIUM', 'bg' => $p['warnBg'], 'fg' => $p['warnFg'], 'bold' => true],
                default => ['text' => 'LOW', 'bg' => $p['hitBg'], 'fg' => $p['hitFg'], 'bold' => true],
            };
            $rows[] = [
                $prioCell,
                ['text' => (string) ($act['area'] ?? '-'), 'bold' => true],
                (string) ($act['issue'] ?? '-'),
                (string) ($act['metric'] ?? '-'),
                (string) ($act['recommendation'] ?? '-'),
            ];
        }

        if ($rows === []) {
            $rows[] = [
                ['text' => 'LOW', 'bg' => $p['hitBg'], 'fg' => $p['hitFg'], 'bold' => true],
                'All Divisions',
                'Seluruh indikator stabil',
                '-',
                'Pertahankan kedisiplinan pelaporan harian dan monitoring KPI.',
            ];
        }

        $colW = [1100000, 1950000, 2350000, 2000000, 3892000];
        $shapes[] = $this->tableXml(
            $id,
            'ActionPlanTable',
            self::MARGIN_X,
            1280000,
            self::USABLE_W,
            3960000,
            $colW,
            ['PRIORITY', 'AREA / DIVISI', 'ISU AKTUAL', 'METRIK', 'REKOMENDASI TINDAK LANJUT'],
            $rows,
            ['ctr', 'l', 'l', 'ctr', 'l'],
            $p
        );

        // Closing takeaway banner
        $shapes[] = $this->roundRectShape($id, 'CloseBanner', self::MARGIN_X, 5400000, self::USABLE_W, 760000, $p['navy'], $p['navy']);
        $shapes[] = $this->rectShape($id, 'CloseBannerAcc', self::MARGIN_X, 5400000, 80000, 760000, $p['accent']);
        $shapes[] = $this->textBox($id, 'CloseBannerLbl', self::MARGIN_X + 240000, 5490000, self::USABLE_W - 480000, 200000, 'KESIMPULAN & ARAHAN PERIODE BERIKUTNYA', 920, '38BDF8', true);
        $shapes[] = $this->textBox($id, 'CloseBannerTxt', self::MARGIN_X + 240000, 5700000, self::USABLE_W - 480000, 380000, (string) ($narrative['closing_note'] ?? '-'), 1050, 'FFFFFF', false);

        return $this->wrapSlideXml($p['canvas'], implode('', $shapes));
    }

    /**
     * Slide 9: Closing Slide.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $narrative
     * @param  array<string, string>  $p
     */
    private function slideClosing(array $data, array $narrative, array $p, string $deckTitle, string $periodLabel, string $scopeLabel, ?string $logoRelId, float $logoRatio): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $shapes = [];

        $shapes[] = $this->rectShape($id, 'EndRail', 0, 0, 140000, self::SLIDE_H, $p['accent']);

        if ($logoRelId !== null) {
            $lh = 560000;
            $lw = (int) min(2400000, round($lh * $logoRatio));
            $shapes[] = $this->picXml($id, 'EndLogo', $logoRelId, 4900000, 1180000, $lw, $lh);
        }

        $shapes[] = $this->textBox($id, 'EndEyebrow', 1200000, 2100000, 9792000, 320000, 'BATAM AERO TECHNIC  •  CLUSTER CABIN MAINTENANCE', 1200, $p['accent'], true, 'ctr');
        $shapes[] = $this->textBox($id, 'EndTitle', 1200000, 2520000, 9792000, 920000, 'Terima Kasih', 4400, 'FFFFFF', true, 'ctr');
        $shapes[] = $this->textBox($id, 'EndSub', 1200000, 3540000, 9792000, 420000, "{$deckTitle}  •  {$periodLabel}", 1600, 'E2E8F0', false, 'ctr');
        $shapes[] = $this->rectShape($id, 'EndLine', 4600000, 4220000, 2992000, 32000, $p['accent']);

        $meta = sprintf(
            "Scope: %s    |    Laporan Ringkas Manajemen\nDisusun: %s    |    Cluster Cabin Maintenance",
            $scopeLabel,
            (string) ($period['generated_at'] ?? now()->format('d M Y H:i').' WIB')
        );
        $shapes[] = $this->textBox($id, 'EndMeta', 1800000, 4580000, 8592000, 900000, $meta, 1150, '94A3B8', false, 'ctr');

        return $this->wrapSlideXml($p['navy'], implode('', $shapes));
    }

    /**
     * Common executive header + footer chrome.
     *
     * @param  array<string, string>  $p
     * @return array<int, string>
     */
    private function chrome(int &$id, array $p, string $eyebrow, string $title, string $subtitle, string $deckTitle, string $scope, int $num, int $total): array
    {
        return [
            $this->rectShape($id, 'HeaderBg', 0, 0, self::SLIDE_W, 1080000, $p['navy']),
            $this->rectShape($id, 'HeaderAccent', 0, 1052000, self::SLIDE_W, 38000, $p['accent']),
            $this->textBox($id, 'SlideEyebrow', self::MARGIN_X, 130000, 9000000, 220000, $eyebrow, 900, '38BDF8', true),
            $this->textBox($id, 'SlideTitle', self::MARGIN_X, 340000, self::USABLE_W, 390000, $title, 2000, 'FFFFFF', true),
            $this->textBox($id, 'SlideSubtitle', self::MARGIN_X, 740000, self::USABLE_W, 240000, $subtitle, 980, 'CBD5E1', false),
            $this->rectShape($id, 'FooterBg', 0, 6430000, self::SLIDE_W, 428000, 'FFFFFF'),
            $this->rectShape($id, 'FooterLine', 0, 6430000, self::SLIDE_W, 16000, $p['border']),
            $this->textBox($id, 'FooterLeft', self::MARGIN_X, 6510000, 9000000, 240000, "{$deckTitle}  •  Scope: {$scope}  •  Batam Aero Technic", 850, $p['muted'], false),
            $this->textBox($id, 'FooterRight', 9900000, 6510000, 1842000, 240000, "{$num} / {$total}", 900, $p['text'], true, 'r'),
        ];
    }

    private function wrapSlideXml(string $bgHex, string $shapesXml): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<p:sld xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
            .'xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main">'
            .'<p:cSld><p:bg><p:bgPr><a:solidFill><a:srgbClr val="'.$bgHex.'"/></a:solidFill><a:effectLst/></p:bgPr></p:bg>'
            .'<p:spTree>'
            .'<p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr>'
            .'<p:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/><a:chOff x="0" y="0"/><a:chExt cx="0" cy="0"/></a:xfrm></p:grpSpPr>'
            .$shapesXml
            .'</p:spTree></p:cSld>'
            .'<p:clrMapOvr><a:masterClrMapping/></p:clrMapOvr>'
            .'</p:sld>';
    }

    private function rectShape(int &$id, string $name, int $x, int $y, int $w, int $h, string $fillHex): string
    {
        $sid = $id++;

        return '<p:sp><p:nvSpPr><p:cNvPr id="'.$sid.'" name="'.$this->esc($name).'"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>'
            .'<p:spPr><a:xfrm><a:off x="'.$x.'" y="'.$y.'"/><a:ext cx="'.$w.'" cy="'.$h.'"/></a:xfrm>'
            .'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom>'
            .'<a:solidFill><a:srgbClr val="'.$fillHex.'"/></a:solidFill>'
            .'<a:ln><a:noFill/></a:ln></p:spPr></p:sp>';
    }

    private function roundRectShape(int &$id, string $name, int $x, int $y, int $w, int $h, string $fillHex, string $borderHex): string
    {
        $sid = $id++;

        return '<p:sp><p:nvSpPr><p:cNvPr id="'.$sid.'" name="'.$this->esc($name).'"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>'
            .'<p:spPr><a:xfrm><a:off x="'.$x.'" y="'.$y.'"/><a:ext cx="'.$w.'" cy="'.$h.'"/></a:xfrm>'
            .'<a:prstGeom prst="roundRect"><a:avLst><a:gd name="adj" fmla="val 4000"/></a:avLst></a:prstGeom>'
            .'<a:solidFill><a:srgbClr val="'.$fillHex.'"/></a:solidFill>'
            .'<a:ln w="12700"><a:solidFill><a:srgbClr val="'.$borderHex.'"/></a:solidFill></a:ln></p:spPr></p:sp>';
    }

    private function textBox(int &$id, string $name, int $x, int $y, int $w, int $h, string $text, int $fontSz, string $colorHex, bool $bold = false, string $align = 'l'): string
    {
        $sid = $id++;
        $lines = preg_split("/\r?\n/", $text) ?: [''];
        $paragraphs = '';
        $bAttr = $bold ? '1' : '0';

        foreach ($lines as $line) {
            $paragraphs .= '<a:p><a:pPr algn="'.$align.'"><a:spcAft><a:spcPts val="300"/></a:spcAft></a:pPr>'
                .'<a:r><a:rPr lang="id-ID" sz="'.$fontSz.'" b="'.$bAttr.'" dirty="0">'
                .'<a:solidFill><a:srgbClr val="'.$colorHex.'"/></a:solidFill>'
                .'<a:latin typeface="Helvetica Neue"/><a:ea typeface="Arial"/><a:cs typeface="Arial"/>'
                .'</a:rPr><a:t>'.$this->esc($line).'</a:t></a:r>'
                .'<a:endParaRPr lang="id-ID" sz="'.$fontSz.'"/></a:p>';
        }

        return '<p:sp><p:nvSpPr><p:cNvPr id="'.$sid.'" name="'.$this->esc($name).'"/><p:cNvSpPr txBox="1"/><p:nvPr/></p:nvSpPr>'
            .'<p:spPr><a:xfrm><a:off x="'.$x.'" y="'.$y.'"/><a:ext cx="'.$w.'" cy="'.$h.'"/></a:xfrm>'
            .'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom><a:noFill/></p:spPr>'
            .'<p:txBody><a:bodyPr wrap="square" lIns="0" tIns="0" rIns="0" bIns="0" anchor="t"/><a:lstStyle/>'
            .$paragraphs
            .'</p:txBody></p:sp>';
    }

    private function picXml(int &$id, string $name, string $relId, int $x, int $y, int $w, int $h): string
    {
        $sid = $id++;

        return '<p:pic><p:nvPicPr><p:cNvPr id="'.$sid.'" name="'.$this->esc($name).'"/><p:cNvPicPr><a:picLocks noChangeAspect="1"/></p:cNvPicPr><p:nvPr/></p:nvPicPr>'
            .'<p:blipFill><a:blip r:embed="'.$relId.'"/><a:stretch><a:fillRect/></a:stretch></p:blipFill>'
            .'<p:spPr><a:xfrm><a:off x="'.$x.'" y="'.$y.'"/><a:ext cx="'.$w.'" cy="'.$h.'"/></a:xfrm>'
            .'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></p:spPr></p:pic>';
    }

    /**
     * @param  array<int, int>  $colWidths
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, string>  $aligns
     * @param  array<string, string>  $p
     */
    private function tableXml(int &$id, string $name, int $x, int $y, int $w, int $h, array $colWidths, array $headers, array $rows, array $aligns, array $p): string
    {
        $sid = $id++;
        $gridCols = '';
        foreach ($colWidths as $cw) {
            $gridCols .= '<a:gridCol w="'.$cw.'"/>';
        }

        $headerH = 440000;
        $rowH = max(380000, min(520000, intdiv(max(400000, $h - $headerH), max(1, count($rows)))));

        $trs = '<a:tr h="'.$headerH.'">';
        foreach ($headers as $cIdx => $hdr) {
            $trs .= $this->tableCell($hdr, $p['navy'], 'FFFFFF', true, $aligns[$cIdx] ?? 'l', 950, '334155');
        }
        $trs .= '</a:tr>';

        foreach ($rows as $rIdx => $row) {
            $defaultBg = $rIdx % 2 === 0 ? 'FFFFFF' : 'F8FAFC';
            $trs .= '<a:tr h="'.$rowH.'">';
            foreach ($row as $cIdx => $cell) {
                if (is_array($cell)) {
                    $trs .= $this->tableCell(
                        (string) ($cell['text'] ?? '-'),
                        (string) ($cell['bg'] ?? $defaultBg),
                        (string) ($cell['fg'] ?? $p['text']),
                        (bool) ($cell['bold'] ?? false),
                        $aligns[$cIdx] ?? 'l',
                        920,
                        $p['border']
                    );
                } else {
                    $trs .= $this->tableCell((string) $cell, $defaultBg, $p['subtext'], false, $aligns[$cIdx] ?? 'l', 900, $p['border']);
                }
            }
            $trs .= '</a:tr>';
        }

        return '<p:graphicFrame><p:nvGraphicFramePr><p:cNvPr id="'.$sid.'" name="'.$this->esc($name).'"/>'
            .'<p:cNvGraphicFramePr><a:graphicFrameLocks noGrp="1"/></p:cNvGraphicFramePr><p:nvPr/></p:nvGraphicFramePr>'
            .'<p:xfrm><a:off x="'.$x.'" y="'.$y.'"/><a:ext cx="'.$w.'" cy="'.($headerH + count($rows) * $rowH).'"/></p:xfrm>'
            .'<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/table">'
            .'<a:tbl><a:tblPr firstRow="1" bandRow="1"><a:tableStyleId>'.self::TBL_STYLE_ID.'</a:tableStyleId></a:tblPr>'
            .'<a:tblGrid>'.$gridCols.'</a:tblGrid>'.$trs.'</a:tbl>'
            .'</a:graphicData></a:graphic></p:graphicFrame>';
    }

    private function tableCell(string $text, string $bgHex, string $fgHex, bool $bold, string $align, int $sz, string $borderHex): string
    {
        $b = $bold ? '1' : '0';
        $ln = '<a:lnL w="6350"><a:solidFill><a:srgbClr val="'.$borderHex.'"/></a:solidFill></a:lnL>'
            .'<a:lnR w="6350"><a:solidFill><a:srgbClr val="'.$borderHex.'"/></a:solidFill></a:lnR>'
            .'<a:lnT w="6350"><a:solidFill><a:srgbClr val="'.$borderHex.'"/></a:solidFill></a:lnT>'
            .'<a:lnB w="6350"><a:solidFill><a:srgbClr val="'.$borderHex.'"/></a:solidFill></a:lnB>';

        return '<a:tc><a:txBody><a:bodyPr wrap="square"/><a:lstStyle/>'
            .'<a:p><a:pPr algn="'.$align.'"/>'
            .'<a:r><a:rPr lang="id-ID" sz="'.$sz.'" b="'.$b.'" dirty="0"><a:solidFill><a:srgbClr val="'.$fgHex.'"/></a:solidFill>'
            .'<a:latin typeface="Helvetica Neue"/><a:ea typeface="Arial"/><a:cs typeface="Arial"/></a:rPr>'
            .'<a:t>'.$this->esc($text).'</a:t></a:r></a:p></a:txBody>'
            .'<a:tcPr marL="95250" marR="95250" marT="50800" marB="50800" anchor="ctr">'.$ln
            .'<a:solidFill><a:srgbClr val="'.$bgHex.'"/></a:solidFill></a:tcPr></a:tc>';
    }

    private function normalizeHex(string $hex, string $fallback): string
    {
        $clean = strtoupper(ltrim(trim($hex), '#'));

        return preg_match('/^[0-9A-F]{6}$/', $clean) === 1 ? $clean : $fallback;
    }

    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function contentTypesXml(int $slideCount, bool $hasJpg): string
    {
        $jpgDefault = $hasJpg ? '<Default Extension="jpg" ContentType="image/jpeg"/>' : '';
        $overrides = '';
        for ($i = 1; $i <= $slideCount; $i++) {
            $overrides .= '<Override PartName="/ppt/slides/slide'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.slide+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Default Extension="png" ContentType="image/png"/>'
            .$jpgDefault
            .'<Override PartName="/ppt/presentation.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.presentation.main+xml"/>'
            .'<Override PartName="/ppt/slideMasters/slideMaster1.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.slideMaster+xml"/>'
            .'<Override PartName="/ppt/slideLayouts/slideLayout1.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.slideLayout+xml"/>'
            .'<Override PartName="/ppt/theme/theme1.xml" ContentType="application/vnd.openxmlformats-officedocument.theme+xml"/>'
            .'<Override PartName="/ppt/presProps.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.presProps+xml"/>'
            .'<Override PartName="/ppt/viewProps.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.viewProps+xml"/>'
            .'<Override PartName="/ppt/tableStyles.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.tableStyles+xml"/>'
            .'<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            .'<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            .$overrides.'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="ppt/presentation.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            .'</Relationships>';
    }

    private function corePropsXml(string $title): string
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" '
            .'xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" '
            .'xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            .'<dc:title>'.$this->esc($title).'</dc:title><dc:creator>CBM Executive Reporting</dc:creator>'
            .'<dcterms:created xsi:type="dcterms:W3CDTF">'.$now.'</dcterms:created>'
            .'<dcterms:modified xsi:type="dcterms:W3CDTF">'.$now.'</dcterms:modified>'
            .'</cp:coreProperties>';
    }

    private function appPropsXml(int $slideCount): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
            .'<Application>CBM Portal</Application><PresentationFormat>On-screen Show (16:9)</PresentationFormat>'
            .'<Slides>'.$slideCount.'</Slides></Properties>';
    }

    private function presentationXml(int $slideCount): string
    {
        $sldIds = '';
        for ($i = 1; $i <= $slideCount; $i++) {
            $sldIds .= '<p:sldId id="'.(255 + $i).'" r:id="rId'.(1 + $i).'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<p:presentation xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
            .'xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main">'
            .'<p:sldMasterIdLst><p:sldMasterId id="2147483648" r:id="rId1"/></p:sldMasterIdLst>'
            .'<p:sldIdLst>'.$sldIds.'</p:sldIdLst>'
            .'<p:sldSz cx="'.self::SLIDE_W.'" cy="'.self::SLIDE_H.'" type="screen16x9"/>'
            .'<p:notesSz cx="6858000" cy="9144000"/></p:presentation>';
    }

    private function presentationRelsXml(int $slideCount): string
    {
        $rels = '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slideMaster" Target="slideMasters/slideMaster1.xml"/>';
        for ($i = 1; $i <= $slideCount; $i++) {
            $rels .= '<Relationship Id="rId'.(1 + $i).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slide" Target="slides/slide'.$i.'.xml"/>';
        }
        $next = 2 + $slideCount;
        $rels .= '<Relationship Id="rId'.$next.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/presProps" Target="presProps.xml"/>';
        $rels .= '<Relationship Id="rId'.($next + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/viewProps" Target="viewProps.xml"/>';
        $rels .= '<Relationship Id="rId'.($next + 2).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/theme" Target="theme/theme1.xml"/>';
        $rels .= '<Relationship Id="rId'.($next + 3).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/tableStyles" Target="tableStyles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$rels.'</Relationships>';
    }

    /** @param array<string, string> $mediaRels */
    private function slideRelsXml(array $mediaRels): string
    {
        $rels = '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slideLayout" Target="../slideLayouts/slideLayout1.xml"/>';
        foreach ($mediaRels as $rId => $fileName) {
            $rels .= '<Relationship Id="'.$rId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/'.$fileName.'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$rels.'</Relationships>';
    }

    private function presPropsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><p:presentationPr xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main"/>';
    }

    private function viewPropsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><p:viewPr xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main"><p:normalViewPr><p:restoredLeft sz="15620"/><p:restoredTop sz="94660"/></p:normalViewPr></p:viewPr>';
    }

    private function tableStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><a:tblStyleLst xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" def="'.self::TBL_STYLE_ID.'"/>';
    }

    private function slideMasterXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<p:sldMaster xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main">'
            .'<p:cSld><p:spTree><p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr>'
            .'<p:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/><a:chOff x="0" y="0"/><a:chExt cx="0" cy="0"/></a:xfrm></p:grpSpPr></p:spTree></p:cSld>'
            .'<p:clrMap bg1="lt1" tx1="dk1" bg2="lt2" tx2="dk2" accent1="accent1" accent2="accent2" accent3="accent3" accent4="accent4" accent5="accent5" accent6="accent6" hlink="hlink" folHlink="folHlink"/>'
            .'<p:sldLayoutIdLst><p:sldLayoutId id="2147483649" r:id="rId1"/></p:sldLayoutIdLst></p:sldMaster>';
    }

    private function slideMasterRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slideLayout" Target="../slideLayouts/slideLayout1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/theme" Target="../theme/theme1.xml"/>'
            .'</Relationships>';
    }

    private function slideLayoutXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<p:sldLayout xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main" type="blank">'
            .'<p:cSld name="Blank"><p:spTree><p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr>'
            .'<p:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/><a:chOff x="0" y="0"/><a:chExt cx="0" cy="0"/></a:xfrm></p:grpSpPr></p:spTree></p:cSld>'
            .'<p:clrMapOvr><a:masterClrMapping/></p:clrMapOvr></p:sldLayout>';
    }

    private function slideLayoutRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slideMaster" Target="../slideMasters/slideMaster1.xml"/>'
            .'</Relationships>';
    }

    private function themeXml(string $primaryHex, string $accentHex, string $name): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<a:theme xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" name="'.$this->esc($name).'">'
            .'<a:themeElements>'
            .'<a:clrScheme name="CBM Executive">'
            .'<a:dk1><a:srgbClr val="'.$primaryHex.'"/></a:dk1><a:lt1><a:srgbClr val="FFFFFF"/></a:lt1>'
            .'<a:dk2><a:srgbClr val="1E293B"/></a:dk2><a:lt2><a:srgbClr val="F8FAFC"/></a:lt2>'
            .'<a:accent1><a:srgbClr val="'.$accentHex.'"/></a:accent1><a:accent2><a:srgbClr val="1D4ED8"/></a:accent2>'
            .'<a:accent3><a:srgbClr val="10B981"/></a:accent3><a:accent4><a:srgbClr val="F59E0B"/></a:accent4>'
            .'<a:accent5><a:srgbClr val="8B5CF6"/></a:accent5><a:accent6><a:srgbClr val="64748B"/></a:accent6>'
            .'<a:hlink><a:srgbClr val="2563EB"/></a:hlink><a:folHlink><a:srgbClr val="475569"/></a:folHlink>'
            .'</a:clrScheme>'
            .'<a:fontScheme name="CBM Brand"><a:majorFont><a:latin typeface="Montserrat"/></a:majorFont><a:minorFont><a:latin typeface="Helvetica Neue"/></a:minorFont></a:fontScheme>'
            .'<a:fmtScheme name="Office"><a:fillStyleLst><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:fillStyleLst>'
            .'<a:lnStyleLst><a:ln w="6350"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:ln><a:ln w="12700"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:ln><a:ln w="19050"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:ln></a:lnStyleLst>'
            .'<a:effectStyleLst><a:effectStyle><a:effectLst/></a:effectStyle><a:effectStyle><a:effectLst/></a:effectStyle><a:effectStyle><a:effectLst/></a:effectStyle></a:effectStyleLst>'
            .'<a:bgFillStyleLst><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:bgFillStyleLst>'
            .'</a:fmtScheme></a:themeElements></a:theme>';
    }
}
