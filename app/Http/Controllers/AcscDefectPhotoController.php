<?php

namespace App\Http\Controllers;

use App\Models\AcscDefect;
use App\Models\CbmStation;
use App\Services\Acsc\AcscDefectPhotoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AcscDefectPhotoController extends Controller
{
    /**
     * Serve the print copy of a defect photo to logged-in users within their authorized station scope.
     */
    public function __invoke(Request $request, string $photoId, AcscDefectPhotoService $photoService): StreamedResponse
    {
        abort_unless($photoService->hasPrintCopy($photoId), 404);

        $allowedStations = CbmStation::operationalStationsForUser($request->user());
        if ($allowedStations !== null) {
            $defect = AcscDefect::with('inspection:id,sta_sector')
                ->where('photos', 'like', '%'.$photoId.'%')
                ->first();

            if ($defect && $defect->inspection) {
                $sta = strtoupper(trim((string) $defect->inspection->sta_sector));
                abort_unless($sta !== '' && in_array($sta, $allowedStations, true), 403);
            } else {
                abort(403);
            }
        }

        return Storage::disk('local')->response($photoService->printPath($photoId), null, [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
