<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PptTheme extends Model
{
    protected $fillable = [
        'name',
        'description',
        'background_image_path',
        'pptx_template_path',
        'logo_path',
        'primary_color',
        'accent_color',
        'text_color',
        'is_active',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public static function active(): ?self
    {
        if (! Schema::hasTable('ppt_themes')) {
            return null;
        }

        return self::query()->where('is_active', true)->latest('id')->first();
    }

    public function backgroundAbsolutePath(): ?string
    {
        if (! $this->background_image_path) {
            return null;
        }
        $full = Storage::disk('public')->path($this->background_image_path);

        return is_file($full) ? $full : null;
    }

    public function logoAbsolutePath(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }
        $full = Storage::disk('public')->path($this->logo_path);

        return is_file($full) ? $full : null;
    }

    public function templateAbsolutePath(): ?string
    {
        if (! $this->pptx_template_path) {
            return null;
        }
        $full = Storage::disk('public')->path($this->pptx_template_path);

        return is_file($full) ? $full : null;
    }

    public function backgroundUrl(): ?string
    {
        return $this->background_image_path
            ? Storage::disk('public')->url($this->background_image_path)
            : null;
    }
}
