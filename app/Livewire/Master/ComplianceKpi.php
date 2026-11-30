<?php

namespace App\Livewire\Master;

use App\Helpers\RoleHelper;
use App\Models\Airport;
use App\Models\ComplianceStationConfig;
use App\Models\KpiDefinition;
use App\Services\Master\MasterSettings;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class ComplianceKpi extends Component
{
    #[Url(as: 'tab')]
    public string $activeTab = 'compliance';

    public string $search = '';

    // Compliance Station Modal
    public bool $isCompOpen = false;

    #[Locked]
    public ?int $compId = null;

    public string $station_code = '';

    /** @var array<int, string> */
    public array $selected_shifts = ['Pagi', 'Malam'];

    public string $since_date = '';

    public int $comp_sort_order = 0;

    public bool $comp_active = true;

    // KPI Definition Modal
    public bool $isKpiOpen = false;

    #[Locked]
    public ?int $kpiId = null;

    public string $kpi_key = '';

    public string $category_key = '';

    public string $category_label = '';

    public int $category_sort = 1;

    public string $kpi_name = '';

    public string $cadence = 'month';

    public string $source = 'manual';

    public string $unit = 'percent';

    public string $target = '0';

    public string $annual_target = '';

    public int $kpi_sort_order = 0;

    public bool $kpi_active = true;

    public function mount(): void
    {
        abort_unless($this->canAccess(), 403);
        if (! in_array($this->activeTab, ['compliance', 'kpi'], true)) {
            $this->activeTab = 'compliance';
        }
    }

    private function canAccess(): bool
    {
        $user = auth()->user();

        return (bool) $user && ($user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA]) || $user->can('master.system.view'));
    }

    private function canManage(): bool
    {
        $user = auth()->user();

        return (bool) $user && ($user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY]) || $user->can('master.system.manage'));
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['compliance', 'kpi'], true) ? $tab : 'compliance';
        $this->search = '';
    }

    public function create(): void
    {
        if ($this->activeTab === 'compliance') {
            $this->createCompliance();
        } else {
            $this->createKpi();
        }
    }

    public function createCompliance(): void
    {
        abort_unless($this->canManage(), 403);
        $this->compId = null;
        $this->station_code = '';
        $this->selected_shifts = ['Pagi', 'Malam'];
        $this->since_date = now()->startOfMonth()->toDateString();
        $this->comp_sort_order = (int) ComplianceStationConfig::max('sort_order') + 1;
        $this->comp_active = true;
        $this->resetValidation();
        $this->isCompOpen = true;
    }

    public function editCompliance(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $row = ComplianceStationConfig::findOrFail($id);
        $this->compId = $row->id;
        $this->station_code = (string) $row->station_code;
        $this->selected_shifts = array_values((array) ($row->shifts ?? ['Pagi', 'Malam']));
        $this->since_date = $row->since_date?->toDateString() ?? now()->startOfMonth()->toDateString();
        $this->comp_sort_order = (int) $row->sort_order;
        $this->comp_active = (bool) $row->is_active;
        $this->resetValidation();
        $this->isCompOpen = true;
    }

    public function saveCompliance(): void
    {
        abort_unless($this->canManage(), 403);
        $this->station_code = strtoupper(trim($this->station_code));

        $this->validate([
            'station_code' => ['required', 'string', 'max:10', Rule::unique('compliance_station_configs', 'station_code')->ignore($this->compId)],
            'selected_shifts' => ['required', 'array', 'min:1'],
            'since_date' => ['required', 'date'],
            'comp_sort_order' => ['integer', 'min:0', 'max:9999'],
        ], [], [
            'station_code' => 'kode station',
            'selected_shifts' => 'shift wajib lapor',
            'since_date' => 'mulai berlaku',
        ]);

        ComplianceStationConfig::updateOrCreate(
            ['id' => $this->compId],
            [
                'station_code' => $this->station_code,
                'shifts' => array_values(array_unique($this->selected_shifts)),
                'since_date' => $this->since_date,
                'sort_order' => $this->comp_sort_order,
                'is_active' => $this->comp_active,
            ]
        );
        ComplianceStationConfig::flushCache();
        $this->isCompOpen = false;
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Konfigurasi compliance station {$this->station_code} disimpan."]);
    }

    public function toggleCompliance(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $row = ComplianceStationConfig::findOrFail($id);
        $row->update(['is_active' => ! $row->is_active]);
        ComplianceStationConfig::flushCache();
    }

    public function deleteCompliance(int $id): void
    {
        abort_unless($this->canManage(), 403);
        ComplianceStationConfig::findOrFail($id)->delete();
        ComplianceStationConfig::flushCache();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Station compliance dihapus.']);
    }

    public function createKpi(): void
    {
        abort_unless($this->canManage(), 403);
        $this->kpiId = null;
        $this->kpi_key = '';
        $this->category_key = 'operational_reliability';
        $this->category_label = 'Operational Reliability & Control';
        $this->category_sort = 1;
        $this->kpi_name = '';
        $this->cadence = 'month';
        $this->source = 'manual';
        $this->unit = 'percent';
        $this->target = '95';
        $this->annual_target = '';
        $this->kpi_sort_order = (int) KpiDefinition::max('sort_order') + 1;
        $this->kpi_active = true;
        $this->resetValidation();
        $this->isKpiOpen = true;
    }

    public function editKpi(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $row = KpiDefinition::findOrFail($id);
        $this->kpiId = $row->id;
        $this->kpi_key = (string) $row->kpi_key;
        $this->category_key = (string) $row->category_key;
        $this->category_label = (string) $row->category_label;
        $this->category_sort = (int) $row->category_sort;
        $this->kpi_name = (string) $row->name;
        $this->cadence = (string) $row->cadence;
        $this->source = (string) $row->source;
        $this->unit = (string) $row->unit;
        $this->target = (string) $row->target;
        $this->annual_target = $row->annual_target !== null ? (string) $row->annual_target : '';
        $this->kpi_sort_order = (int) $row->sort_order;
        $this->kpi_active = (bool) $row->is_active;
        $this->resetValidation();
        $this->isKpiOpen = true;
    }

    public function saveKpi(): void
    {
        abort_unless($this->canManage(), 403);
        $this->kpi_key = strtolower(preg_replace('/[^a-zA-Z0-9_]+/', '_', trim($this->kpi_key)) ?? '');
        $this->category_key = strtolower(preg_replace('/[^a-zA-Z0-9_]+/', '_', trim($this->category_key)) ?? '');

        $this->validate([
            'kpi_key' => ['required', 'string', 'max:80', Rule::unique('kpi_definitions', 'kpi_key')->ignore($this->kpiId)],
            'category_key' => ['required', 'string', 'max:60'],
            'category_label' => ['required', 'string', 'max:150'],
            'kpi_name' => ['required', 'string', 'max:255'],
            'cadence' => ['required', Rule::in(['month', 'quarter', 'year'])],
            'unit' => ['required', Rule::in(['percent', 'count', 'score'])],
            'target' => ['required', 'numeric'],
            'annual_target' => ['nullable', 'numeric'],
        ], [], [
            'kpi_key' => 'kode KPI',
            'category_label' => 'nama kategori KPI',
            'kpi_name' => 'nama indikator KPI',
        ]);

        KpiDefinition::updateOrCreate(
            ['id' => $this->kpiId],
            [
                'kpi_key' => $this->kpi_key,
                'category_key' => $this->category_key,
                'category_label' => trim($this->category_label),
                'category_sort' => $this->category_sort,
                'name' => trim($this->kpi_name),
                'cadence' => $this->cadence,
                'source' => trim($this->source) ?: 'manual',
                'unit' => $this->unit,
                'target' => (float) $this->target,
                'annual_target' => $this->annual_target !== '' ? (float) $this->annual_target : null,
                'sort_order' => $this->kpi_sort_order,
                'is_active' => $this->kpi_active,
            ]
        );

        // Keep category label consistent across the same category_key
        KpiDefinition::where('category_key', $this->category_key)
            ->update(['category_label' => trim($this->category_label)]);

        KpiDefinition::flushCache();
        $this->isKpiOpen = false;
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Definisi KPI Scorecard berhasil disimpan.']);
    }

    public function toggleKpi(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $row = KpiDefinition::findOrFail($id);
        $row->update(['is_active' => ! $row->is_active]);
        KpiDefinition::flushCache();
    }

    public function deleteKpi(int $id): void
    {
        abort_unless($this->canManage(), 403);
        KpiDefinition::findOrFail($id)->delete();
        KpiDefinition::flushCache();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Indikator KPI dihapus.']);
    }

    public function close(): void
    {
        $this->isCompOpen = false;
        $this->isKpiOpen = false;
    }

    public function render()
    {
        $complianceRows = ComplianceStationConfig::query()
            ->when($this->activeTab === 'compliance' && $this->search !== '', fn ($q) => $q->where('station_code', 'like', "%{$this->search}%"))
            ->orderBy('sort_order')
            ->orderBy('station_code')
            ->get();

        $kpiRows = KpiDefinition::query()
            ->when($this->activeTab === 'kpi' && $this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('category_label', 'like', "%{$this->search}%")
                ->orWhere('kpi_key', 'like', "%{$this->search}%")))
            ->orderBy('category_sort')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $shiftOptions = app(MasterSettings::class)->shiftLabels();
        $airports = Airport::where('status', 'Aktif')->orderBy('kode')->get(['kode', 'nama']);

        return view('livewire.master.compliance-kpi', [
            'complianceRows' => $complianceRows,
            'kpiRows' => $kpiRows,
            'shiftOptions' => $shiftOptions,
            'airports' => $airports,
            'canManage' => $this->canManage(),
        ])->layout('components.layouts.app', ['title' => 'Compliance & KPI Settings']);
    }
}
