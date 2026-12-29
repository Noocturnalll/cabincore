<?php

namespace App\Livewire\Reports;

use App\Helpers\RoleHelper;
use App\Models\CbmStation;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\StationScopeService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Kpi\AttentionList;
use App\Services\Kpi\CapacityOverview;
use App\Services\Kpi\ModuleTiles;
use App\Services\Kpi\OperationalCharts;
use App\Services\Kpi\OperationalPivot;
use App\Services\Kpi\ReportPeriod;
use App\Services\Kpi\StationKpiService;
use App\Services\Master\MasterSettings;
use App\Services\Reporting\ReportingStationStatusService;
use App\Services\Reports\ReportDateResolver;
use Carbon\Carbon;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * KPI dashboard per station and per team: man hours against roster capacity, document accuracy, LGT, compliance.
 * Managers (registry.view_all) see every station and pick the team; everyone else is held to their own station
 * and, when their division is a roster team, to that team.
 */
class KpiDashboard extends Component
{
    #[Url(as: 'p')]
    public string $kind = 'week';

    #[Url(as: 'd')]
    public string $date = '';

    #[Url(as: 'kh')]
    public string $korhub = '';

    #[Url(as: 'sta')]
    public string $station = '';

    #[Url(as: 'tim')]
    public string $teamPick = 'ALL';

    public string $sort = 'capacity';

    public string $dir = 'desc';

