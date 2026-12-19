<?php

namespace App\Livewire\Modules\Fumigation;

use App\Models\Airport;
use App\Models\CbmStation;
use App\Models\FumigationWo;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use App\Services\Fumigation\FumigationMonitoringService;
use App\Services\Fumigation\FumigationWoSyncService;
use App\Services\Master\MasterSettings;
use App\Support\ScrollPaginator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(as: 'tab')]
    public string $activeTab = 'wo'; // 'wo' | 'monitoring'

    #[Url]
    public string $search = '';

    #[Url]
    public string $stationFilter = '';

    #[Url]
    public string $sourceFilter = '';

    #[Url]
    public string $statusFilter = '';

    #[Url(as: 'airline')]
    public string $airlineFilter = '';

    #[Url(as: 'mstat')]
    public string $monitoringStatusFilter = '';

    public string $monitoringAcStatusFilter = 'Aktif';

    public string $monitoringSearch = '';

    public bool $showModal = false;

    #[Locked]
    public ?int $editingId = null;

    // Form attributes for manual entry / editing
    public string $wo_number = '';

    public string $aircraft_registration = '';

    public string $date = '';

    public string $station = 'CGK';

    public string $chemical_used = 'Permethrin 10%';

    public string $dosage = '';

    public string $performed_by = '';

    public string $description = 'Fumigasi Cockpit & Cabin Area';

    public string $status = 'Closed';

    public string $remarks = '';

    public function mount(FumigationWoSyncService $syncService): void
    {
        $this->date = now()->toDateString();
        if (! in_array($this->activeTab, ['wo', 'monitoring'], true)) {
            $this->activeTab = 'wo';
        }
        $syncService->syncAllFromWoLogs();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['wo', 'monitoring'], true) ? $tab : 'wo';
        $this->resetPage();
    }

    public function setAirlineFilter(string $code): void
    {
        $clean = strtoupper(trim($code));
        $this->airlineFilter = ($clean !== '' && array_key_exists($clean, FumigationMonitoringService::AIRLINE_INTERVALS))
            ? $clean
            : '';
        $this->resetPage();
    }

    public function updatingMonitoringSearch(): void
    {
        $this->resetPage();
    }

    public function updatingMonitoringStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingMonitoringAcStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingAirlineFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStationFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSourceFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function syncFromWoLogs(FumigationWoSyncService $syncService): void
    {
        $this->authorizeManage();

        $result = $syncService->syncAllFromWoLogs();
        $this->resetPage();

        $removedSuffix = ($result['removed'] ?? 0) > 0
            ? ", {$result['removed']} data non-fumigasi dibersihkan"
            : '';

        session()->flash(
            'message',
            "Sinkronisasi selesai: {$result['scanned']} WO diperiksa, {$result['created']} data baru ditambahkan, {$result['updated']} data diperbarui{$removedSuffix}."
        );
    }

    public function openCreateModal(?string $aircraftRegistration = null): void
    {
        $this->authorizeManage();

        $this->resetValidation();
        $this->editingId = null;
        $this->reset(['wo_number', 'aircraft_registration', 'dosage', 'performed_by', 'remarks']);
        if ($aircraftRegistration !== null && trim($aircraftRegistration) !== '') {
            $this->aircraft_registration = strtoupper(trim($aircraftRegistration));
        }
        $this->chemical_used = 'Permethrin 10%';
        $this->description = 'Fumigasi Cockpit & Cabin Area';
        $this->status = 'Closed';
        $this->date = now()->toDateString();
        $allowedStations = CbmStation::operationalStationsForUser(auth()->user());
        $this->station = ($allowedStations !== null && ! empty($allowedStations)) ? $allowedStations[0] : 'CGK';
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $this->authorizeManage();

        $record = FumigationWo::findOrFail($id);
        $allowedStations = CbmStation::operationalStationsForUser(auth()->user());
        $recordStation = strtoupper(trim((string) $record->station));
        if ($allowedStations !== null && ! in_array($recordStation, $allowedStations, true)) {
            abort(403, 'Station berada di luar cakupan wilayah Anda.');
        }

        $this->resetValidation();
        $this->editingId = $record->id;
        $this->wo_number = (string) $record->wo_number;
        $this->aircraft_registration = (string) $record->aircraft_registration;
        $this->date = $record->date?->toDateString() ?? now()->toDateString();
        $this->station = $recordStation !== '' ? $recordStation : 'CGK';
        $this->chemical_used = (string) ($record->chemical_used ?? '');
        $this->dosage = (string) ($record->dosage ?? '');
        $this->performed_by = (string) ($record->performed_by ?? '');
        $this->description = (string) ($record->description ?? '');
        $this->status = (string) ($record->status ?: 'Open');
        $this->remarks = (string) ($record->remarks ?? '');
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->editingId = null;
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->authorizeManage();

        $allowedStations = CbmStation::operationalStationsForUser(auth()->user());

        $this->validate([
            'wo_number' => 'required|string|max:64',
            'aircraft_registration' => 'required|string|max:32',
            'date' => 'required|date',
            'station' => 'required|string|max:10',
            'status' => ['required', 'string', Rule::in(['Open', 'In Progress', 'Closed'])],
            'description' => 'nullable|string|max:1000',
        ]);

        $cleanStation = strtoupper(trim($this->station));
        if ($allowedStations !== null && ! in_array($cleanStation, $allowedStations, true)) {
            $this->addError('station', 'Station berada di luar cakupan wilayah Anda.');

            return;
        }

        $payload = [
            'wo_number' => strtoupper(trim($this->wo_number)),
            'aircraft_registration' => strtoupper(trim($this->aircraft_registration)),
            'date' => $this->date,
            'station' => $cleanStation,
            'chemical_used' => trim($this->chemical_used) ?: null,
            'dosage' => trim($this->dosage) ?: null,
            'performed_by' => trim($this->performed_by) ?: null,
            'description' => trim($this->description) ?: 'Fumigasi Cockpit & Cabin Area',
            'remarks' => trim($this->remarks) ?: null,
            'status' => $this->status,
        ];

        if ($this->editingId !== null) {
            $record = FumigationWo::findOrFail($this->editingId);
            $recordStation = strtoupper(trim((string) $record->station));
            if ($allowedStations !== null && ! in_array($recordStation, $allowedStations, true)) {
                abort(403, 'Station berada di luar cakupan wilayah Anda.');
            }

            $record->update($payload);
            $this->closeModal();
            session()->flash('message', 'Catatan WO Fumigasi berhasil diperbarui.');

            return;
        }

        FumigationWo::create($payload + [
            'source' => 'Manual Record',
        ]);

        $this->closeModal();
        session()->flash('message', 'Catatan pengerjaan WO Fumigasi berhasil disimpan.');
    }

    private function authorizeManage(): void
    {
        $user = auth()->user();
        RbacTierService::authorizeWrite($user);
        ModulePermissionService::authorizeManage($user, 'fumigation');
    }

    public function render()
    {
        $user = auth()->user();

        $summaryBase = FumigationWo::query()
            ->when($this->stationFilter !== '', fn ($q) => $q->where('station', $this->stationFilter));
        CbmStation::applyOperationalStationScope($summaryBase, $user, 'station');

        $summaryRows = $summaryBase
            ->selectRaw("COALESCE(source, '') as src, LOWER(COALESCE(status, 'open')) as st, COUNT(*) as cnt")
            ->groupByRaw("COALESCE(source, ''), LOWER(COALESCE(status, 'open'))")
            ->get();

        $summary = [
            'total' => 0,
            'dja_wo' => 0,
            'unplanned_wo' => 0,
            'manual' => 0,
            'open' => 0,
            'closed' => 0,
        ];

        foreach ($summaryRows as $row) {
            $cnt = (int) $row->cnt;
            $summary['total'] += $cnt;
            if ($row->src === 'DJA WO') {
                $summary['dja_wo'] += $cnt;
            } elseif ($row->src === 'Unplanned WO') {
                $summary['unplanned_wo'] += $cnt;
            } elseif ($row->src === 'Manual Record') {
                $summary['manual'] += $cnt;
            }

            if ($row->st === 'closed') {
                $summary['closed'] += $cnt;
            } else {
                $summary['open'] += $cnt;
            }
        }

        $query = FumigationWo::query()
            ->when($this->stationFilter !== '', fn ($q) => $q->where('station', $this->stationFilter))
            ->when($this->sourceFilter !== '', fn ($q) => $q->where('source', $this->sourceFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->whereRaw("LOWER(COALESCE(status, 'open')) = ?", [strtolower($this->statusFilter)]))
            ->when(trim($this->search) !== '', function ($q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sq) use ($term): void {
                    $sq->where('wo_number', 'like', $term)
                        ->orWhere('aircraft_registration', 'like', $term)
                        ->orWhere('performed_by', 'like', $term)
                        ->orWhere('chemical_used', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhere('remarks', 'like', $term)
                        ->orWhere('source', 'like', $term)
                        ->orWhere('status', 'like', $term);
                });
            });
        CbmStation::applyOperationalStationScope($query, $user, 'station');

        $records = $query
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->scrollPaginate(25);

        $stations = Airport::where('status', 'Aktif')->orderBy('kode')->get(['kode', 'kota']);
        $chemicals = app(MasterSettings::class)->labels('fumigation_chemical', ['Permethrin 10%']);
        $canManage = ModulePermissionService::canManage($user, 'fumigation');

        $monitoring = app(FumigationMonitoringService::class)->buildMonitoring([
            'airline' => $this->airlineFilter,
            'status' => $this->monitoringStatusFilter,
            'ac_status' => $this->monitoringAcStatusFilter,
            'search' => $this->monitoringSearch,
        ]);

        $monitoringRows = ScrollPaginator::fromCollection($monitoring['rows'], 25);

        return view('livewire.modules.fumigation.index', [
            'records' => $records,
            'stations' => $stations,
            'chemicals' => $chemicals,
            'summary' => $summary,
            'canManage' => $canManage,
            'monitoringRows' => $monitoringRows,
            'monitoringSummary' => $monitoring['summary'],
            'airlineCounts' => $monitoring['airline_counts'],
            'airlineIntervals' => $monitoring['intervals'],
        ])->layout('components.layouts.app', ['title' => 'Fumigasi Cabin & Cockpit']);
    }
}
