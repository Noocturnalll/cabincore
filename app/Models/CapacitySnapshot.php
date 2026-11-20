<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CapacitySnapshot extends Model
{
    use HasFactory;

    protected $table = 'capacity_snapshots';

    protected $fillable = [
        'date',
        'station',
        'aoc',
        'target_capacity',
        'actual_closed',
        'actual_open',
        'achievement_percentage',
        'indicator_status',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'target_capacity' => 'integer',
        'actual_closed' => 'integer',
        'actual_open' => 'integer',
        'achievement_percentage' => 'float',
    ];
}
