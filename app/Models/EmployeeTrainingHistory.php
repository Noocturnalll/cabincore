<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeTrainingHistory extends Model
{
    protected $table = 'employee_training_histories';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'completed_at' => 'date',
            'expiry_date' => 'date',
            'sequence_no' => 'integer',
        ];
    }

    public function employeeTraining(): BelongsTo
    {
        return $this->belongsTo(EmployeeTraining::class, 'employee_training_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(TrainingCourse::class, 'training_course_id');
    }

    public function trainingSession(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function scheduleRequest(): BelongsTo
    {
        return $this->belongsTo(RosterScheduleRequest::class, 'roster_schedule_request_id');
    }
}
