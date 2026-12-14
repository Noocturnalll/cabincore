<?php

namespace App\Http\Controllers;

use App\Models\Rotation;
use App\Notifications\SystemNotification;
use App\Services\Auth\RbacTierService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\ExcelHtmlRenderer;
use App\Services\Rotation\RotationLgtSyncService;
use App\Services\RotationPdfConverter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImportController extends Controller
{
    public function aircraftRotation(Request $request)
    {
        RbacTierService::authorizeWrite($request->user());

        $file = $request->file('importFile');

        if ($file && ! $file->isValid()) {
            Log::error('Upload Aircraft Rotation gagal', [
                'code' => $file->getError(),
                'message' => $file->getErrorMessage(),
            ]);

            return back()->with('error', 'Upload gagal (kode '.$file->getError().'): '.$file->getErrorMessage());
        }

        $request->validate([
            'importFile' => 'required|file|extensions:xlsx,xls,csv,pdf|mimes:xlsx,xls,csv,pdf|max:51200',
        ]);

        try {
            set_time_limit(300);

            $filename = basename((string) $file->getClientOriginalName());
            $ext = strtolower((string) $file->getClientOriginalExtension());
            Log::info('Importing Aircraft Rotation file: '.$filename);

            $path = $file->store('rotations');
            $absolutePath = Storage::path($path);
            $baseName = pathinfo($path, PATHINFO_FILENAME);

            $htmlPath = '';
            $pdfPath = null;

            if ($ext === 'pdf') {
                $handle = @fopen($absolutePath, 'rb');
                $header = $handle ? (string) fread($handle, 1024) : '';
                if ($handle) {
                    fclose($handle);
                }
                if (! str_contains($header, '%PDF-')) {
                    Storage::delete($path);

                    return back()->with('error', 'File ditolak: signature biner bukan PDF yang valid.');
                }
                $pdfPath = $path;
            } else {
                $renderer = app(ExcelHtmlRenderer::class);
                $html = $renderer->render($absolutePath);

                $htmlPath = 'rotations/'.$baseName.'.html';
                Storage::put($htmlPath, $html);

                // Convert Excel -> Landscape A3 PDF automatically (LibreOffice or Headless Browser)
                $candidatePdfRel = 'rotations/'.$baseName.'.pdf';
                $candidatePdfAbs = Storage::path($candidatePdfRel);
                $pdfRes = app(RotationPdfConverter::class)->convertExcelToPdf($absolutePath, $candidatePdfAbs);
                if ($pdfRes['ok'] && Storage::exists($candidatePdfRel)) {
                    $pdfPath = $candidatePdfRel;
                }
            }

            $rotation = Rotation::create([
                'title' => pathinfo($filename, PATHINFO_FILENAME),
                'file_path' => $path,
                'html_path' => $htmlPath,
                'pdf_path' => $pdfPath,
            ]);

            $lgtSummary = '';
            if ($ext !== 'pdf') {
                try {
                    $lgtSync = app(RotationLgtSyncService::class)->syncFromRotation($rotation, $request->user()?->id);
                    $touched = $lgtSync['created'] + $lgtSync['updated'] + $lgtSync['protected'] + ($lgtSync['pruned'] ?? 0);
                    if ($touched > 0 || $lgtSync['total_detected'] > 0) {
                        $lgtSummary = ' '.app(RotationLgtSyncService::class)->formatSyncSummary($lgtSync);
                    }
                } catch (\Throwable $e) {
                    Log::warning('Auto-sync LGT Batik Air dari rotasi gagal: '.$e->getMessage());
                }
            }

            $msg = $pdfPath
                ? 'File Rotasi berhasil diunggah, dirender identik Excel, dan dikonversi ke PDF.'
                : 'File Rotasi berhasil diunggah dan dirender identik Excel.';
            $msg .= $lgtSummary;
            app(DashboardSummarySyncService::class)->invalidateAll();
            auth()->user()->notify(new SystemNotification(['type' => 'success', 'title' => 'Sistem', 'message' => $msg]));

            return back()->with('message', $msg);
        } catch (\Throwable $e) {
            Log::error('Import Aircraft Rotation gagal: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            $msg = config('app.debug')
                ? 'Terjadi kesalahan saat memproses data: '.$e->getMessage()
                : 'Terjadi kesalahan internal saat memproses file rotasi. Silakan periksa format file atau hubungi administrator.';
            auth()->user()->notify(new SystemNotification(['type' => 'error', 'title' => 'Sistem', 'message' => $msg]));

            return back()->with('error', $msg);
        }
    }
}
