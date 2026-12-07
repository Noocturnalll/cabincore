<?php

namespace App\Services\Export;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Painting\DailyReport;
use App\Models\PptTheme;
use RuntimeException;
use ZipArchive;

/**
 * Generates executive-grade, ECMA-376 compliant 16:9 PowerPoint (.pptx) decks natively via PHP ZipArchive.
 * Aligned with the "CBM Monthly Reported" presentation layout (Production Output summary, 12-month JAN-DEC & Q1-Q4
 * rollups, Station DJA vs Unplanned breakdowns, AOC matrices, Training, Manpower Utilization, Personnel KPI matrix,
 * Gap Analysis & Action Taken, and official Closing slide).
 */
class DashboardPptxService
{
    private const SLIDE_W = 12192000;

    private const SLIDE_H = 6858000;

    private const MARGIN_X = 550000;

    private const USABLE_W = 11092000; // SLIDE_W - 2 * MARGIN_X

    private const TBL_STYLE_ID = '{5C22544A-7EE6-4342-B048-85BDC9FD1C3A}';

    private const MONTH_LABELS = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];

    /**
     * Generate a .pptx file in storage/app/tmp and return its absolute file path.
     *
     * @param  array<string, mixed>  $report  Payload from KpiScorecard::buildMonthlyReport() (optionally enriched with 'monthly_pack')
     */
    public function generate(array $report, ?PptTheme $theme = null, ?string $scopeLabel = null): string
    {
        $theme ??= PptTheme::active();

        $primaryHex = $this->normalizeHex($theme?->primary_color ?? '#0F172A', '0F172A');
        $accentHex = $this->normalizeHex($theme?->accent_color ?? '#DC2626', 'DC2626');
        $textHex = $this->normalizeHex($theme?->text_color ?? '#FFFFFF', 'FFFFFF');
        $themeName = $theme?->name ?? 'Corporate Default Theme';

        $palette = $this->buildPalette($primaryHex, $accentHex, $textHex);

        [$bgBytes, $bgExt, $bgMime] = $this->resolveBackgroundMedia($theme);
        [$logoBytes, $logoExt, $logoMime, $logoRatio] = $this->resolveLogoMedia($theme);

        $hasBg = $bgBytes !== null && $bgExt !== null && $bgMime !== null;
        $hasLogo = $logoBytes !== null && $logoExt !== null && $logoMime !== null;

        $slides = $this->buildOrderedSlides($report, $scopeLabel, $themeName);

        $dir = storage_path('app/tmp/pptx');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = sprintf(
            'CBM-Dashboard-%d-%02d-%s.pptx',
            (int) ($report['year'] ?? now()->year),
            (int) ($report['month'] ?? now()->month),
            bin2hex(random_bytes(4))
        );
        $path = $dir.DIRECTORY_SEPARATOR.$filename;

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Gagal membuat arsip PPTX: {$path}");
        }

        $slideCount = count($slides);
        $mediaTypes = [];
        if ($hasBg) {
            $mediaTypes[$bgExt] = $bgMime;
        }
        if ($hasLogo) {
            $mediaTypes[$logoExt] = $logoMime;
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml($slideCount, $mediaTypes));
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('docProps/core.xml', $this->corePropsXml($slides[0]['title'] ?? 'CBM Monthly Reported'));
        $zip->addFromString('docProps/app.xml', $this->appPropsXml($slideCount));
        $zip->addFromString('ppt/presentation.xml', $this->presentationXml($slideCount));
        $zip->addFromString('ppt/_rels/presentation.xml.rels', $this->presentationRelsXml($slideCount));
        $zip->addFromString('ppt/presProps.xml', $this->presPropsXml());
        $zip->addFromString('ppt/viewProps.xml', $this->viewPropsXml());
        $zip->addFromString('ppt/tableStyles.xml', $this->tableStylesXml());
        $zip->addFromString('ppt/slideMasters/slideMaster1.xml', $this->slideMasterXml($primaryHex));
        $zip->addFromString('ppt/slideMasters/_rels/slideMaster1.xml.rels', $this->slideMasterRelsXml());
        $zip->addFromString('ppt/slideLayouts/slideLayout1.xml', $this->slideLayoutXml());
        $zip->addFromString('ppt/slideLayouts/_rels/slideLayout1.xml.rels', $this->slideLayoutRelsXml());
        $zip->addFromString('ppt/theme/theme1.xml', $this->themeXml($primaryHex, $accentHex, $textHex, $themeName));

        if ($hasBg) {
            $zip->addFromString("ppt/media/background.{$bgExt}", $bgBytes);
        }
        if ($hasLogo) {
            $zip->addFromString("ppt/media/logo.{$logoExt}", $logoBytes);
        }

        $bgRelId = $hasBg ? 'rId2' : null;
        $logoRelId = $hasLogo ? ($hasBg ? 'rId3' : 'rId2') : null;

        foreach ($slides as $idx => $slide) {
            $num = $idx + 1;
            $zip->addFromString(
                "ppt/slides/slide{$num}.xml",
                $this->renderSlideXml($slide, $num, $slideCount, $palette, $hasBg, $bgRelId, $logoRelId, $logoRatio)
            );
            $zip->addFromString(
                "ppt/slides/_rels/slide{$num}.xml.rels",
                $this->slideRelsXml($hasBg ? $bgExt : null, $hasLogo ? $logoExt : null)
            );
        }

        $zip->close();

        return $path;
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: ?string}
     */
    private function resolveBackgroundMedia(?PptTheme $theme): array
    {
        if (! $theme) {
            return [null, null, null];
        }

        $imgPath = $theme->backgroundAbsolutePath();
        if ($imgPath !== null) {
            $ext = strtolower(pathinfo($imgPath, PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
                $normExt = $ext === 'jpeg' ? 'jpg' : $ext;
                $mime = $normExt === 'png' ? 'image/png' : 'image/jpeg';

                return [file_get_contents($imgPath) ?: null, $normExt, $mime];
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
                    if ($bytes === false || $bytes === '') {
                        continue;
                    }

                    $normExt = $ext === 'jpeg' ? 'jpg' : $ext;
                    $mime = $normExt === 'png' ? 'image/png' : 'image/jpeg';
                    $size = @getimagesizefromstring($bytes);

                    if (is_array($size) && $size[0] >= 800 && $size[1] > 0) {
                        $ratio = $size[0] / $size[1];
                        $area = $size[0] * $size[1];
                        if ($ratio >= 1.3 && $area > $bestWidescreenArea) {
                            $bestWidescreenArea = $area;
                            $bestWidescreen = [$bytes, $normExt, $mime];
                        }
                    }

                    if (strlen($bytes) > $largestBytes) {
                        $largestBytes = strlen($bytes);
                        $largestFallback = [$bytes, $normExt, $mime];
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

        return [null, null, null];
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: ?string, 3: float}
     */
    private function resolveLogoMedia(?PptTheme $theme): array
    {
        if (! $theme) {
            return [null, null, null, 2.5];
        }

        $logoPath = $theme->logoAbsolutePath();
        if ($logoPath === null) {
            return [null, null, null, 2.5];
        }

        $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
        if (! in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
            return [null, null, null, 2.5];
        }

        $bytes = file_get_contents($logoPath);
        if ($bytes === false || $bytes === '') {
            return [null, null, null, 2.5];
        }

        $normExt = $ext === 'jpeg' ? 'jpg' : $ext;
        $mime = $normExt === 'png' ? 'image/png' : 'image/jpeg';
        $size = @getimagesizefromstring($bytes);
        $ratio = (is_array($size) && $size[0] > 0 && $size[1] > 0)
            ? max(0.5, min(6.0, $size[0] / $size[1]))
            : 2.5;

        return [$bytes, $normExt, $mime, $ratio];
    }

    /**
     * Build contrast-safe theme palette tailored to light or dark primary colors.
     *
     * @return array<string, mixed>
     */
    private function buildPalette(string $primaryHex, string $accentHex, string $textHex): array
    {
        $r = hexdec(substr($primaryHex, 0, 2));
        $g = hexdec(substr($primaryHex, 2, 2));
        $b = hexdec(substr($primaryHex, 4, 2));
        $luminance = (0.299 * $r) + (0.587 * $g) + (0.114 * $b);
        $isLight = $luminance >= 145;

        if ($isLight) {
            return [
                'isLight' => true,
                'primary' => $primaryHex,
                'accent' => $accentHex,
                'text' => '0F172A',
                'muted' => '475569',
                'surface' => 'FFFFFF',
                'surfaceAlt' => 'F8FAFC',
                'border' => 'CBD5E1',
                'trackBg' => 'E2E8F0',
                'tblHeaderBg' => '1E3A8A',
                'tblHeaderFg' => 'FFFFFF',
                'tblBorder' => 'CBD5E1',
                'rowEven' => 'FFFFFF',
                'rowOdd' => 'F8FAFC',
                'rowText' => '0F172A',
                'footerBg' => 'E2E8F0',
                'footerFg' => '0F172A',
                'hitBg' => 'DCFCE7',
                'hitFg' => '166534',
                'warnBg' => 'FEF3C7',
                'warnFg' => '92400E',
                'missBg' => 'FEE2E2',
                'missFg' => '991B1B',
            ];
        }

        return [
            'isLight' => false,
            'primary' => $primaryHex,
            'accent' => $accentHex,
            'text' => $textHex,
            'muted' => '94A3B8',
            'surface' => '162033',
            'surfaceAlt' => '1E293B',
            'border' => '334155',
            'trackBg' => '293548',
            'tblHeaderBg' => '1E3A8A',
            'tblHeaderFg' => 'FFFFFF',
            'tblBorder' => '334155',
            'rowEven' => '111B2E',
            'rowOdd' => '18243B',
            'rowText' => 'F1F5F9',
            'footerBg' => '1E293B',
            'footerFg' => 'FFFFFF',
            'hitBg' => 'DCFCE7',
            'hitFg' => '166534',
            'warnBg' => 'FEF3C7',
            'warnFg' => '92400E',
            'missBg' => 'FEE2E2',
            'missFg' => '991B1B',
        ];
    }

    /**
     * Assemble the strictly ordered corporate Monthly Report slide deck.
     *
     * @param  array<string, mixed>  $report
     * @return array<int, array<string, mixed>>
     */
    private function buildOrderedSlides(array $report, ?string $scopeLabel, string $themeName): array
    {
        $month = max(1, min(12, (int) ($report['month'] ?? now()->month)));
        $activeMonth = max(1, min(12, (int) ($report['active_month'] ?? $month)));
        $prevMonth = $month > 1 ? $month - 1 : null;
        $periodMode = (string) ($report['period_mode'] ?? 'month');
        $quarterNum = max(1, min(4, (int) ($report['quarter_num'] ?? (int) ceil($month / 3))));
        $monthLabel = (string) ($report['month_label'] ?? now()->translatedFormat('F Y'));
        $periodLabel = (string) ($report['period_label'] ?? $monthLabel);
        $quarter = (string) ($report['quarter'] ?? 'Q'.$quarterNum);
        $summary = $report['summary'] ?? [];
        $scopeText = $scopeLabel ?: 'Semua Station';
        $pack = is_array($report['monthly_pack'] ?? null) ? $report['monthly_pack'] : null;

        $reportTitle = match ($periodMode) {
            'quarter' => 'CBM Quarterly Report',
            'year' => 'CBM Annual Report',
            default => 'CBM Monthly Report',
        };
        $reviewLabel = match ($periodMode) {
            'quarter' => 'Management Quarterly Review',
            'year' => 'Management Annual Review',
            default => 'Management Monthly Review',
        };
        $coverPeriodStr = $periodMode === 'month' ? "{$monthLabel} • {$quarter}" : $periodLabel;

        $slides = [];

        // 1. Cover Slide
        $slides[] = [
            'type' => 'cover',
            'eyebrow' => 'BATAM AERO TECHNIC  |  CLUSTER CABIN MAINTENANCE',
            'title' => $reportTitle,
            'subtitle' => "Period {$coverPeriodStr}  |  Scope: {$scopeText}",
            'reviewLabel' => $reviewLabel,
            'themeName' => $themeName,
            'summary' => $summary,
        ];

        // 2. Production Output Summary
        if ($pack !== null || ! empty($report['division_summary'])) {
            $slides[] = [
                'type' => 'production_summary',
                'eyebrow' => '01  |  PRODUCTION OUTPUT SUMMARY',
                'title' => "Production Output Overview — {$periodLabel}",
                'subtitle' => 'Target, Actual, Achievement & Quantitative Gap Across Operational Outputs',
                'footerTitle' => $reportTitle,
                'periodMode' => $periodMode,
                'month' => $activeMonth,
                'report' => $report,
                'pack' => $pack,
            ];
        }

        // 3. Executive KPI Category Overview (Table + Horizontal Bar Chart)
        $sectionSummaries = array_values($report['section_summaries'] ?? []);
        $overviewChunks = $sectionSummaries !== [] ? array_chunk($sectionSummaries, 10) : [[]];
        foreach ($overviewChunks as $chunkIdx => $chunk) {
            $partLabel = count($overviewChunks) > 1 ? sprintf(' — Part %d of %d', $chunkIdx + 1, count($overviewChunks)) : '';
            $slides[] = [
                'type' => 'kpi_overview',
                'eyebrow' => '02  |  EXECUTIVE KPI OVERVIEW',
                'title' => "KPI Performance Overview — {$periodLabel}{$partLabel}",
                'subtitle' => "Target Achievement Across Cabin Maintenance Sections • {$scopeText}",
                'footerTitle' => $reportTitle,
                'sections' => $chunk,
                'summary' => $summary,
                'offset' => $chunkIdx * 10,
                'isLastChunk' => $chunkIdx === count($overviewChunks) - 1,
            ];
        }

        // Full Monthly Pack Slides
        if ($pack !== null) {
            // 4. Work Order Production
            $slides[] = [
                'type' => 'monthly_production_matrix',
                'kind' => 'wo',
                'eyebrow' => '03  |  PRODUCTION • WORK ORDER',
                'title' => "Work Order Production — {$periodLabel}",
                'subtitle' => 'Target Closure Rate > 95%  |  Q1–Q4 Rollup & Monthly Trend JAN–DEC',
                'footerTitle' => $reportTitle,
                'month' => $activeMonth,
                'data' => $pack['wo_monthly'] ?? [],
            ];

            // 5. WO Stations Production
            $woStations = $pack['wo_stations'] ?? [];
            if ($woStations !== []) {
                foreach (array_chunk($woStations, 11) as $idx => $chunk) {
                    $part = count($woStations) > 11 ? sprintf(' — Part %d of %d', $idx + 1, (int) ceil(count($woStations) / 11)) : '';
                    $slides[] = [
                        'type' => 'station_dja_table',
                        'kind' => 'wo',
                        'eyebrow' => '03  |  PRODUCTION • WO STATIONS',
                        'title' => "WO Stations Production — {$periodLabel}{$part}",
                        'subtitle' => 'DJA R01 Deploy, Closed & Open vs Unplanned Breakdown by Station',
                        'footerTitle' => $reportTitle,
                        'rows' => $chunk,
                        'allRows' => $woStations,
                        'isLast' => ($idx + 1) * 11 >= count($woStations),
                    ];
                }
            }

            // 6. NSRDI Production
            $slides[] = [
                'type' => 'monthly_production_matrix',
                'kind' => 'nsrdi',
                'eyebrow' => '04  |  PRODUCTION • NSRDI CABIN',
                'title' => "NSRDI Production — {$periodLabel}",
                'subtitle' => 'Target >= 1,650 / Month  |  Q1–Q4 Rollup & Monthly Trend JAN–DEC',
                'footerTitle' => $reportTitle,
                'month' => $activeMonth,
                'data' => $pack['nsrdi_monthly'] ?? [],
            ];

            // 7. NSRDI Stations Production
            $nsrdiStations = $pack['nsrdi_stations'] ?? [];
            if ($nsrdiStations !== []) {
                foreach (array_chunk($nsrdiStations, 11) as $idx => $chunk) {
                    $part = count($nsrdiStations) > 11 ? sprintf(' — Part %d of %d', $idx + 1, (int) ceil(count($nsrdiStations) / 11)) : '';
                    $slides[] = [
                        'type' => 'station_dja_table',
                        'kind' => 'nsrdi',
                        'eyebrow' => '04  |  PRODUCTION • NSRDI STATIONS',
                        'title' => "NSRDI Stations Production — {$periodLabel}{$part}",
                        'subtitle' => 'DJA R01 Deploy, Closed & Open vs Unplanned Breakdown by Station',
                        'footerTitle' => $reportTitle,
                        'rows' => $chunk,
                        'allRows' => $nsrdiStations,
                        'isLast' => ($idx + 1) * 11 >= count($nsrdiStations),
                    ];
                }
            }
        }

        // 8. Open Backlog Aging & Hold Reason Analysis
        $operational = $report['operational'] ?? [];
        $aging = $operational['aging'] ?? [];
        $reasons = $operational['reasons'] ?? [];
        $agingTotal = 0;
        foreach ($aging as $bucket) {
            $agingTotal += (int) ($bucket['wo'] ?? 0) + (int) ($bucket['dmi'] ?? 0) + (int) ($bucket['nsrdi'] ?? 0);
        }
        if ($agingTotal > 0 || ! empty($reasons)) {
            $slides[] = [
                'type' => 'operational_insights',
                'eyebrow' => '05  |  BACKLOG & NSRDI HOLD REASONS',
                'title' => "Open Backlog Aging & Hold Reason Analysis — {$periodLabel}",
                'subtitle' => 'Pending WO, DMI & NSRDI Aging Buckets, Hold Reason Drivers & Planned Ratio',
                'footerTitle' => $reportTitle,
                'operational' => $operational,
            ];
        }

        if ($pack !== null) {
            // 9. DMI Production
            $slides[] = [
                'type' => 'monthly_production_matrix',
                'kind' => 'dmi',
                'eyebrow' => '06  |  PRODUCTION • DMI',
                'title' => "DMI Production — {$periodLabel}",
                'subtitle' => 'Target Closure Rate > 95%  |  Q1–Q4 Rollup & Remaining DJA JAN–DEC',
                'footerTitle' => $reportTitle,
                'month' => $activeMonth,
                'data' => $pack['dmi_monthly'] ?? [],
            ];

            // 10. ICT Finding Closure Production
            $slides[] = [
                'type' => 'ict_production',
                'eyebrow' => '07  |  PRODUCTION • ICT FINDING CLOSURE',
                'title' => "ICT Finding Closure Production — {$periodLabel}",
                'subtitle' => 'Target Closure Rate > 98%  |  Q1–Q4 & AOC Distribution JT / IW / ID / IU / SL / OD',
                'footerTitle' => $reportTitle,
                'month' => $activeMonth,
                'data' => $pack['ict_monthly'] ?? [],
            ];

            // 11. PPO Finding Closure & Stretcher Case
            $slides[] = [
                'type' => 'ppo_stretcher',
                'eyebrow' => '08  |  PRODUCTION • PPO & STRETCHER CASE',
                'title' => "PPO Finding Closure & Stretcher Case — {$periodLabel}",
                'subtitle' => 'PPO Achievement per AOC Target 100 A/C/Mo & Stretcher Handling Compliance >= 90%',
                'footerTitle' => $reportTitle,
                'month' => $activeMonth,
                'ppoMonthly' => $pack['ppo_monthly'] ?? [],
                'ppoByAoc' => $pack['ppo_by_aoc'] ?? [],
                'stretcherMonthly' => $pack['stretcher_monthly'] ?? [],
            ];

            // 12. General Cleaning Interior Production & AOC x Station Matrix
            $slides[] = [
                'type' => 'gci_production',
                'eyebrow' => '09  |  PRODUCTION • GENERAL CLEANING AIEC',
                'title' => "General Cleaning Interior GCI — {$periodLabel}",
                'subtitle' => 'Target 3,000 A/C / Month  |  12-Month Trend & Active AOC × Station Matrix',
                'footerTitle' => $reportTitle,
                'month' => $activeMonth,
                'gciMonthly' => $pack['gci_monthly'] ?? [],
                'gciMatrix' => $pack['gci_matrix'] ?? [],
            ];

            // 13. DCI & DCE Cleaning Production by AOC
            $slides[] = [
                'type' => 'dcie_production',
                'eyebrow' => '10  |  PRODUCTION • DCI & DCE AIEC',
                'title' => "DCI & DCE Production by AOC — {$periodLabel}",
                'subtitle' => 'Target Closure Rate >= 93% Across Airlines JT, IW, ID, IU, SL, OD',
                'footerTitle' => $reportTitle,
                'rows' => $pack['dcie_by_aoc'] ?? [],
            ];

            // 14. Aircraft Painting KORHUB 7 & LGT Production
            $slides[] = [
                'type' => 'painting_lgt',
                'eyebrow' => '11  |  PRODUCTION • PAINTING KORHUB 7 & LGT',
                'title' => "Aircraft Painting KORHUB 7 & LGT Monitoring — {$periodLabel}",
                'subtitle' => 'Painting Schedule vs Unschedule Closure & Long Ground Time Target 97%',
                'footerTitle' => $reportTitle,
                'month' => $activeMonth,
                'paintingMonthly' => $pack['painting_monthly'] ?? [],
                'lgtMonthly' => $pack['lgt_monthly'] ?? [],
            ];

            // 15. Growth & Quality: PN Investigation & Routine Surveillance
            $slides[] = [
                'type' => 'growth_pn_surv',
                'eyebrow' => '12  |  GROWTH & QUALITY CONTROL',
                'title' => "PN Investigation & Routine Surveillance — {$periodLabel}",
                'subtitle' => 'NSRDI Part Number Resolution SLA < 3 Days & ACSC Surveillance Compliance',
                'footerTitle' => $reportTitle,
                'month' => $activeMonth,
                'pnData' => $pack['pn_investigation'] ?? [],
                'survMonthly' => $pack['surveillance_monthly'] ?? [],
            ];

            // 16. Growth & Quality: DBI & Document Accuracy
            $slides[] = [
                'type' => 'growth_dbi_doc',
                'eyebrow' => '13  |  QUALITY & DOCUMENTATION ACCURACY',
                'title' => "DBI Inspection & Document Accuracy — {$periodLabel}",
                'subtitle' => 'Aircraft Beautification Inspection Target 65/Mo & CML/NSRDI Accuracy >= 90%',
                'footerTitle' => $reportTitle,
                'month' => $activeMonth,
                'dbiMonthly' => $pack['dbi_monthly'] ?? [],
                'docStations' => $pack['document_accuracy_stations'] ?? [],
            ];

            // 17. Organization: Mandatory Training & CBM Type Rating
            $slides[] = [
                'type' => 'org_training',
                'eyebrow' => '14  |  ORGANIZATION & TRAINING COMPLIANCE',
                'title' => "Mandatory Training & Type Rating — {$periodLabel}",
                'subtitle' => 'Recurrent SMS & Human Factor Target 20/Mo & Level II Type Rating Target 15/Mo',
                'footerTitle' => $reportTitle,
                'month' => $activeMonth,
                'trainingMonthly' => $pack['training_monthly'] ?? [],
            ];

            // 18. Personnel KPI 12-Month Matrix
            $personnelRows = [];
            foreach ($report['scorecard'] ?? [] as $sec) {
                $secName = (string) ($sec['name'] ?? '-');
                foreach ($sec['kpis'] ?? [] as $kpi) {
                    $personnelRows[] = [
                        'section' => $secName,
                        'kpi' => $kpi,
                    ];
                }
            }
            if ($personnelRows !== []) {
                $pChunks = array_chunk($personnelRows, 8);
                foreach ($pChunks as $pIdx => $pChunk) {
                    $partSuffix = count($pChunks) > 1 ? sprintf(' — Part %d of %d', $pIdx + 1, count($pChunks)) : '';
                    $slides[] = [
                        'type' => 'personnel_kpi_matrix',
                        'eyebrow' => '15  |  PERSONNEL KPI SCORECARD MATRIX',
                        'title' => "Personnel KPI Matrix JAN–DEC — {$periodLabel}{$partSuffix}",
                        'subtitle' => '12-Month Achievement Tracking Across All 8 Operational Sections',
                        'footerTitle' => $reportTitle,
                        'month' => $activeMonth,
                        'rows' => $pChunk,
                    ];
                }
            }

            // 19. Manpower Utilization & Korhub 1-7 Closure Performance
            $korhubRows = ! empty($report['station_breakdown']) ? $this->aggregateKorhubRows($report['station_breakdown']) : [];
            $slides[] = [
                'type' => 'manpower_korhub',
                'eyebrow' => '16  |  MANPOWER UTILIZATION & KORHUB 1–7',
                'title' => "Manpower Utilization & Korhub Closure — {$periodLabel}",
                'subtitle' => 'Productive vs Available MHRS Target > 80% & Closure Rate Across KORHUB 1–7',
                'footerTitle' => $reportTitle,
                'month' => $activeMonth,
                'manpowerMonthly' => $pack['manpower_monthly'] ?? [],
                'korhubRows' => $korhubRows,
            ];
        } else {
            // Minimal fallback path when called with lightweight arrays (no monthly_pack)
            $sectionsList = array_values($report['scorecard'] ?? []);
            $totalSections = count($sectionsList);
            foreach ($sectionsList as $secIdx => $section) {
                $kpis = array_values($section['kpis'] ?? []);
                $kpiChunks = $kpis !== [] ? array_chunk($kpis, 8) : [[]];
                $secNum = str_pad((string) ($secIdx + 1), 2, '0', STR_PAD_LEFT);
                $secTot = str_pad((string) max(1, $totalSections), 2, '0', STR_PAD_LEFT);

                foreach ($kpiChunks as $pIdx => $kpiChunk) {
                    $partSuffix = count($kpiChunks) > 1 ? sprintf(' — Part %d of %d', $pIdx + 1, count($kpiChunks)) : '';
                    $secHits = 0;
                    $secMisses = 0;
                    $secEval = 0;
                    foreach ($kpis as $k) {
                        $cell = match ($periodMode) {
                            'quarter' => $k['quarters']["Q{$quarterNum}"] ?? ['status' => null],
                            'year' => $k['ytd'] ?? ['status' => null],
                            default => $k['months'][$month] ?? ['status' => null],
                        };
                        $st = $cell['status'] ?? null;
                        if ($st === 'HITS') {
                            $secHits++;
                            $secEval++;
                        } elseif ($st === 'MISSES') {
                            $secMisses++;
                            $secEval++;
                        }
                    }

                    $slides[] = [
                        'type' => 'kpi_section',
                        'eyebrow' => "03  |  KPI SCORECARD  •  SECTION {$secNum} OF {$secTot}",
                        'title' => (string) ($section['name'] ?? 'KPI Detail').$partSuffix,
                        'subtitle' => "Cluster Cabin Maintenance  |  {$periodLabel}",
                        'footerTitle' => $reportTitle,
                        'periodMode' => $periodMode,
                        'quarterNum' => $quarterNum,
                        'month' => $month,
                        'prevMonth' => $prevMonth,
                        'kpis' => $kpiChunk,
                        'offset' => $pIdx * 8,
                        'stats' => [
                            'total' => count($kpis),
                            'evaluated' => $secEval,
                            'hits' => $secHits,
                            'misses' => $secMisses,
                            'hit_rate' => $secEval > 0 ? round(($secHits / $secEval) * 100, 1) : 0.0,
                        ],
                    ];
                }
            }

            if (! empty($report['station_breakdown'])) {
                $korhubRows = $this->aggregateKorhubRows($report['station_breakdown']);
                if ($korhubRows !== []) {
                    $slides[] = [
                        'type' => 'korhub_breakdown',
                        'eyebrow' => '04  |  REGIONAL PERFORMANCE',
                        'title' => "Korhub 1–7 Closure Performance — {$periodLabel}",
                        'subtitle' => 'WO & NSRDI Closure Rate by Operational Korhub — Aircraft Painting in KORHUB 7',
                        'footerTitle' => $reportTitle,
                        'rows' => $korhubRows,
                    ];
                }
            }
        }

        // 20. Quantitative Gap Analysis & Action Taken (always included)
        $missesRows = $this->collectGapActionRows($report, $month, $prevMonth, $operational);
        if ($missesRows !== []) {
            $actionChunks = array_chunk($missesRows, 7);
            foreach ($actionChunks as $aIdx => $aChunk) {
                $partSuffix = count($actionChunks) > 1 ? sprintf(' — Part %d of %d', $aIdx + 1, count($actionChunks)) : '';
                $slides[] = [
                    'type' => 'action_taken',
                    'eyebrow' => '17  |  GAP ANALYSIS & ACTION TAKEN',
                    'title' => "Action Taken & Recovery Plan — {$periodLabel}{$partSuffix}",
                    'subtitle' => 'Quantitative Shortfall Review & Operational Follow-Up Across KORHUB 1–7',
                    'footerTitle' => $reportTitle,
                    'periodMode' => $periodMode,
                    'rows' => $aChunk,
                    'offset' => $aIdx * 7,
                    'operational' => $operational,
                ];
            }
        } else {
            $slides[] = [
                'type' => 'action_taken',
                'eyebrow' => '17  |  COMPLIANCE & ACTION TAKEN',
                'title' => "Action Taken & Operational Focus — {$periodLabel}",
                'subtitle' => 'Full KPI Compliance Summary & Active Operational Monitoring Across KORHUB 1–7',
                'footerTitle' => $reportTitle,
                'periodMode' => $periodMode,
                'rows' => [],
                'offset' => 0,
                'operational' => $operational,
            ];
        }

        // 21. Official Closing Slide
        $slides[] = [
            'type' => 'closing',
            'title' => 'Thank You',
            'subtitle' => 'Together We Keep The Cabin Safe, Clean, and Excellent',
            'monthLabel' => $periodLabel,
            'scopeText' => $scopeText,
        ];

        return $slides;
    }

    /**
     * @param  array<int, array<string, mixed>>  $stationBreakdown
     * @return array<int, array<string, mixed>>
     */
    private function aggregateKorhubRows(array $stationBreakdown): array
    {
        $korhubTotals = [];
        foreach ($stationBreakdown as $row) {
            $kh = DailyReport::resolveOperationalKorhub((string) ($row['station'] ?? ''));
            if (! isset($korhubTotals[$kh])) {
                $korhubTotals[$kh] = ['wo_c' => 0, 'wo_t' => 0, 'ns_c' => 0, 'ns_t' => 0];
            }
            $korhubTotals[$kh]['wo_c'] += (int) ($row['wo_closed'] ?? 0);
            $korhubTotals[$kh]['wo_t'] += (int) ($row['wo_total'] ?? 0);
            $korhubTotals[$kh]['ns_c'] += (int) ($row['nsrdi_closed'] ?? 0);
            $korhubTotals[$kh]['ns_t'] += (int) ($row['nsrdi_total'] ?? 0);
        }

        ksort($korhubTotals);
        $out = [];
        foreach ($korhubTotals as $khName => $kt) {
            $woPct = $kt['wo_t'] > 0 ? round(($kt['wo_c'] / $kt['wo_t']) * 100, 1) : 0.0;
            $nsPct = $kt['ns_t'] > 0 ? round(($kt['ns_c'] / $kt['ns_t']) * 100, 1) : 0.0;
            $allT = $kt['wo_t'] + $kt['ns_t'];
            $allC = $kt['wo_c'] + $kt['ns_c'];
            $allPct = $allT > 0 ? round(($allC / $allT) * 100, 1) : 0.0;
            $label = $khName === RoleHelper::KORHUB_7 ? 'KORHUB 7 — KUL/SZB & Painting' : $khName;

            $out[] = [
                'label' => $label,
                'wo_c' => $kt['wo_c'],
                'wo_t' => $kt['wo_t'],
                'wo_pct' => $woPct,
                'ns_c' => $kt['ns_c'],
                'ns_t' => $kt['ns_t'],
                'ns_pct' => $nsPct,
                'all_pct' => $allPct,
            ];
        }

        return $out;
    }

    /**
     * Collect real quantitative gap rows for all MISSES KPIs.
     *
     * @param  array<string, mixed>  $report
     * @param  array<string, mixed>  $operational
     * @return array<int, array<string, mixed>>
     */
    private function collectGapActionRows(array $report, int $month, ?int $prevMonth, array $operational): array
    {
        $periodMode = (string) ($report['period_mode'] ?? 'month');
        $quarterNum = max(1, min(4, (int) ($report['quarter_num'] ?? (int) ceil($month / 3))));

        $topReasons = $operational['reasons'] ?? [];
        arsort($topReasons);
        $topReasonStr = '';
        if ($topReasons !== []) {
            $pairs = [];
            foreach (array_slice($topReasons, 0, 2, true) as $code => $cnt) {
                $cleanCode = trim(str_replace(['(', ')'], '', (string) $code));
                if ($cleanCode === '' || strcasecmp($cleanCode, 'belum ada code') === 0) {
                    $cleanCode = 'Unclassified';
                }
                $pairs[] = "{$cleanCode}: {$cnt}";
            }
            $topReasonStr = 'Top Hold: '.implode(', ', $pairs).'.';
        }
        $over14 = (int) (($operational['aging']['>14 hari']['wo'] ?? 0)
            + ($operational['aging']['>14 hari']['dmi'] ?? 0)
            + ($operational['aging']['>14 hari']['nsrdi'] ?? 0));

        $rows = [];
        foreach ($report['scorecard'] ?? [] as $section) {
            $secName = (string) ($section['name'] ?? 'Section');
            $isPainting = str_contains(strtolower($secName), 'painting');
            $ownerLabel = $isPainting ? 'KORHUB 7 Painting' : $secName;

            foreach ($section['kpis'] ?? [] as $kpi) {
                $cell = match ($periodMode) {
                    'quarter' => $kpi['quarters']["Q{$quarterNum}"] ?? ['value' => null, 'status' => null],
                    'year' => $kpi['ytd'] ?? ['value' => null, 'status' => null],
                    default => $kpi['months'][$month] ?? ['value' => null, 'status' => null],
                };
                if (($cell['status'] ?? null) !== 'MISSES') {
                    continue;
                }

                $unit = (string) ($kpi['unit'] ?? 'count');
                $target = (float) ($cell['target'] ?? $kpi['target'] ?? 0);
                $actual = (float) ($cell['value'] ?? 0);
                $gap = round($actual - $target, 1);

                $momNote = '';
                if ($periodMode === 'month') {
                    $prevCell = $prevMonth ? ($kpi['months'][$prevMonth] ?? null) : null;
                    if ($prevCell !== null && ($prevCell['value'] ?? null) !== null) {
                        $delta = round($actual - (float) $prevCell['value'], 1);
                        $sign = $delta > 0 ? '+' : '';
                        $momNote = 'MoM: '.$sign.$this->formatValue($delta, $unit).'. ';
                    }
                } elseif ($periodMode === 'quarter' && $quarterNum > 1) {
                    $prevCell = $kpi['quarters']['Q'.($quarterNum - 1)] ?? null;
                    if ($prevCell !== null && ($prevCell['value'] ?? null) !== null) {
                        $delta = round($actual - (float) $prevCell['value'], 1);
                        $sign = $delta > 0 ? '+' : '';
                        $momNote = 'QoQ: '.$sign.$this->formatValue($delta, $unit).'. ';
                    }
                }

                $driverNote = $isPainting
                    ? 'Monitor backlog scheduling & execution at KORHUB 7.'
                    : ($topReasonStr !== '' ? $topReasonStr : 'Review station execution vs period target.');
                if ($over14 > 0 && ! $isPainting && str_contains(strtolower((string) ($kpi['name'] ?? '')), 'closure')) {
                    $driverNote .= " Aging >14d: {$over14} docs.";
                }

                $rows[] = [
                    'owner' => $ownerLabel,
                    'kpi' => (string) ($kpi['name'] ?? '-'),
                    'target' => $this->formatValue($target, $unit),
                    'actual' => $this->formatValue($actual, $unit),
                    'gap' => $this->formatValue($gap, $unit),
                    'action' => trim($momNote.$driverNote),
                ];
            }
        }

        return $rows;
    }

    /**
     * Render one complete slide XML.
     *
     * @param  array<string, mixed>  $slide
     * @param  array<string, mixed>  $palette
     */
    private function renderSlideXml(
        array $slide,
        int $slideNum,
        int $totalSlides,
        array $palette,
        bool $hasBg,
        ?string $bgRelId,
        ?string $logoRelId,
        float $logoRatio
    ): string {
        $shapeId = 2; // ID 1 reserved for nvGrpSpPr root
        $shapes = [];

        if ($hasBg && $bgRelId !== null) {
            $bgXml = "<p:bg><p:bgPr><a:blipFill><a:blip r:embed=\"{$bgRelId}\"/><a:stretch><a:fillRect/></a:stretch></a:blipFill><a:effectLst/></p:bgPr></p:bg>";
            $scrimColor = $palette['isLight'] ? 'FFFFFF' : $palette['primary'];
            $shapes[] = $this->rectShapeXml($shapeId, 'BackdropScrim', 280000, 180000, self::SLIDE_W - 560000, self::SLIDE_H - 360000, $scrimColor, null, 0, 82000, true);
        } else {
            $bgXml = "<p:bg><p:bgPr><a:solidFill><a:srgbClr val=\"{$palette['primary']}\"/></a:solidFill><a:effectLst/></p:bgPr></p:bg>";
        }

        if ($slide['type'] === 'cover') {
            $shapes = array_merge($shapes, $this->renderCoverSlide($shapeId, $slide, $slideNum, $totalSlides, $palette, $logoRelId, $logoRatio));
        } elseif ($slide['type'] === 'closing') {
            $shapes = array_merge($shapes, $this->renderClosingSlide($shapeId, $slide, $slideNum, $totalSlides, $palette, $logoRelId, $logoRatio));
        } else {
            $shapes = array_merge($shapes, $this->renderChromeHeaderFooter($shapeId, $slide, $slideNum, $totalSlides, $palette, $logoRelId, $logoRatio));
            $shapes = array_merge($shapes, match ($slide['type']) {
                'production_summary' => $this->renderProductionSummaryBody($shapeId, $slide, $palette),
                'kpi_overview' => $this->renderOverviewBody($shapeId, $slide, $palette),
                'monthly_production_matrix' => $this->renderMonthlyProductionMatrixBody($shapeId, $slide, $palette),
                'station_dja_table' => $this->renderStationDjaTableBody($shapeId, $slide, $palette),
                'operational_insights' => $this->renderOperationalInsightsBody($shapeId, $slide, $palette),
                'ict_production' => $this->renderIctProductionBody($shapeId, $slide, $palette),
                'ppo_stretcher' => $this->renderPpoStretcherBody($shapeId, $slide, $palette),
                'gci_production' => $this->renderGciProductionBody($shapeId, $slide, $palette),
                'dcie_production' => $this->renderDcieProductionBody($shapeId, $slide, $palette),
                'painting_lgt' => $this->renderPaintingLgtBody($shapeId, $slide, $palette),
                'growth_pn_surv' => $this->renderGrowthPnSurvBody($shapeId, $slide, $palette),
                'growth_dbi_doc' => $this->renderGrowthDbiDocBody($shapeId, $slide, $palette),
                'org_training' => $this->renderOrgTrainingBody($shapeId, $slide, $palette),
                'personnel_kpi_matrix' => $this->renderPersonnelKpiMatrixBody($shapeId, $slide, $palette),
                'manpower_korhub' => $this->renderManpowerKorhubBody($shapeId, $slide, $palette),
                'kpi_section' => $this->renderKpiSectionBody($shapeId, $slide, $palette),
                'korhub_breakdown' => $this->renderKorhubBreakdownBody($shapeId, $slide, $palette),
                'action_taken' => $this->renderActionTakenBody($shapeId, $slide, $palette),
                default => [],
            });
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<p:sld xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main">'
            .'<p:cSld>'
            .$bgXml
            .'<p:spTree>'
            .'<p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr>'
            .$this->emptyGrpSpPrXml()
            .implode('', $shapes)
            .'</p:spTree></p:cSld>'
            .'<p:clrMapOvr><a:masterClrMapping/></p:clrMapOvr>'
            .'</p:sld>';
    }

    /** @return array<int, string> */
    private function renderCoverSlide(
        int &$id,
        array $slide,
        int $slideNum,
        int $totalSlides,
        array $palette,
        ?string $logoRelId,
        float $logoRatio
    ): array {
        $shapes = [];
        $shapes[] = $this->rectShapeXml($id, 'TopAccentBar', 0, 0, self::SLIDE_W, 140000, $palette['accent']);
        $shapes[] = $this->rectShapeXml($id, 'LeftAccentStripe', 0, 140000, 120000, self::SLIDE_H - 140000, $palette['tblHeaderBg']);

        if ($logoRelId !== null) {
            [$logoW, $logoH] = $this->fitLogoSize($logoRatio, 460000, 1600000);
            $shapes[] = $this->logoPicXml($id, $logoRelId, self::SLIDE_W - self::MARGIN_X - $logoW, 380000, $logoW, $logoH);
        }

        $titleBoxW = $logoRelId !== null ? 8800000 : self::USABLE_W;
        $shapes[] = $this->textBoxXml($id, 'CoverHeader', self::MARGIN_X, 650000, $titleBoxW, 2100000, [
            ['text' => (string) $slide['eyebrow'], 'size' => 1300, 'bold' => true, 'color' => $palette['accent'], 'spaceAfter' => 14],
            ['text' => (string) $slide['title'], 'size' => 3800, 'bold' => true, 'color' => $palette['text'], 'spaceAfter' => 12],
            ['text' => (string) $slide['subtitle'], 'size' => 1600, 'bold' => false, 'color' => $palette['muted']],
        ]);

        $shapes[] = $this->rectShapeXml($id, 'CoverDivider', self::MARGIN_X, 2950000, self::USABLE_W, 25000, $palette['border']);

        $summary = $slide['summary'] ?? [];
        $totalKpis = (int) ($summary['total_kpis'] ?? 0);
        $hits = (int) ($summary['hits'] ?? 0);
        $misses = (int) ($summary['misses'] ?? 0);
        $hitRate = (float) ($summary['hit_rate'] ?? 0);

        $gap = 240000;
        $cardW = (int) floor((self::USABLE_W - (3 * $gap)) / 4);
        $cards = [
            ['TOTAL KPI TRACKED', number_format($totalKpis), '8 PIC Sections', $palette['tblHeaderBg']],
            ['TARGET ACHIEVED', number_format($hits), 'Meeting or above target', '10B981'],
            ['BELOW TARGET', number_format($misses), 'Requires follow-up action', $misses > 0 ? 'EF4444' : '10B981'],
            ['OVERALL HIT RATE', $hitRate.'%', $totalKpis > 0 ? "{$hits} of ".max(1, (int) ($summary['evaluated'] ?? $totalKpis)).' evaluated' : 'Pending data', $hitRate >= 85 ? '10B981' : ($hitRate >= 70 ? 'F59E0B' : 'EF4444')],
        ];

        foreach ($cards as $cIdx => [$lbl, $val, $sub, $topCol]) {
            $cx = self::MARGIN_X + ($cIdx * ($cardW + $gap));
            $shapes = array_merge($shapes, $this->kpiCardXml($id, $cx, 3350000, $cardW, 1750000, $lbl, $val, $sub, $topCol, $palette));
        }

        $shapes[] = $this->rectShapeXml($id, 'CoverBottomLine', self::MARGIN_X, 6220000, self::USABLE_W, 15000, $palette['border']);
        $reviewLabel = (string) ($slide['reviewLabel'] ?? 'Management Monthly Review');
        $shapes[] = $this->textBoxXml($id, 'CoverMetaLeft', self::MARGIN_X, 6300000, 7500000, 320000, [
            ['text' => $reviewLabel.'  •  Theme: '.$slide['themeName'].'  •  Generated '.now()->format('d M Y H:i'), 'size' => 1000, 'color' => $palette['muted']],
        ]);
        $shapes[] = $this->textBoxXml($id, 'CoverSlideNum', self::SLIDE_W - self::MARGIN_X - 2000000, 6300000, 2000000, 320000, [
            ['text' => "Slide {$slideNum} / {$totalSlides}", 'size' => 1000, 'bold' => true, 'color' => $palette['muted'], 'align' => 'r'],
        ]);

        return $shapes;
    }

    /** @return array<int, string> */
    private function renderClosingSlide(
        int &$id,
        array $slide,
        int $slideNum,
        int $totalSlides,
        array $palette,
        ?string $logoRelId,
        float $logoRatio
    ): array {
        $shapes = [];
        $shapes[] = $this->rectShapeXml($id, 'ClosingTopBar', 0, 0, self::SLIDE_W, 140000, $palette['accent']);
        $shapes[] = $this->rectShapeXml($id, 'ClosingBottomBar', 0, self::SLIDE_H - 120000, self::SLIDE_W, 120000, $palette['tblHeaderBg']);

        if ($logoRelId !== null) {
            [$logoW, $logoH] = $this->fitLogoSize($logoRatio, 540000, 1900000);
            $shapes[] = $this->logoPicXml($id, $logoRelId, (int) floor((self::SLIDE_W - $logoW) / 2), 1400000, $logoW, $logoH);
        }

        $shapes[] = $this->textBoxXml($id, 'ClosingText', self::MARGIN_X, 2350000, self::USABLE_W, 2400000, [
            ['text' => (string) $slide['title'], 'size' => 4400, 'bold' => true, 'color' => $palette['text'], 'align' => 'ctr', 'spaceAfter' => 16],
            ['text' => (string) $slide['subtitle'], 'size' => 2000, 'bold' => true, 'color' => $palette['accent'], 'align' => 'ctr', 'spaceAfter' => 18],
            ['text' => 'Batam Aero Technic  •  Cluster Cabin Maintenance  •  '.$slide['monthLabel'].'  •  Scope: '.$slide['scopeText'], 'size' => 1200, 'color' => $palette['muted'], 'align' => 'ctr'],
        ]);

        $shapes[] = $this->textBoxXml($id, 'ClosingSlideNum', self::SLIDE_W - self::MARGIN_X - 2000000, 6280000, 2000000, 320000, [
            ['text' => "Slide {$slideNum} / {$totalSlides}", 'size' => 1000, 'bold' => true, 'color' => $palette['muted'], 'align' => 'r'],
        ]);

        return $shapes;
    }

    /** @return array<int, string> */
    private function renderChromeHeaderFooter(
        int &$id,
        array $slide,
        int $slideNum,
        int $totalSlides,
        array $palette,
        ?string $logoRelId,
        float $logoRatio
    ): array {
        $shapes = [];
        $shapes[] = $this->rectShapeXml($id, 'TopAccentBar', 0, 0, self::SLIDE_W, 100000, $palette['accent']);

        $titleW = self::USABLE_W;
        if ($logoRelId !== null) {
            [$logoW, $logoH] = $this->fitLogoSize($logoRatio, 380000, 1400000);
            $shapes[] = $this->logoPicXml($id, $logoRelId, self::SLIDE_W - self::MARGIN_X - $logoW, 210000, $logoW, $logoH);
            $titleW -= ($logoW + 250000);
        }

        $shapes[] = $this->textBoxXml($id, 'SlideHeader', self::MARGIN_X, 180000, $titleW, 880000, [
            ['text' => (string) ($slide['eyebrow'] ?? ''), 'size' => 1000, 'bold' => true, 'color' => $palette['accent'], 'spaceAfter' => 2],
            ['text' => (string) ($slide['title'] ?? ''), 'size' => 2100, 'bold' => true, 'color' => $palette['text'], 'spaceAfter' => 2],
            ['text' => (string) ($slide['subtitle'] ?? ''), 'size' => 1050, 'color' => $palette['muted']],
        ]);

        $shapes[] = $this->rectShapeXml($id, 'HeaderRule', self::MARGIN_X, 1100000, self::USABLE_W, 18000, $palette['border']);
        $shapes[] = $this->rectShapeXml($id, 'FooterRule', self::MARGIN_X, 6360000, self::USABLE_W, 12000, $palette['border']);

        $shapes[] = $this->textBoxXml($id, 'FooterLeft', self::MARGIN_X, 6410000, 5200000, 280000, [
            ['text' => 'Batam Aero Technic  •  Cluster Cabin Maintenance', 'size' => 950, 'color' => $palette['muted']],
        ]);
        $shapes[] = $this->textBoxXml($id, 'FooterCenter', 5750000, 6410000, 2800000, 280000, [
            ['text' => (string) ($slide['footerTitle'] ?? 'CBM Monthly Report'), 'size' => 950, 'color' => $palette['muted'], 'align' => 'ctr'],
        ]);
        $shapes[] = $this->textBoxXml($id, 'FooterRight', self::SLIDE_W - self::MARGIN_X - 2000000, 6410000, 2000000, 280000, [
            ['text' => "Slide {$slideNum} / {$totalSlides}", 'size' => 950, 'bold' => true, 'color' => $palette['muted'], 'align' => 'r'],
        ]);

        return $shapes;
    }

    /**
     * Slide 2: Production / Output Summary (Oct PDF Slide 4).
     *
     * @return array<int, string>
     */
    private function renderProductionSummaryBody(int &$id, array $slide, array $palette): array
    {
        $m = (int) ($slide['month'] ?? 1);
        $periodMode = (string) ($slide['periodMode'] ?? 'month');
        $report = $slide['report'] ?? [];
        $pack = $slide['pack'] ?? null;
        $div = $report['division_summary'] ?? [];

        $rows = [];
        if ($pack !== null && $periodMode === 'month') {
            $woM = $pack['wo_monthly']['months'][$m] ?? [];
            $nsM = $pack['nsrdi_monthly']['months'][$m] ?? [];
            $dmiM = $pack['dmi_monthly']['months'][$m] ?? [];
            $ictM = $pack['ict_monthly']['months'][$m] ?? [];
            $strM = $pack['stretcher_monthly'][$m] ?? [];
            $ppoM = $pack['ppo_monthly'][$m] ?? [];
            $gciM = $pack['gci_monthly'][$m] ?? [];
            $paintM = $pack['painting_monthly'][$m] ?? [];
            $lgtM = $pack['lgt_monthly'][$m] ?? [];

            $dciTot = 0;
            $dciCls = 0;
            $dceTot = 0;
            $dceCls = 0;
            foreach ($pack['dcie_by_aoc'] ?? [] as $dRow) {
                $dciTot += (int) ($dRow['dci_total'] ?? 0);
                $dciCls += (int) ($dRow['dci_closed'] ?? 0);
                $dceTot += (int) ($dRow['dce_total'] ?? 0);
                $dceCls += (int) ($dRow['dce_closed'] ?? 0);
            }
            $dciRate = $dciTot > 0 ? round(($dciCls / $dciTot) * 100, 1) : 0.0;
            $dceRate = $dceTot > 0 ? round(($dceCls / $dceTot) * 100, 1) : 0.0;

            $rows[] = $this->prodSummaryRow('Work Order WO', '> 95%', (int) ($woM['total_closed'] ?? 0).' cls', (float) ($woM['rate'] ?? 0), 95.0, '%', $palette);
            $rows[] = $this->prodSummaryRow('NSRDI CBM', '1,650', number_format((int) ($nsM['total_closed'] ?? 0)), (float) ($nsM['rate'] ?? 0), 100.0, 'count', $palette, (int) ($nsM['total_closed'] ?? 0) - 1650);
            $rows[] = $this->prodSummaryRow('Deferred Maintenance DMI', '> 95%', (int) ($dmiM['total_closed'] ?? 0).' cls', (float) ($dmiM['rate'] ?? 0), 95.0, '%', $palette);
            $rows[] = $this->prodSummaryRow('ICT Finding Closure', '> 98%', (int) ($ictM['closed'] ?? 0).' cls', (float) ($ictM['rate'] ?? 0), 98.0, '%', $palette);
            $rows[] = $this->prodSummaryRow('Stretcher Case', '>= 90%', (int) ($strM['completed'] ?? 0).'/'.(int) ($strM['total'] ?? 0), (float) ($strM['rate'] ?? 0), 90.0, '%', $palette);
            $rows[] = $this->prodSummaryRow('PPO Finding Closure', '100 A/C', (int) ($ppoM['closed'] ?? 0).' A/C', (float) ($ppoM['achv_pct'] ?? 0), 100.0, 'count', $palette, (int) ($ppoM['closed'] ?? 0) - 100);
            $rows[] = $this->prodSummaryRow('General Cleaning Interior GCI', '3,000 A/C', number_format((int) ($gciM['total'] ?? 0)), (float) ($gciM['achv_pct'] ?? 0), 100.0, 'count', $palette, (int) ($gciM['total'] ?? 0) - 3000);
            $rows[] = $this->prodSummaryRow('Deep Cleaning Interior DCI', '>= 93%', "{$dciCls}/{$dciTot}", $dciRate, 93.0, '%', $palette);
            $rows[] = $this->prodSummaryRow('Deep Cleaning Exterior DCE', '>= 93%', "{$dceCls}/{$dceTot}", $dceRate, 93.0, '%', $palette);
            $rows[] = $this->prodSummaryRow('Aircraft Painting KORHUB 7', '> 95%', (int) ($paintM['closed'] ?? 0).'/'.(int) ($paintM['total'] ?? 0), (float) ($paintM['rate'] ?? 0), 95.0, '%', $palette);
            $rows[] = $this->prodSummaryRow('Long Ground Time LGT', '>= 97%', (int) ($lgtM['closed'] ?? 0).'/'.(int) ($lgtM['total'] ?? 0), (float) ($lgtM['rate'] ?? 0), 97.0, '%', $palette);
        } else {
            // Period-accurate division summary (Quarterly, Yearly, or lightweight fallback)
            foreach ([
                ['Work Order WO', '> 95%', 95.0, $div['wo'] ?? []],
                ['NSRDI CBM', '> 95%', 95.0, $div['nsrdi_cbm'] ?? []],
                ['Deferred Maintenance DMI', '> 95%', 95.0, $div['dmi'] ?? []],
                ['Aircraft Cleaning AIEC', '>= 93%', 93.0, $div['aiec'] ?? []],
                ['Aircraft Painting KORHUB 7', '> 95%', 95.0, $div['painting'] ?? []],
                ['Long Ground Time LGT', '>= 97%', 97.0, $div['lgt'] ?? []],
            ] as [$name, $tgtStr, $threshold, $d]) {
                $tot = (int) ($d['total'] ?? 0);
                $cls = (int) ($d['closed'] ?? 0);
                $actualDisplay = $tot > 0 ? number_format($cls).'/'.number_format($tot) : number_format($cls);
                $rows[] = $this->prodSummaryRow($name, $tgtStr, $actualDisplay, (float) ($d['rate'] ?? 0), $threshold, '%', $palette);
            }
        }

        $colW = [2850000, 1250000, 1250000, 1350000, 1250000, 3142000]; // sum = 11,092,000

        return [
            $this->tableXml(
                $id,
                'ProductionSummaryTable',
                self::MARGIN_X,
                1220000,
                self::USABLE_W,
                4920000,
                $colW,
                ['PRODUCTION / OUTPUT', 'TARGET', 'ACTUAL', 'ACHIEVEMENT', 'GAP', 'ACTION'],
                $rows,
                null,
                ['l', 'ctr', 'r', 'ctr', 'r', 'ctr'],
                $palette,
                950,
                360000,
                380000
            ),
        ];
    }

    /** @return array<int, mixed> */
    private function prodSummaryRow(
        string $label,
        string $targetStr,
        string $actualStr,
        float $achvPct,
        float $threshold,
        string $mode,
        array $palette,
        ?int $countGap = null
    ): array {
        $hasVolume = ! str_starts_with($actualStr, '0/') && $actualStr !== '0' && $actualStr !== '0 cls' && $actualStr !== '0 A/C';
        if (! $hasVolume && $achvPct <= 0.0) {
            return [
                $label,
                $targetStr,
                $actualStr,
                ['text' => '-', 'fg' => $palette['muted']],
                ['text' => '-', 'fg' => $palette['muted']],
                ['text' => 'Pending Data', 'fg' => $palette['muted']],
            ];
        }

        $isHit = $achvPct >= $threshold;
        $achvCell = $isHit
            ? ['text' => $achvPct.'%', 'bg' => $palette['hitBg'], 'fg' => $palette['hitFg'], 'bold' => true]
            : ($achvPct >= ($threshold - 10)
                ? ['text' => $achvPct.'%', 'bg' => $palette['warnBg'], 'fg' => $palette['warnFg'], 'bold' => true]
                : ['text' => $achvPct.'%', 'bg' => $palette['missBg'], 'fg' => $palette['missFg'], 'bold' => true]);

        if ($mode === 'count' && $countGap !== null) {
            $gapStr = $countGap >= 0 ? '+'.number_format($countGap) : number_format($countGap);
        } else {
            $diff = round($achvPct - $threshold, 1);
            $gapStr = $diff >= 0 ? '+'.$diff.'%' : $diff.'%';
        }

        $actionCell = $isHit
            ? ['text' => 'Maintain Consistency', 'bg' => $palette['hitBg'], 'fg' => $palette['hitFg'], 'bold' => true]
            : ['text' => 'Escalate & Close Gap', 'bg' => $palette['missBg'], 'fg' => $palette['missFg'], 'bold' => true];

        return [$label, $targetStr, $actualStr, $achvCell, $gapStr, $actionCell];
    }

    /** @return array<int, string> */
    private function renderOverviewBody(int &$id, array $slide, array $palette): array
    {
        $shapes = [];
        $sections = $slide['sections'] ?? [];
        $offset = (int) ($slide['offset'] ?? 0);

        $rows = [];
        $barItems = [];
        $totKpis = $totHits = $totMisses = 0;

        foreach ($sections as $idx => $sec) {
            $t = (int) ($sec['total'] ?? 0);
            $h = (int) ($sec['hits'] ?? 0);
            $m = (int) ($sec['misses'] ?? 0);
            $eval = $h + $m;
            $rate = $eval > 0 ? round(($h / $eval) * 100, 1) : 0.0;

            $totKpis += $t;
            $totHits += $h;
            $totMisses += $m;

            $rateCell = $eval > 0 ? $this->rateCell($rate, $palette) : ['text' => '-', 'fg' => $palette['muted']];
            $rows[] = [
                (string) ($offset + $idx + 1),
                (string) ($sec['name'] ?? '-'),
                (string) $t,
                ['text' => (string) $h, 'bg' => $h > 0 ? $palette['hitBg'] : null, 'fg' => $h > 0 ? $palette['hitFg'] : $palette['muted'], 'bold' => $h > 0],
                ['text' => (string) $m, 'bg' => $m > 0 ? $palette['missBg'] : null, 'fg' => $m > 0 ? $palette['missFg'] : $palette['muted'], 'bold' => $m > 0],
                $rateCell,
            ];

            $barItems[] = [
                'label' => $this->truncate((string) ($sec['name'] ?? '-'), 24),
                'pct' => $eval > 0 ? $rate : 0.0,
                'display' => $eval > 0 ? $rate.'%' : 'N/A',
            ];
        }

        if ($rows === []) {
            $rows[] = ['1', 'No KPI section data available', '0', '0', '0', '-'];
        }

        $footer = null;
        if (! empty($slide['isLastChunk'])) {
            $summary = $slide['summary'] ?? [];
            $fTot = (int) ($summary['total_kpis'] ?? $totKpis);
            $fHits = (int) ($summary['hits'] ?? $totHits);
            $fMiss = (int) ($summary['misses'] ?? $totMisses);
            $fRate = (float) ($summary['hit_rate'] ?? (($fHits + $fMiss) > 0 ? round(($fHits / ($fHits + $fMiss)) * 100, 1) : 0.0));
            $footer = ['', 'TOTAL OVERALL', (string) $fTot, (string) $fHits, (string) $fMiss, $fRate.'%'];
        }

        $colW = [520000, 3230000, 720000, 720000, 760000, 900000];
        $shapes[] = $this->tableXml(
            $id,
            'OverviewTable',
            self::MARGIN_X,
            1280000,
            6850000,
            4750000,
            $colW,
            ['NO', 'KPI CATEGORY', 'TOTAL', 'HITS', 'MISSES', 'HIT RATE'],
            $rows,
            $footer,
            ['ctr', 'l', 'r', 'r', 'r', 'ctr'],
            $palette,
            1000,
            370000,
            360000
        );

        $shapes = array_merge($shapes, $this->horizontalBarChartXml(
            $id,
            self::MARGIN_X + 7092000,
            1280000,
            4000000,
            4750000,
            'Section Hit Rate %',
            $barItems,
            $palette
        ));

        return $shapes;
    }

    /**
     * Oct PDF Slides 5, 7, 10: Quarterly Achievement (Q1-Q4 + SUM) + 12-Month (JAN-DEC) Table.
     *
     * @return array<int, string>
     */
    private function renderMonthlyProductionMatrixBody(int &$id, array $slide, array $palette): array
    {
        $shapes = [];
        $activeMonth = (int) ($slide['month'] ?? 12);
        $kind = (string) ($slide['kind'] ?? 'wo');
        $data = $slide['data'] ?? [];
        $months = $data['months'] ?? [];
        $quarters = $data['quarters'] ?? [];

        // 1. Top Quarterly Achievement Table
        $qClosedRow = ['CLOSED / ACTUAL'];
        $qPctRow = ['PERCENTAGE'];
        $qStatusRow = ['STATUS'];
        foreach (['Q1', 'Q2', 'Q3', 'Q4', 'SUM'] as $qk) {
            $q = $quarters[$qk] ?? ['closed' => 0, 'rate' => 0.0, 'status' => '-'];
            $qClosedRow[] = number_format((int) ($q['closed'] ?? 0));
            $qPctRow[] = ($q['status'] ?? '-') !== '-' ? ($q['rate'] ?? 0).'%' : '-';
            $st = (string) ($q['status'] ?? '-');
            $qStatusRow[] = $st === 'HITS'
                ? ['text' => 'HITS', 'bg' => $palette['hitBg'], 'fg' => $palette['hitFg'], 'bold' => true]
                : ($st === 'MISSES'
                    ? ['text' => 'MISSES', 'bg' => $palette['missBg'], 'fg' => $palette['missFg'], 'bold' => true]
                    : ['text' => '-', 'fg' => $palette['muted']]);
        }

        $qColW = [2192000, 1780000, 1780000, 1780000, 1780000, 1780000]; // sum = 11,092,000
        $shapes[] = $this->tableXml(
            $id,
            'QuarterlyTable',
            self::MARGIN_X,
            1220000,
            self::USABLE_W,
            1420000,
            $qColW,
            ['QUARTERLY ROLLUP', 'Q1 JAN–MAR', 'Q2 APR–JUN', 'Q3 JUL–SEP', 'Q4 OCT–DEC', 'SUM YTD'],
            [$qClosedRow, $qPctRow, $qStatusRow],
            null,
            ['l', 'ctr', 'ctr', 'ctr', 'ctr', 'ctr'],
            $palette,
            950,
            340000,
            340000
        );

        // 2. Main 12-Month (JAN-DEC) Breakdown Table
        if ($kind === 'nsrdi') {
            $rowDefs = [
                ['target', 'TARGET', 'int', false],
                ['deploy_dja', 'DEPLOY DJA', 'int', false],
                ['closed_dja', 'CLOSED DJA R01', 'int', false],
                ['closed_unplanned', 'CLOSED UNPLANNED', 'int', false],
                ['total_closed', 'TOTAL CLOSED', 'int', true],
                ['rate', 'ACHIEVEMENT %', 'pct', true],
            ];
            $threshold = 95.0;
        } elseif ($kind === 'dmi') {
            $rowDefs = [
                ['deploy_dja', 'DEPLOY DJA', 'int', false],
                ['closed_dja', 'CLOSED DJA', 'int', false],
                ['closed_unplanned', 'CLOSED UNPLANNED', 'int', false],
                ['total_closed', 'TOTAL CLOSED', 'int', true],
                ['remaining_dja', 'REMAINING DJA', 'int', false],
                ['rate', 'ACHIEVEMENT %', 'pct', true],
            ];
            $threshold = 95.0;
        } else {
            $rowDefs = [
                ['deploy_dja', 'DEPLOY DJA', 'int', false],
                ['closed_dja', 'CLOSED DJA', 'int', false],
                ['closed_unplanned', 'CLOSED UNPLANNED', 'int', false],
                ['total_closed', 'TOTAL CLOSED', 'int', true],
                ['rate', 'ACHIEVEMENT %', 'pct', true],
            ];
            $threshold = 95.0;
        }

        $tableRows = [];
        foreach ($rowDefs as [$key, $label, $fmt, $boldRow]) {
            $row = [$label];
            $sumVal = 0;
            foreach (range(1, 12) as $m) {
                if ($m > $activeMonth) {
                    $row[] = '';

                    continue;
                }
                $val = $months[$m][$key] ?? 0;
                if ($fmt === 'pct') {
                    $hasDenom = (int) ($months[$m]['deploy_dja'] ?? ($months[$m]['target'] ?? 0)) > 0;
                    $row[] = $hasDenom
                        ? $this->thresholdCell((float) $val, $threshold, $palette)
                        : ['text' => '-', 'fg' => $palette['muted']];
                } else {
                    $sumVal += (int) $val;
                    $row[] = $boldRow ? ['text' => number_format((int) $val), 'bold' => true] : number_format((int) $val);
                }
            }
            if ($fmt === 'pct') {
                $row[] = ['text' => ($quarters['SUM']['rate'] ?? 0).'%', 'bold' => true];
            } else {
                $row[] = ['text' => number_format($sumVal), 'bold' => true];
            }
            $tableRows[] = $row;
        }

        $shapes[] = $this->tableXml(
            $id,
            'MonthlyTrendTable',
            self::MARGIN_X,
            2840000,
            self::USABLE_W,
            3200000,
            $this->janDecColWidths(),
            array_merge(['METRIC'], self::MONTH_LABELS, ['TOTAL']),
            $tableRows,
            null,
            array_merge(['l'], array_fill(0, 13, 'r')),
            $palette,
            850,
            360000,
            420000
        );

        return $shapes;
    }

    /**
     * Oct PDF Slides 6 & 8: Station Breakdown (DJA R01 Deploy/Closed/Open vs Unplanned).
     *
     * @return array<int, string>
     */
    private function renderStationDjaTableBody(int &$id, array $slide, array $palette): array
    {
        $rows = [];
        foreach ($slide['rows'] ?? [] as $r) {
            $rows[] = [
                (string) $r['station'],
                (string) $r['korhub'],
                number_format((int) $r['dja_deploy']),
                number_format((int) $r['dja_closed']),
                (int) $r['dja_open'] > 0
                    ? ['text' => number_format((int) $r['dja_open']), 'bg' => $palette['missBg'], 'fg' => $palette['missFg'], 'bold' => true]
                    : '0',
                number_format((int) $r['unplanned']),
                number_format((int) $r['total_deploy']),
                number_format((int) $r['total_closed']),
                $this->rateCell((float) $r['rate'], $palette),
            ];
        }

        $footer = null;
        if (! empty($slide['isLast'])) {
            $all = $slide['allRows'] ?? ($slide['rows'] ?? []);
            $dDep = $dCls = $dOpn = $unp = $tDep = $tCls = 0;
            foreach ($all as $r) {
                $dDep += (int) $r['dja_deploy'];
                $dCls += (int) $r['dja_closed'];
                $dOpn += (int) $r['dja_open'];
                $unp += (int) $r['unplanned'];
                $tDep += (int) $r['total_deploy'];
                $tCls += (int) $r['total_closed'];
            }
            $totRate = $tDep > 0 ? round(($tCls / $tDep) * 100, 1).'%' : '0%';
            $footer = ['TOTAL', 'ALL STATIONS', number_format($dDep), number_format($dCls), number_format($dOpn), number_format($unp), number_format($tDep), number_format($tCls), $totRate];
        }

        $colW = [950000, 1850000, 1150000, 1150000, 1080000, 1150000, 1250000, 1250000, 1262000]; // sum = 11,092,000

        return [
            $this->tableXml(
                $id,
                'StationDjaTable',
                self::MARGIN_X,
                1240000,
                self::USABLE_W,
                4860000,
                $colW,
                ['STATION', 'KORHUB', 'DJA DEPLOY', 'DJA CLOSED', 'DJA OPEN', 'UNPLANNED', 'TOT DEPLOY', 'TOT CLOSED', '%'],
                $rows,
                $footer,
                ['ctr', 'l', 'r', 'r', 'r', 'r', 'r', 'r', 'ctr'],
                $palette,
                920,
                360000,
                350000
            ),
        ];
    }

    /**
     * Oct PDF Slide 11: ICT Finding Closure (Quarterly + JAN-DEC by AOC).
     *
     * @return array<int, string>
     */
    private function renderIctProductionBody(int &$id, array $slide, array $palette): array
    {
        $shapes = [];
        $activeMonth = (int) ($slide['month'] ?? 12);
        $data = $slide['data'] ?? [];
        $months = $data['months'] ?? [];
        $quarters = $data['quarters'] ?? [];

        $qClosed = ['TOTAL CLOSED'];
        $qPct = ['PERCENTAGE'];
        foreach (['Q1', 'Q2', 'Q3', 'Q4', 'SUM'] as $qk) {
            $q = $quarters[$qk] ?? ['closed' => 0, 'rate' => 0.0, 'status' => '-'];
            $qClosed[] = number_format((int) $q['closed']);
            $qPct[] = $q['status'] !== '-' ? $q['rate'].'%' : '-';
        }

        $qColW = [2192000, 1780000, 1780000, 1780000, 1780000, 1780000];
        $shapes[] = $this->tableXml(
            $id,
            'IctQuarterlyTable',
            self::MARGIN_X,
            1220000,
            self::USABLE_W,
            1100000,
            $qColW,
            ['QUARTERLY ROLLUP', 'Q1 JAN–MAR', 'Q2 APR–JUN', 'Q3 JUL–SEP', 'Q4 OCT–DEC', 'SUM YTD'],
            [$qClosed, $qPct],
            null,
            ['l', 'ctr', 'ctr', 'ctr', 'ctr', 'ctr'],
            $palette,
            950,
            340000,
            340000
        );

        $rowsConfig = [
            ['TOTAL DEPLOY', fn ($c) => $c['deploy'] ?? 0, 'int', true],
            ['TOTAL CLOSED', fn ($c) => $c['closed'] ?? 0, 'int', true],
            ['LION AIR JT', fn ($c) => $c['aocs']['JT'] ?? 0, 'int', false],
            ['WINGS AIR IW', fn ($c) => $c['aocs']['IW'] ?? 0, 'int', false],
            ['BATIK AIR ID', fn ($c) => $c['aocs']['ID'] ?? 0, 'int', false],
            ['SUPER AIR JET IU', fn ($c) => $c['aocs']['IU'] ?? 0, 'int', false],
            ['SL / OD / OTHER', fn ($c) => ($c['aocs']['SL'] ?? 0) + ($c['aocs']['OD'] ?? 0) + ($c['aocs']['OTHER'] ?? 0), 'int', false],
            ['CLOSURE RATE %', fn ($c) => $c['rate'] ?? 0.0, 'pct', true],
        ];

        $tableRows = [];
        foreach ($rowsConfig as [$lbl, $getter, $fmt, $bold]) {
            $row = [$lbl];
            $sum = 0;
            foreach (range(1, 12) as $m) {
                if ($m > $activeMonth) {
                    $row[] = '';

                    continue;
                }
                $c = $months[$m] ?? [];
                $v = $getter($c);
                if ($fmt === 'pct') {
                    $row[] = ($c['deploy'] ?? 0) > 0
                        ? $this->thresholdCell((float) $v, 98.0, $palette)
                        : ['text' => '-', 'fg' => $palette['muted']];
                } else {
                    $sum += (int) $v;
                    $row[] = $bold ? ['text' => number_format((int) $v), 'bold' => true] : number_format((int) $v);
                }
            }
            $row[] = $fmt === 'pct'
                ? ['text' => ($quarters['SUM']['rate'] ?? 0).'%', 'bold' => true]
                : ['text' => number_format($sum), 'bold' => true];
            $tableRows[] = $row;
        }

        $shapes[] = $this->tableXml(
            $id,
            'IctMonthlyTable',
            self::MARGIN_X,
            2460000,
            self::USABLE_W,
            3720000,
            $this->janDecColWidths(),
            array_merge(['ICT METRIC / AOC'], self::MONTH_LABELS, ['TOTAL']),
            $tableRows,
            null,
            array_merge(['l'], array_fill(0, 13, 'r')),
            $palette,
            850,
            340000,
            390000
        );

        return $shapes;
    }

    /**
     * Oct PDF Slides 12-13: PPO Finding Closure (AOC + JAN-DEC) & Stretcher Case (JAN-DEC).
     *
     * @return array<int, string>
     */
    private function renderPpoStretcherBody(int &$id, array $slide, array $palette): array
    {
        $shapes = [];
        $activeMonth = (int) ($slide['month'] ?? 12);
        $ppoMonthly = $slide['ppoMonthly'] ?? [];
        $ppoByAoc = $slide['ppoByAoc'] ?? [];
        $stretcherMonthly = $slide['stretcherMonthly'] ?? [];

        // Top: PPO by AOC Table
        $ppoRows = [];
        $sumCls = $sumOpn = $sumOvd = $sumTot = 0;
        foreach ($ppoByAoc as $r) {
            $tot = (int) $r['total'];
            $cls = (int) $r['closed'];
            $opn = (int) $r['open'];
            $ovd = (int) $r['overdue'];
            $pct = $tot > 0 ? round(($cls / $tot) * 100, 1) : 0.0;
            $sumCls += $cls;
            $sumOpn += $opn;
            $sumOvd += $ovd;
            $sumTot += $tot;

            $ppoRows[] = [
                (string) $r['aoc'],
                number_format($cls),
                number_format($opn),
                $ovd > 0 ? ['text' => number_format($ovd), 'bg' => $palette['missBg'], 'fg' => $palette['missFg'], 'bold' => true] : '0',
                number_format($tot),
                $this->rateCell($pct, $palette),
            ];
        }
        if ($ppoRows === []) {
            $ppoRows[] = ['ALL AOC', '0', '0', '0', '0', '-'];
        }
        $ppoTotPct = $sumTot > 0 ? round(($sumCls / $sumTot) * 100, 1).'%' : '-';
        $ppoColW = [1800000, 1850000, 1850000, 1850000, 1850000, 1892000];
        $shapes[] = $this->tableXml(
            $id,
            'PpoAocTable',
            self::MARGIN_X,
            1220000,
            self::USABLE_W,
            2450000,
            $ppoColW,
            ['PPO AOC', 'CLOSED', 'OPEN', 'OVERDUE', 'TOTAL', 'CLOSURE %'],
            $ppoRows,
            ['TOTAL PPO TARGET 100 A/C', number_format($sumCls), number_format($sumOpn), number_format($sumOvd), number_format($sumTot), $ppoTotPct],
            ['l', 'r', 'r', 'r', 'r', 'ctr'],
            $palette,
            900,
            320000,
            270000
        );

        // Bottom: PPO & Stretcher 12-Month (JAN-DEC) Combined Trend
        $ppoClosedRow = ['PPO CLOSED A/C'];
        $strTotRow = ['STRETCHER TOTAL'];
        $strDelRow = ['STRETCHER DELAY/OPEN'];
        $strRateRow = ['STRETCHER ON-TIME %'];
        $sPpo = $sStrTot = $sStrDel = $sStrCmp = 0;

        foreach (range(1, 12) as $m) {
            if ($m > $activeMonth) {
                $ppoClosedRow[] = '';
                $strTotRow[] = '';
                $strDelRow[] = '';
                $strRateRow[] = '';

                continue;
            }
            $pc = (int) ($ppoMonthly[$m]['closed'] ?? 0);
            $st = (int) ($stretcherMonthly[$m]['total'] ?? 0);
            $sd = (int) ($stretcherMonthly[$m]['delayed'] ?? 0);
            $sc = (int) ($stretcherMonthly[$m]['completed'] ?? 0);
            $sr = (float) ($stretcherMonthly[$m]['rate'] ?? 0.0);

            $sPpo += $pc;
            $sStrTot += $st;
            $sStrDel += $sd;
            $sStrCmp += $sc;

            $ppoClosedRow[] = number_format($pc);
            $strTotRow[] = number_format($st);
            $strDelRow[] = $sd > 0 ? ['text' => number_format($sd), 'bg' => $palette['missBg'], 'fg' => $palette['missFg'], 'bold' => true] : '0';
            $strRateRow[] = $st > 0 ? $this->thresholdCell($sr, 90.0, $palette) : ['text' => '-', 'fg' => $palette['muted']];
        }

        $ppoClosedRow[] = ['text' => number_format($sPpo), 'bold' => true];
        $strTotRow[] = ['text' => number_format($sStrTot), 'bold' => true];
        $strDelRow[] = ['text' => number_format($sStrDel), 'bold' => true];
        $strRateRow[] = $sStrTot > 0 ? round(($sStrCmp / $sStrTot) * 100, 1).'%' : '-';

        $shapes[] = $this->tableXml(
            $id,
            'PpoStretcherTrend',
            self::MARGIN_X,
            3950000,
            self::USABLE_W,
            2150000,
            $this->janDecColWidths(),
            array_merge(['MONTHLY TREND'], self::MONTH_LABELS, ['TOTAL']),
            [$ppoClosedRow, $strTotRow, $strDelRow, $strRateRow],
            null,
            array_merge(['l'], array_fill(0, 13, 'r')),
            $palette,
            850,
            330000,
            360000
        );

        return $shapes;
    }

    /**
     * Oct PDF Slide 14: General Cleaning Interior (JAN-DEC + AOC x Station Matrix).
     *
     * @return array<int, string>
     */
    private function renderGciProductionBody(int &$id, array $slide, array $palette): array
    {
        $shapes = [];
        $activeMonth = (int) ($slide['month'] ?? 12);
        $gciMonthly = $slide['gciMonthly'] ?? [];
        $gciMatrix = $slide['gciMatrix'] ?? [];

        // 1. JAN-DEC Achievement Strip
        $achvRow = ['GCI ACHIEVEMENT A/C'];
        $pctRow = ['TARGET % 3,000/MO'];
        $totGci = 0;
        foreach (range(1, 12) as $m) {
            if ($m > $activeMonth) {
                $achvRow[] = '';
                $pctRow[] = '';

                continue;
            }
            $cnt = (int) ($gciMonthly[$m]['total'] ?? 0);
            $pct = (float) ($gciMonthly[$m]['achv_pct'] ?? 0.0);
            $totGci += $cnt;
            $achvRow[] = number_format($cnt);
            $pctRow[] = $cnt > 0 ? $this->thresholdCell($pct, 100.0, $palette) : ['text' => '-', 'fg' => $palette['muted']];
        }
        $achvRow[] = ['text' => number_format($totGci), 'bold' => true];
        $pctRow[] = round(($totGci / max(1, $activeMonth * 3000)) * 100, 1).'%';

        $shapes[] = $this->tableXml(
            $id,
            'GciMonthlyTable',
            self::MARGIN_X,
            1220000,
            self::USABLE_W,
            1150000,
            $this->janDecColWidths(),
            array_merge(['GENERAL CLEANING'], self::MONTH_LABELS, ['TOTAL']),
            [$achvRow, $pctRow],
            null,
            array_merge(['l'], array_fill(0, 13, 'r')),
            $palette,
            850,
            340000,
            350000
        );

        // 2. AOC x Station Matrix
        $stations = $gciMatrix['stations'] ?? [];
        $aocs = $gciMatrix['aocs'] ?? MonthlyReportDataBuilder::AOC_ORDER;
        $cells = $gciMatrix['cells'] ?? [];

        if ($stations === []) {
            $stations = ['CGK', 'SUB', 'KNO', 'DPS', 'UPG'];
        }

        $headers = array_merge(['AOC'], $stations, ['TOTAL']);
        $staCount = count($stations);
        $firstW = 1400000;
        $totW = 1300000;
        $remW = self::USABLE_W - $firstW - $totW;
        $eachStaW = (int) floor($remW / $staCount);
        $colW = [$firstW];
        for ($i = 0; $i < $staCount; $i++) {
            $colW[] = ($i === $staCount - 1) ? ($remW - ($eachStaW * ($staCount - 1))) : $eachStaW;
        }
        $colW[] = $totW;

        $colTotals = array_fill_keys($stations, 0);
        $grand = 0;
        $matrixRows = [];
        foreach ($aocs as $aoc) {
            $row = [$aoc];
            $rSum = 0;
            foreach ($stations as $sta) {
                $val = (int) ($cells[$aoc][$sta] ?? 0);
                $row[] = $val > 0 ? number_format($val) : '-';
                $rSum += $val;
                $colTotals[$sta] += $val;
            }
            $grand += $rSum;
            $row[] = ['text' => number_format($rSum), 'bold' => true];
            $matrixRows[] = $row;
        }

        $footer = ['GRAND TOTAL'];
        foreach ($stations as $sta) {
            $footer[] = number_format($colTotals[$sta]);
        }
        $footer[] = number_format($grand);

        $shapes[] = $this->tableXml(
            $id,
            'GciAocStationMatrix',
            self::MARGIN_X,
            2550000,
            self::USABLE_W,
            3600000,
            $colW,
            $headers,
            $matrixRows,
            $footer,
            array_merge(['l'], array_fill(0, count($headers) - 1, 'r')),
            $palette,
            900,
            340000,
            330000
        );

        return $shapes;
    }

    /**
     * Oct PDF Slide 15: DCI & DCE Cleaning Production by AOC.
     *
     * @return array<int, string>
     */
    private function renderDcieProductionBody(int &$id, array $slide, array $palette): array
    {
        $rows = [];
        $sDc = $sDo = $sDt = $sEc = $sEo = $sEt = 0;
        foreach ($slide['rows'] ?? [] as $r) {
            $sDc += (int) $r['dci_closed'];
            $sDo += (int) $r['dci_open'];
            $sDt += (int) $r['dci_total'];
            $sEc += (int) $r['dce_closed'];
            $sEo += (int) $r['dce_open'];
            $sEt += (int) $r['dce_total'];

            $rows[] = [
                (string) $r['aoc'],
                number_format((int) $r['dci_closed']),
                number_format((int) $r['dci_open']),
                number_format((int) $r['dci_total']),
                $r['dci_total'] > 0 ? $this->thresholdCell((float) $r['dci_rate'], 93.0, $palette) : '-',
                number_format((int) $r['dce_closed']),
                number_format((int) $r['dce_open']),
                number_format((int) $r['dce_total']),
                $r['dce_total'] > 0 ? $this->thresholdCell((float) $r['dce_rate'], 93.0, $palette) : '-',
            ];
        }

        if ($rows === []) {
            $rows[] = ['ALL AOC', '0', '0', '0', '-', '0', '0', '0', '-'];
        }

        $footer = [
            'SUMMARY',
            number_format($sDc),
            number_format($sDo),
            number_format($sDt),
            $sDt > 0 ? round(($sDc / $sDt) * 100, 1).'%' : '-',
            number_format($sEc),
            number_format($sEo),
            number_format($sEt),
            $sEt > 0 ? round(($sEc / $sEt) * 100, 1).'%' : '-',
        ];

        $colW = [1692000, 1175000, 1175000, 1175000, 1175000, 1175000, 1175000, 1175000, 1175000];

        return [
            $this->tableXml(
                $id,
                'DcieAocTable',
                self::MARGIN_X,
                1280000,
                self::USABLE_W,
                4600000,
                $colW,
                ['AOC', 'DCI CLOSED', 'DCI OPEN', 'DCI TOTAL', 'DCI %', 'DCE CLOSED', 'DCE OPEN', 'DCE TOTAL', 'DCE %'],
                $rows,
                $footer,
                ['l', 'r', 'r', 'r', 'ctr', 'r', 'r', 'r', 'ctr'],
                $palette,
                950,
                380000,
                390000
            ),
        ];
    }

    /**
     * Aircraft Painting (KORHUB 7) & LGT 12-Month Trends.
     *
     * @return array<int, string>
     */
    private function renderPaintingLgtBody(int &$id, array $slide, array $palette): array
    {
        $shapes = [];
        $activeMonth = (int) ($slide['month'] ?? 12);
        $pMonthly = $slide['paintingMonthly'] ?? [];
        $lMonthly = $slide['lgtMonthly'] ?? [];

        $pRows = $this->buildJanDecRows($pMonthly, $activeMonth, [
            ['schedule', 'SCHEDULE DJA', 'int', false],
            ['unschedule', 'UNSCHEDULE', 'int', false],
            ['total', 'TOTAL PAINTING', 'int', true],
            ['closed', 'CLOSED', 'int', false],
            ['rate', 'CLOSURE %', 'pct', true, 95.0, 'total'],
        ], $palette);

        $shapes[] = $this->tableXml(
            $id,
            'PaintingMonthlyTable',
            self::MARGIN_X,
            1220000,
            self::USABLE_W,
            2450000,
            $this->janDecColWidths(),
            array_merge(['PAINTING KORHUB 7'], self::MONTH_LABELS, ['TOTAL']),
            $pRows,
            null,
            array_merge(['l'], array_fill(0, 13, 'r')),
            $palette,
            850,
            340000,
            360000
        );

        $lRows = $this->buildJanDecRows($lMonthly, $activeMonth, [
            ['total', 'TOTAL LGT TASKS', 'int', true],
            ['closed', 'CLOSED / CONDUCTED', 'int', false],
            ['open', 'OPEN / CANCEL', 'int', false],
            ['rate', 'COMPLETION % >=97%', 'pct', true, 97.0, 'total'],
        ], $palette);

        $shapes[] = $this->tableXml(
            $id,
            'LgtMonthlyTable',
            self::MARGIN_X,
            3900000,
            self::USABLE_W,
            2100000,
            $this->janDecColWidths(),
            array_merge(['LGT MONITORING'], self::MONTH_LABELS, ['TOTAL']),
            $lRows,
            null,
            array_merge(['l'], array_fill(0, 13, 'r')),
            $palette,
            850,
            340000,
            360000
        );

        return $shapes;
    }

    /**
     * Oct PDF Slides 22-23: PN Investigation (<3d) & Routine Surveillance.
     *
     * @return array<int, string>
     */
    private function renderGrowthPnSurvBody(int &$id, array $slide, array $palette): array
    {
        $shapes = [];
        $activeMonth = (int) ($slide['month'] ?? 12);
        $pnMonths = $slide['pnData']['months'] ?? [];
        $survMonths = $slide['survMonthly'] ?? [];

        $pnRows = $this->buildJanDecRows($pnMonths, $activeMonth, [
            ['total', 'TOTAL INVESTIGATE', 'int', true],
            ['resolved', 'RESOLVED < 3 DAYS', 'int', false],
            ['remaining', 'REMAINING', 'int', false],
            ['overdue', 'OVERDUE > 3 DAYS', 'int', false],
            ['rate', 'RESOLUTION %', 'pct', true, 85.0, 'total'],
        ], $palette);

        $shapes[] = $this->tableXml(
            $id,
            'PnMonthlyTable',
            self::MARGIN_X,
            1220000,
            self::USABLE_W,
            2550000,
            $this->janDecColWidths(),
            array_merge(['PN INVESTIGATION'], self::MONTH_LABELS, ['TOTAL']),
            $pnRows,
            null,
            array_merge(['l'], array_fill(0, 13, 'r')),
            $palette,
            850,
            340000,
            370000
        );

        $survRows = $this->buildJanDecRows($survMonths, $activeMonth, [
            ['count', 'SURVEILLANCE EVENTS', 'int', true],
            ['progress_pct', 'PROGRESS % 2/MO', 'pct', true, 100.0, 'count'],
        ], $palette);

        $shapes[] = $this->tableXml(
            $id,
            'SurvMonthlyTable',
            self::MARGIN_X,
            4050000,
            self::USABLE_W,
            1500000,
            $this->janDecColWidths(),
            array_merge(['ROUTINE SURVEILLANCE'], self::MONTH_LABELS, ['TOTAL']),
            $survRows,
            null,
            array_merge(['l'], array_fill(0, 13, 'r')),
            $palette,
            850,
            340000,
            380000
        );

        return $shapes;
    }

    /**
     * Oct PDF Slides 28 & 31: DBI 12-Month & Document Accuracy per Station.
     *
     * @return array<int, string>
     */
    private function renderGrowthDbiDocBody(int &$id, array $slide, array $palette): array
    {
        $shapes = [];
        $activeMonth = (int) ($slide['month'] ?? 12);
        $dbiMonthly = $slide['dbiMonthly'] ?? [];
        $docStations = $slide['docStations'] ?? [];

        $dbiRows = $this->buildJanDecRows($dbiMonthly, $activeMonth, [
            ['aircraft', 'DBI AIRCRAFT AC', 'int', true],
            ['jobs', 'DBI JOBS', 'int', false],
            ['hours', 'ACTUAL MHRS', 'int', false],
            ['rate', 'TARGET % 65/MO', 'pct', true, 100.0, 'aircraft'],
        ], $palette);

        $shapes[] = $this->tableXml(
            $id,
            'DbiMonthlyTable',
            self::MARGIN_X,
            1220000,
            self::USABLE_W,
            1880000,
            $this->janDecColWidths(),
            array_merge(['DBI PRODUCTION'], self::MONTH_LABELS, ['TOTAL']),
            $dbiRows,
            null,
            array_merge(['l'], array_fill(0, 13, 'r')),
            $palette,
            850,
            320000,
            320000
        );

        $docRows = [];
        $sCmlR = $sNsrR = $sCmlM = $sNsrM = $sTot = 0;
        foreach (array_slice($docStations, 0, 7) as $r) {
            $sCmlR += (int) $r['cml_reported'];
            $sNsrR += (int) $r['nsrdi_reported'];
            $sCmlM += (int) $r['cml_missed'];
            $sNsrM += (int) $r['nsrdi_missed'];
            $sTot += (int) $r['total_reported'];

            $docRows[] = [
                (string) $r['station'],
                number_format((int) $r['cml_reported']),
                number_format((int) $r['nsrdi_reported']),
                number_format((int) $r['cml_missed']),
                number_format((int) $r['nsrdi_missed']),
                number_format((int) $r['total_reported']),
                $this->thresholdCell((float) $r['rate'], 90.0, $palette),
            ];
        }
        if ($docRows === []) {
            $docRows[] = ['No Document Accuracy logs', '0', '0', '0', '0', '0', '-'];
        }
        $sumMiss = $sCmlM + $sNsrM;
        $sumRate = $sTot > 0 ? round((($sTot - $sumMiss) / $sTot) * 100, 1).'%' : '-';
        $colW = [1550000, 1590000, 1590000, 1590000, 1590000, 1590000, 1592000];

        $shapes[] = $this->tableXml(
            $id,
            'DocAccuracyTable',
            self::MARGIN_X,
            3260000,
            self::USABLE_W,
            2850000,
            $colW,
            ['STATION', 'CML REPORTED', 'NSRDI REPORTED', 'CML MISSED', 'NSRDI MISSED', 'TOTAL DOCS', 'ACCURACY %'],
            $docRows,
            ['SUMMARY SHOWN', number_format($sCmlR), number_format($sNsrR), number_format($sCmlM), number_format($sNsrM), number_format($sTot), $sumRate],
            ['l', 'r', 'r', 'r', 'r', 'r', 'ctr'],
            $palette,
            900,
            320000,
            270000
        );

        return $shapes;
    }

    /**
     * Oct PDF Slides 36-37: Mandatory Training & Type Rating (JAN-DEC).
     *
     * @return array<int, string>
     */
    private function renderOrgTrainingBody(int &$id, array $slide, array $palette): array
    {
        $shapes = [];
        $activeMonth = (int) ($slide['month'] ?? 12);
        $tr = $slide['trainingMonthly'] ?? [];

        $mandatoryRows = $this->buildJanDecRows($tr, $activeMonth, [
            ['sms', 'RECURRENT SMS', 'int', false],
            ['hf', 'RECURRENT HF', 'int', false],
            ['mandatory_total', 'MANDATORY TOTAL', 'int', true],
            ['mandatory_pct', 'ACHV % 20/MO', 'pct', true, 100.0, 'mandatory_total'],
        ], $palette);

        $shapes[] = $this->tableXml(
            $id,
            'MandatoryTrainingTable',
            self::MARGIN_X,
            1240000,
            self::USABLE_W,
            2150000,
            $this->janDecColWidths(),
            array_merge(['MANDATORY TRAINING'], self::MONTH_LABELS, ['TOTAL']),
            $mandatoryRows,
            null,
            array_merge(['l'], array_fill(0, 13, 'r')),
            $palette,
            850,
            340000,
            370000
        );

        $typeRows = $this->buildJanDecRows($tr, $activeMonth, [
            ['type_rating', 'TYPE RATING LEVEL II', 'int', true],
            ['type_rating_pct', 'ACHV % 15/MO', 'pct', true, 100.0, 'type_rating'],
        ], $palette);

        $shapes[] = $this->tableXml(
            $id,
            'TypeRatingTable',
            self::MARGIN_X,
            3750000,
            self::USABLE_W,
            1500000,
            $this->janDecColWidths(),
            array_merge(['CBM TYPE RATING'], self::MONTH_LABELS, ['TOTAL']),
            $typeRows,
            null,
            array_merge(['l'], array_fill(0, 13, 'r')),
            $palette,
            850,
            340000,
            390000
        );

        return $shapes;
    }

    /**
     * Oct PDF Slides 38-40: Personnel KPI 12-Month Matrix (JAN-DEC) across all sections.
     *
     * @return array<int, string>
     */
    private function renderPersonnelKpiMatrixBody(int &$id, array $slide, array $palette): array
    {
        $activeMonth = (int) ($slide['month'] ?? 12);
        $rows = [];

        foreach ($slide['rows'] ?? [] as $item) {
            $secName = (string) ($item['section'] ?? '-');
            $kpi = $item['kpi'] ?? [];
            $unit = (string) ($kpi['unit'] ?? 'count');
            $targetStr = $this->formatValue((float) ($kpi['target'] ?? 0), $unit);

            $row = [
                $this->truncate($secName, 20),
                $this->truncate((string) ($kpi['name'] ?? '-'), 34),
                $targetStr,
            ];

            foreach (range(1, 12) as $m) {
                if ($m > $activeMonth) {
                    $row[] = '';

                    continue;
                }
                $c = $kpi['months'][$m] ?? ['value' => null, 'status' => null];
                $v = $c['value'] ?? null;
                if ($v === null) {
                    $row[] = ['text' => '-', 'fg' => $palette['muted']];

                    continue;
                }
                $disp = $this->formatValue((float) $v, $unit);
                $st = (string) ($c['status'] ?? '');
                if ($st === 'HITS') {
                    $row[] = ['text' => $disp, 'bg' => $palette['hitBg'], 'fg' => $palette['hitFg'], 'bold' => true];
                } elseif ($st === 'MISSES') {
                    $row[] = ['text' => $disp, 'bg' => $palette['missBg'], 'fg' => $palette['missFg'], 'bold' => true];
                } else {
                    $row[] = $disp;
                }
            }

            $ytdVal = $kpi['ytd']['value'] ?? null;
            $row[] = $ytdVal !== null ? ['text' => $this->formatValue((float) $ytdVal, $unit), 'bold' => true] : '-';
            $rows[] = $row;
        }

        // 16 cols summing strictly to 11,092,000
        $colW = array_merge([1620000, 2252000, 740000], array_fill(0, 12, 480000), [720000]);

        return [
            $this->tableXml(
                $id,
                'PersonnelKpiMatrix',
                self::MARGIN_X,
                1220000,
                self::USABLE_W,
                4920000,
                $colW,
                array_merge(['SECTION / PIC', 'KEY PRIORITY KPI', 'TARGET'], self::MONTH_LABELS, ['YTD']),
                $rows,
                null,
                array_merge(['l', 'l', 'r'], array_fill(0, 13, 'r')),
                $palette,
                800,
                360000,
                500000
            ),
        ];
    }

    /**
     * Oct PDF Slide 42 + Korhub 1-7: Manpower Utilization (JAN-DEC) & Korhub Closure Rate.
     *
     * @return array<int, string>
     */
    private function renderManpowerKorhubBody(int &$id, array $slide, array $palette): array
    {
        $shapes = [];
        $activeMonth = (int) ($slide['month'] ?? 12);
        $mp = $slide['manpowerMonthly'] ?? [];
        $korhubRows = $slide['korhubRows'] ?? [];

        // Top: Manpower Utilization JAN-DEC
        $availRow = ['MHRS AVAILABLE'];
        $usedRow = ['MHRS USED'];
        $pctRow = ['UTILIZATION % >80%'];
        $sAvail = $sUsed = 0.0;
        foreach (range(1, 12) as $m) {
            if ($m > $activeMonth) {
                $availRow[] = '';
                $usedRow[] = '';
                $pctRow[] = '';

                continue;
            }
            $av = (float) ($mp[$m]['avail'] ?? 0);
            $us = (float) ($mp[$m]['used'] ?? 0);
            $pc = (float) ($mp[$m]['pct'] ?? 0);
            $sAvail += $av;
            $sUsed += $us;

            $availRow[] = $av > 0 ? number_format((int) round($av)) : '0';
            $usedRow[] = $us > 0 ? number_format((int) round($us)) : '0';
            $pctRow[] = $av > 0 ? $this->thresholdCell($pc, 80.0, $palette) : ['text' => '-', 'fg' => $palette['muted']];
        }
        $availRow[] = ['text' => number_format((int) round($sAvail)), 'bold' => true];
        $usedRow[] = ['text' => number_format((int) round($sUsed)), 'bold' => true];
        $pctRow[] = $sAvail > 0 ? round(($sUsed / $sAvail) * 100, 1).'%' : '-';

        $shapes[] = $this->tableXml(
            $id,
            'ManpowerMonthlyTable',
            self::MARGIN_X,
            1220000,
            self::USABLE_W,
            1650000,
            $this->janDecColWidths(),
            array_merge(['MANPOWER UTILIZATION'], self::MONTH_LABELS, ['TOTAL']),
            [$availRow, $usedRow, $pctRow],
            null,
            array_merge(['l'], array_fill(0, 13, 'r')),
            $palette,
            850,
            320000,
            350000
        );

        // Bottom: Korhub 1-7 Closure Table + Bar Chart
        if ($korhubRows !== []) {
            $tableRows = [];
            $barItems = [];
            $totWoC = $totWoT = $totNsC = $totNsT = 0;

            foreach ($korhubRows as $kr) {
                $totWoC += $kr['wo_c'];
                $totWoT += $kr['wo_t'];
                $totNsC += $kr['ns_c'];
                $totNsT += $kr['ns_t'];

                $tableRows[] = [
                    (string) $kr['label'],
                    "{$kr['wo_c']} / {$kr['wo_t']}",
                    $kr['wo_t'] > 0 ? $kr['wo_pct'].'%' : '-',
                    "{$kr['ns_c']} / {$kr['ns_t']}",
                    $kr['ns_t'] > 0 ? $kr['ns_pct'].'%' : '-',
                    $this->rateCell($kr['all_pct'], $palette),
                ];

                $barItems[] = [
                    'label' => $this->truncate((string) $kr['label'], 22),
                    'pct' => $kr['all_pct'],
                    'display' => $kr['all_pct'].'%',
                ];
            }

            $allTot = $totWoT + $totNsT;
            $allCls = $totWoC + $totNsC;
            $footer = [
                'TOTAL KORHUB 1–7',
                "{$totWoC} / {$totWoT}",
                $totWoT > 0 ? round(($totWoC / $totWoT) * 100, 1).'%' : '-',
                "{$totNsC} / {$totNsT}",
                $totNsT > 0 ? round(($totNsC / $totNsT) * 100, 1).'%' : '-',
                $allTot > 0 ? round(($allCls / $allTot) * 100, 1).'%' : '-',
            ];

            $colW = [2550000, 1080000, 760000, 1080000, 760000, 820000];
            $shapes[] = $this->tableXml(
                $id,
                'KorhubClosureTable',
                self::MARGIN_X,
                3040000,
                7050000,
                3120000,
                $colW,
                ['KORHUB / AREA', 'WO CLS/TOT', 'WO %', 'NSRDI CLS/TOT', 'NSRDI %', 'OVERALL %'],
                $tableRows,
                $footer,
                ['l', 'ctr', 'r', 'ctr', 'r', 'ctr'],
                $palette,
                900,
                320000,
                300000
            );

            $shapes = array_merge($shapes, $this->horizontalBarChartXml(
                $id,
                self::MARGIN_X + 7292000,
                3040000,
                3800000,
                3120000,
                'Korhub Closure %',
                $barItems,
                $palette
            ));
        }

        return $shapes;
    }

    /** @return array<int, string> */
    private function renderKpiSectionBody(int &$id, array $slide, array $palette): array
    {
        $shapes = [];
        $stats = $slide['stats'] ?? ['total' => 0, 'evaluated' => 0, 'hits' => 0, 'misses' => 0, 'hit_rate' => 0];
        $periodMode = (string) ($slide['periodMode'] ?? 'month');
        $quarterNum = max(1, min(4, (int) ($slide['quarterNum'] ?? 1)));
        $month = (int) ($slide['month'] ?? 1);
        $prevMonth = $slide['prevMonth'] ?? null;
        $offset = (int) ($slide['offset'] ?? 0);

        $shapes[] = $this->rectShapeXml($id, 'SectionStrip', self::MARGIN_X, 1240000, self::USABLE_W, 440000, $palette['surfaceAlt'], $palette['border'], 9525, null, true);
        $stripText = sprintf(
            'SECTION SUMMARY   |   Total KPI: %d   •   Evaluated: %d   •   HITS: %d   •   MISSES: %d   •   Hit Rate: %s%%',
            $stats['total'],
            $stats['evaluated'],
            $stats['hits'],
            $stats['misses'],
            $stats['hit_rate']
        );
        $shapes[] = $this->textBoxXml($id, 'SectionStripTxt', self::MARGIN_X + 180000, 1280000, self::USABLE_W - 360000, 360000, [
            ['text' => $stripText, 'size' => 1100, 'bold' => true, 'color' => $palette['text']],
        ], 'ctr');

        $rows = [];
        foreach ($slide['kpis'] ?? [] as $idx => $kpi) {
            $unit = (string) ($kpi['unit'] ?? 'count');
            $cell = match ($periodMode) {
                'quarter' => $kpi['quarters']["Q{$quarterNum}"] ?? ['value' => null, 'achievement' => null, 'status' => null],
                'year' => $kpi['ytd'] ?? ['value' => null, 'achievement' => null, 'status' => null],
                default => $kpi['months'][$month] ?? ['value' => null, 'achievement' => null, 'status' => null],
            };
            $target = $cell['target'] ?? $kpi['target'] ?? 0;
            $prevCell = $periodMode === 'month' && $prevMonth
                ? ($kpi['months'][$prevMonth] ?? null)
                : ($periodMode === 'quarter' && $quarterNum > 1 ? ($kpi['quarters']['Q'.($quarterNum - 1)] ?? null) : null);
            $ytdCell = $kpi['ytd'] ?? null;

            $actualStr = ($cell['value'] ?? null) !== null ? $this->formatValue((float) $cell['value'], $unit) : '-';
            $prevStr = ($prevCell !== null && ($prevCell['value'] ?? null) !== null) ? $this->formatValue((float) $prevCell['value'], $unit) : '-';
            $achvStr = ($cell['achievement'] ?? null) !== null ? round((float) $cell['achievement'], 1).'%' : '-';
            $ytdStr = ($ytdCell !== null && ($ytdCell['value'] ?? null) !== null) ? $this->formatValue((float) $ytdCell['value'], $unit) : '-';

            $status = (string) ($cell['status'] ?? '');
            if ($status === 'HITS') {
                $statusCell = ['text' => 'HITS', 'bg' => $palette['hitBg'], 'fg' => $palette['hitFg'], 'bold' => true];
            } elseif ($status === 'MISSES') {
                $statusCell = ['text' => 'MISSES', 'bg' => $palette['missBg'], 'fg' => $palette['missFg'], 'bold' => true];
            } else {
                $statusCell = ['text' => '-', 'fg' => $palette['muted']];
            }

            $rows[] = [
                (string) ($offset + $idx + 1),
                (string) ($kpi['name'] ?? '-'),
                $this->formatValue((float) $target, $unit),
                $prevStr,
                $actualStr,
                $achvStr,
                $ytdStr,
                $statusCell,
            ];
        }

        if ($rows === []) {
            $rows[] = ['1', 'No KPI items recorded', '-', '-', '-', '-', '-', '-'];
        }

        $colW = [500000, 4052000, 1080000, 1080000, 1100000, 1040000, 1140000, 1100000];
        $shapes[] = $this->tableXml(
            $id,
            'KpiSectionTable',
            self::MARGIN_X,
            1820000,
            self::USABLE_W,
            4320000,
            $colW,
            ['NO', 'KPI INDICATOR', 'TARGET', 'PREV MO', 'ACTUAL', 'ACHV %', 'YTD', 'STATUS'],
            $rows,
            null,
            ['ctr', 'l', 'r', 'r', 'r', 'r', 'r', 'ctr'],
            $palette,
            1000,
            380000,
            430000
        );

        return $shapes;
    }

    /** @return array<int, string> */
    private function renderKorhubBreakdownBody(int &$id, array $slide, array $palette): array
    {
        $shapes = [];
        $korhubRows = $slide['rows'] ?? [];
        $tableRows = [];
        $barItems = [];
        $totWoC = $totWoT = $totNsC = $totNsT = 0;

        foreach ($korhubRows as $kr) {
            $totWoC += $kr['wo_c'];
            $totWoT += $kr['wo_t'];
            $totNsC += $kr['ns_c'];
            $totNsT += $kr['ns_t'];

            $tableRows[] = [
                (string) $kr['label'],
                "{$kr['wo_c']} / {$kr['wo_t']}",
                $kr['wo_t'] > 0 ? $kr['wo_pct'].'%' : '-',
                "{$kr['ns_c']} / {$kr['ns_t']}",
                $kr['ns_t'] > 0 ? $kr['ns_pct'].'%' : '-',
                $this->rateCell($kr['all_pct'], $palette),
            ];

            $barItems[] = [
                'label' => $this->truncate((string) $kr['label'], 22),
                'pct' => $kr['all_pct'],
                'display' => $kr['all_pct'].'%',
            ];
        }

        $allTot = $totWoT + $totNsT;
        $allCls = $totWoC + $totNsC;
        $footer = [
            'TOTAL KORHUB 1–7',
            "{$totWoC} / {$totWoT}",
            $totWoT > 0 ? round(($totWoC / $totWoT) * 100, 1).'%' : '-',
            "{$totNsC} / {$totNsT}",
            $totNsT > 0 ? round(($totNsC / $totNsT) * 100, 1).'%' : '-',
            $allTot > 0 ? round(($allCls / $allTot) * 100, 1).'%' : '-',
        ];

        $colW = [2550000, 1080000, 760000, 1080000, 760000, 820000];
        $shapes[] = $this->tableXml(
            $id,
            'KorhubTable',
            self::MARGIN_X,
            1280000,
            7050000,
            4750000,
            $colW,
            ['KORHUB / AREA', 'WO (CLS/TOT)', 'WO %', 'NSRDI (CLS/TOT)', 'NSRDI %', 'OVERALL %'],
            $tableRows,
            $footer,
            ['l', 'ctr', 'r', 'ctr', 'r', 'ctr'],
            $palette,
            950,
            370000,
            390000
        );

        $shapes = array_merge($shapes, $this->horizontalBarChartXml(
            $id,
            self::MARGIN_X + 7292000,
            1280000,
            3800000,
            4750000,
            'Overall Closure Rate %',
            $barItems,
            $palette
        ));

        return $shapes;
    }

    /** @return array<int, string> */
    private function renderOperationalInsightsBody(int &$id, array $slide, array $palette): array
    {
        $shapes = [];
        $op = $slide['operational'] ?? [];
        $aging = $op['aging'] ?? [];
        $reasons = $op['reasons'] ?? [];
        $planned = $op['planned'] ?? [];
        $manHours = $op['manHours'] ?? [];

        $shapes[] = $this->textBoxXml($id, 'AgingTitle', self::MARGIN_X, 1240000, 5350000, 300000, [
            ['text' => '1. OPEN BACKLOG AGING — WO / DMI / NSRDI', 'size' => 1150, 'bold' => true, 'color' => $palette['text']],
        ]);

        $agingRows = [];
        $sumWo = $sumDmi = $sumNsr = 0;
        foreach ($aging as $bucket => $counts) {
            $wo = (int) ($counts['wo'] ?? 0);
            $dmi = (int) ($counts['dmi'] ?? 0);
            $nsr = (int) ($counts['nsrdi'] ?? 0);
            $tot = $wo + $dmi + $nsr;
            $sumWo += $wo;
            $sumDmi += $dmi;
            $sumNsr += $nsr;

            $totCell = ($bucket === '>14 hari' && $tot > 0)
                ? ['text' => number_format($tot), 'bg' => $palette['missBg'], 'fg' => $palette['missFg'], 'bold' => true]
                : number_format($tot);

            $agingRows[] = [(string) $bucket, number_format($wo), number_format($dmi), number_format($nsr), $totCell];
        }
        if ($agingRows === []) {
            $agingRows[] = ['No open backlog', '0', '0', '0', '0'];
        }
        $sumAllOpen = $sumWo + $sumDmi + $sumNsr;
        $agingFooter = ['TOTAL OPEN', number_format($sumWo), number_format($sumDmi), number_format($sumNsr), number_format($sumAllOpen)];

        $shapes[] = $this->tableXml(
            $id,
            'AgingTable',
            self::MARGIN_X,
            1580000,
            5350000,
            2650000,
            [1550000, 950000, 950000, 950000, 950000],
            ['UMUR OPEN', 'WO', 'DMI', 'NSRDI', 'TOTAL'],
            $agingRows,
            $agingFooter,
            ['l', 'r', 'r', 'r', 'r'],
            $palette,
            1000,
            360000,
            390000
        );

        $rightX = self::MARGIN_X + 5642000;
        $shapes[] = $this->textBoxXml($id, 'ReasonsTitle', $rightX, 1240000, 5450000, 300000, [
            ['text' => '2. TOP HOLD REASON CODES', 'size' => 1150, 'bold' => true, 'color' => $palette['text']],
        ]);

        $reasonSum = array_sum(array_map('intval', $reasons));
        $reasonRows = [];
        foreach (array_slice($reasons, 0, 6, true) as $code => $cnt) {
            $pct = $reasonSum > 0 ? round(((int) $cnt / $reasonSum) * 100, 1).'%' : '0%';
            $reasonRows[] = [$this->truncate((string) $code, 28), number_format((int) $cnt), $pct];
        }
        if ($reasonRows === []) {
            $reasonRows[] = ['No hold reason recorded', '0', '0%'];
        }

        $shapes[] = $this->tableXml(
            $id,
            'ReasonsTable',
            $rightX,
            1580000,
            5450000,
            2650000,
            [3050000, 1200000, 1200000],
            ['REASON CODE', 'OPEN DOCS', 'SHARE %'],
            $reasonRows,
            ['TOTAL REASONED', number_format($reasonSum), $reasonSum > 0 ? '100%' : '0%'],
            ['l', 'r', 'r'],
            $palette,
            1000,
            360000,
            340000
        );

        $pCnt = $uCnt = 0;
        foreach ($planned as $pRow) {
            $pCnt += (int) ($pRow['planned'] ?? 0);
            $uCnt += (int) ($pRow['unplanned'] ?? 0);
        }
        $puTot = $pCnt + $uCnt;
        $uPct = $puTot > 0 ? round(($uCnt / $puTot) * 100, 1) : 0.0;

        $mhJobs = (int) ($manHours['jobs'] ?? 0);
        $mhHours = (float) ($manHours['hours'] ?? 0);
        $mhTimed = (int) ($manHours['timed'] ?? 0);

        $shapes = array_merge($shapes, $this->kpiCardXml(
            $id,
            self::MARGIN_X,
            4580000,
            5350000,
            1420000,
            'PLANNED DJA vs UNPLANNED RATIO',
            number_format($pCnt).' Planned  /  '.number_format($uCnt).' Unplanned',
            $puTot > 0 ? "Unplanned Share: {$uPct}% across active stations" : 'No task ratio recorded for period',
            '355BF5',
            $palette
        ));

        $shapes = array_merge($shapes, $this->kpiCardXml(
            $id,
            $rightX,
            4580000,
            5450000,
            1420000,
            'CML & DBI MAN-HOUR UTILIZATION',
            number_format($mhHours, 1).' MHRS • '.number_format($mhJobs).' jobs',
            $mhJobs > 0 ? "{$mhTimed} jobs with recorded perform timestamps" : 'No CML/DBI man-hour logs recorded for period',
            '10B981',
            $palette
        ));

        return $shapes;
    }

    /** @return array<int, string> */
    private function renderActionTakenBody(int &$id, array $slide, array $palette): array
    {
        $shapes = [];
        $rows = $slide['rows'] ?? [];
        $offset = (int) ($slide['offset'] ?? 0);

        if ($rows !== []) {
            $tableRows = [];
            foreach ($rows as $idx => $r) {
                $tableRows[] = [
                    (string) ($offset + $idx + 1),
                    (string) $r['owner'],
                    (string) $r['kpi'],
                    (string) $r['target'],
                    (string) $r['actual'],
                    ['text' => (string) $r['gap'], 'bg' => $palette['missBg'], 'fg' => $palette['missFg'], 'bold' => true],
                    (string) $r['action'],
                ];
            }

            $colW = [460000, 1750000, 2350000, 920000, 920000, 920000, 3772000];
            $shapes[] = $this->tableXml(
                $id,
                'ActionTakenTable',
                self::MARGIN_X,
                1280000,
                self::USABLE_W,
                4820000,
                $colW,
                ['NO', 'SECTION / PIC', 'KPI BELOW TARGET', 'TARGET', 'ACTUAL', 'GAP', 'QUANTITATIVE DRIVER & FOLLOW-UP'],
                $tableRows,
                null,
                ['ctr', 'l', 'l', 'r', 'r', 'r', 'l'],
                $palette,
                950,
                380000,
                560000
            );

            return $shapes;
        }

        $statusCardTitle = match ((string) ($slide['periodMode'] ?? 'month')) {
            'quarter' => 'QUARTERLY TARGET STATUS',
            'year' => 'ANNUAL TARGET STATUS',
            default => 'MONTHLY TARGET STATUS',
        };
        $shapes = array_merge($shapes, $this->kpiCardXml(
            $id,
            self::MARGIN_X,
            1320000,
            self::USABLE_W,
            1380000,
            $statusCardTitle,
            'ALL EVALUATED KPIs ACHIEVED TARGET — 0 MISSES',
            'Compliance, 5R daily reporting, and KORHUB 1–7 closure monitoring including Aircraft Painting at KORHUB 7 are on track.',
            '10B981',
            $palette
        ));

        $op = $slide['operational'] ?? [];
        $aging = $op['aging'] ?? [];
        $watchRows = [
            ['1', 'KORHUB 1–6 — CBM Line & Base', 'Sustain >=95% WO/NSRDI closure rate & daily 5R compliance'],
            ['2', 'KORHUB 7 — KUL/SZB & Painting', 'Monitor Aircraft Painting schedule vs unschedule & PPO closing'],
            ['3', 'Backlog Control >14 Days Open', 'Open >14d: WO='.($aging['>14 hari']['wo'] ?? 0).', DMI='.($aging['>14 hari']['dmi'] ?? 0).', NSRDI='.($aging['>14 hari']['nsrdi'] ?? 0)],
        ];

        $shapes[] = $this->tableXml(
            $id,
            'ComplianceFocusTable',
            self::MARGIN_X,
            2960000,
            self::USABLE_W,
            2200000,
            [600000, 3400000, 7092000],
            ['NO', 'OPERATIONAL SCOPE', 'MONITORING FOCUS KORHUB 1–7'],
            $watchRows,
            null,
            ['ctr', 'l', 'l'],
            $palette,
            1000,
            380000,
            520000
        );

        return $shapes;
    }

    /**
     * Build standard JAN-DEC rows with TOTAL column from monthly hash array.
     *
     * @param  array<int, array<string, mixed>>  $months
     * @param  array<int, array<int, mixed>>  $rowDefs
     * @return array<int, array<int, mixed>>
     */
    private function buildJanDecRows(array $months, int $activeMonth, array $rowDefs, array $palette): array
    {
        $out = [];
        foreach ($rowDefs as $def) {
            $key = (string) $def[0];
            $label = (string) $def[1];
            $fmt = (string) $def[2];
            $bold = (bool) ($def[3] ?? false);
            $threshold = (float) ($def[4] ?? 95.0);
            $denomKey = (string) ($def[5] ?? 'total');

            $row = [$label];
            $sum = 0.0;
            $count = 0;

            foreach (range(1, 12) as $m) {
                if ($m > $activeMonth) {
                    $row[] = '';

                    continue;
                }
                $val = $months[$m][$key] ?? 0;
                if ($fmt === 'pct') {
                    $hasDenom = (float) ($months[$m][$denomKey] ?? 0) > 0;
                    if ($hasDenom) {
                        $row[] = $this->thresholdCell((float) $val, $threshold, $palette);
                        $sum += (float) $val;
                        $count++;
                    } else {
                        $row[] = ['text' => '-', 'fg' => $palette['muted']];
                    }
                } else {
                    $sum += (float) $val;
                    $count++;
                    $numStr = is_float($val) && abs($val - round($val)) >= 0.05 ? number_format($val, 1) : number_format((int) round($val));
                    $row[] = $bold ? ['text' => $numStr, 'bold' => true] : $numStr;
                }
            }

            if ($fmt === 'pct') {
                $avg = $count > 0 ? round($sum / $count, 1).'%' : '-';
                $row[] = ['text' => $avg, 'bold' => true];
            } else {
                $totStr = abs($sum - round($sum)) >= 0.05 ? number_format($sum, 1) : number_format((int) round($sum));
                $row[] = ['text' => $totStr, 'bold' => true];
            }
            $out[] = $row;
        }

        return $out;
    }

    /** @return array<int, int> Exact 14-column widths (Metric + 12 months + Total) summing to 11,092,000 */
    private function janDecColWidths(): array
    {
        return array_merge([2142000], array_fill(0, 12, 670000), [910000]);
    }

    /** @return array<string, mixed> */
    private function rateCell(float $rate, array $palette): array
    {
        return $this->thresholdCell($rate, 95.0, $palette);
    }

    /** @return array<string, mixed> */
    private function thresholdCell(float $val, float $threshold, array $palette): array
    {
        if ($val >= $threshold) {
            return ['text' => $val.'%', 'bg' => $palette['hitBg'], 'fg' => $palette['hitFg'], 'bold' => true];
        }
        if ($val >= max(0.0, $threshold - 10.0)) {
            return ['text' => $val.'%', 'bg' => $palette['warnBg'], 'fg' => $palette['warnFg'], 'bold' => true];
        }

        return ['text' => $val.'%', 'bg' => $palette['missBg'], 'fg' => $palette['missFg'], 'bold' => true];
    }

    /** @return array<int, string> */
    private function kpiCardXml(
        int &$id,
        int $x,
        int $y,
        int $cx,
        int $cy,
        string $label,
        string $value,
        string $subtext,
        string $topAccentHex,
        array $palette
    ): array {
        $shapes = [];
        $shapes[] = $this->rectShapeXml($id, 'CardBg', $x, $y, $cx, $cy, $palette['surface'], $palette['border'], 9525, null, true);
        $shapes[] = $this->rectShapeXml($id, 'CardTop', $x, $y, $cx, 65000, $topAccentHex);
        $shapes[] = $this->textBoxXml($id, 'CardTxt', $x + 150000, $y + 130000, $cx - 300000, $cy - 200000, [
            ['text' => $label, 'size' => 950, 'bold' => true, 'color' => $palette['muted'], 'spaceAfter' => 6],
            ['text' => $value, 'size' => 2100, 'bold' => true, 'color' => $palette['text'], 'spaceAfter' => 6],
            ['text' => $subtext, 'size' => 950, 'color' => $palette['muted']],
        ]);

        return $shapes;
    }

    /**
     * @param  array<int, array{label: string, pct: float, display: string}>  $items
     * @return array<int, string>
     */
    private function horizontalBarChartXml(
        int &$id,
        int $x,
        int $y,
        int $cx,
        int $cy,
        string $chartTitle,
        array $items,
        array $palette
    ): array {
        $shapes = [];
        $shapes[] = $this->rectShapeXml($id, 'ChartCard', $x, $y, $cx, $cy, $palette['surface'], $palette['border'], 9525, null, true);
        $shapes[] = $this->textBoxXml($id, 'ChartTitle', $x + 180000, $y + 140000, $cx - 360000, 320000, [
            ['text' => $chartTitle, 'size' => 1150, 'bold' => true, 'color' => $palette['text']],
        ]);

        $maxItems = min(count($items), 10);
        if ($maxItems === 0) {
            return $shapes;
        }

        $availH = max(400000, $cy - 620000);
        $rowStep = min(440000, (int) floor($availH / $maxItems));
        $barMaxW = $cx - 380000;
        $startY = $y + 520000;

        for ($i = 0; $i < $maxItems; $i++) {
            $item = $items[$i];
            $ry = $startY + ($i * $rowStep);
            $pct = max(0.0, min(100.0, (float) $item['pct']));
            $fillW = max(35000, (int) round(($pct / 100.0) * $barMaxW));
            $barColor = $pct >= 95.0 ? '10B981' : ($pct >= 80.0 ? 'F59E0B' : 'EF4444');

            $shapes[] = $this->textBoxXml($id, 'BarLbl'.$i, $x + 180000, $ry, $barMaxW - 650000, 200000, [
                ['text' => (string) $item['label'], 'size' => 900, 'bold' => true, 'color' => $palette['text']],
            ]);
            $shapes[] = $this->textBoxXml($id, 'BarVal'.$i, $x + 180000 + $barMaxW - 650000, $ry, 650000, 200000, [
                ['text' => (string) $item['display'], 'size' => 900, 'bold' => true, 'color' => $barColor, 'align' => 'r'],
            ]);

            $barY = $ry + 210000;
            $barH = 115000;
            $shapes[] = $this->rectShapeXml($id, 'Track'.$i, $x + 180000, $barY, $barMaxW, $barH, $palette['trackBg'], null, 0, null, true);
            if ($pct > 0.0) {
                $shapes[] = $this->rectShapeXml($id, 'Fill'.$i, $x + 180000, $barY, $fillW, $barH, $barColor, null, 0, null, true);
            }
        }

        return $shapes;
    }

    /**
     * Native ECMA-376 PowerPoint table (<p:graphicFrame><a:tbl>...).
     *
     * @param  array<int, int>  $colWidths
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, mixed>|null  $footerRow
     * @param  array<int, string>  $colAligns
     * @param  array<string, mixed>  $palette
     */
    private function tableXml(
        int &$id,
        string $name,
        int $x,
        int $y,
        int $cx,
        int $cy,
        array $colWidths,
        array $headers,
        array $rows,
        ?array $footerRow,
        array $colAligns,
        array $palette,
        int $fontSize = 1000,
        int $headerHeight = 360000,
        int $rowHeight = 320000
    ): string {
        $shapeId = $id++;
        $safeName = $this->esc($name);

        $gridCols = '';
        foreach ($colWidths as $w) {
            $gridCols .= "<a:gridCol w=\"{$w}\"/>";
        }

        $trs = "<a:tr h=\"{$headerHeight}\">";
        foreach ($headers as $cIdx => $hdr) {
            $align = $colAligns[$cIdx] ?? 'l';
            $trs .= $this->tableCellXml((string) $hdr, $palette['tblHeaderBg'], $palette['tblHeaderFg'], $palette['tblHeaderBg'], $fontSize, true, $align);
        }
        $trs .= '</a:tr>';

        foreach ($rows as $rIdx => $row) {
            $baseBg = ($rIdx % 2 === 0) ? $palette['rowEven'] : $palette['rowOdd'];
            $trs .= "<a:tr h=\"{$rowHeight}\">";
            foreach ($headers as $cIdx => $unused) {
                $cell = $row[$cIdx] ?? '';
                $align = $colAligns[$cIdx] ?? 'l';

                if (is_array($cell)) {
                    $txt = (string) ($cell['text'] ?? '');
                    $bg = (string) ($cell['bg'] ?? $baseBg);
                    $fg = (string) ($cell['fg'] ?? $palette['rowText']);
                    $bold = (bool) ($cell['bold'] ?? false);
                } else {
                    $txt = (string) $cell;
                    $bg = $baseBg;
                    $fg = $palette['rowText'];
                    $bold = $cIdx === 0 && count($headers) >= 14;
                }

                $trs .= $this->tableCellXml($txt, $bg, $fg, $palette['tblBorder'], max(750, $fontSize - 50), $bold, $align);
            }
            $trs .= '</a:tr>';
        }

        if ($footerRow !== null) {
            $trs .= "<a:tr h=\"{$headerHeight}\">";
            foreach ($headers as $cIdx => $unused) {
                $val = (string) ($footerRow[$cIdx] ?? '');
                $align = $colAligns[$cIdx] ?? 'l';
                $trs .= $this->tableCellXml($val, $palette['footerBg'], $palette['footerFg'], $palette['tblBorder'], $fontSize, true, $align);
            }
            $trs .= '</a:tr>';
        }

        return '<p:graphicFrame>'
            ."<p:nvGraphicFramePr><p:cNvPr id=\"{$shapeId}\" name=\"{$safeName}\"/><p:cNvGraphicFramePr><a:graphicFrameLocks noGrp=\"1\"/></p:cNvGraphicFramePr><p:nvPr/></p:nvGraphicFramePr>"
            ."<p:xfrm><a:off x=\"{$x}\" y=\"{$y}\"/><a:ext cx=\"{$cx}\" cy=\"{$cy}\"/></p:xfrm>"
            .'<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/table">'
            .'<a:tbl>'
            .'<a:tblPr firstRow="1" bandRow="1"><a:tblStyleId>'.self::TBL_STYLE_ID.'</a:tblStyleId></a:tblPr>'
            ."<a:tblGrid>{$gridCols}</a:tblGrid>"
            .$trs
            .'</a:tbl>'
            .'</a:graphicData></a:graphic>'
            .'</p:graphicFrame>';
    }

    private function tableCellXml(
        string $text,
        string $bgHex,
        string $fgHex,
        string $borderHex,
        int $fontSize,
        bool $bold,
        string $align
    ): string {
        $safeTxt = $this->esc($text);
        $bAttr = $bold ? ' b="1"' : '';
        $borderLn = "<a:solidFill><a:srgbClr val=\"{$borderHex}\"/></a:solidFill>";

        return '<a:tc>'
            .'<a:txBody><a:bodyPr/><a:lstStyle/>'
            ."<a:p><a:pPr algn=\"{$align}\"/>"
            ."<a:r><a:rPr lang=\"en-US\" sz=\"{$fontSize}\"{$bAttr} dirty=\"0\"><a:solidFill><a:srgbClr val=\"{$fgHex}\"/></a:solidFill></a:rPr>"
            ."<a:t>{$safeTxt}</a:t></a:r>"
            .'</a:p></a:txBody>'
            .'<a:tcPr marL="45720" marR="45720" marT="36576" marB="36576" anchor="ctr">'
            ."<a:lnL w=\"6350\" cap=\"flat\" cmpd=\"sng\" algn=\"ctr\">{$borderLn}</a:lnL>"
            ."<a:lnR w=\"6350\" cap=\"flat\" cmpd=\"sng\" algn=\"ctr\">{$borderLn}</a:lnR>"
            ."<a:lnT w=\"6350\" cap=\"flat\" cmpd=\"sng\" algn=\"ctr\">{$borderLn}</a:lnT>"
            ."<a:lnB w=\"6350\" cap=\"flat\" cmpd=\"sng\" algn=\"ctr\">{$borderLn}</a:lnB>"
            ."<a:solidFill><a:srgbClr val=\"{$bgHex}\"/></a:solidFill>"
            .'</a:tcPr>'
            .'</a:tc>';
    }

    private function rectShapeXml(
        int &$id,
        string $name,
        int $x,
        int $y,
        int $cx,
        int $cy,
        string $fillHex,
        ?string $borderHex = null,
        int $borderW = 9525,
        ?int $alphaPct = null,
        bool $rounded = false
    ): string {
        $shapeId = $id++;
        $safeName = $this->esc($name);
        $geom = $rounded ? '<a:prstGeom prst="roundRect"><a:avLst><a:gd name="adj" fmla="val 4500"/></a:avLst></a:prstGeom>' : '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom>';
        $alphaXml = $alphaPct !== null ? "<a:alpha val=\"{$alphaPct}\"/>" : '';
        $lnXml = $borderHex !== null
            ? "<a:ln w=\"{$borderW}\"><a:solidFill><a:srgbClr val=\"{$borderHex}\"/></a:solidFill></a:ln>"
            : '<a:ln><a:noFill/></a:ln>';

        return '<p:sp>'
            ."<p:nvSpPr><p:cNvPr id=\"{$shapeId}\" name=\"{$safeName}\"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>"
            ."<p:spPr><a:xfrm><a:off x=\"{$x}\" y=\"{$y}\"/><a:ext cx=\"{$cx}\" cy=\"{$cy}\"/></a:xfrm>"
            .$geom
            ."<a:solidFill><a:srgbClr val=\"{$fillHex}\">{$alphaXml}</a:srgbClr></a:solidFill>"
            .$lnXml
            .'</p:spPr>'
            .'</p:sp>';
    }

    /**
     * @param  array<int, array{text: string, size?: int, bold?: bool, color?: string, align?: string, spaceAfter?: int}>  $paragraphs
     */
    private function textBoxXml(int &$id, string $name, int $x, int $y, int $cx, int $cy, array $paragraphs, string $anchor = 't'): string
    {
        $shapeId = $id++;
        $safeName = $this->esc($name);
        $pXml = '';

        foreach ($paragraphs as $p) {
            $txt = $this->esc((string) ($p['text'] ?? ''));
            $sz = (int) ($p['size'] ?? 1100);
            $bAttr = ! empty($p['bold']) ? ' b="1"' : '';
            $col = (string) ($p['color'] ?? 'FFFFFF');
            $align = (string) ($p['align'] ?? 'l');
            $spcAft = isset($p['spaceAfter']) ? '<a:spcAft><a:spcPts val="'.((int) $p['spaceAfter'] * 100).'"/></a:spcAft>' : '';

            $pXml .= "<a:p><a:pPr algn=\"{$align}\">{$spcAft}</a:pPr>"
                ."<a:r><a:rPr lang=\"en-US\" sz=\"{$sz}\"{$bAttr} dirty=\"0\"><a:solidFill><a:srgbClr val=\"{$col}\"/></a:solidFill></a:rPr>"
                ."<a:t>{$txt}</a:t></a:r></a:p>";
        }

        return '<p:sp>'
            ."<p:nvSpPr><p:cNvPr id=\"{$shapeId}\" name=\"{$safeName}\"/><p:cNvSpPr txBox=\"1\"/><p:nvPr/></p:nvSpPr>"
            ."<p:spPr><a:xfrm><a:off x=\"{$x}\" y=\"{$y}\"/><a:ext cx=\"{$cx}\" cy=\"{$cy}\"/></a:xfrm><a:prstGeom prst=\"rect\"><a:avLst/></a:prstGeom><a:noFill/></p:spPr>"
            ."<p:txBody><a:bodyPr wrap=\"square\" anchor=\"{$anchor}\"/><a:lstStyle/>{$pXml}</p:txBody>"
            .'</p:sp>';
    }

    private function logoPicXml(int &$id, string $rId, int $x, int $y, int $cx, int $cy): string
    {
        $shapeId = $id++;

        return '<p:pic>'
            ."<p:nvPicPr><p:cNvPr id=\"{$shapeId}\" name=\"CompanyLogo\"/><p:cNvPicPr><a:picLocks noChangeAspect=\"1\"/></p:cNvPicPr><p:nvPr/></p:nvPicPr>"
            ."<p:blipFill><a:blip r:embed=\"{$rId}\"/><a:stretch><a:fillRect/></a:stretch></p:blipFill>"
            ."<p:spPr><a:xfrm><a:off x=\"{$x}\" y=\"{$y}\"/><a:ext cx=\"{$cx}\" cy=\"{$cy}\"/></a:xfrm><a:prstGeom prst=\"rect\"><a:avLst/></a:prstGeom></p:spPr>"
            .'</p:pic>';
    }

    /** @return array{0: int, 1: int} */
    private function fitLogoSize(float $ratio, int $maxH, int $maxW): array
    {
        $w = (int) round($maxH * $ratio);
        $h = $maxH;
        if ($w > $maxW) {
            $w = $maxW;
            $h = (int) round($maxW / $ratio);
        }

        return [max(100000, $w), max(100000, $h)];
    }

    private function formatValue(float $val, string $unit): string
    {
        $rounded = round($val, 1);
        $isWhole = abs($rounded - round($rounded)) < 0.05;
        $str = $isWhole ? number_format((int) round($rounded)) : number_format($rounded, 1);

        return $unit === 'percent' ? $str.'%' : $str;
    }

    private function truncate(string $text, int $maxLen): string
    {
        if (mb_strlen($text) <= $maxLen) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, max(1, $maxLen - 1))).'…';
    }

    private function normalizeHex(string $hex, string $fallback): string
    {
        $clean = strtoupper(ltrim(trim($hex), '#'));

        return preg_match('/^[0-9A-F]{6}$/', $clean) ? $clean : $fallback;
    }

    private function esc(string $text): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text) ?? $text;

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function emptyGrpSpPrXml(): string
    {
        return '<p:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/><a:chOff x="0" y="0"/><a:chExt cx="0" cy="0"/></a:xfrm></p:grpSpPr>';
    }

    /** @param array<string, string> $mediaTypes */
    private function contentTypesXml(int $slideCount, array $mediaTypes): string
    {
        $extDefault = '';
        foreach ($mediaTypes as $ext => $mime) {
            $extDefault .= "<Default Extension=\"{$ext}\" ContentType=\"{$mime}\"/>";
        }

        $overrides = '';
        for ($i = 1; $i <= $slideCount; $i++) {
            $overrides .= "<Override PartName=\"/ppt/slides/slide{$i}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.presentationml.slide+xml\"/>";
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .$extDefault
            .'<Override PartName="/ppt/presentation.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.presentation.main+xml"/>'
            .'<Override PartName="/ppt/presProps.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.presProps+xml"/>'
            .'<Override PartName="/ppt/viewProps.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.viewProps+xml"/>'
            .'<Override PartName="/ppt/tableStyles.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.tableStyles+xml"/>'
            .'<Override PartName="/ppt/slideMasters/slideMaster1.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.slideMaster+xml"/>'
            .'<Override PartName="/ppt/slideLayouts/slideLayout1.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.slideLayout+xml"/>'
            .'<Override PartName="/ppt/theme/theme1.xml" ContentType="application/vnd.openxmlformats-officedocument.theme+xml"/>'
            .'<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            .'<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            .$overrides
            .'</Types>';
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
        $safeTitle = $this->esc($title);
        $nowIso = now()->utc()->format('Y-m-d\TH:i:s\Z');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            ."<dc:title>{$safeTitle}</dc:title>"
            .'<dc:creator>Cluster Cabin Maintenance - Batam Aero Technic</dc:creator>'
            .'<cp:lastModifiedBy>Cluster Cabin Maintenance</cp:lastModifiedBy>'
            ."<dcterms:created xsi:type=\"dcterms:W3CDTF\">{$nowIso}</dcterms:created>"
            ."<dcterms:modified xsi:type=\"dcterms:W3CDTF\">{$nowIso}</dcterms:modified>"
            .'</cp:coreProperties>';
    }

    private function appPropsXml(int $slideCount): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
            .'<Application>Microsoft Office PowerPoint</Application>'
            .'<PresentationFormat>Widescreen</PresentationFormat>'
            ."<Slides>{$slideCount}</Slides>"
            .'<Notes>0</Notes>'
            .'<HiddenSlides>0</HiddenSlides>'
            .'<MMClips>0</MMClips>'
            .'<ScaleCrop>false</ScaleCrop>'
            .'<Company>Batam Aero Technic</Company>'
            .'<LinksUpToDate>false</LinksUpToDate>'
            .'<SharedDoc>false</SharedDoc>'
            .'<HyperlinksChanged>false</HyperlinksChanged>'
            .'<AppVersion>16.0000</AppVersion>'
            .'</Properties>';
    }

    private function presPropsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<p:presentationPr xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main"/>';
    }

    private function viewPropsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<p:viewPr xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main"/>';
    }

    private function tableStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<a:tblStyleLst xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" def="'.self::TBL_STYLE_ID.'"/>';
    }

    private function presentationXml(int $slideCount): string
    {
        $sldIds = '';
        for ($i = 1; $i <= $slideCount; $i++) {
            $id = 255 + $i;
            $rId = 'rId'.($i + 1);
            $sldIds .= "<p:sldId id=\"{$id}\" r:id=\"{$rId}\"/>";
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<p:presentation xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main" saveSubsetFonts="1">'
            .'<p:sldMasterIdLst><p:sldMasterId id="2147483648" r:id="rId1"/></p:sldMasterIdLst>'
            ."<p:sldIdLst>{$sldIds}</p:sldIdLst>"
            .'<p:sldSz cx="'.self::SLIDE_W.'" cy="'.self::SLIDE_H.'"/>'
            .'<p:notesSz cx="6858000" cy="9144000"/>'
            .'<p:defaultTextStyle><a:defPPr><a:defRPr lang="en-US"/></a:defPPr></p:defaultTextStyle>'
            .'</p:presentation>';
    }

    private function presentationRelsXml(int $slideCount): string
    {
        $rels = '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slideMaster" Target="slideMasters/slideMaster1.xml"/>';
        for ($i = 1; $i <= $slideCount; $i++) {
            $rId = 'rId'.($i + 1);
            $rels .= "<Relationship Id=\"{$rId}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/slide\" Target=\"slides/slide{$i}.xml\"/>";
        }
        $themeRId = 'rId'.($slideCount + 2);
        $presPropsRId = 'rId'.($slideCount + 3);
        $viewPropsRId = 'rId'.($slideCount + 4);
        $tableStylesRId = 'rId'.($slideCount + 5);

        $rels .= "<Relationship Id=\"{$themeRId}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/theme\" Target=\"theme/theme1.xml\"/>"
            ."<Relationship Id=\"{$presPropsRId}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/presProps\" Target=\"presProps.xml\"/>"
            ."<Relationship Id=\"{$viewPropsRId}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/viewProps\" Target=\"viewProps.xml\"/>"
            ."<Relationship Id=\"{$tableStylesRId}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/tableStyles\" Target=\"tableStyles.xml\"/>";

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$rels
            .'</Relationships>';
    }

    private function slideMasterXml(string $primaryHex): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<p:sldMaster xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main">'
            .'<p:cSld>'
            ."<p:bg><p:bgPr><a:solidFill><a:srgbClr val=\"{$primaryHex}\"/></a:solidFill><a:effectLst/></p:bgPr></p:bg>"
            .'<p:spTree><p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr>'.$this->emptyGrpSpPrXml().'</p:spTree>'
            .'</p:cSld>'
            .'<p:clrMap bg1="lt1" tx1="dk1" bg2="lt2" tx2="dk2" accent1="accent1" accent2="accent2" accent3="accent3" accent4="accent4" accent5="accent5" accent6="accent6" hlink="hlink" folHlink="folHlink"/>'
            .'<p:sldLayoutIdLst><p:sldLayoutId id="2147483649" r:id="rId1"/></p:sldLayoutIdLst>'
            .'<p:txStyles><p:titleStyle/><p:bodyStyle/><p:otherStyle/></p:txStyles>'
            .'</p:sldMaster>';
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
            .'<p:sldLayout xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main" type="blank" preserve="1">'
            .'<p:cSld name="Blank"><p:spTree><p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr>'.$this->emptyGrpSpPrXml().'</p:spTree></p:cSld>'
            .'<p:clrMapOvr><a:masterClrMapping/></p:clrMapOvr>'
            .'</p:sldLayout>';
    }

    private function slideLayoutRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slideMaster" Target="../slideMasters/slideMaster1.xml"/>'
            .'</Relationships>';
    }

    private function themeXml(string $primaryHex, string $accentHex, string $textHex, string $themeName): string
    {
        $safeName = $this->esc($themeName);
        $threeSolidFills = '<a:solidFill><a:schemeClr val="phClr"/></a:solidFill>'
            .'<a:solidFill><a:schemeClr val="phClr"/></a:solidFill>'
            .'<a:solidFill><a:schemeClr val="phClr"/></a:solidFill>';
        $threeLines = '<a:ln w="9525" cap="flat" cmpd="sng" algn="ctr"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:prstDash val="solid"/><a:miter lim="800000"/></a:ln>'
            .'<a:ln w="19050" cap="flat" cmpd="sng" algn="ctr"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:prstDash val="solid"/><a:miter lim="800000"/></a:ln>'
            .'<a:ln w="25400" cap="flat" cmpd="sng" algn="ctr"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill><a:prstDash val="solid"/><a:miter lim="800000"/></a:ln>';
        $threeEffects = '<a:effectStyle><a:effectLst/></a:effectStyle>'
            .'<a:effectStyle><a:effectLst/></a:effectStyle>'
            .'<a:effectStyle><a:effectLst/></a:effectStyle>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            ."<a:theme xmlns:a=\"http://schemas.openxmlformats.org/drawingml/2006/main\" name=\"{$safeName}\">"
            .'<a:themeElements>'
            ."<a:clrScheme name=\"{$safeName}\">"
            ."<a:dk1><a:srgbClr val=\"{$primaryHex}\"/></a:dk1>"
            ."<a:lt1><a:srgbClr val=\"{$textHex}\"/></a:lt1>"
            .'<a:dk2><a:srgbClr val="1E293B"/></a:dk2>'
            .'<a:lt2><a:srgbClr val="F8FAFC"/></a:lt2>'
            ."<a:accent1><a:srgbClr val=\"{$accentHex}\"/></a:accent1>"
            .'<a:accent2><a:srgbClr val="355BF5"/></a:accent2>'
            .'<a:accent3><a:srgbClr val="10B981"/></a:accent3>'
            .'<a:accent4><a:srgbClr val="F59E0B"/></a:accent4>'
            .'<a:accent5><a:srgbClr val="6366F1"/></a:accent5>'
            .'<a:accent6><a:srgbClr val="0EA5E9"/></a:accent6>'
            .'<a:hlink><a:srgbClr val="355BF5"/></a:hlink>'
            .'<a:folHlink><a:srgbClr val="6366F1"/></a:folHlink>'
            .'</a:clrScheme>'
            .'<a:fontScheme name="CBM">'
            .'<a:majorFont><a:latin typeface="Calibri"/><a:ea typeface=""/><a:cs typeface=""/></a:majorFont>'
            .'<a:minorFont><a:latin typeface="Calibri"/><a:ea typeface=""/><a:cs typeface=""/></a:minorFont>'
            .'</a:fontScheme>'
            .'<a:fmtScheme name="CBM">'
            ."<a:fillStyleLst>{$threeSolidFills}</a:fillStyleLst>"
            ."<a:lnStyleLst>{$threeLines}</a:lnStyleLst>"
            ."<a:effectStyleLst>{$threeEffects}</a:effectStyleLst>"
            ."<a:bgFillStyleLst>{$threeSolidFills}</a:bgFillStyleLst>"
            .'</a:fmtScheme>'
            .'</a:themeElements>'
            .'<a:objectDefaults/>'
            .'<a:extraClrSchemeLst/>'
            .'</a:theme>';
    }

    private function slideRelsXml(?string $bgExt, ?string $logoExt): string
    {
        $rels = '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slideLayout" Target="../slideLayouts/slideLayout1.xml"/>';
        $nextId = 2;

        if ($bgExt !== null) {
            $rels .= "<Relationship Id=\"rId{$nextId}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/image\" Target=\"../media/background.{$bgExt}\"/>";
            $nextId++;
        }
        if ($logoExt !== null) {
            $rels .= "<Relationship Id=\"rId{$nextId}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/image\" Target=\"../media/logo.{$logoExt}\"/>";
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$rels
            .'</Relationships>';
    }
}
