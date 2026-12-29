<?php

namespace App\Livewire\Modules\DmiLog;

use App\Exports\DmiExport;
use App\Exports\SpecialistProjectExport;
use App\Imports\DmiImport;
use App\Livewire\Traits\ManagesLogStatus;
use App\Livewire\Traits\QuickUnplannedEntry;
use App\Livewire\Traits\ShowsCarryOver;
use App\Livewire\Traits\WithLogTable;
use App\Models\CbmStation;
use App\Models\DmiLog;
use App\Notifications\SystemNotification;
use App\Services\Auth\RbacTierService;
use App\Services\Dashboard\DashboardSummarySyncService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    use ManagesLogStatus, QuickUnplannedEntry, ShowsCarryOver, WithFileUploads, WithLogTable, WithPagination;

    public $activeTab = 'planned';

    public $isImportModalOpen = false;

    public $file;

    public $search = '';

    public $dateFilter = '';

    public function importDmi()
    {
        RbacTierService::authorizeWrite();

        $this->validate([
            'file' => 'required|file|extensions:xlsx,xls,xlsm,csv|max:51200',
        ]);

        try {
            $import = new DmiImport;
            DB::transaction(function () use ($import): void {
                Excel::import($import, $this->file);
            });
            app(DashboardSummarySyncService::class)->invalidateAll();
            $this->isImportModalOpen = false;
            $this->file = null;
            $msg = "{$import->imported} baris DMI berhasil diimport, {$import->skipped} baris kosong atau duplikat dilewati.";
            $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
            auth()->user()->notify(new SystemNotification(['type' => 'success', 'title' => 'Sistem', 'message' => $msg]));
        } catch (\Exception $e) {
            session()->flash('error', 'Terjadi kesalahan saat mengimport data: '.$e->getMessage());
            $this->dispatch('notify', ['icon' => 'error', 'message' => 'Terjadi kesalahan saat mengimport data: '.$e->getMessage()]);
            auth()->user()->notify(new SystemNotification(['type' => 'error', 'title' => 'Sistem', 'message' => 'Terjadi kesalahan saat mengimport data: '.$e->getMessage()]));
        }
    }

    protected function statusLogModel(): string
    {
        return DmiLog::class;
    }

    protected function statusSheetTab(): string
    {
        return 'DJA DMI';
    }

    protected function statusSideEffects(Model $log, string $status): array
    {
        if ($status === 'Closed') {
            $opDate = $this->operationalDate();
            $updates = ['close_date' => $opDate];
            if (empty($log->date)) {
                $updates['date'] = $opDate;
            }

            return $updates;
        }

        return ['close_date' => null];
    }

    public function exportExcel()
    {
        $search = property_exists($this, 'search') ? $this->search : '';
        $dateFilter = property_exists($this, 'dateFilter') ? $this->dateFilter : '';
        $activeTab = property_exists($this, 'activeTab') ? $this->activeTab : '';

        return Excel::download(
            new DmiExport($search, $dateFilter, $activeTab),
            'DMI Export '.date('Y-m-d').'.xlsx',
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    public function render()
    {
        $query = DmiLog::query()
            ->where(fn ($q) => $q->whereNull('dja_id')->orWhereHas('dailyJobAssignment'));
        CbmStation::applyOperationalStationScope($query, auth()->user(), ['act_station', 'plan_station'], true);
        // A chosen date replaces the default "active date" (otherwise other dates could never be viewed)
        $activeDate = $this->dateFilter
            ?: (now()->hour >= 18 ? now()->format('Y-m-d') : now()->subDays(1)->format('Y-m-d'));

        $query->where(function ($q) use ($activeDate) {
            $q->whereDate('close_date', $activeDate)
                ->orWhere(function ($q2) use ($activeDate) {
                    $q2->whereNull('close_date')->where(function ($q3) use ($activeDate) {
                        $q3->whereDate('date', $activeDate)
                            ->orWhereHas('dailyJobAssignment', fn ($q4) => $q4->whereDate('date', $activeDate));
                    });
                })
                ->orWhereHas('dailyJobAssignment', fn ($q2) => $q2->whereDate('last_dja_date', $activeDate)->whereNotNull('reappeared_note'))
                ->orWhere(function ($q2) use ($activeDate) {
                    $q2->whereNull('dja_id')
                        ->whereNull('close_date')
                        ->whereNull('date')
                        ->whereDate('refresh_date', $activeDate);
                });

            // unfinished logs of earlier days stay visible until they are closed / completed
            if (! $this->dateFilter) {
                $this->addCarryOver($q, $activeDate, 'DATE(COALESCE(close_date, date))');
            }
        });

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                    ->orWhere('status', 'like', '%'.$this->search.'%')
                    ->orWhere('dmi_number', 'like', '%'.$this->search.'%')
                    ->orWhere('hold_reason_category', 'like', '%'.$this->search.'%')
                    ->orWhere('plan_station', 'like', '%'.$this->search.'%')
                    ->orWhere('act_station', 'like', '%'.$this->search.'%')
                    ->orWhere('dmi_category', 'like', '%'.$this->search.'%')
                    ->orWhere('category', 'like', '%'.$this->search.'%')
                    ->orWhere('description', 'like', '%'.$this->search.'%')
                    ->orWhere('pn_required', 'like', '%'.$this->search.'%');
            });
        }

        $query->orderByRaw('COALESCE(close_date, date, plan_date) DESC')->orderByDesc('id');

        if ($this->activeTab === 'planned') {
            $query->whereNotNull('dja_id');
        } else {
            $query->whereNull('dja_id');
        }

        return view('livewire.modules.dmi-log.index', [
            'carryOver' => $this->dateFilter ? 0 : $this->carryOverCount(DmiLog::class, 'DATE(COALESCE(close_date, date))'),
            'logs' => $query->with('dailyJobAssignment')->scrollPaginate($this->perPage),
        ])->layout('components.layouts.app', ['title' => 'DMI Logs']);
    }
}
