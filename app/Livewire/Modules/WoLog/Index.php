<?php

namespace App\Livewire\Modules\WoLog;

use App\Exports\SpecialistProjectExport;
use App\Exports\WoExport;
use App\Imports\WoImport;
use App\Livewire\Traits\ManagesLogStatus;
use App\Livewire\Traits\QuickUnplannedEntry;
use App\Livewire\Traits\ShowsCarryOver;
use App\Livewire\Traits\WithLogTable;
use App\Models\CbmStation;
use App\Models\JobCategory;
use App\Models\WoLog;
use App\Notifications\SystemNotification;
use App\Services\Auth\RbacTierService;
use App\Services\Dashboard\DashboardSummarySyncService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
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

    #[Url(as: 'wo_cat')]
    public string $woCategoryFilter = '';

    public bool $isCategoryModalOpen = false;

    #[Locked]
    public ?int $editingCategoryLogId = null;

    public string $editingWoCategory = '';

    public string $customWoCategory = '';

    public function setWoCategoryFilter(string $category): void
    {
        $this->woCategoryFilter = trim($category);
        $this->resetPage();
    }

    public function updatedWoCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function openCategoryModal(int $logId): void
    {
        $log = WoLog::findOrFail($logId);
        $this->authorizeLogMutation($log);
        $this->editingCategoryLogId = $log->id;
        $this->editingWoCategory = (string) ($log->wo_category ?? '');
        $this->customWoCategory = '';
        $this->isCategoryModalOpen = true;
    }

    public function closeCategoryModal(): void
    {
        $this->isCategoryModalOpen = false;
        $this->editingCategoryLogId = null;
        $this->editingWoCategory = '';
        $this->customWoCategory = '';
    }

    public function saveWoCategory(): void
    {
        RbacTierService::authorizeWrite();

        if (! $this->editingCategoryLogId) {
            return;
        }

        $value = trim($this->customWoCategory !== '' ? $this->customWoCategory : $this->editingWoCategory);

        $log = WoLog::findOrFail($this->editingCategoryLogId);
        $this->authorizeLogMutation($log);
        $log->update([
            'wo_category' => $value !== '' ? strtoupper($value) : null,
        ]);

        $this->closeCategoryModal();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'WO Category berhasil diperbarui.']);
    }

    public function updateWoCategory(int $logId, string $category): void
    {
        RbacTierService::authorizeWrite();

        $value = trim($category);
        $log = WoLog::findOrFail($logId);
        $this->authorizeLogMutation($log);
        $log->update([
            'wo_category' => $value !== '' ? strtoupper($value) : null,
        ]);
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'WO Category berhasil disimpan.']);
    }

    public function importWo()
    {
        RbacTierService::authorizeWrite();

        $this->validate([
            'file' => 'required|file|extensions:xlsx,xls,xlsm,csv|max:51200',
        ]);

        try {
            $import = new WoImport;
            DB::transaction(function () use ($import): void {
                Excel::import($import, $this->file);
            });
            app(DashboardSummarySyncService::class)->invalidateAll();
            $this->isImportModalOpen = false;
            $this->file = null;
            $msg = "{$import->imported} baris WO berhasil diimport, {$import->skipped} baris kosong atau duplikat dilewati.";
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
        return WoLog::class;
    }

    protected function statusSheetTab(): string
    {
        return 'DJA';
    }

    protected function statusSideEffects(Model $log, string $status): array
    {
        if ($status === 'Closed') {
            $opDate = $this->operationalDate();

            return [
                'close_date' => $opDate,
                'date' => $opDate,
            ];
        }

        return ['close_date' => null];
    }

    public function exportExcel()
    {
        $search = property_exists($this, 'search') ? $this->search : '';
        $dateFilter = property_exists($this, 'dateFilter') ? $this->dateFilter : '';
        $activeTab = property_exists($this, 'activeTab') ? $this->activeTab : '';

        return Excel::download(
            new WoExport($search, $dateFilter, $activeTab, $this->woCategoryFilter),
            'WO Export '.date('Y-m-d').'.xlsx',
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    /**
     * @return array<int, array{code: string, label: string}>
     */
    private function availableWoCategories(): array
    {
        $options = [];

        foreach (JobCategory::where('aktif', true)->orderBy('kode')->get(['kode', 'nama']) as $cat) {
            $code = strtoupper(trim((string) $cat->kode));
            if ($code !== '') {
                $options[$code] = [
                    'code' => $code,
                    'label' => $cat->nama ? "{$code} — {$cat->nama}" : $code,
                ];
            }
        }

        $existing = WoLog::query()
            ->whereNotNull('wo_category')
            ->where('wo_category', '!=', '')
            ->distinct()
            ->orderBy('wo_category')
            ->pluck('wo_category');

        foreach ($existing as $raw) {
            $code = strtoupper(trim((string) $raw));
            if ($code !== '' && ! isset($options[$code])) {
                $options[$code] = ['code' => $code, 'label' => $code];
            }
        }

        ksort($options);

        return array_values($options);
    }

    public function render()
    {
        $query = WoLog::query()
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

        if ($this->woCategoryFilter !== '') {
            if ($this->woCategoryFilter === '__UNASSIGNED__') {
                $query->where(function ($q) {
                    $q->whereNull('wo_category')->orWhere('wo_category', '');
                });
            } else {
                $query->whereRaw('UPPER(TRIM(wo_category)) = ?', [strtoupper(trim($this->woCategoryFilter))]);
            }
        }

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                    ->orWhere('status', 'like', '%'.$this->search.'%')
                    ->orWhere('wo_number', 'like', '%'.$this->search.'%')
                    ->orWhere('hold_reason_category', 'like', '%'.$this->search.'%')
                    ->orWhere('plan_station', 'like', '%'.$this->search.'%')
                    ->orWhere('act_station', 'like', '%'.$this->search.'%')
                    ->orWhere('operator', 'like', '%'.$this->search.'%')
                    ->orWhere('wo_category', 'like', '%'.$this->search.'%')
                    ->orWhere('work_group', 'like', '%'.$this->search.'%')
                    ->orWhere('description', 'like', '%'.$this->search.'%');
            });
        }

        $query->orderByRaw('COALESCE(close_date, date, plan_date) DESC')->orderByDesc('id');

        if ($this->activeTab === 'planned') {
            $query->whereNotNull('dja_id');
        } else {
            $query->whereNull('dja_id');
        }

        return view('livewire.modules.wo-log.index', [
            'carryOver' => $this->dateFilter ? 0 : $this->carryOverCount(WoLog::class, 'DATE(COALESCE(close_date, date))'),
            'logs' => $query->with('dailyJobAssignment')->scrollPaginate($this->perPage),
            'woCategories' => $this->availableWoCategories(),
        ])->layout('components.layouts.app', ['title' => 'WO Logs']);
    }
}
