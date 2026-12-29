<?php

namespace App\Livewire\Reports;

use App\Models\Airport;
use App\Models\CbmStation;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Kpi\NsrdiPivotService;
use App\Services\Reports\ProductionExecutiveService;
use App\Services\Reports\ReportDateResolver;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

class Executive extends Component
{
    #[Url(as: 'preset')]
    public string $periodPreset = 'this_month';

    #[Url(as: 'from')]
    public string $startDate = '';

    #[Url(as: 'to')]
    public string $endDate = '';

    #[Url(as: 'korhub')]
    public string $korhub = '';

    #[Url(as: 'sta')]
    public string $station = '';

    #[Url(as: 'pillar')]
    public string $activePillar = 'all';

    public function mount(): void
    {
        if (! $this->startDate || ! $this->endDate) {
            $this->applyPreset($this->periodPreset);
            if ($this->periodPreset === 'this_month') {
                $resolver = app(ReportDateResolver::class);
                $sources = ['wo', 'dmi', 'nsrdi_all', 'cml', 'cleaning'];
                if (! $resolver->hasDataInRange($sources, $this->startDate, $this->endDate)) {
                    $latest = $resolver->latestDateFor($sources);
                    if ($latest !== null) {
                        $latestCarbon = Carbon::parse($latest);
                        $this->startDate = $latestCarbon->copy()->startOfMonth()->toDateString();
                        $this->endDate = $latestCarbon->toDateString();
                    }
                }
            }
        }
    }

    public function setPreset(string $preset): void
    {
        $this->periodPreset = $preset;
        $this->applyPreset($preset);
    }

    public function updatedStartDate(): void
    {
        $this->periodPreset = 'custom';
    }

    public function updatedEndDate(): void
    {
        $this->periodPreset = 'custom';
    }

    public function updatedKorhub(): void
    {
        $this->station = '';
    }

    public function setPillar(string $pillar): void
    {
        $this->activePillar = in_array($pillar, ['all', 'cbm', 'painting', 'cleaning'], true) ? $pillar : 'all';
    }

    public function openWaModal(): void
    {
        $lockedStations = CbmStation::operationalStationsForUser(auth()->user());
        $requestedSta = strtoupper(trim($this->station));
        $effectiveSta = $requestedSta !== '' ? $requestedSta : '';

        if ($lockedStations !== null) {
            $effectiveSta = ($requestedSta !== '' && in_array($requestedSta, $lockedStations, true))
                ? $requestedSta
                : ($lockedStations[0] ?? '');
        }

        $this->dispatch('open-wa-report-modal',
            module: 'executive',
            startDate: $this->startDate,
            endDate: $this->endDate,
            station: $effectiveSta
        );
    }

    public function resetFilters(): void
    {
        $this->korhub = '';
        $this->station = '';
        $this->activePillar = 'all';
        $this->setPreset('this_month');
    }

    private function applyPreset(string $preset): void
    {
        $now = now();
        switch ($preset) {
            case 'today':
                $this->startDate = $now->toDateString();
                $this->endDate = $now->toDateString();
                break;
            case 'yesterday':
                $y = $now->copy()->subDay()->toDateString();
                $this->startDate = $y;
                $this->endDate = $y;
                break;
            case 'this_week':
                $this->startDate = $now->copy()->startOfWeek()->toDateString();
                $this->endDate = $now->copy()->endOfWeek()->toDateString();
                break;
            case 'last_week':
                $this->startDate = $now->copy()->subWeek()->startOfWeek()->toDateString();
                $this->endDate = $now->copy()->subWeek()->endOfWeek()->toDateString();
                break;
            case 'this_month':
            default:
                $this->startDate = $now->copy()->startOfMonth()->toDateString();
                $this->endDate = $now->toDateString();
                break;
        }
    }

    public function render(ProductionExecutiveService $service)
    {
        $user = auth()->user();
        $lockedStations = CbmStation::operationalStationsForUser($user);
        $userKorhubs = CbmStation::korhubsForUser($user);
        $canSelectKorhub = ($lockedStations === null);

        $requestedStation = strtoupper(trim($this->station));
        $scopeBadgeLabel = 'All Stations';

        if ($lockedStations !== null) {
            $this->korhub = '';
            $stations = collect($lockedStations);
            $scopeBadgeLabel = ! empty($userKorhubs)
                ? implode(' + ', $userKorhubs)
                : implode(', ', $lockedStations);

            if ($requestedStation !== '' && in_array($requestedStation, $lockedStations, true)) {
                $effectiveFilter = $requestedStation;
            } else {
                $this->station = '';
                $effectiveFilter = $lockedStations;
            }
        } else {
            $activeStations = Airport::where('status', 'Aktif')->orderBy('kode')->pluck('kode')
                ->map(fn ($s) => strtoupper(trim((string) $s)))
                ->filter()
                ->all();
            $allStations = array_values(array_unique(array_merge(
                NsrdiPivotService::STATION_ORDER,
                $activeStations
            )));

            $korhubMap = CbmStation::korhubStationMap();
            if ($this->korhub !== '' && array_key_exists($this->korhub, $korhubMap)) {
                $korhubStations = $korhubMap[$this->korhub];
                $stations = collect($korhubStations);
                $scopeBadgeLabel = $this->korhub;

                if ($requestedStation !== '' && in_array($requestedStation, $korhubStations, true)) {
                    $effectiveFilter = $requestedStation;
                } else {
                    $this->station = '';
                    $effectiveFilter = $korhubStations;
                }
            } else {
                $this->korhub = '';
                $stations = collect($allStations);
                $effectiveFilter = $requestedStation !== '' ? $requestedStation : null;
            }
        }

        $report = app(DashboardSummarySyncService::class)->getOrCompute(
            'report_executive',
            [
                'start' => $this->startDate,
                'end' => $this->endDate,
                'filter' => $effectiveFilter,
            ],
            fn (): array => $service->getProductionReport($this->startDate, $this->endDate, $effectiveFilter),
            180
        );

        return view('livewire.reports.executive', [
            'report' => $report,
            'stations' => $stations,
            'canSelectKorhub' => $canSelectKorhub,
            'korhubOptions' => array_keys(CbmStation::korhubStationMap()),
            'scopeBadgeLabel' => $scopeBadgeLabel,
        ])->layout('components.layouts.app', ['title' => 'Executive Production Meeting Report']);
    }
}
