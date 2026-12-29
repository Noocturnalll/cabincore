<?php

namespace App\Livewire\Reports;

use App\Exports\WeeklyProductionExport;
use App\Services\Auth\ModulePermissionService;
use App\Services\Kpi\NsrdiPivotService;
use App\Services\Kpi\WeeklyProduction as WeeklyProductionReport;
use App\Services\Reports\ReportDateResolver;
use App\Support\DashboardScope;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

/** Weekly meeting report: deploy and closed per AOC, actual station and day, against the closed capacity. */
class WeeklyProduction extends Component
{
    #[Url(as: 'doc')]
    public string $doc = 'NSRDI';

    #[Url(as: 'aoc')]
    public string $aoc = 'ALL';

    #[Url(as: 'd')]
    public string $date = '';

    #[Url(as: 'sta')]
    public string $station = '';

    public function mount(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'weekly_production');
        if ($this->date === '') {
            $weekStart = WeeklyProductionReport::weekStart(now());
            $this->date = app(ReportDateResolver::class)->resolveDefaultDate(
                ['nsrdi_all', 'wo', 'dmi'],
                $weekStart,
                $weekStart->copy()->addDays(6)
            );
        }
    }

    public function move(int $weeks): void
    {
        $this->date = Carbon::parse($this->date ?: now())->addWeeks($weeks)->toDateString();
    }

    public function thisWeek(): void
    {
        $this->date = now()->toDateString();
    }

    public function setDoc(string $doc): void
    {
        $this->doc = in_array($doc, WeeklyProductionReport::DOCS, true) ? $doc : 'NSRDI';
    }

    public function setAoc(string $aoc): void
    {
        $this->aoc = in_array($aoc, WeeklyProductionReport::AOCS, true) ? $aoc : 'ALL';
    }

    public function setStation(string $station): void
    {
        $this->station = strtoupper(trim($station));
    }

    /** Stations the user may see (null = all). */
    private function scope(): ?array
    {
        return DashboardScope::for(auth()->user())->stations;
    }

    /** The stations used for the numbers: the picked station tab, when it is inside the user's scope and the 18 stations. */
    private function stations(): ?array
    {
        $scope = $this->scope();
        if ($this->station !== '' && in_array($this->station, $this->stationTabs(), true)) {
            return [$this->station];
        }

        return $scope;
    }

    /** @return array<int, string> station tabs: the 18 standard stations inside the user's scope */
    private function stationTabs(): array
    {
        return NsrdiPivotService::masterStations($this->scope());
    }

    public function exportExcel()
    {
        $service = app(WeeklyProductionReport::class);
        $date = Carbon::parse($this->date ?: now());
        $weeks = [];
        foreach (WeeklyProductionReport::DOCS as $doc) {
            $weeks[$doc] = $service->build($doc, $date, $this->stations());
        }
        $from = $weeks['NSRDI']['from'];

        return Excel::download(new WeeklyProductionExport($weeks), "Weekly Production {$from}.xlsx");
    }

    public function render(WeeklyProductionReport $service)
    {
        $doc = in_array($this->doc, WeeklyProductionReport::DOCS, true) ? $this->doc : 'NSRDI';
        $aoc = in_array($this->aoc, WeeklyProductionReport::AOCS, true) ? $this->aoc : 'ALL';
        $date = Carbon::parse($this->date ?: now());
        $week = $service->build($doc, $date, $this->stations());
        $stationTabs = $this->stationTabs();
        $stationPick = in_array($this->station, $stationTabs, true) ? $this->station : '';

        return view('livewire.reports.weekly-production', [
            'week' => $week,
            'docName' => $doc,
            'aocPick' => $aoc,
            'notes' => $service->notes($week),
            'charts' => $this->charts($week, $aoc),
            'docs' => WeeklyProductionReport::DOCS,
            'aocs' => WeeklyProductionReport::AOCS,
            'stationTabs' => $stationTabs,
            'stationPick' => $stationPick,
        ])->layout('components.layouts.app', ['title' => 'Weekly Production']);
    }

    /** Chart configs for the kd-chart component. */
    private function charts(array $week, string $aoc): array
    {
        $colorOf = fn (?float $p) => $p === null ? '#A09FAB' : ($p >= 95 ? '#3DDC97' : ($p >= 80 ? '#FFB84D' : '#FF6B6B'));

        $aocs = $week['aocs'];
        $byAoc = [
            'id' => 'wp-aoc', 'title' => 'Closed vs Capacity per AOC', 'sub' => 'jumlah dokumen satu minggu', 'type' => 'bar',
            'labels' => array_keys($aocs), 'percent' => false, 'legend' => true,
            'datasets' => [
                ['label' => 'Closed', 'data' => array_values(array_map(fn ($a) => $a['closed'], $aocs)), 'color' => '#5B7FFF'],
                ['label' => 'Capacity', 'data' => array_values(array_map(fn ($a) => $a['capacity'], $aocs)), 'color' => '#A09FAB'],
            ],
        ];

        $scope = $aoc === 'ALL' ? $week['total'] : $aocs[$aoc];
        $labels = array_map(fn ($d) => Carbon::parse($d)->format('d M'), $week['days']);
        $daily = [
            'id' => 'wp-daily', 'title' => 'Daily Deploy vs Closed', 'sub' => $aoc === 'ALL' ? 'semua AOC' : $aoc, 'type' => 'line',
            'labels' => $labels, 'percent' => false, 'legend' => true,
            'datasets' => [
                ['label' => 'Deploy', 'data' => array_values(array_map(fn ($d) => $d['deploy'], $scope['days'])), 'color' => '#A09FAB'],
                ['label' => 'Closed', 'data' => array_values(array_map(fn ($d) => $d['closed'], $scope['days'])), 'color' => '#5B7FFF'],
            ],
        ];

        $stations = [];
        foreach ($aoc === 'ALL' ? $aocs : [$aoc => $aocs[$aoc]] as $a) {
            foreach ($a['stations'] as $sta => $r) {
                $stations[$sta]['closed'] = ($stations[$sta]['closed'] ?? 0) + $r['closed'];
                $stations[$sta]['capacity'] = ($stations[$sta]['capacity'] ?? 0) + $r['capacity'];
            }
        }
        $stations = array_filter($stations, fn ($s) => $s['capacity'] > 0);
        $pct = array_map(fn ($s) => round($s['closed'] / $s['capacity'] * 100, 1), $stations);
        arsort($pct);
        $byStation = [
            'id' => 'wp-station', 'title' => 'Achievement per Station', 'sub' => 'closed dibanding kapasitas', 'type' => 'bar', 'horizontal' => true,
            'labels' => array_keys($pct), 'percent' => true, 'legend' => false,
            'datasets' => [[
                'label' => 'Achievement', 'data' => array_values($pct),
                'colors' => array_values(array_map($colorOf, $pct)),
                'extra' => array_values(array_map(fn ($sta) => "{$stations[$sta]['closed']} / {$stations[$sta]['capacity']}", array_keys($pct))),
            ]],
        ];

        return [$byAoc, $daily, $byStation];
    }
}
