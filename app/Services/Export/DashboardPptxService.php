<?php

namespace App\Services\Export;

use App\Models\PptTheme;
use RuntimeException;
use ZipArchive;

/**
 * Generates valid 16:9 OpenXML PowerPoint (.pptx) decks natively via PHP ZipArchive.
 * Strictly conforms to ECMA-376 / Microsoft PowerPoint Desktop schema requirements.
 */
class DashboardPptxService
{
    /**
     * Generate a .pptx file in storage/app/tmp and return its absolute file path.
     *
     * @param  array<string, mixed>  $report  Payload from KpiScorecard::buildMonthlyReport()
     */
    public function generate(array $report, ?PptTheme $theme = null, ?string $scopeLabel = null): string
    {
        $theme ??= PptTheme::active();

        $primaryHex = $this->normalizeHex($theme?->primary_color ?? '#0F172A', '0F172A');
        $accentHex = $this->normalizeHex($theme?->accent_color ?? '#DC2626', 'DC2626');
        $textHex = $this->normalizeHex($theme?->text_color ?? '#FFFFFF', 'FFFFFF');
        $themeName = $theme?->name ?? 'Corporate Default Theme';

        [$bgBytes, $bgExt, $bgMime] = $this->resolveBackgroundMedia($theme);

        $slides = $this->buildSlidesData($report, $scopeLabel, $themeName);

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
        $hasBg = $bgBytes !== null && $bgExt !== null;

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml($slideCount, $hasBg ? $bgExt : null, $hasBg ? $bgMime : null));
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('docProps/core.xml', $this->corePropsXml($slides[0]['title'] ?? 'CBM Dashboard KPI'));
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

        foreach ($slides as $idx => $slide) {
            $num = $idx + 1;
            $zip->addFromString(
                "ppt/slides/slide{$num}.xml",
                $this->slideXml($slide, $primaryHex, $accentHex, $textHex, $hasBg)
            );
            $zip->addFromString(
                "ppt/slides/_rels/slide{$num}.xml.rels",
                $this->slideRelsXml($hasBg ? $bgExt : null)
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
                for ($i = 0; $i < $tplZip->numFiles; $i++) {
                    $entry = $tplZip->getNameIndex($i);
                    if (is_string($entry) && str_starts_with($entry, 'ppt/media/')) {
                        $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                        if (in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
                            $bytes = $tplZip->getFromIndex($i);
                            $tplZip->close();
                            $normExt = $ext === 'jpeg' ? 'jpg' : $ext;
                            $mime = $normExt === 'png' ? 'image/png' : 'image/jpeg';

                            return [$bytes !== false ? $bytes : null, $normExt, $mime];
                        }
                    }
                }
                $tplZip->close();
            }
        }

