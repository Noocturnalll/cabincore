<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrainingSession extends Model
{
    use SoftDeletes;

    public const STATUS_PREDICTED = 'predicted';

    public const STATUS_PLANNED = 'planned';

    public const STATUS_OPEN = 'open';

    public const STATUS_ONGOING = 'ongoing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /** @var array<int, string> */
    public const BOOKABLE_STATUSES = [
        self::STATUS_PLANNED,
        self::STATUS_OPEN,
        self::STATUS_ONGOING,
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'capacity' => 'integer',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(TrainingCourse::class, 'training_course_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scheduleRequests(): HasMany
    {
        return $this->hasMany(RosterScheduleRequest::class, 'training_session_id');
    }

    public function dayCount(): int
    {
        if (! $this->start_date || ! $this->end_date) {
            return 0;
        }

        return (int) $this->start_date->diffInDays($this->end_date) + 1;
    }

    public function occupiedSeatsCount(): int
    {
        return $this->scheduleRequests()
            ->whereIn('status', [RosterScheduleRequest::STATUS_PENDING, RosterScheduleRequest::STATUS_APPROVED])
            ->count();
    }

    public function remainingSeats(): int
    {
        return max(0, (int) $this->capacity - $this->occupiedSeatsCount());
    }
}
