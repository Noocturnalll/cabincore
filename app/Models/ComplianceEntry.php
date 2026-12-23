<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplianceEntry extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['work_date' => 'date:Y-m-d', 'submitted_at' => 'datetime'];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function photoCount(): int
    {
        $count = 0;
        foreach (['5r', 'att', 'brf'] as $doc) {
            if (! empty($this->{'url_'.$doc}) || ! empty($this->{'id_'.$doc})) {
                $count++;
            }
        }

        return $count;
    }

    public function isComplete(): bool
    {
        return $this->photoCount() === 3;
    }

    public function driveFileId(string $doc): ?string
    {
        $stored = trim((string) ($this->{'id_'.$doc} ?? ''));
        if ($stored !== '') {
            return $stored;
        }

        $url = trim((string) ($this->{'url_'.$doc} ?? ''));
        if ($url === '') {
            return null;
        }

        if (str_contains($url, 'drive.google.com') || str_contains($url, 'googleusercontent.com')) {
            if (preg_match('/[?&]id=([A-Za-z0-9_-]+)/', $url, $m) === 1) {
                return $m[1];
            }
            if (preg_match('~/d/([A-Za-z0-9_-]+)~', $url, $m) === 1) {
                return $m[1];
            }
        }

        return null;
    }

    public function thumbnailUrl(string $doc): ?string
    {
        $driveId = $this->driveFileId($doc);
        if ($driveId !== null) {
            return "https://drive.google.com/thumbnail?id={$driveId}&sz=w400";
        }

        $url = trim((string) ($this->{'url_'.$doc} ?? ''));

        return $url !== '' ? $url : null;
    }

    public function openUrl(string $doc): ?string
    {
        $driveId = $this->driveFileId($doc);
        if ($driveId !== null) {
            return "https://drive.google.com/file/d/{$driveId}/view";
        }

        $url = trim((string) ($this->{'url_'.$doc} ?? ''));

        return $url !== '' ? $url : null;
    }

    public function isPdf(string $doc): bool
    {
        if ($this->driveFileId($doc) !== null) {
            return false;
        }

        $url = (string) ($this->{'url_'.$doc} ?? '');
        $path = (string) (parse_url($url, PHP_URL_PATH) ?? $url);

        return str_ends_with(strtolower($path), '.pdf');
    }
}
