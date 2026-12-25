<?php

namespace App\Http\Controllers;

use App\Models\Rotation;
use App\Notifications\SystemNotification;
use App\Services\Auth\RbacTierService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\ExcelHtmlRenderer;
use App\Services\Rotation\RotationLgtSyncService;
use App\Support\ChunkUploadResolver;
use Illuminate\Http\File;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportController extends Controller
{
    public function aircraftRotation(Request $request): JsonResponse|RedirectResponse
    {
        RbacTierService::authorizeWrite($request->user());

        $isChunked = $request->filled('chunk_token');
        $cleanupPath = null;
        $storedPath = null;

        try {
            set_time_limit(300);

            if ($isChunked) {
                $validated = $request->validate([
                    'chunk_token' => ['required', 'string', 'regex:/^[A-Za-z0-9\-]{16,64}$/'],
                    'filename' => ['nullable', 'string', 'max:255'],
                ]);

                $resolved = ChunkUploadResolver::resolveForUser(
                    (string) $validated['chunk_token'],
                    (int) $request->user()->id,
                    ChunkUploadResolver::ROTATION_EXTENSIONS
                );

                if ($resolved === null || ! is_file($resolved['path'])) {
                    return $this->errorResponse($request, 'File unggahan sementara tidak ditemukan di server. Silakan pilih file ulang.', 422);
                }

                $sourcePath = $resolved['path'];
                $cleanupPath = $resolved['cleanup'] ? $resolved['path'] : null;
                $rawName = trim((string) ($validated['filename'] ?? ''));
                $filename = basename($rawName !== '' ? $rawName : ('aircraft-rotation.'.$resolved['extension']));
            } else {
                $file = $request->file('importFile');

                if ($file && ! $file->isValid()) {
                    Log::error('Upload Aircraft Rotation gagal', [
                        'code' => $file->getError(),
                        'message' => $file->getErrorMessage(),
                    ]);

                    return $this->errorResponse($request, 'Upload gagal (kode '.$file->getError().'): '.$file->getErrorMessage(), 422);
                }

                $request->validate([
                    'importFile' => 'required|file|max:51200',
                ], [
                    'importFile.required' => 'Pilih file rotasi terlebih dahulu.',
                    'importFile.max' => 'Ukuran file melebihi batas maksimal 50 MB.',
                ]);

                $filename = basename((string) $file->getClientOriginalName());
                $sourcePath = (string) $file->getRealPath();
            }

            $formatCheck = $this->resolveAndValidateFormat($sourcePath, $filename);
            if (! $formatCheck['ok']) {
                return $this->errorResponse($request, (string) $formatCheck['error'], 422);
            }

            $ext = $formatCheck['ext'];
            if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === '') {
                $filename .= '.'.$ext;
            }

            Log::info('Importing Aircraft Rotation file: '.$filename);

            $baseName = Str::random(40);
            $storedName = $baseName.'.'.$ext;

            if ($isChunked) {
                $storedPath = Storage::putFileAs('rotations', new File($sourcePath), $storedName);
            } else {
                $storedPath = $request->file('importFile')->storeAs('rotations', $storedName);
            }

            if (! is_string($storedPath) || $storedPath === '') {
                throw new \RuntimeException('Gagal menyimpan file rotasi ke penyimpanan server.');
            }

            $absolutePath = Storage::path($storedPath);
            $htmlPath = '';
            $pdfPath = null;

            if ($ext === 'pdf') {
                $pdfPath = $storedPath;
            } else {
                $renderer = app(ExcelHtmlRenderer::class);
                $html = $renderer->render($absolutePath);

                $htmlPath = 'rotations/'.$baseName.'.html';
                Storage::put($htmlPath, $html);
            }

            $title = trim((string) pathinfo($filename, PATHINFO_FILENAME));
            if ($title === '') {
                $title = 'Aircraft Rotation';
            }

            $rotation = Rotation::create([
                'title' => $title,
                'file_path' => $storedPath,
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

            $msg = $ext === 'pdf'
                ? 'File PDF Rotasi berhasil diunggah.'
                : 'File Rotasi berhasil diunggah dan dirender identik Excel. Versi PDF Landscape A3 dibuat otomatis saat dibuka/diunduh.';
            $msg .= $lgtSummary;
            app(DashboardSummarySyncService::class)->invalidateAll();
            $request->user()?->notify(new SystemNotification(['type' => 'success', 'title' => 'Sistem', 'message' => $msg]));

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'rotation_id' => $rotation->id,
                    'title' => $rotation->title,
                    'has_html' => $htmlPath !== '',
                    'message' => $msg,
                ]);
            }

            return back()->with('message', $msg);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            if (is_string($storedPath) && $storedPath !== '') {
                Storage::delete($storedPath);
            }

            Log::error('Import Aircraft Rotation gagal: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            $msg = config('app.debug')
                ? 'Terjadi kesalahan saat memproses data: '.$e->getMessage()
                : 'Terjadi kesalahan internal saat memproses file rotasi. Silakan periksa format file atau hubungi administrator.';
            $request->user()?->notify(new SystemNotification(['type' => 'error', 'title' => 'Sistem', 'message' => $msg]));

            return $this->errorResponse($request, $msg, 500);
        } finally {
            if (is_string($cleanupPath) && $cleanupPath !== '' && is_file($cleanupPath)) {
                @unlink($cleanupPath);
            }
        }
    }

    /**
     * Validate format using extension + magic bytes + PhpSpreadsheet identification
     * rather than brittle OS MIME detection (which often fails on mobile WhatsApp/WPS/Drive files).
     *
     * @return array{ok: bool, ext: string, error: ?string}
     */
    private function resolveAndValidateFormat(string $absolutePath, string $originalName): array
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            return ['ok' => false, 'ext' => '', 'error' => 'File tidak dapat dibaca di server.'];
        }

        $fileSize = @filesize($absolutePath);
        if ($fileSize === false || $fileSize <= 0) {
            return ['ok' => false, 'ext' => '', 'error' => 'File yang diunggah kosong (0 byte).'];
        }

        $handle = @fopen($absolutePath, 'rb');
        $header = $handle ? (string) fread($handle, 1024) : '';
        if ($handle) {
            fclose($handle);
        }

        $ext = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
        $isPdfMagic = str_contains($header, '%PDF-');
        $isZipMagic = str_starts_with($header, "PK\x03\x04") || str_starts_with($header, "PK\x05\x06");
        $isOleMagic = str_starts_with($header, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1");

        if ($ext === '') {
            if ($isPdfMagic) {
                $ext = 'pdf';
            } elseif ($isZipMagic) {
                $ext = 'xlsx';
            } elseif ($isOleMagic) {
                $ext = 'xls';
            }
        }

        if (! in_array($ext, ChunkUploadResolver::ROTATION_EXTENSIONS, true)) {
            return ['ok' => false, 'ext' => $ext, 'error' => 'Format file harus xlsx, xls, xlsm, csv, atau pdf.'];
        }

        if ($ext === 'pdf') {
            if (! $isPdfMagic) {
                return ['ok' => false, 'ext' => $ext, 'error' => 'File ditolak: signature biner bukan PDF yang valid.'];
            }

            return ['ok' => true, 'ext' => 'pdf', 'error' => null];
        }

        if ($ext === 'xlsx' || $ext === 'xlsm') {
            if (! $isZipMagic) {
                return ['ok' => false, 'ext' => $ext, 'error' => 'File Excel (.'.$ext.') rusak atau bukan format OpenXML yang valid.'];
            }

            try {
                IOFactory::identify($absolutePath);
            } catch (\Throwable) {
                return ['ok' => false, 'ext' => $ext, 'error' => 'File Excel tidak dapat dikenali. Pastikan file tidak terkunci password atau rusak.'];
            }

            return ['ok' => true, 'ext' => $ext, 'error' => null];
        }

        if ($ext === 'xls') {
            try {
                IOFactory::identify($absolutePath);
            } catch (\Throwable) {
                return ['ok' => false, 'ext' => $ext, 'error' => 'File Excel (.xls) tidak dapat dikenali. Pastikan file tidak terkunci password atau rusak.'];
            }

            return ['ok' => true, 'ext' => 'xls', 'error' => null];
        }

        // CSV
        if (str_contains($header, "\x00")) {
            return ['ok' => false, 'ext' => $ext, 'error' => 'File CSV tidak valid (mengandung data biner).'];
        }

        return ['ok' => true, 'ext' => 'csv', 'error' => null];
    }

    private function errorResponse(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'message' => $message,
            ], $status);
        }

        return back()->with('error', $message);
    }
}
