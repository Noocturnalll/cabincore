<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FumigationWo extends Model
{
    use HasFactory;

    protected $table = 'fumigation_wos';

    protected $fillable = [
        'wo_number',
        'aircraft_registration',
        'date',
        'station',
        'operator',
        'description',
        'status',
        'chemical_used',
        'dosage',
        'performed_by',
        'remarks',
        'source',
    ];

    protected $casts = [
        'date' => 'date',
    ];
}
