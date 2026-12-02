<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'status', 'effective_days_per_year', 'effective_hours_per_day'])]
class Division extends Model
{
    use SoftDeletes;

    public const DEFAULT_EFFECTIVE_DAYS_PER_YEAR = 260;

    public const DEFAULT_EFFECTIVE_HOURS_PER_DAY = 8.0;

    protected function casts(): array
    {
        return [
            'effective_days_per_year' => 'integer',
            'effective_hours_per_day' => 'float',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function effectiveDaysPerYear(): int
    {
        $days = (int) ($this->effective_days_per_year ?? self::DEFAULT_EFFECTIVE_DAYS_PER_YEAR);

        return $days > 0 ? $days : self::DEFAULT_EFFECTIVE_DAYS_PER_YEAR;
    }

    public function effectiveHoursPerDay(): float
    {
        $hours = (float) ($this->effective_hours_per_day ?? self::DEFAULT_EFFECTIVE_HOURS_PER_DAY);

        return $hours > 0 ? $hours : self::DEFAULT_EFFECTIVE_HOURS_PER_DAY;
    }

    public function dailyAvailableManHours(int $activeEmployees): float
    {
        return round(max(0, $activeEmployees) * $this->effectiveHoursPerDay(), 1);
    }

    public function annualAvailableManHours(int $activeEmployees): float
    {
        return round(max(0, $activeEmployees) * $this->effectiveDaysPerYear() * $this->effectiveHoursPerDay(), 1);
    }
}
