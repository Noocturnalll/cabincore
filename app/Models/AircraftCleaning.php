<?php

namespace App\Models;

use App\Support\DocNoNormalizer;
use Illuminate\Database\Eloquent\Model;

class AircraftCleaning extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(function (self $cleaning): void {
            if ($cleaning->ref_no !== null) {
                $cleaning->ref_no = DocNoNormalizer::normalize($cleaning->ref_no);
            }
        });
    }

    /** Cleaning work of the AIEC team: DBI (Daily Beautification Inspection) belongs to Cabin Maintenance. */
    public function scopeAiec($query)
    {
        return $query->where('type', '!=', 'DBI');
    }
}
