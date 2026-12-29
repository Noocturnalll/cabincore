<?php

namespace App\Services\Cloud;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ModuleMediaDriveService
{
    private const DRIVE_PREFIX = 'gdrive:';

    private const CACHE_DIR = 'drive-media-cache';

    private const MAX_IMAGE_EDGE = 1600;

    private const JPEG_QUALITY = 82;

    /** @var array<int, string> */
    public const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
        'application/pdf',
    ];

    public function __construct(protected GoogleDriveStorageService $drive) {}

    public function isDrivePath(?string $path): bool
    {
        return str_starts_with(trim((string) $path), self::DRIVE_PREFIX);
    }

    public function extractDriveId(?string $path): ?string
    {
        $trimmed = trim((string) $path);
        if (! str_starts_with($trimmed, self::DRIVE_PREFIX)) {
            return null;
        }

        $id = substr($trimmed, strlen(self::DRIVE_PREFIX));

        return preg_match('/^[A-Za-z0-9_-]{8,128}$/', $id) === 1 ? $id : null;
    }

    public static function url(?string $storedPath): ?string
    {
        $path = trim((string) $storedPath);
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, self::DRIVE_PREFIX)) {
            $id = substr($path, strlen(self::DRIVE_PREFIX));
            if (preg_match('/^[A-Za-z0-9_-]{8,128}$/', $id) === 1) {
                return route('media.drive', ['driveId' => $id]);
            }

            return null;
        }

        return Storage::disk('public')->url($path);
    }

    public function store(UploadedFile $file, string $driveSubFolder, string $localFallbackDir, bool $optimizeImage = true): string
    {
        if (! $this->drive->isConfigured()) {
            return (string) $file->store($localFallbackDir, 'public');
        }

        try {
            $raw = (string) $file->get();
            $originalMime = strtolower((string) ($file->getMimeType() ?: 'application/octet-stream'));
            $originalExt = strtolower((string) ($file->getClientOriginalExtension() ?: 'bin'));

            $bytes = $raw;
            $mime = $originalMime;
            $ext = $originalExt;

            if ($optimizeImage && in_array($originalMime, ['image/jpeg', 'image/png', 'image/webp'], true) && function_exists('imagecreatefromstring')) {
                $optimized = $this->optimizeToJpeg($raw);
                if ($optimized !== null) {
                    $bytes = $optimized;
                    $mime = 'image/jpeg';
                    $ext = 'jpg';
                }
            }

            $filename = (string) Str::uuid().'.'.$ext;
            $driveId = $this->drive->upload($bytes, $filename, $driveSubFolder, null, $mime);

            if (preg_match('/^[A-Za-z0-9_-]{8,128}$/', $driveId) === 1) {
                $localDisk = Storage::disk('local');
                $localDisk->put(self::CACHE_DIR.'/'.$driveId, $bytes);
                $localDisk->put(
                    self::CACHE_DIR.'/'.$driveId.'.json',
                    (string) json_encode([
                        'mime' => $mime,
                        'ext' => $ext,
                        'name' => $file->getClientOriginalName() ?: $filename,
                    ])
                );

                return self::DRIVE_PREFIX.$driveId;
            }
        } catch (Throwable $e) {
            Log::warning('Upload Google Drive gagal, menggunakan penyimpanan lokal cadangan.', [
                'folder' => $driveSubFolder,
                'error' => $e->getMessage(),
            ]);
        }

        return (string) $file->store($localFallbackDir, 'public');
    }

    /**
     * @return array{bytes: string, mime: string, filename: string}|null
     */
    public function resolveMedia(string $driveId): ?array
    {
        if (preg_match('/^[A-Za-z0-9_-]{8,128}$/', $driveId) !== 1) {
            return null;
        }

        $localDisk = Storage::disk('local');
        $cachePath = self::CACHE_DIR.'/'.$driveId;
        $metaPath = self::CACHE_DIR.'/'.$driveId.'.json';

        if ($localDisk->exists($cachePath)) {
            $bytes = (string) $localDisk->get($cachePath);
            $meta = $localDisk->exists($metaPath)
                ? (json_decode((string) $localDisk->get($metaPath), true) ?: [])
                : [];
            $mime = $this->detectAllowedMime($bytes, $meta['mime'] ?? null);
            if ($mime === null) {
                return null;
            }

            return [
                'bytes' => $bytes,
                'mime' => $mime,
                'filename' => (string) ($meta['name'] ?? ($driveId.'.'.$this->extForMime($mime))),
            ];
        }

        if (! $this->drive->isConfigured()) {
            return null;
        }

        $bytes = $this->drive->download($driveId);
        if ($bytes === null || $bytes === '') {
            return null;
        }

        $mime = $this->detectAllowedMime($bytes, null);
        if ($mime === null) {
            return null;
        }

        $ext = $this->extForMime($mime);
        $filename = $driveId.'.'.$ext;

        $localDisk->put($cachePath, $bytes);
        $localDisk->put($metaPath, (string) json_encode([
            'mime' => $mime,
            'ext' => $ext,
            'name' => $filename,
        ]));

        return [
            'bytes' => $bytes,
            'mime' => $mime,
            'filename' => $filename,
        ];
    }

    public function delete(?string $storedPath): void
    {
        $path = trim((string) $storedPath);
        if ($path === '') {
            return;
        }

        if ($this->isDrivePath($path)) {
            $driveId = $this->extractDriveId($path);
            if ($driveId === null) {
                return;
            }

            if ($this->drive->isConfigured()) {
                try {
                    $this->drive->delete($driveId);
                } catch (Throwable $e) {
                    Log::warning('Hapus file Google Drive gagal.', [
                        'drive_id' => $driveId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $localDisk = Storage::disk('local');
            $localDisk->delete(self::CACHE_DIR.'/'.$driveId);
            $localDisk->delete(self::CACHE_DIR.'/'.$driveId.'.json');

            return;
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function optimizeToJpeg(string $raw): ?string
    {
        $source = @imagecreatefromstring($raw);
        if (! $source instanceof GdImage) {
            return null;
        }

        try {
            $width = imagesx($source);
            $height = imagesy($source);
            if ($width <= 0 || $height <= 0) {
                return null;
            }

            $scale = min(1.0, self::MAX_IMAGE_EDGE / max($width, $height));
            $targetW = max(1, (int) round($width * $scale));
            $targetH = max(1, (int) round($height * $scale));

            $canvas = imagecreatetruecolor($targetW, $targetH);
            if (! $canvas instanceof GdImage) {
                return null;
            }

            try {
                $white = imagecolorallocate($canvas, 255, 255, 255);
                if ($white !== false) {
                    imagefilledrectangle($canvas, 0, 0, $targetW, $targetH, $white);
                }
                imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetW, $targetH, $width, $height);

                ob_start();
                imagejpeg($canvas, null, self::JPEG_QUALITY);
                $output = (string) ob_get_clean();

                return $output !== '' ? $output : null;
            } finally {
                imagedestroy($canvas);
            }
        } finally {
            imagedestroy($source);
        }
    }

    private function detectAllowedMime(string $bytes, ?string $hint): ?string
    {
        if (is_string($hint) && in_array(strtolower($hint), self::ALLOWED_MIME_TYPES, true)) {
            return strtolower($hint);
        }

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detected = strtolower((string) finfo_buffer($finfo, $bytes));
                finfo_close($finfo);
                if (in_array($detected, self::ALLOWED_MIME_TYPES, true)) {
                    return $detected;
                }
            }
        }

        return null;
    }

    private function extForMime(string $mime): string
    {
        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'application/pdf' => 'pdf',
            default => 'bin',
        };
    }
}
