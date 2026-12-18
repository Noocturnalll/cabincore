<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FumigationWo extends Model
{
    use HasFactory;

    protected $table = 'fumigation_wos';

    protected $fillable = [
        'wo_log_id',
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

    public function woLog(): BelongsTo
    {
        return $this->belongsTo(WoLog::class, 'wo_log_id');
    }
}
