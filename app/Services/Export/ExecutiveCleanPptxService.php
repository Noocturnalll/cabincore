<?php

namespace App\Services\Export;

use App\Models\PptTheme;
use RuntimeException;
use ZipArchive;

/**
 * Generates an executive-grade, template-calibrated 9-slide 16:9 PowerPoint (.pptx) deck
 * combining aspect-locked high-DPI GD PNG charts, PptTheme template/logo assets, and concise
 * Indonesian executive narratives across Daily/Weekly/Biweekly/Monthly/Yearly periods.
 */
class ExecutiveCleanPptxService
{
    private const SLIDE_W = 12192000;

    private const SLIDE_H = 6858000;

    private const MARGIN_X = 480000;

    private const USABLE_W = 11232000;

    private const GUTTER = 240000;

    private const HEADER_H = 1040000;

    private const CONTENT_TOP = 1280000;

    private const CONTENT_H = 4920000;

    private const FOOTER_TOP = 6420000;

    private const FOOTER_H = 438000;

    private const CARD_PAD_X = 220000;

    private const CARD_PAD_Y = 170000;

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
        $themeName = $theme?->name ?? 'CBM Executive Clean';

        $palette = [
            'primary' => $primaryHex,
            'accent' => $accentHex,
            'canvas' => 'F6F7FB',
            'cardBg' => 'FFFFFF',
            'cardSubBg' => 'F1F5F9',
            'border' => 'D8DDEC',
            'text' => '17161B',
            'subtext' => '252943',
            'muted' => '5E6484',
            'darkSurface' => '222127',
            'darkBorder' => '34333C',
            'darkMuted' => '94A3B8',
            'hitBg' => 'DCFCE7',
            'hitFg' => '166534',
            'warnBg' => 'FEF3C7',
            'warnFg' => '92400E',
            'missBg' => 'FEE2E2',
            'missFg' => '991B1B',
            'blue' => '3F5FE0',
            'blueLight' => '5B7FFF',
            'navy' => '17161B',
            'green' => '10B981',
            'orange' => 'F59E0B',
            'lime' => 'D2FC59',
        ];

        $divisions = $data['divisions'] ?? [];
        $stations = $data['stations'] ?? [];
        $backlog = $data['backlog'] ?? [];
        $support = $data['support_highlights'] ?? [];
        $period = $data['period'] ?? [];

        $mediaFiles = [];
        $mediaSizes = [];

        $chartFallbacks = [
            'chart_trend.png' => [1300, 680],
            'chart_divisions.png' => [1240, 680],
            'chart_workload.png' => [960, 560],
            'chart_stations.png' => [1260, 680],
            'chart_aging.png' => [960, 520],
            'chart_reasons.png' => [960, 560],
            'chart_aiec.png' => [960, 560],
        ];

        $mediaFiles['chart_trend.png'] = $this->charts->renderTrendComboChart($data['trend'] ?? [], $palette);
        $mediaFiles['chart_divisions.png'] = $this->charts->renderDivisionAchievementChart($divisions, $palette);

        $workloadSlices = [];
        $slicePalette = ['1E3A8A', '3F5FE0', '0EA5E9', '10B981', 'F59E0B', '8B5CF6', 'EF4444'];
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

        $reasonColors = ['DC2626', 'F97316', 'F59E0B', '3F5FE0', '8B5CF6', '64748B'];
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
            ['label' => 'General (GCI)', 'value' => (int) ($aiecMix['General (GCI)'] ?? 0), 'color' => '3F5FE0'],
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

        foreach ($chartFallbacks as $fileName => [$fallbackW, $fallbackH]) {
            $mediaSizes[$fileName] = $this->imageDimensions($mediaFiles[$fileName], $fallbackW, $fallbackH);
        }

        // Optional PptTheme background / .pptx template image
        $bgEntry = null;
        [$bgBytes, $bgExt] = $this->resolveBackgroundMedia($theme);
        if ($bgBytes !== null && $bgExt !== null) {
            $bgEntry = "template_bg.{$bgExt}";
            $mediaFiles[$bgEntry] = $bgBytes;
            $mediaSizes[$bgEntry] = $this->imageDimensions($bgBytes, 1280, 720);
        }

        // Optional company logo from active theme
        $logoEntry = null;
        $logoSize = [250, 100];
        [$logoBytes, $logoExt, $logoW, $logoH] = $this->resolveLogoMedia($theme);
        if ($logoBytes !== null && $logoExt !== null) {
            $logoEntry = "logo.{$logoExt}";
            $mediaFiles[$logoEntry] = $logoBytes;
            $logoSize = [$logoW, $logoH];
            $mediaSizes[$logoEntry] = $logoSize;
        }

        $titlePrefix = (string) ($period['title_prefix'] ?? 'Monthly');
        $periodLabel = (string) ($period['label'] ?? now()->format('F Y'));
        $scopeLabel = (string) ($period['scope_label'] ?? 'Semua Station');
        $deckTitle = "CBM {$titlePrefix} Executive Report";

        $slides = [];

        // Slide 1: Cover
        $coverMedia = [];
        $coverBgRel = $bgEntry !== null ? $this->registerMediaRel($coverMedia, $bgEntry) : null;
        $coverLogoRel = $logoEntry !== null ? $this->registerMediaRel($coverMedia, $logoEntry) : null;
        $slides[] = [
            'xml' => $this->slideCover($data, $palette, $deckTitle, $coverBgRel, $coverLogoRel, $logoSize),
            'media' => $coverMedia,
        ];

        // Slide 2: Executive Summary
        $s2Media = [];
        $s2LogoRel = $logoEntry !== null ? $this->registerMediaRel($s2Media, $logoEntry) : null;
        $slides[] = [
            'xml' => $this->slideExecutiveSummary($data, $narrative, $palette, $deckTitle, 2, 10, $s2LogoRel, $logoSize),
            'media' => $s2Media,
        ];

        // Slide 3: Trend
        $s3Media = [];
        $s3TrendRel = $this->registerMediaRel($s3Media, 'chart_trend.png');
        $s3LogoRel = $logoEntry !== null ? $this->registerMediaRel($s3Media, $logoEntry) : null;
        $slides[] = [
            'xml' => $this->slideTrend($data, $narrative, $palette, $deckTitle, 3, 10, $s3TrendRel, $mediaSizes['chart_trend.png'], $s3LogoRel, $logoSize),
            'media' => $s3Media,
        ];

        // Slide 4: Divisions
        $s4Media = [];
        $s4DivRel = $this->registerMediaRel($s4Media, 'chart_divisions.png');
        $s4DonutRel = $this->registerMediaRel($s4Media, 'chart_workload.png');
        $s4LogoRel = $logoEntry !== null ? $this->registerMediaRel($s4Media, $logoEntry) : null;
        $slides[] = [
            'xml' => $this->slideDivisions($data, $narrative, $palette, $deckTitle, 4, 10, $s4DivRel, $mediaSizes['chart_divisions.png'], $s4DonutRel, $mediaSizes['chart_workload.png'], $s4LogoRel, $logoSize),
            'media' => $s4Media,
        ];

        // Slide 5: Stations
        $s5Media = [];
        $s5StaRel = $this->registerMediaRel($s5Media, 'chart_stations.png');
        $s5LogoRel = $logoEntry !== null ? $this->registerMediaRel($s5Media, $logoEntry) : null;
        $slides[] = [
            'xml' => $this->slideStations($data, $narrative, $palette, $deckTitle, 5, 10, $s5StaRel, $mediaSizes['chart_stations.png'], $s5LogoRel, $logoSize),
            'media' => $s5Media,
        ];

        // Slide 6: Backlog & Overdue
        $s6Media = [];
        $s6AgingRel = $this->registerMediaRel($s6Media, 'chart_aging.png');
        $s6ReasonsRel = $this->registerMediaRel($s6Media, 'chart_reasons.png');
        $s6LogoRel = $logoEntry !== null ? $this->registerMediaRel($s6Media, $logoEntry) : null;
        $slides[] = [
            'xml' => $this->slideBacklog($data, $narrative, $palette, $deckTitle, 6, 10, $s6AgingRel, $mediaSizes['chart_aging.png'], $s6ReasonsRel, $mediaSizes['chart_reasons.png'], $s6LogoRel, $logoSize),
            'media' => $s6Media,
        ];

        // Slide 7: Support Highlights
        $s7Media = [];
        $s7AiecRel = $this->registerMediaRel($s7Media, 'chart_aiec.png');
        $s7LogoRel = $logoEntry !== null ? $this->registerMediaRel($s7Media, $logoEntry) : null;
        $slides[] = [
            'xml' => $this->slideSupport($data, $narrative, $palette, $deckTitle, 7, 10, $s7AiecRel, $mediaSizes['chart_aiec.png'], $s7LogoRel, $logoSize),
            'media' => $s7Media,
        ];

        // Slide 8: Compliance, Attendance & Quality Analytics
        $s8CqMedia = [];
        $s8CqLogoRel = $logoEntry !== null ? $this->registerMediaRel($s8CqMedia, $logoEntry) : null;
        $slides[] = [
            'xml' => $this->slideComplianceQuality($data, $palette, $deckTitle, 8, 10, $s8CqLogoRel, $logoSize),
            'media' => $s8CqMedia,
        ];

