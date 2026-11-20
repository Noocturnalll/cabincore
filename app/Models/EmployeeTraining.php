<?php

namespace App\Models;

use App\Support\ExpiryStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class EmployeeTraining extends Model
{
    public const PHASE_INITIAL = 'Initial';

    public const PHASE_RECURRENT = 'Recurrent';

    protected $table = 'employee_trainings';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(function (self $training): void {
            if ($training->employee_id === null && trim((string) $training->employee_nik) !== '') {
                $empId = Employee::query()
                    ->whereRaw('UPPER(TRIM(nik)) = ?', [strtoupper(trim((string) $training->employee_nik))])
                    ->value('id');
                if ($empId !== null) {
                    $training->employee_id = (int) $empId;
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'course_date' => 'date',
            'last_recurrent_date' => 'date',
            'expiry_date' => 'date',
            'target_next_date' => 'date',
            'completion_count' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(TrainingCourse::class, 'training_course_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(EmployeeTrainingHistory::class, 'employee_training_id')
            ->orderBy('sequence_no');
    }

    public function phaseLabel(): string
    {
        if (strcasecmp((string) $this->phase, self::PHASE_RECURRENT) === 0 || (int) $this->completion_count >= 2) {
            return self::PHASE_RECURRENT;
        }

        return self::PHASE_INITIAL;
    }

    public function expiryStatus(): string
    {
        if (! $this->expiry_date) {
            return ExpiryStatus::NONE;
        }

        return ExpiryStatus::for($this->expiry_date, 2, 1);
    }

    public function attentionTier(?CarbonInterface $today = null): string
    {
        if (! $this->expiry_date) {
            return ExpiryStatus::TIER_NONE;
        }

        return ExpiryStatus::tier(
            $this->expiry_date,
            (int) config('hr.training.early', 3),
            (int) config('hr.training.yellow', 2),
            (int) config('hr.training.red', 1),
            $today,
            treatNullAsMissing: false
        );
    }

    public function daysRemaining(?CarbonInterface $today = null): ?int
    {
        return ExpiryStatus::daysRemaining($this->expiry_date, $today);
    }

    public function getCertificateUrlAttribute(): ?string
    {
        return $this->certificate_file ? Storage::disk('public')->url($this->certificate_file) : null;
    }
}
