<?php

namespace App\Models;

use App\Support\DocNoNormalizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcscDefect extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'Open';

    public const STATUS_CLOSED = 'Closed';

    protected $table = 'acsc_defects';

    protected $fillable = [
        'inspection_id',
        'area',
        'doc_type',
        'no_doc',
        'status',
        'closed_at',
        'description',
        'photos',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            if ($model->no_doc !== null) {
                $model->no_doc = DocNoNormalizer::normalizeOrEmpty($model->no_doc);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'closed_at' => 'datetime',
        ];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(AcscInspection::class, 'inspection_id');
    }
}
