<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcscAircraftSummary extends Model
{
    use HasFactory;

    protected $table = 'acsc_aircraft_summaries';

    protected $fillable = [
        'ac_reg',
        'operator',
        'type',
        'aoc',
        'last_score',
        'last_grade',
        'last_date',
        'last_inspection_date',
        'last3_scores',
        'avg_score3',
        'inspection_count',
        'last_defect_count',
        'last_open_defect_count',
        'last_inspection_id',
    ];

    protected function casts(): array
    {
        return [
            'last_score' => 'decimal:2',
            'last_date' => 'date',
            'last_inspection_date' => 'date',
            'last3_scores' => 'array',
            'avg_score3' => 'decimal:2',
            'inspection_count' => 'integer',
            'last_defect_count' => 'integer',
            'last_open_defect_count' => 'integer',
        ];
    }
}
