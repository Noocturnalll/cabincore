<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Closed capacity per day for one station x AOC x document type (NSRDI, DMI, WO). */
class AocStationCapacity extends Model
{
    protected $fillable = ['doc_type', 'station', 'aoc', 'per_day'];

    protected function casts(): array
    {
        return ['per_day' => 'integer'];
    }
}
