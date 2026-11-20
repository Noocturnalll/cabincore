<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RosterDiscrepancy extends Model
{
    public const RESOLUTION_RECORDING_ERROR = 'recording_error';

    public const RESOLUTION_CUTI = 'cuti';

    public const RESOLUTION_SAKIT = 'sakit';

    public const RESOLUTION_ALPHA = 'alpha';

    /** @var array<string, string> */
    public const RESOLUTION_LABELS = [
        self::RESOLUTION_RECORDING_ERROR => 'Present',
        self::RESOLUTION_CUTI => 'Leave (C)',
        self::RESOLUTION_SAKIT => 'Sick Leave (S)',
        self::RESOLUTION_ALPHA => 'Unexcused Absence (A)',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'work_date' => 'date:Y-m-d',
            'resolved_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function resolutionLabel(): string
    {
        return self::RESOLUTION_LABELS[$this->resolution_type] ?? ucfirst(str_replace('_', ' ', $this->resolution_type));
    }
}
