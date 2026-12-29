<?php

namespace App\Services\Kpi;

use App\Helpers\RoleHelper;
use App\Models\Aircraft;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Document;
use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\LgtRecord;
use App\Models\RegistryRecord;
use App\Models\SheetSyncLog;
use App\Models\SyncSetting;
use App\Models\User;
use App\Services\Attendance\AttendanceScorer;
use App\Services\Compliance\ComplianceReport;
use App\Services\Dja\DjaPersister;
use App\Services\Specialist\SpecialistSummaryService;
use App\Support\CmlKind;
use App\Support\ExpiryStatus;
use App\Support\PlannedLogs;
use App\Support\TaskStation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * One tile per menu of the sidebar, so the dashboard shows something for every module the user can open.
 * A tile is [group, title, value, sub, tone, route, optional permission]. Tiles the user has no permission for are left
 * out, and where a module has stations the numbers follow the user's station scope.
 * A tile that fails to compute is dropped instead of breaking the page.
 */
class ModuleTiles
{
    public const GROUPS = [
        'production' => 'Production Operations',
        'cleaning' => 'Cleaning & LGT',
        'flight' => 'Capacity & Material Support',
        'people' => 'People & Compliance',
        'assets' => 'Asset & Inventory',
        'system' => 'Data & System',
    ];

