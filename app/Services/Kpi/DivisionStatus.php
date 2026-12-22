<?php

namespace App\Services\Kpi;

use App\Helpers\RoleHelper;
use App\Models\User;
use App\Services\Audit\AocResolver;
use App\Services\Dja\DjaPersister;
use App\Support\PlannedLogs;
use App\Support\TaskStation;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Status of a division for one period, as the manager reads it:
 *
 *  production  WO, DMI and NSRDI. DJA: deploy, closed, open (IRR shown on its own), per AOC and per plan station.
 *              DJA + Unplanned: deploy, closed, open without the reason IRR.
 *  painting    the same, for NSRDI of category PAINTING only.
 *  cleaning    aircraft cleaning jobs (no DJA): total, closed, open, per type, per AOC and per station.
 *
 * A document carried over several days counts once in a week or a month (its last row in the period).
 */
class DivisionStatus
{
    public const AOC_ORDER = ['JT', 'ID', 'IU', 'IW', 'SL', 'OD', 'AAA'];

    /** document => [table, date column of an unplanned row, document number column, AOC text column] */
    private const DOCS = [
        'WO' => ['wo_logs', 'date', 'wo_number', 'operator'],
        'DMI' => ['dmi_logs', 'date', 'dmi_number', 'aoc'],
        'NSRDI' => ['nsrdi_logs', 'plan_date', 'nsrdi_number', 'aoc'],
    ];

    public function __construct(private ?AocResolver $aocs = null)
    {
        $this->aocs ??= app(AocResolver::class);
    }

