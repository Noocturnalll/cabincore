<?php

namespace App\Livewire\Modules\IctFinding;

use App\Exports\IctFindingExport;
use App\Imports\IctFindingImport;
use App\Livewire\Traits\WithLogTable;
use App\Models\IctFinding;
use App\Notifications\SystemNotification;
use App\Services\Auth\ModulePermissionService;
use App\Services\Ict\IctFindingMatcher;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    use WithFileUploads, WithLogTable, WithPagination;

    /** Halaman PI dan QAA memakai tabel yang sama; kategori memisahkan datanya. */
    protected string $category = 'PI';

    protected string $pageLabel = 'ICT Findings (PI)';

    protected string $pageTitle = 'Findings ICT PI';

    public $search = '';

    public $dateFilter = '';

    /** '' = semua, 'Open', 'Closed' */
    public $statusFilter = '';

    // dipakai oleh WithLogTable::setTab()
    public $activeTab = '';

    // For import
    public $file;

    public $isImportModalOpen = false;

    // For editing
    #[Locked]
    public $editingId = null;

    public $editRemarks = '';

    public $editStatus = 'Open';

    public $showEditModal = false;

    public function mount(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'ict_findings');
    }

    public function hydrate(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'ict_findings');
    }

    public function import()
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'ict_findings');
        $this->validate([
            'file' => 'required|file|extensions:xlsx,xls,xlsm,csv|max:51200',
        ]);

        try {
            $import = new IctFindingImport($this->category);
            Excel::import($import, $this->file);

            if ($import->imported === 0) {
                $message = 'Tidak ada baris yang terbaca. Pastikan ada kolom FINDING_NO dan DATE_FINDING (atau no_finding dan date).';
                $this->dispatch('notify', ['icon' => 'error', 'message' => $message]);

                return;
            }

            $stats = app(IctFindingMatcher::class)->run(IctFinding::whereIn('id', $import->ids)->get());

            $message = "{$import->imported} temuan diimport, {$stats['matched']} cocok dengan dokumen CML / NSRDI";
            $message .= $import->skipped > 0 ? ", {$import->skipped} baris dilewati (tanpa nomor atau tanggal temuan)." : '.';

            $this->dispatch('notify', ['icon' => 'success', 'message' => $message]);
            auth()->user()->notify(new SystemNotification(['type' => 'success', 'title' => 'Sistem', 'message' => $message]));
            $this->reset('file');
            $this->isImportModalOpen = false;
        } catch (\Exception $e) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => 'Gagal mengimport data: '.$e->getMessage()]);
            auth()->user()->notify(new SystemNotification(['type' => 'error', 'title' => 'Sistem', 'message' => 'Gagal mengimport data: '.$e->getMessage()]));
        }
    }

    public function matchDocuments(IctFindingMatcher $matcher): void
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'ict_findings');
        $stats = $matcher->run();

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Pencocokan selesai: {$stats['matched']} temuan baru cocok, {$stats['refreshed']} diperbarui, {$stats['hinted']} mirip tapi belum cukup.",
        ]);
    }

    public function export()
    {
        return Excel::download(
            new IctFindingExport($this->search, $this->dateFilter, $this->statusFilter, $this->category),
            'ICT Findings '.strtoupper($this->category).'.xlsx'
        );
    }

    public function editFinding($id)
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'ict_findings');
        $finding = IctFinding::where('category', $this->category)->find($id);
        if ($finding) {
            $this->editingId = $id;
            $this->editRemarks = $finding->remarks;
            $this->editStatus = $finding->status;
            $this->showEditModal = true;
        }
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function saveFinding()
    {
        ModulePermissionService::authorizeManage(auth()->user(), 'ict_findings');
        $this->validate([
            'editStatus' => 'required|in:Open,Closed',
            'editRemarks' => 'nullable|string|max:2000',
        ]);

        $finding = IctFinding::where('category', $this->category)->find($this->editingId);
        if ($finding) {
            $finding->update([
                'remarks' => $this->editRemarks,
                'status' => $this->editStatus,
            ]);
            $this->showEditModal = false;
            $this->dispatch('notify', ['icon' => 'success', 'message' => 'Finding berhasil diupdate!']);
            auth()->user()->notify(new SystemNotification(['type' => 'success', 'title' => 'Sistem', 'message' => 'Finding berhasil diupdate!']));
        }
    }

    public function closeEditModal()
    {
        $this->showEditModal = false;
    }

    public function render()
    {
        $query = IctFinding::query()->where('category', $this->category);

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('no_finding', 'like', '%'.$this->search.'%')
                    ->orWhere('aircraft_registration', 'like', '%'.$this->search.'%')
                    ->orWhere('defect_description', 'like', '%'.$this->search.'%')
                    ->orWhere('operator', 'like', '%'.$this->search.'%')
                    ->orWhere('remarks', 'like', '%'.$this->search.'%')
                    ->orWhere('status', 'like', '%'.$this->search.'%')
                    ->orWhere('no_doc', 'like', '%'.$this->search.'%')
                    ->orWhere('station', 'like', '%'.$this->search.'%')
                    ->orWhere('area_dept', 'like', '%'.$this->search.'%');
            });
        }

        if ($this->dateFilter) {
            $query->whereDate('date', $this->dateFilter);
        }

        if (in_array($this->statusFilter, ['Open', 'Closed'], true)) {
            $query->where('status', $this->statusFilter);
        }

        // Open lebih dulu (perlu tindak lanjut), lalu terbaru
        $findings = $query
            ->orderByRaw("CASE WHEN status = 'Open' THEN 0 ELSE 1 END")
            ->orderBy('date', 'desc')
            ->orderByDesc('id')
            ->scrollPaginate($this->perPage);

        return view('livewire.modules.ict-finding.index', [
            'findings' => $findings,
            'pageLabel' => $this->pageLabel,
        ])->layout('components.layouts.app', ['title' => $this->pageTitle]);
    }
}
