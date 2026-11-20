<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpecialistProject extends Model
{
    use HasFactory;

    // Categories
    public const CAT_INCOMING = 'INCOMING_REPAIR';

    public const CAT_REPAIR = 'WORKSHOP_REPAIR';

    public const CAT_ROBBING = 'ROBBING';

    public const CAT_READY = 'READY_STOCK';

    // Statuses
    public const STATUS_QUEUED = 'Queued';

    public const STATUS_IN_PROGRESS = 'In Progress';

    public const STATUS_AWAITING_PARTS = 'Awaiting Parts';

    public const STATUS_QC_INSPECTION = 'QC Inspection';

    public const STATUS_COMPLETED = 'Completed';

    public const STATUS_INSTALLED = 'Installed';

    // Conditions
    public const COND_UNSERVICEABLE = 'UNSERVICEABLE';

    public const COND_IN_REPAIR = 'IN_REPAIR';

    public const COND_SERVICEABLE = 'SERVICEABLE';

    public const COND_INSTALLED = 'INSTALLED';

    // Priorities
    public const PRIORITY_NORMAL = 'NORMAL';

    public const PRIORITY_URGENT = 'URGENT';

    public const PRIORITY_AOG = 'AOG';

    protected $table = 'specialist_projects';

    protected $fillable = [
        'code',
        'wo_number',
        'title',
        'part_name',
        'part_number',
        'serial_number',
        'quantity',
        'reg',
        'donor_reg',
        'recipient_reg',
        'type',
        'category',
        'station',
        'rack_location',
        'asset_id',
        'start_date',
        'target_date',
        'completed_at',
        'progress',
        'lead',
        'created_by',
        'status',
        'condition',
        'priority',
        'description',
        'damage_description',
        'repair_action',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'target_date' => 'date',
            'completed_at' => 'datetime',
            'progress' => 'integer',
            'quantity' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function donorAircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class, 'donor_reg', 'registration');
    }

    public function recipientAircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class, 'recipient_reg', 'registration');
    }

    public function categoryLabel(): string
    {
        return match ($this->category) {
            self::CAT_INCOMING => 'Barang Masuk (Antrean)',
            self::CAT_REPAIR => 'Sedang di-Repair',
            self::CAT_ROBBING => 'Project Robbing (Kanibal)',
            self::CAT_READY => 'Hasil Produksi (Ready)',
            default => $this->category,
        };
    }

    public function priorityBadge(): array
    {
        return match ($this->priority) {
            self::PRIORITY_AOG => [
                'label' => 'AOG (High Priority)',
                'style' => 'background: rgba(239, 68, 68, 0.2); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); font-weight: 800;',
            ],
            self::PRIORITY_URGENT => [
                'label' => 'Urgent',
                'style' => 'background: rgba(251, 191, 36, 0.15); color: #fbbf24; border: 1px solid rgba(251, 191, 36, 0.3); font-weight: 700;',
            ],
            default => [
                'label' => 'Normal',
                'style' => 'background: rgba(58, 78, 251, 0.12); color: var(--cbm-blue, #33A4FA); border: 1px solid rgba(58, 78, 251, 0.25);',
            ],
        };
    }

    public function conditionBadge(): array
    {
        return match ($this->condition) {
            self::COND_SERVICEABLE => [
                'label' => 'Serviceable (Siap Pakai)',
                'style' => 'background: rgba(16, 185, 129, 0.18); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.35); font-weight: 700;',
            ],
            self::COND_IN_REPAIR => [
                'label' => 'Sedang Perbaikan',
                'style' => 'background: rgba(147, 51, 234, 0.15); color: #c084fc; border: 1px solid rgba(147, 51, 234, 0.3); font-weight: 700;',
            ],
            self::COND_INSTALLED => [
                'label' => 'Terpasang di Pesawat',
                'style' => 'background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3);',
            ],
            default => [
                'label' => 'Unserviceable (Rusak)',
                'style' => 'background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); font-weight: 600;',
            ],
        };
    }
}
