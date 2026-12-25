<?php

namespace App\Support;

class ChunkUploadResolver
{
    /** @var array<int, string> */
    public const ALLOWED_EXTENSIONS = ['xlsx', 'xls', 'xlsm', 'csv'];

    /** @var array<int, string> */
    public const ROTATION_EXTENSIONS = ['xlsx', 'xls', 'xlsm', 'csv', 'pdf'];

    public const MAX_TOTAL_BYTES = 62914560;

    public static function storageRoot(): string
    {
        return storage_path('app/private/chunk-uploads');
    }

    public static function isValidToken(string $token): bool
    {
        return preg_match('/^[A-Za-z0-9\-]{16,64}$/', $token) === 1;
    }

    /**
     * Resolves an assembled chunked upload file owned by the given user.
     *
     * @param  array<int, string>|null  $allowedExtensions
     * @return array{path: string, extension: string, cleanup: bool}|null
     */
    public static function resolveForUser(string $token, int $userId, ?array $allowedExtensions = null): ?array
    {
        $cleanToken = trim($token);
        if ($userId <= 0 || ! self::isValidToken($cleanToken)) {
            return null;
        }

        $root = self::storageRoot();
        foreach ($allowedExtensions ?? self::ALLOWED_EXTENSIONS as $ext) {
            $candidate = $root.DIRECTORY_SEPARATOR."{$userId}_{$cleanToken}.{$ext}";
            if (is_file($candidate) && is_readable($candidate)) {
                return [
                    'path' => $candidate,
                    'extension' => $ext,
                    'cleanup' => true,
                ];
            }
        }

        return null;
    }

    public static function pruneStaleFiles(int $maxAgeSeconds = 7200): void
    {
        $root = self::storageRoot();
        if (! is_dir($root)) {
            return;
        }

        $cutoff = time() - $maxAgeSeconds;
        $entries = @scandir($root);
        if (! is_array($entries)) {
            return;
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $fullPath = $root.DIRECTORY_SEPARATOR.$entry;
            $mtime = @filemtime($fullPath);
            if ($mtime === false || $mtime >= $cutoff) {
                continue;
            }

            if (is_dir($fullPath)) {
                self::deleteDirectory($fullPath);
            } else {
                @unlink($fullPath);
            }
        }
    }

    public static function deleteDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $items = @scandir($dir);
        if (is_array($items)) {
            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                $target = $dir.DIRECTORY_SEPARATOR.$item;
                if (is_dir($target)) {
                    self::deleteDirectory($target);
                } else {
                    @unlink($target);
                }
            }
        }

        @rmdir($dir);
    }
}
