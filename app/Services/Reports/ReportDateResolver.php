<?php

namespace App\Services\Reports;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReportDateResolver
{
    /** @var array<string, array{0: string, 1: string, 2: ?string}> */
    private const SOURCES = [
        'wo' => ['wo_logs', 'date', null],
        'dmi' => ['dmi_logs', 'date', null],
        'nsrdi_cbm' => ['nsrdi_logs', 'COALESCE(plan_date, report_date)', "UPPER(TRIM(COALESCE(category, 'CBM'))) <> 'PAINTING'"],
        'nsrdi_painting' => ['nsrdi_logs', 'COALESCE(plan_date, report_date)', "UPPER(TRIM(COALESCE(category, ''))) = 'PAINTING'"],
        'nsrdi_all' => ['nsrdi_logs', 'COALESCE(plan_date, report_date)', null],
        'cml' => ['cml_logs', 'date', null],
        'cleaning' => ['aircraft_cleanings', 'date', null],
        'document_accuracy' => ['document_accuracy', 'work_date', null],
        'lgt' => ['lgt_records', 'work_date', null],
        'roster' => ['roster_entries', 'work_date', null],
        'compliance' => ['compliance_entries', 'work_date', null],
        'acsc' => ['acsc_inspections', 'date', null],
    ];

    /**
     * Find the latest YYYY-MM-DD date (capped at $cap or today) across the given source keys.
     *
     * @param  array<int, string>  $sources
     */
    public function latestDateFor(array $sources, ?CarbonInterface $cap = null): ?string
    {
        $capStr = ($cap ? Carbon::instance($cap) : now())->toDateString();
        $latest = null;

        foreach ($sources as $key) {
            if (! isset(self::SOURCES[$key])) {
                continue;
            }
            [$table, $dateExpr, $extraWhere] = self::SOURCES[$key];
            if (! Schema::hasTable($table)) {
                continue;
            }

            $q = DB::table($table)
                ->whereRaw("{$dateExpr} IS NOT NULL")
                ->whereRaw("DATE({$dateExpr}) <= ?", [$capStr]);

            if ($extraWhere !== null) {
                $q->whereRaw($extraWhere);
            }

            $raw = $q->selectRaw("MAX(DATE({$dateExpr})) as mx")->value('mx');
            if (! is_string($raw) || trim($raw) === '') {
                continue;
            }

            $candidate = substr(trim($raw), 0, 10);
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $candidate)) {
                continue;
            }

            if ($latest === null || $candidate > $latest) {
                $latest = $candidate;
            }
        }

        return $latest;
    }

    /**
     * Return true if any of the given source keys has at least one row inside [$from, $to].
     *
     * @param  array<int, string>  $sources
     */
    public function hasDataInRange(array $sources, string $from, string $to): bool
    {
        foreach ($sources as $key) {
            if (! isset(self::SOURCES[$key])) {
                continue;
            }
            [$table, $dateExpr, $extraWhere] = self::SOURCES[$key];
            if (! Schema::hasTable($table)) {
                continue;
            }

            $q = DB::table($table)
                ->whereRaw("{$dateExpr} IS NOT NULL")
                ->whereRaw("DATE({$dateExpr}) >= ? AND DATE({$dateExpr}) <= ?", [$from, $to]);

            if ($extraWhere !== null) {
                $q->whereRaw($extraWhere);
            }

            if ($q->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolve default anchor date: keep $fallback when [$windowFrom, $windowTo] has data,
     * otherwise snap to the latest date present across $sources.
     *
     * @param  array<int, string>  $sources
     */
    public function resolveDefaultDate(
        array $sources,
        CarbonInterface $windowFrom,
        CarbonInterface $windowTo,
        ?CarbonInterface $fallback = null
    ): string {
        $fallbackStr = ($fallback ? Carbon::instance($fallback) : now())->toDateString();

        if ($this->hasDataInRange($sources, $windowFrom->toDateString(), $windowTo->toDateString())) {
            return $fallbackStr;
        }

        return $this->latestDateFor($sources) ?? $fallbackStr;
    }

    /**
     * Resolve default [year, month]: keep current month if it has data,
     * otherwise snap to the month of the latest date across $sources.
     *
     * @param  array<int, string>  $sources
     * @return array{year: int, month: int}
     */
    public function resolveDefaultMonth(array $sources, ?CarbonInterface $fallback = null): array
    {
        $ref = $fallback ? Carbon::instance($fallback) : now();

        if ($this->hasDataInRange($sources, $ref->copy()->startOfMonth()->toDateString(), $ref->copy()->endOfMonth()->toDateString())) {
            return ['year' => (int) $ref->year, 'month' => (int) $ref->month];
        }

        $latest = $this->latestDateFor($sources);
        if ($latest !== null) {
            $carbon = Carbon::parse($latest);

            return ['year' => (int) $carbon->year, 'month' => (int) $carbon->month];
        }

        return ['year' => (int) $ref->year, 'month' => (int) $ref->month];
    }
}
