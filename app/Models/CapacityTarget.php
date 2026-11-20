<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CapacityTarget extends Model
{
    protected $fillable = ['aoc', 'target_nsrdi', 'target_surveillance_monthly'];
}
