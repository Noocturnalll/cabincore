<?php

namespace App\Services\Acsc;

use App\Models\AcscInspection;
use App\Models\EvidenceSubmission;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AcscDefectAttachmentService
{
    public function __construct(protected AcscDefectPhotoService $photoService) {}

    /**
     * Defect photos and evidence photos for every defect, in the same order as $inspection->defects.
     *
     * @return array<int, array<int, array{url: string, label: string, drive_url: string|null}>>
     */
    public function forInspection(AcscInspection $inspection): array
    {
        $evidenceByDoc = $this->evidenceByDocNumber($inspection);

        $attachments = [];
        foreach ($inspection->defects->values() as $index => $defect) {
            $cleanDoc = preg_replace('/[^A-Za-z0-9]/', '', trim((string) $defect->no_doc));

            $photos = [];
            foreach ($defect->photos ?? [] as $photo) {
                $id = (string) ($photo['id'] ?? '');
                if ($this->photoService->hasPrintCopy($id)) {
                    $photos[] = [
                        'url' => route('modules.inspection.acsc.photo', $id),
                        'label' => 'Foto Defect',
                        'drive_url' => ! empty($photo['drive_id']) ? 'https://drive.google.com/file/d/'.rawurlencode($photo['drive_id']).'/view' : null,
                    ];

                    continue;
                }

                $driveId = ! empty($photo['drive_id'])
                    ? (string) $photo['drive_id']
                    : (! Str::isUuid($id) && preg_match('/^[A-Za-z0-9_-]{10,}$/', $id) ? $id : '');

                if ($driveId !== '') {
                    $proxyKey = $this->photoService->isValidPhotoKey($id) ? $id : $driveId;
                    $photos[] = [
                        'url' => route('modules.inspection.acsc.photo', $proxyKey),
                        'label' => 'Foto Defect',
                        'drive_url' => 'https://drive.google.com/file/d/'.rawurlencode($driveId).'/view',
                    ];
                }
            }
            foreach ($evidenceByDoc[strtoupper($defect->doc_type.'|'.$cleanDoc)] ?? [] as $url) {
                $photos[] = ['url' => $url, 'label' => 'Foto Evidence', 'drive_url' => null];
            }

            $attachments[$index] = $photos;
        }

        return $attachments;
    }

    /**
     * Evidence photos sent for the NSRDI/CML numbers in this inspection, keyed by "TYPE|NUMBER".
     *
     * @return array<string, array<int, string>>
     */
    private function evidenceByDocNumber(AcscInspection $inspection): array
    {
        $docNumbers = $inspection->defects
            ->pluck('no_doc')
            ->filter()
            ->flatMap(fn ($no) => [
                strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $no)),
                strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string) $no)),
            ])
            ->unique()
            ->values();

        if ($docNumbers->isEmpty()) {
            return [];
        }

        $evidence = [];
        $submissions = EvidenceSubmission::query()
            ->whereIn('doc_type', ['NSRDI', 'CML'])
            ->whereIn('doc_no', $docNumbers)
            ->whereNotNull('local_path')
            ->where('mime_type', 'like', 'image/%')
            ->latest('id')
            ->get(['doc_type', 'doc_no', 'local_path']);

        foreach ($submissions as $submission) {
            $key = strtoupper($submission->doc_type.'|'.preg_replace('/[^A-Za-z0-9]/', '', (string) $submission->doc_no));
            $isWithinLimit = count($evidence[$key] ?? []) < (int) config('acsc.max_photos_per_defect', 3);

            if ($isWithinLimit && Storage::disk('public')->exists($submission->local_path)) {
                $evidence[$key][] = Storage::disk('public')->url($submission->local_path);
            }
        }

        return $evidence;
    }
}
