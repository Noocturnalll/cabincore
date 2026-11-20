<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcscInspection extends Model
{
    use HasFactory;

    protected $table = 'acsc_inspections';

    protected $fillable = [
        'firestore_id',
        'ac_reg',
        'operator',
        'type',
        'aoc',
        'sta_sector',
        'date',
        'surveyor',
        'remarks',
        'score_total',
        'grade',
        'area_scores',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'score_total' => 'decimal:2',
            'area_scores' => 'array',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(AcscInspectionItem::class, 'inspection_id');
    }

    public function defects(): HasMany
    {
        return $this->hasMany(AcscDefect::class, 'inspection_id');
    }
}
