<?php

namespace App\Http\Controllers;

use App\Models\ManualDocument;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManualPdfController extends Controller
{
    /**
     * Stream an authenticated AMM / IPC / CMM PDF inline for browser preview (#page=N).
     */
    public function view(ManualDocument $manualDocument): StreamedResponse
    {
        abort_unless($manualDocument->fileExists(), 404, 'File PDF manual tidak ditemukan.');

        return Storage::disk('local')->response($manualDocument->file_path, $manualDocument->downloadFilename(), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$manualDocument->downloadFilename().'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Download an authenticated AMM / IPC / CMM PDF safely from private storage.
     */
    public function download(ManualDocument $manualDocument): StreamedResponse
    {
        abort_unless($manualDocument->fileExists(), 404, 'File PDF manual tidak ditemukan.');

        return Storage::disk('local')->download($manualDocument->file_path, $manualDocument->downloadFilename(), [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