        // Slide 9: Action Plan
        $s9Media = [];
        $s9LogoRel = $logoEntry !== null ? $this->registerMediaRel($s9Media, $logoEntry) : null;
        $slides[] = [
            'xml' => $this->slideActionPlan($data, $narrative, $palette, $deckTitle, 9, 10, $s9LogoRel, $logoSize),
            'media' => $s9Media,
        ];

        // Slide 10: Closing
        $closeMedia = [];
        $closeBgRel = $bgEntry !== null ? $this->registerMediaRel($closeMedia, $bgEntry) : null;
        $closeLogoRel = $logoEntry !== null ? $this->registerMediaRel($closeMedia, $logoEntry) : null;
        $slides[] = [
            'xml' => $this->slideClosing($data, $palette, $deckTitle, $periodLabel, $scopeLabel, $closeBgRel, $closeLogoRel, $logoSize),
            'media' => $closeMedia,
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
        $hasJpg = false;
        foreach (array_keys($mediaFiles) as $name) {
            if (str_ends_with(strtolower($name), '.jpg')) {
                $hasJpg = true;
                break;
            }
        }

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
     * Resolve background image from direct upload or widescreen media inside an uploaded .pptx template.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveBackgroundMedia(?PptTheme $theme): array
    {
        if (! $theme) {
            return [null, null];
        }

        $imgPath = $theme->backgroundAbsolutePath();
        if ($imgPath !== null) {
            $ext = strtolower(pathinfo($imgPath, PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
                $bytes = @file_get_contents($imgPath);
                if (is_string($bytes) && $bytes !== '') {
                    return [$bytes, $ext === 'jpeg' ? 'jpg' : $ext];
                }
            }
        }

        $tplPath = $theme->templateAbsolutePath();
        if ($tplPath !== null) {
            $tplZip = new ZipArchive;
            if ($tplZip->open($tplPath) === true) {
                $bestWidescreen = null;
                $bestWidescreenArea = -1;
                $largestFallback = null;
                $largestBytes = -1;

                for ($i = 0; $i < $tplZip->numFiles; $i++) {
                    $entry = $tplZip->getNameIndex($i);
                    if (! is_string($entry) || ! str_starts_with($entry, 'ppt/media/')) {
                        continue;
                    }
                    $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                    if (! in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
                        continue;
                    }
                    $bytes = $tplZip->getFromIndex($i);
                    if (! is_string($bytes) || $bytes === '') {
                        continue;
                    }

                    $normExt = $ext === 'jpeg' ? 'jpg' : $ext;
                    $size = @getimagesizefromstring($bytes);
                    if (is_array($size) && $size[0] >= 800 && $size[1] > 0) {
                        $ratio = $size[0] / $size[1];
                        $area = $size[0] * $size[1];
                        if ($ratio >= 1.3 && $area > $bestWidescreenArea) {
                            $bestWidescreenArea = $area;
                            $bestWidescreen = [$bytes, $normExt];
                        }
                    }

                    if (strlen($bytes) > $largestBytes) {
                        $largestBytes = strlen($bytes);
                        $largestFallback = [$bytes, $normExt];
                    }
                }
                $tplZip->close();

                if ($bestWidescreen !== null) {
                    return $bestWidescreen;
                }
                if ($largestFallback !== null) {
                    return $largestFallback;
                }
            }
        }

        return [null, null];
    }

    /**
     * Resolve optional corporate logo bytes, normalized extension, and pixel dimensions.
     *
     * @return array{0: ?string, 1: ?string, 2: int, 3: int}
     */
    private function resolveLogoMedia(?PptTheme $theme): array
    {
        if (! $theme) {
            return [null, null, 250, 100];
        }

        $logoPath = $theme->logoAbsolutePath();
        if ($logoPath === null) {
            return [null, null, 250, 100];
        }

        $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
        if (! in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
            return [null, null, 250, 100];
        }

        $bytes = @file_get_contents($logoPath);
        if (! is_string($bytes) || $bytes === '') {
            return [null, null, 250, 100];
        }

        [$w, $h] = $this->imageDimensions($bytes, 250, 100);

        return [$bytes, $ext === 'jpeg' ? 'jpg' : $ext, $w, $h];
    }

    /**
     * Register a media file in a slide's relationship map and return its rId.
     *
     * @param  array<string, string>  $mediaMap
     */
    private function registerMediaRel(array &$mediaMap, string $fileName): string
    {
        $rId = 'rId'.(count($mediaMap) + 2);
        $mediaMap[$rId] = $fileName;

        return $rId;
    }

    /**
     * Read pixel dimensions from raw image bytes with safe fallback.
     *
     * @return array{0: int, 1: int}
     */
    private function imageDimensions(string $bytes, int $fallbackW, int $fallbackH): array
    {
        $size = @getimagesizefromstring($bytes);
        if (is_array($size) && $size[0] > 0 && $size[1] > 0) {
            return [(int) $size[0], (int) $size[1]];
        }

        return [$fallbackW, $fallbackH];
    }

    /**
     * Compute aspect-ratio-locked placement box inside a bounding rectangle to guarantee zero distortion.
     *
     * @return array{x: int, y: int, w: int, h: int}
     */
    private function fitImageBox(int $boxX, int $boxY, int $boxW, int $boxH, int $imgW, int $imgH, string $hAlign = 'ctr'): array
    {
        $safeW = max(1, $imgW);
        $safeH = max(1, $imgH);
        $imgRatio = $safeW / $safeH;
        $boxRatio = $boxW / max(1, $boxH);

        if ($imgRatio > $boxRatio) {
            $w = $boxW;
            $h = (int) round($boxW / $imgRatio);
            $x = $boxX;
            $y = $boxY + intdiv($boxH - $h, 2);
        } else {
            $h = $boxH;
            $w = (int) round($boxH * $imgRatio);
            $y = $boxY;
            $x = match ($hAlign) {
                'l' => $boxX,
                'r' => $boxX + ($boxW - $w),
                default => $boxX + intdiv($boxW - $w, 2),
            };
        }

        return ['x' => $x, 'y' => $y, 'w' => $w, 'h' => $h];
    }

    /**
     * Safely truncate long text to avoid overflowing bounded slide cards or table cells.
     */
    private function truncateText(string $text, int $maxChars): string
    {
        $clean = trim($text);
        if (mb_strlen($clean) <= $maxChars) {
            return $clean;
        }

        return rtrim(mb_substr($clean, 0, max(1, $maxChars - 3))).'...';
    }

    /**
     * Slide 1: Cover Slide with optional PptTheme template background and CBM brand dark surfaces.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $p
     * @param  array{0: int, 1: int}  $logoSize
     */
    private function slideCover(array $data, array $p, string $deckTitle, ?string $bgRelId, ?string $logoRelId, array $logoSize): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $h = $data['headline'] ?? [];
        $shapes = [];

        if ($bgRelId !== null) {
            $shapes[] = $this->picXml($id, 'CoverTemplateBg', $bgRelId, 0, 0, self::SLIDE_W, self::SLIDE_H);
            $shapes[] = $this->scrimRect($id, 'CoverScrim', 0, 0, self::SLIDE_W, self::SLIDE_H, '17161B', 82000);
        }

        // Left lime accent rail
        $shapes[] = $this->rectShape($id, 'AccentRail', 0, 0, 120000, self::SLIDE_H, $p['lime']);

        // Right KPI panel on CBM charcoal surface
        $panelX = 8240000;
        $panelW = 3952000;
        if ($bgRelId !== null) {
            $shapes[] = $this->scrimRect($id, 'HeroPanel', $panelX, 0, $panelW, self::SLIDE_H, $p['darkSurface'], 90000);
        } else {
            $shapes[] = $this->rectShape($id, 'HeroPanel', $panelX, 0, $panelW, self::SLIDE_H, $p['darkSurface']);
        }
        $shapes[] = $this->rectShape($id, 'HeroLine', $panelX, 0, 28000, self::SLIDE_H, $p['accent']);

        if ($logoRelId !== null) {
            $lb = $this->fitImageBox(640000, 560000, 2400000, 520000, $logoSize[0], $logoSize[1], 'l');
            $shapes[] = $this->picXml($id, 'CompanyLogo', $logoRelId, $lb['x'], $lb['y'], $lb['w'], $lb['h']);
        }

        $shapes[] = $this->textBox($id, 'Eyebrow', 640000, 1440000, 7200000, 340000, 'BATAM AERO TECHNIC  |  CLUSTER CABIN MAINTENANCE', 1050, $p['lime'], true, 'l', true);
        $shapes[] = $this->textBox($id, 'CoverTitle', 640000, 1860000, 7200000, 1720000, $deckTitle, 3800, 'FFFFFF', true, 'l', true);
        $shapes[] = $this->textBox($id, 'CoverPeriod', 640000, 3680000, 7100000, 460000, 'Periode: '.($period['label'] ?? '-'), 1800, 'E2E8F0', true, 'l', true);
        $shapes[] = $this->textBox($id, 'CoverScope', 640000, 4200000, 7100000, 380000, 'Scope: '.($period['scope_label'] ?? 'Semua Station').'   •   Dibuat: '.($period['generated_at'] ?? '-'), 1150, $p['darkMuted'], false);

        $badgeText = 'Executive Briefing  •  Charts & Action Plan';
        $shapes[] = $this->roundRectShape($id, 'ModeBadge', 640000, 5020000, 4460000, 460000, $p['darkSurface'], $p['darkBorder']);
        $shapes[] = $this->textBox($id, 'ModeBadgeTxt', 780000, 5110000, 4180000, 280000, $badgeText, 1080, $p['lime'], true, 'ctr', true);

        $previewKpis = [
            ['TOTAL OUTPUT', number_format((int) ($h['total_work'] ?? 0)), 'WO + DMI + NSRDI CBM'],
            ['CLOSURE RATE', ((float) ($h['closure_rate'] ?? 0)).'%', 'vs '.((float) ($h['prev_closure_rate'] ?? 0)).'% periode lalu'],
            ['AIEC CLEANING', number_format((int) ($h['aiec_total'] ?? 0)), 'Layanan pesawat tercatat'],
            ['NSRDI OVERDUE', number_format((int) ($h['overdue_open'] ?? 0)), number_format((int) ($h['overdue_past_due'] ?? 0)).' melewati due date'],
        ];
        foreach ($previewKpis as $idx => [$lbl, $val, $sub]) {
            $y = 1040000 + $idx * 1240000;
            $shapes[] = $this->roundRectShape($id, "CoverKpi{$idx}", 8640000, $y, 3152000, 1040000, '17161B', $p['darkBorder']);
            $shapes[] = $this->rectShape($id, "CoverKpiAcc{$idx}", 8640000, $y + 180000, 48000, 680000, $idx === 0 ? $p['lime'] : $p['blueLight']);
            $shapes[] = $this->textBox($id, "CoverKpiL{$idx}", 8860000, $y + 130000, 2760000, 220000, $lbl, 920, $p['darkMuted'], true, 'l', true);
            $shapes[] = $this->textBox($id, "CoverKpiV{$idx}", 8860000, $y + 340000, 2760000, 400000, $val, 2400, 'FFFFFF', true, 'l', true);
            $shapes[] = $this->textBox($id, "CoverKpiS{$idx}", 8860000, $y + 740000, 2760000, 210000, $sub, 920, $p['lime'], false);
        }

        return $this->wrapSlideXml($p['navy'], implode('', $shapes));
    }

    /**
     * Slide 2: Executive Summary & Key Takeaways.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $narrative
     * @param  array<string, string>  $p
     * @param  array{0: int, 1: int}  $logoSize
     */
    private function slideExecutiveSummary(array $data, array $narrative, array $p, string $deckTitle, int $num, int $total, ?string $logoRelId, array $logoSize): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $h = $data['headline'] ?? [];
        $shapes = $this->chrome($id, $p, '01  |  EXECUTIVE SUMMARY', 'Ringkasan Performa & Poin Kunci Manajemen', 'Periode '.($period['label'] ?? '-').' • Dibandingkan '.($period['previous_label'] ?? '-'), $deckTitle, $period['scope_label'] ?? 'Semua Station', $num, $total, $logoRelId, $logoSize);

        $dWork = (float) ($h['delta_work_pct'] ?? 0.0);
        $dRate = (float) ($h['delta_rate_pts'] ?? 0.0);
        $workTrend = ($dWork >= 0 ? '▲ +' : '▼ ').$dWork.'% vs periode lalu';
        $rateTrend = ($dRate >= 0 ? '▲ +' : '▼ ').$dRate.' pts vs periode lalu';

        $cards = [
            ['TOTAL OUTPUT', number_format((int) ($h['total_work'] ?? 0)), $workTrend, $p['blue'], $dWork >= 0 ? $p['hitFg'] : $p['missFg']],
            ['CLOSURE RATE', ((float) ($h['closure_rate'] ?? 0)).'%', $rateTrend, $p['green'], $dRate >= 0 ? $p['hitFg'] : $p['missFg']],
            ['OPEN BACKLOG', number_format((int) ($h['total_open'] ?? 0)), number_format((int) ($h['total_closed'] ?? 0)).' telah Closed', $p['orange'], $p['muted']],
            ['NSRDI OVERDUE', number_format((int) ($h['overdue_open'] ?? 0)), number_format((int) ($h['overdue_past_due'] ?? 0)).' past due • '.number_format((int) ($h['overdue_closed_period'] ?? 0)).' closed', $p['accent'], $p['missFg']],
        ];

        $cardW = 2628000;
        foreach ($cards as $i => [$lbl, $val, $sub, $topColor, $subColor]) {
            $x = self::MARGIN_X + $i * ($cardW + self::GUTTER);
            $shapes[] = $this->roundRectShape($id, "KpiCard{$i}", $x, self::CONTENT_TOP, $cardW, 1360000, $p['cardBg'], $p['border'], true);
            $shapes[] = $this->rectShape($id, "KpiBar{$i}", $x + 180000, self::CONTENT_TOP, $cardW - 360000, 56000, $topColor);
            $shapes[] = $this->textBox($id, "KpiLbl{$i}", $x + self::CARD_PAD_X, self::CONTENT_TOP + 150000, $cardW - 2 * self::CARD_PAD_X, 240000, $lbl, 980, $p['muted'], true, 'l', true);
            $shapes[] = $this->textBox($id, "KpiVal{$i}", $x + self::CARD_PAD_X, self::CONTENT_TOP + 420000, $cardW - 2 * self::CARD_PAD_X, 500000, $val, 2700, $p['text'], true, 'l', true);
            $shapes[] = $this->textBox($id, "KpiSub{$i}", $x + self::CARD_PAD_X, self::CONTENT_TOP + 960000, $cardW - 2 * self::CARD_PAD_X, 250000, $this->truncateText($sub, 42), 960, $subColor, true);
        }

        // Bottom Left: Executive Summary & Wins
        $colW = 5496000;
        $botY = 2880000;
        $botH = 3320000;
        $shapes[] = $this->roundRectShape($id, 'WinsCard', self::MARGIN_X, $botY, $colW, $botH, $p['cardBg'], $p['border'], true);
        $shapes[] = $this->rectShape($id, 'WinsBar', self::MARGIN_X, $botY, 68000, $botH, $p['green']);
        $shapes[] = $this->textBox($id, 'WinsTitle', self::MARGIN_X + 240000, $botY + self::CARD_PAD_Y, $colW - 440000, 320000, 'Ringkasan Eksekutif & Capaian Utama', 1350, $p['text'], true, 'l', true);
        $shapes[] = $this->textBox($id, 'ExecPara', self::MARGIN_X + 240000, $botY + 560000, $colW - 460000, 1080000, $this->truncateText((string) ($narrative['headline_summary'] ?? '-'), 420), 1080, $p['subtext'], false);
        $shapes[] = $this->rectShape($id, 'WinDiv', self::MARGIN_X + 240000, $botY + 1680000, $colW - 480000, 16000, $p['border']);
        $winsBullets = implode("\n", array_map(fn (string $w): string => '✓  '.$this->truncateText($w, 120), array_slice($narrative['wins'] ?? [], 0, 4)));
        $shapes[] = $this->textBox($id, 'WinsBullets', self::MARGIN_X + 240000, $botY + 1800000, $colW - 460000, 1340000, $winsBullets, 1030, $p['hitFg'], false);

        // Bottom Right: Risks & Focus
        $rx = self::MARGIN_X + $colW + self::GUTTER;
        $shapes[] = $this->roundRectShape($id, 'RisksCard', $rx, $botY, $colW, $botH, $p['cardBg'], $p['border'], true);
        $shapes[] = $this->rectShape($id, 'RisksBar', $rx, $botY, 68000, $botH, $p['accent']);
        $shapes[] = $this->textBox($id, 'RisksTitle', $rx + 240000, $botY + self::CARD_PAD_Y, $colW - 440000, 320000, 'Fokus Perhatian & Risiko Utama', 1350, $p['text'], true, 'l', true);
        $risksBullets = implode("\n\n", array_map(fn (string $r): string => '⚠  '.$this->truncateText($r, 130), array_slice($narrative['risks'] ?? [], 0, 3)));
        $shapes[] = $this->textBox($id, 'RisksBullets', $rx + 240000, $botY + 580000, $colW - 460000, 1640000, $risksBullets, 1050, $p['missFg'], false);

        $shapes[] = $this->roundRectShape($id, 'FocusBox', $rx + 240000, $botY + 2300000, $colW - 480000, 820000, 'FEF2F2', 'FECACA');
        $shapes[] = $this->textBox($id, 'FocusLbl', $rx + 360000, $botY + 2410000, $colW - 720000, 200000, 'ARAHAN PRIORITAS', 900, $p['accent'], true, 'l', true);
        $shapes[] = $this->textBox($id, 'FocusTxt', $rx + 360000, $botY + 2620000, $colW - 720000, 420000, $this->truncateText((string) ($narrative['closing_note'] ?? '-'), 180), 960, $p['text'], false);

        return $this->wrapSlideXml($p['canvas'], implode('', $shapes));
    }

