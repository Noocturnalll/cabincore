<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class QuickExpiryMonitorExport implements Export, WithMultipleSheets
{
    /**
     * @param  Collection<int, array<string, mixed>>  $items
     * @param  array<string, string>  $metadata
     */
    public function __construct(
        protected Collection $items,
        protected array $metadata = []
    ) {}

    /** @return array<int, object> */
    public function sheets(): array
    {
        $rows = $this->items->map(function (array $item): array {
            return [
                'nik' => (string) ($item['nik'] ?? '-'),
                'name' => (string) ($item['name'] ?? '-'),
                'division' => (string) ($item['division_name'] ?? '-'),
                'station' => (string) ($item['station'] ?? '-'),
                'position' => (string) ($item['position'] ?? '-'),
                'domain' => (string) ($item['domain_label'] ?? '-'),
                'item_title' => (string) ($item['item_title'] ?? '-'),
                'expiry_date' => (string) ($item['expiry_date'] ?? '-'),
                'days_text' => (string) ($item['days_text'] ?? '-'),
                'window' => (string) ($item['window_label'] ?? '-'),
                'renewal_status' => ! empty($item['in_renewal_process']) ? 'Renewal In Progress' : 'Action Required',
            ];
        });

        $meta = array_merge([
            'Total Expiring Items' => number_format($rows->count()).' items',
            'Exported At' => now()->format('d M Y H:i:s'),
        ], $this->metadata);

        $windowCols = [
            'Expired',
            'Critical (<= 1 Mo)',
            'Need Attention (2–1 Mo)',
            'Early Monitor (4–2 Mo)',
        ];

        $tables = [
            PivotBuilder::buildMatrix(
                $rows,
                'domain',
                'window',
                $windowCols,
                'Domain',
                '1. Matrix Summary: 5 Expiring Domains vs Monitoring Window (4–2–1 Months)'
            ),
            PivotBuilder::buildMatrix(
                $rows,
                'station',
                'window',
                $windowCols,
                'Station',
                '2. Matrix Summary: Station vs Monitoring Window (4–2–1 Months)'
            ),
        ];

        $headings = [
            'ID',
            'EMPLOYEE NAME',
            'DIVISION',
            'STATION',
            'POSITION',
            'DOMAIN',
            'DOCUMENT / ITEM DETAILS',
            'EXPIRY DATE',
            'REMAINING DAYS',
            'WINDOW / STATUS',
            'RENEWAL PROCESS',
        ];

        $detailRows = $rows->map(fn (array $r): array => array_values($r));

        return [
            new PivotRekapSheet('Summary Pivot', 'EXPIRING MONITOR ACTION LIST (5 DOMAINS · 4–2–1 MO)', $meta, $tables),
            new DetailDataSheet('Expiring Action List', $headings, $detailRows),
        ];
    }
}
