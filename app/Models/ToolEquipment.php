<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ToolEquipment extends Model
{
    use HasFactory;

    public const TYPE_CONSUMABLE = 'consumable';

    public const TYPE_NON_CONSUMABLE = 'non_consumable';

    public const KIND_TOOLS = 'tools';

    public const KIND_EQUIPMENT = 'equipment';

    public const KONDISI_SERVICEABLE = 'Serviceable';

    public const KONDISI_UNSERVICEABLE = 'Unserviceable';

    protected $table = 'tools_equipment';

    protected $fillable = [
        'nama',
        'serial_number',
        'type',
        'item_kind',
        'division',
        'category',
        'stok',
        'unit',
        'min_stock',
        'airport_id',
        'kondisi',
        'calibration_expiry',
        'useful_life_end',
        'status',
        'location',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stok' => 'integer',
            'min_stock' => 'integer',
            'calibration_expiry' => 'date',
            'useful_life_end' => 'date',
        ];
    }

    public function airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'airport_id');
    }

    public function isServiceable(): bool
    {
        return in_array(strtolower((string) $this->kondisi), ['serviceable', 'baik'], true);
    }

    public function isLowStock(): bool
    {
        return (int) $this->stok < (int) $this->min_stock;
    }

    public function stockStatusLabel(): string
    {
        return $this->isLowStock() ? 'KURANG' : 'CUKUP';
    }

    public function isConsumable(): bool
    {
        return $this->type === self::TYPE_CONSUMABLE;
    }

    public function isCalibrationExpiringSoon(int $days = 60): bool
    {
        if (! $this->calibration_expiry) {
            return false;
        }

        $now = Carbon::now();

        return $this->calibration_expiry->isFuture() && $this->calibration_expiry->diffInDays($now) <= $days;
    }

    public function isCalibrationExpired(): bool
    {
        if (! $this->calibration_expiry) {
            return false;
        }

        return $this->calibration_expiry->isPast();
    }

    public function isLifeExpired(): bool
    {
        if (! $this->useful_life_end) {
            return false;
        }

        return $this->useful_life_end->isPast();
    }

    public function scopeServiceable(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereRaw('LOWER(kondisi) = ?', ['serviceable'])
                ->orWhereRaw('LOWER(kondisi) = ?', ['baik']);
        });
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('stok', '<', 'min_stock');
    }

    public function scopeByDivision(Builder $query, ?string $division): Builder
    {
        if (! $division) {
            return $query;
        }

        return $query->whereRaw('UPPER(division) = ?', [strtoupper(trim($division))]);
    }

    public function scopeByAirport(Builder $query, ?int $airportId): Builder
    {
        if (! $airportId) {
            return $query;
        }

        return $query->where('airport_id', $airportId);
    }
}