    /**
     * Slide 3: Production Trend Analysis.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $narrative
     * @param  array<string, string>  $p
     * @param  array{0: int, 1: int}  $trendSize
     * @param  array{0: int, 1: int}  $logoSize
     */
    private function slideTrend(array $data, array $narrative, array $p, string $deckTitle, int $num, int $total, string $trendRelId, array $trendSize, ?string $logoRelId, array $logoSize): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $trend = $data['trend'] ?? [];
        $h = $data['headline'] ?? [];
        $shapes = $this->chrome($id, $p, '02  |  PRODUCTION TREND', 'Tren Produksi & Stabilitas Penyelesaian', 'Kombinasi volume Total vs Closed & Closure Rate (%) • '.($trend['bucket_label'] ?? '-'), $deckTitle, $period['scope_label'] ?? 'Semua Station', $num, $total, $logoRelId, $logoSize);

        $lw = 7352000;
        $shapes[] = $this->roundRectShape($id, 'TrendCard', self::MARGIN_X, self::CONTENT_TOP, $lw, self::CONTENT_H, $p['cardBg'], $p['border'], true);
        $tb = $this->fitImageBox(self::MARGIN_X + 140000, self::CONTENT_TOP + 140000, $lw - 280000, 3740000, $trendSize[0], $trendSize[1]);
        $shapes[] = $this->picXml($id, 'TrendChart', $trendRelId, $tb['x'], $tb['y'], $tb['w'], $tb['h']);

