<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaintingCapacityConfig extends Model
{
    public const MODE_PER_AOC = 'per_aoc';

    public const MODE_SHARED_STATION = 'shared_station';

    protected $fillable = [
        'station_code',
        'aoc_code',
        'qty',
        'qty_mode',
        'sort_order',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
