<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FumigationWo extends Model
{
    use HasFactory;

    protected $table = 'fumigation_wos';

    protected $fillable = [
        'wo_log_id',
        'wo_number',
        'aircraft_registration',
        'date',
        'station',
        'operator',
        'description',
        'status',
        'chemical_used',
        'dosage',
        'performed_by',
        'remarks',
        'source',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            if ($model->wo_number !== null && trim((string) $model->wo_number) !== '') {
                $model->wo_number = self::normalizeWoNumber($model->wo_number) ?? $model->wo_number;
            }
        });
    }

    /**
     * Normalize WO numbers so Excel-exported numeric decimals (e.g. "2355478.0") lose their ".0" tail.
     */
    public static function normalizeWoNumber(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_float($value) && floor($value) === $value) {
            $value = (int) $value;
        }

        $text = strtoupper(trim((string) $value));
        $text = ltrim($text, "'");

        if (preg_match('/^\d+\.0+$/', $text) === 1) {
            $text = (string) preg_replace('/\.0+$/', '', $text);
        }

        return $text === '' ? null : $text;
    }

    public function getWoNumberAttribute(?string $value): ?string
    {
        return self::normalizeWoNumber($value) ?? $value;
    }

    public function woLog(): BelongsTo
    {
        return $this->belongsTo(WoLog::class, 'wo_log_id');
    }
}
