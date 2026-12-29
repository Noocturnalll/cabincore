<?php

namespace App\Livewire\Reports;

use App\Helpers\RoleHelper;
use App\Models\CbmStation;
use App\Models\LgtRecord;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use App\Services\Auth\StationScopeService;
use App\Services\Kpi\ReportPeriod;
use App\Services\Reports\ReportDateResolver;
use Carbon\Carbon;
use Livewire\Component;

/**
 * Long ground time monitoring: tasks planned during LGT, how many were conducted (CLOSED) and cancelled, for the
 * CBM team and the AIEC (cleaning) team. Weeks run Monday - Sunday here, like the LGT workbook (W41 = 6-12 Oct).
 */
class Lgt extends Component
{
    public string $kind = 'week';

    public string $date = '';

    public function mount(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'report_lgt');
        $week = ReportPeriod::week(now(), Carbon::MONDAY);
        $this->date = app(ReportDateResolver::class)->resolveDefaultDate(['lgt'], $week->from, $week->to);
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

    public function render()
    {
        $period = ReportPeriod::of($this->kind, Carbon::parse($this->date ?: now()), Carbon::MONDAY);
        $allowed = $this->allowedStations();

        $records = LgtRecord::query()
            ->whereDate('work_date', '>=', $period->from->toDateString())->whereDate('work_date', '<=', $period->to->toDateString())
            ->when($allowed !== null, fn ($q) => $q->whereIn('station', $allowed))
            ->get(['station', 'cbm_status', 'aiec_status', 'reason']);

        $count = fn ($rows, string $field, string $status) => $rows->where($field, $status)->count();
        $stations = $records->groupBy('station')->map(function ($rows, $station) use ($count) {
            $row = ['station' => $station];
            foreach (['cbm' => 'cbm_status', 'aiec' => 'aiec_status'] as $team => $field) {
                $total = $rows->whereNotNull($field)->count();
                $done = $count($rows, $field, 'CLOSED');
                $row[$team] = [
                    'total' => $total, 'done' => $done, 'cancel' => $count($rows, $field, 'CANCEL'), 'open' => $count($rows, $field, 'OPEN'),
                    'percent' => $total ? round($done / $total * 100, 1) : null,
                ];
            }

            return $row;
        })->sortByDesc(fn ($r) => $r['cbm']['total'])->values();

        $totals = [];
        foreach (['cbm', 'aiec'] as $team) {
            $t = ['total' => $stations->sum("$team.total"), 'done' => $stations->sum("$team.done"), 'cancel' => $stations->sum("$team.cancel"), 'open' => $stations->sum("$team.open")];
            $t['percent'] = $t['total'] ? round($t['done'] / $t['total'] * 100, 1) : null;
            $totals[$team] = $t;
        }

        $reasons = $records->where('cbm_status', 'CANCEL')->pluck('reason')->filter()->map(fn ($r) => mb_strtoupper(trim($r)))->countBy()->sortDesc()->take(8);

        return view('livewire.reports.lgt', compact('period', 'stations', 'totals', 'reasons'))
            ->layout('components.layouts.app', ['title' => 'LGT Monitoring']);
    }

    /** @return array<int, string>|null null = all stations */
    private function allowedStations(): ?array
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        $explicit = StationScopeService::resolveExplicitScope($user);
        if ($explicit['explicit']) {
            return $explicit['stations'];
        }

        if (
            $user->hasAnyRole(array_merge(RoleHelper::GENERAL_SCOPE_ROLES, [RoleHelper::DEPUTY]))
            || $user->can('registry.view_all')
        ) {
            return null;
        }

        $tierScope = RbacTierService::stationScopeFor($user);
        if ($tierScope['has_tier']) {
            return $tierScope['stations'];
        }

        $korhubs = CbmStation::korhubsForUser($user);
        if (! empty($korhubs) || $user->hasAnyRole([RoleHelper::PIC_OUT_STA_A, RoleHelper::PIC_OUT_STA_B])) {
            $stations = CbmStation::stationsForUser($user);
            if (is_array($stations)) {
                return array_values(array_unique(array_filter(array_map(
                    static fn (mixed $s): string => strtoupper(trim((string) $s)),
                    $stations
                ))));
            }
        }

        if ($user->hasRole(RoleHelper::ADMIN_CGK)) {
            return ['CGK'];
        }

        if ($user->hasAnyRole(array_merge(RoleHelper::NATIONAL_ADMIN_ROLES, [RoleHelper::PIC_CBM_DEVELOPMENT], RoleHelper::ALL_PIC, [RoleHelper::PIC_CBM]))) {
            return null;
        }

        $sta = strtoupper(trim((string) ($user->station ?? '')));

        return $sta !== '' ? [$sta] : null;
    }
}
