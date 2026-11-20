<?php

namespace App\Livewire;

use App\Models\DjaNsrdiR00;
use App\Models\Document;
use App\Models\RosterEntry;
use App\Models\SpecialistProject;
use App\Models\ToolEquipment;
use App\Models\TransitCheck;
use App\Services\Kpi\DivisionStatus;
use App\Services\Kpi\RoleOverview;
use App\Services\Kpi\WeeklyProduction;
use App\Services\Roster\RosterManpowerService;
use App\Services\Roster\RosterScheduleRequestService;
use App\Support\DashboardScope;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

/** First tab of the dashboard: the division status, the KPIs the role answers for, and this week's production. */
class Overview extends Component
{
    /** KPI cards: this month or year to date */
    public string $kpiView = 'month';

    /** production card: document and AOC */
    public string $doc = 'NSRDI';

    public string $aoc = 'ALL';

    /** status block: division, period, a day inside the period, and document */
    public string $statusDivision = '';

    public string $statusPeriod = 'day';

    public string $statusDate = '';

    public string $statusDoc = 'ALL';

    public function setKpiView(string $view): void
    {
        $this->kpiView = $view === 'ytd' ? 'ytd' : 'month';
    }

    public function setDoc(string $doc): void
    {
        $this->doc = in_array($doc, WeeklyProduction::DOCS, true) ? $doc : 'NSRDI';
    }

    public function setAoc(string $aoc): void
    {
        $this->aoc = in_array($aoc, WeeklyProduction::AOCS, true) ? $aoc : 'ALL';
    }

    public function setStatusDivision(string $division): void
    {
        $this->statusDivision = in_array($division, DivisionStatus::divisionsFor(auth()->user()), true) ? $division : '';
        $this->statusDoc = 'ALL';
    }

    public function setStatusPeriod(string $period): void
    {
        $this->statusPeriod = in_array($period, ['day', 'week', 'month'], true) ? $period : 'day';
    }

    public function setStatusDoc(string $doc): void
    {
        $this->statusDoc = in_array($doc, ['ALL', 'WO', 'DMI', 'NSRDI'], true) ? $doc : 'ALL';
    }

    public function moveStatus(int $steps): void
    {
        $d = $this->anchor();
        $next = match ($this->statusPeriod) {
            'week' => $d->addWeeks($steps),
            'month' => $d->startOfMonth()->addMonthsNoOverflow($steps),
            default => $d->addDays($steps),
        };
        $this->statusDate = $next->toDateString();
    }

    public function statusToday(): void
    {
        $this->statusDate = '';
    }

    private function anchor(): Carbon
    {
        return $this->statusDate !== '' ? Carbon::parse($this->statusDate) : DivisionStatus::defaultAnchor();
    }

    public function render(
        RoleOverview $overview,
        DivisionStatus $divisionStatus,
        RosterManpowerService $manpowerService,
        RosterScheduleRequestService $requestService
    ) {
        $user = auth()->user();
        $data = $overview->build($user);
        $doc = in_array($this->doc, WeeklyProduction::DOCS, true) ? $this->doc : 'NSRDI';
        $aoc = in_array($this->aoc, WeeklyProduction::AOCS, true) ? $this->aoc : 'ALL';

        $week = $data['production'][$doc] ?? null;
        $picked = $week ? ($aoc === 'ALL' ? $week['total'] : $week['aocs'][$aoc]) : null;

        $workforceWidget = null;
        if ($user !== null && $user->canAny([
            'kpi.view', 'hr.view', 'attendance.view', 'workforce.request', 'workforce.approve',
            'menu.production', 'menu.painting', 'menu.cleaning',
        ])) {
            $today = now()->toDateString();
            $hasToday = RosterEntry::whereDate('work_date', $today)->exists();
            $latest = $hasToday ? $today : RosterEntry::max('work_date');
            $wfDate = $latest ? Carbon::parse($latest)->toDateString() : $today;

            $scopeStations = DashboardScope::for($user)->stations;
            $wfStation = is_array($scopeStations) && count($scopeStations) === 1
                ? strtoupper(trim((string) $scopeStations[0]))
                : (! $user->can('registry.view_all') && $user->station ? strtoupper(trim((string) $user->station)) : null);

            $wfDaily = $manpowerService->dailySummary($wfDate, $wfStation);
            $wfCross = $requestService->crossModuleSummary($wfDate, $wfStation);
            $wfAlerts = $manpowerService->unrecordedRosterAlerts($wfDate, $wfDate, $wfStation, capAtToday: false);
            $wfLeave = $manpowerService->leaveAndSickSummary($wfDate, $wfDate, $wfStation);

            $workforceWidget = [
                'date' => $wfDate,
                'station' => $wfStation,
                'working' => (int) ($wfDaily['kpis']['working'] ?? 0),
                'training' => (int) ($wfDaily['kpis']['training'] ?? 0),
                'spd' => (int) ($wfDaily['kpis']['spd'] ?? 0),
                'assessment' => (int) ($wfDaily['kpis']['assessment'] ?? 0),
                'pending_requests' => (int) ($wfCross['total_pending'] ?? 0),
                'unresolved_alerts' => (int) ($wfAlerts['summary']['unresolved'] ?? 0),
                'cuti' => (int) ($wfLeave['cuti_count'] ?? 0),
                'sakit' => (int) ($wfLeave['sakit_count'] ?? 0),
            ];
        }

        $supportWidget = null;
        if (Schema::hasTable('dja_nsrdi_r00s')) {
            $r00Total = DjaNsrdiR00::count();
            $r00Decided = DjaNsrdiR00::whereIn('readiness_status', ['OK', 'NOT OK'])->count();
            $r00Rate = $r00Decided > 0
                ? round((DjaNsrdiR00::where('readiness_status', 'OK')->count() / $r00Decided) * 100)
                : 0;

            $supportWidget = [
                'r00_total' => $r00Total,
                'r00_rate' => $r00Rate,
                'transit_total' => Schema::hasTable('transit_checks') ? TransitCheck::count() : 0,
                'specialist_active' => Schema::hasTable('specialist_projects') ? SpecialistProject::where('status', 'On Progress')->count() : 0,
                'tools_available' => Schema::hasTable('tools_equipment') ? ToolEquipment::where('status', 'Available')->count() : 0,
                'documents_active' => Schema::hasTable('documents') ? Document::count() : 0,
            ];
        }

        return view('livewire.overview', [
            'data' => $data,
            'week' => $week,
            'picked' => $picked,
            'docName' => $doc,
            'aocPick' => $aoc,
            'chart' => $week ? $this->chart($week, $doc, $aoc) : null,
            'docs' => WeeklyProduction::DOCS,
            'aocs' => WeeklyProduction::AOCS,
            'workforceWidget' => $workforceWidget,
            'supportWidget' => $supportWidget,
        ] + $this->status($divisionStatus, DashboardScope::for($user)->stations));
    }

