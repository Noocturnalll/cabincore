<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiecStationCapacity extends Model
{
    use HasFactory;

    protected $table = 'aiec_station_capacities';

    protected $fillable = [
        'station',
        'dci_capacity',
        'dce_capacity',
        'gc_capacity',
        'remarks',
    ];
}
