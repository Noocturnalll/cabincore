<?php

namespace App\Exports;

use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Services\Acsc\AcscSummaryService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

/**
 * Exports ACSC inspections and findings as a formatted 2-sheet Excel workbook
 * matching the standard ACSC_Export header layout (Inspections + Findings).
 */
class AcscExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<int, string>|null  $allowedStations
     */
    public function __construct(
        private readonly ?string $search = null,
        private readonly ?string $aoc = null,
        private readonly ?string $dateFrom = null,
        private readonly ?string $dateTo = null,
        private readonly ?array $allowedStations = null
    ) {}

    /** @return array<int, object> */
    public function sheets(): array
    {
        $inspections = $this->loadInspections();

        return [
            new AcscInspectionsSheet($inspections),
            new AcscFindingsSheet($inspections),
        ];
    }

    /**
     * @return Collection<int, AcscInspection>
     */
    private function loadInspections(): Collection
    {
        $query = AcscInspection::query()
            ->with(['defects' => fn ($q) => $q->orderBy('id')])
            ->orderBy('date')
            ->orderBy('id');

        $search = trim((string) ($this->search ?? ''));
        if ($search !== '') {
            $query->where(function ($sub) use ($search): void {
                $sub->where('ac_reg', 'like', "%{$search}%")
                    ->orWhere('surveyor', 'like', "%{$search}%")
                    ->orWhere('sta_sector', 'like', "%{$search}%")
                    ->orWhere('operator', 'like', "%{$search}%");
            });
        }

        $aoc = trim((string) ($this->aoc ?? ''));
        if ($aoc !== '') {
            $normalizedAoc = app(AcscSummaryService::class)->normalizeAoc($aoc) ?? strtoupper($aoc);
            $query->where(function ($sub) use ($aoc, $normalizedAoc): void {
                $sub->whereRaw('UPPER(aoc) = ?', [strtoupper($aoc)])
                    ->orWhereRaw('UPPER(aoc) = ?', [$normalizedAoc])
                    ->orWhereRaw('UPPER(operator) = ?', [$normalizedAoc]);
            });
        }

        if ($this->dateFrom !== null && trim($this->dateFrom) !== '') {
            $query->whereDate('date', '>=', trim($this->dateFrom));
        }

        if ($this->dateTo !== null && trim($this->dateTo) !== '') {
            $query->whereDate('date', '<=', trim($this->dateTo));
        }

        if ($this->allowedStations !== null) {
            $upperStations = array_values(array_filter(array_map(
                static fn (string $s): string => strtoupper(trim($s)),
                $this->allowedStations
            )));
            if ($upperStations === []) {
                return collect();
            }
            $query->whereIn(\Illuminate\Support\Facades\DB::raw('UPPER(sta_sector)'), $upperStations);
        }

        return $query->get();
    }

    /**
     * Extract Google Drive viewer URLs from a defect's photos JSON array.
     *
     * @return array<int, string>
     */
    public static function extractDriveUrls(AcscDefect $defect): array
    {
        $urls = [];
        $seen = [];
        foreach ($defect->photos ?? [] as $photo) {
            if (! is_array($photo)) {
                continue;
            }
            $id = (string) ($photo['id'] ?? '');
            $driveId = ! empty($photo['drive_id'])
                ? (string) $photo['drive_id']
                : (! Str::isUuid($id) && preg_match('/^[A-Za-z0-9_-]{10,}$/', $id) ? $id : '');

            if ($driveId !== '' && ! isset($seen[$driveId])) {
                $seen[$driveId] = true;
                $urls[] = 'https://drive.google.com/file/d/'.rawurlencode($driveId).'/view';
            }
        }

        return array_slice($urls, 0, 3);
    }
}

class AcscInspectionsSheet implements Export, FromArray, WithEvents, WithTitle
{
    /**
     * @var array<int, string>
     */
    private const AREA_COLUMNS = [
        'COCKPIT',
        'CABIN',
        'LAVATORIES',
        'GALLEYS',
        'DOORS',
        'OTHERS',
        'EXTERIOR',
    ];

    /**
     * @param  Collection<int, AcscInspection>  $inspections
     */
    public function __construct(private readonly Collection $inspections) {}

    public function title(): string
    {
        return 'Inspections';
    }

