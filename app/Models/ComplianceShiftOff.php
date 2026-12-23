<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplianceShiftOff extends Model
{
    protected $fillable = [
        'unit',
        'station',
        'work_date',
        'shift',
        'marked_by',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date:Y-m-d',
        ];
    }
}
