<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ToolRequestLog extends Model
{
    use HasFactory;

    protected $table = 'tool_request_logs';

    protected $fillable = [
        'tool_request_id',
        'user_id',
        'action',
        'status_from',
        'status_to',
        'note',
        'ip_address',
    ];

    public function toolRequest(): BelongsTo
    {
        return $this->belongsTo(ToolRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
