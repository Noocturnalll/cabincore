<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SelfAuditStationMonitorExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles
{
    use Exportable;

    /**
     * @param  array<string, mixed>  $monitorData
     */
    public function __construct(
        protected array $monitorData
    ) {}

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        $headers = ['NO', 'STA', 'STATION NAME'];

        foreach ($this->monitorData['dates'] ?? [] as $d) {
            $headers[] = (string) ($d['short'] ?? $d['date'] ?? '');
        }

        $headers[] = 'DAYS AUDITED';
        $headers[] = 'DAYS MISSING';
        $headers[] = 'TOTAL AUDITS';
        $headers[] = 'COMPLIANCE %';

        return $headers;
    }

    /**
     * @return array<int, array<int, int|float|string>>
     */
    public function array(): array
    {
        $dates = $this->monitorData['dates'] ?? [];
        $rows = [];
        $no = 1;

        foreach ($this->monitorData['filtered_stations'] ?? [] as $station) {
            $line = [
                $no++,
                (string) ($station['code'] ?? ''),
                (string) ($station['name'] ?? ''),
            ];

            foreach ($dates as $d) {
                $ds = (string) ($d['date'] ?? '');
                $cell = $station['days'][$ds] ?? ['count' => 0, 'has_data' => false];
                $line[] = ! empty($cell['has_data'])
                    ? 'OK ('.(int) ($cell['count'] ?? 0).')'
                    : 'X';
            }

            $line[] = (int) ($station['reported_days'] ?? 0);
            $line[] = (int) ($station['missing_days'] ?? 0);
            $line[] = (int) ($station['total_audits'] ?? 0);
            $line[] = number_format((float) ($station['compliance_pct'] ?? 0), 1).'%';

            $rows[] = $line;
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $dateCount = count($this->monitorData['dates'] ?? []);
        $rowCount = count($this->monitorData['filtered_stations'] ?? []);
        $lastColIndex = 3 + $dateCount + 4;
        $lastCol = Coordinate::stringFromColumnIndex($lastColIndex);

        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        if ($rowCount > 0 && $dateCount > 0) {
            for ($r = 2; $r <= $rowCount + 1; $r++) {
                for ($c = 4; $c < 4 + $dateCount; $c++) {
                    $col = Coordinate::stringFromColumnIndex($c);
                    $coord = "{$col}{$r}";
                    $val = (string) $sheet->getCell($coord)->getValue();
                    $sheet->getStyle($coord)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    if ($val === 'X') {
                        $sheet->getStyle($coord)->applyFromArray([
                            'font' => ['bold' => true, 'color' => ['argb' => 'FF991B1B']],
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFEE2E2']],
                        ]);
                    } elseif (str_starts_with($val, 'OK')) {
                        $sheet->getStyle($coord)->applyFromArray([
                            'font' => ['bold' => true, 'color' => ['argb' => 'FF166534']],
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFDCFCE7']],
                        ]);
                    }
                }
            }
        }

        return [];
    }
}
