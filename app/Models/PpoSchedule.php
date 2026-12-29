<?php

namespace App\Models;

use App\Services\Master\MasterSettings;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PpoSchedule extends Model
{
    use HasFactory;

    public const STATION_CGK = 'CGK';

    public const STATION_SUB = 'SUB';

    public const STATIONS = [self::STATION_CGK, self::STATION_SUB];

    /**
     * Get active station codes for PPO Painting.
     * Dynamically reads from ppo_stations master table if available, with fallback to ['CGK', 'SUB'].
     *
     * @return array<int, string>
     */
    public static function stations(): array
    {
        if (class_exists(PpoStation::class) && Schema::hasTable('ppo_stations')) {
            $codes = PpoStation::activeCodes();
            if (! empty($codes)) {
                return $codes;
            }
        }

        return [self::STATION_CGK, self::STATION_SUB];
    }

    public const STATUS_PLANNED = 'PLANNED';

    public const STATUS_IN_PROGRESS = 'IN_PROGRESS';

    public const STATUS_COMPLETED = 'COMPLETED';

    public const STATUS_DELAYED = 'DELAYED';

    public const STATUS_CANCELLED = 'CANCELLED';

    // Component Area categories for Defect Breakdown & Analysis
    public const AREA_RADOME = 'Radome';

    public const AREA_ENGINE_COWLING = 'Engine Cowling';

    public const AREA_WING_TIP = 'Wing Tip / Winglet';

    public const AREA_LEADING_EDGE = 'Leading Edge';

    public const AREA_PAX_DOOR = 'Passenger Door Surround';

    public const AREA_CARGO_DOOR = 'Cargo Door Surround';

    public const AREA_VERTICAL_STABILIZER = 'Vertical Stabilizer / Rudder';

    public const AREA_FUSELAGE_BELLY = 'Fuselage / Belly Fairing';

    public const AREA_OTHER = 'Other / General';

    // Ground Time & Curing Time Constants (Validation Waktu Pengerjaan)
    public const GT_SUFFICIENT = 'SUFFICIENT';

    public const GT_INSUFFICIENT = 'INSUFFICIENT';

    public const GT_UNVERIFIED = 'UNVERIFIED';

    public static function componentAreas(): array
    {
        $labels = app(MasterSettings::class)->labels('painting_area');
        if ($labels !== []) {
            $map = [];
            foreach ($labels as $label) {
                $map[$label] = $label;
            }

            return $map;
        }

        return [
            self::AREA_RADOME => 'Radome',
            self::AREA_ENGINE_COWLING => 'Engine Cowling',
            self::AREA_WING_TIP => 'Wing Tip / Winglet',
            self::AREA_LEADING_EDGE => 'Leading Edge',
            self::AREA_PAX_DOOR => 'Passenger Door Surround',
            self::AREA_CARGO_DOOR => 'Cargo Door Surround',
            self::AREA_VERTICAL_STABILIZER => 'Vertical Stabilizer / Rudder',
            self::AREA_FUSELAGE_BELLY => 'Fuselage / Belly Fairing',
            self::AREA_OTHER => 'Other / General',
        ];
    }

    protected $table = 'ppo_schedules';

    protected $fillable = [
        'ac_reg',
        'operator',
        'ac_type',
        'station',
        'plan_date',
        'year',
        'quarter',
        'week_number',
        'slot',
        'ground_time_hours',
        'curing_time_hours',
        'ground_time_status',
        'status',
        'work_scope',
        'component_area',
        'severity',
        'technician_lead',
        'manpower_count',
        'notes',
        'photo_before',
        'photo_after',
        'completed_at',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'plan_date' => 'date',
            'completed_at' => 'datetime',
            'year' => 'integer',
            'quarter' => 'integer',
            'week_number' => 'integer',
            'manpower_count' => 'integer',
            'ground_time_hours' => 'float',
            'curing_time_hours' => 'float',
        ];
    }

    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class, 'ac_reg', 'registration');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isPlanned(): bool
    {
        return $this->status === self::STATUS_PLANNED;
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PLANNED => 'PLANNED',
            self::STATUS_IN_PROGRESS => 'IN PROGRESS',
            self::STATUS_COMPLETED => 'COMPLETED',
            self::STATUS_DELAYED => 'DELAYED',
            self::STATUS_CANCELLED => 'CANCELLED',
            default => strtoupper($this->status),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_PLANNED => 'wf-badge-info',
            self::STATUS_IN_PROGRESS => 'wf-badge-warning',
            self::STATUS_COMPLETED => 'wf-badge-success',
            self::STATUS_DELAYED => 'wf-badge-warning',
            self::STATUS_CANCELLED => 'wf-badge-danger',
            default => 'wf-badge-neutral',
        };
    }

    public function hasPhotos(): bool
    {
        return ! empty($this->photo_before) || ! empty($this->photo_after);
    }

    public function photoBeforeUrl(): ?string
    {
        if (empty($this->photo_before)) {
            return null;
        }

        if (str_starts_with($this->photo_before, 'http')) {
            return $this->photo_before;
        }

        return Storage::url($this->photo_before);
    }

    public function photoAfterUrl(): ?string
    {
        if (empty($this->photo_after)) {
            return null;
        }

        if (str_starts_with($this->photo_after, 'http')) {
            return $this->photo_after;
        }

        return Storage::url($this->photo_after);
    }

    public function isCuringSafe(): bool
    {
        $gt = $this->ground_time_hours ?? 8.0;
        $ct = $this->curing_time_hours ?? 4.0;

        return $gt >= $ct;
    }

    public function curingBadge(): array
    {
        $gt = $this->ground_time_hours ?? 8.0;
        $ct = $this->curing_time_hours ?? 4.0;

        if ($gt >= $ct) {
            return [
                'status' => 'SAFE',
                'label' => $gt.'h Ground Time (Min. '.$ct.'h)',
                'style' => 'background: rgba(16, 185, 129, 0.14); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.28);',
            ];
        }

        return [
            'status' => 'RISK',
            'label' => $gt.'h Ground Time (< '.$ct.'h Curing)',
            'style' => 'background: rgba(239, 68, 68, 0.14); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.28); font-weight: 700;',
        ];
    }
}
