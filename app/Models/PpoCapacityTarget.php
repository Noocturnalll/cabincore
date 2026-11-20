<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PpoCapacityTarget extends Model
{
    use HasFactory;

    protected $table = 'ppo_capacity_targets';

    protected $fillable = [
        'year',
        'quarter',
        'station',
        'target_capacity',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'year' => 'integer',
        'quarter' => 'integer',
        'target_capacity' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