    /** The status block: numbers of the chosen period, the previous period for comparison, and its charts. */
    private function status(DivisionStatus $service, ?array $stations): array
    {
        $divisions = DivisionStatus::divisionsFor(auth()->user());
        if ($divisions === []) {
            return ['status' => null, 'divisions' => []];
        }
        $division = in_array($this->statusDivision, $divisions, true) ? $this->statusDivision : $divisions[0];
        $period = in_array($this->statusPeriod, ['day', 'week', 'month'], true) ? $this->statusPeriod : 'day';
        $anchor = $this->anchor();

        $now = $service->build($division, $period, $anchor, $stations);
        $before = $service->build($division, $period, DivisionStatus::previousAnchor($period, $anchor), $stations);

        if ($division === 'cleaning') {
            $view = ['main' => $now['jobs'], 'prev' => $before['jobs']['rate'] ?? null, 'by_aoc' => $now['by_aoc'], 'by_station' => $now['by_station']];
            $charts = [
                $this->stackChart('st-type', 'Jobs per Cleaning Type', $now['by_type'], false),
                $this->stackChart('st-sta', 'Jobs per Station', array_slice($now['by_station'], 0, 15, true), true),
            ];
        } else {
            $doc = array_key_exists($this->statusDoc, $now['docs']) ? $this->statusDoc : 'ALL';
            $cur = $now['docs'][$doc];
            $prev = $before['docs'][$doc];
            $view = ['doc' => $doc, 'docs' => array_keys($now['docs']), 'dja' => $cur['dja'], 'combined' => $cur['combined'],
                'prev_dja' => $prev['dja']['rate'], 'prev_combined' => $prev['combined']['rate'],
                'by_aoc' => $cur['by_aoc'], 'by_station' => $cur['by_station']];
            $label = $doc === 'ALL' ? ($division === 'painting' ? 'NSRDI Painting' : 'WO + DMI + NSRDI') : $doc;
            $charts = [
                $this->stackChart('st-aoc', "DJA per AOC · {$label}", $cur['by_aoc'], false),
                $this->stackChart('st-sta', "DJA per Station · {$label}", array_slice($cur['by_station'], 0, 15, true), true),
            ];
        }

        return [
            'divisions' => $divisions,
            'status' => ['division' => $division, 'period' => $period, 'from' => $now['from'], 'to' => $now['to']] + $view,
            'statusCharts' => $charts,
        ];
    }

    /** Closed and open stacked, per AOC / station / type. */
    private function stackChart(string $id, string $title, array $rows, bool $horizontal): array
    {
        return [
            'id' => $id.'-'.md5(json_encode($rows)), 'title' => $title, 'sub' => 'closed dan open', 'type' => 'bar',
            'stacked' => true, 'horizontal' => $horizontal, 'labels' => array_keys($rows), 'percent' => false, 'legend' => true,
            'datasets' => [
                ['label' => 'Closed', 'data' => array_values(array_column($rows, 'closed')), 'color' => '#34d399'],
                ['label' => 'Open', 'data' => array_values(array_column($rows, 'open')), 'color' => '#ef4444'],
            ],
        ];
    }

    /** All AOC: closed vs capacity per AOC. One AOC: the same per station of that AOC. */
    private function chart(array $week, string $doc, string $aoc): array
    {
        $rows = $aoc === 'ALL'
            ? $week['aocs']
            : array_filter($week['aocs'][$aoc]['stations'], fn ($r) => $r['capacity'] > 0 || $r['deploy'] > 0);

        return [
            'id' => "ov-{$doc}-{$aoc}",
            'title' => $aoc === 'ALL' ? "{$doc} Closed vs Capacity per AOC" : "{$doc} {$aoc} Closed vs Capacity per Station",
            'sub' => 'minggu ini', 'type' => 'bar', 'labels' => array_keys($rows), 'percent' => false, 'legend' => true,
            'datasets' => [
                ['label' => 'Closed', 'data' => array_values(array_map(fn ($r) => $r['closed'], $rows)), 'color' => '#3b82f6'],
                ['label' => 'Capacity', 'data' => array_values(array_map(fn ($r) => $r['capacity'], $rows)), 'color' => '#94a3b8'],
            ],
        ];
    }
}
