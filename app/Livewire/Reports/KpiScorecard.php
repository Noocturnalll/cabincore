<?php

namespace App\Livewire\Reports;

use App\Exports\KpiScorecardExport;
use App\Models\KpiDefinition;
use App\Services\Auth\ModulePermissionService;
use App\Services\Kpi\KpiScorecard as Scorecard;
use App\Services\Reports\ReportDateResolver;
use App\Support\DashboardScope;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

/** Monthly KPI scorecard, laid out like the Cabin Maintenance KPI report to the directors. */
class KpiScorecard extends Component
{
    #[Url(as: 'y')]
    public int $year = 0;

    #[Url(as: 'm')]
    public int $month = 0;

    /** KPI being edited (target, and the monthly values of a manual KPI) */
    public ?string $editKey = null;

    public string $editTarget = '';

    /** @var array<int, string> month => value */
    public array $editValues = [];

    public function mount(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'kpi_dashboard');
        if ($this->year <= 0 && ($this->month < 1 || $this->month > 12)) {
            $default = app(ReportDateResolver::class)->resolveDefaultMonth(['wo', 'dmi', 'nsrdi_cbm', 'cleaning']);
            $this->year = $default['year'];
            $this->month = $default['month'];
        } else {
            $this->year = $this->year ?: (int) now()->year;
            $this->month = ($this->month >= 1 && $this->month <= 12) ? $this->month : (int) now()->month;
        }
    }

    public function moveYear(int $step): void
    {
        $this->year += $step;
    }

    public function edit(string $key): void
    {
        abort_unless(Scorecard::canEdit(auth()->user()), 403);
        $def = KpiDefinition::kpisMap()[$key] ?? config("kpi_scorecard.kpis.$key");
        if (! $def) {
            return;
        }
        $this->editKey = $key;
        $this->editTarget = (string) (DB::table('kpi_targets')->where(['kpi_key' => $key, 'year' => $this->year])->value('target') ?? $def['target']);
        $values = DB::table('kpi_manual_values')->where(['kpi_key' => $key, 'year' => $this->year])->pluck('value', 'month');
        $this->editValues = [];
        for ($m = 1; $m <= 12; $m++) {
            $this->editValues[$m] = isset($values[$m]) ? rtrim(rtrim((string) $values[$m], '0'), '.') : '';
        }
    }

    public function cancelEdit(): void
    {
        $this->reset(['editKey', 'editTarget', 'editValues']);
    }

    public function saveEdit(): void
    {
        abort_unless(Scorecard::canEdit(auth()->user()), 403);
        $def = $this->editKey ? (KpiDefinition::kpisMap()[$this->editKey] ?? config("kpi_scorecard.kpis.{$this->editKey}")) : null;
        if (! $def) {
            return;
        }
        $this->validate([
            'editTarget' => ['required', 'numeric', 'min:0'],
            'editValues.*' => ['nullable', 'numeric', 'min:0'],
        ], [], ['editTarget' => 'target', 'editValues.*' => 'value']);

        DB::table('kpi_targets')->updateOrInsert(
            ['kpi_key' => $this->editKey, 'year' => $this->year],
            ['target' => (float) $this->editTarget, 'updated_at' => now(), 'created_at' => now()]
        );

        if ($def['source'] === 'manual') {
            foreach ($this->editValues as $m => $v) {
                $where = ['kpi_key' => $this->editKey, 'year' => $this->year, 'month' => (int) $m];
                if ($v === '' || $v === null) {
                    DB::table('kpi_manual_values')->where($where)->delete();
                } else {
                    DB::table('kpi_manual_values')->updateOrInsert($where, ['value' => (float) $v, 'updated_by' => auth()->id(), 'updated_at' => now(), 'created_at' => now()]);
                }
            }
        }

        Scorecard::forgetCache();
        $this->cancelEdit();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'KPI disimpan.']);
    }

    private function data(): array
    {
        $user = auth()->user();

        return app(Scorecard::class)->build($this->year, Scorecard::sectionsFor($user), DashboardScope::for($user)->stations);
    }

    public function exportExcel()
    {
        return Excel::download(new KpiScorecardExport($this->data(), $this->year), "KPI Scorecard {$this->year}.xlsx");
    }

    public function render()
    {
        $data = $this->data();
        $hits = $misses = 0;
        foreach ($data as $section) {
            foreach ($section['kpis'] as $kpi) {
                $status = $kpi['months'][$this->month]['status'] ?? null;
                $hits += $status === 'HITS' ? 1 : 0;
                $misses += $status === 'MISSES' ? 1 : 0;
            }
        }

        return view('livewire.reports.kpi-scorecard', [
            'data' => $data,
            'hits' => $hits,
            'misses' => $misses,
            'canEdit' => Scorecard::canEdit(auth()->user()),
            'editDef' => $this->editKey ? config("kpi_scorecard.kpis.{$this->editKey}") : null,
            'monthNames' => ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        ])->layout('components.layouts.app', ['title' => 'KPI Scorecard']);
    }
}
