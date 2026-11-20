<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class PpoStation extends Model
{
    use HasFactory;

    protected $table = 'ppo_stations';

    protected $fillable = [
        'station_code',
        'station_name',
        'hangar_facility',
        'pic_lead_name',
        'baseline_capacity',
        'is_active',
        'sort_order',
        'notes',
    ];

    protected $casts = [
        'baseline_capacity' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Get active station codes ordered by sort_order.
     *
     * @return array<int, string>
     */
    public static function activeCodes(): array
    {
        return static::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->pluck('station_code')
            ->map(fn ($c) => strtoupper(trim((string) $c)))
            ->all();
    }

    /**
     * Get all active PpoStation models indexed by station_code.
     *
     * @return Collection<string, PpoStation>
     */
    public static function activeMap(): Collection
    {
        return static::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->keyBy(fn ($item) => strtoupper(trim((string) $item->station_code)));
    }
}