        $totals = $trend['total'] ?? [];
        $labels = $trend['labels'] ?? [];
        $maxVal = $totals !== [] ? max($totals) : 0;
        $maxIdx = $maxVal > 0 ? array_search($maxVal, $totals, true) : false;
        $peakLbl = $maxIdx !== false ? ($labels[$maxIdx] ?? '-') : '-';
        $avgVal = $totals !== [] ? round(array_sum($totals) / count($totals), 1) : 0.0;

        $statGap = 180000;
        $statW = 2197333;
        $statY = self::CONTENT_TOP + 4000000;
        $stats = [
            ['PUNCAK VOLUME', number_format($maxVal)." ({$peakLbl})", $p['text']],
            ['RATA-RATA / BUCKET', number_format($avgVal, 1).' item', $p['blue']],
            ['PERIODE SEBELUMNYA', number_format((int) ($h['prev_total_work'] ?? 0)).' item', $p['subtext']],
        ];
        foreach ($stats as $i => [$lbl, $val, $col]) {
            $sx = self::MARGIN_X + 200000 + $i * ($statW + $statGap);
            $shapes[] = $this->roundRectShape($id, 'TrendStat'.($i + 1), $sx, $statY, $statW, 760000, $p['cardSubBg'], $p['border']);
            $shapes[] = $this->textBox($id, 'TS'.($i + 1).'L', $sx + 140000, $statY + 110000, $statW - 280000, 200000, $lbl, 880, $p['muted'], true, 'l', true);
            $shapes[] = $this->textBox($id, 'TS'.($i + 1).'V', $sx + 140000, $statY + 340000, $statW - 280000, 320000, $this->truncateText($val, 26), 1350, $col, true, 'l', true);
        }

        $rx = self::MARGIN_X + $lw + self::GUTTER;
        $rw = self::USABLE_W - $lw - self::GUTTER;
        $shapes[] = $this->roundRectShape($id, 'TrendInsightCard', $rx, self::CONTENT_TOP, $rw, self::CONTENT_H, $p['cardBg'], $p['border'], true);
        $shapes[] = $this->rectShape($id, 'TrendInBar', $rx + self::CARD_PAD_X, self::CONTENT_TOP, $rw - 2 * self::CARD_PAD_X, 56000, $p['blue']);
        $shapes[] = $this->textBox($id, 'TrendInTitle', $rx + self::CARD_PAD_X, self::CONTENT_TOP + 220000, $rw - 2 * self::CARD_PAD_X, 340000, 'Analisis Tren & Catatan', 1420, $p['text'], true, 'l', true);
        $shapes[] = $this->textBox($id, 'TrendInBody', $rx + self::CARD_PAD_X, self::CONTENT_TOP + 680000, $rw - 2 * self::CARD_PAD_X, 2240000, $this->truncateText((string) ($narrative['trend_insight'] ?? '-'), 520), 1100, $p['subtext'], false);

        $shapes[] = $this->roundRectShape($id, 'TrendTip', $rx + self::CARD_PAD_X, self::CONTENT_TOP + 3140000, $rw - 2 * self::CARD_PAD_X, 1540000, 'EFF6FF', 'BFDBFE');
        $shapes[] = $this->textBox($id, 'TrendTipL', $rx + 360000, self::CONTENT_TOP + 3300000, $rw - 720000, 240000, 'RINGKASAN PEMBANDING', 920, $p['blue'], true, 'l', true);
        $cmpText = sprintf(
            "Periode Saat Ini:\n%s (%s%%)\n\nPeriode Sebelumnya:\n%s (%s%%)",
            number_format((int) ($h['total_work'] ?? 0)).' item',
            (float) ($h['closure_rate'] ?? 0),
            number_format((int) ($h['prev_total_work'] ?? 0)).' item',
            (float) ($h['prev_closure_rate'] ?? 0)
        );
        $shapes[] = $this->textBox($id, 'TrendTipV', $rx + 360000, self::CONTENT_TOP + 3600000, $rw - 720000, 960000, $cmpText, 1020, $p['text'], false);

