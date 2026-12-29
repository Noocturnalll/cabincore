<?php

namespace App\Livewire\Modules\NsrdiNoSpare;

use App\Exports\NsrdiExport;
use App\Exports\SpecialistProjectExport;
use App\Imports\NsrdiImport;
use App\Livewire\Traits\ManagesLogStatus;
use App\Models\CbmStation;
use App\Models\NsrdiLog;
use App\Notifications\SystemNotification;
use App\Services\Dashboard\DashboardSummarySyncService;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    use ManagesLogStatus, WithFileUploads, WithPagination;

    public $activeTab = 'nospare';

    public $isImportModalOpen = false;

    public $file;

    public $search = '';

    public $dateFilter = '';

    public function importNsrdi()
    {
        $this->validate([
            'file' => 'required|file|extensions:xlsx,xls,xlsm,csv|max:51200',
        ]);

        try {
            Excel::import(new NsrdiImport, $this->file);
            app(DashboardSummarySyncService::class)->invalidateAll();
            $this->isImportModalOpen = false;
            $this->file = null;
            $this->dispatch('notify', ['icon' => 'success', 'message' => 'Data NSRDI berhasil diimport.']);
            auth()->user()->notify(new SystemNotification(['type' => 'success', 'title' => 'Sistem', 'message' => 'Data NSRDI berhasil diimport.']));
        } catch (\Exception $e) {
            session()->flash('error', 'Terjadi kesalahan saat mengimport data: '.$e->getMessage());
        }
    }

    public function setTab($tab)
    {
        $this->activeTab = 'nospare';
    }

    protected function statusLogModel(): string
    {
        return NsrdiLog::class;
    }

    protected function statusSheetTab(): string
    {
        return 'DJA NSRD';
    }

    protected function statusSideEffects(Model $log, string $status): array
    {
        // Capacity Management counts NSRDI by close date, so closing must stamp it (and re-opening clears it)
        return ['close_date' => $status === 'Closed' ? $this->operationalDate() : null];
    }

    public function exportExcel()
    {
        $search = property_exists($this, 'search') ? $this->search : '';
        $dateFilter = property_exists($this, 'dateFilter') ? $this->dateFilter : '';
        $activeTab = property_exists($this, 'activeTab') ? $this->activeTab : '';

        return Excel::download(
            new NsrdiExport($search, $dateFilter, $activeTab),
            'NSRDI Export '.date('Y-m-d').'.xlsx',
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    public function render()
    {
        $query = NsrdiLog::query()
            ->where(fn ($q) => $q->whereNull('dja_id')->orWhereHas('dailyJobAssignment'));
        CbmStation::applyOperationalStationScope($query, auth()->user(), ['act_station', 'plan_station'], true);
        if ($this->dateFilter) {
            $query->where(function ($q) {
                $q->whereHas('dailyJobAssignment', function ($q2) {
                    $q2->whereDate('date', $this->dateFilter);
                })->orWhere(function ($q2) {
                    $q2->whereDate('plan_date', $this->dateFilter)
                        ->orWhereDate('report_date', $this->dateFilter);
                });
            });
        }

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                    ->orWhere('status', 'like', '%'.$this->search.'%')
                    ->orWhere('nsrdi_number', 'like', '%'.$this->search.'%')
                    ->orWhere('hold_reason_category', 'like', '%'.$this->search.'%')
                    ->orWhere('plan_station', 'like', '%'.$this->search.'%')
                    ->orWhere('act_station', 'like', '%'.$this->search.'%')
                    ->orWhere('category', 'like', '%'.$this->search.'%')
                    ->orWhere('aoc', 'like', '%'.$this->search.'%')
                    ->orWhere('type', 'like', '%'.$this->search.'%')
                    ->orWhere('description', 'like', '%'.$this->search.'%')
                    ->orWhere('part_description', 'like', '%'.$this->search.'%');
            });
        }

        $query->orderBy('report_date', 'desc');

        if ($this->activeTab === 'planned') {
            $query->whereNotNull('dja_id');
        } elseif ($this->activeTab === 'unplanned') {
            $query->whereNull('dja_id');
        } elseif ($this->activeTab === 'nospare') {
            $query->where(function ($q) {
                $q->where('hold_reason_category', 'NS')
                    ->orWhere('code_open', 'NS');
            })->whereRaw("LOWER(COALESCE(status, '')) != 'closed'");
        }

        return view('livewire.modules.nsrdi-no-spare.index', [
            'logs' => $query->with('dailyJobAssignment')->scrollPaginate(25),
        ])->layout('components.layouts.app', ['title' => 'NSRDI No Spare']);
    }
}
