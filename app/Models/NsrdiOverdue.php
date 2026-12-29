<?php

namespace App\Models;

use App\Support\DocNoNormalizer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class NsrdiOverdue extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            if ($model->nsrdi_number !== null) {
                $model->nsrdi_number = DocNoNormalizer::normalize($model->nsrdi_number);
            }
            if ($model->mddr !== null) {
                $model->mddr = DocNoNormalizer::normalize($model->mddr);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'due_date' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * Show Open items always, and show Closed items during the month they were closed
     * plus the following month (e.g. Oct closed items stay visible through Oct & Nov,
     * and are hidden from the Overdue table starting Dec without being deleted from DB).
     */
    public function scopeVisibleInTable(Builder $query, ?Carbon $referenceDate = null): Builder
    {
        $ref = $referenceDate ? $referenceDate->copy() : now();
        $cutoff = $ref->startOfMonth()->subMonth()->startOfDay();

        return $query->where(function (Builder $q) use ($cutoff) {
            $q->whereNull('status')
                ->orWhereRaw('LOWER(status) != ?', ['closed'])
                ->orWhereNull('closed_at')
                ->orWhere('closed_at', '>=', $cutoff);
        });
    }
}