        return $this->wrapSlideXml($p['canvas'], implode('', $shapes));
    }

    /**
     * Slide 4: Cross-Division Performance.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $narrative
     * @param  array<string, string>  $p
     * @param  array{0: int, 1: int}  $divSize
     * @param  array{0: int, 1: int}  $donutSize
     * @param  array{0: int, 1: int}  $logoSize
     */
    private function slideDivisions(array $data, array $narrative, array $p, string $deckTitle, int $num, int $total, string $divRelId, array $divSize, string $donutRelId, array $donutSize, ?string $logoRelId, array $logoSize): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $shapes = $this->chrome($id, $p, '03  |  DIVISION PERFORMANCE', 'Performa Lintas Divisi (CBM, AIEC, Painting & LGT)', 'Perbandingan closure rate aktual terhadap target minimal masing-masing divisi', $deckTitle, $period['scope_label'] ?? 'Semua Station', $num, $total, $logoRelId, $logoSize);

        $lw = 6552000;
        $shapes[] = $this->roundRectShape($id, 'DivCard', self::MARGIN_X, self::CONTENT_TOP, $lw, self::CONTENT_H, $p['cardBg'], $p['border'], true);
        $db = $this->fitImageBox(self::MARGIN_X + 140000, self::CONTENT_TOP + 180000, $lw - 280000, 3580000, $divSize[0], $divSize[1]);
        $shapes[] = $this->picXml($id, 'DivChart', $divRelId, $db['x'], $db['y'], $db['w'], $db['h']);
        $shapes[] = $this->roundRectShape($id, 'DivLegendBox', self::MARGIN_X + 200000, self::CONTENT_TOP + 3940000, $lw - 400000, 720000, $p['cardSubBg'], $p['border']);
        $shapes[] = $this->textBox($id, 'DivLegend', self::MARGIN_X + 280000, self::CONTENT_TOP + 4120000, $lw - 560000, 380000, '● Hijau (HIT): Mencapai target    ● Kuning (WARN): Gap ≤10 pts    ● Merah (MISS): Gap >10 pts    ● Abu (IDLE): Belum ada data', 960, $p['muted'], false, 'ctr');

        $rx = self::MARGIN_X + $lw + self::GUTTER;
        $rw = self::USABLE_W - $lw - self::GUTTER;

        $donutCardH = 2740000;
        $shapes[] = $this->roundRectShape($id, 'WorkDonutCard', $rx, self::CONTENT_TOP, $rw, $donutCardH, $p['cardBg'], $p['border'], true);
        $wb = $this->fitImageBox($rx + 140000, self::CONTENT_TOP + 140000, $rw - 280000, $donutCardH - 280000, $donutSize[0], $donutSize[1]);
        $shapes[] = $this->picXml($id, 'WorkDonut', $donutRelId, $wb['x'], $wb['y'], $wb['w'], $wb['h']);

        $inY = 4260000;
        $inH = 1940000;
        $shapes[] = $this->roundRectShape($id, 'DivInCard', $rx, $inY, $rw, $inH, $p['cardBg'], $p['border'], true);
        $shapes[] = $this->rectShape($id, 'DivInBar', $rx, $inY, 68000, $inH, $p['accent']);
        $shapes[] = $this->textBox($id, 'DivInTitle', $rx + self::CARD_PAD_X, $inY + self::CARD_PAD_Y, $rw - 400000, 280000, 'Insight Lintas Divisi', 1320, $p['text'], true, 'l', true);
        $shapes[] = $this->textBox($id, 'DivInBody', $rx + self::CARD_PAD_X, $inY + 510000, $rw - 420000, 1260000, $this->truncateText((string) ($narrative['division_insight'] ?? '-'), 380), 1040, $p['subtext'], false);

        return $this->wrapSlideXml($p['canvas'], implode('', $shapes));
    }

    /**
     * Slide 5: Station Performance (Top & Attention).
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $narrative
     * @param  array<string, string>  $p
     * @param  array{0: int, 1: int}  $staSize
     * @param  array{0: int, 1: int}  $logoSize
     */
    private function slideStations(array $data, array $narrative, array $p, string $deckTitle, int $num, int $total, string $staRelId, array $staSize, ?string $logoRelId, array $logoSize): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $top = array_slice($data['top_performers'] ?? [], 0, 5);
        $att = array_slice($data['attention_stations'] ?? [], 0, 5);
        $shapes = $this->chrome($id, $p, '04  |  STATION PERFORMANCE', 'Distribusi Output & Performa Station', 'Ranking 8 station dengan volume WO + DMI + NSRDI CBM terbesar', $deckTitle, $period['scope_label'] ?? 'Semua Station', $num, $total, $logoRelId, $logoSize);

        $lw = 6952000;
        $shapes[] = $this->roundRectShape($id, 'StaCard', self::MARGIN_X, self::CONTENT_TOP, $lw, self::CONTENT_H, $p['cardBg'], $p['border'], true);
        $sb = $this->fitImageBox(self::MARGIN_X + 140000, self::CONTENT_TOP + 180000, $lw - 280000, 3680000, $staSize[0], $staSize[1]);
        $shapes[] = $this->picXml($id, 'StaChart', $staRelId, $sb['x'], $sb['y'], $sb['w'], $sb['h']);
        $shapes[] = $this->roundRectShape($id, 'StaNoteBox', self::MARGIN_X + 200000, self::CONTENT_TOP + 3980000, $lw - 400000, 720000, $p['cardSubBg'], $p['border']);
        $shapes[] = $this->textBox($id, 'StaNote', self::MARGIN_X + 320000, self::CONTENT_TOP + 4120000, $lw - 640000, 480000, $this->truncateText((string) ($narrative['station_insight'] ?? '-'), 240), 1000, $p['subtext'], false);

        $rx = self::MARGIN_X + $lw + self::GUTTER;
        $rw = self::USABLE_W - $lw - self::GUTTER;
        $cardH = 2340000;

        // Top Performers Card
        $shapes[] = $this->roundRectShape($id, 'TopStaCard', $rx, self::CONTENT_TOP, $rw, $cardH, $p['cardBg'], $p['border'], true);
        $shapes[] = $this->rectShape($id, 'TopStaBar', $rx, self::CONTENT_TOP, 68000, $cardH, $p['green']);
        $shapes[] = $this->textBox($id, 'TopStaTitle', $rx + self::CARD_PAD_X, self::CONTENT_TOP + self::CARD_PAD_Y, $rw - 400000, 280000, '★  Top Performing Stations', 1300, $p['hitFg'], true, 'l', true);
        $topLines = $top !== []
            ? implode("\n\n", array_map(static fn (array $r): string => sprintf('%s   —   %s%%  (%s/%s closed)', $r['station'], $r['rate'], number_format((int) $r['closed']), number_format((int) $r['total'])), $top))
            : 'Belum ada station dengan volume minimum 3 item.';
        $shapes[] = $this->textBox($id, 'TopStaList', $rx + self::CARD_PAD_X, self::CONTENT_TOP + 540000, $rw - 400000, 1620000, $topLines, 1080, $p['text'], true);

        // Attention Stations Card
        $attY = 3860000;
        $shapes[] = $this->roundRectShape($id, 'AttStaCard', $rx, $attY, $rw, $cardH, $p['cardBg'], $p['border'], true);
        $shapes[] = $this->rectShape($id, 'AttStaBar', $rx, $attY, 68000, $cardH, $p['accent']);
        $shapes[] = $this->textBox($id, 'AttStaTitle', $rx + self::CARD_PAD_X, $attY + self::CARD_PAD_Y, $rw - 400000, 280000, '⚠  Stations Requiring Support', 1300, $p['missFg'], true, 'l', true);
        $attLines = $att !== []
            ? implode("\n\n", array_map(static fn (array $r): string => sprintf('%s   —   %s open  (rate %s%%)', $r['station'], number_format((int) $r['open']), $r['rate']), $att))
            : 'Tidak ada station dengan backlog Open menonjol.';
        $shapes[] = $this->textBox($id, 'AttStaList', $rx + self::CARD_PAD_X, $attY + 540000, $rw - 400000, 1620000, $attLines, 1080, $p['text'], true);

        return $this->wrapSlideXml($p['canvas'], implode('', $shapes));
    }

    /**
     * Slide 6: Backlog Aging, Hold Reasons & NSRDI Overdue (aspect-locked charts fix distortion).
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $narrative
     * @param  array<string, string>  $p
     * @param  array{0: int, 1: int}  $agingSize
     * @param  array{0: int, 1: int}  $reasonsSize
     * @param  array{0: int, 1: int}  $logoSize
     */
    private function slideBacklog(array $data, array $narrative, array $p, string $deckTitle, int $num, int $total, string $agingRelId, array $agingSize, string $reasonsRelId, array $reasonsSize, ?string $logoRelId, array $logoSize): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $overdue = $data['backlog']['nsrdi_overdue'] ?? [];
        $shapes = $this->chrome($id, $p, '05  |  BACKLOG & NSRDI OVERDUE', 'Usia Backlog, Akar Kendala & NSRDI Overdue', 'Pemetaan item Open berdasarkan aging, kode hold reason, dan status overdue', $deckTitle, $period['scope_label'] ?? 'Semua Station', $num, $total, $logoRelId, $logoSize);

        $lw = 5792000;
        $chartCardH = 2340000;

        $shapes[] = $this->roundRectShape($id, 'AgingCard', self::MARGIN_X, self::CONTENT_TOP, $lw, $chartCardH, $p['cardBg'], $p['border'], true);
        $ab = $this->fitImageBox(self::MARGIN_X + 140000, self::CONTENT_TOP + 80000, $lw - 280000, $chartCardH - 160000, $agingSize[0], $agingSize[1]);
        $shapes[] = $this->picXml($id, 'AgingChart', $agingRelId, $ab['x'], $ab['y'], $ab['w'], $ab['h']);

        $reasonsY = 3860000;
        $shapes[] = $this->roundRectShape($id, 'ReasonsCard', self::MARGIN_X, $reasonsY, $lw, $chartCardH, $p['cardBg'], $p['border'], true);
        $rb = $this->fitImageBox(self::MARGIN_X + 140000, $reasonsY + 80000, $lw - 280000, $chartCardH - 160000, $reasonsSize[0], $reasonsSize[1]);
        $shapes[] = $this->picXml($id, 'ReasonsChart', $reasonsRelId, $rb['x'], $rb['y'], $rb['w'], $rb['h']);

        $rx = self::MARGIN_X + $lw + self::GUTTER;
        $rw = self::USABLE_W - $lw - self::GUTTER;

        $miniGap = 190000;
        $miniW = 1606666;
        $minis = [
            ['OVERDUE OPEN', number_format((int) ($overdue['open'] ?? 0)), $p['orange']],
            ['PAST DUE', number_format((int) ($overdue['past_due'] ?? 0)), $p['accent']],
            ['CLOSED PERIODE', number_format((int) ($overdue['closed_in_period'] ?? 0)), $p['green']],
        ];
        foreach ($minis as $i => [$lbl, $val, $col]) {
            $mx = $rx + $i * ($miniW + $miniGap);
            $shapes[] = $this->roundRectShape($id, "OvdMini{$i}", $mx, self::CONTENT_TOP, $miniW, 1360000, $p['cardBg'], $p['border'], true);
            $shapes[] = $this->rectShape($id, "OvdMiniB{$i}", $mx + 140000, self::CONTENT_TOP, $miniW - 280000, 56000, $col);
            $shapes[] = $this->textBox($id, "OvdMiniL{$i}", $mx + 100000, self::CONTENT_TOP + 180000, $miniW - 200000, 240000, $lbl, 860, $p['muted'], true, 'ctr', true);
            $shapes[] = $this->textBox($id, "OvdMiniV{$i}", $mx + 100000, self::CONTENT_TOP + 520000, $miniW - 200000, 500000, $val, 2400, $col, true, 'ctr', true);
        }

        $inY = 2880000;
        $inH = 3320000;
        $shapes[] = $this->roundRectShape($id, 'BacklogInCard', $rx, $inY, $rw, $inH, $p['cardBg'], $p['border'], true);
        $shapes[] = $this->rectShape($id, 'BacklogInBar', $rx, $inY, 68000, $inH, $p['navy']);
        $shapes[] = $this->textBox($id, 'BacklogInTitle', $rx + self::CARD_PAD_X, $inY + 200000, $rw - 420000, 320000, 'Analisis Backlog & NSRDI Overdue', 1400, $p['text'], true, 'l', true);
        $shapes[] = $this->textBox($id, 'BacklogInBody', $rx + self::CARD_PAD_X, $inY + 640000, $rw - 440000, 1660000, $this->truncateText((string) ($narrative['backlog_insight'] ?? '-'), 460), 1100, $p['subtext'], false);
        $shapes[] = $this->roundRectShape($id, 'SyncHint', $rx + self::CARD_PAD_X, $inY + 2380000, $rw - 2 * self::CARD_PAD_X, 740000, 'F0FDF4', 'BBF7D0');
        $shapes[] = $this->textBox($id, 'SyncHintTxt', $rx + 340000, $inY + 2500000, $rw - 680000, 500000, '✓  Matching otomatis aktif: NSRDI Overdue yang berstatus Closed di Daily Report (NSRDI, CML, WO, DMI) otomatis berubah menjadi Closed.', 960, $p['hitFg'], true);

        return $this->wrapSlideXml($p['canvas'], implode('', $shapes));
    }

    /**
     * Slide 7: AIEC Cleaning, Painting KORHUB 7, Fumigasi & Quality.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $narrative
     * @param  array<string, string>  $p
     * @param  array{0: int, 1: int}  $aiecSize
     * @param  array{0: int, 1: int}  $logoSize
     */
    private function slideSupport(array $data, array $narrative, array $p, string $deckTitle, int $num, int $total, string $aiecRelId, array $aiecSize, ?string $logoRelId, array $logoSize): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $h = $data['headline'] ?? [];
        $s = $data['support_highlights'] ?? [];
        $shapes = $this->chrome($id, $p, '06  |  AIEC, PAINTING & QUALITY', 'AIEC Cleaning, Painting KORHUB 7, Fumigasi & Quality', 'Ringkasan layanan pendukung kabin, inspeksi, dan perawatan khusus pesawat', $deckTitle, $period['scope_label'] ?? 'Semua Station', $num, $total, $logoRelId, $logoSize);

        $lw = 5496000;
        $shapes[] = $this->roundRectShape($id, 'AiecCard', self::MARGIN_X, self::CONTENT_TOP, $lw, self::CONTENT_H, $p['cardBg'], $p['border'], true);
        $cb = $this->fitImageBox(self::MARGIN_X + 140000, self::CONTENT_TOP + 240000, $lw - 280000, 3120000, $aiecSize[0], $aiecSize[1]);
        $shapes[] = $this->picXml($id, 'AiecChart', $aiecRelId, $cb['x'], $cb['y'], $cb['w'], $cb['h']);
        $shapes[] = $this->roundRectShape($id, 'AiecSubBox', self::MARGIN_X + 260000, self::CONTENT_TOP + 3640000, $lw - 520000, 980000, $p['cardSubBg'], $p['border']);
        $shapes[] = $this->textBox($id, 'AiecSub', self::MARGIN_X + 360000, self::CONTENT_TOP + 3820000, $lw - 720000, 620000, sprintf("Total DBI: %s layanan\nTotal CML: %s pencatatan", number_format((int) ($s['dbi_count'] ?? 0)), number_format((int) ($s['cml_count'] ?? 0))), 1160, $p['subtext'], true, 'ctr', true);

        $rx = self::MARGIN_X + $lw + self::GUTTER;
        $rw = 5496000;

        $ictTot = (int) ($s['ict_total'] ?? 0) + (int) ($s['qaa_total'] ?? 0);
        $ictCls = (int) ($s['ict_closed'] ?? 0) + (int) ($s['qaa_closed'] ?? 0);
        $qaaSub = (int) ($s['qaa_total'] ?? 0) > 0
            ? sprintf('%s closed • QAA %s', number_format($ictCls), number_format((int) ($s['qaa_total'] ?? 0)))
            : sprintf('%s temuan closed', number_format($ictCls));

        $fumFleetTotal = (int) ($s['fumigation_fleet_total'] ?? 0);
        $fumVal = $fumFleetTotal > 0
            ? number_format((float) ($s['fumigation_compliance_pct'] ?? 0.0), 1).'%'
            : number_format((int) ($s['fumigation_total'] ?? 0));
        $fumSub = $fumFleetTotal > 0
            ? sprintf('%s overdue • %s due soon', number_format((int) ($s['fumigation_overdue'] ?? 0)), number_format((int) ($s['fumigation_due_soon'] ?? 0)))
            : number_format((int) ($s['fumigation_closed'] ?? 0)).' closed • PPO '.number_format((int) ($s['ppo_total'] ?? 0));

        $tiles = [
            ['PAINTING KORHUB 7', number_format((int) ($h['painting_total'] ?? 0)), sprintf('%s Schedule • %s Unschedule', number_format((int) ($s['painting_schedule'] ?? 0)), number_format((int) ($s['painting_unschedule'] ?? 0))), '7C3AED'],
            ['LONG GROUND TIME (LGT)', number_format((int) ($h['lgt_total'] ?? 0)), 'Target penyelesaian ≥ 97%', $p['blue']],
            ['ICT & QAA FINDINGS', number_format($ictTot), $qaaSub, $p['green']],
            [$fumFleetTotal > 0 ? 'FUMIGASI ARMADA' : 'WO FUMIGASI (CBM)', $fumVal, $fumSub, $p['orange']],
        ];

        $tileW = 2628000;
        $tileH = 1360000;
        foreach ($tiles as $i => [$lbl, $val, $sub, $col]) {
            $tx = $rx + ($i % 2) * ($tileW + self::GUTTER);
            $ty = self::CONTENT_TOP + intdiv($i, 2) * ($tileH + 220000);
            $shapes[] = $this->roundRectShape($id, "SupTile{$i}", $tx, $ty, $tileW, $tileH, $p['cardBg'], $p['border'], true);
            $shapes[] = $this->rectShape($id, "SupTileB{$i}", $tx + 160000, $ty, $tileW - 320000, 56000, $col);
            $shapes[] = $this->textBox($id, "SupTileL{$i}", $tx + 180000, $ty + 170000, $tileW - 360000, 240000, $lbl, 900, $p['muted'], true, 'l', true);
            $shapes[] = $this->textBox($id, "SupTileV{$i}", $tx + 180000, $ty + 460000, $tileW - 360000, 440000, $val, 2600, $col, true, 'l', true);
            $shapes[] = $this->textBox($id, "SupTileS{$i}", $tx + 180000, $ty + 940000, $tileW - 360000, 260000, $this->truncateText($sub, 42), 950, $p['subtext'], false);
        }

        $inY = 4460000;
        $inH = 1740000;
        $shapes[] = $this->roundRectShape($id, 'SupInCard', $rx, $inY, $rw, $inH, $p['cardBg'], $p['border'], true);
        $shapes[] = $this->rectShape($id, 'SupInBar', $rx, $inY, 68000, $inH, $p['blue']);
        $shapes[] = $this->textBox($id, 'SupInTitle', $rx + self::CARD_PAD_X, $inY + 150000, $rw - 400000, 260000, 'Highlight Layanan Pendukung & Kualitas', 1280, $p['text'], true, 'l', true);
        $shapes[] = $this->textBox($id, 'SupInBody', $rx + self::CARD_PAD_X, $inY + 470000, $rw - 420000, 1120000, $this->truncateText((string) ($narrative['support_insight'] ?? '-'), 360), 1030, $p['subtext'], false);

        return $this->wrapSlideXml($p['canvas'], implode('', $shapes));
    }

    /**
     * Slide 8: STA Daily Compliance, Attendance & Quality Analytics.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $p
     * @param  array{0: int, 1: int}  $logoSize
     */
    private function slideComplianceQuality(array $data, array $p, string $deckTitle, int $num, int $total, ?string $logoRelId, array $logoSize): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $cq = $data['compliance_quality'] ?? [];
        $staSum = $cq['sta_compliance']['summary'] ?? [];
        $staRows = array_slice($cq['sta_compliance']['rows'] ?? [], 0, 7);
        $qf = $cq['quality_fumigation'] ?? [];
        $acsc = $qf['acsc_totals'] ?? [];
        $sa = $qf['self_audit'] ?? [];
        $fum = $qf['fumigation']['summary'] ?? [];

        $shapes = $this->chrome(
            $id,
            $p,
            '07  |  COMPLIANCE & QUALITY ANALYTICS',
            'Kepatuhan Harian STA, Presensi & Kualitas Kabin',
            'Daily Report Submission, Daily Attendance vs Roster, Briefing 5R, ACSC, Self Audit & Fumigasi',
            $deckTitle,
            $period['scope_label'] ?? 'Semua Station',
            $num,
            $total,
            $logoRelId,
            $logoSize
        );

        $avgRep = (float) ($staSum['avg_report_pct'] ?? 0.0);
        $avgAtt = (float) ($staSum['avg_att_pct'] ?? 0.0);
        $avg5r = (float) ($staSum['avg_comp_pct'] ?? 0.0);
        $activeSta = (int) ($staSum['total_stations'] ?? 0);
        $attCount = (int) ($staSum['attention_count'] ?? 0);
        $acscScore = isset($acsc['avg_score']) && $acsc['avg_score'] !== null ? number_format((float) $acsc['avg_score'], 1) : '-';
        $acscOpen = (int) ($acsc['open_defects'] ?? 0);
        $saPct = (float) ($sa['closure_pct'] ?? 0.0);
        $fumTotal = (int) ($fum['total'] ?? 0);
        $fumComp = (int) ($fum['compliant'] ?? 0);
        $fumPct = $fumTotal > 0 ? round(($fumComp / $fumTotal) * 100, 1) : 0.0;

        $cardW = 2628000;
        $cardH = 1320000;
        $cards = [
            ['AVG DAILY REPORT', number_format($avgRep, 1).'%', "{$activeSta} active stations", $avgRep >= 85 ? $p['green'] : ($avgRep >= 60 ? $p['orange'] : $p['accent'])],
            ['DAILY ATTENDANCE', number_format($avgAtt, 1).'%', 'Tercatat vs roster kerja', $avgAtt >= 85 ? $p['green'] : ($avgAtt >= 60 ? $p['orange'] : $p['accent'])],
            ['BRIEFING & 5R 3/3', number_format($avg5r, 1).'%', "{$attCount} STA perhatian (<60%)", $avg5r >= 85 ? $p['green'] : ($avg5r >= 60 ? $p['orange'] : $p['accent'])],
            ['QUALITY & FUMIGASI', $acscScore !== '-' ? "ACSC {$acscScore}" : number_format($saPct, 1).'%', "SA {$saPct}% • Fum {$fumPct}% • Def {$acscOpen}", $p['blue']],
        ];

        foreach ($cards as $i => [$lbl, $val, $sub, $col]) {
            $cx = self::MARGIN_X + $i * ($cardW + self::GUTTER);
            $shapes[] = $this->roundRectShape($id, "CqCard{$i}", $cx, self::CONTENT_TOP, $cardW, $cardH, $p['cardBg'], $p['border'], true);
            $shapes[] = $this->rectShape($id, "CqBar{$i}", $cx + 160000, self::CONTENT_TOP, $cardW - 320000, 56000, $col);
            $shapes[] = $this->textBox($id, "CqLbl{$i}", $cx + 170000, self::CONTENT_TOP + 160000, $cardW - 340000, 220000, $lbl, 860, $p['muted'], true, 'l', true);
            $shapes[] = $this->textBox($id, "CqVal{$i}", $cx + 170000, self::CONTENT_TOP + 450000, $cardW - 340000, 420000, $val, 2200, $col, true, 'l', true);
            $shapes[] = $this->textBox($id, "CqSub{$i}", $cx + 170000, self::CONTENT_TOP + 920000, $cardW - 340000, 240000, $this->truncateText($sub, 38), 900, $p['subtext'], false);
        }

        $rows = [];
        foreach ($staRows as $r) {
            $tone = (string) ($r['tone'] ?? 'red');
            $score = isset($r['overall_pct']) ? number_format((float) $r['overall_pct'], 1).'%' : '-';
            $statusCell = match ($tone) {
                'green' => ['text' => 'GOOD', 'bg' => $p['hitBg'], 'fg' => $p['hitFg'], 'bold' => true],
                'yellow' => ['text' => 'WATCH', 'bg' => $p['warnBg'], 'fg' => $p['warnFg'], 'bold' => true],
                default => ['text' => 'ALERT', 'bg' => $p['missBg'], 'fg' => $p['missFg'], 'bold' => true],
            };
            $rows[] = [
                ['text' => (string) ($r['station'] ?? '-'), 'bold' => true],
                $this->truncateText((string) ($r['korhub'] ?? '-'), 18),
                number_format((float) ($r['report_pct'] ?? 0.0), 1).'%',
                isset($r['att_pct']) && $r['att_pct'] !== null ? number_format((float) $r['att_pct'], 1).'%' : '-',
                isset($r['comp_pct']) && $r['comp_pct'] !== null ? number_format((float) $r['comp_pct'], 1).'%' : '-',
                ['text' => $score, 'bold' => true],
                $statusCell,
            ];
        }

        if ($rows === []) {
            $rows[] = ['-', '-', '-', '-', '-', '-', ['text' => 'NO DATA', 'bg' => $p['cardSubBg'], 'fg' => $p['muted'], 'bold' => true]];
        }

        $colW = [1300000, 2100000, 1650000, 1650000, 1650000, 1450000, 1432000];
        $shapes[] = $this->tableXml(
            $id,
            'StaComplianceTable',
            self::MARGIN_X,
            self::CONTENT_TOP + 1560000,
            self::USABLE_W,
            3360000,
            $colW,
            ['STATION', 'KORHUB', 'DAILY REPORT', 'ATTENDANCE', 'BRIEFING 5R', 'OVERALL', 'STATUS'],
            $rows,
            ['l', 'l', 'r', 'r', 'r', 'r', 'ctr'],
            $p
        );

        return $this->wrapSlideXml($p['canvas'], implode('', $shapes));
    }

    /**
     * Slide 9: Executive Action Plan & Priority Matrix.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $narrative
     * @param  array<string, string>  $p
     * @param  array{0: int, 1: int}  $logoSize
     */
    private function slideActionPlan(array $data, array $narrative, array $p, string $deckTitle, int $num, int $total, ?string $logoRelId, array $logoSize): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $actions = array_slice($data['action_plan'] ?? [], 0, 7);
        $shapes = $this->chrome($id, $p, '08  |  ACTION PLAN', 'Matriks Tindak Lanjut & Prioritas Eksekusi', 'Rekomendasi konkret berdasarkan gap performa aktual periode '.($period['label'] ?? '-'), $deckTitle, $period['scope_label'] ?? 'Semua Station', $num, $total, $logoRelId, $logoSize);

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
                ['text' => $this->truncateText((string) ($act['area'] ?? '-'), 36), 'bold' => true],
                $this->truncateText((string) ($act['issue'] ?? '-'), 85),
                $this->truncateText((string) ($act['metric'] ?? '-'), 40),
                $this->truncateText((string) ($act['recommendation'] ?? '-'), 145),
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

        $colW = [1120000, 1950000, 2360000, 1960000, 3842000];
        $shapes[] = $this->tableXml(
            $id,
            'ActionPlanTable',
            self::MARGIN_X,
            self::CONTENT_TOP,
            self::USABLE_W,
            3920000,
            $colW,
            ['PRIORITY', 'AREA / DIVISI', 'ISU AKTUAL', 'METRIK', 'REKOMENDASI TINDAK LANJUT'],
            $rows,
            ['ctr', 'l', 'l', 'ctr', 'l'],
            $p
        );

        $bannerY = 5420000;
        $bannerH = 780000;
        $shapes[] = $this->roundRectShape($id, 'CloseBanner', self::MARGIN_X, $bannerY, self::USABLE_W, $bannerH, $p['navy'], $p['darkBorder']);
        $shapes[] = $this->rectShape($id, 'CloseBannerAcc', self::MARGIN_X, $bannerY, 80000, $bannerH, $p['lime']);
        $shapes[] = $this->textBox($id, 'CloseBannerLbl', self::MARGIN_X + 240000, $bannerY + 100000, self::USABLE_W - 480000, 200000, 'KESIMPULAN & ARAHAN PERIODE BERIKUTNYA', 900, $p['lime'], true, 'l', true);
        $shapes[] = $this->textBox($id, 'CloseBannerTxt', self::MARGIN_X + 240000, $bannerY + 320000, self::USABLE_W - 480000, 360000, $this->truncateText((string) ($narrative['closing_note'] ?? '-'), 220), 1040, 'FFFFFF', false);

        return $this->wrapSlideXml($p['canvas'], implode('', $shapes));
    }

    /**
     * Slide 9: Closing Slide with optional PptTheme template background.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $p
     * @param  array{0: int, 1: int}  $logoSize
     */
    private function slideClosing(array $data, array $p, string $deckTitle, string $periodLabel, string $scopeLabel, ?string $bgRelId, ?string $logoRelId, array $logoSize): string
    {
        $id = 2;
        $period = $data['period'] ?? [];
        $shapes = [];

        if ($bgRelId !== null) {
            $shapes[] = $this->picXml($id, 'ClosingTemplateBg', $bgRelId, 0, 0, self::SLIDE_W, self::SLIDE_H);
            $shapes[] = $this->scrimRect($id, 'ClosingScrim', 0, 0, self::SLIDE_W, self::SLIDE_H, '17161B', 84000);
        }

        $shapes[] = $this->rectShape($id, 'EndRail', 0, 0, 120000, self::SLIDE_H, $p['lime']);

        if ($logoRelId !== null) {
            $lb = $this->fitImageBox(4496000, 1080000, 3200000, 620000, $logoSize[0], $logoSize[1], 'ctr');
            $shapes[] = $this->picXml($id, 'EndLogo', $logoRelId, $lb['x'], $lb['y'], $lb['w'], $lb['h']);
        }

        $shapes[] = $this->textBox($id, 'EndEyebrow', 1200000, 2080000, 9792000, 320000, 'BATAM AERO TECHNIC  •  CLUSTER CABIN MAINTENANCE', 1150, $p['lime'], true, 'ctr', true);
        $shapes[] = $this->textBox($id, 'EndTitle', 1200000, 2500000, 9792000, 940000, 'Terima Kasih', 4400, 'FFFFFF', true, 'ctr', true);
        $shapes[] = $this->textBox($id, 'EndSub', 1200000, 3540000, 9792000, 420000, "{$deckTitle}  •  {$periodLabel}", 1550, 'E2E8F0', false, 'ctr');
        $shapes[] = $this->rectShape($id, 'EndLine', 4600000, 4220000, 2992000, 32000, $p['accent']);

        $meta = sprintf(
            "Scope: %s    |    Laporan Ringkas Manajemen\nDisusun: %s    |    Cluster Cabin Maintenance",
            $scopeLabel,
            (string) ($period['generated_at'] ?? now()->format('d M Y H:i').' WIB')
        );
        $shapes[] = $this->textBox($id, 'EndMeta', 1800000, 4580000, 8592000, 900000, $meta, 1140, $p['darkMuted'], false, 'ctr');

        return $this->wrapSlideXml($p['navy'], implode('', $shapes));
    }

    /**
     * Common executive header + footer chrome with optional top-right corporate logo.
     *
     * @param  array<string, string>  $p
     * @param  array{0: int, 1: int}  $logoSize
     * @return array<int, string>
     */
    private function chrome(int &$id, array $p, string $eyebrow, string $title, string $subtitle, string $deckTitle, string $scope, int $num, int $total, ?string $logoRelId = null, array $logoSize = [250, 100]): array
    {
        $textW = $logoRelId !== null ? self::USABLE_W - 2040000 : self::USABLE_W;
        $elements = [
            $this->rectShape($id, 'HeaderBg', 0, 0, self::SLIDE_W, self::HEADER_H, $p['navy']),
            $this->rectShape($id, 'HeaderAccent', 0, self::HEADER_H - 36000, self::SLIDE_W, 36000, $p['accent']),
            $this->textBox($id, 'SlideEyebrow', self::MARGIN_X, 120000, $textW, 210000, $eyebrow, 880, $p['lime'], true, 'l', true),
            $this->textBox($id, 'SlideTitle', self::MARGIN_X, 320000, $textW, 380000, $this->truncateText($title, 66), 1920, 'FFFFFF', true, 'l', true),
            $this->textBox($id, 'SlideSubtitle', self::MARGIN_X, 710000, $textW, 230000, $this->truncateText($subtitle, 105), 960, 'CBD5E1', false),
        ];

        if ($logoRelId !== null) {
            $lb = $this->fitImageBox(9912000, 200000, 1800000, 620000, $logoSize[0], $logoSize[1], 'r');
            $elements[] = $this->picXml($id, 'HeaderLogo', $logoRelId, $lb['x'], $lb['y'], $lb['w'], $lb['h']);
        }

        $elements[] = $this->rectShape($id, 'FooterBg', 0, self::FOOTER_TOP, self::SLIDE_W, self::FOOTER_H, 'FFFFFF');
        $elements[] = $this->rectShape($id, 'FooterLine', 0, self::FOOTER_TOP, self::SLIDE_W, 16000, $p['border']);
        $elements[] = $this->textBox($id, 'FooterLeft', self::MARGIN_X, self::FOOTER_TOP + 90000, 9000000, 240000, "{$deckTitle}  •  Scope: {$scope}  •  Batam Aero Technic", 850, $p['muted'], false);
        $elements[] = $this->textBox($id, 'FooterRight', 9900000, self::FOOTER_TOP + 90000, 1812000, 240000, "{$num} / {$total}", 880, $p['text'], true, 'r', true);

        return $elements;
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

    private function scrimRect(int &$id, string $name, int $x, int $y, int $w, int $h, string $fillHex, int $alpha): string
    {
        $sid = $id++;

        return '<p:sp><p:nvSpPr><p:cNvPr id="'.$sid.'" name="'.$this->esc($name).'"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>'
            .'<p:spPr><a:xfrm><a:off x="'.$x.'" y="'.$y.'"/><a:ext cx="'.$w.'" cy="'.$h.'"/></a:xfrm>'
            .'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom>'
            .'<a:solidFill><a:srgbClr val="'.$fillHex.'"><a:alpha val="'.$alpha.'"/></a:srgbClr></a:solidFill>'
            .'<a:ln><a:noFill/></a:ln></p:spPr></p:sp>';
    }

    private function roundRectShape(int &$id, string $name, int $x, int $y, int $w, int $h, string $fillHex, string $borderHex, bool $shadow = false): string
    {
        $sid = $id++;
        $effectXml = $shadow
            ? '<a:effectLst><a:outerShdw blurRad="114300" dist="38100" dir="5400000" algn="ctr" rotWithShape="0">'
                .'<a:srgbClr val="0F172A"><a:alpha val="10000"/></a:srgbClr>'
                .'</a:outerShdw></a:effectLst>'
            : '';

        return '<p:sp><p:nvSpPr><p:cNvPr id="'.$sid.'" name="'.$this->esc($name).'"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>'
            .'<p:spPr><a:xfrm><a:off x="'.$x.'" y="'.$y.'"/><a:ext cx="'.$w.'" cy="'.$h.'"/></a:xfrm>'
            .'<a:prstGeom prst="roundRect"><a:avLst><a:gd name="adj" fmla="val 4000"/></a:avLst></a:prstGeom>'
            .'<a:solidFill><a:srgbClr val="'.$fillHex.'"/></a:solidFill>'
            .'<a:ln w="12700"><a:solidFill><a:srgbClr val="'.$borderHex.'"/></a:solidFill></a:ln>'
            .$effectXml
            .'</p:spPr></p:sp>';
    }

    private function textBox(int &$id, string $name, int $x, int $y, int $w, int $h, string $text, int $fontSz, string $colorHex, bool $bold = false, string $align = 'l', bool $isHeading = false): string
    {
        $sid = $id++;
        $lines = preg_split("/\r?\n/", $text) ?: [''];
        $paragraphs = '';
        $bAttr = $bold ? '1' : '0';
        $fontXml = $isHeading
            ? '<a:latin typeface="Montserrat"/><a:ea typeface="Montserrat"/><a:cs typeface="Montserrat"/>'
            : '<a:latin typeface="Helvetica Neue"/><a:ea typeface="Arial"/><a:cs typeface="Arial"/>';

        foreach ($lines as $line) {
            $paragraphs .= '<a:p><a:pPr algn="'.$align.'"><a:lnSpc><a:spcPct val="118000"/></a:lnSpc><a:spcAft><a:spcPts val="300"/></a:spcAft></a:pPr>'
                .'<a:r><a:rPr lang="id-ID" sz="'.$fontSz.'" b="'.$bAttr.'" dirty="0">'
                .'<a:solidFill><a:srgbClr val="'.$colorHex.'"/></a:solidFill>'
                .$fontXml
                .'</a:rPr><a:t>'.$this->esc($line).'</a:t></a:r>'
                .'<a:endParaRPr lang="id-ID" sz="'.$fontSz.'"/></a:p>';
        }

        return '<p:sp><p:nvSpPr><p:cNvPr id="'.$sid.'" name="'.$this->esc($name).'"/><p:cNvSpPr txBox="1"/><p:nvPr/></p:nvSpPr>'
            .'<p:spPr><a:xfrm><a:off x="'.$x.'" y="'.$y.'"/><a:ext cx="'.$w.'" cy="'.$h.'"/></a:xfrm>'
            .'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom><a:noFill/></p:spPr>'
            .'<p:txBody><a:bodyPr wrap="square" lIns="36000" tIns="18000" rIns="36000" bIns="18000" anchor="t"/><a:lstStyle/>'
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
            $trs .= $this->tableCell($hdr, $p['navy'], 'FFFFFF', true, $aligns[$cIdx] ?? 'l', 930, $p['darkBorder'], true);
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
                        910,
                        $p['border'],
                        false
                    );
                } else {
                    $trs .= $this->tableCell((string) $cell, $defaultBg, $p['subtext'], false, $aligns[$cIdx] ?? 'l', 890, $p['border'], false);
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

    private function tableCell(string $text, string $bgHex, string $fgHex, bool $bold, string $align, int $sz, string $borderHex, bool $isHeading = false): string
    {
        $b = $bold ? '1' : '0';
        $fontXml = $isHeading
            ? '<a:latin typeface="Montserrat"/><a:ea typeface="Montserrat"/><a:cs typeface="Montserrat"/>'
            : '<a:latin typeface="Helvetica Neue"/><a:ea typeface="Arial"/><a:cs typeface="Arial"/>';
        $ln = '<a:lnL w="6350"><a:solidFill><a:srgbClr val="'.$borderHex.'"/></a:solidFill></a:lnL>'
            .'<a:lnR w="6350"><a:solidFill><a:srgbClr val="'.$borderHex.'"/></a:solidFill></a:lnR>'
            .'<a:lnT w="6350"><a:solidFill><a:srgbClr val="'.$borderHex.'"/></a:solidFill></a:lnT>'
            .'<a:lnB w="6350"><a:solidFill><a:srgbClr val="'.$borderHex.'"/></a:solidFill></a:lnB>';

        return '<a:tc><a:txBody><a:bodyPr wrap="square"/><a:lstStyle/>'
            .'<a:p><a:pPr algn="'.$align.'"/>'
            .'<a:r><a:rPr lang="id-ID" sz="'.$sz.'" b="'.$b.'" dirty="0"><a:solidFill><a:srgbClr val="'.$fgHex.'"/></a:solidFill>'
            .$fontXml.'</a:rPr>'
            .'<a:t>'.$this->esc($text).'</a:t></a:r></a:p></a:txBody>'
            .'<a:tcPr marL="100000" marR="100000" marT="56000" marB="56000" anchor="ctr">'.$ln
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
            .'<a:dk2><a:srgbClr val="222127"/></a:dk2><a:lt2><a:srgbClr val="F6F7FB"/></a:lt2>'
            .'<a:accent1><a:srgbClr val="'.$accentHex.'"/></a:accent1><a:accent2><a:srgbClr val="3F5FE0"/></a:accent2>'
            .'<a:accent3><a:srgbClr val="10B981"/></a:accent3><a:accent4><a:srgbClr val="F59E0B"/></a:accent4>'
            .'<a:accent5><a:srgbClr val="8B5CF6"/></a:accent5><a:accent6><a:srgbClr val="5E6484"/></a:accent6>'
            .'<a:hlink><a:srgbClr val="3F5FE0"/></a:hlink><a:folHlink><a:srgbClr val="5E6484"/></a:folHlink>'
            .'</a:clrScheme>'
            .'<a:fontScheme name="CBM Brand"><a:majorFont><a:latin typeface="Montserrat"/></a:majorFont><a:minorFont><a:latin typeface="Helvetica Neue"/></a:minorFont></a:fontScheme>'
            .'<a:fmtScheme name="Office"><a:fillStyleLst><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:fillStyleLst>'
            .'<a:lnStyleLst><a:ln w="6350"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:ln><a:ln w="12700"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:ln><a:ln w="19050"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:ln></a:lnStyleLst>'
            .'<a:effectStyleLst><a:effectStyle><a:effectLst/></a:effectStyle><a:effectStyle><a:effectLst/></a:effectStyle><a:effectStyle><a:effectLst/></a:effectStyle></a:effectStyleLst>'
            .'<a:bgFillStyleLst><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:bgFillStyleLst>'
            .'</a:fmtScheme></a:themeElements></a:theme>';
    }
}
