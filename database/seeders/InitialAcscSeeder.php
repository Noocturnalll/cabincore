<?php

namespace Database\Seeders;

use App\Models\AcscCalendarOverride;
use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Models\AcscInspectionItem;
use App\Services\Acsc\AcscInspectionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Production ACSC Surveillance seeder backed by database/seeders/data/acsc_inspections_seed.json.gz.
 *   php artisan db:seed --class=InitialAcscSeeder --force
 *
 * Strictly idempotent: matches existing inspections by firestore_id or (date, ac_reg),
 * never duplicates items/defects on re-run, and never wipes newer manually entered records.
 */
class InitialAcscSeeder extends Seeder
{
    private const DATASET_PATH = __DIR__.'/data/acsc_inspections_seed.json.gz';

    public function run(): void
    {
        if (! is_file(self::DATASET_PATH) || ! Schema::hasTable('acsc_inspections')) {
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

        /** @var array{inspections?: array<int, array<string, mixed>>, calendar_overrides?: array<int, array<string, mixed>>}|null $dataset */
        $dataset = json_decode($raw, true);
        if (! is_array($dataset)) {
            return;
        }

        $now = now();
        $affectedRegs = [];

        DB::transaction(function () use ($dataset, $now, &$affectedRegs): void {
            foreach ($dataset['inspections'] ?? [] as $row) {
                $reg = strtoupper(trim((string) ($row['ac_reg'] ?? '')));
                $date = trim((string) ($row['date'] ?? ''));
                if ($reg === '' || $date === '') {
                    continue;
                }

                $firestoreId = isset($row['firestore_id']) && trim((string) $row['firestore_id']) !== ''
                    ? trim((string) $row['firestore_id'])
                    : null;

                $inspection = null;
                if ($firestoreId !== null) {
                    $inspection = AcscInspection::query()->where('firestore_id', $firestoreId)->first();
                }
                if ($inspection === null) {
                    $inspection = AcscInspection::query()
                        ->whereDate('date', $date)
                        ->where('ac_reg', $reg)
                        ->whereNull('firestore_id')
                        ->first();
                }

                $attributes = [
                    'firestore_id' => $firestoreId,
                    'ac_reg' => $reg,
                    'operator' => $row['operator'] ?? null,
                    'type' => $row['type'] ?? null,
                    'aoc' => $row['aoc'] ?? null,
                    'sta_sector' => $row['sta_sector'] ?? 'CGK',
                    'date' => $date,
                    'surveyor' => $row['surveyor'] ?? null,
                    'remarks' => $row['remarks'] ?? null,
                    'score_total' => (float) ($row['score_total'] ?? 0),
                    'grade' => (string) ($row['grade'] ?? 'D'),
                    'area_scores' => $row['area_scores'] ?? null,
                ];

                if ($inspection === null) {
                    $inspection = new AcscInspection($attributes);
                    if (! empty($row['created_at'])) {
                        $inspection->created_at = $row['created_at'];
                    }
                    $inspection->save();
                } else {
                    $inspection->fill($attributes);
                    $inspection->save();
                }

                // Seed checklist items only if none exist yet for this inspection
                if (! empty($row['items']) && Schema::hasTable('acsc_inspection_items') && ! $inspection->items()->exists()) {
                    $itemsBatch = [];
                    foreach ($row['items'] as $it) {
                        $itemsBatch[] = [
                            'inspection_id' => $inspection->id,
                            'area' => (string) ($it['area'] ?? ''),
                            'item' => (string) ($it['item'] ?? ''),
                            'func' => (int) ($it['func'] ?? 5),
                            'appearance' => (int) ($it['appearance'] ?? 5),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                    foreach (array_chunk($itemsBatch, 250) as $chunk) {
                        AcscInspectionItem::insert($chunk);
                    }
                }

                // Seed defects only if none exist yet for this inspection
                if (! empty($row['defects']) && Schema::hasTable('acsc_defects') && ! $inspection->defects()->exists()) {
                    $defectsBatch = [];
                    foreach ($row['defects'] as $df) {
                        $defectsBatch[] = [
                            'inspection_id' => $inspection->id,
                            'area' => (string) ($df['area'] ?? 'CABIN'),
                            'doc_type' => (string) ($df['doc_type'] ?? 'CML'),
                            'no_doc' => trim((string) ($df['no_doc'] ?? '')),
                            'status' => (string) ($df['status'] ?? AcscDefect::STATUS_OPEN),
                            'description' => $df['description'] ?? null,
                            'photos' => json_encode($df['photos'] ?? []),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                    foreach (array_chunk($defectsBatch, 250) as $chunk) {
                        AcscDefect::insert($chunk);
                    }
                }

                $affectedRegs[$reg] = true;
            }

            if (Schema::hasTable('acsc_calendar_overrides')) {
                foreach ($dataset['calendar_overrides'] ?? [] as $ov) {
                    $year = (int) ($ov['year'] ?? 0);
                    $quarter = (int) ($ov['quarter'] ?? 0);
                    $reg = strtoupper(trim((string) ($ov['reg'] ?? '')));
                    $date = trim((string) ($ov['date'] ?? ''));
                    if ($year < 2000 || $quarter < 1 || $quarter > 4 || $reg === '' || $date === '') {
                        continue;
                    }

                    AcscCalendarOverride::updateOrCreate(
                        ['year' => $year, 'quarter' => $quarter, 'reg' => $reg],
                        ['date' => $date]
                    );
                }
            }
        });

        $inspectionService = app(AcscInspectionService::class);
        $inspectionService->syncDefectStatuses();

        foreach (array_keys($affectedRegs) as $reg) {
            $inspectionService->rebuildAircraftSummary($reg);
        }
    }
}
