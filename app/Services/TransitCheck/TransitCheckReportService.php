<?php

namespace App\Services\TransitCheck;

use App\Models\AircraftCleaning;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Models\WoLog;
use App\Support\CmlKind;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Queries real Transit Check operational data from Daily Report tables:
 * - CBM: CmlLog, WoLog, DmiLog, and CBM NsrdiLog
 * - AIEC: AircraftCleaning (type/task_type = Transit)
 */
class TransitCheckReportService
{
    /**
     * Fetch paginated Transit Check records from Daily Report CBM logs.
     */
    public function paginateCbm(
        ?User $user,
        string $search = '',
        string $stationFilter = '',
        string $dateFilter = '',
        int $perPage = 25,
        ?array $explicitStations = null
    ): LengthAwarePaginator {
        $rows = $this->collectCbmEntries($user, $explicitStations, $search, $stationFilter, $dateFilter);
        $page = max(1, (int) Paginator::resolveCurrentPage('cbmPage'));
        $total = $rows->count();
        $slice = $rows->forPage($page, $perPage)->values();

        return new LengthAwarePaginator(
            $slice,
            $total,
            $perPage,
            $page,
            [
                'path' => Paginator::resolveCurrentPath(),
                'pageName' => 'cbmPage',
            ]
        );
    }

    /**
     * Fetch paginated Transit Cleaning records from Daily Report AIEC (aircraft_cleanings).
     */
    public function paginateAiec(
        ?User $user,
        string $search = '',
        string $stationFilter = '',
        string $dateFilter = '',
        int $perPage = 25,
        ?array $explicitStations = null
    ): LengthAwarePaginator {
        if (! Schema::hasTable('aircraft_cleanings')) {
            return new LengthAwarePaginator([], 0, $perPage, 1, ['pageName' => 'aiecPage']);
        }

        $paginator = $this->baseAiecQuery($user, $explicitStations, $search, $stationFilter, $dateFilter)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'aiecPage');

        $paginator->through(function (AircraftCleaning $row): array {
            $crew = trim((string) ($row->mp_ids ?? ''));
            if ($crew === '') {
                $mps = [];
                for ($i = 1; $i <= 15; $i++) {
                    $col = "mp_{$i}";
                    $val = trim((string) ($row->{$col} ?? ''));
                    if ($val !== '') {
                        $mps[] = $val;
                    }
                }
                $crew = implode(', ', $mps);
            }

            return [
                'id' => $row->id,
                'date' => $this->formatDate($row->date),
                'ref_no' => trim((string) ($row->ref_no ?? '')) ?: '-',
                'reg' => strtoupper(trim((string) $row->aircraft_registration)),
                'operator' => trim((string) ($row->operator ?? '')) ?: '-',
                'station' => strtoupper(trim((string) ($row->station ?? ''))) ?: '-',
                'shift' => trim((string) ($row->shift ?? '')) ?: '-',
                'time' => $this->formatTimeWindow($row->start_at, $row->end_at),
                'scope' => trim((string) ($row->task_type ?: $row->type ?: 'Transit')),
                'remarks' => trim((string) ($row->remarks ?? '')) ?: '-',
                'manpower' => $row->man_power !== null ? (int) $row->man_power : null,
                'man_hour' => $row->man_hour !== null ? (float) $row->man_hour : null,
                'crew' => $crew !== '' ? $crew : '-',
                'status' => trim((string) ($row->status ?? 'Closed')) ?: 'Closed',
            ];
        });

