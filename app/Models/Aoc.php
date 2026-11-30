<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Aoc extends Model
{
    private const CACHE_KEY = 'master.aocs.active.v2';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'aliases' => 'array',
            'include_in_report' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @return Collection<int, self> */
    public static function activeRecords(): Collection
    {
        if (! Schema::hasTable('aocs')) {
            return collect();
        }

        $rows = Cache::remember(self::CACHE_KEY, 300, function (): array {
            return static::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('code')
                ->get()
                ->map(fn (self $aoc): array => $aoc->getRawOriginal())
                ->all();
        });

        return static::hydrate(is_array($rows) ? $rows : []);
    }

    /** @return array<int, string> */
    public static function activeCodes(array $fallback = ['JT', 'ID', 'IU', 'IW']): array
    {
        $codes = self::activeRecords()
            ->pluck('code')
            ->map(fn ($c) => strtoupper(trim((string) $c)))
            ->filter()
            ->values()
            ->all();

        return $codes !== [] ? $codes : $fallback;
    }

    /** @return array<string, string> code => name */
    public static function activeOptions(array $fallback = ['JT' => 'Lion Air', 'ID' => 'Batik Air', 'IU' => 'Super Air Jet', 'IW' => 'Wings Air']): array
    {
        $options = [];
        foreach (self::activeRecords() as $aoc) {
            $code = strtoupper(trim((string) $aoc->code));
            if ($code !== '') {
                $options[$code] = (string) $aoc->name;
            }
        }

        return $options !== [] ? $options : $fallback;
    }

    /** @return array<int, string> uppercase airline names (e.g. LION AIR, BATIK AIR) */
    public static function activeUpperNames(array $fallback = ['LION AIR', 'BATIK AIR', 'SUPER AIR JET', 'WINGS AIR']): array
    {
        $names = self::activeRecords()
            ->pluck('name')
            ->map(fn ($n) => strtoupper(trim((string) $n)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $names !== [] ? $names : $fallback;
    }

    public function aircraft()
    {
        return $this->hasMany(Aircraft::class);
    }

    /** Label used in every report: code plus airline name, e.g. "JT - Lion Air". */
    public function label(): string
    {
        return $this->code.' - '.$this->name;
    }
}
