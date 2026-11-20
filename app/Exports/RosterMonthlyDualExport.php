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
        private readonly ?string $supervisor = null
    ) {
        @ini_set('memory_limit', '1G');
        $service = app(RosterManpowerService::class);
        $this->matrix = $service->monthlyMatrix(
            $this->monthYm,
            $this->station,
            $this->team,
            $this->categoryFilter,
            $this->search,
            $this->supervisor
        );
    }

    public function title(): string
    {
        return 'KEHADIRAN '.substr($this->monthYm, 0, 7);
    }

    /** @return array<int, array<int, mixed>> */
    public function array(): array
    {
        $days = $this->matrix['days'];
        $rows = $this->matrix['rows'];
        $dailyTotals = $this->matrix['daily_totals'];
        $attDailyCounts = $this->matrix['att_daily_counts'] ?? [];
        $isDual = $this->viewMode === 'dual';

        $sheet = [];

        // Row 1: Main Header
        $h1 = ['No. ID', 'Nama Karyawan', 'Atasan Langsung', 'Division', 'Station', 'Team', 'Jabatan'];
        foreach ($days as $d) {
            $tglLabel = sprintf('Tgl %02d (%s)', $d['day'], $d['weekday']);
            if ($isDual) {
                $h1[] = $tglLabel;
                $h1[] = $tglLabel;
            } elseif ($this->viewMode === 'kehadiran') {
                $h1[] = sprintf('Tgl %02d', $d['day']);
            } else {
                $h1[] = sprintf('R%d', $d['day']);
            }
        }
        $h1 = array_merge($h1, ['WORK', 'TR', 'SPD', 'ASM', 'OFF/C/S', 'CBM', 'PAINT', 'AIEC', 'MISM']);
        $sheet[] = $h1;

        // Row 2: Sub-Header
        if ($isDual) {
            $h2 = ['No. ID', 'Nama Karyawan', 'Atasan Langsung', 'Division', 'Station', 'Team', 'Jabatan'];
            foreach ($days as $d) {
                $h2[] = 'R'.$d['day'];
                $h2[] = (string) $d['day'];
            }
            $h2 = array_merge($h2, ['WORK', 'TR', 'SPD', 'ASM', 'OFF/C/S', 'CBM', 'PAINT', 'AIEC', 'MISM']);
            $sheet[] = $h2;
        }

        // Data Rows
        foreach ($rows as $row) {
            $rData = [
                $row['employee_id'],
                $row['employee_name'],
                $row['supervisor'] ?? '-',
                $row['division'] ?? '-',
                $row['station'],
                $row['team'],
                $row['position'],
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
            'TOTAL WORKING MP',
            count($rows).' employees',
            '',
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
        $foot = array_merge($foot, ['', '', '', '', '', '', '', '', '']);
        $sheet[] = $foot;

        return $sheet;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $ws = $event->sheet->getDelegate();
                $highestCol = Coordinate::columnIndexFromString($ws->getHighestDataColumn());
                $highestRow = $ws->getHighestDataRow();
                $isDual = $this->viewMode === 'dual';

                if ($isDual) {
                    // Merge leading columns across rows 1 and 2
                    for ($c = 1; $c <= 7; $c++) {
                        $colLetter = Coordinate::stringFromColumnIndex($c);
                        $ws->mergeCells("{$colLetter}1:{$colLetter}2");
                    }

                    // Merge date columns on row 1
                    $colIdx = 8;
                    foreach ($this->matrix['days'] as $d) {
                        $c1 = Coordinate::stringFromColumnIndex($colIdx);
                        $c2 = Coordinate::stringFromColumnIndex($colIdx + 1);
                        $ws->mergeCells("{$c1}1:{$c2}1");
                        $colIdx += 2;
                    }

                    // Merge trailing summary columns across rows 1 and 2
                    for ($c = $colIdx; $c <= $highestCol; $c++) {
                        $colLetter = Coordinate::stringFromColumnIndex($c);
                        $ws->mergeCells("{$colLetter}1:{$colLetter}2");
                    }
                }

                $headerRange = 'A1:'.Coordinate::stringFromColumnIndex($highestCol).($isDual ? '2' : '1');
                $ws->getStyle($headerRange)->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                if ($isDual) {
                    // Highlight Sub-Headers
                    $colIdx = 8;
                    foreach ($this->matrix['days'] as $d) {
                        $rCol = Coordinate::stringFromColumnIndex($colIdx);
                        $hCol = Coordinate::stringFromColumnIndex($colIdx + 1);

                        $ws->getStyle("{$rCol}2")->applyFromArray([
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '334155']],
                            'font' => ['bold' => true, 'color' => ['rgb' => 'E2E8F0']],
                        ]);

                        $ws->getStyle("{$hCol}2")->applyFromArray([
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '065F46']],
                            'font' => ['bold' => true, 'color' => ['rgb' => 'A7F3D0']],
                        ]);

                        $colIdx += 2;
                    }
                }

                // Total Row styling
                $ws->getStyle("A{$highestRow}:".Coordinate::stringFromColumnIndex($highestCol).$highestRow)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                    'borders' => [
                        'top' => ['borderStyle' => Border::BORDER_THIN],
                        'bottom' => ['borderStyle' => Border::BORDER_DOUBLE],
                    ],
                ]);

                $ws->freezePane($isDual ? 'H3' : 'H2');
            },
        ];
    }
}