    /**
     * @param  array<int, string>|null  $stations
     * @return array<string, array<int, array<string, mixed>>> group => tiles
     */
    public function build(User $user, ReportPeriod $period, ?array $stations = null): array
    {
        $from = $period->from->toDateString();
        $to = $period->to->toDateString();
        $tiles = [];

        $add = function (string $group, string $key, callable $make, ?string $permission = null) use (&$tiles, $user) {
            if ($permission && ! collect(explode('|', $permission))->contains(fn ($p) => $user->can($p))) {
                return;
            }
            try {
                $tile = $make();
            } catch (\Throwable $e) {
                report($e);

                return;
            }
            if ($tile) {
                $tiles[$group][] = ['key' => $key] + $tile;
            }
        };

        $station = fn ($q, string $expr) => $stations === null ? $q : $q->whereIn(DB::raw($expr), $stations);
        $pct = fn (int $done, int $total) => $total ? round($done / $total * 100, 1) : null;
        $tone = fn (?float $p) => match (AchievementStatus::for($p, 100)) {
            'green' => 'green', 'yellow' => 'yellow', 'red' => 'red', default => 'none',
        };
        $closed = fn ($q) => $q->whereRaw("LOWER(status) = 'closed'");

        // ── Production: planned work of the DJA (deployed in the period) ──
        foreach (['wo' => ['WO', 'wo_logs', 'modules.wo'], 'dmi' => ['DMI', 'dmi_logs', 'modules.dmi'], 'nsrdi' => ['NSRDI', 'nsrdi_logs', 'modules.nsrdi']] as $key => [$label, $table, $route]) {
            $add('production', $key, function () use ($table, $label, $route, $period, $station, $pct, $tone, $user) {
                $rate = function (ReportPeriod $p) use ($table, $station, $user) {
                    $q = DB::table("$table as l")->join('daily_job_assignments as d', 'd.id', '=', 'l.dja_id')
                        ->whereNull('d.deleted_at')
                        ->whereDate('d.date', '>=', $p->from->toDateString())->whereDate('d.date', '<=', $p->to->toDateString());
                    if ($table === 'nsrdi_logs') {
                        if ($user->can('menu.production')) {
                            $q->whereRaw("UPPER(TRIM(COALESCE(l.category, 'CBM'))) <> 'PAINTING'");
                        } else {
                            $q->where('l.category', 'PAINTING');
                        }
                    }
                    $q = PlannedLogs::latestInPeriod($q, $table, $p->from->toDateString(), $p->to->toDateString());
                    $q = $station($q, TaskStation::plannedSql('l', 'd'));

                    return [(clone $q)->whereRaw("LOWER(l.status) = 'closed'")->count(), (clone $q)->count()];
                };
                [$done, $total] = $rate($period);
                $p = $pct($done, $total);
                $before = $pct(...$rate($period->previous()));

                return [
                    'title' => "$label DJA", 'value' => "$done / $total", 'sub' => $p !== null ? "$p% closed" : 'No deploy', 'tone' => $tone($p), 'route' => $route,
                    'delta' => ($p !== null && $before !== null) ? round($p - $before, 1) : null,
                ];
            }, $key === 'nsrdi' ? 'menu.production|menu.painting' : 'menu.production');
        }
        $add('production', 'cml', function () use ($from, $to, $station) {
            $q = $station(DB::table('cml_logs')->whereIn('kind', CmlKind::CML_CALC_KINDS)->whereDate('date', '>=', $from)->whereDate('date', '<=', $to), 'station');
            $open = (clone $q)->whereRaw("LOWER(status) <> 'closed'")->count();

            return ['title' => 'CML', 'value' => number_format((clone $q)->count()), 'sub' => $open ? "$open open" : 'All closed', 'tone' => $open ? 'yellow' : 'green', 'route' => 'modules.cml'];
        }, 'menu.production');
        $add('production', 'unplanned', function () use ($from, $to, $station) {
            $n = $total = 0;
            foreach ([['wo_logs', 'date'], ['dmi_logs', 'date'], ['nsrdi_logs', 'plan_date']] as [$t, $c]) {
                $q = DB::table($t)->whereNull('dja_id');
                if ($t === 'nsrdi_logs') {
                    $q->whereRaw("UPPER(TRIM(COALESCE(category, 'CBM'))) <> 'PAINTING'")
                        ->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$from, $to]);
                } else {
                    $q->whereDate($c, '>=', $from)->whereDate($c, '<=', $to);
                }
                $q = $station($q, TaskStation::unplannedSql());
                $total += (clone $q)->count();
                $n += (clone $q)->whereRaw("LOWER(status) = 'closed'")->count();
            }

            return ['title' => 'Unplanned', 'value' => "$n / $total", 'sub' => 'Non-DJA WO, DMI, NSRDI', 'tone' => 'blue', 'route' => 'modules.dja'];
        }, 'menu.production');
        $add('production', 'dja', function () use ($from, $to, $station) {
            $q = $station(DB::table('daily_job_assignments')->whereNull('deleted_at')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to), 'station');
            $review = DB::table('dja_sync_reviews')->whereNull('decision')->where('bucket', 'review')->count();

            return ['title' => 'DJA Review', 'value' => number_format($review), 'sub' => number_format((clone $q)->count()).' tasks in period', 'tone' => $review ? 'yellow' : 'green', 'route' => 'modules.dja'];
        }, 'menu.production');

        // ── Insights: man hours, DBI, ageing of open work (the pivots live in reports.insights) ──
        $add('production', 'manhours', function () use ($from, $to, $station) {
            $q = $station(DB::table('cml_logs')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to), 'station');
            $jobs = (clone $q)->count();
            $timed = (clone $q)->where('man_hour', '>', 0)->count();
            $hours = (float) (clone $q)->sum('man_hour');
            if ($jobs === 0) {
                return null;
            }

            return [
                'title' => 'Man-hour CML & DBI', 'value' => number_format($hours, 1).' hrs',
                'sub' => $timed.' of '.$jobs.' tasks timed', 'tone' => $timed === $jobs ? 'green' : 'yellow', 'route' => 'reports.insights',
            ];
        }, 'kpi.view');
        $add('production', 'dbi', function () use ($from, $to, $station) {
            $q = $station(DB::table('cml_logs')->where('kind', 'DBI')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to), 'station');
            $open = (clone $q)->whereRaw("LOWER(status) <> 'closed'")->count();

            return ['title' => 'DBI', 'value' => number_format((clone $q)->count()), 'sub' => $open ? "$open open" : 'All closed', 'tone' => $open ? 'yellow' : 'green', 'route' => 'modules.cml'];
        }, 'menu.production');
        $add('production', 'aging', function () use ($station) {
            $old = 0;
            foreach ([['wo_logs', 'date'], ['dmi_logs', 'date'], ['nsrdi_logs', 'plan_date']] as [$t, $c]) {
                $old += $station(DB::table($t)->whereRaw("LOWER(status) <> 'closed'")->whereDate($c, '<', now()->subDays(7)->toDateString()), TaskStation::unplannedSql())->count();
            }

            return ['title' => 'Open > 7 Days', 'value' => number_format($old), 'sub' => 'Unresolved WO, DMI & NSRDI', 'tone' => $old ? 'red' : 'green', 'route' => 'reports.insights'];
        }, 'kpi.view');
        $add('production', 'bank', function () use ($station) {
            $banked = 0;
            $held = 0;
            foreach (['wo_logs' => 'act_station', 'dmi_logs' => 'act_station', 'nsrdi_logs' => 'act_station'] as $t => $c) {
                $banked += $station(DB::table($t)->where('is_submitted', true), TaskStation::unplannedSql())->count();
                $held += $station(DB::table($t)->where('is_submitted', false)->whereDate($t === 'nsrdi_logs' ? 'plan_date' : 'date', '<', DjaPersister::activeDate()), TaskStation::unplannedSql())->count();
            }

            return ['title' => 'Daily Report (Bank)', 'value' => number_format($banked), 'sub' => $held ? number_format($held).' unsubmitted logs' : 'All logs submitted', 'tone' => $held ? 'yellow' : 'green', 'route' => 'modules.daily-report'];
        }, 'menu.production|menu.painting');
        $add('production', 'painting', function () use ($from, $to, $station, $pct, $tone) {
            $q = $station(DB::table('nsrdi_logs')->where('category', 'PAINTING')->whereRaw('DATE(COALESCE(plan_date, report_date)) >= ? AND DATE(COALESCE(plan_date, report_date)) <= ?', [$from, $to]), TaskStation::unplannedSql());
            $total = (clone $q)->count();
            $done = (clone $q)->whereRaw("LOWER(status) = 'closed'")->count();
            $p = $pct($done, $total);

            return ['title' => 'NSRDI Painting', 'value' => "$done / $total", 'sub' => $p !== null ? "$p% closed" : 'No deploy', 'tone' => $tone($p), 'route' => 'modules.painting.nsrdi'];
        }, 'menu.painting|menu.production');
        $add('production', 'specialist', function () use ($from, $to, $stations) {
            $service = app(SpecialistSummaryService::class);
            $summary = $service->summary($stations);
            $periodProd = $service->periodSummary($from, $to, $stations);
            $output = (int) ($periodProd['output'] ?? 0);
            $inRepair = (int) ($summary['in_repair'] ?? 0);
            $aog = (int) ($summary['aog_active'] ?? 0);
            $ready = (int) ($summary['ready'] ?? 0);

            return [
                'title' => 'Specialist Project',
                'value' => number_format($output),
                'sub' => "{$inRepair} repair · {$ready} ready".($aog > 0 ? " · {$aog} AOG" : ''),
                'tone' => $aog > 0 ? 'red' : ($inRepair > 0 ? 'blue' : ($output > 0 ? 'green' : 'none')),
                'route' => 'modules.specialist',
            ];
        }, 'menu.production');
        // ── Cleaning & LGT ──
        $add('cleaning', 'cleaning', function () use ($from, $to, $station) {
            $q = $station(DB::table('aircraft_cleanings')->where('type', '!=', 'DBI')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to), 'station');
            $byType = (clone $q)->select('type', DB::raw('COUNT(*) n'))->groupBy('type')->orderByDesc('n')->pluck('n', 'type');
            $hours = (float) (clone $q)->sum('man_hour');

            return [
                'title' => 'Aircraft Cleaning', 'value' => number_format($byType->sum()),
                'sub' => $byType->take(4)->map(fn ($n, $t) => "$t $n")->implode(' · ').($hours ? ' · '.number_format($hours, 0).' hrs' : ''),
                'tone' => 'blue', 'route' => 'modules.cleaning.hub',
            ];
        }, 'menu.cleaning');
        $add('cleaning', 'lgt', function () use ($from, $to, $station, $pct, $tone) {
            $rows = $station(LgtRecord::query()->whereDate('work_date', '>=', $from)->whereDate('work_date', '<=', $to), 'station')->get(['cbm_status', 'aiec_status']);
            $cbm = $pct($rows->where('cbm_status', 'CLOSED')->count(), $rows->whereNotNull('cbm_status')->count());
            $aiec = $pct($rows->where('aiec_status', 'CLOSED')->count(), $rows->whereNotNull('aiec_status')->count());
            $worst = collect([$cbm, $aiec])->filter(fn ($v) => $v !== null)->min();

            return ['title' => 'Long Ground Time', 'value' => $cbm !== null ? $cbm.'%' : '–', 'sub' => 'CBM · AIEC '.($aiec !== null ? $aiec.'%' : '–').' · '.$rows->count().' task', 'tone' => $tone($worst), 'route' => 'modules.lgt'];
        }, 'lgt.view');

        // ── Capacity & material support ──
        $add('flight', 'capacity', function () use ($period, $tone) {
            $sum = app(ManHourService::class)->summary($period);

            return ['title' => 'Capacity (Man Hours)', 'value' => $sum['utilisation'] !== null ? $sum['utilisation'].'%' : '–', 'sub' => number_format($sum['total_used'], 0).' / '.number_format($sum['capacity']['hours'], 0).' hrs', 'tone' => $tone($sum['utilisation']), 'route' => 'modules.capacity'];
        }, 'menu.capacity');
        $add('flight', 'ims_stock', function () {
            $low = DB::table('ims_items as i')
                ->leftJoin('ims_stocks as s', 's.item_id', '=', 'i.id')
                ->where('i.is_active', 1)
                ->where('i.min_stock', '>', 0)
                ->groupBy('i.id', 'i.min_stock')
                ->havingRaw('COALESCE(SUM(s.qty_on_hand),0) < i.min_stock')
                ->select('i.id')
                ->get()
                ->count();

            return [
                'title' => 'IMS Stock Alert',
                'value' => (string) $low,
                'sub' => $low > 0 ? "{$low} items below minimum" : 'Stock levels normal',
                'tone' => $low > 0 ? 'red' : 'green',
                'route' => 'ims.catalog',
            ];
        }, 'menu.inventory|menu.capacity');
        $add('flight', 'ims_pending', function () {
            $pending = DB::table('ims_transactions')->where('status', 'pending_approval')->count();

            return [
                'title' => 'IMS Pending Requests',
                'value' => (string) $pending,
                'sub' => $pending > 0 ? "{$pending} awaiting approval" : 'No pending approvals',
                'tone' => $pending > 0 ? 'yellow' : 'green',
                'route' => 'ims.approvals',
            ];
        }, 'menu.inventory|menu.capacity');
        $add('flight', 'ims_repair', function () {
            $waiting = DB::table('ims_repair_waiting')->whereNull('deleted_at')->count();
            $inProgress = DB::table('ims_repair_in_progress')->whereNull('deleted_at')->count();
            $totalRepair = $waiting + $inProgress;

            return [
                'title' => 'IMS In-Repair',
                'value' => (string) $totalRepair,
                'sub' => $totalRepair > 0 ? "{$waiting} waiting · {$inProgress} in progress" : 'No units in repair',
                'tone' => $totalRepair > 0 ? 'blue' : 'green',
                'route' => 'ims.repairs',
            ];
        }, 'menu.inventory|menu.capacity');
        $add('flight', 'ict', function () {
            $open = DB::table('ict_findings')->whereRaw("LOWER(status) <> 'closed'")->count();

            return ['title' => 'ICT Findings', 'value' => (string) $open, 'sub' => "{$open} open of ".DB::table('ict_findings')->count().' total', 'tone' => $open ? 'yellow' : 'green', 'route' => 'modules.inspection.ict-findings'];
        }, 'menu.ict');
        $add('flight', 'overdue', function () {
            $open = DB::table('nsrdi_overdues')->whereRaw("LOWER(COALESCE(status, 'open')) != ?", ['closed'])->count();

            return ['title' => 'NSRDI Overdue', 'value' => (string) $open, 'sub' => $open ? "{$open} unresolved" : 'All closed', 'tone' => $open ? 'red' : 'green', 'route' => 'modules.nsrdi-overdue'];
        }, 'menu.nsrdi');
        $add('flight', 'stretcher', function () {
            $inUse = DB::table('stretchers')->where('status', 'IN_USE')->count();
            $requested = DB::table('stretcher_transactions')->where('status', 'REQUESTED')->count();
            $total = DB::table('stretchers')->count();

            return [
                'title' => 'Stretcher Medevac',
                'value' => (string) ($inUse + $requested),
                'sub' => $requested ? "$requested requested · $inUse / $total in use" : "$inUse / $total units in use",
                'tone' => ($inUse || $requested) ? 'yellow' : 'green',
                'route' => 'modules.stretcher.index',
            ];
        }, 'menu.production');

        // ── People & compliance ──
        $add('people', 'compliance', function () use ($period, $stations, $tone) {
            $r = app(ComplianceReport::class)->build($period->from, $period->to, $stations)['total'];

            return ['title' => 'Briefing · Attlist · 5R', 'value' => $r['percent'] !== null ? $r['percent'].'%' : '–', 'sub' => "{$r['complete']} / {$r['expected']} reports complete", 'tone' => $tone($r['percent']), 'route' => 'compliance.daily'];
        }, 'compliance.view');
        $add('people', 'accuracy', function () use ($from, $to, $station, $tone) {
            $q = $station(DB::table('document_accuracy')->whereDate('work_date', '>=', $from)->whereDate('work_date', '<=', $to), 'station');
            $rep = (int) (clone $q)->selectRaw('COALESCE(SUM(cml_reported + nsrdi_reported),0) n')->value('n');
            $miss = (int) (clone $q)->selectRaw('COALESCE(SUM(cml_missed + nsrdi_missed),0) n')->value('n');
            $p = $rep ? round(($rep - $miss) / $rep * 100, 1) : null;

            return ['title' => 'Document Accuracy', 'value' => $p !== null ? $p.'%' : '–', 'sub' => $miss ? "$miss missed documents" : 'All documented', 'tone' => $tone($p), 'route' => 'reports.document-accuracy'];
        }, 'kpi.view');
        $add('people', 'attendance', function () use ($period, $stations) {
            $r = app(AttendanceScorer::class)->build($period->from->copy()->startOfMonth(), $period->from->copy()->endOfMonth(), $stations);
            $s = $r['summary'];
            $attention = ($s['flags']['sering_terlambat'] ?? 0) + ($s['flags']['banyak_sakit'] ?? 0) + ($s['flags']['banyak_cuti'] ?? 0) + ($s['flags']['alpa'] ?? 0);

            return ['title' => 'Attendance & Discipline', 'value' => (string) $attention, 'sub' => $attention ? "$attention attention · {$s['people']} employees" : "Normal · {$s['people']} employees", 'tone' => $attention ? 'yellow' : 'green', 'route' => 'attendance.index'];
        }, 'attendance.view');
        $add('people', 'employees', function () use ($stations) {
            $e = Employee::query()->when($stations, fn ($q) => $q->whereIn('station', $stations))->get();
            $contract = $e->filter(fn ($x) => in_array($x->contractStatus(), [ExpiryStatus::YELLOW, ExpiryStatus::RED, ExpiryStatus::EXPIRED], true))->count();
            $passport = $e->filter(fn ($x) => in_array($x->passportStatus(), [ExpiryStatus::YELLOW, ExpiryStatus::RED, ExpiryStatus::EXPIRED], true))->count();
            $pas = RegistryRecord::where('module', 'pas')->whereNotNull('due_date')->get()->filter(fn ($r) => in_array($r->expiryStatus(), [ExpiryStatus::YELLOW, ExpiryStatus::RED, ExpiryStatus::EXPIRED], true))->count();
            $total = $contract + $passport + $pas;

            return ['title' => 'Employees & Documents', 'value' => number_format($e->count()), 'sub' => $total ? "$contract contract · $passport passport · $pas PAS expiring" : 'All documents valid', 'tone' => $total ? 'yellow' : 'green', 'route' => 'hr.employees'];
        }, 'hr.view');
        $add('people', 'training', function () use ($stations) {
            $q = EmployeeTraining::query()->when($stations, fn ($sq) => $sq->whereIn('station', $stations));
            $total = (clone $q)->count();
            $valid = (clone $q)->where('status', 'valid')->count();
            $expired = (clone $q)->where('status', 'expired')->count();
            $expiring = (clone $q)->where('status', 'expiring_soon')->count();
            $rate = $total > 0 ? round(($valid / $total) * 100, 1) : null;
            $attn = $expired + $expiring;

            return [
                'title' => 'Training & Qualification',
                'value' => $rate !== null ? "{$rate}%" : '–',
                'sub' => $attn > 0
                    ? "{$expired} expired · {$expiring} expiring"
                    : ($total > 0 ? "{$valid} of {$total} valid" : 'No data'),
                'tone' => $expired > 0 ? 'red' : ($expiring > 0 ? 'yellow' : ($total > 0 ? 'green' : 'none')),
                'route' => 'hr.training',
            ];
        }, 'hr.view');

        // ── Asset & inventory ──
        $add('assets', 'assets', function () {
            $assets = Asset::all();
            $out = AssetAssignment::whereNull('returned_at')->get();
            $late = $out->filter(fn ($a) => $a->isOverdue())->count();
            $available = $assets->sum(fn ($a) => $a->unitsAvailable((int) $out->where('asset_id', $a->id)->sum('qty')));

            return ['title' => 'Asset Management', 'value' => number_format($available), 'sub' => number_format($available).' / '.number_format($assets->sum('qty_total')).' available'.($late ? " · $late overdue" : ''), 'tone' => $late ? 'red' : 'green', 'route' => 'assets.index'];
        }, 'asset.view');
        $add('assets', 'ims', function () {
            $items = DB::table('ims_items')->where('is_active', 1)->count();
            $totalQty = (float) DB::table('ims_stocks')->sum('qty_on_hand');

            return ['title' => 'Inventory (IMS)', 'value' => number_format($items), 'sub' => number_format($totalQty).' warehouse stock units', 'tone' => 'none', 'route' => 'ims.catalog'];
        }, 'menu.inventory');
        $add('assets', 'documents', fn () => ['title' => 'Document Center', 'value' => number_format(Document::count()), 'sub' => 'CMPM, SOP, templates, regulations', 'tone' => 'none', 'route' => 'documents.index']);
        $add('assets', 'aircraft', fn () => ['title' => 'Aircraft Master', 'value' => number_format(Aircraft::count()), 'sub' => number_format(Aircraft::whereNotNull('wg')->count()).' assigned to WG', 'tone' => 'none', 'route' => 'master.aircraft']);

        // ── Data & system ──
        $add('system', 'synclog', function () use ($user) {
            if (! $user->hasAnyRole([RoleHelper::SUPER_ADMIN, ...RoleHelper::COD_DESK])) {
                return null;
            }
            $open = SheetSyncLog::whereIn('event', ['failed', 'conflict'])->whereNull('resolved_at')->count();
            $healed = SheetSyncLog::where('event', 'healed')->where('resolved_at', '>=', now()->subDay())->count();

            return ['title' => 'GSS Sync', 'value' => (string) $open, 'sub' => $open ? 'Conflicts / write failures pending' : ($healed ? "$healed healed today" : 'All normal'), 'tone' => $open ? 'yellow' : 'green', 'route' => 'sync.log'];
        });
        $add('system', 'sources', function () {
            $keys = collect(config('sources.sources'))->filter(fn ($s) => isset($s['handler']))->keys();
            $rows = SyncSetting::whereIn('key', $keys)->get();
            $failed = $rows->where('last_status', 'failed')->count();
            $never = $keys->count() - $rows->whereNotNull('last_synced_at')->count();
            $oldest = $rows->whereNotNull('last_synced_at')->min('last_synced_at');

            return ['title' => 'Data Sources', 'value' => $failed ? "$failed failed" : 'Healthy', 'sub' => $never ? "$never unsynced sources" : ($oldest ? 'Oldest '.Carbon::parse($oldest)->diffForHumans() : 'All synced'), 'tone' => $failed ? 'red' : ($never ? 'yellow' : 'green'), 'route' => 'sources.index'];
        }, 'sources.view');

        return collect(self::GROUPS)->mapWithKeys(fn ($label, $g) => [$g => $tiles[$g] ?? []])->filter()->all();
    }
}
