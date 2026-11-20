<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcscCalendarOverride extends Model
{
    use HasFactory;

    protected $table = 'acsc_calendar_overrides';

    protected $fillable = [
        'year',
        'quarter',
        'reg',
        'date',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'quarter' => 'integer',
            'date' => 'date',
        ];
    }
}