        return [null, null, null];
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array<int, array{title: string, subtitle: string, lines: array<int, string>}>
     */
    private function buildSlidesData(array $report, ?string $scopeLabel, string $themeName): array
    {
        $monthLabel = (string) ($report['month_label'] ?? now()->translatedFormat('F Y'));
        $quarter = (string) ($report['quarter'] ?? 'Q'.(int) ceil(now()->month / 3));
        $summary = $report['summary'] ?? [];

        $slides = [];

        $slides[] = [
            'title' => "Cabin Maintenance — {$monthLabel}",
            'subtitle' => "Executive Dashboard & Monthly KPI Report ({$quarter})".($scopeLabel ? " • Scope: {$scopeLabel}" : ''),
            'lines' => [
                'Batam Aero Technic • Member of Lion Group',
                'Total KPI Tracked: '.($summary['total_kpis'] ?? 0).' | HITS: '.($summary['hits'] ?? 0).' | MISSES: '.($summary['misses'] ?? 0).' | Hit Rate: '.($summary['hit_rate'] ?? 0).'%',
                "Theme: {$themeName}",
                'Generated: '.now()->format('d M Y H:i'),
            ],
        ];

        $secLines = [];
        foreach ($report['section_summaries'] ?? [] as $secSum) {
            $secLines[] = sprintf(
                '%s — Total: %d | HITS: %d | MISSES: %d',
                $secSum['name'] ?? '-',
                (int) ($secSum['total'] ?? 0),
                (int) ($secSum['hits'] ?? 0),
                (int) ($secSum['misses'] ?? 0)
            );
        }
        $slides[] = [
            'title' => "KPI Summary by Category ({$monthLabel})",
            'subtitle' => 'Cluster Cabin Maintenance — Batam Aero Technic',
            'lines' => $secLines !== [] ? $secLines : ['No KPI data recorded for this period.'],
        ];

        $month = (int) ($report['month'] ?? now()->month);
        foreach ($report['scorecard'] ?? [] as $section) {
            $lines = [];
            foreach ($section['kpis'] ?? [] as $kpi) {
                $cell = $kpi['months'][$month] ?? ['value' => null, 'status' => '-'];
                $suffix = ($kpi['unit'] ?? 'count') === 'percent' ? '%' : '';
                $valStr = $cell['value'] !== null ? $cell['value'].$suffix : '-';
                $statusStr = $cell['status'] ?? '-';
                $lines[] = sprintf(
                    '%s | Target: %s%s | Actual: %s | Status: %s',
                    $kpi['name'] ?? '-',
                    $kpi['target'] ?? 0,
                    $suffix,
                    $valStr,
                    $statusStr
                );
            }

            $slides[] = [
                'title' => (string) ($section['name'] ?? 'KPI Detail'),
                'subtitle' => "Cluster Cabin Maintenance • {$monthLabel}",
                'lines' => $lines !== [] ? $lines : ['No KPI recorded.'],
            ];
        }

        if (! empty($report['station_breakdown'])) {
            $staLines = [];
            $korhubTotals = [];
            foreach ($report['station_breakdown'] as $row) {
                $kh = \App\Livewire\Modules\Painting\DailyReport::resolveOperationalKorhub((string) ($row['station'] ?? ''));
                if (! isset($korhubTotals[$kh])) {
                    $korhubTotals[$kh] = ['wo_c' => 0, 'wo_t' => 0, 'ns_c' => 0, 'ns_t' => 0];
                }
                $korhubTotals[$kh]['wo_c'] += (int) ($row['wo_closed'] ?? 0);
                $korhubTotals[$kh]['wo_t'] += (int) ($row['wo_total'] ?? 0);
                $korhubTotals[$kh]['ns_c'] += (int) ($row['nsrdi_closed'] ?? 0);
                $korhubTotals[$kh]['ns_t'] += (int) ($row['nsrdi_total'] ?? 0);
            }
            ksort($korhubTotals);
            foreach ($korhubTotals as $khName => $kt) {
                $woPct = $kt['wo_t'] > 0 ? round(($kt['wo_c'] / $kt['wo_t']) * 100, 1) : 0;
                $nsPct = $kt['ns_t'] > 0 ? round(($kt['ns_c'] / $kt['ns_t']) * 100, 1) : 0;
                $label = $khName === \App\Helpers\RoleHelper::KORHUB_7 ? 'KORHUB 7 (KUL/SZB & Painting)' : $khName;
                $staLines[] = sprintf(
                    '%s — WO: %d/%d (%s%%) | NSRDI: %d/%d (%s%%)',
                    $label,
                    $kt['wo_c'],
                    $kt['wo_t'],
                    $woPct,
                    $kt['ns_c'],
                    $kt['ns_t'],
                    $nsPct
                );
            }
            $slides[] = [
                'title' => "Korhub Production Breakdown ({$monthLabel})",
                'subtitle' => 'KORHUB 1–7 Closure Rate (Aircraft Painting tergabung di KORHUB 7)',
                'lines' => $staLines,
            ];
        }

        // Action Taken & Corrective Follow-Up Slide for MISSES KPIs
        $actionLines = [];
        foreach ($report['scorecard'] ?? [] as $section) {
            foreach ($section['kpis'] ?? [] as $kpi) {
                $cell = $kpi['months'][$month] ?? ['value' => null, 'status' => '-'];
                if (($cell['status'] ?? '') === 'MISSES') {
                    $suffix = ($kpi['unit'] ?? 'count') === 'percent' ? '%' : '';
                    $owner = str_contains(strtolower((string) ($section['name'] ?? '')), 'painting')
                        ? 'KORHUB 7 (Painting)'
                        : (string) ($section['name'] ?? 'PIC Terkait');
                    $actionLines[] = sprintf(
                        '[%s] %s (Actual: %s%s / Target: %s%s) -> Action Taken: Evaluasi backlog, percepatan closing & eskalasi part/manpower.',
                        $owner,
                        $kpi['name'] ?? '-',
                        $cell['value'] ?? '-',
                        $suffix,
                        $kpi['target'] ?? 0,
                        $suffix
                    );
                }
            }
        }
        $slides[] = [
            'title' => "Action Taken & Follow-Up Plan ({$monthLabel})",
            'subtitle' => 'Rencana Tindak Lanjut KPI Misses & Pengendalian Operasional per Korhub (KORHUB 1–7)',
            'lines' => $actionLines !== []
                ? array_slice($actionLines, 0, 10)
                : ['Seluruh KPI periode ini mencapai target (HITS). Action Taken: Pertahankan standar compliance, 5R, dan monitoring harian KORHUB 1–7 (termasuk Painting di KORHUB 7).'],
        ];

        return $slides;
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

    private function contentTypesXml(int $slideCount, ?string $bgExt, ?string $bgMime): string
    {
        $extDefault = $bgExt && $bgMime
            ? "<Default Extension=\"{$bgExt}\" ContentType=\"{$bgMime}\"/>"
            : '';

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
            .'<p:presPr xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main"/>';
    }

    private function viewPropsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<p:viewPr xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main"/>';
    }

