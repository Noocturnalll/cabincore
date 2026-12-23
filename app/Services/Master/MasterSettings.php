<?php

namespace App\Services\Master;

use App\Models\Division;
use App\Models\MasterEntry;
use App\Services\Kpi\StationKpiService;
use App\Support\SchemaCache;
use Illuminate\Support\Facades\Cache;

/**
 * Reads the configuration that lives in Data Master. When a list has not been filled in yet (fresh install, tests)
 * every method falls back to config defaults, so nothing breaks before the seeder runs.
 */
class MasterSettings
{
    private const CACHE_KEY = 'master.entries.v2';

    /** @var array<string, array<string, array{label: string, attrs: array, active: bool}>>|null */
    private static ?array $memoryCache = null;

    private static ?int $memoryRequestId = null;

    /** Call after any change to master_entries so the next read sees it. */
    public static function flush(): void
    {
        self::$memoryCache = null;
        self::$memoryRequestId = null;
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, array<string, array{label: string, attrs: array, active: bool}>> type => code => entry */
    private function all(): array
    {
        if (! SchemaCache::hasTable('master_entries')) {
            return [];
        }

        $reqId = app()->bound('request') ? spl_object_id(request()) : 0;
        if (self::$memoryRequestId === $reqId && self::$memoryCache !== null) {
            return self::$memoryCache;
        }

        self::$memoryRequestId = $reqId;
        self::$memoryCache = Cache::remember(self::CACHE_KEY, 300, function () {
            $out = [];
            foreach (MasterEntry::orderBy('sort_order')->orderBy('code')->get() as $e) {
                $out[$e->type][$e->code] = ['label' => $e->label, 'attrs' => $e->attrs ?? [], 'active' => $e->is_active];
            }

            return $out;
        });

        return self::$memoryCache;
    }

    /** @return array<string, array{label: string, attrs: array, active: bool}> */
    public function entries(string $type, bool $onlyActive = true): array
    {
        $rows = $this->all()[$type] ?? [];

        return $onlyActive ? array_filter($rows, fn ($r) => $r['active']) : $rows;
    }

    /**
     * Active code => label map for a MasterEntry type, falling back to config defaults or explicit fallback.
     *
     * @param  array<string, string>  $fallback
     * @return array<string, string>
     */
    public function options(string $type, array $fallback = []): array
    {
        $rows = $this->entries($type);
        if ($rows !== []) {
            return array_map(fn ($r) => (string) $r['label'], $rows);
        }

        if ($fallback !== []) {
            return $fallback;
        }

        $defaults = (array) config("master.types.{$type}.defaults", []);
        $out = [];
        foreach ($defaults as $code => [$label]) {
            $out[(string) $code] = (string) $label;
        }

        return $out;
    }

    /**
     * Active label list for a MasterEntry type (useful when the stored DB value is the display label).
     *
     * @param  array<int, string>  $fallback
     * @return array<int, string>
     */
    public function labels(string $type, array $fallback = []): array
    {
        $rows = $this->entries($type);
        if ($rows !== []) {
            return array_values(array_map(fn ($r) => (string) $r['label'], $rows));
        }

        if ($fallback !== []) {
            return $fallback;
        }

        $defaults = (array) config("master.types.{$type}.defaults", []);

        return array_values(array_map(fn ($d) => (string) $d[0], $defaults));
    }

    /**
     * Active code list for a MasterEntry type.
     *
     * @param  array<int, string>  $fallback
     * @return array<int, string>
     */
    public function codes(string $type, array $fallback = []): array
    {
        $rows = $this->entries($type);
        if ($rows !== []) {
            return array_values(array_map('strval', array_keys($rows)));
        }

        if ($fallback !== []) {
            return $fallback;
        }

        return array_values(array_map('strval', array_keys((array) config("master.types.{$type}.defaults", []))));
    }

    /**
     * Numeric threshold from Data Master > Aturan Nilai & Batas Operasional.
     */
    public function operationalRule(string $code, float|int $default): float
    {
        $row = $this->entries('operational_rule')[strtoupper($code)] ?? null;
        if ($row !== null && isset($row['attrs']['value']) && is_numeric($row['attrs']['value'])) {
            return (float) $row['attrs']['value'];
        }

        return (float) $default;
    }

    /**
     * Categories for SPD, Assessment, or Training schedule requests.
     *
     * @param  array<int, string>  $fallback
     * @return array<int, string>
     */
    public function workforceCategories(string $module, array $fallback = []): array
    {
        $target = strtolower(trim($module));
        $rows = $this->entries('workforce_category');
        $labels = [];
        foreach ($rows as $row) {
            if (strtolower((string) ($row['attrs']['module'] ?? '')) === $target) {
                $labels[] = (string) $row['label'];
            }
        }

        if ($labels !== []) {
            return $labels;
        }

        return $fallback;
    }

    /** @return array<int, string> Shift display names (e.g. ['Pagi', 'Siang', 'Malam']) */
    public function shiftLabels(): array
    {
        return $this->labels('shift', ['Pagi', 'Siang', 'Malam']);
    }

    /** @return array<string, float> shift code => effective hours */
    public function shiftHours(): array
    {
        $rows = $this->entries('shift');
        if (! $rows) {
            return config('kpi.effective_hours_by_shift');
        }

        return array_map(fn ($r) => (float) ($r['attrs']['effective_hours'] ?? config('kpi.effective_hours')), $rows);
    }

    /** @return array<int, string> teams whose people count as technicians in the capacity */
    public function capacityTeams(): array
    {
        $rows = $this->entries('team');
        if (! $rows) {
            return config('kpi.capacity_teams');
        }

        return array_keys(array_filter($rows, fn ($r) => ($r['attrs']['capacity'] ?? 'Ya') === 'Ya'));
    }

    /** @return array<string, string> team code => label */
    public function teamLabels(): array
    {
        $rows = $this->entries('team');

        return $rows ? array_map(fn ($r) => $r['label'], $rows) : ['CBM' => 'CBM', 'AIEC' => 'AIEC', 'PAINTING' => 'Painting', 'IRREG' => 'Irreg', 'SUPPORTING' => 'Supporting', 'PI' => 'PI', 'COD' => 'COD'];
    }

    /** The roster team a division belongs to, e.g. "Cabin" => CBM; null when the division is not a roster team. */
    public function teamForDivision(?int $divisionId): ?string
    {
        $name = $divisionId ? Division::whereKey($divisionId)->value('name') : null;
        if (! $name) {
            return null;
        }
        foreach ($this->entries('team') as $code => $row) {
            if (strcasecmp((string) ($row['attrs']['division'] ?? ''), $name) === 0) {
                return $code;
            }
        }

        return StationKpiService::DIVISION_TEAM[$name] ?? null;
    }

    /** A Ya / Tidak switch from Data Master > Pengaturan Integrasi. */
    public function flag(string $code, bool $default = false): bool
    {
        $row = $this->entries('integration')[$code] ?? null;

        return $row ? (($row['attrs']['value'] ?? 'Tidak') === 'Ya') : $default;
    }

    public function rule(string $code, float|int $default): float
    {
        $row = $this->entries('attendance_rule')[$code] ?? null;

        return (float) ($row['attrs']['value'] ?? $default);
    }

    /** @return array<string, string> status code => group (hadir, sakit, cuti ...) */
    public function attendanceGroups(): array
    {
        $rows = $this->entries('attendance_status');
        if (! $rows) {
            foreach (config('master.types.attendance_status.defaults') as $code => [, $attrs]) {
                $rows[$code] = ['attrs' => $attrs];
            }
        }

        return array_map(fn ($r) => $r['attrs']['group'] ?? 'hadir', $rows);
    }

    /**
     * Manual attendance record status options derived from Data Master > Status Presensi.
     *
     * @return array<string, string> group => label (e.g. 'sakit' => 'Sakit (S)')
     */
    public function attendanceRecordStatusOptions(): array
    {
        $rows = $this->entries('attendance_status');
        if (! $rows) {
            foreach ((array) config('master.types.attendance_status.defaults', []) as $code => [$label, $attrs]) {
                $rows[$code] = ['label' => $label, 'attrs' => $attrs];
            }
        }

        $allowedGroups = ['sakit', 'cuti', 'izin', 'alpa', 'hadir'];
        $options = [];
        foreach ($allowedGroups as $group) {
            foreach ($rows as $code => $entry) {
                $entryGroup = strtolower(trim((string) ($entry['attrs']['group'] ?? '')));
                if ($entryGroup === $group && ! isset($options[$group])) {
                    $options[$group] = sprintf('%s (%s)', (string) ($entry['label'] ?? ucfirst($group)), $code);
                }
            }
        }

        return $options !== [] ? $options : [
            'sakit' => 'Sakit (S)',
            'cuti' => 'Cuti (C)',
            'izin' => 'Izin (I)',
            'alpa' => 'Alpa (A)',
            'hadir' => 'Hadir (H)',
        ];
    }

    /** @return array<int, string> condition codes that may be lent out */
    public function lendableConditions(): array
    {
        $rows = $this->entries('asset_condition');
        if (! $rows) {
            return ['BAIK', 'GOOD'];
        }

        $lendable = array_keys(array_filter($rows, fn ($r) => ($r['attrs']['available'] ?? 'Ya') === 'Ya'));
        if (in_array('BAIK', $lendable, true) && ! in_array('GOOD', $lendable, true)) {
            $lendable[] = 'GOOD';
        }

        return $lendable;
    }
}
