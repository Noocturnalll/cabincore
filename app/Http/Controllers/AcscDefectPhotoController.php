<?php

namespace App\Http\Controllers;

use App\Services\Acsc\AcscDefectPhotoService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AcscDefectPhotoController extends Controller
{
    /**
     * Serve the print copy of a defect photo to logged-in users.
     */
    public function __invoke(string $photoId, AcscDefectPhotoService $photoService): StreamedResponse
    {
        abort_unless($photoService->hasPrintCopy($photoId), 404);

        return Storage::disk('local')->response($photoService->printPath($photoId), null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