    private function tableStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<a:tblStyleLst xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" def="{5C22544A-7EE6-4342-B048-85BDC9FD1C3A}"/>';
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
            .'<p:sldSz cx="12192000" cy="6858000"/>'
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

    /**
     * @param  array{title: string, subtitle: string, lines: array<int, string>}  $slide
     */
    private function slideXml(array $slide, string $primaryHex, string $accentHex, string $textHex, bool $hasBg): string
    {
        $bgXml = $hasBg
            ? '<p:bg><p:bgPr><a:blipFill><a:blip r:embed="rId2"/><a:stretch><a:fillRect/></a:stretch></a:blipFill><a:effectLst/></p:bgPr></p:bg>'
            : "<p:bg><p:bgPr><a:solidFill><a:srgbClr val=\"{$primaryHex}\"/></a:solidFill><a:effectLst/></p:bgPr></p:bg>";

        $title = $this->esc($slide['title']);
        $subtitle = $this->esc($slide['subtitle']);

        $bodyParagraphs = '';
        foreach ($slide['lines'] as $line) {
            $safeLine = $this->esc('• '.$line);
            $bodyParagraphs .= '<a:p>'
                ."<a:r><a:rPr lang=\"en-US\" sz=\"1500\" dirty=\"0\"><a:solidFill><a:srgbClr val=\"{$textHex}\"/></a:solidFill></a:rPr>"
                ."<a:t>{$safeLine}</a:t></a:r></a:p>";
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<p:sld xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main">'
            .'<p:cSld>'
            .$bgXml
            .'<p:spTree>'
            .'<p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr>'
            .$this->emptyGrpSpPrXml()
            // Accent top banner bar
            .'<p:sp><p:nvSpPr><p:cNvPr id="2" name="AccentBar"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>'
            .'<p:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="12192000" cy="180000"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom>'
            ."<a:solidFill><a:srgbClr val=\"{$accentHex}\"/></a:solidFill></p:spPr></p:sp>"
            // Title box
            .'<p:sp><p:nvSpPr><p:cNvPr id="3" name="Title"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>'
            .'<p:spPr><a:xfrm><a:off x="609600" y="380000"/><a:ext cx="10972800" cy="700000"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></p:spPr>'
            .'<p:txBody><a:bodyPr/><a:lstStyle/>'
            ."<a:p><a:r><a:rPr lang=\"en-US\" sz=\"2800\" b=\"1\" dirty=\"0\"><a:solidFill><a:srgbClr val=\"{$textHex}\"/></a:solidFill></a:rPr><a:t>{$title}</a:t></a:r></a:p>"
            ."<a:p><a:r><a:rPr lang=\"en-US\" sz=\"1400\" dirty=\"0\"><a:solidFill><a:srgbClr val=\"{$accentHex}\"/></a:solidFill></a:rPr><a:t>{$subtitle}</a:t></a:r></a:p>"
            .'</p:txBody></p:sp>'
            // Body bullet content
            .'<p:sp><p:nvSpPr><p:cNvPr id="4" name="Content"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>'
            .'<p:spPr><a:xfrm><a:off x="609600" y="1350000"/><a:ext cx="10972800" cy="4950000"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></p:spPr>'
            .'<p:txBody><a:bodyPr wrap="square"/><a:lstStyle/>'
            .$bodyParagraphs
            .'</p:txBody></p:sp>'
            .'</p:spTree></p:cSld>'
            .'<p:clrMapOvr><a:masterClrMapping/></p:clrMapOvr>'
            .'</p:sld>';
    }

    private function slideRelsXml(?string $bgExt): string
    {
        $bgRel = $bgExt
            ? "<Relationship Id=\"rId2\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/image\" Target=\"../media/background.{$bgExt}\"/>"
            : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slideLayout" Target="../slideLayouts/slideLayout1.xml"/>'
            .$bgRel
            .'</Relationships>';
    }
}
