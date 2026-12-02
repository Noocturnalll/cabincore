<?php

namespace App\Livewire\Master;

use App\Models\Airport;
use App\Models\CapacityStation;
use App\Models\CapacityTarget;
use App\Models\Division;
use App\Services\Kpi\ManHourService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

class CapacityConfig extends Component
{
    #[Url(as: 'div')]
    public string $divisionTab = 'cbm';

    public $activeTab = 'stations';

    public $stations;

    public $targets;

    /** @var array<int, array{effective_days_per_year: int|string, effective_hours_per_day: float|string}> */
    public array $unitWorkConfigs = [];

    // For creating/editing station
    public $station_id;

    public $order_no;

    public $kh_region;

    public $group_type;

    public $station_code;

    public $code_store;

    public $working_hours;

    public $tech_day;

    public $tech_night;

    // For targets
    public $target_jt;

    public $target_iu;

    public $target_id;

    public $target_iw;

    // For ACSC surveillance monthly targets
    public $target_surv_id;

    public $target_surv_jt;

    public $target_surv_iu;

    public $target_surv_iw;

    public $isModalOpen = false;

    public function mount()
    {
        if (! in_array($this->divisionTab, ['cbm', 'painting', 'aiec', 'work_units'], true)) {
            $this->divisionTab = 'cbm';
        }
        $this->loadData();
    }

    public function setDivisionTab(string $div): void
    {
        $this->divisionTab = in_array($div, ['cbm', 'painting', 'aiec', 'work_units'], true) ? $div : 'cbm';
    }

    public function loadData()
    {
        $this->stations = CapacityStation::orderBy('order_no')->get();
        $this->targets = CapacityTarget::all()->keyBy('aoc');

        $this->target_jt = $this->targets['JT']->target_nsrdi ?? 10;
        $this->target_iu = $this->targets['IU']->target_nsrdi ?? 18;
        $this->target_id = $this->targets['ID']->target_nsrdi ?? 15;
        $this->target_iw = $this->targets['IW']->target_nsrdi ?? 12;

        $this->target_surv_id = $this->targets['ID']->target_surveillance_monthly ?? 17;
        $this->target_surv_jt = $this->targets['JT']->target_surveillance_monthly ?? 17;
        $this->target_surv_iu = $this->targets['IU']->target_surveillance_monthly ?? 17;
        $this->target_surv_iw = $this->targets['IW']->target_surveillance_monthly ?? 14;

        $this->loadUnitWorkConfigs();
    }

    public function loadUnitWorkConfigs(): void
    {
        $configs = [];
        foreach (Division::query()->where('status', 'Aktif')->orderBy('name')->get() as $division) {
            $configs[(int) $division->id] = [
                'effective_days_per_year' => $division->effectiveDaysPerYear(),
                'effective_hours_per_day' => $division->effectiveHoursPerDay(),
            ];
        }
        $this->unitWorkConfigs = $configs;
    }

    public function saveUnitWorkConfigs(): void
    {
        $this->validate([
            'unitWorkConfigs.*.effective_days_per_year' => 'required|integer|min:1|max:366',
            'unitWorkConfigs.*.effective_hours_per_day' => 'required|numeric|min:0.5|max:24',
        ], [], [
            'unitWorkConfigs.*.effective_days_per_year' => 'effective days / tahun',
            'unitWorkConfigs.*.effective_hours_per_day' => 'effective hours / hari',
        ]);

        foreach ($this->unitWorkConfigs as $divisionId => $cfg) {
            Division::query()->whereKey((int) $divisionId)->update([
                'effective_days_per_year' => (int) $cfg['effective_days_per_year'],
                'effective_hours_per_day' => round((float) $cfg['effective_hours_per_day'], 2),
            ]);
        }

        $this->loadUnitWorkConfigs();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Effective Days & Effective Hours per unit kerja berhasil disimpan.']);
    }

    public function setTab($tab)
    {
        $this->activeTab = in_array($tab, ['stations', 'targets', 'surveillance'], true) ? $tab : 'stations';
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetInputFields();
    }

    public function createStation()
    {
        $this->resetInputFields();
        $this->isModalOpen = true;
    }

    public function editStation($id)
    {
        $station = CapacityStation::findOrFail($id);
        $this->station_id = $station->id;
        $this->order_no = $station->order_no;
        $this->kh_region = $station->kh_region;
        $this->group_type = $station->group_type;
        $this->station_code = $station->station_code;
        $this->code_store = $station->code_store;
        $this->working_hours = $station->working_hours;
        $this->tech_day = $station->tech_day;
        $this->tech_night = $station->tech_night;

        $this->isModalOpen = true;
    }

