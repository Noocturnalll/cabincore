<?php

namespace App\Livewire\Modules\Inspection;

use App\Exports\IctFindingExport;
use App\Helpers\RoleHelper;
use App\Models\CbmStation;
use App\Models\IctFinding;
use App\Notifications\SystemNotification;
use App\Services\Acsc\AcscInspectionService;
use App\Services\Auth\RbacTierService;
use App\Services\Ict\IctFindingFileImporter;
use App\Services\Ict\IctFindingMatcher;
use App\Services\Ict\QaaOverlapService;
use App\Support\DocNoNormalizer;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;

class IctFindings extends Component
{
    use WithFileUploads;
    use WithPagination;

    // Tabs: 'ALL', 'PI', 'QAA', 'SELF_AUDIT'
    public string $activeCategory = 'ALL';

    // Filters
    public string $search = '';

    public string $dateFilter = '';

    public string $operatorFilter = '';

    public string $stationFilter = '';

    /** '' = All, 'Open', 'Closed' */
    public string $statusFilter = '';

    /** '' = All, 'Open', 'Closed' (Physical on aircraft) */
    public string $physicalStatusFilter = '';

    /** QAA: '' = All, 'found' = juga ditemukan tim, 'not_found' = belum */
    public string $ownFindingFilter = '';

    // Create Modal state
    public bool $showCreateModal = false;

    public string $f_category = 'PI';

    public string $f_no_finding = '';

    public string $f_date = '';

    public string $f_operator = 'JT';

    public string $f_ac_reg = '';

    public string $f_station = 'CGK';

    public string $f_area_dept = 'CABIN';

    public string $f_inspector_name = '';

    public string $f_defect_description = '';

    public string $f_remarks = '';

    public string $f_status = 'Open';

    public $photoFile;

    // Photo Preview
    public ?string $previewPhotoUrl = null;

    public ?string $previewPhotoTitle = null;

    // Edit Modal state
    public bool $showEditModal = false;

    #[Locked]
    public ?int $editingId = null;

    public string $editRemarks = '';

    public string $editStatus = 'Open';

    // Import Modal state
    public bool $isImportModalOpen = false;

    public $importFile;

    public string $importCategory = 'PI';

    protected $paginationTheme = 'tailwind';

    protected $queryString = [
        'activeCategory' => ['as' => 'cat', 'except' => 'ALL'],
        'search' => ['except' => ''],
        'statusFilter' => ['as' => 'status', 'except' => ''],
    ];

    public function mount(): void
    {
        $this->f_date = now()->toDateString();
        $this->f_inspector_name = auth()->user()?->name ?? 'Inspector';

        if (request()->has('cat')) {
            $cat = strtoupper((string) request('cat'));
            if (in_array($cat, ['ALL', 'PI', 'QAA', 'SELF_AUDIT'], true)) {
                $this->activeCategory = $cat;
            }
        }
    }

