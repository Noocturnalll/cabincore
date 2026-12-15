<?php

namespace App\Livewire\Reports;

use App\Helpers\RoleHelper;
use App\Models\Airport;
use App\Models\Aoc;
use App\Models\CapacityTarget;
use App\Models\CbmStation;
use App\Models\MasterEntry;
use App\Services\Auth\ModulePermissionService;
use App\Services\Kpi\NsrdiPivotService;
use App\Services\Master\MasterSettings;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Url;
use Livewire\Component;

/** NSRDI deployed vs closed per AOC, station and day for one DJA week - the pivot shown at the Thursday meeting. */
class NsrdiPivot extends Component
{
    #[Url(as: 'tab')]
    public string $tab = 'ALL';

    #[Url(as: 'd')]
    public string $date = '';

    /** @var array<string, array<string, int>> station => aoc => target */
    public array $matrixTargets = [];

    /** @var array<int, string> */
    public array $matrixStations = [];

    public string $newStationCode = '';

    public function mount(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'nsrdi_pivot');
        $this->date = $this->date ?: now()->toDateString();
        $this->loadMatrixTargets();
    }

    public function loadMatrixTargets(): void
    {
        $existing = MasterEntry::where('type', 'kpi_target')->where('is_active', true)->get();

        $this->matrixStations = NsrdiPivotService::STATION_ORDER;
        $aocs = ['JT', 'ID', 'IU', 'IW'];

        $mapped = [];
        foreach ($existing as $e) {
            $sta = strtoupper(trim((string) ($e->attrs['station'] ?? '')));
            $aoc = strtoupper(trim((string) ($e->attrs['aoc'] ?? '')));
            $mapped[$sta][$aoc] = (int) ($e->attrs['target'] ?? 0);
        }

        $matrix = [];
        foreach ($this->matrixStations as $sta) {
            foreach ($aocs as $aoc) {
                $matrix[$sta][$aoc] = (int) ($mapped[$sta][$aoc] ?? 0);
            }
        }

        $this->matrixTargets = $matrix;
    }

    public function addStation(): void
    {
        $sta = strtoupper(trim($this->newStationCode));
        if ($sta !== '' && in_array($sta, NsrdiPivotService::STATION_ORDER, true) && ! in_array($sta, $this->matrixStations, true)) {
            $this->matrixStations[] = $sta;
            foreach (['JT', 'ID', 'IU', 'IW'] as $aoc) {
                $this->matrixTargets[$sta][$aoc] = 0;
            }
            $this->newStationCode = '';
        }
    }

    public function saveMatrixTargets(): void
    {
        $aocSums = ['JT' => 0, 'ID' => 0, 'IU' => 0, 'IW' => 0];

        foreach ($this->matrixTargets as $sta => $aocs) {
            if (! in_array($sta, NsrdiPivotService::STATION_ORDER, true)) {
                continue;
            }
            foreach ($aocs as $aoc => $val) {
                $num = max(0, (int) $val);
                $aocSums[$aoc] = ($aocSums[$aoc] ?? 0) + $num;

                MasterEntry::updateOrCreate(
                    ['type' => 'kpi_target', 'code' => "{$sta}-{$aoc}"],
                    [
                        'label' => "{$sta} / {$aoc}",
                        'attrs' => ['station' => $sta, 'aoc' => $aoc, 'target' => $num],
                        'is_active' => true,
                    ]
                );
            }
        }

        // Keep CapacityTarget in sync with column totals
        foreach ($aocSums as $aoc => $sum) {
            CapacityTarget::updateOrCreate(['aoc' => $aoc], ['target_nsrdi' => $sum]);
        }

        MasterSettings::flush();
        Cache::increment('cbm_nsrdi_pivot_ver');
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Data target berhasil diperbarui.']);
    }

    #[Url(as: 'kh')]
    public string $korhub = '';

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
    }

    public function move(int $weeks): void
    {
        $this->date = Carbon::parse($this->date)->addWeeks($weeks)->toDateString();
    }

    public function thisWeek(): void
    {
        $this->date = now()->toDateString();
    }

    public function render(NsrdiPivotService $service)
    {
        $user = auth()->user();
        $userStations = CbmStation::stationsForUser($user);
        $isGeneral = $userStations === null && ($user->can('registry.view_all') || $user->hasAnyRole(RoleHelper::GENERAL_SCOPE_ROLES));

        if ($userStations !== null) {
            $stations = $userStations;
        } elseif ($this->korhub !== '') {
            $stations = CbmStation::stationsForAreaOrKorhub($this->korhub);
        } else {
            $stations = ! $user->can('registry.view_all') && $user->station ? [strtoupper($user->station)] : null;
        }

        $start = NsrdiPivotService::weekStart(Carbon::parse($this->date ?: now()));
        $ver = (int) Cache::get('cbm_nsrdi_pivot_ver', 1);
        $cacheKey = 'cbm_nsrdi_pivot_v3_'.$ver.'_'.md5(json_encode([$start->toDateString(), $stations]));
        $data = Cache::remember($cacheKey, 30, fn () => $service->build($start, $stations));

        // tabs: strictly the four main airlines: JT, ID, IU, IW
        $coreAocs = ['JT', 'ID', 'IU', 'IW'];
        $tabs = collect($coreAocs)->mapWithKeys(fn ($code) => [$code => $data['aocs'][$code] ?? []]);
        $tab = in_array($this->tab, ['ALL', 'TARGET', 'JT', 'ID', 'IU', 'IW'], true) ? $this->tab : 'ALL';

        return view('livewire.reports.nsrdi-pivot', [
            'start' => $start,
            'end' => $start->copy()->addDays(6),
            'data' => $data,
            'tabs' => $tabs,
            'tab' => $tab,
            'isGeneral' => $isGeneral,
            'korhubOptions' => CbmStation::korhubStationMap(),
            'userKorhubs' => CbmStation::korhubsForUser($user),
            'aocNames' => Aoc::pluck('name', 'code'),
            'stationNames' => Airport::pluck('nama', 'kode'),
        ])->layout('components.layouts.app', ['title' => 'DJA & NSRDI per AOC']);
    }
}
