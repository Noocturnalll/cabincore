<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransitCheck extends Model
{
    use HasFactory;

    protected $table = 'transit_checks';

    protected $fillable = [
        'category',
        'flight',
        'reg',
        'route',
        'station',
        'time',
        'items_checked',
        'defects',
        'manpower',
        'technician',
        'status',
    ];
}