    public function setCategory(string $category): void
    {
        $this->activeCategory = in_array($category, ['ALL', 'PI', 'QAA', 'SELF_AUDIT'], true) ? $category : 'ALL';
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDateFilter(): void
    {
        $this->resetPage();
    }

    public function updatedOperatorFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStationFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedOwnFindingFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPhysicalStatusFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'dateFilter', 'operatorFilter', 'stationFilter', 'statusFilter', 'physicalStatusFilter', 'ownFindingFilter']);
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->f_category = in_array($this->activeCategory, ['PI', 'QAA'], true) ? $this->activeCategory : 'PI';
        $this->f_date = now()->toDateString();
        $this->f_no_finding = 'ICT-'.($this->f_category === 'PI' ? 'PI' : 'QAA').'-'.now()->format('Ym').'-'.str_pad((string) (IctFinding::count() + 1), 4, '0', STR_PAD_LEFT);
        $this->f_operator = 'JT';
        $this->f_ac_reg = '';
        $this->f_station = 'CGK';
        $this->f_area_dept = 'CABIN';
        $this->f_defect_description = '';
        $this->f_remarks = '';
        $this->f_status = 'Open';
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
    }

    private function authorizeIctWrite(?string $station = null, bool $requireAdmin = false): void
    {
        $user = auth()->user();
        RbacTierService::authorizeWrite($user);

        if (Role::count() > 0) {
            abort_unless($user !== null && $user->canAny(['menu.ict', 'menu.production']), 403);

            if ($requireAdmin) {
                abort_unless(
                    $user->can('menu.ict') || $user->hasAnyRole([
                        RoleHelper::SUPER_ADMIN,
                        RoleHelper::MANAGER,
                        RoleHelper::DEPUTY,
                        RoleHelper::PEMBINA,
                        RoleHelper::ADMIN_CGK,
                        RoleHelper::ADMIN_ICT,
                        RoleHelper::PIC_CBM,
                        RoleHelper::PIC_CBM_PRODUCTION,
                        ...RoleHelper::COD_DESK,
                    ]),
                    403,
                    'Hanya Admin / Tim ICT yang berwenang menghapus atau mengimpor data temuan ICT.'
                );
            }
        }

        if ($user && $station !== null) {
            $allowedStations = CbmStation::writableStationsForUser($user);
            if ($allowedStations !== null) {
                $sta = strtoupper(trim($station));
                abort_unless($sta !== '' && in_array($sta, $allowedStations, true), 403, 'Anda tidak memiliki akses ke station temuan ini.');
            }
        }
    }

    public function saveNewFinding(IctFindingMatcher $matcher, AcscInspectionService $acscService): void
    {
        $this->authorizeIctWrite($this->f_station);
        $this->f_ac_reg = strtoupper(trim($this->f_ac_reg));
        $this->f_no_finding = DocNoNormalizer::normalizeOrEmpty($this->f_no_finding);

        $this->validate([
            'f_category' => 'required|in:PI,QAA',
            'f_no_finding' => 'required|string|max:100',
            'f_date' => 'required|date',
            'f_operator' => 'required|string|max:20',
            'f_ac_reg' => 'required|string|min:3|max:20',
            'f_station' => 'required|string|max:20',
            'f_area_dept' => 'nullable|string|max:100',
            'f_defect_description' => 'required|string|min:5|max:2000',
            'f_remarks' => 'nullable|string|max:2000',
            'f_status' => 'required|in:Open,Closed',
            'photoFile' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:10240',
        ]);

        $photoPath = null;
        if ($this->photoFile) {
            $photoPath = app(\App\Services\Cloud\ModuleMediaDriveService::class)->store($this->photoFile, 'ict-finding-photos', 'ict-finding-photos', true);
        }

        $finding = IctFinding::create([
            'category' => $this->f_category,
            'no_finding' => $this->f_no_finding,
            'date' => $this->f_date,
            'operator' => $this->f_operator,
            'aircraft_registration' => $this->f_ac_reg,
            'station' => $this->f_station,
            'area_dept' => $this->f_area_dept ?: 'CABIN',
            'inspector_name' => $this->f_inspector_name,
            'defect_description' => $this->f_defect_description,
            'photo_path' => $photoPath,
            'remarks' => $this->f_remarks,
            'status' => $this->f_status,
        ]);

        // Attempt 85% match to CML or NSRDI right away
        $matcher->run(collect([$finding]));

        // Recalculate score rate in AC Surveillance for this registration
        $acscService->recalculateAircraftFromIct($this->f_ac_reg);

        $this->photoFile = null;
        $this->showCreateModal = false;
        session()->flash('message', "ICT Finding #{$finding->no_finding} successfully recorded for {$this->f_ac_reg}.");
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Finding {$finding->no_finding} created!"]);
    }

    public function deleteFinding(int $id, AcscInspectionService $acscService): void
    {
        $finding = IctFinding::find($id);
        if (! $finding) {
            return;
        }
        $this->authorizeIctWrite($finding->station, requireAdmin: true);

        $noFinding = $finding->no_finding;
        $acReg = $finding->aircraft_registration;

        if ($finding->selfAuditDefect) {
            $finding->selfAuditDefect->delete();
        }

        $finding->delete();
        app(QaaOverlapService::class)->run();

        if (! empty($acReg)) {
            $acscService->recalculateAircraftFromIct($acReg);
        }

        session()->flash('message', "ICT Finding #{$noFinding} has been deleted.");
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Finding {$noFinding} deleted."]);
    }

    public function deployToJob(int $id): void
    {
        $finding = IctFinding::find($id);
        if (! $finding) {
            return;
        }
        $this->authorizeIctWrite($finding->station);

        $station = strtoupper(trim((string) $finding->station));
        if ($station === '') {
            $this->dispatch('notify', [
                'icon' => 'error',
                'message' => 'Station temuan ICT masih kosong, isi station terlebih dahulu sebelum deploy ke Modul Job.',
            ]);

            return;
        }

        $finding->update([
            'deployed_to_job_at' => now(),
            'deployed_to_job_by' => auth()->id(),
        ]);

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Finding {$finding->no_finding} berhasil di-deploy ke Modul Job (STA: {$station}).",
        ]);
    }

    public function undeployFromJob(int $id): void
    {
        $finding = IctFinding::find($id);
        if (! $finding) {
            return;
        }
        $this->authorizeIctWrite($finding->station);

        $finding->update([
            'deployed_to_job_at' => null,
            'deployed_to_job_by' => null,
        ]);

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Finding {$finding->no_finding} ditarik dari Modul Job.",
        ]);
    }

    public function openPhotoPreview(string $url, string $title): void
    {
        $this->previewPhotoUrl = $url;
        $this->previewPhotoTitle = $title;
    }

    public function closePhotoPreview(): void
    {
        $this->previewPhotoUrl = null;
        $this->previewPhotoTitle = null;
    }

    public function editFinding(int $id): void
    {
        $finding = IctFinding::find($id);
        if ($finding) {
            $this->authorizeIctWrite($finding->station);
            $this->editingId = $finding->id;
            $this->editRemarks = $finding->remarks ?? '';
            $this->editStatus = $finding->status ?? 'Open';
            $this->showEditModal = true;
        }
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->editingId = null;
    }

    public function saveFinding(AcscInspectionService $acscService): void
    {
        $this->validate([
            'editStatus' => 'required|in:Open,Closed',
            'editRemarks' => 'nullable|string|max:2000',
        ]);

        $finding = IctFinding::find($this->editingId);
        if ($finding) {
            $this->authorizeIctWrite($finding->station);
            $finding->update([
                'remarks' => $this->editRemarks,
                'status' => $this->editStatus,
                'closed_date' => $this->editStatus === 'Closed' ? ($finding->closed_date ?? now()) : null,
            ]);

            if ($finding->aircraft_registration) {
                $acscService->recalculateAircraftFromIct($finding->aircraft_registration);
            }

            $this->showEditModal = false;
            $this->dispatch('notify', ['icon' => 'success', 'message' => 'Finding updated successfully.']);
            auth()->user()?->notify(new SystemNotification(['type' => 'success', 'title' => 'Sistem', 'message' => 'Finding updated successfully.']));
        }
    }

    public function matchDocuments(IctFindingMatcher $matcher): void
    {
        $stats = $matcher->run();
        app(QaaOverlapService::class)->run();

        $message = "Matching completed: {$stats['matched']} findings matched, {$stats['refreshed']} documents refreshed.";
        $this->dispatch('notify', ['icon' => 'success', 'message' => $message]);
        session()->flash('message', $message);
    }

    public function export()
    {
        $categoryParam = $this->activeCategory === 'ALL' ? null : $this->activeCategory;

        return Excel::download(
            new IctFindingExport($this->search, $this->dateFilter, $this->statusFilter, $categoryParam),
            'ICT Findings '.strtoupper($this->activeCategory).' '.now()->format('Ymd His').'.xlsx'
        );
    }

    public function import(): void
    {
        $this->authorizeIctWrite(null, requireAdmin: true);
        $this->validate([
            'importFile' => 'required|file|extensions:xlsx,xls,xlsm,csv|max:51200',
            'importCategory' => 'required|in:PI,QAA',
        ]);

        try {
            $stats = app(IctFindingFileImporter::class)->import($this->importFile->getRealPath(), $this->importCategory);

            $message = "{$stats['imported']} findings imported ({$this->importCategory}) from sheet ".implode(', ', $stats['sheets']).", {$stats['matched']} matched with Daily Report documents.";
            if ($stats['from_file'] > 0) {
                $message .= " {$stats['from_file']} closed from the document number in CORRECTIVE_ACTION.";
            }
            if ($stats['skipped'] > 0) {
                $message .= " {$stats['skipped']} rows skipped (missing record number).";
            }

            $this->dispatch('notify', ['icon' => 'success', 'message' => $message]);
            auth()->user()?->notify(new SystemNotification(['type' => 'success', 'title' => 'Sistem', 'message' => $message]));
            $this->reset('importFile');
            $this->isImportModalOpen = false;
        } catch (\Exception $e) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => 'Import failed: '.$e->getMessage()]);
            auth()->user()?->notify(new SystemNotification(['type' => 'error', 'title' => 'Sistem', 'message' => 'Import failed: '.$e->getMessage()]));
        }
    }

    public function render()
    {
        $baseIctQuery = fn () => IctFinding::query()
            ->where(function ($q) {
                $q->whereNull('doc_source')->orWhere('doc_source', '!=', 'Room Self Audit');
            })
            ->where(function ($q) {
                $q->whereNull('part_category')->orWhere('part_category', '!=', 'ROOM FACILITY');
            });

        $query = $baseIctQuery();

        if ($this->activeCategory !== 'ALL') {
            $query->where('category', $this->activeCategory);
        }

        if ($this->search) {
            $s = trim($this->search);
            $query->where(function ($q) use ($s) {
                $q->where('no_finding', 'like', "%{$s}%")
                    ->orWhere('no_rec', 'like', "%{$s}%")
                    ->orWhere('nomor', 'like', "%{$s}%")
                    ->orWhere('periode', 'like', "%{$s}%")
                    ->orWhere('aircraft_registration', 'like', "%{$s}%")
                    ->orWhere('defect_description', 'like', "%{$s}%")
                    ->orWhere('operator', 'like', "%{$s}%")
                    ->orWhere('station', 'like', "%{$s}%")
                    ->orWhere('area_dept', 'like', "%{$s}%")
                    ->orWhere('no_doc', 'like', "%{$s}%")
                    ->orWhere('defer', 'like', "%{$s}%")
                    ->orWhere('remarks', 'like', "%{$s}%");
            });
        }

        if ($this->dateFilter) {
            $query->whereDate('date', $this->dateFilter);
        }

        if ($this->operatorFilter) {
            $query->where('operator', $this->operatorFilter);
        }

        if ($this->stationFilter) {
            $query->where('station', $this->stationFilter);
        }

        if (in_array($this->statusFilter, ['Open', 'Closed'], true)) {
            $query->where('status', $this->statusFilter);
        }

        if ($this->physicalStatusFilter === 'Open') {
            $query->where(function ($q) {
                $q->where(function ($sq) {
                    $sq->whereNull('no_doc')->where('status', 'Open');
                })->orWhere(function ($sq) {
                    $sq->whereNotNull('no_doc')->where('doc_status', 'Open');
                });
            });
        } elseif ($this->physicalStatusFilter === 'Closed') {
            $query->where(function ($q) {
                $q->where(function ($sq) {
                    $sq->whereNull('no_doc')->where('status', 'Closed');
                })->orWhere(function ($sq) {
                    $sq->whereNotNull('no_doc')->where('doc_status', 'Closed');
                });
            });
        }

        if ($this->activeCategory === 'QAA') {
            $query->with('ownFinding');

            if ($this->ownFindingFilter === 'found') {
                $query->whereNotNull('own_finding_id');
            } elseif ($this->ownFindingFilter === 'not_found') {
                $query->whereNull('own_finding_id');
            }
        }

        // Global Stats
        $baseStatQuery = $baseIctQuery();
        if ($this->activeCategory !== 'ALL') {
            $baseStatQuery->where('category', $this->activeCategory);
        }
        $allCategoryRecords = $baseStatQuery->get(['status', 'no_doc', 'doc_status']);
        $totalCount = $allCategoryRecords->count();
        $openIctCount = $allCategoryRecords->where('status', 'Open')->count();
        $physicallyOpenCount = $allCategoryRecords->filter(function ($r) {
            return ($r->no_doc === null && $r->status === 'Open') || ($r->no_doc !== null && $r->doc_status === 'Open');
        })->count();
        $closedResolvedCount = $totalCount - $physicallyOpenCount;

        $findings = $query
            ->orderByRaw("CASE WHEN status = 'Open' THEN 0 ELSE 1 END")
            ->orderBy('date', 'desc')
            ->orderByDesc('id')
            ->scrollPaginate(25);

        $stationOptions = $baseIctQuery()->whereNotNull('station')->where('station', '!=', '')->distinct()->pluck('station')->sort()->values()->all();
        $operatorOptions = $baseIctQuery()->whereNotNull('operator')->where('operator', '!=', '')->distinct()->pluck('operator')->sort()->values()->all();

        return view('livewire.modules.inspection.ict-findings', [
            'findings' => $findings,
            'stats' => [
                'total' => $totalCount,
                'open_ict' => $openIctCount,
                'physically_open' => $physicallyOpenCount,
                'closed_resolved' => $closedResolvedCount,
            ],
            'qaaComparison' => $this->activeCategory === 'QAA' ? app(QaaOverlapService::class)->summary() : null,
            'stationOptions' => $stationOptions,
            'operatorOptions' => $operatorOptions,
        ])->layout('components.layouts.app', ['title' => 'ICT Findings']);
    }
}
