<?php

namespace App\Http\Controllers;

use App\Models\AcscDefect;
use App\Models\CbmStation;
use App\Services\Acsc\AcscDefectPhotoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class AcscDefectPhotoController extends Controller
{
    /**
     * Serve the print copy of a defect photo to logged-in users within their authorized station scope.
     * Proxies and caches Drive-only photos server-side when no local print copy exists.
     */
    public function __invoke(Request $request, string $photoId, AcscDefectPhotoService $photoService): Response
    {
        abort_unless($photoService->isValidPhotoKey($photoId), 404);

        $hasLocal = $photoService->hasPrintCopy($photoId);
        $allowedStations = CbmStation::operationalStationsForUser($request->user());
        $defect = null;

        if ($allowedStations !== null || ! $hasLocal) {
            $defect = AcscDefect::with('inspection:id,sta_sector')
                ->where('photos', 'like', '%'.$photoId.'%')
                ->first();
        }

        if ($allowedStations !== null) {
            if ($defect && $defect->inspection) {
                $sta = strtoupper(trim((string) $defect->inspection->sta_sector));
                abort_unless($sta !== '' && in_array($sta, $allowedStations, true), 403);
            } elseif ($hasLocal) {
                abort(403);
            } else {
                abort(404);
            }
        }

        $headers = [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ];

        if ($hasLocal) {
            return Storage::disk('local')->response($photoService->printPath($photoId), null, $headers);
        }

        abort_unless($defect !== null, 404);

        $driveId = null;
        foreach ($defect->photos ?? [] as $photo) {
            if (! is_array($photo)) {
                continue;
            }
            $entryId = (string) ($photo['id'] ?? '');
            $entryDriveId = (string) ($photo['drive_id'] ?? '');
            if ($entryId === $photoId || $entryDriveId === $photoId) {
                $driveId = $entryDriveId !== '' ? $entryDriveId : ($entryId !== '' ? $entryId : null);
                break;
            }
        }

        abort_if($driveId === null || ! $photoService->isValidPhotoKey($driveId), 404);

        $bytes = $photoService->resolvePrintBytes($photoId, $driveId);
        abort_if($bytes === null, 404);

        return response($bytes, 200, $headers);
    }
}
