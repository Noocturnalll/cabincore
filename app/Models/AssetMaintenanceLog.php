<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetMaintenanceLog extends Model
{
    use HasFactory;

    protected $table = 'asset_maintenance_logs';

    protected $fillable = [
        'asset_id',
        'reported_by_id',
        'ticket_no',
        'reporter_name',
        'maintenance_type',
        'condition_before',
        'condition_after',
        'issue_description',
        'action_taken',
        'technician_vendor',
        'cost',
        'started_at',
        'completed_at',
        'status',
        'notes',
    ];

    protected $casts = [
        'started_at' => 'date',
        'completed_at' => 'date',
        'cost' => 'decimal:2',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_id');
    }

    public function isCompleted(): bool
    {
        return strtoupper($this->status) === 'COMPLETED';
    }
}
