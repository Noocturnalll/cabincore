<?php

namespace App\Livewire\Reports;

use App\Models\CbmStation;
use App\Models\RosterEntry;
use App\Services\Auth\ModulePermissionService;
use App\Services\Reports\ReportDateResolver;
use Carbon\Carbon;
use Livewire\Component;

/** Manpower available per station, team and shift on a day, from the imported roster (the workbook's "Daily Report MP"). */
class Manpower extends Component
{
    public string $date = '';

    public function mount(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'report_manpower');
        $this->date = app(ReportDateResolver::class)->resolveDefaultDate(['roster'], now(), now());
    }

    public function shift(int $days): void
    {
        $this->date = Carbon::parse($this->date)->addDays($days)->toDateString();
    }

    public function render()
    {
        $user = auth()->user();
        $allowedStations = CbmStation::hrStationsForUser($user);
        $teams = ['CBM', 'AIEC', 'PAINTING', 'IRREG', 'SUPPORTING'];

        $entries = RosterEntry::query()
            ->whereDate('work_date', $this->date ?: now()->toDateString())
            ->when($allowedStations !== null, fn ($q) => $q->whereIn('station', $allowedStations))
            ->get(['station', 'team', 'shift', 'shift_code']);

        $stations = $entries->groupBy('station')->map(function ($rows, $station) use ($teams) {
            $row = ['station' => $station, 'off' => $rows->whereNull('shift')->count(), 'total' => 0];
            foreach ($teams as $team) {
                foreach (['PAGI', 'SIANG', 'MALAM'] as $shift) {
                    $n = $rows->where('team', $team)->where('shift', $shift)->count();
                    $row[$team][$shift] = $n;
                    $row['total'] += $n;
                }
            }

            return $row;
        })->sortByDesc('total')->values();

        $totals = ['off' => $stations->sum('off'), 'total' => $stations->sum('total')];
        foreach ($teams as $team) {
            foreach (['PAGI', 'SIANG', 'MALAM'] as $shift) {
                $totals[$team][$shift] = $stations->sum("$team.$shift");
            }
        }

        return view('livewire.reports.manpower', compact('stations', 'totals', 'teams'))
            ->layout('components.layouts.app', ['title' => 'Manpower Harian']);
    }
}
