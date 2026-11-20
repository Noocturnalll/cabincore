<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ToolShipment extends Model
{
    use HasFactory;

    public const RECEIPT_PENDING = 'PENDING';

    public const RECEIPT_RECEIVED = 'RECEIVED';

    public const RECEIPT_PARTIAL = 'PARTIAL';

    protected $table = 'tool_shipments';

    protected $fillable = [
        'tool_request_id',
        'to_number',
        'reg',
        'flight_number',
        'description',
        'notes',
        'shipped_by',
        'shipped_at',
        'received_by',
        'received_at',
        'receipt_status',
        'receipt_condition',
        'receipt_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'shipped_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    public function toolRequest(): BelongsTo
    {
        return $this->belongsTo(ToolRequest::class);
    }

    public function shipper(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shipped_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function isPendingReceipt(): bool
    {
        return $this->receipt_status === self::RECEIPT_PENDING;
    }

    public function isConfirmed(): bool
    {
        return in_array($this->receipt_status, [self::RECEIPT_RECEIVED, self::RECEIPT_PARTIAL], true);
    }
}
