<?php

namespace App\Http\Controllers;

use App\Models\Rotation;
use App\Notifications\SystemNotification;
use App\Services\ExcelHtmlRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImportController extends Controller
{
    public function aircraftRotation(Request $request)
    {
        $file = $request->file('importFile');

        if ($file && ! $file->isValid()) {
            Log::error('Upload Aircraft Rotation gagal', [
                'code' => $file->getError(),
                'message' => $file->getErrorMessage(),
            ]);

            return back()->with('error', 'Upload gagal (kode '.$file->getError().'): '.$file->getErrorMessage());
        }

        $request->validate([
            'importFile' => 'required|mimes:xlsx,xls,csv|max:50240',
        ]);

        try {
            // Proses file Excel ke HTML memakan waktu lama untuk file besar (misal 12 sheet)
            set_time_limit(300);

            Log::info('Importing Aircraft Rotation file: '.$file->getClientOriginalName());

            $filename = $file->getClientOriginalName();
            $path = $file->store('rotations');

            $renderer = app(ExcelHtmlRenderer::class);
            $html = $renderer->render(Storage::path($path));

            $htmlPath = 'rotations/'.pathinfo($path, PATHINFO_FILENAME).'.html';
            Storage::put($htmlPath, $html);

            Rotation::create([
                'title' => pathinfo($filename, PATHINFO_FILENAME),
                'file_path' => $path,
                'html_path' => $htmlPath,
            ]);

            $msg = 'File Rotasi berhasil diunggah dan dirender.';
            auth()->user()->notify(new SystemNotification(['type' => 'success', 'title' => 'Sistem', 'message' => $msg]));

            return back()->with('message', $msg);
        } catch (\Throwable $e) {
            Log::error('Import Aircraft Rotation gagal: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            $msg = 'Terjadi kesalahan saat memproses data: '.$e->getMessage();
            auth()->user()->notify(new SystemNotification(['type' => 'error', 'title' => 'Sistem', 'message' => $msg]));

            return back()->with('error', $msg);
        }
    }
}
