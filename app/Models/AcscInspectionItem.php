<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcscInspectionItem extends Model
{
    use HasFactory;

    protected $table = 'acsc_inspection_items';

    protected $fillable = [
        'inspection_id',
        'area',
        'group_label',
        'item',
        'func',
        'appearance',
    ];

    protected function casts(): array
    {
        return [
            'func' => 'integer',
            'appearance' => 'integer',
        ];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(AcscInspection::class, 'inspection_id');
    }
}
