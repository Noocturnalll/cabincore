<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Airport extends Model
{
    private const CACHE_KEY_ACTIVE = 'master.airports.active.v1';

    private const CACHE_KEY_TZ = 'master.airports.tz.v1';

    protected $fillable = ['kode', 'nama', 'kota', 'timezone_offset', 'status'];

    protected function casts(): array
    {
        return [
            'timezone_offset' => 'integer',
        ];
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY_ACTIVE);
        Cache::forget(self::CACHE_KEY_TZ);
    }

    /** @return array<int, string> */
    public static function activeCodes(): array
    {
        if (! Schema::hasTable('airports')) {
            return [];
        }

        return Cache::remember(self::CACHE_KEY_ACTIVE, 300, function (): array {
            return static::query()
                ->where('status', 'Aktif')
                ->orderBy('kode')
                ->pluck('kode')
                ->map(fn ($c) => strtoupper(trim((string) $c)))
                ->filter()
                ->values()
                ->all();
        });
    }

    /**
     * Map uppercase IATA station code => UTC offset (7=WIB, 8=WITA, 9=WIT).
     *
     * @return array<string, int>
     */
    public static function timezoneMap(): array
    {
        if (! Schema::hasTable('airports') || ! Schema::hasColumn('airports', 'timezone_offset')) {
            return self::configTimezoneMap();
        }

        return Cache::remember(self::CACHE_KEY_TZ, 300, function (): array {
            $map = self::configTimezoneMap();

            $rows = static::query()->get(['kode', 'timezone_offset']);
            foreach ($rows as $row) {
                $code = strtoupper(trim((string) $row->kode));
                if ($code !== '' && in_array((int) $row->timezone_offset, [7, 8, 9], true)) {
                    $map[$code] = (int) $row->timezone_offset;
                }
            }

            return $map;
        });
    }

    /** @return array<string, int> */
    private static function configTimezoneMap(): array
    {
        $map = [];
        foreach ((array) config('rotation.timezones', []) as $offset => $codes) {
            foreach ((array) $codes as $code) {
                $map[strtoupper(trim((string) $code))] = (int) $offset;
            }
        }

        return $map;
    }

    public function timezoneLabel(): string
    {
        return match ((int) ($this->timezone_offset ?? 7)) {
            8 => 'WITA (UTC+8)',
            9 => 'WIT (UTC+9)',
            default => 'WIB (UTC+7)',
        };
    }
}
