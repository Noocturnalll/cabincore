<?php

namespace App\Livewire\Modules\CmlLog;

use App\Exports\CmlExport;
use App\Exports\SpecialistProjectExport;
use App\Imports\CmlImport;
use App\Livewire\Traits\WithAdvancedFilter;
use App\Livewire\Traits\WithLogTable;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Notifications\SystemNotification;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Dja\LocalLogDeletionService;
use App\Support\CmlKind;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    use WithAdvancedFilter, WithFileUploads, WithLogTable, WithPagination;

    public $file;

    public $isImportModalOpen = false;

    public string $activeTab = 'logs'; // 'logs' | 'transit' | 'dbi' | 'afml' | 'other' | 'all' | 'pivot'

    public array $selectedLogs = [];

    public bool $selectAllLogs = false;

    public function mount()
    {
        if (request('tab') === 'pivot') {
            $this->activeTab = 'pivot';
        }

        $this->mountWithAdvancedFilter();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['logs', 'transit', 'dbi', 'afml', 'other', 'all', 'pivot'], true) ? $tab : 'logs';
        $this->selectedLogs = [];
        $this->selectAllLogs = false;
        $this->resetPage();
    }

    public function updatedSelectAllLogs($value): void
    {
        if ($value) {
            $this->selectedLogs = $this->baseQuery()
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->toArray();
        } else {
            $this->selectedLogs = [];
        }
    }

    /**
     * Move / reclassify checked CML rows to another CBM CML sub-type tab
     * ('CML', 'TRANSIT', 'DBI', 'OTHER') while keeping them in total CML calculations.
     */
    public function moveSelectedToKind(string $targetKind): void
    {
        $targetKind = strtoupper(trim($targetKind));
        if (! in_array($targetKind, CmlKind::ALL_KINDS, true) || empty($this->selectedLogs)) {
            return;
        }

        $taskTypeLabel = match ($targetKind) {
            CmlKind::CML => 'CML DEFECT',
            CmlKind::TRANSIT => 'TRANSIT CHECK',
            CmlKind::DBI => 'DBI',
            CmlKind::AFML => 'AFML',
            CmlKind::OTHER => 'OTHER',
        };

        $updateQuery = CmlLog::whereIn('id', $this->selectedLogs);
        CbmStation::applyOperationalStationScope($updateQuery, auth()->user(), 'station');

        $payload = [
            'kind' => $targetKind,
            'task_type' => $taskTypeLabel,
        ];
        if ($targetKind === CmlKind::AFML) {
            $payload['doc_type'] = 'AFML';
        } else {
            (clone $updateQuery)
                ->whereRaw("UPPER(TRIM(COALESCE(doc_type, ''))) IN ('AFML', 'AIRCRAFT FLIGHT MAINTENANCE LOG')")
                ->update(['doc_type' => $targetKind === CmlKind::DBI ? 'DBI' : 'CML']);
        }

        $count = $updateQuery->update($payload);

        $this->selectedLogs = [];
        $this->selectAllLogs = false;

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "{$count} baris CML berhasil dipindahkan ke tab {$taskTypeLabel}.",
        ]);
    }

    /** Delete single CML / DBI row strictly from local database. */
    public function deleteLog(int $id, LocalLogDeletionService $deletionService): void
    {
        $log = CmlLog::findOrFail($id);
        $deleted = $deletionService->deleteLog($log, 'cml', auth()->user());
        $this->selectedLogs = array_values(array_filter(
            $this->selectedLogs,
            static fn ($selectedId): bool => (int) $selectedId !== $id
        ));

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "{$deleted['kind']} {$deleted['doc_no']} dihapus dari database lokal (GSS R01 tidak berubah).",
        ]);
    }

    /** Bulk delete selected CML / DBI rows strictly from local database. */
    public function deleteSelectedLogs(LocalLogDeletionService $deletionService): void
    {
        if (empty($this->selectedLogs)) {
            return;
        }

        $count = $deletionService->deleteMany(CmlLog::class, $this->selectedLogs, 'cml', auth()->user());
        $this->selectedLogs = [];
        $this->selectAllLogs = false;

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "{$count} data CML/DBI dihapus dari database lokal (GSS R01 tidak berubah).",
        ]);
    }

    public function openWaModal(): void
    {
        $startDate = $this->dateStart ?: now()->startOfMonth()->toDateString();
        $endDate = $this->dateEnd ?: now()->toDateString();
        $station = $this->filterStation ?: null;

        $this->dispatch('open-wa-report-modal',
            module: 'cml',
            startDate: $startDate,
            endDate: $endDate,
            station: $station
        );
    }

    public function importCml()
    {
        RbacTierService::authorizeWrite();

        $this->validate([
            'file' => 'required|file|extensions:xlsx,xls,xlsm,csv|max:51200',
        ]);

        try {
            $import = new CmlImport;
            DB::transaction(function () use ($import): void {
                Excel::import($import, $this->file);
            });
            app(DashboardSummarySyncService::class)->invalidateAll();
            $this->isImportModalOpen = false;
            $this->file = null;
            $msg = "{$import->imported} baris CML berhasil diimport, {$import->skipped} baris kosong atau duplikat dilewati.";
            $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
            auth()->user()->notify(new SystemNotification(['type' => 'success', 'title' => 'Sistem', 'message' => $msg]));
        } catch (\Exception $e) {
            session()->flash('error', 'Terjadi kesalahan saat mengimport data: '.$e->getMessage());
            $this->dispatch('notify', ['icon' => 'error', 'message' => 'Terjadi kesalahan saat mengimport data: '.$e->getMessage()]);
            auth()->user()->notify(new SystemNotification(['type' => 'error', 'title' => 'Sistem', 'message' => 'Terjadi kesalahan saat mengimport data: '.$e->getMessage()]));
        }
    }

    public function exportExcel()
    {
        return Excel::download(
            new CmlExport($this->search, $this->dateStart, $this->activeTab, $this->dateEnd, $this->filterStation),
            'CML Export '.date('Y-m-d').'.xlsx',
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    private function baseQuery()
    {
        $query = CmlLog::query()->with('dailyJobAssignment');
        CbmStation::applyOperationalStationScope($query, auth()->user(), 'station');
        if ($this->activeTab === 'afml') {
            $query->afml();
        } elseif ($this->activeTab === 'all') {
            $query->withoutAfml();
        } else {
            $kind = match ($this->activeTab) {
                'transit' => CmlKind::TRANSIT,
                'dbi' => CmlKind::DBI,
                'other' => CmlKind::OTHER,
                default => CmlKind::CML,
            };
            $query->withoutAfml()->where('kind', $kind);
        }
        $searchFields = ['aircraft_registration', 'status', 'doc_type', 'no_doc', 'station', 'operator', 'ac_status', 'description', 'task_type'];

        return $this->scopeAdvancedFilter($query, $searchFields);
    }

    public function render()
    {
        $query = $this->baseQuery();
        $countBase = CmlLog::query();
        CbmStation::applyOperationalStationScope($countBase, auth()->user(), 'station');

        $user = auth()->user();
        $canDelete = $user !== null
            && ! RbacTierService::isViewOnly($user)
            && ModulePermissionService::canManage($user, 'cml');

        return view('livewire.modules.cml-log.index', [
            'logs' => $query->scrollPaginate($this->perPage),
            'cmlCount' => (clone $countBase)->withoutAfml()->where('kind', CmlKind::CML)->count(),
            'transitCount' => (clone $countBase)->withoutAfml()->where('kind', CmlKind::TRANSIT)->count(),
            'dbiCount' => (clone $countBase)->withoutAfml()->where('kind', CmlKind::DBI)->count(),
            'afmlCount' => (clone $countBase)->afml()->count(),
            'otherCount' => (clone $countBase)->withoutAfml()->where('kind', CmlKind::OTHER)->count(),
            'allCount' => (clone $countBase)->withoutAfml()->count(),
            'canDelete' => $canDelete,
        ])->layout('components.layouts.app', ['title' => 'Cabin Maintenance Log (CML)']);
    }
}
