<?php

namespace App\Livewire\Reports;

use App\Services\Kpi\KpiScorecard;
use App\Support\DashboardScope;
use Livewire\Attributes\Url;
use Livewire\Component;

class MonthlyReport extends Component
{
    #[Url(as: 'y')]
    public int $year = 0;

    #[Url(as: 'm')]
    public int $month = 0;

    #[Url(as: 'sec')]
    public string $activeSection = 'all';

    public function mount(): void
    {
        if ($this->year <= 0) {
            $this->year = (int) now()->year;
        }
        if ($this->month < 1 || $this->month > 12) {
            $this->month = (int) now()->month;
        }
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

        $report = $scorecardService->buildMonthlyReport(
            $this->year,
            $this->month,
            $scope->stations,
            $allowedSections,
        );

        return view('livewire.reports.monthly-report', [
            'report' => $report,
            'stationsScope' => $scope->stations,
        ])->layout('components.layouts.app', [
            'title' => 'Monthly KPI Report — '.$report['month_label'],
        ]);
    }
}
