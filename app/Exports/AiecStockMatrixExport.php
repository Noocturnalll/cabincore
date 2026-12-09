<?php

namespace App\Exports;

use App\Exports\Sheets\DetailDataSheet;
use App\Services\Aiec\AiecStockService;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AiecStockMatrixExport implements Export, WithMultipleSheets
{
    /** @var array<int, string> */
    public const BASE_HEADINGS = [
        'NO',
        'CRITERIA',
        'ITEM MATERIAL',
        'PART NUMBER',
        'UNIT',
    ];

    /**
     * @param  array<int, string>  $stations
     */
    public function __construct(
        private readonly array $stations,
        private readonly string $metric = 'stock',
        private readonly ?string $fromDate = null,
        private readonly ?string $toDate = null,
        private readonly string $criteriaFilter = '',
        private readonly string $search = '',
        private readonly bool $onlyFilledStations = false,
        private readonly bool $onlyNonZeroItems = false,
    ) {}

    /**
     * @return array<int, DetailDataSheet>
     */
    public function sheets(): array
    {
        $matrix = app(AiecStockService::class)->buildStationItemMatrix(
            $this->stations,
            $this->metric,
            $this->fromDate,
            $this->toDate,
            $this->criteriaFilter,
            $this->search,
            $this->onlyFilledStations,
            $this->onlyNonZeroItems
        );

        $displayStations = $matrix['stations'];
        $rows = $matrix['rows'];
        $stationTotals = $matrix['station_totals'];
        $summary = $matrix['summary'];

        $sheetTitle = match ($matrix['metric']) {
            'usage' => 'Matrix Usage STA',
            'stock_in' => 'Matrix Stock In STA',
            default => 'Matrix Stok STA',
        };

        $headings = array_merge(self::BASE_HEADINGS, $displayStations, ['TOTAL']);
        $excelRows = [];
        $no = 1;

        foreach ($rows as $row) {
            $line = [
                $no++,
                $row['criteria'],
                $row['name'],
                $row['part_number'] ?: '-',
                $row['unit'],
            ];

            foreach ($displayStations as $staCode) {
                $line[] = (float) ($row['values'][$staCode] ?? 0.0);
            }

            $line[] = (float) ($row['row_total'] ?? 0.0);
            $excelRows[] = $line;
        }

        $footerRow = null;
        if ($excelRows !== []) {
            $footerRow = [
                'TOTAL',
                '',
                count($rows).' ITEM',
                '-',
                '-',
            ];

            foreach ($displayStations as $staCode) {
                $footerRow[] = (float) ($stationTotals[$staCode]['sum'] ?? 0.0);
            }

            $footerRow[] = (float) ($summary['grand_total'] ?? 0.0);
        }

        return [
            new DetailDataSheet($sheetTitle, $headings, $excelRows, $footerRow),
        ];
    }
}
