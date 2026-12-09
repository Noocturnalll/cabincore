<?php

namespace App\Exports;

use App\Exports\Sheets\DetailDataSheet;
use App\Models\AiecMaterial;
use App\Services\Aiec\AiecStockService;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AiecStockAllStationCompareExport implements Export, WithMultipleSheets
{
    /** @var array<int, string> */
    public const RANKING_HEADINGS = [
        'RANK',
        'STATION',
        'TOTAL USAGE',
        'SHARE (%)',
        'UNIT BREAKDOWN',
        'TOTAL STOCK IN',
        'ITEMS USED',
        'DAYS RECORDED',
        'TOP MATERIAL',
        'STOCK READY',
        'STOCK LOW',
        'STOCK NIL',
    ];

    /** @var array<int, string> */
    public const MATERIAL_BASE_HEADINGS = [
        'NO',
        'CRITERIA',
        'ITEM NAME',
        'PART NUMBER',
        'UNIT',
        'TOTAL USAGE ALL STA',
        'TOP STA',
        'TOP STA QTY',
        'TOTAL STOCK SAAT INI',
    ];

    /**
     * @param  array<int, string>  $stations
     */
    public function __construct(
        private readonly array $stations,
        private readonly string $fromDate,
        private readonly string $toDate,
        private readonly string $criteriaFilter = '',
        private readonly ?int $materialIdFilter = null,
        private readonly string $search = '',
    ) {}

    /**
     * @return array<int, DetailDataSheet>
     */
    public function sheets(): array
    {
        $data = app(AiecStockService::class)->buildAllStationComparison(
            $this->stations,
            $this->fromDate,
            $this->toDate,
            $this->criteriaFilter,
            $this->materialIdFilter,
            $this->search
        );

        $summary = $data['summary'];
        $rankings = $data['station_rankings'];
        $materials = $data['material_comparisons'];
        $activeStations = $data['active_usage_stations'];

        $rankingRows = [];
        $totalReady = 0;
        $totalLow = 0;
        $totalNil = 0;

        foreach ($rankings as $row) {
            $unitParts = [];
            foreach ($row['unit_breakdown'] as $u => $q) {
                $qtyText = AiecMaterial::formatQty((float) $q, true);
                $unitParts[] = ($qtyText === 'NIL' ? '0' : $qtyText).' '.$u;
            }
            $topMatText = $row['top_material'] !== null
                ? $row['top_material']['name'].' ('.AiecMaterial::formatQty((float) $row['top_material']['qty'], true).' '.$row['top_material']['unit'].')'
                : '-';

            $totalReady += (int) $row['stock_ready'];
            $totalLow += (int) $row['stock_low'];
            $totalNil += (int) $row['stock_nil'];

            $rankingRows[] = [
                $row['rank'],
                $row['station'],
                (float) $row['total_usage'],
                $row['share_pct'].'%',
                $unitParts !== [] ? implode(' | ', $unitParts) : '-',
                (float) $row['total_stock_in'],
                (int) $row['items_used'],
                (int) $row['days_recorded'],
                $topMatText,
                (int) $row['stock_ready'],
                (int) $row['stock_low'],
                (int) $row['stock_nil'],
            ];
        }

        $unitSummaryParts = [];
        foreach ($summary['unit_totals'] as $u => $q) {
            $qtyText = AiecMaterial::formatQty((float) $q, true);
            $unitSummaryParts[] = ($qtyText === 'NIL' ? '0' : $qtyText).' '.$u;
        }
        $topMatSummary = $summary['top_material'] !== null
            ? $summary['top_material']['name'].' ('.$summary['top_material']['top_station'].')'
            : '-';

        $rankingFooter = $rankingRows !== [] ? [
            'TOTAL',
            count($rankings).' STA',
            (float) $summary['total_usage'],
            $summary['total_usage'] > 0 ? '100%' : '0%',
            $unitSummaryParts !== [] ? implode(' | ', $unitSummaryParts) : '-',
            (float) $summary['total_stock_in'],
            '-',
            '-',
            $topMatSummary,
            $totalReady,
            $totalLow,
            $totalNil,
        ] : null;

        $materialHeadings = array_merge(self::MATERIAL_BASE_HEADINGS, $activeStations);
        $materialRows = [];
        $no = 1;

        foreach ($materials as $mRow) {
            $base = [
                $no++,
                $mRow['criteria'],
                $mRow['name'],
                $mRow['part_number'] ?: '-',
                $mRow['unit'],
                (float) $mRow['total_usage'],
                $mRow['top_station'] ?: '-',
                (float) $mRow['top_station_qty'],
                (float) $mRow['total_current_stock'],
            ];

            foreach ($activeStations as $staCode) {
                $base[] = (float) ($mRow['by_station'][$staCode] ?? 0.0);
            }

            $materialRows[] = $base;
        }

        return [
            new DetailDataSheet('Ranking STA', self::RANKING_HEADINGS, $rankingRows, $rankingFooter),
            new DetailDataSheet('Compare per Material', $materialHeadings, $materialRows),
        ];
    }
}
