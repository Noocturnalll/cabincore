<?php

namespace App\Services\Acsc;

use App\Models\AcscDefect;
use App\Services\Cloud\GoogleDriveStorageService;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class AcscDefectPhotoService
{
    private const DISK = 'local';

    private const FULL_MAX_EDGE = 1600;

    private const FULL_QUALITY = 80;

    private const PRINT_MAX_EDGE = 900;

    private const PRINT_QUALITY = 72;

    public function __construct(protected GoogleDriveStorageService $drive) {}

    /**
     * Shrink an uploaded image and keep a full copy (until it reaches Drive) and a print copy.
     *
     * @return array{id: string, drive_id: null, size: int}
     */
    public function store(UploadedFile $file): array
    {
        $image = $this->readImage((string) $file->get());
        $id = (string) Str::uuid();

        $full = $this->encode($image, self::FULL_MAX_EDGE, self::FULL_QUALITY);
        Storage::disk(self::DISK)->put($this->fullPath($id), $full);
        Storage::disk(self::DISK)->put($this->printPath($id), $this->encode($image, self::PRINT_MAX_EDGE, self::PRINT_QUALITY));

        return ['id' => $id, 'drive_id' => null, 'size' => strlen($full)];
    }

    public function printPath(string $id): string
    {
        return "acsc-photos/{$id}/print.jpg";
    }

    public function fullPath(string $id): string
    {
        return "acsc-photos/{$id}/full.jpg";
    }

    public function isValidPhotoKey(string $id): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{8,128}$/', $id) === 1;
    }

    public function hasPrintCopy(string $id): bool
    {
        return $this->isValidPhotoKey($id) && Storage::disk(self::DISK)->exists($this->printPath($id));
    }

    /**
     * Resolve printable JPEG bytes for a photo, fetching and caching from Google Drive when
     * the local print copy is missing.
     */
    public function resolvePrintBytes(string $photoId, ?string $driveId = null): ?string
    {
        if (! $this->isValidPhotoKey($photoId)) {
            return null;
        }

        $disk = Storage::disk(self::DISK);
        if ($disk->exists($this->printPath($photoId))) {
            return (string) $disk->get($this->printPath($photoId));
        }

        $targetDriveId = ($driveId !== null && $this->isValidPhotoKey($driveId))
            ? $driveId
            : (! Str::isUuid($photoId) ? $photoId : null);

        if ($targetDriveId === null) {
            return null;
        }

        $raw = null;
        if ($this->drive->isConfigured()) {
            $raw = $this->drive->download($targetDriveId);
        }

        if ($raw === null || $raw === '') {
            $fallbackUrls = [
                'https://drive.google.com/thumbnail?id='.rawurlencode($targetDriveId).'&sz=w1600',
                'https://lh3.googleusercontent.com/d/'.rawurlencode($targetDriveId).'=w1600',
            ];

            foreach ($fallbackUrls as $url) {
                try {
                    $response = Http::timeout(12)->withOptions(['allow_redirects' => true])->get($url);
                    $contentType = strtolower((string) $response->header('Content-Type'));
                    if ($response->successful() && str_starts_with($contentType, 'image/') && $response->body() !== '') {
                        $raw = $response->body();
                        break;
                    }
                } catch (Throwable) {
                    continue;
                }
            }
        }

        if ($raw === null || $raw === '') {
            return null;
        }

        $printBytes = null;
        try {
            $image = $this->readImage($raw);
            $printBytes = $this->encode($image, self::PRINT_MAX_EDGE, self::PRINT_QUALITY);
        } catch (Throwable) {
            if (str_starts_with($raw, "\xFF\xD8\xFF")) {
                $printBytes = $raw;
            } elseif (str_starts_with($raw, "\x89PNG\r\n\x1A\n") || (str_starts_with($raw, 'RIFF') && substr($raw, 8, 4) === 'WEBP')) {
                return null;
            } else {
                return null;
            }
        }

        if ($printBytes === '') {
            return null;
        }

        $disk->put($this->printPath($photoId), $printBytes);

        return $printBytes;
    }

    /**
     * Keep only photos that really exist. Drive ids come from the database, never from the form.
     *
     * @param  array<int, mixed>  $photos
     * @param  array<string, string|null>  $knownDriveIds
     * @return array<int, array{id: string, drive_id: string|null, size: int}>
     */
    public function sanitize(array $photos, array $knownDriveIds = []): array
    {
        $clean = [];
        foreach ($photos as $photo) {
            $id = (string) ($photo['id'] ?? '');
            if ($this->hasPrintCopy($id)) {
                $clean[] = ['id' => $id, 'drive_id' => $knownDriveIds[$id] ?? null, 'size' => (int) ($photo['size'] ?? 0)];

                continue;
            }

            $knownDriveId = isset($knownDriveIds[$id]) ? (string) $knownDriveIds[$id] : '';
            if ($id !== '' && $knownDriveId !== '' && preg_match('/^[A-Za-z0-9_-]{10,}$/', $knownDriveId)) {
                $clean[] = ['id' => $id, 'drive_id' => $knownDriveId, 'size' => (int) ($photo['size'] ?? 0)];
            }
        }

        return array_slice($clean, 0, (int) config('acsc.max_photos_per_defect', 3));
    }

    /**
     * @param  array<int, array{id: string, drive_id?: string|null}>  $photos
     */
    public function deletePhotos(array $photos): void
    {
        foreach ($photos as $photo) {
            $id = (string) ($photo['id'] ?? '');
            if (! Str::isUuid($id)) {
                continue;
            }

            Storage::disk(self::DISK)->deleteDirectory("acsc-photos/{$id}");

            if (! empty($photo['drive_id']) && $this->drive->isConfigured()) {
                try {
                    $this->drive->delete($photo['drive_id']);
                } catch (Throwable $e) {
                    Log::warning("Gagal menghapus foto {$id} dari Google Drive: ".$e->getMessage());
                }
            }
        }
    }

    /**
     * Upload photos that are not on Drive yet, then drop their local full copy.
     *
     * @return array{uploaded: int, failed: int}
     */
    public function syncToDrive(): array
    {
        $result = ['uploaded' => 0, 'failed' => 0];

        AcscDefect::query()
            ->with('inspection')
            ->whereNotNull('photos')
            ->where('photos', '!=', '[]')
            ->chunkById(200, function ($defects) use (&$result) {
                foreach ($defects as $defect) {
                    $this->syncDefect($defect, $result);
                }
            });

        return $result;
    }

    /**
     * @param  array{uploaded: int, failed: int}  $result
     */
    private function syncDefect(AcscDefect $defect, array &$result): void
    {
        $photos = $defect->photos ?? [];

        foreach ($photos as $index => $photo) {
            $id = (string) ($photo['id'] ?? '');
            if (! empty($photo['drive_id']) || ! $this->hasPrintCopy($id)) {
                continue;
            }

            try {
                $disk = Storage::disk(self::DISK);
                $contents = $disk->get($disk->exists($this->fullPath($id)) ? $this->fullPath($id) : $this->printPath($id));
                $inspection = $defect->inspection;
                $docPart = preg_replace('/[^A-Za-z0-9]/', '', (string) $defect->no_doc) ?: 'TANPA-NO';
                $filename = sprintf('%s_%s_%s_%s.jpg', $inspection->ac_reg, $inspection->date->format('Ymd'), $docPart, substr($id, 0, 8));

                $photos[$index]['drive_id'] = $this->drive->upload($contents, $filename, $inspection->ac_reg);

                $defect->photos = $photos;
                $defect->timestamps = false;
                $defect->save();
                $disk->delete($this->fullPath($id));
                $result['uploaded']++;
            } catch (Throwable $e) {
                $result['failed']++;
                Log::error("Gagal mengirim foto {$id} ke Google Drive: ".$e->getMessage());
            }
        }
    }

    private function readImage(string $bytes): GdImage
    {
        $image = @imagecreatefromstring($bytes);
        if ($image === false) {
            throw new InvalidArgumentException('File bukan gambar yang bisa dibaca.');
        }

        return $this->applyExifOrientation($image, $bytes);
    }

    /**
     * Phone cameras store rotation in EXIF, which is lost once the image is re-encoded.
     */
    private function applyExifOrientation(GdImage $image, string $bytes): GdImage
    {
        if (! str_starts_with($bytes, "\xFF\xD8") || ! function_exists('exif_read_data')) {
            return $image;
        }

        $stream = fopen('php://memory', 'r+b');
        fwrite($stream, $bytes);
        rewind($stream);
        $exif = @exif_read_data($stream);
        fclose($stream);

        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : imagerotate($image, $angle, 0);
    }

    private function encode(GdImage $image, int $maxEdge, int $quality): string
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxEdge / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagejpeg($canvas, null, $quality);

        return (string) ob_get_clean();
    }
}
