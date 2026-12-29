<?php

namespace App\Livewire\Modules\NsrdiLog;

use App\Exports\NsrdiExport;
use App\Exports\PaintingDailyReportExport;
use App\Exports\SpecialistProjectExport;
use App\Livewire\Traits\ManagesLogStatus;
use App\Livewire\Traits\QuickUnplannedEntry;
use App\Livewire\Traits\ShowsCarryOver;
use App\Livewire\Traits\WithLogTable;
use App\Models\CbmStation;
use App\Models\NsrdiLog;
use App\Notifications\SystemNotification;
use App\Services\Auth\RbacTierService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Dja\DjaPersister;
use App\Services\Ims\PartStockLookupService;
use App\Services\Nsrdi\NsrdiExcelImporter;
use App\Services\Painting\PaintingReportImporter;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Url;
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

    #[Url(as: 'category')]
    public string $category = 'CBM';

    public function mount(?string $category = null): void
    {
        if (request()->routeIs('modules.painting.nsrdi') || strtoupper((string) $category) === 'PAINTING' || strtoupper((string) request()->query('category')) === 'PAINTING') {
            $this->category = 'PAINTING';
            if (request()->query('tab') === 'ppo') {
                $this->activeTab = 'ppo';
            }
        } else {
            $this->category = 'CBM';
        }
    }

    public function setCategory(string $category): void
    {
        $normalized = strtoupper(trim($category)) === 'PAINTING' ? 'PAINTING' : 'CBM';
        $this->category = $normalized;

        if ($this->category !== 'PAINTING' && $this->activeTab === 'ppo') {
            $this->activeTab = 'planned';
        }

        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $allowed = ['planned', 'unplanned', 'nospare'];
        if ($this->category === 'PAINTING') {
            $allowed[] = 'ppo';
        }
        $this->activeTab = in_array($tab, $allowed, true) ? $tab : 'planned';
        $this->resetPage();
    }

    public function importNsrdi(NsrdiExcelImporter $importer, PaintingReportImporter $paintingImporter)
    {
        RbacTierService::authorizeWrite();

        $this->validate([
            'file' => 'required|file|extensions:xlsx,xls,xlsm,csv|max:51200',
        ]);

        try {
            if ($this->category === 'PAINTING') {
                $pStats = $paintingImporter->import(
                    $this->file->getRealPath(),
                    $this->file->getClientOriginalExtension()
                );
                $message = "Data Report Painting berhasil diimport ({$pStats['imported']} baru, {$pStats['updated']} diperbarui).";
            } else {
                $stats = $importer->import(
                    $this->file->getRealPath(),
                    false,
                    null
                );
                $message = "Data NSRDI berhasil diimport: {$stats['total']} total ({$stats['dja_count']} planned, {$stats['unplanned_count']} unplanned).";
            }
            app(DashboardSummarySyncService::class)->invalidateAll();
            $this->isImportModalOpen = false;
            $this->file = null;
            $this->dispatch('notify', ['icon' => 'success', 'message' => $message]);
            auth()->user()->notify(new SystemNotification(['type' => 'success', 'title' => 'Sistem', 'message' => $message]));
        } catch (\Throwable $e) {
            session()->flash('error', 'Terjadi kesalahan saat mengimport data: '.$e->getMessage());
        }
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
        if ($status === 'Closed') {
            $opDate = $this->operationalDate();
            $updates = ['close_date' => $opDate];
            if (empty($log->plan_date)) {
                $updates['plan_date'] = $opDate;
            }

            return $updates;
        }

        return ['close_date' => null];
    }

    public function exportExcel()
    {
        $search = property_exists($this, 'search') ? (string) $this->search : '';
        $dateFilter = property_exists($this, 'dateFilter') ? (string) $this->dateFilter : '';
        $activeTab = property_exists($this, 'activeTab') ? (string) $this->activeTab : '';

        if ($this->category === 'PAINTING') {
            $paintTab = match ($activeTab) {
                'planned' => 'dja-painting',
                'unplanned' => 'unplanned-painting',
                default => 'all-painting',
            };

            return Excel::download(
                new PaintingDailyReportExport($search, $dateFilter, $paintTab),
                'Report Aircraft Painting '.date('Y-m-d').'.xlsx',
                \Maatwebsite\Excel\Excel::XLSX,
                SpecialistProjectExport::XLSX_HEADERS
            );
        }

        return Excel::download(
            new NsrdiExport($search, $dateFilter, $activeTab, $this->category),
            'NSRDI Export '.date('Y-m-d').'.xlsx',
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    protected function nsrdiCarryOverCount(): int
    {
        $query = NsrdiLog::query();
        CbmStation::applyOperationalStationScope($query, auth()->user(), ['act_station', 'plan_station'], true);
        if ($this->category === 'PAINTING') {
            $query->where('category', 'PAINTING');
        } else {
            $query->where(function ($q) {
                $q->where('category', 'CBM')
                    ->orWhereNull('category')
                    ->orWhere('category', '!=', 'PAINTING');
            });
        }
        $query->where(fn ($q) => $this->addCarryOver($q, DjaPersister::activeDate(), 'DATE(COALESCE(plan_date, report_date))'));

        return $query->count();
    }

    public function render()
    {
        $query = NsrdiLog::query()
            ->where(fn ($q) => $q->whereNull('dja_id')->orWhereHas('dailyJobAssignment'));
        CbmStation::applyOperationalStationScope($query, auth()->user(), ['act_station', 'plan_station'], true);

        if ($this->category === 'PAINTING') {
            $query->where('category', 'PAINTING');
        } else {
            $query->where(function ($q) {
                $q->where('category', 'CBM')
                    ->orWhereNull('category')
                    ->orWhere('category', '!=', 'PAINTING');
            });
        }

        if ($this->dateFilter) {
            $targetDate = $this->dateFilter;
            $query->where(function ($q) use ($targetDate) {
                $q->whereDate('close_date', $targetDate)
                    ->orWhere(function ($q2) use ($targetDate) {
                        $q2->whereNull('close_date')->where(function ($q3) use ($targetDate) {
                            $q3->whereDate('plan_date', $targetDate)
                                ->orWhere(fn ($q4) => $q4->whereNull('plan_date')->whereDate('report_date', $targetDate))
                                ->orWhereHas('dailyJobAssignment', fn ($q4) => $q4->whereDate('date', $targetDate));
                        });
                    })
                    ->orWhereHas('dailyJobAssignment', fn ($q2) => $q2->whereDate('last_dja_date', $targetDate)->whereNotNull('reappeared_note'))
                    ->orWhere(function ($q2) use ($targetDate) {
                        $q2->whereNull('dja_id')
                            ->whereNull('close_date')
                            ->whereNull('plan_date')
                            ->whereDate('refresh_date', $targetDate);
                    });
            });
        } else {
            $activeDate = now()->hour >= 18 ? now()->format('Y-m-d') : now()->subDays(1)->format('Y-m-d');
            $query->where(function ($q) use ($activeDate) {
                $q->whereDate('close_date', $activeDate)
                    ->orWhere(function ($q2) use ($activeDate) {
                        $q2->whereNull('close_date')->where(function ($q3) use ($activeDate) {
                            $q3->whereDate('plan_date', $activeDate)
                                ->orWhere(fn ($q4) => $q4->whereNull('plan_date')->whereDate('report_date', $activeDate))
                                ->orWhereHas('dailyJobAssignment', fn ($q4) => $q4->whereDate('date', $activeDate));
                        });
                    })
                    ->orWhereHas('dailyJobAssignment', fn ($q2) => $q2->whereDate('last_dja_date', $activeDate)->whereNotNull('reappeared_note'))
                    ->orWhere(function ($q2) use ($activeDate) {
                        $q2->whereNull('dja_id')
                            ->whereNull('close_date')
                            ->whereNull('plan_date')
                            ->whereDate('refresh_date', $activeDate);
                    });

                // unfinished logs of earlier days stay visible until they are closed / completed
                $this->addCarryOver($q, $activeDate, 'DATE(COALESCE(plan_date, report_date))');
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

        $query->orderByRaw('COALESCE(close_date, plan_date, report_date) DESC')->orderByDesc('id');

        if ($this->activeTab === 'planned') {
            if ($this->category === 'PAINTING') {
                $query->where(fn ($q) => $q->whereNotNull('dja_id')->orWhere('task_type', 'SCHEDULE'));
            } else {
                $query->whereNotNull('dja_id');
            }
        } elseif ($this->activeTab === 'unplanned') {
            $query->whereNull('dja_id');
        } elseif ($this->activeTab === 'nospare') {
            $query->where(function ($q) {
                $q->where('hold_reason_category', 'NS')
                    ->orWhere('code_open', 'NS');
            });
        }

        $pageTitle = $this->category === 'PAINTING' ? 'NSRDI Aircraft Painting' : 'NSRDI Cabin Maintenance';
        $logs = $query->with('dailyJobAssignment')->scrollPaginate($this->perPage);
        $imsStockMap = app(PartStockLookupService::class)->lookupByPartNumbers($logs->pluck('part_number'));

        return view('livewire.modules.nsrdi-log.index', [
            'carryOver' => $this->dateFilter ? 0 : $this->nsrdiCarryOverCount(),
            'logs' => $logs,
            'imsStockMap' => $imsStockMap,
            'isPainting' => $this->category === 'PAINTING',
            'category' => $this->category,
        ])->layout('components.layouts.app', ['title' => $pageTitle]);
    }
}
