<?php

namespace App\Exports\Sheets;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DetailDataSheet implements Export, FromCollection, WithEvents, WithHeadings, WithTitle
{
    protected Collection $collection;

    /** @var array<int, string> */
    protected array $headings;

    protected string $title;

    /** @var array<int, mixed>|null */
    protected ?array $footerRow;

    public function __construct($arg1, array $headings, $arg3 = 'Data Detail', ?array $footerRow = null)
    {
        if ($arg1 instanceof Collection) {
            $this->collection = $arg1;
            $this->title = is_string($arg3) ? $arg3 : 'Data Detail';
        } else {
            $this->title = is_string($arg1) ? $arg1 : 'Data Detail';
            $this->collection = $arg3 instanceof Collection ? $arg3 : collect($arg3);
        }
        $this->headings = array_values($headings);
        $this->footerRow = $footerRow;
    }

    public function collection(): Collection
    {
        if ($this->footerRow !== null && $this->collection->isNotEmpty()) {
            return $this->collection->concat([$this->footerRow]);
        }

        return $this->collection;
    }

    /** @return array<int, string> */
    public function headings(): array
    {
        return $this->headings;
    }

    public function title(): string
    {
        return $this->title;
    }

    /** @return array<string, callable> */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $this->styleSheet($event->sheet->getDelegate());
            },
        ];
    }

    private function styleSheet(Worksheet $sheet): void
    {
        $colCount = count($this->headings);
        if ($colCount === 0) {
            return;
        }

        $hasFooter = $this->footerRow !== null && $this->collection->isNotEmpty();
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $lastRow = max(1, $sheet->getHighestRow());
        $dataLastRow = $hasFooter ? max(1, $lastRow - 1) : $lastRow;

        // 1. Header Row (Row 1) — Deep Navy table header
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => 10,
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E3A8A'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '1E3A8A'],
                ],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // 2. Data Body (Rows 2..$dataLastRow)
        if ($dataLastRow >= 2) {
            $sheet->getStyle("A2:{$lastCol}{$dataLastRow}")->applyFromArray([
                'font' => [
                    'name' => 'Calibri',
                    'size' => 10,
                    'color' => ['rgb' => '0F172A'],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CBD5E1'],
                    ],
                ],
            ]);

            // Zebra striping on alternating data rows (capped at 5,000 rows for performance)
            $zebraLimit = min($dataLastRow, 5000);
            for ($r = 3; $r <= $zebraLimit; $r += 2) {
                $sheet->getStyle("A{$r}:{$lastCol}{$r}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F8FAFC');
            }

            // Column alignment & wrapping based on normalized headings
            $statusColumns = [];
            foreach ($this->headings as $idx => $heading) {
                $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
                $norm = strtoupper(trim((string) $heading));
                $align = $this->resolveHorizontalAlignment($norm);

                $colAlignment = $sheet->getStyle("{$colLetter}2:{$colLetter}{$dataLastRow}")->getAlignment();
                $colAlignment->setHorizontal($align);
                if ($align === Alignment::HORIZONTAL_LEFT) {
                    $colAlignment->setWrapText(true);
                }

                if (in_array($norm, ['STATUS', 'STATUS WO'], true)) {
                    $statusColumns[] = $colLetter;
                }
            }

            // Semantic status pill tinting
            if ($statusColumns !== []) {
                $statusLimit = min($dataLastRow, 3000);
                foreach ($statusColumns as $colLetter) {
                    for ($r = 2; $r <= $statusLimit; $r++) {
                        $val = strtoupper(trim((string) $sheet->getCell("{$colLetter}{$r}")->getValue()));
                        $palette = $this->statusPalette($val);
                        if ($palette === null) {
                            continue;
                        }

                        $style = $sheet->getStyle("{$colLetter}{$r}");
                        $style->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()->setRGB($palette['bg']);
                        $style->getFont()
                            ->setBold(true)
                            ->getColor()->setRGB($palette['fg']);
                    }
                }
            }
        }

        // 3. Optional Footer / Grand Total Row
        if ($hasFooter) {
            $sheet->getStyle("A{$lastRow}:{$lastCol}{$lastRow}")->applyFromArray([
                'font' => [
                    'name' => 'Calibri',
                    'size' => 10,
                    'bold' => true,
                    'color' => ['rgb' => '0F172A'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E2E8F0'],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'top' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '64748B'],
                    ],
                    'bottom' => [
                        'borderStyle' => Border::BORDER_DOUBLE,
                        'color' => ['rgb' => '1E3A8A'],
                    ],
                    'left' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CBD5E1'],
                    ],
                    'right' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CBD5E1'],
                    ],
                ],
            ]);
            foreach ($this->headings as $idx => $heading) {
                $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
                $align = $this->resolveHorizontalAlignment(strtoupper(trim((string) $heading)));
                $sheet->getStyle("{$colLetter}{$lastRow}")->getAlignment()->setHorizontal($align);
            }
            $sheet->getRowDimension($lastRow)->setRowHeight(24);
        }

        // 4. Freeze header row & set AutoFilter (excluding footer row)
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$lastCol}{$dataLastRow}");
        $sheet->setShowGridlines(true);

        // 5. Smart capped column widths (sample header + first 250 rows + footer row)
        $this->applySmartColumnWidths($sheet, $colCount, $lastRow);

        // 6. Print setup: Landscape, A4, fit to 1 page wide, repeat row 1
        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setFitToPage(true);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
        $pageSetup->setRowsToRepeatAtTopByStartAndEnd(1, 1);
    }

    private function resolveHorizontalAlignment(string $normHeading): string
    {
        if (preg_match('/^(TOTAL.*|GRAND TOTAL|MAN HOURS?|.*MHRS.*|TARGET|ACHIEVEMENT|JUMLAH|PLANNED|UNPLANNED|%.*|MP|RON|TRANSIT|GENERAL.*|DCI|DCE|CML .*|DBI .*|WO|DMI|NSRDI)$/i', $normHeading)) {
            return Alignment::HORIZONTAL_RIGHT;
        }

        if (preg_match('/^(NO|ID|DATE|.*DATE.*|STA|.*STA|STATION|SHIFT|STATUS|STATUS WO|AOC|TYPE|A\/C TYPE|AC TYPE|A\/C REG|AC REG|REG|A\/C STATUS|AC STATUS|WG|ATA|RII|ETOPS|ERU|IERA|RII\s*\/\s*ETOPS\s*\/\s*ERU\s*\/\s*IERA|TASK CARD|DEFER.*|SITE|CAT|CATEGORY|DOC TYPE|TASK TYPE|CODE REASON|CODE OPEN|START.*|FINISH.*|STD|ATD|ATA|MP\s*\d+|MP INCH|GROUND TIME|PIC|HIGHLIGHT|UMUR OPEN|CLASS WO|PLANNER|PPC ONDUTY)$/i', $normHeading)) {
            return Alignment::HORIZONTAL_CENTER;
        }

        return Alignment::HORIZONTAL_LEFT;
    }

    /** @return array{bg: string, fg: string}|null */
    private function statusPalette(string $upperStatus): ?array
    {
        if (in_array($upperStatus, ['CLOSED', 'CLOSE', 'DONE', 'ACHIEVED', 'COMPLETED', 'RELEASED', 'ON TIME'], true)) {
            return ['bg' => 'DCFCE7', 'fg' => '166534'];
        }

        if (in_array($upperStatus, ['OPEN', 'NOT ACHIEVED', 'HOLD', 'DELAY', 'PENDING', 'OVERDUE'], true)) {
            return ['bg' => 'FEE2E2', 'fg' => '991B1B'];
        }

        if (in_array($upperStatus, ['CANCEL', 'CANCELLED', 'CANCELED', 'IN PROGRESS', 'ONGOING'], true)) {
            return ['bg' => 'FEF3C7', 'fg' => '92400E'];
        }

        return null;
    }

    private function applySmartColumnWidths(Worksheet $sheet, int $colCount, int $lastRow): void
    {
        $sampleRows = range(1, min($lastRow, 251));
        if ($lastRow > 251) {
            $sampleRows[] = $lastRow;
        }

        for ($colIdx = 1; $colIdx <= $colCount; $colIdx++) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $maxLen = 0;

            foreach ($sampleRows as $r) {
                $val = (string) $sheet->getCell("{$colLetter}{$r}")->getValue();
                if ($val === '') {
                    continue;
                }
                foreach (explode("\n", $val) as $line) {
                    $len = mb_strlen(trim($line));
                    if ($len > $maxLen) {
                        $maxLen = $len;
                    }
                }
            }

            $headingNorm = strtoupper(trim((string) ($this->headings[$colIdx - 1] ?? '')));
            $minWidth = in_array($headingNorm, ['NO', 'ID', 'STA', 'WG', 'RII', 'ETOPS', 'ERU', 'IERA', 'AOC'], true) ? 8 : 11;
            $width = max($minWidth, min(44, $maxLen + 4));

            $sheet->getColumnDimension($colLetter)->setWidth($width);
        }
    }
}

