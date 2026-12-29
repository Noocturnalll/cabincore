<?php

namespace App\Livewire\Reports;

use App\Services\Auth\ModulePermissionService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Kpi\OperationalInsights;
use App\Services\Kpi\ReportPeriod;
use App\Services\Reports\ReportDateResolver;
use App\Support\DashboardScope;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Pivots per work group, operator, open aging, open reasons, planned vs unplanned, and man hours. */
class Insights extends Component
{
    #[Url]
    public string $kind = 'week';

    #[Url]
    public string $date = '';

    public function mount(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'report_insights');
        if ($this->date === '') {
            $kind = in_array($this->kind, ['day', 'week', 'month'], true) ? $this->kind : 'week';
            $period = ReportPeriod::of($kind, now());
            $this->date = app(ReportDateResolver::class)->resolveDefaultDate(
                ['wo', 'dmi', 'nsrdi_all', 'cml'],
                $period->from,
                $period->to
            );
        }
    }

    public function shift(int $steps): void
    {
        $d = Carbon::parse($this->date);
        $this->date = match ($this->kind) {
            'month' => $d->addMonths($steps)->toDateString(),
            'week' => $d->addWeeks($steps)->toDateString(),
            default => $d->addDays($steps)->toDateString(),
        };
    }

    public function render()
    {
        $kind = in_array($this->kind, ['day', 'week', 'month'], true) ? $this->kind : 'week';
        $period = ReportPeriod::of($kind, Carbon::parse($this->date ?: now()->toDateString()));
        $stations = DashboardScope::for(auth()->user())->stations;
        $data = app(DashboardSummarySyncService::class)->getOrCompute(
            'report_insights',
            [
                'kind' => $kind,
                'date' => $period->from->toDateString(),
                'stations' => $stations,
            ],
            fn (): array => app(OperationalInsights::class)->build($period, $stations),
            180
        );

        return view('livewire.reports.insights', ['data' => $data, 'period' => $period])
            ->layout('components.layouts.app', ['title' => 'Pivot Lanjutan']);
    }
}
