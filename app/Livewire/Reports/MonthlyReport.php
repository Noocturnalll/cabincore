<?php

namespace App\Livewire\Reports;

use App\Services\Kpi\KpiScorecard;
use App\Services\Reports\ReportDateResolver;
use App\Support\DashboardScope;
use Livewire\Attributes\Url;
use Livewire\Component;

class MonthlyReport extends Component
{
    #[Url(as: 'mr_p')]
    public string $periodMode = 'month';

    #[Url(as: 'mr_y')]
    public int $year = 0;

    #[Url(as: 'mr_m')]
    public int $month = 0;

    #[Url(as: 'mr_q')]
    public int $quarter = 0;

    #[Url(as: 'sec')]
    public string $activeSection = 'all';

    public function mount(): void
    {
        if (! in_array($this->periodMode, ['month', 'quarter', 'year'], true)) {
            $this->periodMode = 'month';
        }
        $fallbackY = request()->routeIs('reports.monthly') ? (int) request()->query('y', 0) : 0;
        $fallbackM = request()->routeIs('reports.monthly') ? (int) request()->query('m', 0) : 0;
        if ($this->year <= 0 && ($this->month < 1 || $this->month > 12) && $fallbackY <= 0 && ($fallbackM < 1 || $fallbackM > 12)) {
            $default = app(ReportDateResolver::class)->resolveDefaultMonth(['wo', 'dmi', 'nsrdi_cbm', 'cleaning']);
            $this->year = $default['year'];
            $this->month = $default['month'];
        } else {
            if ($this->year <= 0) {
                $this->year = $fallbackY > 0 ? $fallbackY : (int) now()->year;
            }
            if ($this->month < 1 || $this->month > 12) {
                $this->month = ($fallbackM >= 1 && $fallbackM <= 12) ? $fallbackM : (int) now()->month;
            }
        }
        if ($this->quarter < 1 || $this->quarter > 4) {
            $this->quarter = (int) ceil($this->month / 3);
        }
    }

    public function setPeriodMode(string $mode): void
    {
        $this->periodMode = in_array($mode, ['month', 'quarter', 'year'], true) ? $mode : 'month';
    }

    public function setSection(string $section): void
    {
        $this->activeSection = $section;
    }

    public function render(KpiScorecard $scorecardService)
    {
        $user = auth()->user();
        $scope = DashboardScope::for($user);
        $allowedSections = KpiScorecard::sectionsFor($user);

        $report = $scorecardService->buildPeriodReport(
            $this->periodMode,
            $this->year,
            $this->month,
            $this->quarter,
            $scope->stations,
            $allowedSections,
        );

        return view('livewire.reports.monthly-report', [
            'report' => $report,
            'stationsScope' => $scope->stations,
        ])->layout('components.layouts.app', [
            'title' => 'Performance Report — '.$report['period_label'],
        ]);
    }
}

