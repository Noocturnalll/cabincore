<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpecialistUsDailyCheck extends Model
{
    public const STATUS_OK_TAGGED = 'OK_TAGGED';

    public const STATUS_MISSING_LABEL = 'MISSING_LABEL';

    public const STATUS_MISPLACED = 'MISPLACED';

    public const STATUS_MISSING_PART = 'MISSING_PART';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::STATUS_OK_TAGGED => 'Terkontrol & Berlabel OK',
        self::STATUS_MISSING_LABEL => 'Tanpa Label / Tag Lepas',
        self::STATUS_MISPLACED => 'Salah Rak / Penyimpanan',
        self::STATUS_MISSING_PART => 'Part Tidak Ditemukan',
    ];

    protected $table = 'specialist_us_daily_checks';

    protected $fillable = [
        'specialist_project_id',
        'check_date',
        'shift',
        'label_attached',
        'location_verified',
        'physical_status',
        'actual_rack_location',
        'remarks',
        'checked_by',
        'checked_by_name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'check_date' => 'date',
            'label_attached' => 'boolean',
            'location_verified' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(SpecialistProject::class, 'specialist_project_id');
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->physical_status] ?? $this->physical_status;
    }
}
