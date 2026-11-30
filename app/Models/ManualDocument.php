<?php

namespace App\Models;

use App\Services\Master\MasterSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ManualDocument extends Model
{
    /** @var array<string, string> */
    public const DOC_TYPES = [
        'AMM' => 'AMM (Aircraft Maintenance Manual)',
        'IPC' => 'IPC (Illustrated Parts Catalog)',
        'CMM' => 'CMM (Component Maintenance Manual)',
        'SB' => 'SB / SL (Service Bulletin / Letter)',
        'OTHER' => 'Technical Reference Lainnya',
    ];

    /** @var array<int, string> */
    public const AIRCRAFT_TYPES = [
        'General',
        'B737-800 / 900ER',
        'B737 MAX',
        'A320 / A321',
        'A330-300 / 900neo',
        'ATR 72-500 / 600',
    ];

    /** Max upload size in KB (50 MB — AMM/IPC/CMM PDFs can be large). */
    public const MAX_KB = 51200;

    /** @return array<string, string> */
    public static function docTypes(): array
    {
        return app(MasterSettings::class)->options('manual_doc_type', self::DOC_TYPES);
    }

    /** @return array<int, string> */
    public static function aircraftTypes(): array
    {
        return app(MasterSettings::class)->labels('aircraft_type', self::AIRCRAFT_TYPES);
    }

    protected $fillable = [
        'doc_type',
        'title',
        'aircraft_type',
        'ata_chapter',
        'document_no',
        'revision_no',
        'file_path',
        'original_filename',
        'file_size',
        'page_count',
        'indexed_pages',
        'status',
        'index_notes',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'page_count' => 'integer',
            'indexed_pages' => 'integer',
        ];
    }

    public function pages(): HasMany
    {
        return $this->hasMany(ManualDocumentPage::class)->orderBy('page_number');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function fileExists(): bool
    {
        $path = (string) $this->file_path;

        return str_starts_with($path, 'manuals/')
            && ! str_contains($path, '..')
            && Storage::disk('local')->exists($path);
    }

    public function formattedSize(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes >= 1024 * 1024) {
            return round($bytes / (1024 * 1024), 2).' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }

    public function downloadFilename(): string
    {
        $parts = array_filter([
            $this->doc_type,
            $this->ata_chapter ? 'ATA-'.$this->ata_chapter : null,
            Str::slug($this->title),
        ]);

        return (implode('-', $parts) ?: 'manual-document').'.pdf';
    }
}
