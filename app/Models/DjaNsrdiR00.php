<?php

namespace App\Models;

use App\Support\DocNoNormalizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DjaNsrdiR00 extends Model
{
    public const STATUS_PENDING = 'PENDING';

    public const STATUS_OK = 'OK';

    public const STATUS_NOT_OK = 'NOT OK';

    protected $table = 'dja_nsrdi_r00s';

    protected $fillable = [
        'plan_date',
        'nsrdi_number',
        'aircraft_registration',
        'aoc',
        'description',
        'category',
        'part_number',
        'part_description',
        'plan_station',
        'report_date',
        'due_date',
        'readiness_status',
        'readiness_remarks',
        'is_manual_edited',
        'is_matched_daily_report',
        'daily_report_closed_date',
        'gss_row_index',
        'spreadsheet_id',
        'reviewed_by',
        'reviewed_at',
        'raw_payload',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'plan_date' => 'date',
            'report_date' => 'date',
            'due_date' => 'date',
            'daily_report_closed_date' => 'date',
            'is_manual_edited' => 'boolean',
            'is_matched_daily_report' => 'boolean',
            'reviewed_at' => 'datetime',
            'raw_payload' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            if ($model->nsrdi_number !== null) {
                $model->nsrdi_number = DocNoNormalizer::normalize($model->nsrdi_number);
            }
        });
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('plan_date', $date);
    }

    public function scopeForAoc(Builder $query, ?string $aoc): Builder
    {
        if (! $aoc) {
            return $query;
        }

        return $query->where('aoc', strtoupper(trim($aoc)));
    }

    public function scopeForStation(Builder $query, ?string $station): Builder
    {
        if (! $station) {
            return $query;
        }

        return $query->where('plan_station', strtoupper(trim($station)));
    }
}
