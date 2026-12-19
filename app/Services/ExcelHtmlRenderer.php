<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Renders multi-sheet Aircraft Rotation workbooks (.xls / .xlsx) into a high-fidelity
 * Excel-identical HTML viewer preserving merged cells, box borders, horizontal flight connectors,
 * exact colors, column widths, row heights, and colored sheet tabs.
 */
class ExcelHtmlRenderer
{
    /**
     * Render interactive multi-sheet Excel-mirror HTML (with Excel-colored tabs, zoom, & aircraft search).
     */
    public function render(string $absolutePath): string
    {
        $spreadsheet = $this->loadWorkbook($absolutePath);

        try {
            return $this->renderSpreadsheet($spreadsheet, forPrintPdf: false);
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    /**
     * Render print-ready landscape A3 HTML (all visible sheets stacked with page breaks)
     * optimized for headless Chromium/Edge --print-to-pdf conversion.
     */
    public function renderForPdf(string $absolutePath): string
    {
        $spreadsheet = $this->loadWorkbook($absolutePath);

        try {
            return $this->renderSpreadsheet($spreadsheet, forPrintPdf: true);
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    private function loadWorkbook(string $absolutePath): Spreadsheet
    {
        $reader = IOFactory::createReaderForFile($absolutePath);
        // Keep styled empty cells (box borders & horizontal flight connectors rely on empty cells with borders!)
        $reader->setReadEmptyCells(true);

        return $reader->load($absolutePath);
    }

    private function renderSpreadsheet(Spreadsheet $spreadsheet, bool $forPrintPdf): string
    {
        $tabs = '';
        $panes = '';
        $firstVisible = null;

        foreach ($spreadsheet->getAllSheets() as $i => $sheet) {
            if ($sheet->getSheetState() !== Worksheet::SHEETSTATE_VISIBLE) {
                continue;
            }

            $bounds = $this->detectUsedBounds($sheet);
            if ($bounds['rows'] === 0 || $bounds['cols'] === 0) {
                continue;
            }

            if ($firstVisible === null) {
                $firstVisible = $i;
            }

            $name = e($sheet->getTitle());
            $tabStyle = $this->buildTabColorStyle($sheet);
            $activeClass = $i === $firstVisible ? ' on' : '';

            $tabs .= "<button type='button' class='tab{$activeClass}' data-i='{$i}'{$tabStyle}>{$name}</button>";
            $sheetTable = $this->renderSheetTable($sheet, $bounds['rows'], $bounds['cols']);

            if ($forPrintPdf) {
                $panes .= "<section class='pdf-sheet'><div class='pdf-sheet-title'>{$name}</div>{$sheetTable}</section>";
            } else {
                $panes .= "<section class='pane{$activeClass}' id='p{$i}'>{$sheetTable}</section>";
            }
        }

        if ($firstVisible === null) {
            return '<!doctype html><html><head><meta charset="utf-8"><title>Aircraft Rotation</title></head><body style="font-family:Arial,sans-serif;padding:24px;color:#475569;">Tidak ada sheet berisi data pada file Excel ini.</body></html>';
        }

        if ($forPrintPdf) {
            return $this->wrapPdfDocument($panes);
        }

        return $this->wrapInteractiveDocument($tabs, $panes, $firstVisible);
    }

    /**
     * Detect exact non-empty / visually styled bounding box without mutating the workbook.
     *
     * @return array{rows: int, cols: int}
     */
    private function detectUsedBounds(Worksheet $sheet): array
    {
        $maxRow = min($sheet->getHighestRow(), 600);
        $maxColIdx = min(Coordinate::columnIndexFromString($sheet->getHighestColumn()), 80);

        $lastRow = 0;
        $lastCol = 0;

        foreach ($sheet->getMergeCells() as $range) {
            [$start, $end] = Coordinate::rangeBoundaries($range);
            $r1 = $start[1];
            $r2 = min($end[1], $maxRow);
            $c1 = $start[0];
            $c2 = min($end[0], $maxColIdx);

            if ($r1 > $maxRow || $c1 > $maxColIdx) {
                continue;
            }

            $cell = $sheet->getCell([$c1, $r1]);
            $val = trim((string) $cell->getValue());
            $fillType = $cell->getStyle()->getFill()->getFillType();
            $fillRgb = strtoupper((string) $cell->getStyle()->getFill()->getStartColor()->getRGB());
            if ($val !== '' || ($fillType !== Fill::FILL_NONE && $fillRgb !== 'FFFFFF' && $fillRgb !== '')) {
                $lastRow = max($lastRow, $r2);
                $lastCol = max($lastCol, $c2);
            }
        }

        foreach ($sheet->getCoordinates(false) as $coord) {
            [$colLetters, $r] = Coordinate::coordinateFromString($coord);
            $cIdx = Coordinate::columnIndexFromString($colLetters);
            if ($r > $maxRow || $cIdx > $maxColIdx) {
                continue;
            }

            $cell = $sheet->getCell($coord);
            $val = trim((string) $cell->getValue());
            $hasVisual = $val !== '';

            if (! $hasVisual) {
                $style = $cell->getStyle();
                $fillType = $style->getFill()->getFillType();
                $fillRgb = strtoupper((string) $style->getFill()->getStartColor()->getRGB());
                if ($fillType !== Fill::FILL_NONE && $fillRgb !== 'FFFFFF' && $fillRgb !== '000000' && $fillRgb !== '') {
                    $hasVisual = true;
                } else {
                    $b = $style->getBorders();
                    if (
                        $b->getTop()->getBorderStyle() !== Border::BORDER_NONE
                        || $b->getBottom()->getBorderStyle() !== Border::BORDER_NONE
                        || $b->getLeft()->getBorderStyle() !== Border::BORDER_NONE
                        || $b->getRight()->getBorderStyle() !== Border::BORDER_NONE
                    ) {
                        $hasVisual = true;
                    }
                }
            }

            if ($hasVisual) {
                $lastRow = max($lastRow, $r);
                $lastCol = max($lastCol, $cIdx);
            }
        }

        return ['rows' => $lastRow, 'cols' => $lastCol];
    }

    /**
     * Render a single worksheet into a pixel-faithful HTML table matching Excel's geometry,
     * borders, fills, fonts, alignments, and merged cells.
     */
    private function renderSheetTable(Worksheet $sheet, int $maxRow, int $maxCol): string
    {
        // Pre-map merged cells: master => [colspan, rowspan], covered => true
        $mergeMaster = [];
        $mergeCovered = [];
        foreach ($sheet->getMergeCells() as $range) {
            [$start, $end] = Coordinate::rangeBoundaries($range);
            $c1 = $start[0];
            $r1 = $start[1];
            $c2 = min($end[0], $maxCol);
            $r2 = min($end[1], $maxRow);
            if ($r1 > $maxRow || $c1 > $maxCol) {
                continue;
            }
            $mergeMaster["{$r1}:{$c1}"] = [
                'colspan' => max(1, $c2 - $c1 + 1),
                'rowspan' => max(1, $r2 - $r1 + 1),
                'r2' => $r2,
                'c2' => $c2,
            ];
            for ($r = $r1; $r <= $r2; $r++) {
                for ($c = $c1; $c <= $c2; $c++) {
                    if ($r === $r1 && $c === $c1) {
                        continue;
                    }
                    $mergeCovered["{$r}:{$c}"] = true;
                }
            }
        }

        // Exact Excel column widths -> CSS pixels (~7.2px per Excel character width)
        $defaultColWidth = (float) $sheet->getDefaultColumnDimension()->getWidth();
        if ($defaultColWidth <= 0) {
            $defaultColWidth = 8.43;
        }

        $colGroup = '<colgroup>';
        for ($c = 1; $c <= $maxCol; $c++) {
            $colLetter = Coordinate::stringFromColumnIndex($c);
            $dim = $sheet->getColumnDimension($colLetter);
            if (! $dim->getVisible()) {
                $colGroup .= '<col style="width:0px;display:none;">';

                continue;
            }
            $w = (float) $dim->getWidth();
            $px = (int) round(($w > 0 ? $w : $defaultColWidth) * 7.4);
            $px = max(14, min(420, $px));
            $colGroup .= "<col style='width:{$px}px;'>";
        }
        $colGroup .= '</colgroup>';

        $defaultRowHeight = (float) $sheet->getDefaultRowDimension()->getRowHeight();
        if ($defaultRowHeight <= 0) {
            $defaultRowHeight = 15.0;
        }

        $tbody = '<tbody>';
        for ($r = 1; $r <= $maxRow; $r++) {
            $rowDim = $sheet->getRowDimension($r);
            if (! $rowDim->getVisible()) {
                continue;
            }
            $rh = (float) $rowDim->getRowHeight();
            $pt = $rh > 0 ? $rh : $defaultRowHeight;
            $tbody .= "<tr style='height:{$pt}pt;'>";

            for ($c = 1; $c <= $maxCol; $c++) {
                $key = "{$r}:{$c}";
                if (isset($mergeCovered[$key])) {
                    continue;
                }

                $colLetter = Coordinate::stringFromColumnIndex($c);
                if (! $sheet->getColumnDimension($colLetter)->getVisible()) {
                    continue;
                }

                $span = $mergeMaster[$key] ?? null;
                $attrs = '';
                if ($span) {
                    if ($span['colspan'] > 1) {
                        $attrs .= " colspan='{$span['colspan']}'";
                    }
                    if ($span['rowspan'] > 1) {
                        $attrs .= " rowspan='{$span['rowspan']}'";
                    }
                }

                $cell = $sheet->getCell([$c, $r]);
                $styleCss = $this->buildCellCss($sheet, $r, $c, $span);
                $styleAttr = $styleCss !== '' ? " style='{$styleCss}'" : '';

                try {
                    $display = (string) $cell->getFormattedValue();
                } catch (\Throwable) {
                    $display = (string) $cell->getValue();
                }

                $escaped = $display !== '' ? nl2br(e($display), false) : '';
                $tbody .= "<td{$attrs}{$styleAttr}>{$escaped}</td>";
            }

            $tbody .= '</tr>';
        }
        $tbody .= '</tbody>';

        return "<table class='rot-grid'>{$colGroup}{$tbody}</table>";
    }

    /**
     * Build inline CSS for a cell (or merged cell block, inheriting outer edges for clean borders).
     *
     * @param  array{colspan: int, rowspan: int, r2: int, c2: int}|null  $span
     */
    private function buildCellCss(Worksheet $sheet, int $r, int $c, ?array $span): string
    {
        $style = $sheet->getStyle([$c, $r]);
        $css = [];

        // Background fill
        $fill = $style->getFill();
        $fillType = $fill->getFillType();
        if ($fillType !== Fill::FILL_NONE && $fillType !== null) {
            $bgRgb = strtoupper((string) $fill->getStartColor()->getRGB());
            if (preg_match('/^[0-9A-F]{6}$/', $bgRgb)) {
                $css[] = "background-color:#{$bgRgb}";
            }
        }

        // Font styling
        $font = $style->getFont();
        $fontColor = strtoupper((string) $font->getColor()->getRGB());
        if (preg_match('/^[0-9A-F]{6}$/', $fontColor) && $fontColor !== '000000') {
            $css[] = "color:#{$fontColor}";
        }
        $fontSize = (float) $font->getSize();
        if ($fontSize > 0) {
            $css[] = "font-size:{$fontSize}pt";
        }
        if ($font->getBold()) {
            $css[] = 'font-weight:700';
        }
        if ($font->getItalic()) {
            $css[] = 'font-style:italic';
        }

        // Alignment
        $align = $style->getAlignment();
        $hAlign = match ($align->getHorizontal()) {
            Alignment::HORIZONTAL_CENTER, Alignment::HORIZONTAL_CENTER_CONTINUOUS => 'center',
            Alignment::HORIZONTAL_RIGHT => 'right',
            Alignment::HORIZONTAL_LEFT => 'left',
            default => null,
        };
        if ($hAlign !== null) {
            $css[] = "text-align:{$hAlign}";
        }
        $vAlign = match ($align->getVertical()) {
            Alignment::VERTICAL_TOP => 'top',
            Alignment::VERTICAL_BOTTOM => 'bottom',
            default => 'middle',
        };
        $css[] = "vertical-align:{$vAlign}";
        if ($align->getWrapText()) {
            $css[] = 'white-space:normal';
        }

        // Borders (for merged blocks, inspect outer boundary cells for right & bottom edges!)
        $rEnd = $span ? $span['r2'] : $r;
        $cEnd = $span ? $span['c2'] : $c;

        $topBorder = $this->borderCss($style->getBorders()->getTop());
        $leftBorder = $this->borderCss($style->getBorders()->getLeft());
        $bottomBorder = $this->borderCss($sheet->getStyle([$c, $rEnd])->getBorders()->getBottom());
        $rightBorder = $this->borderCss($sheet->getStyle([$cEnd, $r])->getBorders()->getRight());

        if ($topBorder !== null) {
            $css[] = "border-top:{$topBorder}";
        }
        if ($rightBorder !== null) {
            $css[] = "border-right:{$rightBorder}";
        }
        if ($bottomBorder !== null) {
            $css[] = "border-bottom:{$bottomBorder}";
        }
        if ($leftBorder !== null) {
            $css[] = "border-left:{$leftBorder}";
        }

        return implode(';', $css);
    }

    private function borderCss(Border $border): ?string
    {
        $bStyle = $border->getBorderStyle();
        if ($bStyle === Border::BORDER_NONE || $bStyle === null || $bStyle === '') {
            return null;
        }

        $rgb = strtoupper((string) $border->getColor()->getRGB());
        $color = preg_match('/^[0-9A-F]{6}$/', $rgb) ? "#{$rgb}" : '#000000';

        return match ($bStyle) {
            Border::BORDER_THICK => "2.5px solid {$color}",
            Border::BORDER_MEDIUM => "1.8px solid {$color}",
            Border::BORDER_DOUBLE => "3px double {$color}",
            Border::BORDER_DASHED, Border::BORDER_MEDIUMDASHED => "1px dashed {$color}",
            Border::BORDER_DOTTED => "1px dotted {$color}",
            default => "1px solid {$color}",
        };
    }

    /**
     * Build inline CSS for Excel's native sheet tab color with automatic readable contrast.
     */
    private function buildTabColorStyle(Worksheet $sheet): string
    {
        $rgb = strtoupper(trim((string) $sheet->getTabColor()->getRGB()));
        if (! preg_match('/^[0-9A-F]{6}$/', $rgb) || $rgb === '000000' || $rgb === 'FFFFFF') {
            return '';
        }

        $r = hexdec(substr($rgb, 0, 2));
        $g = hexdec(substr($rgb, 2, 2));
        $b = hexdec(substr($rgb, 4, 2));
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
        $fg = $luminance > 0.62 ? '#0f172a' : '#ffffff';

        return " style='--tab-bg:#{$rgb};--tab-fg:{$fg};'";
    }

    private function wrapInteractiveDocument(string $tabs, string $panes, int $firstVisible): string
    {
        return <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<!-- cbm-rot-mobile-v1 -->
<title>Aircraft Rotation Viewer</title>
<style>
* { box-sizing: border-box; }
html, body {
    margin: 0;
    padding: 0;
    height: 100%;
    width: 100%;
    background: #ffffff;
    color: #000000;
    font-family: Calibri, Arial, Helvetica, sans-serif;
    overflow: hidden;
}
.excel-shell {
    display: flex;
    flex-direction: column;
    height: 100%;
    width: 100%;
}
.excel-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 6px 12px;
    background: #f8fafc;
    border-bottom: 1px solid #cbd5e1;
    flex-shrink: 0;
    flex-wrap: wrap;
}
.excel-search {
    display: flex;
    align-items: center;
    gap: 6px;
}
.excel-search input {
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 4px 9px;
    font-size: 12px;
    width: 210px;
    outline: none;
    background: #fff;
    color: #0f172a;
}
.excel-search input:focus { border-color: #2563eb; }
.excel-search-count { font-size: 11px; color: #64748b; font-weight: 600; min-width: 54px; }
.excel-controls {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    color: #334155;
    font-weight: 600;
}
.excel-controls input[type="range"] { width: 96px; cursor: pointer; accent-color: #2563eb; }
.excel-btn {
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #1e293b;
    border-radius: 6px;
    padding: 4px 10px;
    font-size: 11.5px;
    font-weight: 700;
    cursor: pointer;
}
.excel-btn:hover { background: #e2e8f0; }
.excel-btn-primary {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
}
.excel-btn-primary:hover { background: #1d4ed8; }

.excel-viewport {
    flex: 1;
    overflow: auto;
    -webkit-overflow-scrolling: touch;
    touch-action: pan-x pan-y;
    background: #ffffff;
    padding: 8px 10px 18px;
}
.pane {
    display: none;
    transform-origin: top left;
}
.pane.on { display: block; }

/* Pixel-Faithful Excel Table Grid */
table.rot-grid {
    border-collapse: collapse;
    table-layout: fixed;
    width: max-content;
    background: #ffffff;
}
table.rot-grid td {
    padding: 0 2px;
    white-space: nowrap;
    overflow: visible;
    line-height: 1.12;
    font-size: 10pt;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
}
table.rot-grid td.rot-hit {
    outline: 3px solid #f59e0b !important;
    outline-offset: -1px;
    box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.35);
    position: relative;
    z-index: 3;
}

/* Authentic Excel Colored Bottom Sheet Tab Strip */
.excel-bottombar {
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 5px 10px 0;
    background: #e2e8f0;
    border-top: 1px solid #cbd5e1;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    flex-shrink: 0;
}
.tab {
    border: 1px solid rgba(15, 23, 42, 0.16);
    border-bottom: 0;
    border-radius: 6px 6px 0 0;
    padding: 6px 13px;
    background: var(--tab-bg, #f1f5f9);
    color: var(--tab-fg, #334155);
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    cursor: pointer;
    opacity: 0.84;
    transition: opacity .15s, transform .15s;
}
.tab:hover { opacity: 1; }
.tab.on {
    opacity: 1;
    box-shadow: 0 -3px 0 0 #0f172a inset, 0 -1px 6px rgba(15, 23, 42, 0.14);
    transform: translateY(-1px);
    padding-bottom: 7px;
}

@media (max-width: 640px) {
    .excel-topbar { padding: 6px 8px; gap: 6px; }
    .excel-search { width: 100%; }
    .excel-search input { flex: 1 1 auto; width: auto; min-width: 0; font-size: 16px; padding: 6px 9px; }
    .excel-controls { width: 100%; justify-content: space-between; flex-wrap: wrap; gap: 6px; font-size: 11px; }
    .excel-controls input[type="range"] { flex: 1 1 80px; width: auto; min-width: 64px; }
    .excel-btn { padding: 6px 10px; font-size: 12px; }
    .tab { padding: 8px 14px; font-size: 12.5px; }
}
@media print {
    @page { size: A3 landscape; margin: 6mm; }
    html, body, .excel-shell, .excel-viewport { height: auto !important; overflow: visible !important; }
    .excel-topbar, .excel-bottombar { display: none !important; }
    .pane { display: none !important; zoom: 0.68 !important; }
    .pane.on { display: block !important; }
}
</style>
</head>
<body>
<div class="excel-shell">
    <div class="excel-topbar">
        <div class="excel-search">
            <input type="search" id="regSearch" placeholder="Cari Reg / STA / Flt (mis. LSO, CGK, 890)..." autocomplete="off">
            <button type="button" class="excel-btn" id="prevHit" title="Sebelumnya">&lsaquo;</button>
            <button type="button" class="excel-btn" id="nextHit" title="Berikutnya">&rsaquo;</button>
            <span class="excel-search-count" id="hitCount"></span>
        </div>
        <div class="excel-controls">
            <span>Zoom</span>
            <input type="range" id="zoomSlider" min="0.25" max="1.35" step="0.05" value="0.72">
            <strong id="zoomLabel" style="min-width:38px;">72%</strong>
            <button type="button" class="excel-btn" id="fitBtn">Auto Fit</button>
            <button type="button" class="excel-btn excel-btn-primary" onclick="window.print()">Print / PDF</button>
        </div>
    </div>

    <div class="excel-viewport" id="viewport">
        {$panes}
    </div>

    <div class="excel-bottombar" role="tablist">
        {$tabs}
    </div>
</div>
<script>
(function(){
    var tabs = Array.prototype.slice.call(document.querySelectorAll('.tab'));
    var panes = Array.prototype.slice.call(document.querySelectorAll('.pane'));
    var viewport = document.getElementById('viewport');
    var zoomSlider = document.getElementById('zoomSlider');
    var zoomLabel = document.getElementById('zoomLabel');
    var fitBtn = document.getElementById('fitBtn');
    var searchInput = document.getElementById('regSearch');
    var hitCountEl = document.getElementById('hitCount');
    var prevHitBtn = document.getElementById('prevHit');
    var nextHitBtn = document.getElementById('nextHit');
    var hits = [], hitIdx = -1;

    function activePane() { return document.querySelector('.pane.on'); }

    function applyZoom(val) {
        var clamped = Math.max(0.25, Math.min(1.35, parseFloat(val) || 0.72));
        zoomSlider.value = clamped.toFixed(2);
        zoomLabel.textContent = Math.round(clamped * 100) + '%';
        panes.forEach(function(p){ p.style.zoom = clamped; });
        try { localStorage.setItem('cbm_rot_zoom', clamped.toFixed(2)); } catch(e) {}
    }

    function autoFit() {
        var pane = activePane();
        if (!pane) return;
        var tbl = pane.querySelector('table');
        if (!tbl) return;
        pane.style.zoom = 1;
        var tableW = tbl.scrollWidth || tbl.offsetWidth || 1200;
        var viewW = Math.max(240, viewport.clientWidth - 16);
        var ratio = Math.min(1.0, Math.max(0.25, viewW / tableW));
        applyZoom(ratio);
    }

    function showTab(i) {
        tabs.forEach(function(t){ t.classList.toggle('on', String(t.dataset.i) === String(i)); });
        panes.forEach(function(p){ p.classList.toggle('on', p.id === 'p' + i); });
        try { localStorage.setItem('cbm_rot_tab', String(i)); } catch(e) {}
        runSearch();
    }

    tabs.forEach(function(t){
        t.addEventListener('click', function(){ showTab(t.dataset.i); });
    });

    zoomSlider.addEventListener('input', function(){ applyZoom(zoomSlider.value); });
    fitBtn.addEventListener('click', autoFit);

    function clearHits() {
        hits.forEach(function(el){ el.classList.remove('rot-hit'); });
        hits = []; hitIdx = -1;
        hitCountEl.textContent = '';
    }

    function focusHit(idx) {
        if (!hits.length) return;
        hitIdx = (idx + hits.length) % hits.length;
        hitCountEl.textContent = (hitIdx + 1) + ' / ' + hits.length;
        hits[hitIdx].scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
    }

    function runSearch() {
        clearHits();
        var q = (searchInput.value || '').trim().toUpperCase();
        if (!q) return;
        var pane = activePane();
        if (!pane) return;
        var cells = pane.querySelectorAll('td');
        for (var k = 0; k < cells.length; k++) {
            var txt = (cells[k].textContent || '').trim().toUpperCase();
            if (txt && txt.indexOf(q) !== -1) {
                cells[k].classList.add('rot-hit');
                hits.push(cells[k]);
            }
        }
        if (hits.length) { focusHit(0); } else { hitCountEl.textContent = '0 hasil'; }
    }

    searchInput.addEventListener('input', runSearch);
    prevHitBtn.addEventListener('click', function(){ focusHit(hitIdx - 1); });
    nextHitBtn.addEventListener('click', function(){ focusHit(hitIdx + 1); });

    showTab('{$firstVisible}');
    var savedZoom = null;
    try { savedZoom = localStorage.getItem('cbm_rot_zoom'); } catch(e) {}
    if (savedZoom) { applyZoom(savedZoom); } else { autoFit(); }
})();
</script>
</body>
</html>
HTML;
    }

    private function wrapPdfDocument(string $panes): string
    {
        return <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Aircraft Rotation PDF</title>
<style>
@page {
    size: A3 landscape;
    margin: 6mm;
}
* { box-sizing: border-box; }
html, body {
    margin: 0;
    padding: 0;
    background: #ffffff;
    color: #000000;
    font-family: Calibri, Arial, Helvetica, sans-serif;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
}
.pdf-sheet {
    page-break-after: always;
    break-after: page;
    width: 100%;
    overflow: hidden;
}
.pdf-sheet:last-child {
    page-break-after: auto;
    break-after: auto;
}
.pdf-sheet-title {
    font-size: 11px;
    font-weight: 700;
    color: #0f172a;
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
    padding: 3px 8px;
    margin-bottom: 4px;
    display: inline-block;
    border-radius: 3px;
}
table.rot-grid {
    border-collapse: collapse;
    table-layout: fixed;
    width: max-content;
    background: #ffffff;
    zoom: 0.58;
}
table.rot-grid td {
    padding: 0 2px;
    white-space: nowrap;
    overflow: visible;
    line-height: 1.12;
    font-size: 10pt;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
}
</style>
</head>
<body>
{$panes}
</body>
</html>
HTML;
    }
}
