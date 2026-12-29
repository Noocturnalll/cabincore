<?php

namespace App\Livewire\Modules\AircraftCleaning;

use App\Exports\AircraftCleaningExport;
use App\Exports\SpecialistProjectExport;
use App\Livewire\Traits\WithLogTable;
use App\Models\AircraftCleaning;
use App\Services\Aiec\StationCapabilityService;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class DailyReport extends Component
{
    use WithLogTable, WithPagination;

    /** Tab Utama: daily_sta, logs, capability, pivots, overdue */
    public string $mainTab = 'daily_sta';

    /** Date range for Daily Report All Station (matches Sheet DAILY REPORT in Excel) */
    public string $dailyStaStartDate = '';

    public string $dailyStaEndDate = '';

    /** Sub-filter jenis cleaning: '', Transit, General, DCI, DCE, GCI, GCE (DBI is Cabin Maintenance, LGT has its own module) */
    public string $cleaningType = '';

    /** Filter periode bulan: '', 2026-10, 2026-09, 2026-08, 2026-07, 2026-06 */
    public string $monthFilter = '';

    public string $dateFilter = '';

    public string $stationFilter = '';

    public string $shiftFilter = '';

    public string $operatorFilter = '';

    public string $statusFilter = '';

    public string $search = '';

    protected $queryString = [
        'mainTab' => ['except' => 'daily_sta'],
        'dailyStaStartDate' => ['except' => ''],
        'dailyStaEndDate' => ['except' => ''],
        'cleaningType' => ['except' => ''],
        'monthFilter' => ['except' => ''],
        'stationFilter' => ['except' => ''],
        'shiftFilter' => ['except' => ''],
        'operatorFilter' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'search' => ['except' => ''],
    ];

    public function mount(): void
    {
        $this->dailyStaStartDate = $this->dailyStaStartDate ?: now()->toDateString();
        $this->dailyStaEndDate = $this->dailyStaEndDate ?: now()->toDateString();
    }

    public function setMainTab(string $tab): void
    {
        $this->mainTab = in_array($tab, ['daily_sta', 'logs', 'capability', 'pivots', 'overdue'], true) ? $tab : 'daily_sta';
        $this->resetPage();
    }

    public function setCleaningType(string $type): void
    {
        $this->cleaningType = $type;
        $this->resetPage();
    }

    public function openWaModal(): void
    {
        $date = $this->dateFilter ?: now()->toDateString();
        $this->dispatch('open-wa-report-modal',
            module: 'cleaning',
            startDate: $date,
            endDate: $date,
            station: $this->stationFilter ?: null
        );
    }

    public function resetFilters(): void
    {
        $this->reset(['cleaningType', 'monthFilter', 'dateFilter', 'stationFilter', 'shiftFilter', 'operatorFilter', 'statusFilter', 'search']);
        $this->resetPage();
    }

    public function exportExcel()
    {
        return Excel::download(
            new AircraftCleaningExport(
                $this->search,
                $this->dateFilter,
                $this->cleaningType,
                $this->monthFilter,
                $this->stationFilter,
                $this->shiftFilter,
                $this->operatorFilter,
                $this->statusFilter,
                $this->dailyStaStartDate,
                $this->dailyStaEndDate,
                true,
            ),
            'AIEC Report Export '.date('Y-m-d His').'.xlsx',
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    public function render()
    {
        $query = AircraftCleaning::aiec();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                    ->orWhere('aircraft_type', 'like', '%'.$this->search.'%')
                    ->orWhere('station', 'like', '%'.$this->search.'%')
                    ->orWhere('operator', 'like', '%'.$this->search.'%')
                    ->orWhere('ref_no', 'like', '%'.$this->search.'%')
                    ->orWhere('doc_type', 'like', '%'.$this->search.'%')
                    ->orWhere('task_type', 'like', '%'.$this->search.'%')
                    ->orWhere('mp_ids', 'like', '%'.$this->search.'%')
                    ->orWhere('remarks', 'like', '%'.$this->search.'%');
            });
        }

        if ($this->monthFilter) {
            $query->where('date', 'like', $this->monthFilter.'%');
        }

        if ($this->dateFilter) {
            $query->whereDate('date', $this->dateFilter);
        }

        if ($this->stationFilter) {
            $query->where('station', $this->stationFilter);
        }

        if ($this->shiftFilter) {
            $query->where('shift', $this->shiftFilter);
        }

        if ($this->operatorFilter) {
            $query->where('operator', $this->operatorFilter);
        }

        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        }

        if ($this->cleaningType) {
            if (in_array($this->cleaningType, ['GCI', 'General'], true)) {
                $query->whereIn('type', ['GCI', 'General']);
            } else {
                $query->where('type', $this->cleaningType);
            }
        }

        $query->orderByDesc('date')->orderByDesc('id');

        // Data pendukung untuk filter dropdown
        $availableStations = AircraftCleaning::select('station')
            ->whereNotNull('station')
            ->distinct()
            ->orderBy('station')
            ->pluck('station');

        $availableOperators = AircraftCleaning::select('operator')
            ->whereNotNull('operator')
            ->distinct()
            ->orderBy('operator')
            ->pluck('operator');

        // Metrik Kapabilitas
        $capabilityMetrics = StationCapabilityService::getStationMetrics($this->monthFilter ?: null);
        $nonCapAlerts = StationCapabilityService::getNonCapabilityOpenAlerts();

        // Data Pivot
        $stationTypePivot = StationCapabilityService::getStationTypePivot($this->monthFilter ?: null);
        $stationShiftPivot = StationCapabilityService::getStationShiftPivot($this->monthFilter ?: null);
        $monthlyTrends = StationCapabilityService::getMonthlyTrendPivot();

        // Data Overdue Batik OD
        $overdueBatikOd = StationCapabilityService::getBatikOdOverdueMonitoring();

        // Data Daily Report All Station (Sheet DAILY REPORT di Excel)
        $dailyReportAllSta = StationCapabilityService::getDailyReportAllSta(
            $this->dailyStaStartDate ?: now()->toDateString(),
            $this->dailyStaEndDate ?: now()->toDateString()
        );

        return view('livewire.modules.aircraft-cleaning.daily-report', [
            'logs' => $query->scrollPaginate($this->perPage),
            'dailyReportAllSta' => $dailyReportAllSta,
            'availableStations' => $availableStations,
            'availableOperators' => $availableOperators,
            'capabilityMetrics' => $capabilityMetrics,
            'nonCapAlerts' => $nonCapAlerts,
            'stationTypePivot' => $stationTypePivot,
            'stationShiftPivot' => $stationShiftPivot,
            'monthlyTrends' => $monthlyTrends,
            'overdueBatikOd' => $overdueBatikOd,
        ])->layout('components.layouts.app', ['title' => 'Aircraft Cleaning - Daily Report & Capability Hub']);
    }
}
