<?php

namespace App\Livewire\Reports;

use App\Models\CbmStation;
use App\Services\Auth\ModulePermissionService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Reports\ComplianceQualityAnalyticsService;
use App\Services\Reports\ReportDateResolver;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

class ComplianceQuality extends Component
{
    #[Url(as: 'tab')]
    public string $activeTab = 'compliance';

    #[Url(as: 'preset')]
    public string $preset = '7d';

    #[Url(as: 'from')]
    public string $startDate = '';

    #[Url(as: 'to')]
    public string $endDate = '';

    #[Url(as: 'korhub')]
    public string $korhub = '';

    #[Url(as: 'sta')]
    public string $station = '';

    public bool $forceRefreshNext = false;

    public function mount(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'report_compliance_quality');
        if (! in_array($this->activeTab, ['compliance', 'quality', 'aging'], true)) {
            $this->activeTab = 'compliance';
        }
        if ($this->startDate === '' || $this->endDate === '') {
            $this->applyPreset($this->preset);
            $resolver = app(ReportDateResolver::class);
            $sources = ['compliance', 'acsc', 'wo', 'nsrdi_all'];
            if (! $resolver->hasDataInRange($sources, $this->startDate, $this->endDate)) {
                $latest = $resolver->latestDateFor($sources);
                if ($latest !== null) {
                    $latestCarbon = Carbon::parse($latest);
                    $this->endDate = $latestCarbon->toDateString();
                    $this->startDate = $latestCarbon->copy()->subDays(6)->toDateString();
                }
            }
        }
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['compliance', 'quality', 'aging'], true) ? $tab : 'compliance';
    }

    public function setPreset(string $preset): void
    {
        $this->preset = $preset;
        $this->applyPreset($preset);
    }

    public function updatedStartDate(): void
    {
        $this->preset = 'custom';
    }

    public function updatedEndDate(): void
    {
        $this->preset = 'custom';
    }

    public function updatedKorhub(): void
    {
        $this->station = '';
    }

    public function refreshData(): void
    {
        $this->forceRefreshNext = true;
    }

    public function resetFilters(): void
    {
        $this->korhub = '';
        $this->station = '';
        $this->setPreset('7d');
    }

    private function applyPreset(string $preset): void
    {
        $now = now();
        switch ($preset) {
            case 'today':
                $this->startDate = $now->toDateString();
                $this->endDate = $now->toDateString();
                break;
            case '30d':
                $this->startDate = $now->copy()->subDays(29)->toDateString();
                $this->endDate = $now->toDateString();
                break;
            case 'this_month':
                $this->startDate = $now->copy()->startOfMonth()->toDateString();
                $this->endDate = $now->toDateString();
                break;
            case '7d':
            default:
                $this->startDate = $now->copy()->subDays(6)->toDateString();
                $this->endDate = $now->toDateString();
                break;
        }
    }

    public function render(ComplianceQualityAnalyticsService $service, DashboardSummarySyncService $syncService)
    {
        $user = auth()->user();
        $lockedStations = CbmStation::operationalStationsForUser($user);
        $canSelectKorhub = ($lockedStations === null);
        $korhubMap = CbmStation::korhubStationMap();

        $requestedStation = strtoupper(trim($this->station));
        $effectiveStations = null;
        $stationOptions = [];

        if ($lockedStations !== null) {
            $this->korhub = '';
            $stationOptions = $lockedStations;
            if ($requestedStation !== '' && in_array($requestedStation, $lockedStations, true)) {
                $effectiveStations = [$requestedStation];
            } else {
                $this->station = '';
                $effectiveStations = $lockedStations;
            }
        } elseif ($this->korhub !== '' && array_key_exists($this->korhub, $korhubMap)) {
            $khStations = $korhubMap[$this->korhub];
            $stationOptions = $khStations;
            if ($requestedStation !== '' && in_array($requestedStation, $khStations, true)) {
                $effectiveStations = [$requestedStation];
            } else {
                $this->station = '';
                $effectiveStations = $khStations;
            }
        } else {
            $this->korhub = '';
            $stationOptions = CbmStation::query()
                ->where('status', 'Aktif')
                ->orderBy('station_code')
                ->pluck('station_code')
                ->map(static fn ($s): string => strtoupper(trim((string) $s)))
                ->unique()
                ->values()
                ->all();
            $effectiveStations = $requestedStation !== '' ? [$requestedStation] : null;
        }

        $force = $this->forceRefreshNext;
        $this->forceRefreshNext = false;

        $analytics = $syncService->getOrCompute(
            'report_compliance_quality',
            [
                'from' => $this->startDate,
                'to' => $this->endDate,
                'stations' => $effectiveStations,
            ],
            fn (): array => $service->build($this->startDate, $this->endDate, $effectiveStations),
            180,
            $force
        );

        return view('livewire.reports.compliance-quality', [
            'analytics' => $analytics,
            'canSelectKorhub' => $canSelectKorhub,
            'korhubOptions' => array_keys($korhubMap),
            'stationOptions' => $stationOptions,
        ])->layout('components.layouts.app', ['title' => 'Compliance & Quality Analytics']);
    }
}
