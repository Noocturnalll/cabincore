<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetRequest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Production Asset Inventory & General Asset Request seeder backed by database/seeders/data/initial_assets.json.gz.
 *   php artisan db:seed --class=InitialAssetsSeeder --force
 *
 * Strictly idempotent: an existing asset code or request number is never overwritten or duplicated.
 */
class InitialAssetsSeeder extends Seeder
{
    private const DATASET_PATH = __DIR__.'/data/initial_assets.json.gz';

    public function run(): void
    {
        if (! is_file(self::DATASET_PATH) || ! Schema::hasTable('assets')) {
            return;
        }

        $compressed = file_get_contents(self::DATASET_PATH);
        if ($compressed === false) {
            return;
        }

        $raw = gzdecode($compressed);
        if ($raw === false) {
            return;
        }

        /** @var array{assets?: array<int, array<string, mixed>>, requests?: array<int, array<string, mixed>>}|null $dataset */
        $dataset = json_decode($raw, true);
        if (! is_array($dataset)) {
            return;
        }

        $now = now();

        $existingCodes = array_flip(
            Asset::withTrashed()
                ->pluck('code')
                ->map(static fn ($code): string => strtoupper(trim((string) $code)))
                ->all()
        );

        $assetRows = [];
        foreach ($dataset['assets'] ?? [] as $row) {
            $code = trim((string) ($row['code'] ?? ''));
            $codeKey = strtoupper($code);
            if ($code === '' || isset($existingCodes[$codeKey])) {
                continue;
            }
            $existingCodes[$codeKey] = true;

            $assetRows[] = [
                'code' => $code,
                'barcode' => $row['barcode'] ?? $code,
                'name' => trim((string) ($row['name'] ?? 'ASSET LAINNYA')),
                'type' => $row['type'] ?? null,
                'brand' => $row['brand'] ?? null,
                'color' => $row['color'] ?? null,
                'year' => $row['year'] ?? null,
                'user_type' => $row['user_type'] ?? 'PERSONAL',
                'pic_name' => $row['pic_name'] ?? null,
                'pic_id_number' => $row['pic_id_number'] ?? null,
                'room_name' => $row['room_name'] ?? null,
                'room_code' => $row['room_code'] ?? null,
                'category' => $row['category'] ?? 'IT',
                'item_state' => $row['item_state'] ?? 'NEW',
                'condition' => $row['condition'] ?? 'GOOD',
                'station' => $row['station'] ?? 'CGK',
                'qty_total' => (int) ($row['qty_total'] ?? 1),
                'unit' => $row['unit'] ?? 'unit',
                'acquired_at' => $row['acquired_at'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($assetRows !== []) {
            DB::transaction(static function () use ($assetRows): void {
                foreach (array_chunk($assetRows, 200) as $chunk) {
                    DB::table('assets')->insert($chunk);
                }
            });
        }

        if (! Schema::hasTable('asset_requests')) {
            return;
        }

        $existingRequests = [];
        AssetRequest::withTrashed()
            ->get(['request_no', 'title'])
            ->each(static function (AssetRequest $req) use (&$existingRequests): void {
                $key = strtoupper(trim((string) $req->request_no)).'|'.strtoupper(trim((string) $req->title));
                $existingRequests[$key] = true;
            });

        $requestRows = [];
        foreach ($dataset['requests'] ?? [] as $row) {
            $reqNo = trim((string) ($row['request_no'] ?? ''));
            $title = trim((string) ($row['title'] ?? ''));
            if ($reqNo === '' && $title === '') {
                continue;
            }
            $key = strtoupper($reqNo).'|'.strtoupper($title);
            if (isset($existingRequests[$key])) {
                continue;
            }
            $existingRequests[$key] = true;

            $requestRows[] = [
                'request_no' => $reqNo,
                'request_date' => $row['request_date'] ?? $now,
                'requester_name' => $row['requester_name'] ?? null,
                'requester_id_number' => $row['requester_id_number'] ?? null,
                'title' => $title,
                'item_type' => $row['item_type'] ?? null,
                'category' => $row['category'] ?? 'GENERAL',
                'brand' => $row['brand'] ?? null,
                'color' => $row['color'] ?? null,
                'year' => $row['year'] ?? null,
                'room_name' => $row['room_name'] ?? null,
                'room_code' => $row['room_code'] ?? null,
                'user_type' => $row['user_type'] ?? 'PUBLIC',
                'status' => $row['status'] ?? 'PROSES PENGAJUAN',
                'remarks' => $row['remarks'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($requestRows !== []) {
            DB::transaction(static function () use ($requestRows): void {
                foreach (array_chunk($requestRows, 200) as $chunk) {
                    DB::table('asset_requests')->insert($chunk);
                }
            });
        }
    }
}
