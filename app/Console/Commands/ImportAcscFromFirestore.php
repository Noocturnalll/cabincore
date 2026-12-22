<?php

namespace App\Console\Commands;

use App\Models\AcscAircraftSummary;
use App\Models\AcscCalendarOverride;
use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Models\AcscInspectionItem;
use App\Services\Acsc\AcscDefectStatusResolver;
use App\Services\Acsc\AcscInspectionService;
use App\Services\Acsc\AcscSummaryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportAcscFromFirestore extends Command
{
    protected $signature = 'acsc:import-firestore';

    protected $description = 'Import all real ACSC inspections, summaries, defects, and calendar overrides from Firestore';

    private string $projectId = 'project-acsc';

    private string $apiKey = 'AIzaSyCwfGaq5xymvIzHbvjw8JYYw3EO6QX6LgQ';

    public function handle(AcscSummaryService $summaryService, AcscInspectionService $inspectionService): int
    {
        $base = "https://firestore.googleapis.com/v1/projects/{$this->projectId}/databases/(default)/documents";

        $this->info('1. Fetching aircraft_summary from Firestore...');
        $summaries = $this->fetchAllDocs('aircraft_summary', $base);
        $this->info('Found '.count($summaries).' summary documents. Upserting...');

        DB::beginTransaction();
        try {
            foreach ($summaries as $d) {
                $f = $d['fields'] ?? [];
                $reg = strtoupper(trim($f['acReg']['stringValue'] ?? basename($d['name'])));
                if (! $reg) {
                    continue;
                }

                $operator = $f['operator']['stringValue'] ?? null;
                $aoc = $summaryService->normalizeAoc($f['aoc']['stringValue'] ?? null)
                    ?? $summaryService->normalizeAoc($operator)
                    ?? ($f['aoc']['stringValue'] ?? null);

                $last3 = [];
                foreach ($f['last3Scores']['arrayValue']['values'] ?? [] as $v) {
                    $last3[] = (float) ($v['doubleValue'] ?? $v['integerValue'] ?? 0);
                }

                AcscAircraftSummary::updateOrCreate(
                    ['ac_reg' => $reg],
                    [
                        'operator' => $operator,
                        'type' => $f['type']['stringValue'] ?? null,
                        'aoc' => $aoc,
                        'last_score' => isset($f['lastScore']) ? (float) ($f['lastScore']['doubleValue'] ?? $f['lastScore']['integerValue'] ?? null) : null,
                        'last_grade' => $f['lastGrade']['stringValue'] ?? null,
                        'last_date' => $f['lastDate']['stringValue'] ?? null,
                        'last_inspection_date' => $f['lastInspectionDate']['stringValue'] ?? $f['lastDate']['stringValue'] ?? null,
                        'last3_scores' => $last3,
                        'avg_score3' => isset($f['avgScore3']) ? (float) ($f['avgScore3']['doubleValue'] ?? $f['avgScore3']['integerValue'] ?? null) : null,
                        'inspection_count' => (int) ($f['inspectionCount']['integerValue'] ?? 0),
                        'last_defect_count' => (int) ($f['lastDefectCount']['integerValue'] ?? 0),
                        'last_inspection_id' => $f['lastInspectionId']['stringValue'] ?? null,
                    ]
                );
            }

            $this->info('2. Fetching inspections from Firestore...');
            $inspections = $this->fetchAllDocs('inspections', $base);
            $this->info('Found '.count($inspections).' inspection documents. Processing...');

            $totalDefects = 0;
            $totalItems = 0;

            foreach ($inspections as $d) {
                $f = $d['fields'] ?? [];
                $firestoreId = basename($d['name']);
                $reg = strtoupper(trim($f['acReg']['stringValue'] ?? ''));
                if (! $reg) {
                    continue;
                }

                $operator = $f['operator']['stringValue'] ?? null;
                $aoc = $summaryService->normalizeAoc($f['aoc']['stringValue'] ?? null)
                    ?? $summaryService->normalizeAoc($operator)
                    ?? ($f['aoc']['stringValue'] ?? null);
                $staSector = strtoupper(trim($f['staSector']['stringValue'] ?? ''));
                if ($staSector === '') {
                    $staSector = 'CGK';
                }

                $areaScores = [];
                foreach ($f['areaScores']['mapValue']['fields'] ?? [] as $k => $v) {
                    $val = (float) ($v['doubleValue'] ?? $v['integerValue'] ?? 0);
                    $areaScores[$k] = round($val, 2);
                }

                $insp = AcscInspection::updateOrCreate(
                    ['firestore_id' => $firestoreId],
                    [
                        'ac_reg' => $reg,
                        'operator' => $operator,
                        'type' => $f['type']['stringValue'] ?? null,
                        'aoc' => $aoc,
                        'sta_sector' => $staSector,
                        'date' => $f['date']['stringValue'] ?? now()->toDateString(),
                        'surveyor' => $f['surveyor']['stringValue'] ?? null,
                        'remarks' => $f['remarks']['stringValue'] ?? null,
                        'score_total' => (float) ($f['scoreTotal']['doubleValue'] ?? $f['scoreTotal']['integerValue'] ?? 0),
                        'grade' => $f['grade']['stringValue'] ?? 'D',
                        'area_scores' => $areaScores,
                        'created_at' => isset($f['createdAt']['stringValue']) ? date('Y-m-d H:i:s', strtotime($f['createdAt']['stringValue'])) : now(),
                    ]
                );

                // Save items
                $insp->items()->delete();
                $itemsBatch = [];
                foreach ($f['items']['arrayValue']['values'] ?? [] as $itemVal) {
                    $it = $itemVal['mapValue']['fields'] ?? [];
                    if (! isset($it['area']) || ! isset($it['item'])) {
                        continue;
                    }
                    $itemsBatch[] = [
                        'inspection_id' => $insp->id,
                        'area' => $it['area']['stringValue'] ?? '',
                        'item' => $it['item']['stringValue'] ?? '',
                        'func' => (int) ($it['func']['integerValue'] ?? 5),
                        'appearance' => (int) ($it['appearance']['integerValue'] ?? 5),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                if (! empty($itemsBatch)) {
                    AcscInspectionItem::insert($itemsBatch);
                    $totalItems += count($itemsBatch);
                }

                // Save defects
                $insp->defects()->delete();
                $defectsBatch = [];
                foreach ($f['defects']['arrayValue']['values'] ?? [] as $defVal) {
                    $df = $defVal['mapValue']['fields'] ?? [];
                    $photos = [];
                    foreach ($df['photos']['arrayValue']['values'] ?? [] as $pVal) {
                        $driveId = trim($pVal['mapValue']['fields']['id']['stringValue'] ?? '');
                        if ($driveId !== '') {
                            $photos[] = ['id' => $driveId, 'drive_id' => $driveId];
                        }
                    }

                    $closedAtRaw = trim((string) ($df['closedAt']['stringValue'] ?? ''));
                    $closedAt = $closedAtRaw !== '' ? date('Y-m-d H:i:s', strtotime($closedAtRaw)) : null;

                    $defectsBatch[] = [
                        'inspection_id' => $insp->id,
                        'area' => $df['area']['stringValue'] ?? 'GENERAL',
                        'doc_type' => $df['docType']['stringValue'] ?? 'CML',
                        'no_doc' => trim($df['noDoc']['stringValue'] ?? ''),
                        'status' => AcscDefectStatusResolver::normalizeStatus($df['status']['stringValue'] ?? null),
                        'closed_at' => $closedAt,
                        'description' => $df['description']['stringValue'] ?? null,
                        'photos' => json_encode($photos),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                if (! empty($defectsBatch)) {
                    AcscDefect::insert($defectsBatch);
                    $totalDefects += count($defectsBatch);
                }
            }

            $this->info('3. Fetching calendar_overrides from Firestore...');
            $overrides = $this->fetchAllDocs('calendar_overrides', $base);
            $this->info('Found '.count($overrides).' override documents. Processing...');

            foreach ($overrides as $d) {
                $f = $d['fields'] ?? [];
                // Check if mapValue plan format: plan_2026_4
                if (isset($f['overrides']['mapValue']['fields'])) {
                    $name = basename($d['name']);
                    $parts = explode('_', $name);
                    $year = (int) ($parts[1] ?? 2026);
                    $quarter = (int) ($parts[2] ?? 4);

                    foreach ($f['overrides']['mapValue']['fields'] as $reg => $dateVal) {
                        $dateStr = $dateVal['stringValue'] ?? null;
                        if ($reg && $dateStr) {
                            AcscCalendarOverride::updateOrCreate(
                                ['year' => $year, 'quarter' => $quarter, 'reg' => $reg],
                                ['date' => $dateStr]
                            );
                        }
                    }
                } elseif (isset($f['reg']) && isset($f['date'])) {
                    $reg = $f['reg']['stringValue'] ?? '';
                    $dateStr = $f['date']['stringValue'] ?? '';
                    $year = (int) ($f['year']['integerValue'] ?? 2026);
                    $quarter = (int) ($f['quarter']['integerValue'] ?? 4);

                    if ($reg && $dateStr) {
                        AcscCalendarOverride::updateOrCreate(
                            ['year' => $year, 'quarter' => $quarter, 'reg' => $reg],
                            ['date' => $dateStr]
                        );
                    }
                }
            }

            DB::commit();

            $this->info('4. Syncing defect statuses against CBM and rebuilding aircraft summaries...');
            $syncStats = $inspectionService->syncDefectStatuses();
            $allRegs = AcscInspection::query()->distinct()->pluck('ac_reg');
            foreach ($allRegs as $reg) {
                $inspectionService->rebuildAircraftSummary($reg);
            }

            $this->info('SUCCESS! Imported:');
            $this->info('- '.count($inspections).' inspections');
            $this->info("- {$totalItems} inspection items");
            $this->info("- {$totalDefects} defects");
            $this->info('- '.AcscAircraftSummary::count().' aircraft summaries rebuilt');
            $this->info("- {$syncStats['defects']} defect statuses synced across {$syncStats['inspections']} inspections");
            $this->info('- '.AcscCalendarOverride::count().' calendar overrides');

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Failed: '.$e->getMessage());
            $this->error($e->getTraceAsString());

            return Command::FAILURE;
        }
    }

    private function fetchAllDocs(string $collection, string $base, ?array $selectFields = null): array
    {
        $docs = [];
        $pageToken = null;
        do {
            $url = "{$base}/{$collection}?key={$this->apiKey}&pageSize=300";
            if ($pageToken) {
                $url .= '&pageToken='.urlencode($pageToken);
            }
            if ($selectFields) {
                foreach ($selectFields as $f) {
                    $url .= '&mask.fieldPaths='.urlencode($f);
                }
            }
            $ctx = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 30]]);
            $resp = @file_get_contents($url, false, $ctx);
            if (! $resp) {
                break;
            }
            $json = json_decode($resp, true);
            foreach ($json['documents'] ?? [] as $d) {
                $docs[] = $d;
            }
            $pageToken = $json['nextPageToken'] ?? null;
        } while ($pageToken);

        return $docs;
    }
}
