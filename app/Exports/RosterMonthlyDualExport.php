<?php

namespace App\Exports;

use App\Services\Roster\RosterManpowerService;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class RosterMonthlyDualExport implements Export, FromArray, ShouldAutoSize, WithEvents, WithTitle
{
    /** @var array<string, mixed> */
    private array $matrix;

    /** @param string|array<int, string>|null $station */
    public function __construct(
        private readonly string $monthYm,
        private readonly string|array|null $station = null,
        private readonly ?string $team = null,
        private readonly ?string $categoryFilter = null,
        private readonly string $search = '',
        private readonly string $viewMode = 'dual',
        private readonly ?string $supervisor = null,
        private readonly ?string $aoc = null
    ) {
        @ini_set('memory_limit', '1G');
        $service = app(RosterManpowerService::class);
        $this->matrix = $service->monthlyMatrix(
            $this->monthYm,
            $this->station,
            $this->team,
            $this->categoryFilter,
            $this->search,
            $this->supervisor,
            $this->aoc
        );
    }

    public function title(): string
    {
        return substr((string) ($this->matrix['month_label_id'] ?? ('ROSTER '.substr($this->monthYm, 0, 7))), 0, 31);
    }

    /** @return array<int, array<int, mixed>> */
    public function array(): array
    {
        $days = $this->matrix['days'];
        $rows = $this->matrix['rows'];
        $dailyTotals = $this->matrix['daily_totals'];
        $attDailyCounts = $this->matrix['att_daily_counts'] ?? [];
        $monthLabelId = (string) ($this->matrix['month_label_id'] ?? strtoupper($this->monthYm));
        $isDual = $this->viewMode === 'dual';
        $trailingHeaders = ['WORK', 'TR', 'SPD', 'ASM', 'OFF/C/S', 'CBM', 'PAINT', 'AIEC', 'MISM'];

        $sheet = [];

        // Row 1: Title Banner (matches DESEMBER 2026 A1:F1)
        $sheet[] = ["ROSTER KERJA {$monthLabelId} - CLUSTER CABIN MAINTENANCE"];

        // Row 2: Blank spacer row
        $sheet[] = [''];

        // Row 3: Indonesian weekday header row above date columns (SEL, RAB, KAM, JUM, SAB, MIN, SEN)
        $hDay = ['', '', '', '', '', '', ''];
        foreach ($days as $d) {
            $weekdayId = (string) ($d['weekday_id'] ?? strtoupper((string) $d['weekday']));
            if ($isDual) {
                $hDay[] = $weekdayId;
                $hDay[] = $weekdayId;
            } else {
                $hDay[] = $weekdayId;
            }
        }
        $hDay = array_merge($hDay, array_fill(0, count($trailingHeaders), ''));
        $sheet[] = $hDay;

        // Row 4: Main Table Header (No, Nama, No. Id, Sta, AOC, Jabatan, Under, R.1, 1, ...)
        $hMain = ['No', 'Nama', 'No. Id', 'Sta', 'AOC', 'Jabatan', 'Under'];
        foreach ($days as $d) {
            if ($isDual) {
                $hMain[] = 'R.'.$d['day'];
                $hMain[] = (int) $d['day'];
            } elseif ($this->viewMode === 'kehadiran') {
                $hMain[] = (int) $d['day'];
            } else {
                $hMain[] = 'R.'.$d['day'];
            }
        }
        $hMain = array_merge($hMain, $trailingHeaders);
        $sheet[] = $hMain;

        // Row 5+: Employee Data Rows
        foreach (array_values($rows) as $idx => $row) {
            $supervisor = (string) ($row['supervisor'] ?? '');
            $rData = [
                $idx + 1,
                $row['employee_name'],
                $row['employee_id'],
                $row['station'],
                $row['aoc'] ?: '-',
                $row['position'],
                $supervisor !== '' && $supervisor !== 'TANPA ATASAN' ? $supervisor : '-',
            ];

            foreach ($days as $d) {
                $cell = $row['cells'][$d['date']] ?? null;
                $code = $cell ? $cell['code'] : 'OFF';
                $attCode = $cell['att_code'] ?? '-';

                if ($isDual) {
                    $rData[] = $code;
                    $rData[] = $attCode ?: '-';
                } elseif ($this->viewMode === 'kehadiran') {
                    $rData[] = $attCode ?: '-';
                } else {
                    $rData[] = $code;
                }
            }

            $rData[] = $row['counts']['WORKING'];
            $rData[] = $row['counts']['TRAINING'];
            $rData[] = $row['counts']['SPD'];
            $rData[] = $row['counts']['ASSESSMENT'];
            $rData[] = $row['counts']['OFF'] + $row['counts']['CUTI'] + $row['counts']['SAKIT'];
            $rData[] = $row['dr']['cbm_jobs'];
            $rData[] = $row['dr']['painting_jobs'];
            $rData[] = $row['dr']['aiec_jobs'];
            $rData[] = $row['dr']['mismatch_days'];

            $sheet[] = $rData;
        }

        // Footer Row: Totals
        $foot = [
            '',
            'TOTAL WORKING MP',
            count($rows).' employees',
            '',
            '',
            '',
            '',
        ];
        foreach ($days as $d) {
            $t = $dailyTotals[$d['date']] ?? ['working' => 0];
            $hadirCount = $attDailyCounts[$d['date']]['H'] ?? 0;

            if ($isDual) {
                $foot[] = $t['working'];
                $foot[] = $hadirCount;
            } elseif ($this->viewMode === 'kehadiran') {
                $foot[] = $hadirCount;
            } else {
                $foot[] = $t['working'];
            }
        }
        $foot = array_merge($foot, array_fill(0, count($trailingHeaders), ''));
        $sheet[] = $foot;

        return $sheet;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $ws = $event->sheet->getDelegate();
                $days = $this->matrix['days'];
                $isDual = $this->viewMode === 'dual';
                $dateColCount = $isDual ? count($days) * 2 : count($days);
                $firstDateColIdx = 8; // Col H
                $lastDateColIdx = $firstDateColIdx + $dateColCount - 1;
                $highestCol = Coordinate::columnIndexFromString($ws->getHighestDataColumn());
                $highestColLetter = Coordinate::stringFromColumnIndex($highestCol);
                $highestRow = $ws->getHighestDataRow();
                $lastDataRow = max(4, $highestRow - 1);

                $thinBorders = [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ];

                // Row 1: Title Banner merged A1:G1
                $ws->mergeCells('A1:G1');
                $ws->getStyle('A1:G1')->applyFromArray([
                    'font' => ['name' => 'Calibri', 'bold' => true, 'size' => 14, 'color' => ['rgb' => '000000']],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $ws->getRowDimension(1)->setRowHeight(22);

                // Row 3: Weekday header bar (G3..lastDateCol3)
                if ($dateColCount > 0) {
                    $firstDateCol = Coordinate::stringFromColumnIndex($firstDateColIdx);
                    $lastDateCol = Coordinate::stringFromColumnIndex($lastDateColIdx);
                    $ws->getStyle("{$firstDateCol}3:{$lastDateCol}3")->applyFromArray([
                        'font' => ['name' => 'Calibri', 'bold' => true, 'size' => 9, 'color' => ['rgb' => '000000']],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical' => Alignment::VERTICAL_CENTER,
                        ],
                        'borders' => $thinBorders,
                    ]);
                }

                // Row 4: Main Header Bar (A4..highestCol4) — Dark Navy #1F3864, White Bold 11pt
                $ws->getStyle("A4:{$highestColLetter}4")->applyFromArray([
                    'font' => ['name' => 'Calibri', 'bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F3864']],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => $thinBorders,
                ]);
                $ws->getRowDimension(4)->setRowHeight(20);

                // Data Rows styling (Rows 5..$lastDataRow)
                if ($lastDataRow >= 5) {
                    $ws->getStyle("A5:{$highestColLetter}{$lastDataRow}")->applyFromArray([
                        'font' => ['name' => 'Calibri', 'size' => 11, 'color' => ['rgb' => '000000']],
                        'borders' => $thinBorders,
                    ]);
                    $ws->getStyle("A5:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $ws->getStyle("C5:E{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    if ($dateColCount > 0) {
                        $firstDateCol = Coordinate::stringFromColumnIndex($firstDateColIdx);
                        $lastDateCol = Coordinate::stringFromColumnIndex($lastDateColIdx);
                        $ws->getStyle("{$firstDateCol}5:{$lastDateCol}{$lastDataRow}")
                            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }
                }

                // Highlight Weekend columns (SAB & MIN): Red #FF0000 on Rows 3-4, Rose #E6B8B7 on data rows
                $colIdx = $firstDateColIdx;
                foreach ($days as $d) {
                    $span = $isDual ? 2 : 1;
                    $c1 = Coordinate::stringFromColumnIndex($colIdx);
                    $c2 = Coordinate::stringFromColumnIndex($colIdx + $span - 1);

                    // Compact column widths matching DESEMBER 2026
                    $ws->getColumnDimension($c1)->setAutoSize(false);
                    $ws->getColumnDimension($c1)->setWidth($isDual || $this->viewMode === 'roster' ? 7.5 : 5.5);
                    if ($isDual) {
                        $ws->getColumnDimension($c2)->setAutoSize(false);
                        $ws->getColumnDimension($c2)->setWidth(5.5);
                    }

                    if (! empty($d['is_weekend'])) {
                        $ws->getStyle("{$c1}3:{$c2}4")->applyFromArray([
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FF0000']],
                            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                        ]);
                        if ($lastDataRow >= 5) {
                            $ws->getStyle("{$c1}5:{$c2}{$lastDataRow}")->applyFromArray([
                                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E6B8B7']],
                            ]);
                        }
                    }

                    $colIdx += $span;
                }

                // Compact fixed widths for No, Sta & AOC
                $ws->getColumnDimension('A')->setAutoSize(false);
                $ws->getColumnDimension('A')->setWidth(6);
                $ws->getColumnDimension('D')->setAutoSize(false);
                $ws->getColumnDimension('D')->setWidth(6.5);
                $ws->getColumnDimension('E')->setAutoSize(false);
                $ws->getColumnDimension('E')->setWidth(7.5);

                // Total Row styling
                $ws->getStyle("A{$highestRow}:{$highestColLetter}{$highestRow}")->applyFromArray([
                    'font' => ['name' => 'Calibri', 'bold' => true, 'size' => 11],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                    'borders' => [
                        'top' => ['borderStyle' => Border::BORDER_THIN],
                        'bottom' => ['borderStyle' => Border::BORDER_DOUBLE],
                    ],
                ]);
                if ($dateColCount > 0) {
                    $firstDateCol = Coordinate::stringFromColumnIndex($firstDateColIdx);
                    $lastDateCol = Coordinate::stringFromColumnIndex($lastDateColIdx);
                    $ws->getStyle("{$firstDateCol}{$highestRow}:{$lastDateCol}{$highestRow}")
                        ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                $ws->freezePane('H5');
            },
        ];
    }
}
