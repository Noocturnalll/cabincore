<?php

namespace App\Models;

use App\Services\Master\MasterSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RosterScheduleRequest extends Model
{
    use SoftDeletes;

    public const MODULE_TRAINING = 'training';

    public const MODULE_SPD = 'spd';

    public const MODULE_ASSESSMENT = 'assessment';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    /** @var array<string, string> */
    public const MODULE_TARGET_CODES = [
        self::MODULE_TRAINING => 'TR',
        self::MODULE_SPD => 'SPD',
        self::MODULE_ASSESSMENT => 'ASM',
    ];

    /** @var array<string, string> */
    public const MODULE_LABELS = [
        self::MODULE_TRAINING => 'Training',
        self::MODULE_SPD => 'Official Travel (SPD)',
        self::MODULE_ASSESSMENT => 'Assessment',
    ];

    /** @var array<int, string> */
    public const SPD_TRANSPORT_MODES = [
        'Flight',
        'Company Vehicle',
        'Train / Land',
        'Ferry / Sea',
        'Other',
    ];

    /** @return array<int, string> */
    public static function transportModes(): array
    {
        return app(MasterSettings::class)->labels('spd_transport_mode', self::SPD_TRANSPORT_MODES);
    }

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'certificate_expiry_date' => 'date:Y-m-d',
            'requested_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'roster_synced_at' => 'datetime',
            'completed_at' => 'datetime',
            'original_roster_snapshot' => 'array',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function registryRecord(): BelongsTo
    {
        return $this->belongsTo(RegistryRecord::class, 'registry_record_id');
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function trainingCourse(): BelongsTo
    {
        return $this->belongsTo(TrainingCourse::class, 'training_course_id');
    }

    public function trainingSession(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function dayCount(): int
    {
        if (! $this->start_date || ! $this->end_date) {
            return 0;
        }

        return (int) $this->start_date->diffInDays($this->end_date) + 1;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_REJECTED => 'Rejected',
            self::STATUS_CANCELLED => 'Cancelled',
            default => 'Pending Approval',
        };
    }

    public function moduleLabel(): string
    {
        return self::MODULE_LABELS[$this->module_type] ?? strtoupper($this->module_type);
    }

    public function timeRangeLabel(): string
    {
        $start = trim((string) ($this->start_time ?: '08:00'));
        $end = trim((string) ($this->end_time ?: '16:00'));

        return "{$start} – {$end}";
    }
}