        return $paginator;
    }

    /**
     * Compute aggregate Transit Check KPIs across Daily Report CBM and AIEC.
     *
     * @param  array<int, string>|null  $explicitStations
     * @return array{total: int, cbm: int, aiec: int, cleared: int, defects: int}
     */
    public function summaryCounts(?User $user = null, ?array $explicitStations = null, string $search = '', string $stationFilter = '', string $dateFilter = ''): array
    {
        $cbmEntries = $this->collectCbmEntries($user, $explicitStations, $search, $stationFilter, $dateFilter);
        $cbmCount = $cbmEntries->count();
        $cbmCleared = $cbmEntries->filter(fn (array $r): bool => $this->isClearedStatus($r['status']))->count();
        $cbmDefects = $cbmEntries->filter(function (array $r): bool {
            $desc = strtoupper((string) ($r['description'] ?? ''));
            if ($desc === '' || $desc === '-') {
                return false;
            }

            return ! str_contains($desc, 'ALL NORMAL') && ! str_contains($desc, 'NIL DEFECT');
        })->count();

        $aiecCount = 0;
        $aiecCleared = 0;
        if (Schema::hasTable('aircraft_cleanings')) {
            $aiecAgg = $this->baseAiecQuery($user, $explicitStations, $search, $stationFilter, $dateFilter)
                ->selectRaw("
                    COUNT(*) as total_cnt,
                    SUM(CASE WHEN LOWER(TRIM(COALESCE(status, ''))) IN ('closed', 'selesai', 'cleared', 'done', 'completed') THEN 1 ELSE 0 END) as cleared_cnt
                ")
                ->first();
            $aiecCount = (int) ($aiecAgg->total_cnt ?? 0);
            $aiecCleared = (int) ($aiecAgg->cleared_cnt ?? 0);
        }

        return [
            'total' => $cbmCount + $aiecCount,
            'cbm' => $cbmCount,
            'aiec' => $aiecCount,
            'cleared' => $cbmCleared + $aiecCleared,
            'defects' => $cbmDefects,
        ];
    }

    /**
     * Collect, normalize, and deduplicate CBM Transit entries across Daily Report tables.
     *
     * @param  array<int, string>|null  $explicitStations
     * @return Collection<int, array<string, mixed>>
     */
    private function collectCbmEntries(
        ?User $user,
        ?array $explicitStations,
        string $search,
        string $stationFilter,
        string $dateFilter
    ): Collection {
        $items = collect();

        if (Schema::hasTable('cml_logs')) {
            $cmlRows = $this->baseCmlQuery($user, $explicitStations, $search, $stationFilter, $dateFilter)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get();

            foreach ($cmlRows as $c) {
                $mpList = collect([$c->mp1, $c->mp2, $c->mp3, $c->mp4, $c->mp5])
                    ->map(static fn ($v): string => trim((string) $v))
                    ->filter(static fn (string $v): bool => $v !== '')
                    ->values()
                    ->all();

                $items->push([
                    'key' => 'cml-'.$c->id,
                    'sort_date' => $this->formatDate($c->date),
                    'sort_id' => 4000000000 + (int) $c->id,
                    'source' => 'CML',
                    'date' => $this->formatDate($c->date),
                    'doc_no' => trim((string) ($c->no_doc ?? '')) ?: '-',
                    'reg' => strtoupper(trim((string) $c->aircraft_registration)),
                    'operator' => trim((string) ($c->operator ?? '')) ?: '-',
                    'station' => strtoupper(trim((string) ($c->station ?? ''))) ?: '-',
                    'shift' => trim((string) ($c->shift ?? '')) ?: '-',
                    'time' => $this->formatTimeWindow($c->start_perform ?: $c->start_at, $c->finish_perform ?: $c->end_at),
                    'scope' => trim((string) ($c->task_type ?: ($c->ac_status ?: ($c->kind === CmlKind::TRANSIT ? 'TRANSIT CHECK' : ($c->doc_type ?: 'CML'))))),
                    'description' => trim((string) ($c->description ?? '')) ?: '-',
                    'manpower' => $c->man_power !== null ? (int) $c->man_power : (count($mpList) > 0 ? count($mpList) : null),
                    'man_hour' => $c->man_hour !== null ? (float) $c->man_hour : null,
                    'technician' => $mpList !== [] ? implode(', ', $mpList) : '-',
                    'status' => trim((string) ($c->status ?? 'Closed')) ?: 'Closed',
                ]);
            }
        }

        if (Schema::hasTable('wo_logs')) {
            $woRows = $this->baseWoQuery($user, $explicitStations, $search, $stationFilter, $dateFilter)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get();

            foreach ($woRows as $w) {
                $sta = strtoupper(trim((string) ($w->act_station ?: $w->plan_station ?: '')));
                $dateStr = $this->formatDate($w->date ?? $w->plan_date ?? $w->close_date ?? $w->created_at);

                $items->push([
                    'key' => 'wo-'.$w->id,
                    'sort_date' => $dateStr,
                    'sort_id' => 3000000000 + (int) $w->id,
                    'source' => 'WO',
                    'date' => $dateStr,
                    'doc_no' => trim((string) ($w->wo_number ?? '')) ?: '-',
                    'reg' => strtoupper(trim((string) $w->aircraft_registration)),
                    'operator' => trim((string) ($w->operator ?? '')) ?: '-',
                    'station' => $sta ?: '-',
                    'shift' => '-',
                    'time' => $this->formatTimeWindow($w->start_at, $w->end_at),
                    'scope' => trim((string) ($w->wo_category ?: 'WO Transit')),
                    'description' => trim((string) ($w->description ?: $w->task_card_description ?: $w->remarks_ppc_to_lm ?: '-')),
                    'manpower' => $w->man_power !== null ? (int) $w->man_power : null,
                    'man_hour' => $w->man_hour !== null ? (float) $w->man_hour : null,
                    'technician' => '-',
                    'status' => trim((string) ($w->status ?? 'Closed')) ?: 'Closed',
                ]);
            }
        }

        if (Schema::hasTable('dmi_logs')) {
            $dmiRows = $this->baseDmiQuery($user, $explicitStations, $search, $stationFilter, $dateFilter)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get();

            foreach ($dmiRows as $d) {
                $sta = strtoupper(trim((string) ($d->act_station ?: $d->plan_station ?: '')));
                $dateStr = $this->formatDate($d->date ?? $d->plan_date ?? $d->close_date ?? $d->created_at);

                $items->push([
                    'key' => 'dmi-'.$d->id,
                    'sort_date' => $dateStr,
                    'sort_id' => 2000000000 + (int) $d->id,
                    'source' => 'DMI',
                    'date' => $dateStr,
                    'doc_no' => trim((string) ($d->dmi_number ?? '')) ?: '-',
                    'reg' => strtoupper(trim((string) $d->aircraft_registration)),
                    'operator' => trim((string) ($d->operator ?? ($d->aoc ?? ''))) ?: '-',
                    'station' => $sta ?: '-',
                    'shift' => '-',
                    'time' => $this->formatTimeWindow($d->start_at, $d->end_at),
                    'scope' => trim((string) ($d->dmi_category ?: $d->category ?: 'DMI Transit')),
                    'description' => trim((string) ($d->description ?: $d->remarks ?: '-')),
                    'manpower' => $d->man_power !== null ? (int) $d->man_power : null,
                    'man_hour' => $d->man_hour !== null ? (float) $d->man_hour : null,
                    'technician' => '-',
                    'status' => trim((string) ($d->status ?? 'Closed')) ?: 'Closed',
                ]);
            }
        }

        if (Schema::hasTable('nsrdi_logs')) {
            $nsrdiRows = $this->baseNsrdiQuery($user, $explicitStations, $search, $stationFilter, $dateFilter)
                ->orderByDesc('report_date')
                ->orderByDesc('id')
                ->get();

            foreach ($nsrdiRows as $n) {
                $sta = strtoupper(trim((string) ($n->act_station ?: $n->plan_station ?: '')));
                $dateStr = $this->formatDate($n->report_date ?? $n->plan_date ?? $n->close_date ?? $n->created_at);
                $mpList = collect([$n->mp_1, $n->mp_2, $n->mp_3, $n->mp_4, $n->mp_5, $n->mp_6])
                    ->map(static fn ($v): string => trim((string) $v))
                    ->filter(static fn (string $v): bool => $v !== '')
                    ->values()
                    ->all();

                $items->push([
                    'key' => 'nsrdi-'.$n->id,
                    'sort_date' => $dateStr,
                    'sort_id' => 1000000000 + (int) $n->id,
                    'source' => 'NSRDI',
                    'date' => $dateStr,
                    'doc_no' => trim((string) ($n->nsrdi_number ?? '')) ?: '-',
                    'reg' => strtoupper(trim((string) $n->aircraft_registration)),
                    'operator' => trim((string) ($n->operator_name ?: $n->aoc ?: '')) ?: '-',
                    'station' => $sta ?: '-',
                    'shift' => trim((string) ($n->shift ?? '')) ?: '-',
                    'time' => $this->formatTimeWindow($n->start_time ?: $n->start_at, $n->finish_time ?: $n->end_at),
                    'scope' => trim((string) ($n->task_type ?: ($n->ac_status ?: 'NSRDI Transit'))),
                    'description' => trim((string) ($n->action_taken ?: $n->description ?: $n->remarks ?: '-')),
                    'manpower' => $n->man_power !== null ? (int) $n->man_power : (count($mpList) > 0 ? count($mpList) : null),
                    'man_hour' => $n->man_hour !== null ? (float) $n->man_hour : null,
                    'technician' => $mpList !== [] ? implode(', ', $mpList) : '-',
                    'status' => trim((string) ($n->status ?? 'Closed')) ?: 'Closed',
                ]);
            }
        }

        // Collapse exact duplicate imported Daily Report rows sharing doc_no + reg + date + station
        $seen = [];
        $deduped = collect();
        foreach ($items->sortByDesc(fn (array $r): string => ($r['sort_date'] === '-' ? '0000-00-00' : $r['sort_date']).'|'.str_pad((string) $r['sort_id'], 12, '0', STR_PAD_LEFT)) as $entry) {
            if ($entry['doc_no'] !== '-' && $entry['doc_no'] !== '') {
                $dupKey = strtoupper($entry['source'].'|'.$entry['doc_no'].'|'.$entry['reg'].'|'.$entry['date'].'|'.$entry['station']);
                if (isset($seen[$dupKey])) {
                    continue;
                }
                $seen[$dupKey] = true;
            }
            $deduped->push($entry);
        }

        return $deduped->values();
    }

    private function baseCmlQuery(
        ?User $user,
        ?array $explicitStations,
        string $search,
        string $stationFilter,
        string $dateFilter
    ): Builder {
        $query = CmlLog::query()->where(function (Builder $q): void {
            $q->where('kind', CmlKind::TRANSIT)
                ->orWhereRaw("UPPER(COALESCE(ac_status, '')) LIKE '%TRANSIT%'")
                ->orWhereRaw("UPPER(COALESCE(task_type, '')) LIKE '%TRANSIT%'")
                ->orWhereRaw("UPPER(COALESCE(description, '')) LIKE '%TRANSIT%'")
                ->orWhereRaw("UPPER(COALESCE(doc_type, '')) LIKE '%TRANSIT%'");
        });

        $this->applyStationScope($query, $user, $explicitStations, 'station');

        if ($stationFilter !== '') {
            $query->whereRaw('UPPER(TRIM(COALESCE(station, \'\'))) = ?', [strtoupper(trim($stationFilter))]);
        }
        if ($dateFilter !== '') {
            $query->whereDate('date', $dateFilter);
        }
        if ($search !== '') {
            $term = '%'.trim($search).'%';
            $query->where(function (Builder $sq) use ($term): void {
                $sq->where('aircraft_registration', 'like', $term)
                    ->orWhere('no_doc', 'like', $term)
                    ->orWhere('operator', 'like', $term)
                    ->orWhere('station', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('task_type', 'like', $term)
                    ->orWhere('mp1', 'like', $term)
                    ->orWhere('mp2', 'like', $term)
                    ->orWhere('mp3', 'like', $term);
            });
        }

        return $query;
    }

    private function baseWoQuery(
        ?User $user,
        ?array $explicitStations,
        string $search,
        string $stationFilter,
        string $dateFilter
    ): Builder {
        $query = WoLog::query()
            ->where('is_submitted', true)
            ->where(function (Builder $q): void {
                $q->whereRaw("UPPER(COALESCE(description, '')) LIKE '%TRANSIT%'")
                    ->orWhereRaw("UPPER(COALESCE(task_card_description, '')) LIKE '%TRANSIT%'")
                    ->orWhereRaw("UPPER(COALESCE(wo_category, '')) LIKE '%TRANSIT%'")
                    ->orWhereRaw("UPPER(COALESCE(remarks_ppc_to_lm, '')) LIKE '%TRANSIT%'");
            });

        $this->applyStationScope($query, $user, $explicitStations, ['act_station', 'plan_station'], true);

        if ($stationFilter !== '') {
            $sta = strtoupper(trim($stationFilter));
            $query->whereRaw("UPPER(COALESCE(NULLIF(TRIM(act_station), ''), plan_station, '')) = ?", [$sta]);
        }
        if ($dateFilter !== '') {
            $query->where(function (Builder $dq) use ($dateFilter): void {
                $dq->whereDate('date', $dateFilter)
                    ->orWhereDate('plan_date', $dateFilter)
                    ->orWhereDate('close_date', $dateFilter);
            });
        }
        if ($search !== '') {
            $term = '%'.trim($search).'%';
            $query->where(function (Builder $sq) use ($term): void {
                $sq->where('aircraft_registration', 'like', $term)
                    ->orWhere('wo_number', 'like', $term)
                    ->orWhere('operator', 'like', $term)
                    ->orWhere('act_station', 'like', $term)
                    ->orWhere('plan_station', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('task_card_description', 'like', $term);
            });
        }

        return $query;
    }

    private function baseDmiQuery(
        ?User $user,
        ?array $explicitStations,
        string $search,
        string $stationFilter,
        string $dateFilter
    ): Builder {
        $query = DmiLog::query()
            ->where('is_submitted', true)
            ->where(function (Builder $q): void {
                $q->whereRaw("UPPER(COALESCE(description, '')) LIKE '%TRANSIT%'")
                    ->orWhereRaw("UPPER(COALESCE(remarks, '')) LIKE '%TRANSIT%'")
                    ->orWhereRaw("UPPER(COALESCE(category, '')) LIKE '%TRANSIT%'")
                    ->orWhereRaw("UPPER(COALESCE(dmi_category, '')) LIKE '%TRANSIT%'");
            });

        $this->applyStationScope($query, $user, $explicitStations, ['act_station', 'plan_station'], true);

        if ($stationFilter !== '') {
            $sta = strtoupper(trim($stationFilter));
            $query->whereRaw("UPPER(COALESCE(NULLIF(TRIM(act_station), ''), plan_station, '')) = ?", [$sta]);
        }
        if ($dateFilter !== '') {
            $query->where(function (Builder $dq) use ($dateFilter): void {
                $dq->whereDate('date', $dateFilter)
                    ->orWhereDate('plan_date', $dateFilter)
                    ->orWhereDate('close_date', $dateFilter);
            });
        }
        if ($search !== '') {
            $term = '%'.trim($search).'%';
            $query->where(function (Builder $sq) use ($term): void {
                $sq->where('aircraft_registration', 'like', $term)
                    ->orWhere('dmi_number', 'like', $term)
                    ->orWhere('operator', 'like', $term)
                    ->orWhere('act_station', 'like', $term)
                    ->orWhere('plan_station', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('remarks', 'like', $term);
            });
        }

        return $query;
    }

    private function baseNsrdiQuery(
        ?User $user,
        ?array $explicitStations,
        string $search,
        string $stationFilter,
        string $dateFilter
    ): Builder {
        $query = NsrdiLog::query()
            ->where('is_submitted', true)
            ->where(fn (Builder $q) => $q->where('category', 'CBM')->orWhereNull('category'))
            ->where(function (Builder $q): void {
                $q->whereRaw("UPPER(COALESCE(ac_status, '')) LIKE '%TRANSIT%'")
                    ->orWhereRaw("UPPER(COALESCE(task_type, '')) LIKE '%TRANSIT%'")
                    ->orWhereRaw("UPPER(COALESCE(description, '')) LIKE '%TRANSIT%'")
                    ->orWhereRaw("UPPER(COALESCE(action_taken, '')) LIKE '%TRANSIT%'")
                    ->orWhereRaw("UPPER(COALESCE(remarks, '')) LIKE '%TRANSIT%'");
            });

        $this->applyStationScope($query, $user, $explicitStations, ['act_station', 'plan_station'], true);

        if ($stationFilter !== '') {
            $sta = strtoupper(trim($stationFilter));
            $query->whereRaw("UPPER(COALESCE(NULLIF(TRIM(act_station), ''), plan_station, '')) = ?", [$sta]);
        }
        if ($dateFilter !== '') {
            $query->where(function (Builder $dq) use ($dateFilter): void {
                $dq->whereDate('report_date', $dateFilter)
                    ->orWhereDate('plan_date', $dateFilter)
                    ->orWhereDate('close_date', $dateFilter);
            });
        }
        if ($search !== '') {
            $term = '%'.trim($search).'%';
            $query->where(function (Builder $sq) use ($term): void {
                $sq->where('aircraft_registration', 'like', $term)
                    ->orWhere('nsrdi_number', 'like', $term)
                    ->orWhere('aoc', 'like', $term)
                    ->orWhere('operator_name', 'like', $term)
                    ->orWhere('act_station', 'like', $term)
                    ->orWhere('plan_station', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('action_taken', 'like', $term);
            });
        }

        return $query;
    }

    private function baseAiecQuery(
        ?User $user,
        ?array $explicitStations,
        string $search,
        string $stationFilter,
        string $dateFilter
    ): Builder {
        $query = AircraftCleaning::aiec()
            ->where(function (Builder $q): void {
                $q->whereRaw("LOWER(TRIM(COALESCE(type, ''))) = 'transit'")
                    ->orWhereRaw("UPPER(TRIM(COALESCE(task_type, ''))) = 'TRANSIT'");
            });

        $this->applyStationScope($query, $user, $explicitStations, 'station');

        if ($stationFilter !== '') {
            $query->whereRaw('UPPER(TRIM(COALESCE(station, \'\'))) = ?', [strtoupper(trim($stationFilter))]);
        }
        if ($dateFilter !== '') {
            $query->whereDate('date', $dateFilter);
        }
        if ($search !== '') {
            $term = '%'.trim($search).'%';
            $query->where(function (Builder $sq) use ($term): void {
                $sq->where('aircraft_registration', 'like', $term)
                    ->orWhere('ref_no', 'like', $term)
                    ->orWhere('operator', 'like', $term)
                    ->orWhere('station', 'like', $term)
                    ->orWhere('shift', 'like', $term)
                    ->orWhere('task_type', 'like', $term)
                    ->orWhere('mp_ids', 'like', $term)
                    ->orWhere('remarks', 'like', $term);
            });
        }

        return $query;
    }

    /**
     * @param  array<int, string>|null  $explicitStations
     * @param  string|array<int, string>  $columns
     */
    private function applyStationScope(
        Builder $query,
        ?User $user,
        ?array $explicitStations,
        string|array $columns,
        bool $includeDjaFallback = false
    ): void {
        if ($user !== null) {
            CbmStation::applyOperationalStationScope($query, $user, $columns, $includeDjaFallback);

            return;
        }

        if ($explicitStations === null) {
            return;
        }

        if ($explicitStations === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $stations = array_values(array_map(static fn (string $s): string => strtoupper(trim($s)), $explicitStations));
        $placeholders = implode(', ', array_fill(0, count($stations), '?'));

        if (is_array($columns)) {
            $parts = array_map(static fn (string $c): string => "NULLIF(TRIM({$c}), '')", $columns);
            $expr = 'UPPER(COALESCE('.implode(', ', $parts).", ''))";
            $query->whereRaw("{$expr} IN ({$placeholders})", $stations);

            return;
        }

        $query->whereRaw("UPPER(TRIM(COALESCE({$columns}, ''))) IN ({$placeholders})", $stations);
    }

    private function formatDate(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }
        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return '-';
        }
    }

    private function formatTimeWindow(mixed $start, mixed $end): string
    {
        $s = $this->extractHm($start);
        $e = $this->extractHm($end);
        if ($s === null && $e === null) {
            return '-';
        }
        if ($s !== null && $e !== null) {
            return "{$s} - {$e}";
        }

        return $s ?? $e ?? '-';
    }

    private function extractHm(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('H:i');
        }
        $str = trim((string) $value);
        if (preg_match('/(\d{1,2})[:.](\d{2})/', $str, $m)) {
            return sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
        }

        return null;
    }

    private function isClearedStatus(?string $status): bool
    {
        $norm = strtolower(trim((string) $status));

        return in_array($norm, ['closed', 'selesai', 'cleared', 'done', 'completed'], true);
    }
}
