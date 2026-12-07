<?php

namespace App\Services\Aiec;

use App\Models\AiecMaterial;
use App\Models\AiecMaterialUsage;
use App\Models\AiecStationStock;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AiecStockService
{
    private const ID_MONTHS = [
        1 => 'JAN',
        2 => 'FEB',
        3 => 'MAR',
        4 => 'APR',
        5 => 'MEI',
        6 => 'JUN',
        7 => 'JUL',
        8 => 'AGU',
        9 => 'SEP',
        10 => 'OKT',
        11 => 'NOV',
        12 => 'DES',
    ];

    public function ensureStationInitialized(string $station, ?int $userId = null): void
    {
        $stationCode = strtoupper(trim($station));
        if ($stationCode === '') {
            return;
        }

        AiecMaterial::ensureDefaultCatalogSeeded($userId);

        if (AiecStationStock::withTrashed()->where('station', $stationCode)->exists()) {
            return;
        }

        DB::transaction(function () use ($stationCode, $userId): void {
            if (AiecStationStock::withTrashed()->where('station', $stationCode)->exists()) {
                return;
            }

            $materials = AiecMaterial::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            foreach ($materials as $material) {
                AiecStationStock::create([
                    'station' => $stationCode,
                    'aiec_material_id' => $material->id,
                    'qty' => 0,
                    'note' => $material->default_note,
                    'updated_by' => $userId,
                ]);
            }
        });
    }

    public function syncMissingMasterItems(string $station, ?int $userId = null): int
    {
        $stationCode = strtoupper(trim($station));
        if ($stationCode === '') {
            return 0;
        }

        AiecMaterial::ensureDefaultCatalogSeeded($userId);

        return DB::transaction(function () use ($stationCode, $userId): int {
            $existingIds = AiecStationStock::withTrashed()
                ->where('station', $stationCode)
                ->pluck('aiec_material_id')
                ->all();

            $missing = AiecMaterial::query()
                ->where('is_active', true)
                ->when($existingIds !== [], fn ($q) => $q->whereNotIn('id', $existingIds))
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $added = 0;
            foreach ($missing as $material) {
                AiecStationStock::create([
                    'station' => $stationCode,
                    'aiec_material_id' => $material->id,
                    'qty' => 0,
                    'note' => $material->default_note,
                    'updated_by' => $userId,
                ]);
                $added++;
            }

            return $added;
        });
    }

    /**
     * @param  array<int|string, array{qty?: mixed, note?: mixed}>  $rows
     */
    public function bulkUpdateStocks(string $station, array $rows, ?int $userId = null): int
    {
        $stationCode = strtoupper(trim($station));
        if ($stationCode === '' || $rows === []) {
            return 0;
        }

        return DB::transaction(function () use ($stationCode, $rows, $userId): int {
            $stockIds = array_map('intval', array_keys($rows));
            $stocks = AiecStationStock::query()
                ->where('station', $stationCode)
                ->whereIn('id', $stockIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $updated = 0;
            foreach ($rows as $id => $payload) {
                $stock = $stocks->get((int) $id);
                if (! $stock) {
                    continue;
                }

                $newQty = array_key_exists('qty', $payload)
                    ? AiecMaterial::parseDecimal($payload['qty'])
                    : (float) $stock->qty;

                $newNote = array_key_exists('note', $payload)
                    ? (trim((string) ($payload['note'] ?? '')) ?: null)
                    : $stock->note;

                if (abs((float) $stock->qty - $newQty) >= 0.005 || $stock->note !== $newNote) {
                    $stock->qty = $newQty;
                    $stock->note = $newNote;
                    $stock->updated_by = $userId;
                    $stock->save();
                    $updated++;
                }
            }

            return $updated;
        });
    }

    public function addMaterialToStation(
        string $station,
        int $materialId,
        float $qty = 0.0,
        ?string $note = null,
        ?int $userId = null
    ): AiecStationStock {
        $stationCode = strtoupper(trim($station));
        $material = AiecMaterial::findOrFail($materialId);

        return DB::transaction(function () use ($stationCode, $material, $qty, $note, $userId): AiecStationStock {
            $existing = AiecStationStock::withTrashed()
                ->where('station', $stationCode)
                ->where('aiec_material_id', $material->id)
                ->lockForUpdate()
                ->first();

            $cleanQty = max(0.0, round($qty, 2));
            $cleanNote = $note !== null ? (trim($note) ?: null) : $material->default_note;

            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                    $existing->qty = $cleanQty;
                    $existing->note = $cleanNote;
                } elseif ($cleanQty > 0) {
                    $existing->qty = $cleanQty;
                    if ($note !== null) {
                        $existing->note = $cleanNote;
                    }
                }
                $existing->updated_by = $userId;
                $existing->save();

                return $existing;
            }

            return AiecStationStock::create([
                'station' => $stationCode,
                'aiec_material_id' => $material->id,
                'qty' => $cleanQty,
                'note' => $cleanNote,
                'updated_by' => $userId,
            ]);
        });
    }

    public function removeStationStock(string $station, int $stockId): void
    {
        $stationCode = strtoupper(trim($station));

        $stock = AiecStationStock::query()
            ->where('station', $stationCode)
            ->findOrFail($stockId);

        $stock->delete();
    }

    /**
     * Record one or more aircraft usage lines and deduct corresponding station stocks atomically.
     *
     * @param  array<int, array{aiec_material_id: int, qty: mixed}>  $lines
     * @return array<int, AiecMaterialUsage>
     */
    public function recordUsages(
        string $station,
        string $usageDate,
        string $aircraftRegistration,
        string $cleaningType,
        ?string $shift,
        ?string $notes,
        array $lines,
        ?int $userId = null
    ): array {
        $stationCode = strtoupper(trim($station));
        $acReg = strtoupper(trim($aircraftRegistration));
        $cleanType = trim($cleaningType);
        $cleanShift = trim((string) ($shift ?? '')) ?: null;
        $cleanNotes = trim((string) ($notes ?? '')) ?: null;

        return DB::transaction(function () use (
            $stationCode,
            $usageDate,
            $acReg,
            $cleanType,
            $cleanShift,
            $cleanNotes,
            $lines,
            $userId
        ): array {
            $created = [];

            foreach ($lines as $line) {
                $materialId = (int) ($line['aiec_material_id'] ?? 0);
                $qty = AiecMaterial::parseDecimal($line['qty'] ?? 0);
                if ($materialId <= 0 || $qty <= 0.0) {
                    continue;
                }

                $material = AiecMaterial::findOrFail($materialId);
                $stock = AiecStationStock::withTrashed()
                    ->where('station', $stationCode)
                    ->where('aiec_material_id', $material->id)
                    ->lockForUpdate()
                    ->first();

                if (! $stock) {
                    $stock = AiecStationStock::create([
                        'station' => $stationCode,
                        'aiec_material_id' => $material->id,
                        'qty' => 0,
                        'note' => $material->default_note,
                        'updated_by' => $userId,
                    ]);
                } elseif ($stock->trashed()) {
                    $stock->restore();
                    $stock->qty = 0;
                }

                $stock->qty = max(0.0, round((float) $stock->qty - $qty, 2));
                $stock->updated_by = $userId;
                $stock->save();

                $created[] = AiecMaterialUsage::create([
                    'usage_date' => $usageDate,
                    'station' => $stationCode,
                    'aiec_material_id' => $material->id,
                    'aircraft_registration' => $acReg,
                    'cleaning_type' => $cleanType,
                    'qty' => $qty,
                    'shift' => $cleanShift,
                    'notes' => $cleanNotes,
                    'recorded_by' => $userId,
                ]);
            }

            return $created;
        });
    }

    /**
     * Update an existing usage entry and reconcile station stock by restoring old qty and deducting new qty.
     *
     * @param  array{usage_date: string, station?: string, aiec_material_id: int, aircraft_registration: string, cleaning_type: string, qty: mixed, shift?: ?string, notes?: ?string}  $data
     */
    public function updateUsage(AiecMaterialUsage $usage, array $data, ?int $userId = null): AiecMaterialUsage
    {
        return DB::transaction(function () use ($usage, $data, $userId): AiecMaterialUsage {
            $lockedUsage = AiecMaterialUsage::lockForUpdate()->findOrFail($usage->id);
            $oldStation = strtoupper(trim((string) $lockedUsage->station));
            $oldMaterialId = (int) $lockedUsage->aiec_material_id;
            $oldQty = (float) $lockedUsage->qty;

            $newStation = strtoupper(trim((string) ($data['station'] ?? $oldStation)));
            $newMaterialId = (int) $data['aiec_material_id'];
            $newQty = max(0.01, AiecMaterial::parseDecimal($data['qty']));

            $oldStock = AiecStationStock::withTrashed()
                ->where('station', $oldStation)
                ->where('aiec_material_id', $oldMaterialId)
                ->lockForUpdate()
                ->first();

            if ($oldStock) {
                if ($oldStock->trashed()) {
                    $oldStock->restore();
                    $oldStock->qty = $oldQty;
                } else {
                    $oldStock->qty = round((float) $oldStock->qty + $oldQty, 2);
                }
                $oldStock->updated_by = $userId;
                $oldStock->save();
            }

            $newStock = AiecStationStock::withTrashed()
                ->where('station', $newStation)
                ->where('aiec_material_id', $newMaterialId)
                ->lockForUpdate()
                ->first();

            if (! $newStock) {
                $material = AiecMaterial::findOrFail($newMaterialId);
                $newStock = AiecStationStock::create([
                    'station' => $newStation,
                    'aiec_material_id' => $material->id,
                    'qty' => 0,
                    'note' => $material->default_note,
                    'updated_by' => $userId,
                ]);
            } elseif ($newStock->trashed()) {
                $newStock->restore();
            }

            $newStock->qty = max(0.0, round((float) $newStock->qty - $newQty, 2));
            $newStock->updated_by = $userId;
            $newStock->save();

            $lockedUsage->update([
                'usage_date' => $data['usage_date'],
                'station' => $newStation,
                'aiec_material_id' => $newMaterialId,
                'aircraft_registration' => strtoupper(trim((string) $data['aircraft_registration'])),
                'cleaning_type' => trim((string) $data['cleaning_type']),
                'qty' => $newQty,
                'shift' => trim((string) ($data['shift'] ?? '')) ?: null,
                'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
            ]);

            return $lockedUsage->fresh(['material']) ?? $lockedUsage;
        });
    }

    public function deleteUsage(AiecMaterialUsage $usage, ?int $userId = null): void
    {
        DB::transaction(function () use ($usage, $userId): void {
            $lockedUsage = AiecMaterialUsage::lockForUpdate()->findOrFail($usage->id);
            $stock = AiecStationStock::withTrashed()
                ->where('station', strtoupper(trim((string) $lockedUsage->station)))
                ->where('aiec_material_id', $lockedUsage->aiec_material_id)
                ->lockForUpdate()
                ->first();

            if ($stock) {
                if ($stock->trashed()) {
                    $stock->restore();
                    $stock->qty = (float) $lockedUsage->qty;
                } else {
                    $stock->qty = round((float) $stock->qty + (float) $lockedUsage->qty, 2);
                }
                $stock->updated_by = $userId;
                $stock->save();
            }

            $lockedUsage->delete();
        });
    }

    public function buildWhatsappReport(string $station, ?string $date = null): string
    {
        $stationCode = strtoupper(trim($station));
        $carbon = $date ? Carbon::parse($date) : now();
        $mon = self::ID_MONTHS[(int) $carbon->month] ?? strtoupper($carbon->format('M'));
        $dateLabel = $carbon->format('d').' '.$mon.' '.$carbon->format('Y');

        $stocks = AiecStationStock::query()
            ->with('material')
            ->where('station', $stationCode)
            ->whereHas('material', fn ($q) => $q->where('is_active', true))
            ->get()
            ->sortBy(fn (AiecStationStock $s): array => [
                $this->criteriaWeight((string) ($s->material?->criteria ?? '')),
                (int) ($s->material?->sort_order ?? 999999),
                (int) ($s->material?->id ?? 0),
            ]);

        $lines = [
            "*_STOCK LEVEL MATERIAL AIEC STA {$stationCode} {$dateLabel}_*",
        ];

        $grouped = $stocks->groupBy(fn (AiecStationStock $s): string => (string) ($s->material?->criteria ?? 'GENERAL PART'));

        foreach ($grouped as $criteria => $items) {
            $lines[] = '';
            $lines[] = '*'.strtoupper($criteria).'*';

            foreach ($items as $stock) {
                $material = $stock->material;
                if (! $material) {
                    continue;
                }

                $part = trim((string) ($material->part_number ?? ''));
                $namePart = $part !== '' ? "{$material->name} [{$part}]" : $material->name;
                $valStr = $this->formatWhatsappStockValue((float) $stock->qty, (string) $material->unit, $stock->note);

                $lines[] = "• {$namePart}: {$valStr}";
                $lines[] = '';
            }
        }

        return rtrim(implode("\n", $lines));
    }

    private function formatWhatsappStockValue(float $qty, string $unit, ?string $note): string
    {
        $qtyFormatted = AiecMaterial::formatQty($qty, true);
        $unitClean = strtoupper(trim($unit));
        $noteClean = trim((string) ($note ?? ''));

        if ($qty <= 0.0) {
            return $noteClean !== '' ? $noteClean : 'NIL';
        }

        $unitJoined = strlen($unitClean) <= 2 || $unitClean === 'LEMBAR'
            ? $qtyFormatted.$unitClean
            : $qtyFormatted.' '.$unitClean;

        if ($noteClean !== '') {
            return "{$noteClean} ({$unitJoined})";
        }

        return $unitJoined;
    }

    private function criteriaWeight(string $criteria): int
    {
        $idx = array_search(strtoupper(trim($criteria)), AiecMaterial::DEFAULT_CRITERIA, true);

        return $idx === false ? 99 : $idx;
    }
}
