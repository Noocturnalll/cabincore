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
        'weekdays_only',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'shifts' => 'array',
            'since_date' => 'date',
            'weekdays_only' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Return station => ['shifts' => [...], 'since' => 'Y-m-d', 'weekdays_only' => bool] matching config('compliance.stations').
     *
     * @return array<string, array{shifts: array<int, string>, since: string, weekdays_only: bool}>
     */
    public static function activeStationsMap(string $unit = 'AIEC'): array
    {
        $unitKey = strtoupper(trim($unit));
        if ($unitKey === 'CBM') {
            $map = [];
            foreach ((array) config('compliance.cbm_stations', []) as $code => $cfg) {
                $map[strtoupper((string) $code)] = [
                    'shifts' => array_values((array) ($cfg['shifts'] ?? ['Pagi', 'Malam'])),
                    'since' => (string) ($cfg['since'] ?? '2026-04-01'),
                    'weekdays_only' => (bool) ($cfg['weekdays_only'] ?? false),
                ];
            }

            return $map;
        }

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
                    'weekdays_only' => (bool) ($row->weekdays_only ?? config("compliance.stations.{$code}.weekdays_only", false)),
                ];
            }

            return $map !== [] ? $map : (array) config('compliance.stations', []);
        });
    }
}
