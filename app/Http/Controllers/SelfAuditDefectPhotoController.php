<?php

namespace App\Http\Controllers;

use App\Models\CbmStation;
use App\Models\SelfAuditDefect;
use App\Services\Cloud\ModuleMediaDriveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class SelfAuditDefectPhotoController extends Controller
{
    /**
     * Stream a stored Self Audit defect photo to authorized users within their station scope.
     */
    public function __invoke(Request $request, SelfAuditDefect $defect, string $type = 'open', ?ModuleMediaDriveService $media = null): Response
    {
        $defect->loadMissing('selfAudit:id,station');

        $allowedStations = CbmStation::operationalStationsForUser($request->user());
        if ($allowedStations !== null) {
            $sta = strtoupper(trim((string) ($defect->selfAudit?->station ?? '')));
            abort_unless($sta !== '' && in_array($sta, $allowedStations, true), 403);
        }

        $path = $type === 'closed'
            ? trim((string) ($defect->closed_photo_path ?? ''))
            : trim((string) ($defect->photo_path ?? ''));
        abort_unless($path !== '', 404);

        $media = $media ?? app(ModuleMediaDriveService::class);
        if ($media->isDrivePath($path)) {
            $driveId = $media->extractDriveId($path);
            abort_if($driveId === null, 404);
            $resolved = $media->resolveMedia($driveId);
            abort_if($resolved === null, 404);

            return response($resolved['bytes'], 200, [
                'Content-Type' => $resolved['mime'],
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=3600',
            ]);
        }

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ];

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->response($path, null, $headers);
        }

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path, null, $headers);
        }

        abort(404);
    }
}
