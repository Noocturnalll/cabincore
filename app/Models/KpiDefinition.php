<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class KpiDefinition extends Model
{
    private const CACHE_KEY_SECTIONS = 'master.kpi_sections.v1';

    private const CACHE_KEY_KPIS = 'master.kpi_defs.v1';

    protected $fillable = [
        'kpi_key',
        'category_key',
        'category_label',
        'category_sort',
        'name',
        'cadence',
        'source',
        'unit',
        'target',
        'annual_target',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'category_sort' => 'integer',
            'target' => 'float',
            'annual_target' => 'float',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY_SECTIONS);
        Cache::forget(self::CACHE_KEY_KPIS);
    }

    /**
     * @return array<string, string> category_key => category_label
     */
    public static function sectionsMap(): array
    {
        if (! Schema::hasTable('kpi_definitions')) {
            return (array) config('kpi_scorecard.sections', []);
        }

        return Cache::remember(self::CACHE_KEY_SECTIONS, 300, function (): array {
            $rows = static::query()
                ->where('is_active', true)
                ->orderBy('category_sort')
                ->orderBy('sort_order')
                ->get(['category_key', 'category_label']);

            if ($rows->isEmpty()) {
                return (array) config('kpi_scorecard.sections', []);
            }

            $sections = [];
            foreach ($rows as $row) {
                $sections[$row->category_key] = $row->category_label;
            }

            return $sections;
        });
    }

    /**
     * Return KPI definitions in the exact shape of config('kpi_scorecard.kpis').
     *
     * @return array<string, array<string, mixed>>
     */
    public static function kpisMap(): array
    {
        if (! Schema::hasTable('kpi_definitions')) {
            return (array) config('kpi_scorecard.kpis', []);
        }

        return Cache::remember(self::CACHE_KEY_KPIS, 300, function (): array {
            $rows = static::query()
                ->where('is_active', true)
                ->orderBy('category_sort')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($rows->isEmpty()) {
                return (array) config('kpi_scorecard.kpis', []);
            }

            $kpis = [];
            foreach ($rows as $row) {
                $entry = [
                    'section' => $row->category_key,
                    'name' => $row->name,
                    'cadence' => $row->cadence ?: 'month',
                    'source' => $row->source ?: 'manual',
                    'unit' => $row->unit ?: 'count',
                    'target' => (float) $row->target,
                ];
                if ($row->annual_target !== null) {
                    $entry['annual_target'] = (float) $row->annual_target;
                }
                $kpis[$row->kpi_key] = $entry;
            }

            return $kpis;
        });
    }
}