    /** @return array<int, array<int, mixed>> */
    public function array(): array
    {
        $rows = [[
            'Tanggal',
            'Jam',
            'AC Reg',
            'Operator',
            'AOC',
            'Type',
            'STA/Sector',
            'Surveyor',
            'Skor Total',
            'Grade',
            'Jml Finding',
            'Remarks',
            'Skor COCKPIT',
            'Skor CABIN',
            'Skor LAVATORIES',
            'Skor GALLEYS',
            'Skor DOORS',
            'Skor OTHERS',
            'Skor EXTERIOR',
        ]];

        foreach ($this->inspections as $insp) {
            $areaScores = is_array($insp->area_scores) ? $insp->area_scores : [];

            $row = [
                $insp->date ? $insp->date->format('Y-m-d') : '',
                $insp->created_at ? $insp->created_at->timezone('Asia/Jakarta')->format('H:i') : '',
                (string) $insp->ac_reg,
                (string) ($insp->operator ?? ''),
                (string) ($insp->aoc ?? ''),
                (string) ($insp->type ?? ''),
                strtoupper(trim((string) ($insp->sta_sector ?? ''))),
                (string) ($insp->surveyor ?? ''),
                round((float) $insp->score_total, 2),
                strtoupper((string) ($insp->grade ?? '')),
                (int) $insp->defects->count(),
                (string) ($insp->remarks ?? ''),
            ];

            foreach (self::AREA_COLUMNS as $area) {
                $val = $areaScores[$area] ?? null;
                $row[] = ($val !== null && is_numeric($val)) ? round((float) $val, 2) : null;
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /** @return array<class-string, callable> */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $ws = $event->sheet->getDelegate();
                $lastRow = max(1, $this->inspections->count() + 1);

                // Header style (Dark Navy #1F3864)
                $ws->getStyle('A1:S1')->applyFromArray([
                    'font' => ['name' => 'Calibri', 'bold' => true, 'size' => 10.5, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F3864']],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                ]);
                $ws->getRowDimension(1)->setRowHeight(26);

                // Freeze header & AutoFilter
                $ws->freezePane('A2');
                $ws->setAutoFilter('A1:S1');

                // Borders across full table
                $ws->getStyle("A1:S{$lastRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'CBD5E1'],
                        ],
                    ],
                ]);

                if ($lastRow >= 2) {
                    $ws->getStyle("A2:S{$lastRow}")->applyFromArray([
                        'font' => ['name' => 'Calibri', 'size' => 10, 'color' => ['rgb' => '0F172A']],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    ]);

                    // Zebra striping & grade coloring
                    $gradeStyles = [
                        'A' => ['bg' => 'DCFCE7', 'fg' => '166534'],
                        'B' => ['bg' => 'FEF3C7', 'fg' => '92400E'],
                        'C' => ['bg' => 'FEE2E2', 'fg' => '991B1B'],
                        'D' => ['bg' => 'FECACA', 'fg' => '7F1D1D'],
                    ];

                    for ($r = 2; $r <= $lastRow; $r++) {
                        $ws->getRowDimension($r)->setRowHeight(20);
                        if ($r % 2 === 0) {
                            $ws->getStyle("A{$r}:S{$r}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('F8FAFC');
                        }

                        $grade = strtoupper(trim((string) $ws->getCell("J{$r}")->getValue()));
                        if (isset($gradeStyles[$grade])) {
                            $ws->getStyle("J{$r}")->applyFromArray([
                                'font' => ['name' => 'Calibri', 'size' => 10, 'bold' => true, 'color' => ['rgb' => $gradeStyles[$grade]['fg']]],
                                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $gradeStyles[$grade]['bg']]],
                            ]);
                        }
                    }

                    // Alignments & number formats
                    foreach (['A', 'B', 'C', 'G', 'J', 'K'] as $col) {
                        $ws->getStyle("{$col}2:{$col}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }
                    $ws->getStyle("I2:I{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $ws->getStyle("I2:I{$lastRow}")->getNumberFormat()->setFormatCode('0.00');
                    $ws->getStyle("M2:S{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $ws->getStyle("M2:S{$lastRow}")->getNumberFormat()->setFormatCode('0.00');
                    $ws->getStyle("K2:K{$lastRow}")->getNumberFormat()->setFormatCode('0');
                    $ws->getStyle("L2:L{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setWrapText(true);
                }

                // Explicit column widths
                $widths = [
                    'A' => 12, 'B' => 8, 'C' => 12, 'D' => 18, 'E' => 18,
                    'F' => 14, 'G' => 12, 'H' => 14, 'I' => 12, 'J' => 9,
                    'K' => 12, 'L' => 28,
                    'M' => 14, 'N' => 14, 'O' => 15, 'P' => 14, 'Q' => 14, 'R' => 14, 'S' => 14,
                ];
                foreach ($widths as $col => $width) {
                    $ws->getColumnDimension($col)->setWidth($width);
                }

                // Print setup
                $ws->getPageSetup()
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                    ->setPaperSize(PageSetup::PAPERSIZE_A4)
                    ->setFitToWidth(1)
                    ->setFitToHeight(0);
            },
        ];
    }
}

class AcscFindingsSheet implements Export, FromArray, WithEvents, WithTitle
{
    private int $rowCount = 0;

    /**
     * @param  Collection<int, AcscInspection>  $inspections
     */
    public function __construct(private readonly Collection $inspections) {}

    public function title(): string
    {
        return 'Findings';
    }

    /** @return array<int, array<int, mixed>> */
    public function array(): array
    {
        $rows = [[
            'Tanggal',
            'AC Reg',
            'AOC',
            'Surveyor',
            'Area',
            'DOC Type',
            'No. Doc',
            'Finding Desc',
            'Jml Foto',
            'Link Foto (Drive)',
            'Foto 1',
            'Foto 2',
            'Foto 3',
        ]];

        foreach ($this->inspections as $insp) {
            $date = $insp->date ? $insp->date->format('Y-m-d') : '';
            $acReg = (string) $insp->ac_reg;
            $aoc = (string) ($insp->aoc ?? '');
            $surveyor = (string) ($insp->surveyor ?? '');

            foreach ($insp->defects as $defect) {
                $driveUrls = AcscExport::extractDriveUrls($defect);
                $photoCount = max(count($driveUrls), is_array($defect->photos) ? count($defect->photos) : 0);

                $rows[] = [
                    $date,
                    $acReg,
                    $aoc,
                    $surveyor,
                    (string) ($defect->area ?? ''),
                    (string) ($defect->doc_type ?? ''),
                    (string) ($defect->no_doc ?? ''),
                    (string) ($defect->description ?? ''),
                    $photoCount,
                    implode("\n", $driveUrls),
                    $driveUrls[0] ?? '',
                    $driveUrls[1] ?? '',
                    $driveUrls[2] ?? '',
                ];
            }
        }

        $this->rowCount = count($rows) - 1;

        return $rows;
    }

    /** @return array<class-string, callable> */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $ws = $event->sheet->getDelegate();
                $lastRow = max(1, $this->rowCount + 1);

                // Header style (Dark Navy #1F3864)
                $ws->getStyle('A1:M1')->applyFromArray([
                    'font' => ['name' => 'Calibri', 'bold' => true, 'size' => 10.5, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F3864']],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                ]);
                $ws->getRowDimension(1)->setRowHeight(26);

                // Freeze header & AutoFilter
                $ws->freezePane('A2');
                $ws->setAutoFilter('A1:M1');

                // Borders
                $ws->getStyle("A1:M{$lastRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'CBD5E1'],
                        ],
                    ],
                ]);

                if ($lastRow >= 2) {
                    $ws->getStyle("A2:M{$lastRow}")->applyFromArray([
                        'font' => ['name' => 'Calibri', 'size' => 9.5, 'color' => ['rgb' => '0F172A']],
                        'alignment' => ['vertical' => Alignment::VERTICAL_TOP],
                    ]);

                    for ($r = 2; $r <= $lastRow; $r++) {
                        if ($r % 2 === 0) {
                            $ws->getStyle("A{$r}:M{$r}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('F8FAFC');
                        }

                        // Make Foto 1..3 clickable hyperlinks when URL is present
                        foreach (['K', 'L', 'M'] as $col) {
                            $cell = $ws->getCell("{$col}{$r}");
                            $url = trim((string) $cell->getValue());
                            if (str_starts_with($url, 'https://')) {
                                $cell->getHyperlink()->setUrl($url);
                                $ws->getStyle("{$col}{$r}")->applyFromArray([
                                    'font' => ['name' => 'Calibri', 'size' => 9, 'color' => ['rgb' => '1D4ED8'], 'underline' => 'single'],
                                ]);
                            }
                        }
                    }

                    foreach (['A', 'B', 'E', 'F', 'I'] as $col) {
                        $ws->getStyle("{$col}2:{$col}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }
                    $ws->getStyle("I2:I{$lastRow}")->getNumberFormat()->setFormatCode('0');
                    $ws->getStyle("H2:H{$lastRow}")->getAlignment()->setWrapText(true);
                    $ws->getStyle("J2:J{$lastRow}")->getAlignment()->setWrapText(true);
                }

                $widths = [
                    'A' => 12, 'B' => 12, 'C' => 18, 'D' => 14, 'E' => 14,
                    'F' => 12, 'G' => 16, 'H' => 52, 'I' => 10, 'J' => 42,
                    'K' => 36, 'L' => 36, 'M' => 36,
                ];
                foreach ($widths as $col => $width) {
                    $ws->getColumnDimension($col)->setWidth($width);
                }

                $ws->getPageSetup()
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                    ->setPaperSize(PageSetup::PAPERSIZE_A4)
                    ->setFitToWidth(1)
                    ->setFitToHeight(0);
            },
        ];
    }
}
