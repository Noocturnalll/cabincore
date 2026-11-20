<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ToolRequest extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_KORHUB_APPROVED = 'korhub_approved';

    public const STATUS_PUSAT_APPROVED = 'pusat_approved';

    public const STATUS_SHIPPED = 'shipped';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_PARTIALLY_RECEIVED = 'partially_received';

    public const STATUS_REJECTED = 'rejected';

    protected $table = 'tool_requests';

    protected $fillable = [
        'request_no',
        'airport_id',
        'division',
        'requested_by',
        'status',
        'urgency',
        'reason',
        'rejection_note',
        'rejected_by',
        'rejected_at',
        'korhub_approved_by',
        'korhub_approved_at',
        'pusat_approved_by',
        'pusat_approved_at',
        'is_direct_approval',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_direct_approval' => 'boolean',
            'rejected_at' => 'datetime',
            'korhub_approved_at' => 'datetime',
            'pusat_approved_at' => 'datetime',
        ];
    }

    public function airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function korhubApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'korhub_approved_by');
    }

    public function pusatApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pusat_approved_by');
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ToolRequestItem::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(ToolShipment::class);
    }

    public function latestShipment(): HasOne
    {
        return $this->hasOne(ToolShipment::class)->latestOfMany();
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ToolRequestLog::class)->orderByDesc('created_at');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_SUBMITTED => 'Menunggu Approval Korhub',
            self::STATUS_KORHUB_APPROVED => 'Disetujui Korhub (Menunggu Pusat)',
            self::STATUS_PUSAT_APPROVED => 'Disetujui Pusat (Siap Kirim)',
            self::STATUS_SHIPPED => 'Dalam Pengiriman',
            self::STATUS_RECEIVED => 'Sudah Diterima',
            self::STATUS_PARTIALLY_RECEIVED => 'Diterima Sebagian',
            self::STATUS_REJECTED => 'Ditolak',
            default => strtoupper($this->status),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_SUBMITTED => 'wf-badge-neutral',
            self::STATUS_KORHUB_APPROVED => 'wf-badge-info',
            self::STATUS_PUSAT_APPROVED => 'wf-badge-warning',
            self::STATUS_SHIPPED => 'wf-badge-primary',
            self::STATUS_RECEIVED => 'wf-badge-success',
            self::STATUS_PARTIALLY_RECEIVED => 'wf-badge-warning',
            self::STATUS_REJECTED => 'wf-badge-danger',
            default => 'wf-badge-neutral',
        };
    }

    public function isPendingKorhub(): bool
    {
        return $this->status === self::STATUS_SUBMITTED;
    }

    public function isPendingPusat(): bool
    {
        return in_array($this->status, [self::STATUS_SUBMITTED, self::STATUS_KORHUB_APPROVED], true);
    }

    public function isShipped(): bool
    {
        return $this->status === self::STATUS_SHIPPED;
    }

    public function isReceived(): bool
    {
        return in_array($this->status, [self::STATUS_RECEIVED, self::STATUS_PARTIALLY_RECEIVED], true);
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }
}
