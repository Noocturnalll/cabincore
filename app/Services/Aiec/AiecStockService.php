<?php

namespace App\Services\Aiec;

use App\Helpers\RoleHelper;
use App\Models\AiecDailyStockLog;
use App\Models\AiecMaterial;
use App\Models\AiecMaterialUsage;
use App\Models\AiecStationStock;
use App\Models\CbmStation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AiecStockService
{
    /** @var array<int, string> */
    public const CGK_AOCS = ['JT', 'ID', 'IU'];

    /** @var array<int, string> */
    public const CGK_STOCK_STATIONS = ['CGK-JT', 'CGK-ID', 'CGK-IU'];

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

    public static function baseStation(string $stationCode): string
    {
        $code = strtoupper(trim($stationCode));

        return in_array($code, self::CGK_STOCK_STATIONS, true) ? 'CGK' : $code;
    }

    public static function cgkStationForAoc(?string $aoc): ?string
    {
        $norm = strtoupper(trim((string) ($aoc ?? '')));

        return in_array($norm, self::CGK_AOCS, true) ? 'CGK-'.$norm : null;
    }

    /**
     * Expand plain CGK into CGK-JT, CGK-ID, and CGK-IU while preserving canonical order.
     *
     * @param  array<int, string>  $stations
     * @return array<int, string>
     */
    public static function expandStations(array $stations): array
    {
        $seen = [];
        $cgkExpanded = false;
        $others = [];

        foreach ($stations as $raw) {
            $code = strtoupper(trim((string) $raw));
            if ($code === '') {
                continue;
            }
            if ($code === 'CGK') {
                $cgkExpanded = true;
                foreach (self::CGK_STOCK_STATIONS as $sub) {
                    $seen[$sub] = true;
                }

                continue;
            }
            if (in_array($code, self::CGK_STOCK_STATIONS, true)) {
                $cgkExpanded = true;
                $seen[$code] = true;

                continue;
            }
            if (! isset($seen[$code])) {
                $seen[$code] = true;
                $others[] = $code;
            }
        }

        $result = [];
        if ($cgkExpanded) {
            foreach (self::CGK_STOCK_STATIONS as $sub) {
                if (isset($seen[$sub])) {
                    $result[] = $sub;
                }
            }
        }

        sort($others);

        return array_values(array_merge($result, $others));
    }

    public static function formatStationLabel(string $stationCode): string
    {
        $code = strtoupper(trim($stationCode));

        return match ($code) {
            'CGK-JT' => 'CGK JT',
            'CGK-ID' => 'CGK ID',
            'CGK-IU' => 'CGK IU',
            default => $code,
        };
    }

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

    /**
     * Record incoming stock additions ("Stock In") for a date without time/shift restrictions.
     *
     * @param  array<int|string, array{add_qty?: mixed, note?: mixed}>  $rows
     */
    public function recordDailyStockIn(string $station, string $logDate, array $rows, ?int $userId = null): int
    {
        $stationCode = strtoupper(trim($station));
        $dateStr = Carbon::parse($logDate)->toDateString();
        if ($stationCode === '' || $rows === []) {
            return 0;
        }

        return DB::transaction(function () use ($stationCode, $dateStr, $rows, $userId): int {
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

                $addQty = AiecMaterial::parseDecimal($payload['add_qty'] ?? 0);
                $newNote = array_key_exists('note', $payload)
                    ? (trim((string) ($payload['note'] ?? '')) ?: null)
                    : $stock->note;
                $noteChanged = $stock->note !== $newNote;

                if ($addQty <= 0.0 && ! $noteChanged) {
                    continue;
                }

                $log = AiecDailyStockLog::query()
                    ->where('station', $stationCode)
                    ->where('aiec_material_id', $stock->aiec_material_id)
                    ->whereDate('log_date', $dateStr)
                    ->lockForUpdate()
                    ->first();

                if (! $log) {
                    $openingQty = $this->resolveOpeningQty($stationCode, (int) $stock->aiec_material_id, $dateStr, (float) $stock->qty);
                    $log = new AiecDailyStockLog([
                        'log_date' => $dateStr,
                        'station' => $stationCode,
                        'aiec_material_id' => $stock->aiec_material_id,
                        'opening_qty' => $openingQty,
                        'stock_in_qty' => $addQty,
                        'closing_qty' => null,
                        'usage_qty' => 0.0,
                    ]);
                } else {
                    $log->stock_in_qty = round((float) $log->stock_in_qty + $addQty, 2);
                    if ($log->closing_qty !== null) {
                        $log->closing_qty = round((float) $log->closing_qty + $addQty, 2);
                    }
                }

                $log->note = $newNote;
                if ($addQty > 0.0 || $log->stock_in_by === null) {
                    $log->stock_in_by = $userId;
                    $log->stock_in_at = now();
                }
                $log->save();

                $hasNewerLog = AiecDailyStockLog::query()
                    ->where('station', $stationCode)
                    ->where('aiec_material_id', $stock->aiec_material_id)
                    ->whereDate('log_date', '>', $dateStr)
                    ->exists();

                if (! $hasNewerLog) {
                    $stock->qty = round((float) $stock->qty + $addQty, 2);
                    $stock->note = $newNote;
                    $stock->updated_by = $userId;
                    $stock->save();
                }

                $updated++;
            }

            return $updated;
        });
    }

    /**
     * Record end-of-day / end-of-shift closing stock (and/or daily usage) and reconcile 1-day usage:
     * - If `qty` (closing) is provided: usage = max(0, opening + stock_in - closing).
     * - If only `usage_qty` is provided: closing = max(0, opening + stock_in - usage_qty).
     *
     * @param  array<int|string, array{qty?: mixed, usage_qty?: mixed, note?: mixed}>  $rows
     */
    public function recordDailyClosing(
        string $station,
        string $logDate,
        array $rows,
        ?int $userId = null,
        bool $confirmUnchangedOnSubmit = false
    ): int {
        $stationCode = strtoupper(trim($station));
        $dateStr = Carbon::parse($logDate)->toDateString();
        if ($stationCode === '' || $rows === []) {
            return 0;
        }

        return DB::transaction(function () use ($stationCode, $dateStr, $rows, $userId, $confirmUnchangedOnSubmit): int {
            $stockIds = array_map('intval', array_keys($rows));
            $stocks = AiecStationStock::query()
                ->where('station', $stationCode)
                ->whereIn('id', $stockIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $updated = 0;
            $explicitSingleRow = count($rows) === 1;
            $confirmCandidates = [];

            foreach ($rows as $id => $payload) {
                $stock = $stocks->get((int) $id);
                if (! $stock) {
                    continue;
                }

                $newNote = array_key_exists('note', $payload)
                    ? (trim((string) ($payload['note'] ?? '')) ?: null)
                    : $stock->note;

                $log = AiecDailyStockLog::query()
                    ->where('station', $stationCode)
                    ->where('aiec_material_id', $stock->aiec_material_id)
                    ->whereDate('log_date', $dateStr)
                    ->lockForUpdate()
                    ->first();

                $openingQty = $log
                    ? (float) $log->opening_qty
                    : $this->resolveOpeningQty($stationCode, (int) $stock->aiec_material_id, $dateStr, (float) $stock->qty);
                $stockInQty = $log ? (float) $log->stock_in_qty : 0.0;
                $available = round($openingQty + $stockInQty, 2);

                if ($available <= 0.0) {
                    $closingQty = 0.0;
                } elseif (array_key_exists('usage_qty', $payload) && $payload['usage_qty'] !== null && trim((string) $payload['usage_qty']) !== '') {
                    $usedInput = min($available, max(0.0, AiecMaterial::parseDecimal($payload['usage_qty'])));
                    $closingQty = max(0.0, round($available - $usedInput, 2));
                } elseif (array_key_exists('qty', $payload) && $payload['qty'] !== null && trim((string) $payload['qty']) !== '') {
                    $closingQty = min($available, max(0.0, AiecMaterial::parseDecimal($payload['qty'])));
                } else {
                    $closingQty = $available;
                }

                $currentReference = $log && $log->closing_qty !== null
                    ? (float) $log->closing_qty
                    : $available;

                $qtyChanged = abs($currentReference - $closingQty) >= 0.005
                    || abs((float) $stock->qty - $closingQty) >= 0.005;
                $noteChanged = $stock->note !== $newNote || ($log && $log->note !== $newNote);
                $needsClosingFinalization = $log !== null && $log->closing_qty === null;

                if (! $qtyChanged && ! $noteChanged && ! $needsClosingFinalization && ! $explicitSingleRow) {
                    if ($confirmUnchangedOnSubmit && $log === null && $available > 0.0) {
                        $confirmCandidates[] = [$stock, $openingQty, $stockInQty, $available, $closingQty, $newNote];
                    }

                    continue;
                }

                $this->persistClosingLog(
                    $log,
                    $stationCode,
                    $dateStr,
                    $stock,
                    $openingQty,
                    $stockInQty,
                    $available,
                    $closingQty,
                    $newNote,
                    $userId
                );

                $updated++;
            }

            if ($confirmUnchangedOnSubmit && $updated === 0 && $confirmCandidates !== []) {
                foreach ($confirmCandidates as [$stock, $openingQty, $stockInQty, $available, $closingQty, $newNote]) {
                    $this->persistClosingLog(
                        null,
                        $stationCode,
                        $dateStr,
                        $stock,
                        $openingQty,
                        $stockInQty,
                        $available,
                        $closingQty,
                        $newNote,
                        $userId
                    );
                    $updated++;
                }
            }

            return $updated;
        });
    }

    /**
     * Persist a daily closing log row and update current station stock when no newer daily log supersedes it.
     */
    private function persistClosingLog(
        ?AiecDailyStockLog $log,
        string $stationCode,
        string $dateStr,
        AiecStationStock $stock,
        float $openingQty,
        float $stockInQty,
        float $available,
        float $closingQty,
        ?string $newNote,
        ?int $userId
    ): void {
        $usageQty = $closingQty <= $available
            ? round($available - $closingQty, 2)
            : 0.0;

        if (! $log) {
            $log = new AiecDailyStockLog([
                'log_date' => $dateStr,
                'station' => $stationCode,
                'aiec_material_id' => $stock->aiec_material_id,
                'opening_qty' => $openingQty,
                'stock_in_qty' => $stockInQty,
            ]);
        }

        $log->closing_qty = $closingQty;
        $log->usage_qty = $usageQty;
        $log->note = $newNote;
        $log->closing_by = $userId;
        $log->closing_at = now();
        $log->save();

        $hasNewerLog = AiecDailyStockLog::query()
            ->where('station', $stationCode)
            ->where('aiec_material_id', $stock->aiec_material_id)
            ->whereDate('log_date', '>', $dateStr)
            ->exists();

        if (! $hasNewerLog) {
            $stock->qty = $closingQty;
            $stock->note = $newNote;
            $stock->updated_by = $userId;
            $stock->save();
        }
    }

    public function deleteDailyLog(int $logId, string $station, ?int $userId = null): void
    {
        $stationCode = strtoupper(trim($station));

        DB::transaction(function () use ($logId, $stationCode, $userId): void {
            $log = AiecDailyStockLog::query()
                ->where('station', $stationCode)
                ->lockForUpdate()
                ->findOrFail($logId);

            $materialId = (int) $log->aiec_material_id;
            $deletedDate = $log->log_date?->toDateString() ?? now()->toDateString();
            $deletedOpening = (float) $log->opening_qty;

            $log->delete();

            // Determine baseline stock before the deleted log
            $prevLog = AiecDailyStockLog::query()
                ->where('station', $stationCode)
                ->where('aiec_material_id', $materialId)
                ->whereDate('log_date', '<', $deletedDate)
                ->orderByDesc('log_date')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            $runningQty = $prevLog
                ? ($prevLog->closing_qty !== null
                    ? (float) $prevLog->closing_qty
                    : round((float) $prevLog->opening_qty + (float) $prevLog->stock_in_qty, 2))
                : $deletedOpening;

            // Recalculate any newer logs chronologically so opening_qty & usage_qty stay consistent
            $newerLogs = AiecDailyStockLog::query()
                ->where('station', $stationCode)
                ->where('aiec_material_id', $materialId)
                ->whereDate('log_date', '>', $deletedDate)
                ->orderBy('log_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($newerLogs as $nextLog) {
                $nextLog->opening_qty = max(0.0, round($runningQty, 2));
                $available = round((float) $nextLog->opening_qty + (float) $nextLog->stock_in_qty, 2);

                if ($nextLog->closing_qty !== null) {
                    $closing = (float) $nextLog->closing_qty;
                    $nextLog->usage_qty = $closing <= $available ? round($available - $closing, 2) : 0.0;
                    $runningQty = $closing;
                } else {
                    $nextLog->usage_qty = 0.0;
                    $runningQty = $available;
                }

                $nextLog->save();
            }

            $stock = AiecStationStock::withTrashed()
                ->where('station', $stationCode)
                ->where('aiec_material_id', $materialId)
                ->lockForUpdate()
                ->first();

            if ($stock) {
                $stock->qty = max(0.0, round($runningQty, 2));
                if ($userId !== null) {
                    $stock->updated_by = $userId;
                }
                $stock->save();
            }
        });
    }

    /**
     * Resolve baseline opening qty per material for a given station and date without N+1 queries.
     *
     * @param  \Illuminate\Support\Collection<int, AiecStationStock>  $stocks
     * @return array<int, float> aiec_material_id => opening_qty
     */
    public function resolveOpeningMap(string $station, string $logDate, \Illuminate\Support\Collection $stocks): array
    {
        $stationCode = strtoupper(trim($station));
        $dateStr = Carbon::parse($logDate)->toDateString();

        $priorLogs = AiecDailyStockLog::query()
            ->where('station', $stationCode)
            ->whereDate('log_date', '<', $dateStr)
            ->orderByDesc('log_date')
            ->orderByDesc('id')
            ->get()
            ->unique('aiec_material_id')
            ->keyBy('aiec_material_id');

        $map = [];
        foreach ($stocks as $stock) {
            $prev = $priorLogs->get($stock->aiec_material_id);
            if ($prev) {
                $map[(int) $stock->aiec_material_id] = $prev->closing_qty !== null
                    ? (float) $prev->closing_qty
                    : round((float) $prev->opening_qty + (float) $prev->stock_in_qty, 2);
            } else {
                $map[(int) $stock->aiec_material_id] = (float) $stock->qty;
            }
        }

        return $map;
    }

    private function resolveOpeningQty(string $stationCode, int $materialId, string $dateStr, float $fallbackStockQty): float
    {
        $prev = AiecDailyStockLog::query()
            ->where('station', $stationCode)
            ->where('aiec_material_id', $materialId)
            ->whereDate('log_date', '<', $dateStr)
            ->orderByDesc('log_date')
            ->orderByDesc('id')
            ->first();

        if ($prev) {
            if ($prev->closing_qty !== null) {
                return (float) $prev->closing_qty;
            }

            return round((float) $prev->opening_qty + (float) $prev->stock_in_qty, 2);
        }

        return $fallbackStockQty;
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

    /**
     * Build cross-station stock & material usage comparison plus highest-usage station ranking.
     *
     * @param  array<int, string>  $stations
     * @return array{
     *     summary: array{
     *         total_stations: int,
     *         stations_with_usage: int,
     *         total_usage: float,
     *         total_stock_in: float,
     *         top_station: ?array<string, mixed>,
     *         runner_up_station: ?array<string, mixed>,
     *         top_material: ?array<string, mixed>,
     *         unit_totals: array<string, float>
     *     },
     *     station_rankings: array<int, array<string, mixed>>,
     *     material_comparisons: array<int, array<string, mixed>>,
     *     active_usage_stations: array<int, string>
     * }
     */
    public function buildAllStationComparison(
        array $stations,
        string $fromDate,
        string $toDate,
        string $criteriaFilter = '',
        ?int $materialIdFilter = null,
        string $search = ''
    ): array {
        $targetStations = array_values(array_unique(array_filter(array_map(
            static fn (mixed $s): string => strtoupper(trim((string) $s)),
            $stations
        ))));

        $emptyResult = [
            'summary' => [
                'total_stations' => 0,
                'stations_with_usage' => 0,
                'total_usage' => 0.0,
                'total_stock_in' => 0.0,
                'top_station' => null,
                'runner_up_station' => null,
                'top_material' => null,
                'unit_totals' => [],
            ],
            'station_rankings' => [],
            'material_comparisons' => [],
            'active_usage_stations' => [],
        ];

        if ($targetStations === []) {
            return $emptyResult;
        }

        $normCriteria = strtoupper(trim($criteriaFilter));
        $materials = AiecMaterial::query()
            ->where('is_active', true)
            ->when($normCriteria !== '', static fn ($q) => $q->where('criteria', $normCriteria))
            ->when($materialIdFilter !== null && $materialIdFilter > 0, static fn ($q) => $q->where('id', $materialIdFilter))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        $searchTerm = strtoupper(trim($search));
        if ($searchTerm !== '') {
            $matchedMaterials = $materials->filter(function (AiecMaterial $m) use ($searchTerm): bool {
                $haystack = strtoupper(
                    ($m->name ?? '').' '.($m->part_number ?? '').' '.($m->criteria ?? '')
                );

                return str_contains($haystack, $searchTerm);
            });

            if ($matchedMaterials->isNotEmpty()) {
                $materials = $matchedMaterials;
            } else {
                $matchedStations = array_values(array_filter(
                    $targetStations,
                    static fn (string $sta): bool => str_contains($sta, $searchTerm)
                ));
                if ($matchedStations !== []) {
                    $targetStations = $matchedStations;
                } else {
                    $materials = collect();
                }
            }
        }

        if ($materials->isEmpty()) {
            $emptyResult['summary']['total_stations'] = count($targetStations);

            return $emptyResult;
        }

        $materialIds = $materials->keys()->all();

        $dailyLogs = AiecDailyStockLog::query()
            ->whereIn('station', $targetStations)
            ->whereIn('aiec_material_id', $materialIds)
            ->whereDate('log_date', '>=', $fromDate)
            ->whereDate('log_date', '<=', $toDate)
            ->get(['station', 'aiec_material_id', 'log_date', 'stock_in_qty', 'usage_qty']);

        $aircraftUsages = AiecMaterialUsage::query()
            ->whereIn('station', $targetStations)
            ->whereIn('aiec_material_id', $materialIds)
            ->whereDate('usage_date', '>=', $fromDate)
            ->whereDate('usage_date', '<=', $toDate)
            ->get(['station', 'aiec_material_id', 'usage_date', 'qty']);

        $stationStocks = AiecStationStock::query()
            ->whereIn('station', $targetStations)
            ->whereIn('aiec_material_id', $materialIds)
            ->get(['station', 'aiec_material_id', 'qty']);

        // Initialize accumulators per station and per material
        $staAccum = [];
        foreach ($targetStations as $staCode) {
            $staAccum[$staCode] = [
                'station' => $staCode,
                'total_usage' => 0.0,
                'total_stock_in' => 0.0,
                'mat_usage' => [],
                'dates' => [],
                'unit_breakdown' => [],
                'stock_ready' => 0,
                'stock_nil' => 0,
                'stock_low' => 0,
                'current_stock_total' => 0.0,
            ];
        }

        $matAccum = [];
        foreach ($materials as $mat) {
            $matAccum[$mat->id] = [
                'material' => $mat,
                'total_usage' => 0.0,
                'total_stock_in' => 0.0,
                'total_current_stock' => 0.0,
                'by_station' => [],
                'stock_by_station' => [],
            ];
        }

        $unitTotals = [];

        foreach ($dailyLogs as $log) {
            $sta = strtoupper(trim((string) $log->station));
            $matId = (int) $log->aiec_material_id;
            if (! isset($staAccum[$sta]) || ! isset($matAccum[$matId])) {
                continue;
            }

            $stockIn = round((float) $log->stock_in_qty, 2);
            $usage = round((float) $log->usage_qty, 2);
            $unit = strtoupper(trim((string) ($matAccum[$matId]['material']->unit ?? 'EA')));
            $dateStr = $log->log_date?->toDateString();

            if ($stockIn > 0.0) {
                $staAccum[$sta]['total_stock_in'] += $stockIn;
                $matAccum[$matId]['total_stock_in'] += $stockIn;
                if ($dateStr) {
                    $staAccum[$sta]['dates'][$dateStr] = true;
                }
            }

            if ($usage > 0.0) {
                $staAccum[$sta]['total_usage'] += $usage;
                $staAccum[$sta]['mat_usage'][$matId] = ($staAccum[$sta]['mat_usage'][$matId] ?? 0.0) + $usage;
                $staAccum[$sta]['unit_breakdown'][$unit] = ($staAccum[$sta]['unit_breakdown'][$unit] ?? 0.0) + $usage;
                $matAccum[$matId]['total_usage'] += $usage;
                $matAccum[$matId]['by_station'][$sta] = ($matAccum[$matId]['by_station'][$sta] ?? 0.0) + $usage;
                $unitTotals[$unit] = ($unitTotals[$unit] ?? 0.0) + $usage;
                if ($dateStr) {
                    $staAccum[$sta]['dates'][$dateStr] = true;
                }
            }
        }

        foreach ($aircraftUsages as $au) {
            $sta = strtoupper(trim((string) $au->station));
            $matId = (int) $au->aiec_material_id;
            if (! isset($staAccum[$sta]) || ! isset($matAccum[$matId])) {
                continue;
            }

            $usage = round((float) $au->qty, 2);
            if ($usage <= 0.0) {
                continue;
            }

            $unit = strtoupper(trim((string) ($matAccum[$matId]['material']->unit ?? 'EA')));
            $dateStr = $au->usage_date?->toDateString();

            $staAccum[$sta]['total_usage'] += $usage;
            $staAccum[$sta]['mat_usage'][$matId] = ($staAccum[$sta]['mat_usage'][$matId] ?? 0.0) + $usage;
            $staAccum[$sta]['unit_breakdown'][$unit] = ($staAccum[$sta]['unit_breakdown'][$unit] ?? 0.0) + $usage;
            $matAccum[$matId]['total_usage'] += $usage;
            $matAccum[$matId]['by_station'][$sta] = ($matAccum[$matId]['by_station'][$sta] ?? 0.0) + $usage;
            $unitTotals[$unit] = ($unitTotals[$unit] ?? 0.0) + $usage;
            if ($dateStr) {
                $staAccum[$sta]['dates'][$dateStr] = true;
            }
        }

        foreach ($stationStocks as $st) {
            $sta = strtoupper(trim((string) $st->station));
            $matId = (int) $st->aiec_material_id;
            if (! isset($staAccum[$sta]) || ! isset($matAccum[$matId])) {
                continue;
            }

            $qty = round((float) $st->qty, 2);
            $minStock = (float) ($matAccum[$matId]['material']->min_stock ?? 0);

            $staAccum[$sta]['current_stock_total'] += $qty;
            if ($qty > 0.0) {
                $staAccum[$sta]['stock_ready']++;
            } else {
                $staAccum[$sta]['stock_nil']++;
            }
            if ($minStock > 0.0 && $qty < $minStock) {
                $staAccum[$sta]['stock_low']++;
            }

            $matAccum[$matId]['total_current_stock'] += $qty;
            $matAccum[$matId]['stock_by_station'][$sta] = $qty;
        }

        $grandTotalUsage = round(array_sum(array_map(static fn (array $row): float => $row['total_usage'], $staAccum)), 2);
        $grandTotalStockIn = round(array_sum(array_map(static fn (array $row): float => $row['total_stock_in'], $staAccum)), 2);

        $maxStationUsage = 0.0;
        foreach ($staAccum as $row) {
            if ($row['total_usage'] > $maxStationUsage) {
                $maxStationUsage = $row['total_usage'];
            }
        }

        $stationRankings = [];
        foreach ($staAccum as $sta => $row) {
            $totalUsage = round($row['total_usage'], 2);
            $unitBreakdown = [];
            foreach ($row['unit_breakdown'] as $u => $uQty) {
                $unitBreakdown[$u] = round($uQty, 2);
            }
            arsort($unitBreakdown);

            $topMat = null;
            if ($row['mat_usage'] !== []) {
                $sortedMatUsage = $row['mat_usage'];
                arsort($sortedMatUsage);
                $topMatId = (int) array_key_first($sortedMatUsage);
                $topMatQty = round((float) $sortedMatUsage[$topMatId], 2);
                $matObj = $materials->get($topMatId);
                if ($matObj && $topMatQty > 0.0) {
                    $topMat = [
                        'name' => (string) $matObj->name,
                        'unit' => (string) $matObj->unit,
                        'qty' => $topMatQty,
                    ];
                }
            }

            $stationRankings[] = [
                'rank' => 0,
                'station' => $sta,
                'total_usage' => $totalUsage,
                'share_pct' => $grandTotalUsage > 0.0 ? round(($totalUsage / $grandTotalUsage) * 100, 1) : 0.0,
                'bar_pct' => $maxStationUsage > 0.0 ? round(($totalUsage / $maxStationUsage) * 100, 1) : 0.0,
                'total_stock_in' => round($row['total_stock_in'], 2),
                'items_used' => count(array_filter($row['mat_usage'], static fn (float $q): bool => $q > 0.0)),
                'days_recorded' => count($row['dates']),
                'unit_breakdown' => $unitBreakdown,
                'top_material' => $topMat,
                'stock_ready' => $row['stock_ready'],
                'stock_nil' => $row['stock_nil'],
                'stock_low' => $row['stock_low'],
                'current_stock_total' => round($row['current_stock_total'], 2),
            ];
        }

        usort($stationRankings, static function (array $a, array $b): int {
            $cmpUsage = $b['total_usage'] <=> $a['total_usage'];
            if ($cmpUsage !== 0) {
                return $cmpUsage;
            }
            $cmpItems = $b['items_used'] <=> $a['items_used'];
            if ($cmpItems !== 0) {
                return $cmpItems;
            }

            return $a['station'] <=> $b['station'];
        });

        foreach ($stationRankings as $idx => &$r) {
            $r['rank'] = $idx + 1;
        }
        unset($r);

        $activeUsageStations = array_values(array_map(
            static fn (array $r): string => $r['station'],
            array_filter($stationRankings, static fn (array $r): bool => $r['total_usage'] > 0.0)
        ));

        $materialComparisons = [];
        $explicitMaterialSelected = $materialIdFilter !== null && $materialIdFilter > 0;
        foreach ($matAccum as $matId => $mRow) {
            $totalMatUsage = round($mRow['total_usage'], 2);
            if ($totalMatUsage <= 0.0 && ! $explicitMaterialSelected) {
                continue;
            }

            $byStation = [];
            foreach ($mRow['by_station'] as $sta => $q) {
                $qRounded = round($q, 2);
                if ($qRounded > 0.0) {
                    $byStation[$sta] = $qRounded;
                }
            }
            arsort($byStation);

            $topSta = $byStation !== [] ? (string) array_key_first($byStation) : null;
            $topStaQty = $topSta !== null ? $byStation[$topSta] : 0.0;
            $matObj = $mRow['material'];

            $materialComparisons[] = [
                'material_id' => $matObj->id,
                'criteria' => (string) $matObj->criteria,
                'name' => (string) $matObj->name,
                'part_number' => $matObj->part_number ? (string) $matObj->part_number : null,
                'unit' => (string) $matObj->unit,
                'sort_order' => (int) $matObj->sort_order,
                'total_usage' => $totalMatUsage,
                'total_stock_in' => round($mRow['total_stock_in'], 2),
                'total_current_stock' => round($mRow['total_current_stock'], 2),
                'top_station' => $topSta,
                'top_station_qty' => $topStaQty,
                'stations_used_count' => count($byStation),
                'by_station' => $byStation,
                'stock_by_station' => $mRow['stock_by_station'],
            ];
        }

        usort($materialComparisons, static function (array $a, array $b): int {
            $cmpUsage = $b['total_usage'] <=> $a['total_usage'];
            if ($cmpUsage !== 0) {
                return $cmpUsage;
            }

            return $a['sort_order'] <=> $b['sort_order'];
        });

        $sortedUnitTotals = [];
        foreach ($unitTotals as $u => $uQty) {
            $sortedUnitTotals[$u] = round($uQty, 2);
        }
        arsort($sortedUnitTotals);

        $stationsWithUsage = count($activeUsageStations);

        return [
            'summary' => [
                'total_stations' => count($targetStations),
                'stations_with_usage' => $stationsWithUsage,
                'total_usage' => $grandTotalUsage,
                'total_stock_in' => $grandTotalStockIn,
                'top_station' => $grandTotalUsage > 0.0 ? ($stationRankings[0] ?? null) : null,
                'runner_up_station' => ($grandTotalUsage > 0.0 && ($stationRankings[1]['total_usage'] ?? 0.0) > 0.0) ? $stationRankings[1] : null,
                'top_material' => $grandTotalUsage > 0.0 ? ($materialComparisons[0] ?? null) : null,
                'unit_totals' => $sortedUnitTotals,
            ],
            'station_rankings' => $stationRankings,
            'material_comparisons' => $materialComparisons,
            'active_usage_stations' => $activeUsageStations,
        ];
    }

    /**
     * Build an Item (rows) x Station (columns) matrix across authorized stations.
     *
     * @param  array<int, string>  $stations
     * @return array{
     *     metric: string,
     *     stations: array<int, string>,
     *     korhub_groups: array<int, array{korhub: string, stations: array<int, string>, colspan: int}>,
     *     station_korhubs: array<string, string>,
     *     all_stations_count: int,
     *     rows: array<int, array<string, mixed>>,
     *     grouped_rows: array<string, array<int, array<string, mixed>>>,
     *     station_totals: array<string, array{sum: float, filled_items: int, low_items: int, nil_items: int}>,
     *     summary: array{total_items: int, items_with_value: int, total_stations: int, stations_with_value: int, grand_total: float, low_cells: int}
     * }
     */
    public function buildStationItemMatrix(
        array $stations,
        string $metric = 'stock',
        ?string $fromDate = null,
        ?string $toDate = null,
        string $criteriaFilter = '',
        string $search = '',
        bool $onlyFilledStations = false,
        bool $onlyNonZeroItems = false,
        bool $groupByKorhub = false
    ): array {
        $resolvedMetric = in_array($metric, ['stock', 'usage', 'stock_in'], true) ? $metric : 'stock';
        $targetStations = array_values(array_unique(array_filter(array_map(
            static fn (mixed $s): string => strtoupper(trim((string) $s)),
            $stations
        ))));

        $korhubMeta = $this->resolveStationKorhubMeta($targetStations, $groupByKorhub);
        if ($groupByKorhub) {
            $targetStations = $korhubMeta['ordered_stations'];
        }

        $emptyResult = [
            'metric' => $resolvedMetric,
            'stations' => [],
            'korhub_groups' => [],
            'station_korhubs' => $korhubMeta['station_korhubs'],
            'all_stations_count' => count($targetStations),
            'rows' => [],
            'grouped_rows' => [],
            'station_totals' => [],
            'summary' => [
                'total_items' => 0,
                'items_with_value' => 0,
                'total_stations' => count($targetStations),
                'stations_with_value' => 0,
                'grand_total' => 0.0,
                'low_cells' => 0,
            ],
        ];

        if ($targetStations === []) {
            return $emptyResult;
        }

        $normCriteria = strtoupper(trim($criteriaFilter));
        $materials = AiecMaterial::query()
            ->where('is_active', true)
            ->when($normCriteria !== '', static fn ($q) => $q->where('criteria', $normCriteria))
            ->get()
            ->sortBy(fn (AiecMaterial $m): array => [
                $this->criteriaWeight((string) $m->criteria),
                (int) $m->sort_order,
                (int) $m->id,
            ])
            ->values();

        $searchTerm = strtoupper(trim($search));
        if ($searchTerm !== '') {
            $matchedMaterials = $materials->filter(function (AiecMaterial $m) use ($searchTerm): bool {
                $haystack = strtoupper(
                    ($m->name ?? '').' '.($m->part_number ?? '').' '.($m->criteria ?? '')
                );

                return str_contains($haystack, $searchTerm);
            })->values();

            if ($matchedMaterials->isNotEmpty()) {
                $materials = $matchedMaterials;
            } else {
                $matchedStations = array_values(array_filter(
                    $targetStations,
                    static fn (string $sta): bool => str_contains($sta, $searchTerm)
                ));
                if ($matchedStations !== []) {
                    $targetStations = $matchedStations;
                } else {
                    $materials = collect();
                }
            }
        }

        if ($materials->isEmpty()) {
            $emptyResult['stations'] = $targetStations;
            $emptyResult['korhub_groups'] = $this->buildKorhubHeaderGroups($targetStations, $korhubMeta['station_korhubs']);
            $emptyResult['all_stations_count'] = count($targetStations);
            $emptyResult['summary']['total_stations'] = count($targetStations);

            return $emptyResult;
        }

        $materialIds = $materials->pluck('id')->all();

        $stationStocks = AiecStationStock::query()
            ->whereIn('station', $targetStations)
            ->whereIn('aiec_material_id', $materialIds)
            ->get(['station', 'aiec_material_id', 'qty']);

        $stockGrid = [];
        $hasRowGrid = [];
        foreach ($stationStocks as $st) {
            $sta = strtoupper(trim((string) $st->station));
            $matId = (int) $st->aiec_material_id;
            $stockGrid[$matId][$sta] = round((float) $st->qty, 2);
            $hasRowGrid[$matId][$sta] = true;
        }

        $metricGrid = [];
        if ($resolvedMetric === 'usage' || $resolvedMetric === 'stock_in') {
            $from = $fromDate ?: now()->startOfMonth()->toDateString();
            $to = $toDate ?: now()->endOfMonth()->toDateString();

            $dailyLogs = AiecDailyStockLog::query()
                ->whereIn('station', $targetStations)
                ->whereIn('aiec_material_id', $materialIds)
                ->whereDate('log_date', '>=', $from)
                ->whereDate('log_date', '<=', $to)
                ->get(['station', 'aiec_material_id', 'stock_in_qty', 'usage_qty']);

            foreach ($dailyLogs as $log) {
                $sta = strtoupper(trim((string) $log->station));
                $matId = (int) $log->aiec_material_id;
                $val = $resolvedMetric === 'stock_in'
                    ? round((float) $log->stock_in_qty, 2)
                    : round((float) $log->usage_qty, 2);

                if ($val > 0.0) {
                    $metricGrid[$matId][$sta] = round(($metricGrid[$matId][$sta] ?? 0.0) + $val, 2);
                }
            }

            if ($resolvedMetric === 'usage') {
                $aircraftUsages = AiecMaterialUsage::query()
                    ->whereIn('station', $targetStations)
                    ->whereIn('aiec_material_id', $materialIds)
                    ->whereDate('usage_date', '>=', $from)
                    ->whereDate('usage_date', '<=', $to)
                    ->get(['station', 'aiec_material_id', 'qty']);

                foreach ($aircraftUsages as $au) {
                    $sta = strtoupper(trim((string) $au->station));
                    $matId = (int) $au->aiec_material_id;
                    $val = round((float) $au->qty, 2);
                    if ($val > 0.0) {
                        $metricGrid[$matId][$sta] = round(($metricGrid[$matId][$sta] ?? 0.0) + $val, 2);
                    }
                }
            }
        }

        $rawRows = [];
        foreach ($materials as $mat) {
            $matId = (int) $mat->id;
            $values = [];
            $stockValues = [];
            $hasStockRow = [];
            $rowTotal = 0.0;
            $filledStations = 0;

            foreach ($targetStations as $staCode) {
                $stockVal = (float) ($stockGrid[$matId][$staCode] ?? 0.0);
                $cellVal = $resolvedMetric === 'stock'
                    ? $stockVal
                    : (float) ($metricGrid[$matId][$staCode] ?? 0.0);

                $values[$staCode] = round($cellVal, 2);
                $stockValues[$staCode] = round($stockVal, 2);
                $hasStockRow[$staCode] = (bool) ($hasRowGrid[$matId][$staCode] ?? false);

                if ($cellVal > 0.0) {
                    $rowTotal = round($rowTotal + $cellVal, 2);
                    $filledStations++;
                }
            }

            if ($onlyNonZeroItems && $rowTotal <= 0.0) {
                continue;
            }

            $rawRows[] = [
                'material_id' => $matId,
                'criteria' => strtoupper(trim((string) $mat->criteria)),
                'name' => (string) $mat->name,
                'part_number' => $mat->part_number ? (string) $mat->part_number : null,
                'unit' => (string) $mat->unit,
                'min_stock' => round((float) $mat->min_stock, 2),
                'sort_order' => (int) $mat->sort_order,
                'values' => $values,
                'stock_values' => $stockValues,
                'has_stock_row' => $hasStockRow,
                'row_total' => $rowTotal,
                'filled_stations' => $filledStations,
            ];
        }

        $displayStations = $targetStations;
        if ($onlyFilledStations) {
            $displayStations = array_values(array_filter($targetStations, static function (string $staCode) use ($rawRows): bool {
                foreach ($rawRows as $row) {
                    if ((float) ($row['values'][$staCode] ?? 0.0) > 0.0) {
                        return true;
                    }
                }

                return false;
            }));
        }

        $rows = [];
        $groupedRows = [];
        $stationTotals = [];
        foreach ($displayStations as $staCode) {
            $stationTotals[$staCode] = [
                'sum' => 0.0,
                'filled_items' => 0,
                'low_items' => 0,
                'nil_items' => 0,
            ];
        }

        $grandTotal = 0.0;
        $itemsWithValue = 0;
        $lowCells = 0;

        foreach ($rawRows as $row) {
            $filteredValues = [];
            $filteredStockValues = [];
            $filteredHasRow = [];
            $rowTotal = 0.0;
            $filledStations = 0;
            $minStock = (float) $row['min_stock'];

            foreach ($displayStations as $staCode) {
                $val = (float) ($row['values'][$staCode] ?? 0.0);
                $stockVal = (float) ($row['stock_values'][$staCode] ?? 0.0);
                $hasRow = (bool) ($row['has_stock_row'][$staCode] ?? false);

                $filteredValues[$staCode] = $val;
                $filteredStockValues[$staCode] = $stockVal;
                $filteredHasRow[$staCode] = $hasRow;

                $stationTotals[$staCode]['sum'] = round($stationTotals[$staCode]['sum'] + $val, 2);
                if ($val > 0.0) {
                    $rowTotal = round($rowTotal + $val, 2);
                    $filledStations++;
                    $stationTotals[$staCode]['filled_items']++;
                }

                if ($stockVal > 0.0) {
                    if ($minStock > 0.0 && $stockVal < $minStock) {
                        $stationTotals[$staCode]['low_items']++;
                        $lowCells++;
                    }
                } elseif ($hasRow) {
                    $stationTotals[$staCode]['nil_items']++;
                }
            }

            $row['values'] = $filteredValues;
            $row['stock_values'] = $filteredStockValues;
            $row['has_stock_row'] = $filteredHasRow;
            $row['row_total'] = $rowTotal;
            $row['filled_stations'] = $filledStations;

            if ($rowTotal > 0.0) {
                $itemsWithValue++;
            }
            $grandTotal = round($grandTotal + $rowTotal, 2);

            $rows[] = $row;
            $groupedRows[$row['criteria']][] = $row;
        }

        $stationsWithValue = count(array_filter(
            $stationTotals,
            static fn (array $t): bool => $t['filled_items'] > 0
        ));

        $korhubGroups = $this->buildKorhubHeaderGroups($displayStations, $korhubMeta['station_korhubs']);

        return [
            'metric' => $resolvedMetric,
            'stations' => $displayStations,
            'korhub_groups' => $korhubGroups,
            'station_korhubs' => $korhubMeta['station_korhubs'],
            'all_stations_count' => count($targetStations),
            'rows' => $rows,
            'grouped_rows' => $groupedRows,
            'station_totals' => $stationTotals,
            'summary' => [
                'total_items' => count($rows),
                'items_with_value' => $itemsWithValue,
                'total_stations' => count($displayStations),
                'stations_with_value' => $stationsWithValue,
                'grand_total' => $grandTotal,
                'low_cells' => $lowCells,
            ],
        ];
    }

    /**
     * Resolve station-to-Korhub mapping and optionally order stations so Korhub members sit together.
     *
     * @param  array<int, string>  $stations
     * @return array{ordered_stations: array<int, string>, station_korhubs: array<string, string>}
     */
    private function resolveStationKorhubMeta(array $stations, bool $groupByKorhub): array
    {
        $map = CbmStation::korhubStationMap();
        $korhubOrder = [];
        $stationKorhubs = [];
        $rank = 0;

        foreach ($map as $korhub => $khStations) {
            if ($korhub === RoleHelper::KORHUB_PAINTING) {
                continue;
            }
            $korhubOrder[$korhub] = $rank++;
            foreach ($khStations as $sta) {
                $code = strtoupper(trim((string) $sta));
                if ($code !== '' && ! isset($stationKorhubs[$code])) {
                    $stationKorhubs[$code] = $korhub;
                }
            }
        }

        foreach ($stations as $sta) {
            if (! isset($stationKorhubs[$sta])) {
                $base = self::baseStation($sta);
                $stationKorhubs[$sta] = $stationKorhubs[$base] ?? 'LAINNYA';
            }
        }

        if (! $groupByKorhub) {
            return [
                'ordered_stations' => $stations,
                'station_korhubs' => $stationKorhubs,
            ];
        }

        $origIndex = array_flip($stations);
        $cgkSubRank = array_flip(self::CGK_STOCK_STATIONS);
        $ordered = $stations;
        usort($ordered, static function (string $a, string $b) use ($stationKorhubs, $korhubOrder, $origIndex, $cgkSubRank): int {
            $khA = $stationKorhubs[$a] ?? 'LAINNYA';
            $khB = $stationKorhubs[$b] ?? 'LAINNYA';
            $rankA = $korhubOrder[$khA] ?? 99;
            $rankB = $korhubOrder[$khB] ?? 99;

            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }

            if (isset($cgkSubRank[$a], $cgkSubRank[$b])) {
                return $cgkSubRank[$a] <=> $cgkSubRank[$b];
            }

            return ($origIndex[$a] ?? 0) <=> ($origIndex[$b] ?? 0);
        });

        return [
            'ordered_stations' => array_values($ordered),
            'station_korhubs' => $stationKorhubs,
        ];
    }

    /**
     * Group consecutive displayed stations sharing the same Korhub for multi-row matrix headers.
     *
     * @param  array<int, string>  $stations
     * @param  array<string, string>  $stationKorhubs
     * @return array<int, array{korhub: string, stations: array<int, string>, colspan: int}>
     */
    private function buildKorhubHeaderGroups(array $stations, array $stationKorhubs): array
    {
        $groups = [];
        foreach ($stations as $sta) {
            $kh = $stationKorhubs[$sta] ?? 'LAINNYA';
            $lastIdx = count($groups) - 1;
            if ($lastIdx >= 0 && $groups[$lastIdx]['korhub'] === $kh) {
                $groups[$lastIdx]['stations'][] = $sta;
                $groups[$lastIdx]['colspan']++;
            } else {
                $groups[] = [
                    'korhub' => $kh,
                    'stations' => [$sta],
                    'colspan' => 1,
                ];
            }
        }

        return $groups;
    }

    private function criteriaWeight(string $criteria): int
    {
        $idx = array_search(strtoupper(trim($criteria)), AiecMaterial::DEFAULT_CRITERIA, true);

        return $idx === false ? 99 : $idx;
    }
}
