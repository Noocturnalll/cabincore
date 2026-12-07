<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PivotRekapSheet implements Export, FromArray, WithStyles, WithTitle
{
    protected string $sheetTitle;

    protected string $reportTitle;

    /** @var array<string, string> */
    protected array $metadata;

    /** @var array<int, array{title: string, headers: array<int, string>, rows: array<int, array<int, mixed>>, totalRow?: array<int, mixed>}> */
    protected array $tables;

    /** @var array<int, string> */
    protected array $boldRowTypes = [];

    /** @var array<int, array{headerRow: int, firstDataRow: int|null, lastDataRow: int|null, totalRow: int|null, colCount: int}> */
    protected array $tableSpans = [];

    public function __construct(string $sheetTitle, string $reportTitle, array $metadata, array $tables)
    {
        $this->sheetTitle = $sheetTitle;
        $this->reportTitle = $reportTitle;
        $this->metadata = $metadata;
        $this->tables = $tables;
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }

    public function array(): array
    {
        $this->boldRowTypes = [];
        $this->tableSpans = [];
        $data = [];

        // 1. Title Block
        $data[] = [$this->reportTitle];
        $this->boldRowTypes[count($data)] = 'main_title';

        foreach ($this->metadata as $label => $val) {
            $data[] = [$label.':', $val];
            $this->boldRowTypes[count($data)] = 'meta';
        }

        $data[] = ['']; // Empty separator

        // 2. Tables
        foreach ($this->tables as $tbl) {
            $colCount = max(1, count($tbl['headers'] ?? []));

            // Table Section Header
            $data[] = [$tbl['title']];
            $this->boldRowTypes[count($data)] = 'table_title';

            // Table Column Headers
            $data[] = $tbl['headers'];
            $headerRow = count($data);
            $this->boldRowTypes[$headerRow] = 'table_header';

            // Table Data Rows
            $firstDataRow = null;
            $lastDataRow = null;
            foreach ($tbl['rows'] as $r) {
                $data[] = $r;
                $rowIdx = count($data);
                if ($firstDataRow === null) {
                    $firstDataRow = $rowIdx;
                }
                $lastDataRow = $rowIdx;
            }

            // Table Total Row (if provided)
            $totalRowIdx = null;
            if (! empty($tbl['totalRow'])) {
                $data[] = $tbl['totalRow'];
                $totalRowIdx = count($data);
                $this->boldRowTypes[$totalRowIdx] = 'table_total';
            }

            $this->tableSpans[] = [
                'headerRow' => $headerRow,
                'firstDataRow' => $firstDataRow,
                'lastDataRow' => $lastDataRow,
                'totalRow' => $totalRowIdx,
                'colCount' => $colCount,
            ];

            $data[] = ['']; // Spacing between tables
        }

        return $data;
    }

    public function styles(Worksheet $sheet): ?array
    {
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);
        $sheet->setShowGridlines(true);

        $styles = [
            1 => [
                'font' => ['name' => 'Calibri', 'bold' => true, 'size' => 14, 'color' => ['rgb' => '0F172A']],
            ],
        ];
        $sheet->getRowDimension(1)->setRowHeight(26);

        foreach ($this->boldRowTypes as $rowNum => $type) {
            switch ($type) {
                case 'meta':
                    $sheet->getStyle("A{$rowNum}:B{$rowNum}")->applyFromArray([
                        'font' => ['size' => 9.5, 'color' => ['rgb' => '334155']],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'F8FAFC'],
                        ],
                        'borders' => [
                            'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']],
                        ],
                        'alignment' => [
                            'vertical' => Alignment::VERTICAL_CENTER,
                        ],
                    ]);
                    $sheet->getStyle("A{$rowNum}")->getFont()->setBold(true);
                    $sheet->getRowDimension($rowNum)->setRowHeight(19);
                    break;

                case 'table_title':
                    $sheet->getStyle("A{$rowNum}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '1E3A8A']],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                    $sheet->getRowDimension($rowNum)->setRowHeight(22);
                    break;
            }
        }

        $maxColCount = 2;
        foreach ($this->tableSpans as $span) {
            $colCount = $span['colCount'];
            $maxColCount = max($maxColCount, $colCount);
            $lastCol = Coordinate::stringFromColumnIndex($colCount);
            $hdrRow = $span['headerRow'];

            // Header row
            $sheet->getStyle("A{$hdrRow}:{$lastCol}{$hdrRow}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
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
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1E3A8A']],
                ],
            ]);
            $sheet->getStyle("A{$hdrRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getRowDimension($hdrRow)->setRowHeight(26);

            // Data rows
            if ($span['firstDataRow'] !== null && $span['lastDataRow'] !== null) {
                $r1 = $span['firstDataRow'];
                $r2 = $span['lastDataRow'];
                $sheet->getStyle("A{$r1}:{$lastCol}{$r2}")->applyFromArray([
                    'font' => ['size' => 10, 'color' => ['rgb' => '0F172A']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                    ],
                ]);
                $sheet->getStyle("A{$r1}:A{$r2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                if ($colCount > 1) {
                    $sheet->getStyle("B{$r1}:{$lastCol}{$r2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }

                // Subtle zebra striping on data rows
                for ($r = $r1 + 1; $r <= $r2; $r += 2) {
                    $sheet->getStyle("A{$r}:{$lastCol}{$r}")->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB('F8FAFC');
                }
            }

            // Total row
            if ($span['totalRow'] !== null) {
                $tr = $span['totalRow'];
                $sheet->getStyle("A{$tr}:{$lastCol}{$tr}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F172A']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'E2E8F0'],
                    ],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => [
                        'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '64748B']],
                        'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '1E3A8A']],
                        'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                        'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                    ],
                ]);
                $sheet->getStyle("A{$tr}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                if ($colCount > 1) {
                    $sheet->getStyle("B{$tr}:{$lastCol}{$tr}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }
                $sheet->getRowDimension($tr)->setRowHeight(23);
            }
        }

        // Smart capped column widths (12..42 chars) across sheet rows (excluding row 1 main banner)
        $highestRow = max(1, $sheet->getHighestRow());
        $highestColIndex = max($maxColCount, Coordinate::columnIndexFromString($sheet->getHighestColumn()));
        for ($colIdx = 1; $colIdx <= $highestColIndex; $colIdx++) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $maxLen = 0;
            for ($r = 2; $r <= $highestRow; $r++) {
                // Skip full-row section title text in column A when sizing column A width
                if ($colIdx === 1 && ($this->boldRowTypes[$r] ?? '') === 'table_title') {
                    continue;
                }
                $val = trim((string) $sheet->getCell("{$colLetter}{$r}")->getValue());
                $len = mb_strlen($val);
                if ($len > $maxLen) {
                    $maxLen = $len;
                }
            }
            $minW = $colIdx === 1 ? 22 : 11;
            $sheet->getColumnDimension($colLetter)->setWidth(max($minW, min(42, $maxLen + 4)));
        }

        // Print setup: Landscape, A4, fit to 1 page wide
        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setFitToPage(true);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);

        return $styles;
    }
}

