<?php

namespace App\Services\Acsc;

use App\Models\AcscAircraftSummary;
use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Models\AcscInspectionItem;
use App\Models\Aircraft;
use App\Models\IctFinding;
use App\Services\Ict\IctFindingMatcher;
use App\Support\DocNoNormalizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AcscInspectionService
{
    public function __construct(
        protected AcscScoreCalculator $scoreCalculator,
        protected AcscFleetService $fleetService,
        protected AcscDefectPhotoService $photoService,
        protected AcscDefectStatusResolver $statusResolver
    ) {}

    /**
     * Store or update an inspection record.
     *
     * @param  array{acReg: string, staSector?: string, date: string, surveyor?: string, remarks?: string, items: array, defects: array}  $payload
     */
    public function saveInspection(array $payload, ?int $existingId = null): AcscInspection
    {
        $reg = strtoupper(trim($payload['acReg']));
        $ac = Aircraft::where('registration', $reg)->first();

        $operator = $ac ? $ac->maskapai : ($payload['operator'] ?? '');
        $type = $ac ? ($ac->tipe ?? $ac->type_raw ?? '') : ($payload['type'] ?? '');
        $aoc = $this->fleetService->getAocGroup($operator) ?? '';

        $payloadDefects = $this->statusResolver->applyToPayload($payload['defects'] ?? []);
        $ictDefects = $this->activeIctDefectsForScoring($reg, $payloadDefects);
        $scoring = $this->scoreCalculator->computeScore($payload['items'] ?? [], array_merge($payloadDefects, $ictDefects));

        $previousPhotos = $existingId ? $this->storedPhotos($existingId) : [];
        $knownDriveIds = array_column($previousPhotos, 'drive_id', 'id');
        $defects = array_map(
            fn (array $df) => [...$df, 'photos' => $this->photoService->sanitize($df['photos'] ?? [], $knownDriveIds)],
            $payloadDefects
        );

        $saved = DB::transaction(function () use ($payload, $defects, $existingId, $reg, $operator, $type, $aoc, $scoring) {
            $insp = AcscInspection::updateOrCreate(
                ['id' => $existingId],
                [
                    'ac_reg' => $reg,
                    'operator' => $operator,
                    'type' => $type,
                    'aoc' => $aoc,
                    'sta_sector' => $payload['staSector'] ?? 'CGK',
                    'date' => $payload['date'] ?? now()->toDateString(),
                    'surveyor' => $payload['surveyor'] ?? '',
                    'remarks' => $payload['remarks'] ?? '',
                    'score_total' => $scoring['finalScore'],
                    'grade' => $scoring['grade'],
                    'area_scores' => $scoring['areaScores'],
                ]
            );

            // Re-save items
            $insp->items()->delete();
            $itemsData = [];
            foreach ($payload['items'] ?? [] as $it) {
                if (! isset($it['area']) || ! isset($it['item'])) {
                    continue;
                }
                $rawGroup = $it['group_label'] ?? $it['group'] ?? null;
                $groupLabel = ($rawGroup !== null && trim((string) $rawGroup) !== '') ? trim((string) $rawGroup) : null;
                $itemsData[] = [
                    'inspection_id' => $insp->id,
                    'area' => $it['area'],
                    'group_label' => $groupLabel,
                    'item' => $it['item'],
                    'func' => (int) ($it['func'] ?? 5),
                    'appearance' => (int) ($it['appearance'] ?? 5),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            if (! empty($itemsData)) {
                AcscInspectionItem::insert($itemsData);
            }

            // Re-save defects
            $insp->defects()->delete();
            $defectsData = [];
            foreach ($defects as $df) {
                $status = $df['status'];
                $closedAt = $status === AcscDefect::STATUS_CLOSED
                    ? (! empty($df['closedAt']) ? date('Y-m-d H:i:s', strtotime((string) $df['closedAt'])) : now())
                    : null;

                $defectsData[] = [
                    'inspection_id' => $insp->id,
                    'area' => $df['area'] ?? 'CABIN',
                    'doc_type' => $df['docType'] ?? 'CML',
                    'no_doc' => DocNoNormalizer::normalizeOrEmpty($df['noDoc'] ?? ''),
                    'status' => $status,
                    'closed_at' => $closedAt,
                    'description' => $df['description'] ?? '',
                    'photos' => json_encode($df['photos']),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            if (! empty($defectsData)) {
                AcscDefect::insert($defectsData);
            }

            // Rebuild summary for this aircraft
            $this->rebuildAircraftSummary($reg);

            return $insp;
        });

        $keptIds = array_column(array_merge(...array_column($defects, 'photos')), 'id');
        $this->photoService->deletePhotos(array_filter($previousPhotos, fn (array $photo) => ! in_array($photo['id'] ?? null, $keptIds, true)));

        return $saved;
    }

    /**
     * Toggle (or set) a single ACSC defect's OPEN/CLOSED status, set closed_at,
     * re-score its parent inspection, and rebuild its aircraft summary.
     */
    public function toggleDefectStatus(int $defectId, ?string $forcedStatus = null): AcscDefect
    {
        $defect = AcscDefect::with(['inspection.items', 'inspection.defects'])->findOrFail($defectId);
        $current = AcscDefectStatusResolver::normalizeStatus($defect->status);
        $next = $forcedStatus !== null
            ? AcscDefectStatusResolver::normalizeStatus($forcedStatus)
            : ($current === AcscDefect::STATUS_CLOSED ? AcscDefect::STATUS_OPEN : AcscDefect::STATUS_CLOSED);

        DB::transaction(function () use ($defect, $next): void {
            $defect->status = $next;
            $defect->closed_at = $next === AcscDefect::STATUS_CLOSED ? now() : null;
            $defect->save();

            $inspection = $defect->inspection;
            if ($inspection !== null) {
                $inspection->load(['items', 'defects']);
                if ($inspection->items->isNotEmpty()) {
                    $directDefects = $inspection->defects->map(fn (AcscDefect $d) => [
                        'area' => $d->area,
                        'noDoc' => $d->no_doc,
                        'status' => $d->status,
                    ])->all();

                    $ictDefects = $this->activeIctDefectsForScoring($inspection->ac_reg, $directDefects);

                    $scoring = $this->scoreCalculator->computeScore(
                        $inspection->items->map(fn (AcscInspectionItem $item) => [
                            'area' => $item->area,
                            'item' => $item->item,
                            'func' => $item->func,
                            'appearance' => $item->appearance,
                        ])->all(),
                        array_merge($directDefects, $ictDefects)
                    );

                    $inspection->update([
                        'score_total' => $scoring['finalScore'],
                        'grade' => $scoring['grade'],
                        'area_scores' => $scoring['areaScores'],
                    ]);
                }

                $this->rebuildAircraftSummary($inspection->ac_reg);
            }
        });

        return $defect->fresh();
    }

    public function deleteInspection(int $id): bool
    {
        $insp = AcscInspection::find($id);
        if (! $insp) {
            return false;
        }

        $reg = $insp->ac_reg;
        $photos = $this->storedPhotos($id);

        DB::transaction(function () use ($insp, $reg) {
            $insp->defects()->delete();
            $insp->delete();
            $this->rebuildAircraftSummary($reg);
        });

        $this->photoService->deletePhotos($photos);

        return true;
    }

    /**
     * @return array<int, array{id: string, drive_id?: string|null, size?: int}>
     */
    private function storedPhotos(int $inspectionId): array
    {
        return AcscDefect::where('inspection_id', $inspectionId)
            ->get(['photos'])
            ->flatMap(fn (AcscDefect $defect) => $defect->photos ?? [])
            ->all();
    }

    /**
     * Bring every inspection's defect statuses in line with CBM and re-score the ones that changed.
     *
     * @return array{defects: int, inspections: int}
     */
    public function syncDefectStatuses(): array
    {
        $lookup = $this->statusResolver->lookup();
        $stats = ['defects' => 0, 'inspections' => 0];

        AcscInspection::query()
            ->whereHas('defects')
            ->with(['items', 'defects'])
            ->chunkById(100, function ($inspections) use ($lookup, &$stats) {
                foreach ($inspections as $inspection) {
                    $changed = $this->refreshDefectStatuses($inspection, $lookup);
                    if ($changed > 0) {
                        $stats['defects'] += $changed;
                        $stats['inspections']++;
                    }
                }
            });

        return $stats;
    }

    /**
     * Refresh one inspection's defect statuses, then its score and the aircraft summary when any changed.
     *
     * @param  array<string, string>|null  $lookup
     * @return int Number of defects whose status changed
     */
    public function refreshDefectStatuses(AcscInspection $inspection, ?array $lookup = null, bool $forceRecalculate = false): int
    {
        $lookup ??= $this->statusResolver->lookup();

        $changes = [];
        foreach ($inspection->defects as $defect) {
            $status = $this->statusResolver->resolve($defect->no_doc, $defect->status, $lookup);
            if ($status !== $defect->status) {
                $changes[] = [$defect, $status];
            }
        }

        if ($changes === [] && ! $forceRecalculate) {
            return 0;
        }

        DB::transaction(function () use ($inspection, $changes) {
            foreach ($changes as [$defect, $status]) {
                $defect->update(['status' => $status]);
            }

            // Without checklist items there is nothing to re-score from, so the stored score stands.
            if ($inspection->items->isNotEmpty()) {
                $directDefects = $inspection->defects->map(fn (AcscDefect $defect) => [
                    'area' => $defect->area,
                    'noDoc' => $defect->no_doc,
                    'status' => $defect->status,
                ])->all();

                $ictDefects = $this->activeIctDefectsForScoring($inspection->ac_reg, $directDefects);

                $scoring = $this->scoreCalculator->computeScore(
                    $inspection->items->map(fn (AcscInspectionItem $item) => [
                        'area' => $item->area,
                        'item' => $item->item,
                        'func' => $item->func,
                        'appearance' => $item->appearance,
                    ])->all(),
                    array_merge($directDefects, $ictDefects)
                );

                $inspection->update([
                    'score_total' => $scoring['finalScore'],
                    'grade' => $scoring['grade'],
                    'area_scores' => $scoring['areaScores'],
                ]);
            }

            $this->rebuildAircraftSummary($inspection->ac_reg);
        });

        return count($changes);
    }

    /**
     * Recalculate latest inspection score and aircraft summary when ICT / Self Audit / Production Surveillance findings change.
     */
    public function recalculateAircraftFromIct(string $reg): void
    {
        $reg = strtoupper(trim($reg));
        if ($reg === '') {
            return;
        }

        $latest = AcscInspection::with(['items', 'defects'])
            ->where('ac_reg', $reg)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->first();

        if ($latest) {
            $this->refreshDefectStatuses($latest, null, true);
        } else {
            $this->rebuildAircraftSummary($reg);
        }
    }

    /**
     * Ambil daftar temuan ICT (Self Audit, PI, QAA) yang terkait dengan registrasi pesawat ini.
     * Hanya mengambil temuan ICT milik registrasi tersebut (beserta dokumen puncak CML/NSRDI-nya),
     * bukan seluruh baris CML/NSRDI umum yang sudah Closed di Daily Report.
     *
     * @return Collection<int, IctFinding>
     */
    public function getIctFindingsForRegistration(string $reg): Collection
    {
        $normReg = IctFindingMatcher::normalizeRegistration($reg);
        if ($normReg === '') {
            return collect();
        }

        return IctFinding::query()
            ->whereNotNull('aircraft_registration')
            ->get()
            ->filter(fn (IctFinding $f) => IctFindingMatcher::normalizeRegistration($f->aircraft_registration) === $normReg)
            ->sortByDesc('id')
            ->values();
    }

    /**
     * Konversi temuan ICT yang masih Open di pesawat menjadi penalti defect per Area ACSC.
     * Hindari duplikasi penalti apabila nomor dokumen puncak (no_doc) sudah tercatat langsung pada AcscDefect.
     *
     * @param  array<int, array<string, mixed>>  $directDefects
     * @return array<int, array{area: string, status: string}>
     */
    public function activeIctDefectsForScoring(string $reg, array $directDefects = []): array
    {
        $knownDocKeys = [];
        foreach ($directDefects as $df) {
            $docKey = AcscDefectStatusResolver::canonicalDocNo($df['noDoc'] ?? $df['no_doc'] ?? null);
            if ($docKey !== '') {
                $knownDocKeys[$docKey] = true;
            }
        }

        $ictDefects = [];
        foreach ($this->getIctFindingsForRegistration($reg) as $finding) {
            $docKey = AcscDefectStatusResolver::canonicalDocNo($finding->no_doc);
            if ($docKey !== '' && isset($knownDocKeys[$docKey])) {
                continue;
            }

            if ($finding->isPhysicallyOpenOnAircraft()) {
                $ictDefects[] = [
                    'area' => $finding->resolveAcscArea(),
                    'status' => AcscDefect::STATUS_OPEN,
                ];
            }
        }

        return $ictDefects;
    }

    public function rebuildAircraftSummary(string $reg): void
    {
        $recent = AcscInspection::query()
            ->where('ac_reg', $reg)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->take(3)
            ->get();

        if ($recent->isEmpty()) {
            AcscAircraftSummary::where('ac_reg', $reg)->delete();

            return;
        }

        $latest = $recent->first();
        $last3Scores = $recent->pluck('score_total')->map(fn ($s) => (float) $s)->reverse()->values()->all();
        $avg3 = count($last3Scores) > 0 ? round(array_sum($last3Scores) / count($last3Scores), 2) : 0.0;
        $totalInspections = AcscInspection::where('ac_reg', $reg)->count();

        $lastInspectionDate = $latest->date->toDateString();
        $maxClosedDate = AcscDefect::query()
            ->whereIn('inspection_id', $recent->pluck('id'))
            ->where('status', AcscDefect::STATUS_CLOSED)
            ->whereNotNull('closed_at')
            ->max('closed_at');
        if ($maxClosedDate !== null) {
            $closedDay = substr((string) $maxClosedDate, 0, 10);
            if ($closedDay > $lastInspectionDate) {
                $lastInspectionDate = $closedDay;
            }
        }

        $directDefects = $latest->defects()->get(['area', 'no_doc', 'status']);
        $knownDocKeys = [];
        foreach ($directDefects as $df) {
            $k = AcscDefectStatusResolver::canonicalDocNo($df->no_doc);
            if ($k !== '') {
                $knownDocKeys[$k] = true;
            }
        }

        $ictFindings = $this->getIctFindingsForRegistration($reg)->filter(function (IctFinding $f) use ($knownDocKeys) {
            $k = AcscDefectStatusResolver::canonicalDocNo($f->no_doc);

            return $k === '' || ! isset($knownDocKeys[$k]);
        });

        $ictTotalCount = $ictFindings->count();
        $ictOpenCount = $ictFindings->filter(fn (IctFinding $f) => $f->isPhysicallyOpenOnAircraft())->count();

        AcscAircraftSummary::updateOrCreate(
            ['ac_reg' => $reg],
            [
                'operator' => $latest->operator,
                'type' => $latest->type,
                'aoc' => $latest->aoc,
                'last_score' => $latest->score_total,
                'last_grade' => $latest->grade,
                'last_date' => $latest->date->toDateString(),
                'last_inspection_date' => $lastInspectionDate,
                'last3_scores' => $last3Scores,
                'avg_score3' => $avg3,
                'inspection_count' => $totalInspections,
                'last_defect_count' => $directDefects->count() + $ictTotalCount,
                'last_open_defect_count' => $directDefects->where('status', AcscDefect::STATUS_OPEN)->count() + $ictOpenCount,
                'last_inspection_id' => $latest->firestore_id ?? (string) $latest->id,
            ]
        );
    }
}
