<?php

namespace App\Services\Ims;

use App\Models\Ims\Item;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Batch-resolves IMS stock availability by Part Number without N+1 queries,
 * shared across NSRDI, JobDesk, and other operational modules.
 */
class PartStockLookupService
{
    /**
     * @param  iterable<int|string, mixed>  $partNumbers
     * @return array<string, array{
     *     item_id: int,
     *     part_number: string,
     *     name: string,
     *     unit: string,
     *     total_qty: float,
     *     min_stock: float,
     *     is_available: bool,
     *     locations: array<int, array{station: string, location: string, qty: float}>
     * }>
     */
    public function lookupByPartNumbers(iterable $partNumbers): array
    {
        if (! Schema::hasTable('ims_items') || ! Schema::hasTable('ims_stocks')) {
            return [];
        }

        $normalized = [];
        foreach ($partNumbers as $raw) {
            $pn = strtoupper(trim((string) $raw));
            if ($pn !== '' && ! in_array($pn, ['-', 'N/A', 'NA', 'NIL', 'NONE'], true)) {
                $normalized[$pn] = $pn;
            }
        }

        if ($normalized === []) {
            return [];
        }

        $keys = array_values($normalized);
        $placeholders = implode(', ', array_fill(0, count($keys), '?'));

        $items = Item::query()
            ->with(['stocks.location', 'unit'])
            ->whereRaw("UPPER(TRIM(part_number)) IN ({$placeholders})", $keys)
            ->get();

        $result = [];
        foreach ($items as $item) {
            $pnKey = strtoupper(trim((string) $item->part_number));
            if ($pnKey === '') {
                continue;
            }

            $totalQty = 0.0;
            $locations = [];
            foreach ($item->stocks as $stock) {
                $qty = max(0.0, (float) ($stock->qty_on_hand ?? 0) - (float) ($stock->qty_reserved ?? 0));
                $totalQty += $qty;
                if ($qty > 0) {
                    $locName = trim((string) ($stock->location?->name ?? ''));
                    $locCode = strtoupper(trim((string) ($stock->location?->code ?? '')));
                    $locations[] = [
                        'station' => $locCode !== '' ? $locCode : 'GUDANG',
                        'location' => $locName !== '' ? $locName : '-',
                        'qty' => $qty,
                    ];
                }
            }

            $result[$pnKey] = [
                'item_id' => (int) $item->id,
                'part_number' => $pnKey,
                'name' => (string) ($item->name ?? ''),
                'unit' => (string) ($item->unit?->code ?: ($item->unit?->name ?: 'EA')),
                'total_qty' => $totalQty,
                'min_stock' => (float) ($item->min_stock ?? 0),
                'is_available' => $totalQty > 0,
                'locations' => $locations,
            ];
        }

        return $result;
    }
}