    public function mount(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'kpi_dashboard');
        if ($this->date === '') {
            $period = ReportPeriod::of($this->kind, now());
            $this->date = app(ReportDateResolver::class)->resolveDefaultDate(
                ['wo', 'dmi', 'nsrdi_cbm', 'cleaning'],
                $period->from,
                $period->to
            );
        }
    }

    private function seesAll(): bool
    {
        $user = auth()->user();
        if ($user === null) {
            return false;
        }

        $explicit = StationScopeService::resolveExplicitScope($user);
        if ($explicit['explicit']) {
            return $explicit['stations'] === null;
        }

        return $user->can('registry.view_all')
            || $user->hasAnyRole(RoleHelper::GENERAL_SCOPE_ROLES)
            || $user->hasAnyRole(RoleHelper::NATIONAL_ADMIN_ROLES);
    }

    /** The PICs and the COD desk follow their division across stations, but only their own team. */
    private function leadsDivision(): bool
    {
        return auth()->user()->hasAnyRole([...RoleHelper::ALL_PIC, ...RoleHelper::CBM_PIC_ROLES, ...RoleHelper::COD_DESK, ...RoleHelper::KORHUB_ROLES]);
    }

    /** @return array{0: ?array<int, string>, 1: string} stations the user may see (null = all) and the team in force */
    private function scope(): array
    {
        $user = auth()->user();
        $explicit = StationScopeService::resolveExplicitScope($user);
        if ($explicit['explicit']) {
            $explicitStations = $explicit['stations'];
            if ($explicitStations === null) {
                if ($this->station !== '') {
                    return [[strtoupper($this->station)], $this->teamPick];
                }
                if ($this->korhub !== '') {
                    return [CbmStation::stationsForAreaOrKorhub($this->korhub), $this->teamPick];
                }

                return [null, $this->teamPick];
            }

            $chosen = $this->station !== '' && in_array(strtoupper($this->station), $explicitStations, true)
                ? [strtoupper($this->station)]
                : $explicitStations;

            return [$chosen, $this->teamPick];
        }

        $userKorhubs = CbmStation::korhubsForUser($user);

        // Korhub users (without General role) are always locked to their Korhub's stations
        if (! empty($userKorhubs) && ! $user->hasAnyRole(RoleHelper::GENERAL_SCOPE_ROLES)) {
            $khStations = CbmStation::stationsForUser($user) ?? [];
            $chosen = $this->station !== '' && in_array(strtoupper($this->station), $khStations, true)
                ? [strtoupper($this->station)]
                : $khStations;
            $onlyPainting = count($userKorhubs) === 1 && $userKorhubs[0] === RoleHelper::KORHUB_PAINTING;

            return [$chosen, $onlyPainting ? 'PAINTING' : $this->teamPick];
        }

        if ($this->seesAll()) {
            if ($this->station !== '') {
                return [[strtoupper($this->station)], $this->teamPick];
            }
            if ($this->korhub !== '') {
                return [CbmStation::stationsForAreaOrKorhub($this->korhub), $this->teamPick];
            }

            return [null, $this->teamPick];
        }
        if ($this->leadsDivision()) {
            $team = app(MasterSettings::class)->teamForDivision($user->division_id) ?? 'ALL';
            $outStation = $user->hasAnyRole([RoleHelper::PIC_OUT_STA_A, RoleHelper::PIC_OUT_STA_B])
                || CbmStation::query()->where('pic_user_id', $user->id)->exists();
            $userStations = $outStation ? CbmStation::stationsForUser($user) : null;

            if ($userStations !== null) {
                $chosen = $this->station !== '' && in_array(strtoupper($this->station), $userStations, true)
                    ? [strtoupper($this->station)]
                    : $userStations;

                return [$chosen, $team];
            }

            return [$this->station !== '' ? [strtoupper($this->station)] : null, $team];
        }

        $team = app(MasterSettings::class)->teamForDivision($user->division_id) ?? 'ALL';

        return [$user->station ? [strtoupper($user->station)] : null, $team];
    }

    public function setKind(string $kind): void
    {
        $this->kind = in_array($kind, ['day', 'week', 'month', 'quarter', 'year'], true) ? $kind : 'week';
    }

    public function move(int $steps): void
    {
        $d = Carbon::parse($this->date);
        $next = match ($this->kind) {
            'day' => $d->addDays($steps),
            'week' => $d->addWeeks($steps),
            'quarter' => $d->addMonthsNoOverflow($steps * 3),
            'year' => $d->addYearsNoOverflow($steps),
            default => $d->addMonthsNoOverflow($steps),
        };
        $this->date = $next->toDateString();
    }

    public function today(): void
    {
        $this->date = now()->toDateString();
    }

    public function sortBy(string $key): void
    {
        $this->dir = $this->sort === $key && $this->dir === 'desc' ? 'asc' : 'desc';
        $this->sort = $key;
    }

    #[On('dashboard-synced')]
    public function refreshSummaries(): void
    {
        // Re-render from fresh module snapshots after DashboardHub sync.
    }

    public function render(StationKpiService $service, DashboardSummarySyncService $syncService)
    {
        $period = ReportPeriod::of($this->kind, Carbon::parse($this->date ?: now()));
        [$stations, $team] = $this->scope();

        $user = auth()->user();
        $userRoles = $user->getRoleNames()->sort()->values()->all();

        $bundle = $syncService->getOrCompute(
            DashboardSummarySyncService::MODULE_KPI_DASHBOARD,
            [
                'kind' => $this->kind,
                'date' => $this->date ?: now()->toDateString(),
                'stations' => $stations,
                'team' => $team,
                'user_roles' => $userRoles,
            ],
            function () use ($service, $user, $period, $stations, $team): array {
                $data = $service->build($period, $stations, $team);
                $tiles = app(ModuleTiles::class)->build($user, $period, $stations);
                $attention = app(AttentionList::class)->build($user, $stations);
                $pivot = app(OperationalPivot::class)->build($user, $period, $stations);
                $charts = app(OperationalCharts::class)->build($pivot, $data['rows']);

                return [
                    'data' => $data,
                    'tiles' => $tiles,
                    'attention' => $attention,
                    'pivot' => $pivot,
                    'charts' => $charts,
                ];
            },
        );

        $data = $bundle['data'];
        $tiles = $bundle['tiles'];
        $attention = $bundle['attention'];
        $pivot = $bundle['pivot'];
        $charts = $bundle['charts'];

        $sortable = ['station', 'mp_avg', 'capacity', 'used', 'utilisation', 'accuracy', 'lgt_cbm', 'compliance'];
        $key = in_array($this->sort, $sortable, true) ? $this->sort : 'capacity';
        $rows = collect($data['rows'])->sortBy(fn ($r) => $r[$key] ?? ($this->dir === 'asc' ? PHP_INT_MAX : -1), SORT_NATURAL, $this->dir === 'desc')->values();

        $explicit = StationScopeService::resolveExplicitScope($user);
        $userKorhubs = CbmStation::korhubsForUser($user);
        $isKorhubScoped = ! $explicit['explicit'] && ! empty($userKorhubs) && ! $user->hasAnyRole(RoleHelper::GENERAL_SCOPE_ROLES);
        $explicitScopedMulti = $explicit['explicit'] && is_array($explicit['stations']) && count($explicit['stations']) > 1;
        $stationOptions = $explicit['explicit'] && is_array($explicit['stations'])
            ? collect($explicit['stations'])->filter(fn (string $s): bool => $s !== '__NO_STATION__')->sort()->values()
            : ($isKorhubScoped
                ? collect(CbmStation::stationsForUser($user) ?? [])->sort()->values()
                : ($this->korhub !== ''
                    ? collect(CbmStation::stationsForAreaOrKorhub($this->korhub))->sort()->values()
                    : collect(CbmStation::masterStationCodes())->merge(array_keys((array) config('compliance.stations', [])))->unique()->sort()->values()));

        $korhubDate = $this->date ?: now()->toDateString();
        $korhubReportingCard = $syncService->getOrCompute(
            'korhub_reporting_card',
            [
                'user_id' => $user?->id,
                'roles' => $userRoles,
                'korhub' => $this->korhub,
                'stations' => $stations,
                'date' => $korhubDate,
            ],
            fn (): array => app(ReportingStationStatusService::class)->korhubReportingCard(
                $user,
                $korhubDate,
                $this->korhub !== '' ? $this->korhub : null,
                $stations,
            ),
        );

        return view('livewire.reports.kpi-dashboard', [
            'period' => $period,
            'korhubReportingCard' => $korhubReportingCard,
            'tiles' => $tiles,
            'attention' => $attention,
            'pivot' => $pivot,
            'charts' => $charts,
            'canPickStation' => $this->seesAll() || $this->leadsDivision() || $explicitScopedMulti,
            'isGeneralScope' => $this->seesAll() && ! $isKorhubScoped,
            'userKorhubs' => $userKorhubs,
            'korhubOptions' => CbmStation::korhubStationMap(),
            'tileGroups' => ModuleTiles::GROUPS,
            'rows' => $rows,
            'total' => $data['total'],
            'teamsData' => $data['teams'],
            'capacityBoard' => app(CapacityOverview::class)->build($period, $data['teams'], $stations),
            'coverage' => $data['coverage'],
            'team' => $team,
            'seesAll' => $this->seesAll(),
            'teamOptions' => ['ALL' => 'Semua tim'] + array_intersect_key(app(MasterSettings::class)->teamLabels(), array_flip(['CBM', 'AIEC', 'PAINTING', 'IRREG', 'SUPPORTING'])),
            'stationOptions' => $stationOptions,
            'lockedStation' => ($explicit['explicit'] && is_array($explicit['stations']) && count($explicit['stations']) === 1 && $explicit['stations'][0] !== '__NO_STATION__')
                ? $explicit['stations'][0]
                : ((! $this->seesAll() && ! $this->leadsDivision() && ! $explicitScopedMulti) ? ($user->station ?: null) : null),
        ])->layout('components.layouts.app', ['title' => 'Dashboard KPI']);
    }
}
