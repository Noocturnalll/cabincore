<?php

namespace App\Exports;

use App\Exports\Sheets\DetailDataSheet;
use App\Models\AiecDailyStockLog;
use App\Models\AiecMaterial;
use App\Models\AiecStationStock;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AiecStockMaterialExport implements Export, WithMultipleSheets
{
    /** @var array<int, string> */
    public const STOCK_HEADINGS = [
        'NO',
        'CRITERIA',
        'ITEM NAME',
        'PART NUMBER',
        'UNIT',
        'OPENING',
        'STOCK IN',
        'CLOSING / CURRENT',
        'USAGE',
        'NOTE',
    ];

    /** @var array<int, string> */
    public const RECAP_HEADINGS = [
        'DATE',
        'STATION',
        'CRITERIA',
        'ITEM NAME',
        'PART NUMBER',
        'UNIT',
        'OPENING',
        'STOCK IN',
        'CLOSING',
        'USAGE',
        'PIC STOCK IN',
        'PIC CLOSING',
        'NOTE',
    ];

    public function __construct(
        private readonly string $station,
        private readonly string $logDate,
        private readonly string $fromDate,
        private readonly string $toDate,
        private readonly string $criteriaFilter = '',
        private readonly string $search = '',
    ) {}

    /**
     * @return array<int, DetailDataSheet>
     */
    public function sheets(): array
    {
        $stationCode = strtoupper(trim($this->station));
        $criteriaOrder = AiecMaterial::DEFAULT_CRITERIA;

        $stocks = AiecStationStock::query()
            ->with('material')
            ->where('station', $stationCode)
            ->whereHas('material', function ($q): void {
                $q->where('is_active', true);
                if ($this->criteriaFilter !== '') {
                    $q->where('criteria', strtoupper(trim($this->criteriaFilter)));
                }
            })
            ->get()
            ->sortBy(function (AiecStationStock $s) use ($criteriaOrder): array {
                $idx = array_search(strtoupper(trim((string) ($s->material?->criteria ?? ''))), $criteriaOrder, true);

                return [
                    $idx === false ? 999 : $idx,
                    (int) ($s->material?->sort_order ?? 999999),
                    (int) ($s->material?->id ?? 0),
                ];
            })
            ->values();

        $dailyLogsByMat = AiecDailyStockLog::query()
            ->where('station', $stationCode)
            ->whereDate('log_date', $this->logDate)
            ->get()
            ->keyBy('aiec_material_id');

        $searchTerm = strtoupper(trim($this->search));
        $stockRows = [];
        $no = 1;

        foreach ($stocks as $stock) {
            $mat = $stock->material;
            if (! $mat) {
                continue;
            }
            if ($searchTerm !== '') {
                $haystack = strtoupper(($mat->name ?? '').' '.($mat->part_number ?? '').' '.($stock->note ?? ''));
                if (! str_contains($haystack, $searchTerm)) {
                    continue;
                }
            }

            $log = $dailyLogsByMat->get($mat->id);
            $opening = $log ? (float) $log->opening_qty : (float) $stock->qty;
            $stockIn = $log ? (float) $log->stock_in_qty : 0.0;
            $closing = $log && $log->closing_qty !== null ? (float) $log->closing_qty : (float) $stock->qty;
            $usage = $log ? (float) $log->usage_qty : 0.0;

            $stockRows[] = [
                $no++,
                $mat->criteria,
                $mat->name,
                $mat->part_number ?: '-',
                $mat->unit,
                $opening,
                $stockIn,
                $closing,
                $usage,
                $log?->note ?? ($stock->note ?: '-'),
            ];
        }

        $recapLogs = AiecDailyStockLog::query()
            ->with(['material', 'stockInUser:id,name', 'closingUser:id,name'])
            ->where('station', $stationCode)
            ->whereDate('log_date', '>=', $this->fromDate)
            ->whereDate('log_date', '<=', $this->toDate)
            ->orderByDesc('log_date')
            ->orderByDesc('id')
            ->get();

        $recapRows = [];
        foreach ($recapLogs as $log) {
            $mat = $log->material;
            $recapRows[] = [
                $log->log_date?->format('Y-m-d') ?? '-',
                $log->station,
                $mat?->criteria ?? '-',
                $mat?->name ?? '-',
                $mat?->part_number ?: '-',
                $mat?->unit ?? 'EA',
                (float) $log->opening_qty,
                (float) $log->stock_in_qty,
                $log->closing_qty !== null ? (float) $log->closing_qty : '-',
                (float) $log->usage_qty,
                $log->stockInUser?->name ?? '-',
                $log->closingUser?->name ?? '-',
                $log->note ?: '-',
            ];
        }

        return [
            new DetailDataSheet('Stock Level', self::STOCK_HEADINGS, $stockRows),
            new DetailDataSheet('Usage Recap', self::RECAP_HEADINGS, $recapRows),
        ];
    }
}
