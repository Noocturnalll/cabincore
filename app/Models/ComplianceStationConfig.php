<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class ComplianceStationConfig extends Model
{
    private const CACHE_KEY = 'master.compliance_stations.v1';

    protected $fillable = [
        'station_code',
        'shifts',
        'since_date',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'shifts' => 'array',
            'since_date' => 'date',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Return station => ['shifts' => [...], 'since' => 'Y-m-d'] matching config('compliance.stations').
     *
     * @return array<string, array{shifts: array<int, string>, since: string}>
     */
    public static function activeStationsMap(): array
    {
        if (! Schema::hasTable('compliance_station_configs')) {
            return (array) config('compliance.stations', []);
        }

        return Cache::remember(self::CACHE_KEY, 300, function (): array {
            $rows = static::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('station_code')
                ->get();

            if ($rows->isEmpty()) {
                return (array) config('compliance.stations', []);
            }

            $map = [];
            foreach ($rows as $row) {
                $code = strtoupper(trim((string) $row->station_code));
                if ($code === '') {
                    continue;
                }
                $shifts = array_values(array_filter(array_map('strval', (array) ($row->shifts ?? []))));
                $map[$code] = [
                    'shifts' => $shifts !== [] ? $shifts : ['Pagi', 'Malam'],
                    'since' => $row->since_date?->toDateString() ?? now()->startOfMonth()->toDateString(),
                ];
            }

            return $map !== [] ? $map : (array) config('compliance.stations', []);
        });
    }
}