    /** @return array<int, string> divisions whose status the user follows, first one opens by default */
    public static function divisionsFor(User $user): array
    {
        return match (true) {
            $user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY]) => ['production', 'painting', 'cleaning'],
            $user->hasAnyRole([...RoleHelper::COD_DESK, ...RoleHelper::CBM_PIC_ROLES, RoleHelper::ADMIN_CGK]) => ['production'],
            $user->hasRole(RoleHelper::PIC_PAINTING) => ['painting'],
            $user->hasAnyRole([RoleHelper::PIC_AIEC, RoleHelper::ADMIN_AIEC]) => ['cleaning'],
            default => [],
        };
    }

    /** The same length of time just before the period of $anchor. */
    public static function previousAnchor(string $period, CarbonInterface $anchor): Carbon
    {
        [$from] = self::range($period, $anchor);

        return $from->copy()->subDay();
    }

    /** @return array{0: Carbon, 1: Carbon} first and last day of the period that holds $anchor */
    public static function range(string $period, CarbonInterface $anchor): array
    {
        $d = Carbon::instance($anchor)->startOfDay();

        return match ($period) {
            'week' => [$w = WeeklyProduction::weekStart($d), $w->copy()->addDays(6)],
            'month' => [$d->copy()->startOfMonth(), $d->copy()->endOfMonth()->startOfDay()],
            default => [$d, $d->copy()],
        };
    }

    /** The day the dashboard opens on: the operational day (rolls over at 18:00). */
    public static function defaultAnchor(): Carbon
    {
        return Carbon::parse(DjaPersister::activeDate());
    }

    /**
     * @param  array<int, string>|null  $stations
     * @return array<string, mixed>
     */
    public function build(string $division, string $period, CarbonInterface $anchor, ?array $stations = null): array
    {
        [$from, $to] = self::range($period, $anchor);
        $range = [$from->toDateString(), $to->toDateString()];

        $out = ['division' => $division, 'period' => $period, 'from' => $range[0], 'to' => $range[1]];

        if ($division === 'cleaning') {
            return $out + $this->cleaning($range, $stations);
        }

        $docs = $division === 'painting' ? ['NSRDI'] : array_keys(self::DOCS);
        $perDoc = [];
        foreach ($docs as $doc) {
            $perDoc[$doc] = $this->document($doc, $range, $stations, $division === 'painting');
        }
        $perDoc = ['ALL' => $this->merge($perDoc)] + $perDoc;

        return $out + ['docs' => $perDoc];
    }

    /** DJA and DJA + Unplanned of one document type. */
    private function document(string $doc, array $range, ?array $stations, bool $paintingOnly): array
    {
        [$table, $dateCol, $docCol, $aocCol] = self::DOCS[$doc];
        $paint = function ($q) use ($doc, $paintingOnly) {
            if ($doc !== 'NSRDI') {
                return $q;
            }

            return $paintingOnly
                ? $q->where('l.category', 'PAINTING')
                : $q->whereRaw("UPPER(TRIM(COALESCE(l.category, 'CBM'))) <> 'PAINTING'");
        };
        $irr = fn ($reason) => strtoupper(trim((string) $reason)) === 'IRR';

        // DJA: by the date of the task, last row of a document in the period, plan station
        $sta = TaskStation::plannedSql('l', 'd');
        $q = DB::table("{$table} as l")->join('daily_job_assignments as d', 'd.id', '=', 'l.dja_id')->whereNull('d.deleted_at')
            ->whereDate('d.date', '>=', $range[0])->whereDate('d.date', '<=', $range[1]);
        $q = PlannedLogs::latestInPeriod($paint($q), $table, $range[0], $range[1]);
        if ($stations !== null) {
            $q->whereIn(DB::raw("UPPER({$sta})"), $stations);
        }
        $djaRows = $q->selectRaw("UPPER({$sta}) as sta, l.{$aocCol} as aoc_text, l.aircraft_registration as reg, LOWER(l.status) as st, l.hold_reason_category as reason")->get();

        // Unplanned: by the date of the log, actual station, one row per document
        $usta = TaskStation::unplannedSql('l');
        $u = $paint(DB::table("{$table} as l")->whereNull('l.dja_id'));
        if ($doc === 'NSRDI') {
            $u->whereRaw('DATE(COALESCE(l.plan_date, l.report_date)) >= ? AND DATE(COALESCE(l.plan_date, l.report_date)) <= ?', [$range[0], $range[1]]);
        } else {
            $u->whereDate("l.{$dateCol}", '>=', $range[0])->whereDate("l.{$dateCol}", '<=', $range[1]);
        }
        if ($stations !== null) {
            $u->whereIn(DB::raw("UPPER({$usta})"), $stations);
        }
        $unplanned = $u->selectRaw("l.id, l.{$docCol} as doc, LOWER(l.status) as st, l.hold_reason_category as reason")->orderBy('l.id')->get()
            ->keyBy(fn ($r) => $r->doc ? strtoupper(trim((string) $r->doc)) : 'id-'.$r->id)->values();

        $dja = $this->count($djaRows);
        $dja['irr'] = $djaRows->filter(fn ($r) => $irr($r->reason))->count();

        $byAoc = [];
        $byStation = [];
        foreach ($djaRows as $r) {
            $aoc = $this->aocs->resolve($r->reg, $r->aoc_text)?->code ?? (strtoupper(trim((string) $r->aoc_text)) ?: 'Other');
            $closed = $r->st === 'closed' ? 1 : 0;
            foreach ([[&$byAoc, $aoc], [&$byStation, $r->sta ?: '(none)']] as [&$bucket, $key]) {
                $bucket[$key] ??= ['deploy' => 0, 'closed' => 0];
                $bucket[$key]['deploy']++;
                $bucket[$key]['closed'] += $closed;
            }
            unset($bucket);
        }

        $combinedRows = $djaRows->reject(fn ($r) => $irr($r->reason))->concat($unplanned->reject(fn ($r) => $irr($r->reason)));

        return [
            'dja' => $dja,
            'combined' => $this->count($combinedRows) + ['unplanned' => $unplanned->reject(fn ($r) => $irr($r->reason))->count()],
            'by_aoc' => $this->finish($byAoc, true),
            'by_station' => $this->finish($byStation, false),
        ];
    }

    private function count($rows): array
    {
        $deploy = $rows->count();
        $closed = $rows->where('st', 'closed')->count();

        return ['deploy' => $deploy, 'closed' => $closed, 'open' => $deploy - $closed, 'rate' => $deploy ? round($closed / $deploy * 100, 1) : null];
    }

    /** Adds open and rate; AOCs in the usual order, stations busiest first. */
    private function finish(array $bucket, bool $aocOrder): array
    {
        foreach ($bucket as $k => $v) {
            $bucket[$k] += ['open' => $v['deploy'] - $v['closed'], 'rate' => $v['deploy'] ? round($v['closed'] / $v['deploy'] * 100, 1) : null];
        }
        if ($aocOrder) {
            uksort($bucket, function ($a, $b) {
                $ia = array_search($a, self::AOC_ORDER, true);
                $ib = array_search($b, self::AOC_ORDER, true);

                return [$ia === false ? 99 : $ia, $a] <=> [$ib === false ? 99 : $ib, $b];
            });
        } else {
            uasort($bucket, fn ($a, $b) => $b['deploy'] <=> $a['deploy']);
        }

        return $bucket;
    }

    /** WO + DMI + NSRDI together. */
    private function merge(array $perDoc): array
    {
        $sum = fn (array $parts) => array_reduce($parts, function ($c, $p) {
            foreach (['deploy', 'closed', 'open', 'irr', 'unplanned'] as $k) {
                if (isset($p[$k])) {
                    $c[$k] = ($c[$k] ?? 0) + $p[$k];
                }
            }

            return $c;
        }, []);
        $rate = fn (array $c) => $c + ['rate' => ($c['deploy'] ?? 0) ? round($c['closed'] / $c['deploy'] * 100, 1) : null];

        $group = function (string $key) use ($perDoc) {
            $out = [];
            foreach ($perDoc as $d) {
                foreach ($d[$key] as $k => $v) {
                    $out[$k]['deploy'] = ($out[$k]['deploy'] ?? 0) + $v['deploy'];
                    $out[$k]['closed'] = ($out[$k]['closed'] ?? 0) + $v['closed'];
                }
            }

            return $out;
        };

        return [
            'dja' => $rate($sum(array_column($perDoc, 'dja'))),
            'combined' => $rate($sum(array_column($perDoc, 'combined'))),
            'by_aoc' => $this->finish($group('by_aoc'), true),
            'by_station' => $this->finish($group('by_station'), false),
        ];
    }

    /** Aircraft cleaning (AIEC): every job of the period, no DJA. */
    private function cleaning(array $range, ?array $stations): array
    {
        $rows = DB::table('aircraft_cleanings')->where('type', '!=', 'DBI')
            ->whereDate('date', '>=', $range[0])->whereDate('date', '<=', $range[1])
            ->when($stations !== null, fn ($q) => $q->whereIn(DB::raw('UPPER(station)'), $stations))
            ->selectRaw('type, UPPER(station) as sta, operator as aoc_text, aircraft_registration as reg, LOWER(status) as st')
            ->get();

        $byType = $byAoc = $byStation = [];
        foreach ($rows as $r) {
            $aoc = $this->aocs->resolve($r->reg, $r->aoc_text)?->code ?? (strtoupper(trim((string) $r->aoc_text)) ?: 'Other');
            $closed = $r->st === 'closed' ? 1 : 0;
            foreach ([[&$byType, $r->type ?: 'General'], [&$byAoc, $aoc], [&$byStation, $r->sta ?: '(none)']] as [&$bucket, $key]) {
                $bucket[$key] ??= ['deploy' => 0, 'closed' => 0];
                $bucket[$key]['deploy']++;
                $bucket[$key]['closed'] += $closed;
            }
            unset($bucket);
        }

        return [
            'jobs' => $this->count($rows),
            'by_type' => $this->finish($byType, false),
            'by_aoc' => $this->finish($byAoc, true),
            'by_station' => $this->finish($byStation, false),
        ];
    }
}
