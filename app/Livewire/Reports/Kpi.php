<?php

namespace App\Livewire\Reports;

use App\Services\Kpi\ManHourService;
use App\Services\Kpi\NsrdiPivotService;
use App\Services\Kpi\ReportPeriod;
use App\Services\Reports\ReportDateResolver;
use App\Support\CmlKind;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/** KPI per period (day / week Thu-Wed / month): output per module and man hours against capacity. */
class Kpi extends Component
{
    public string $kind = 'week';

    public string $date = '';

    public function mount(): void
    {
        $week = ReportPeriod::week(now());
        $this->date = app(ReportDateResolver::class)->resolveDefaultDate(
            ['wo', 'dmi', 'nsrdi_all', 'cml', 'cleaning'],
            $week->from,
            $week->to
        );
    }

    public function setKind(string $kind): void
    {
        $this->kind = in_array($kind, ['day', 'week', 'month'], true) ? $kind : 'week';
    }

    public function shift(int $steps): void
    {
        $d = Carbon::parse($this->date);
        $next = match ($this->kind) {
            'day' => $d->addDays($steps),
            'week' => $d->addWeeks($steps),
            default => $d->addMonthsNoOverflow($steps),
        };
        $this->date = $next->toDateString();
    }

    private function output(ReportPeriod $period): array
    {
        $from = $period->from->toDateString();
        $to = $period->to->toDateString();
        $tables = [
            'WO' => ['wo_logs', 'date'],
            'DMI' => ['dmi_logs', 'date'],
            'NSRDI' => ['nsrdi_logs', 'plan_date'],
            'CML' => ['cml_logs', 'date'],
            'Aircraft Cleaning' => ['aircraft_cleanings', 'date'],
        ];

        $allowedStations = NsrdiPivotService::masterStations();
        $rows = [];
        foreach ($tables as $label => [$table, $col]) {
            if (in_array($table, ['wo_logs', 'dmi_logs', 'nsrdi_logs'], true)) {
                $staExpr = "UPPER(COALESCE(NULLIF(TRIM({$table}.act_station), ''), NULLIF(TRIM({$table}.plan_station), ''), NULLIF(TRIM(d.station), '')))";
                $dateExpr = $table === 'nsrdi_logs'
                    ? "COALESCE({$table}.plan_date, {$table}.report_date)"
                    : "{$table}.{$col}";
                $base = DB::table($table)
                    ->leftJoin('daily_job_assignments as d', 'd.id', '=', "{$table}.dja_id")
                    ->where(fn ($q) => $q->whereNull("{$table}.dja_id")->orWhereNull('d.deleted_at'))
                    ->whereRaw("DATE({$dateExpr}) >= ? AND DATE({$dateExpr}) <= ?", [$from, $to])
                    ->where(function ($q) use ($table) {
                        $q->whereNull("{$table}.hold_reason_category")
                            ->orWhereRaw("UPPER(TRIM({$table}.hold_reason_category)) <> 'IRR'");
                    })
                    ->when($table !== 'dmi_logs', function ($q) use ($table) {
                        $q->where(function ($sq) use ($table) {
                            $sq->whereNull("{$table}.code_open")
                                ->orWhereRaw("UPPER(TRIM({$table}.code_open)) <> 'IRR'");
                        });
                    })
                    ->whereIn(DB::raw($staExpr), $allowedStations);
                $total = (clone $base)->count();
                $closed = (clone $base)->whereRaw("LOWER(COALESCE({$table}.status, '')) IN ('closed', 'selesai')")->count();
            } else {
                $base = DB::table($table)->whereRaw("DATE({$col}) >= ? AND DATE({$col}) <= ?", [$from, $to]);
                if ($table === 'cml_logs') {
                    $base->whereIn('kind', CmlKind::CML_CALC_KINDS);
                }
                $total = (clone $base)->count();
                $closed = (clone $base)->whereRaw("LOWER(COALESCE(status, '')) IN ('closed', 'selesai')")->count();
            }
            $rows[] = ['label' => $label, 'total' => $total, 'closed' => $closed, 'open' => $total - $closed, 'rate' => $total ? round($closed / $total * 100) : null];
        }

        return $rows;
    }

    public function render()
    {
        $period = ReportPeriod::of($this->kind, Carbon::parse($this->date ?: now()));
        $manHourService = app(ManHourService::class);

        return view('livewire.reports.kpi', [
            'period' => $period,
            'manHours' => $manHourService->summary($period),
            'unitCapacity' => $manHourService->unitWorkCapacity($period),
            'output' => $this->output($period),
        ])->layout('components.layouts.app', ['title' => 'KPI & Man Hours']);
    }
}
