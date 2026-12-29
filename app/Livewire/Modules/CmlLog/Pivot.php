<?php

namespace App\Livewire\Modules\CmlLog;

use App\Exports\CmlExport;
use App\Exports\SpecialistProjectExport;
use App\Helpers\RoleHelper;
use App\Livewire\Modules\Painting\DailyReport;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Services\Auth\ModulePermissionService;
use App\Services\Reports\ProductionExecutiveService;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class Pivot extends Component
{
    #[Url(as: 'date')]
    public string $targetDate = '';

    #[Url(as: 'tab')]
    public string $activeTab = 'station';

    #[Url(as: 'area')]
    public string $filterArea = '';

    #[Url(as: 'station')]
    public string $filterStation = '';

    #[Url(as: 'operator')]
    public string $filterOperator = '';

    #[Url(as: 'q')]
    public string $search = '';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless(ModulePermissionService::canView($user, 'cml') || (! ModulePermissionService::hasGranularMatrix($user) && (bool) $user?->can('kpi.view')), 403);

        if (empty($this->targetDate)) {
            $this->targetDate = CmlLog::max('date') ?: now()->toDateString();
        }

        $userStations = CbmStation::stationsForUser($user);
        if ($userStations !== null && count($userStations) === 1 && empty($this->filterStation)) {
            $this->filterStation = $userStations[0];
        }
    }

    public function setDate(string $date): void
    {
        $this->targetDate = $date;
    }

    public function navigateDate(int $days): void
    {
        $current = Carbon::parse($this->targetDate ?: (CmlLog::max('date') ?: now()->toDateString()));
        $this->targetDate = $current->addDays($days)->toDateString();
    }

    public function today(): void
    {
        $this->targetDate = now()->toDateString();
    }

    public function latestDate(): void
    {
        $this->targetDate = CmlLog::max('date') ?: now()->toDateString();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['station', 'aoc', 'category'], true) ? $tab : 'station';
    }

    public function resetFilters(): void
    {
        $this->targetDate = CmlLog::max('date') ?: now()->toDateString();
        $this->filterArea = '';
        $this->filterOperator = '';
        $this->search = '';

        $user = auth()->user();
        $userStations = CbmStation::stationsForUser($user);
        $this->filterStation = ($userStations !== null && count($userStations) === 1) ? $userStations[0] : '';
    }

    public function openWaModal(): void
    {
        $refDate = Carbon::parse($this->targetDate ?: (CmlLog::max('date') ?: now()->toDateString()));
        $monthStart = $refDate->copy()->startOfMonth()->toDateString();
        $monthEnd = $refDate->copy()->endOfMonth()->toDateString();

        $this->dispatch('open-wa-report-modal',
            module: 'cml',
            startDate: $monthStart,
            endDate: $monthEnd,
            station: $this->filterStation ?: null
        );
    }

    public function exportExcel()
    {
        $refDate = Carbon::parse($this->targetDate ?: (CmlLog::max('date') ?: now()->toDateString()));
        $monthStart = $refDate->copy()->startOfMonth()->toDateString();
        $monthEnd = $refDate->copy()->endOfMonth()->toDateString();

        return Excel::download(
            new CmlExport($this->search, $monthStart, '', $monthEnd, $this->filterStation),
            'CML Closed Summary '.$this->targetDate.'.xlsx',
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    public function render()
    {
        $user = auth()->user();
        $userStations = CbmStation::stationsForUser($user);

        $refDate = Carbon::parse($this->targetDate ?: (CmlLog::max('date') ?: now()->toDateString()));
        $dayStr = $refDate->toDateString();

        // 1. Timeframe bounds
        $weekStart = $refDate->copy()->startOfWeek()->toDateString();
        $weekEnd = $refDate->copy()->endOfWeek()->toDateString();

        $monthStart = $refDate->copy()->startOfMonth()->toDateString();
        $monthEnd = $refDate->copy()->endOfMonth()->toDateString();

        $minQueryDate = min($monthStart, $weekStart);
        $maxQueryDate = max($monthEnd, $weekEnd);

        // 2. Fetch CML logs covering the entire range (all CBM CML sub-types included in calculation)
        $query = CmlLog::query()
            ->withoutAfml()
            ->whereDate('date', '>=', $minQueryDate)
            ->whereDate('date', '<=', $maxQueryDate);

        if ($userStations !== null) {
            $query->whereIn('station', $userStations);
        }

        $allStations = CbmStation::active()->orderBy('station_code')->get();
        if ($this->filterArea) {
            $areaStations = CbmStation::stationsForAreaOrKorhub($this->filterArea);
            if ($userStations !== null) {
                $areaStations = array_values(array_intersect($areaStations, $userStations));
            }
            $query->whereIn('station', $areaStations);
        }

        if ($this->filterStation) {
            $query->where('station', $this->filterStation);
        }

        if ($this->filterOperator) {
            $query->where('operator', $this->filterOperator);
        }

        if ($this->search) {
            $s = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($s) {
                $q->where('aircraft_registration', 'like', $s)
                    ->orWhere('description', 'like', $s)
                    ->orWhere('no_doc', 'like', $s)
                    ->orWhere('station', 'like', $s)
                    ->orWhere('operator', 'like', $s);
            });
        }

        $logs = $query->toBase()
            ->select(['id', 'date', 'station', 'operator', 'status', 'description'])
            ->get()
            ->each(function ($l) {
                $l->date_str = substr((string) $l->date, 0, 10);
            });

        // 3. Overall Top KPI Cards (Daily, Weekly, Monthly)
        $dailyLogs = $logs->where('date_str', $dayStr);
        $dailyClosed = $dailyLogs->where('status', 'Closed')->count();
        $dailyTotal = $dailyLogs->count();

        $weeklyLogs = $logs->filter(fn ($l) => $l->date_str >= $weekStart && $l->date_str <= $weekEnd);
        $weeklyClosed = $weeklyLogs->where('status', 'Closed')->count();
        $weeklyTotal = $weeklyLogs->count();

        $monthlyLogs = $logs->filter(fn ($l) => $l->date_str >= $monthStart && $l->date_str <= $monthEnd);
        $monthlyClosed = $monthlyLogs->where('status', 'Closed')->count();
        $monthlyTotal = $monthlyLogs->count();
        $monthlyOpen = $monthlyTotal - $monthlyClosed;
        $monthlyRate = $monthlyTotal > 0 ? round(($monthlyClosed / $monthlyTotal) * 100, 1) : 0.0;

        // 4. Station & Korhub Breakdown
        $stationKorhubDbMap = $allStations->pluck('korhub', 'station_code')->all();
        $stationNameMap = $allStations->pluck('station_name', 'station_code')->all();

        // Distinct stations in logs + registered active stations
        $logStationCodes = $logs->pluck('station')->filter()->map(fn ($s) => strtoupper(trim($s)))->unique();
        $configuredStationCodes = $allStations->pluck('station_code');
        $mergedStations = $logStationCodes->merge($configuredStationCodes)->unique()->values();

        if ($this->filterStation) {
            $mergedStations = collect([$this->filterStation]);
        } elseif ($this->filterArea) {
            $korhubStations = array_map('strtoupper', CbmStation::stationsForAreaOrKorhub($this->filterArea));
            $mergedStations = $mergedStations->filter(fn ($code) => in_array(strtoupper((string) $code), $korhubStations, true))->values();
        }

        $korhubTerritorialMap = array_filter(
            CbmStation::korhubStationMap(),
            static fn (string $kh): bool => $kh !== RoleHelper::KORHUB_PAINTING,
            ARRAY_FILTER_USE_KEY
        );

        $korhubRows = [];
        foreach ($korhubTerritorialMap as $khName => $khStations) {
            if ($userStations !== null) {
                $khStations = array_values(array_intersect($khStations, $userStations));
                if ($khStations === []) {
                    continue;
                }
            }
            if ($this->filterArea && $this->filterArea !== $khName) {
                continue;
            }
            $korhubRows[$khName] = [
                'korhub' => $khName,
                'stations' => $khStations,
                'stations_label' => implode(', ', $khStations),
                'daily_closed' => 0,
                'weekly_closed' => 0,
                'monthly_closed' => 0,
                'monthly_total' => 0,
                'monthly_open' => 0,
                'rate' => 0.0,
            ];
        }

        $stationRows = [];
        foreach ($mergedStations as $code) {
            $code = strtoupper(trim((string) $code));
            $stnLogs = $logs->filter(fn ($l) => strtoupper(trim((string) $l->station)) === $code);
            $dCls = $stnLogs->where('date_str', $dayStr)->where('status', 'Closed')->count();
            $wCls = $stnLogs->filter(fn ($l) => $l->date_str >= $weekStart && $l->date_str <= $weekEnd)->where('status', 'Closed')->count();
            $mLogs = $stnLogs->filter(fn ($l) => $l->date_str >= $monthStart && $l->date_str <= $monthEnd);
            $mCls = $mLogs->where('status', 'Closed')->count();
            $mTot = $mLogs->count();
            $mOpn = $mTot - $mCls;
            $r = $mTot > 0 ? round(($mCls / $mTot) * 100, 1) : 0.0;

            $korhubLabel = trim((string) ($stationKorhubDbMap[$code] ?? ''));
            if ($korhubLabel === '' || $korhubLabel === RoleHelper::KORHUB_PAINTING) {
                $resolved = DailyReport::resolveOperationalKorhub($code);
                $korhubLabel = $resolved !== 'Unassigned' ? $resolved : '-';
            }

            if ($korhubLabel !== '-' && isset($korhubRows[$korhubLabel])) {
                $korhubRows[$korhubLabel]['daily_closed'] += $dCls;
                $korhubRows[$korhubLabel]['weekly_closed'] += $wCls;
                $korhubRows[$korhubLabel]['monthly_closed'] += $mCls;
                $korhubRows[$korhubLabel]['monthly_total'] += $mTot;
                $korhubRows[$korhubLabel]['monthly_open'] += $mOpn;
            }

            // Only include if station has activity or is an active CBM station
            if ($mTot > 0 || $wCls > 0 || $dCls > 0 || $configuredStationCodes->contains($code) || in_array($code, ['CGK', 'SUB', 'DPS', 'KNO', 'UPG', 'BPN', 'BTH', 'HLP', 'LOP', 'MDC', 'PDG', 'PKU', 'PLM', 'SOC', 'SRG', 'YIA', 'AMQ', 'KOE', 'DMK', 'KUL', 'SZB', 'PNK', 'BDJ', 'CBN'], true)) {
                $stationRows[$code] = [
                    'station' => $code,
                    'name' => $stationNameMap[$code] ?? '',
                    'korhub' => $korhubLabel,
                    'area' => $korhubLabel,
                    'daily_closed' => $dCls,
                    'weekly_closed' => $wCls,
                    'monthly_closed' => $mCls,
                    'monthly_total' => $mTot,
                    'monthly_open' => $mOpn,
                    'rate' => $r,
                ];
            }
        }

        foreach ($korhubRows as &$khItem) {
            $khItem['rate'] = $khItem['monthly_total'] > 0
                ? round(($khItem['monthly_closed'] / $khItem['monthly_total']) * 100, 1)
                : 0.0;
        }
        unset($khItem);

        uasort($stationRows, fn ($a, $b) => $b['monthly_closed'] <=> $a['monthly_closed'] ?: strcmp($a['korhub'], $b['korhub']) ?: strcmp($a['station'], $b['station']));

        // 5. AOC Breakdown (Strictly 4 Core Airlines: JT, ID, IU, IW)
        $coreOps = [
            'JT' => 'LION AIR',
            'ID' => 'BATIK AIR',
            'IU' => 'SUPER AIR JET',
            'IW' => 'WINGS AIR',
        ];

        $aocRows = [];
        foreach ($coreOps as $aocCode => $opName) {
            $opLogs = $logs->filter(function ($r) use ($opName, $aocCode) {
                $op = strtoupper(trim((string) ($r->operator ?? '')));

                return $op === $opName || $op === $aocCode || str_contains($op, $aocCode);
            });
            $dCls = $opLogs->where('date_str', $dayStr)->where('status', 'Closed')->count();
            $wCls = $opLogs->filter(fn ($l) => $l->date_str >= $weekStart && $l->date_str <= $weekEnd)->where('status', 'Closed')->count();
            $mLogs = $opLogs->filter(fn ($l) => $l->date_str >= $monthStart && $l->date_str <= $monthEnd);
            $mCls = $mLogs->where('status', 'Closed')->count();
            $mTot = $mLogs->count();
            $mOpn = $mTot - $mCls;
            $r = $mTot > 0 ? round(($mCls / $mTot) * 100, 1) : 0.0;

            $aocRows[$opName] = [
                'aoc_code' => $aocCode,
                'operator' => $opName,
                'daily_closed' => $dCls,
                'weekly_closed' => $wCls,
                'monthly_closed' => $mCls,
                'monthly_total' => $mTot,
                'monthly_open' => $mOpn,
                'rate' => $r,
            ];
        }
        uasort($aocRows, fn ($a, $b) => $b['monthly_closed'] <=> $a['monthly_closed']);

        // 6. Defect Category Breakdown
        $categoriesMap = [];
        foreach ($logs as $log) {
            $cat = ProductionExecutiveService::categorizeDefect($log->description ?? '');
            if (! isset($categoriesMap[$cat])) {
                $categoriesMap[$cat] = [
                    'category' => $cat,
                    'daily_closed' => 0,
                    'weekly_closed' => 0,
                    'monthly_closed' => 0,
                    'monthly_total' => 0,
                    'monthly_open' => 0,
                ];
            }

            $isClosed = ($log->status === 'Closed');
            if ($log->date_str === $dayStr && $isClosed) {
                $categoriesMap[$cat]['daily_closed']++;
            }
            if ($log->date_str >= $weekStart && $log->date_str <= $weekEnd && $isClosed) {
                $categoriesMap[$cat]['weekly_closed']++;
            }
            if ($log->date_str >= $monthStart && $log->date_str <= $monthEnd) {
                $categoriesMap[$cat]['monthly_total']++;
                if ($isClosed) {
                    $categoriesMap[$cat]['monthly_closed']++;
                } else {
                    $categoriesMap[$cat]['monthly_open']++;
                }
            }
        }
        uasort($categoriesMap, fn ($a, $b) => $b['monthly_closed'] <=> $a['monthly_closed']);

        return view('livewire.modules.cml-log.pivot', [
            'refDate' => $refDate,
            'dayLabel' => $refDate->format('d M Y'),
            'weekLabel' => Carbon::parse($weekStart)->format('d M').' – '.Carbon::parse($weekEnd)->format('d M Y'),
            'monthLabel' => Carbon::parse($monthStart)->format('F Y'),
            'dailyClosed' => $dailyClosed,
            'dailyTotal' => $dailyTotal,
            'weeklyClosed' => $weeklyClosed,
            'weeklyTotal' => $weeklyTotal,
            'monthlyClosed' => $monthlyClosed,
            'monthlyTotal' => $monthlyTotal,
            'monthlyOpen' => $monthlyOpen,
            'monthlyRate' => $monthlyRate,
            'stationRows' => $stationRows,
            'korhubRows' => $korhubRows,
            'aocRows' => $aocRows,
            'categoriesMap' => $categoriesMap,
            'availableStations' => $userStations !== null ? $allStations->whereIn('station_code', $userStations)->values() : $allStations,
            'areas' => $userStations === null ? array_keys($korhubTerritorialMap) : array_values(array_diff(CbmStation::korhubsForUser($user), [RoleHelper::KORHUB_PAINTING])),
            'userStations' => $userStations,
        ])->layout('components.layouts.app', ['title' => 'CML Closed Summary']);
    }
}
