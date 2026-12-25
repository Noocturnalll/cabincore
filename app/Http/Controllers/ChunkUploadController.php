<?php

namespace App\Http\Controllers;

use App\Services\Auth\ModulePermissionService;
use App\Support\ChunkUploadResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChunkUploadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $userId = (int) ($request->user()?->id ?? 0);
        if ($userId <= 0) {
            return response()->json(['message' => 'Sesi login tidak ditemukan.'], 401);
        }

        if (! ModulePermissionService::canUploadChunks($request->user())) {
            return response()->json(['message' => 'Anda tidak memiliki izin mengunggah file (Read-Only atau tidak berwenang).'], 403);
        }

        $validated = $request->validate([
            'upload_id' => ['required', 'string', 'regex:/^[A-Za-z0-9\-]{16,64}$/'],
            'chunk_index' => ['required', 'integer', 'min:0', 'max:200'],
            'total_chunks' => ['required', 'integer', 'min:1', 'max:200'],
            'filename' => ['required', 'string', 'max:255'],
            'chunk' => ['required', 'file', 'max:1536'],
            'scope' => ['nullable', 'string', 'in:excel,rotation'],
        ]);

        $scope = (string) ($validated['scope'] ?? 'excel');
        if ($scope === 'rotation' && ! ModulePermissionService::canManage($request->user(), 'aircraft_rotation')) {
            return response()->json(['message' => 'Anda tidak memiliki izin mengunggah file Aircraft Rotation.'], 403);
        }

        $uploadId = (string) $validated['upload_id'];
        $chunkIndex = (int) $validated['chunk_index'];
        $totalChunks = (int) $validated['total_chunks'];
        $filename = basename((string) $validated['filename']);
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        $allowedExtensions = $scope === 'rotation'
            ? ChunkUploadResolver::ROTATION_EXTENSIONS
            : ChunkUploadResolver::ALLOWED_EXTENSIONS;

        if (! in_array($ext, $allowedExtensions, true)) {
            $msg = $scope === 'rotation'
                ? 'Format file rotasi harus xlsx, xls, xlsm, csv, atau pdf.'
                : 'Format file harus xlsx, xls, xlsm, atau csv.';

            return response()->json(['message' => $msg], 422);
        }

        if ($chunkIndex >= $totalChunks) {
            return response()->json(['message' => 'Indeks potongan file tidak valid.'], 422);
        }

        $root = ChunkUploadResolver::storageRoot();
        if (! is_dir($root) && ! @mkdir($root, 0755, true) && ! is_dir($root)) {
            return response()->json(['message' => 'Direktori penyimpanan upload sementara gagal dibuat.'], 500);
        }

        if ($chunkIndex === 0) {
            ChunkUploadResolver::pruneStaleFiles();
        }

        $chunkDir = $root.DIRECTORY_SEPARATOR."{$userId}_{$uploadId}";
        if (! is_dir($chunkDir) && ! @mkdir($chunkDir, 0755, true) && ! is_dir($chunkDir)) {
            return response()->json(['message' => 'Direktori potongan file gagal dibuat.'], 500);
        }

        $uploadedChunk = $request->file('chunk');
        $partPath = $chunkDir.DIRECTORY_SEPARATOR."{$chunkIndex}.part";
        $sourcePath = $uploadedChunk?->getRealPath();

        if (! is_string($sourcePath) || $sourcePath === '' || ! @copy($sourcePath, $partPath)) {
            return response()->json(['message' => 'Gagal menyimpan potongan file ke server.'], 500);
        }

        for ($i = 0; $i < $totalChunks; $i++) {
            if (! is_file($chunkDir.DIRECTORY_SEPARATOR."{$i}.part")) {
                return response()->json([
                    'done' => false,
                    'received' => $chunkIndex + 1,
                    'total' => $totalChunks,
                ]);
            }
        }

        $assembledPath = $root.DIRECTORY_SEPARATOR."{$userId}_{$uploadId}.{$ext}";
        $out = @fopen($assembledPath, 'wb');
        if (! is_resource($out)) {
            ChunkUploadResolver::deleteDirectory($chunkDir);

            return response()->json(['message' => 'Gagal menggabungkan file unggahan di server.'], 500);
        }

        $totalBytes = 0;
        $exceeded = false;

        try {
            for ($i = 0; $i < $totalChunks; $i++) {
                $partFile = $chunkDir.DIRECTORY_SEPARATOR."{$i}.part";
                $in = @fopen($partFile, 'rb');
                if (! is_resource($in)) {
                    throw new \RuntimeException('Potongan file tidak terbaca saat penggabungan.');
                }

                try {
                    while (! feof($in)) {
                        $buffer = fread($in, 65536);
                        if ($buffer === false) {
                            break;
                        }
                        $totalBytes += strlen($buffer);
                        if ($totalBytes > ChunkUploadResolver::MAX_TOTAL_BYTES) {
                            $exceeded = true;
                            break 2;
                        }
                        fwrite($out, $buffer);
                    }
                } finally {
                    fclose($in);
                }
            }
        } finally {
            fclose($out);
            ChunkUploadResolver::deleteDirectory($chunkDir);
        }

        if ($exceeded) {
            @unlink($assembledPath);

            return response()->json(['message' => 'Ukuran file melebihi batas maksimal 60 MB.'], 422);
        }

        return response()->json([
            'done' => true,
            'token' => $uploadId,
            'filename' => $filename,
            'extension' => $ext,
            'size' => $totalBytes,
        ]);
    }
}
