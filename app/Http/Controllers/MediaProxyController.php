<?php

namespace App\Http\Controllers;

use App\Services\Cloud\ModuleMediaDriveService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class MediaProxyController extends Controller
{
    public function __invoke(Request $request, string $driveId, ModuleMediaDriveService $media): Response
    {
        abort_unless(preg_match('/^[A-Za-z0-9_-]{8,128}$/', $driveId) === 1, 404);

        $resolved = $media->resolveMedia($driveId);
        abort_if($resolved === null, 404);

        $mime = (string) $resolved['mime'];
        abort_unless(in_array($mime, ModuleMediaDriveService::ALLOWED_MIME_TYPES, true), 404);

        $safeName = Str::of((string) $resolved['filename'])
            ->replace(['"', "\r", "\n", '/', '\\'], '')
            ->trim()
            ->toString();
        if ($safeName === '') {
            $safeName = $driveId;
        }

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response($resolved['bytes'], 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => $disposition.'; filename="'.$safeName.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