    public function deleteStation($id)
    {
        CapacityStation::findOrFail($id)->delete();
        $this->loadData();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Station berhasil dihapus.']);
    }

    public function saveStation()
    {
        $this->validate([
            'order_no' => 'nullable|integer|min:0',
            'kh_region' => 'required|string|max:50',
            'group_type' => 'nullable|string|max:50',
            'station_code' => ['required', 'string', 'max:10', Rule::unique('capacity_stations', 'station_code')->ignore($this->station_id)],
            'code_store' => 'nullable|string|max:50',
            'working_hours' => 'nullable|string|max:50',
            'tech_day' => 'nullable|integer|min:0',
            'tech_night' => 'nullable|integer|min:0',
        ], [], [
            'kh_region' => 'KH region', 'station_code' => 'station', 'order_no' => 'order no',
            'tech_day' => 'teknisi day', 'tech_night' => 'teknisi night',
        ]);

        CapacityStation::updateOrCreate(
            ['id' => $this->station_id],
            [
                'order_no' => $this->order_no,
                'kh_region' => $this->kh_region,
                'group_type' => $this->group_type,
                'station_code' => $this->station_code,
                'code_store' => $this->code_store,
                'working_hours' => $this->working_hours,
                'tech_day' => $this->tech_day === '' ? null : $this->tech_day,
                'tech_night' => $this->tech_night === '' ? null : $this->tech_night,
            ]
        );

        $this->isModalOpen = false;
        $this->resetInputFields();
        $this->loadData();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Station berhasil disimpan.']);
    }

    public function resetInputFields()
    {
        $this->station_id = null;
        $this->order_no = null;
        $this->kh_region = '';
        $this->group_type = '';
        $this->station_code = '';
        $this->code_store = '';
        $this->working_hours = '';
        $this->tech_day = null;
        $this->tech_night = null;
        $this->resetValidation();
    }

    public function updateTargets()
    {
        $this->validate([
            'target_jt' => 'required|integer|min:0|max:9999',
            'target_iu' => 'required|integer|min:0|max:9999',
            'target_id' => 'required|integer|min:0|max:9999',
            'target_iw' => 'required|integer|min:0|max:9999',
        ], [], [
            'target_jt' => 'target JT',
            'target_iu' => 'target IU',
            'target_id' => 'target ID',
            'target_iw' => 'target IW',
        ]);

        CapacityTarget::updateOrCreate(['aoc' => 'JT'], ['target_nsrdi' => $this->target_jt]);
        CapacityTarget::updateOrCreate(['aoc' => 'IU'], ['target_nsrdi' => $this->target_iu]);
        CapacityTarget::updateOrCreate(['aoc' => 'ID'], ['target_nsrdi' => $this->target_id]);
        CapacityTarget::updateOrCreate(['aoc' => 'IW'], ['target_nsrdi' => $this->target_iw]);

        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Targets updated successfully.']);
        $this->loadData();
    }

    public function updateSurveillanceTargets()
    {
        $this->validate([
            'target_surv_id' => 'required|integer|min:0|max:9999',
            'target_surv_jt' => 'required|integer|min:0|max:9999',
            'target_surv_iu' => 'required|integer|min:0|max:9999',
            'target_surv_iw' => 'required|integer|min:0|max:9999',
        ], [], [
            'target_surv_id' => 'target Batik Air',
            'target_surv_jt' => 'target Lion Air',
            'target_surv_iu' => 'target Super Air Jet',
            'target_surv_iw' => 'target Wings Air',
        ]);

        CapacityTarget::updateOrCreate(['aoc' => 'ID'], ['target_surveillance_monthly' => $this->target_surv_id]);
        CapacityTarget::updateOrCreate(['aoc' => 'JT'], ['target_surveillance_monthly' => $this->target_surv_jt]);
        CapacityTarget::updateOrCreate(['aoc' => 'IU'], ['target_surveillance_monthly' => $this->target_surv_iu]);
        CapacityTarget::updateOrCreate(['aoc' => 'IW'], ['target_surveillance_monthly' => $this->target_surv_iw]);

        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Target surveillance bulanan berhasil disimpan.']);
        $this->loadData();
    }

    public function render()
    {
        return view('livewire.master.capacity-config', [
            'airports' => Airport::where('status', 'Aktif')->orderBy('kode')->get(),
            'unitCapacity' => app(ManHourService::class)->unitWorkCapacity(),
        ])->layout('components.layouts.app', ['title' => 'Master Capacity']);
    }
}
