<?php

namespace App\Livewire\Modules\Inspection;

use App\Exports\SelfAuditExport;
use App\Helpers\RoleHelper;
use App\Models\CbmStation;
use App\Models\SelfAudit as SelfAuditModel;
use App\Models\SelfAuditDefect;
use App\Services\Auth\RbacTierService;
use App\Services\Ict\IctFindingFileImporter;
use App\Services\Inspection\SelfAuditFindingSummaryService;
use App\Services\Inspection\SelfAuditService;
use App\Services\Kpi\NsrdiPivotService;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

class SelfAudit extends Component
{
    use WithFileUploads, WithPagination;

    // Navigation Tab: 'history', 'defects', 'summary', 'form'
    public string $activeTab = 'history';

    // Filters & Search
    public string $search = '';

    public string $stationFilter = '';

    public string $providerFilter = '';

    public string $statusFilter = '';

    public string $dateStart = '';

    public string $dateEnd = '';

    // Summary Matrix (Cluster DE) Filters & Drill-Down
    public int $summaryYear = 0;

    public int $summaryMonth = 0;

    public int $summaryWeek = 0; // 0 = All Weeks, 1..5 = Week 1..5

    public string $summarySource = 'all'; // 'all' | 'self_audit' | 'pi'

    public string $summaryStation = '';

    public string $summarySort = 'total_desc'; // 'total_desc' | 'standard'

    public string $drillPart = '';

    public string $drillAoc = '';

    // Detail Modal State
    public bool $showDetailModal = false;

    #[Locked]
    public ?int $selectedAuditId = null;

    // Photo Preview Modal in Detail
    public ?string $previewPhotoUrl = null;

    public ?string $previewPhotoTitle = null;

    // ── Form Input State ──
    public string $f_no_rec = '';

    public string $f_schedule_type = 'CBM';

    public string $f_objectivity = 'BEAUTIFICATION_INSP';

    public string $f_insp_svr_no = '';

    public string $f_plan_date = '';

    public string $f_provider = 'JT';

    public string $f_ac_reg = '';

    public string $f_station = 'CGK';

    public string $f_inspector_name = '';

    public string $f_inspector_id = '';

    public string $f_checklist_no = 'SELF-AUDIT';

    public string $f_remarks = '';

    // 23 Checklist Items evaluation: [ [ 'category_code' => ..., 'implementation' => 'SAT', ... ], ... ]
    public array $checklistItems = [];

    // Defect details for UN items keyed by "category_code_item_no"
    public array $defectsData = [];

    // Uploaded photos keyed by itemKey
    public array $defectPhotos = [];

    public bool $showImportModal = false;

    public $importFile;

    protected $paginationTheme = 'tailwind';

    public function mount(SelfAuditService $service): void
    {
        $this->f_plan_date = now()->toDateString();
        $this->f_inspector_name = auth()->user()?->name ?? 'Auditor';
        $this->f_station = 'CGK';
        $this->f_provider = 'JT';
        $this->summaryYear = (int) now()->year;
        $this->summaryMonth = (int) now()->month;

        $this->initChecklist($service);
    }

    public function initChecklist(SelfAuditService $service): void
    {
        $master = $service::getMasterChecklist();
        $this->checklistItems = [];
        $this->defectsData = [];
        $this->defectPhotos = [];

        foreach ($master as $idx => $m) {
            $key = "{$m['category_code']}_{$m['item_no']}";
            $this->checklistItems[$idx] = [
                'key' => $key,
                'category_code' => $m['category_code'],
                'category_name' => $m['category_name'],
                'item_no' => $m['item_no'],
                'detail_activity' => $m['detail_activity'],
                'implementation' => 'SAT', // default Satisfied
                'remarks' => '',
            ];

            $this->defectsData[$key] = [$this->blankDefect()];
        }

        $this->f_no_rec = $service->generateNoRec();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['history', 'defects', 'summary', 'form'], true) ? $tab : 'history';
        $this->resetPage();
    }

    public function updatedSummaryYear(): void
    {
        $this->clearMatrixDrill();
    }

    public function updatedSummaryMonth(): void
    {
        $this->clearMatrixDrill();
    }

    public function updatedSummaryWeek(): void
    {
        $this->clearMatrixDrill();
    }

    public function updatedSummarySource(): void
    {
        $this->clearMatrixDrill();
    }

    public function updatedSummaryStation(): void
    {
        $this->clearMatrixDrill();
    }

    public function selectMatrixCell(string $part, string $aoc = ''): void
    {
        if ($this->drillPart === $part && $this->drillAoc === $aoc) {
            $this->clearMatrixDrill();

            return;
        }

        $this->drillPart = $part;
        $this->drillAoc = strtoupper(trim($aoc));
    }

    public function clearMatrixDrill(): void
    {
        $this->drillPart = '';
        $this->drillAoc = '';
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->stationFilter = '';
        $this->providerFilter = '';
        $this->statusFilter = '';
        $this->dateStart = '';
        $this->dateEnd = '';
        $this->resetPage();
    }

    /**
     * Nomor Finding ICT dibuat saat audit disimpan, supaya beberapa defect dalam satu form tidak mendapat nomor yang sama.
     */
    public function setImplementation(int $index, string $value): void
    {
        if (! isset($this->checklistItems[$index])) {
            return;
        }

        $this->checklistItems[$index]['implementation'] = $value;
        $key = $this->checklistItems[$index]['key'];

        if ($value === 'UN' && empty($this->defectsData[$key])) {
            $this->defectsData[$key] = [$this->blankDefect()];
        }
    }

    /**
     * Satu checkpoint UN bisa punya lebih dari satu defect.
     */
    public function addDefect(string $key): void
    {
        $this->defectsData[$key][] = $this->blankDefect();
    }

    public function removeDefect(string $key, int $index): void
    {
        if (count($this->defectsData[$key] ?? []) <= 1) {
            return;
        }

        unset($this->defectsData[$key][$index], $this->defectPhotos[$key][$index]);
        $this->defectsData[$key] = array_values($this->defectsData[$key]);
        if (isset($this->defectPhotos[$key])) {
            $this->defectPhotos[$key] = array_values($this->defectPhotos[$key]);
        }
    }

    /**
     * @return array{defect_description: string, severity: string, corrective_action: string, part_category: string}
     */
    private function blankDefect(): array
    {
        return ['defect_description' => '', 'severity' => 'Minor', 'corrective_action' => '', 'part_category' => ''];
    }

    private function authorizeSelfAuditWrite(?string $station = null, bool $requireAdmin = false): void
    {
        $user = auth()->user();
        RbacTierService::authorizeWrite($user);

        if (Role::count() > 0) {
            abort_unless($user !== null && $user->canAny(['menu.production', 'menu.cleaning', 'menu.painting', 'menu.ict']), 403);

            if ($requireAdmin) {
                abort_unless(
                    $user->hasAnyRole([
                        RoleHelper::SUPER_ADMIN,
                        RoleHelper::MANAGER,
                        RoleHelper::DEPUTY,
                        RoleHelper::PEMBINA,
                        RoleHelper::ADMIN_CGK,
                        RoleHelper::ADMIN_ICT,
                        RoleHelper::PIC_CBM,
                        RoleHelper::PIC_CBM_PRODUCTION,
                        RoleHelper::PIC_PAINTING,
                        RoleHelper::PIC_AIEC,
                        ...RoleHelper::COD_DESK,
                        ...RoleHelper::KORHUB_ROLES,
                    ]),
                    403,
                    'Hanya Admin / PIC / Korhub yang berwenang menghapus audit atau mengimpor temuan massal.'
                );
            }
        }

        if ($user && $station !== null) {
            $allowedStations = CbmStation::operationalStationsForUser($user);
            if ($allowedStations !== null) {
                $sta = strtoupper(trim($station));
                abort_unless($sta !== '' && in_array($sta, $allowedStations, true), 403, 'Anda tidak memiliki akses untuk memodifikasi Self Audit di station ini.');
            }
        }
    }

    public function saveAudit(SelfAuditService $service): void
    {
        $this->authorizeSelfAuditWrite($this->f_station);

        $this->validate([
            'f_plan_date' => 'required|date',
            'f_provider' => 'required|string|max:10',
            'f_ac_reg' => 'required|string|max:20',
            'f_station' => 'required|string|max:10',
            'f_inspector_name' => 'required|string|max:100',
            'defectPhotos.*.*' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:10240',
        ], [
            'f_ac_reg.required' => 'Registrasi pesawat wajib diisi.',
            'f_station.required' => 'Station wajib diisi.',
            'f_inspector_name.required' => 'Nama auditor/teknisi wajib diisi.',
        ]);

        // Proses unggah foto jika ada
        foreach ($this->defectPhotos as $key => $files) {
            foreach ((array) $files as $defectIndex => $file) {
                if ($file && is_object($file) && isset($this->defectsData[$key][$defectIndex])) {
                    $this->defectsData[$key][$defectIndex]['photo_path'] = $file->store('self-audit-defects', 'public');
                }
            }
        }

        $headerData = [
            'no_rec' => $this->f_no_rec ?: $service->generateNoRec(),
            'schedule_type' => $this->f_schedule_type,
            'objectivity' => $this->f_objectivity,
            'insp_svr_no' => $this->f_insp_svr_no,
            'plan_date' => $this->f_plan_date,
            'provider' => $this->f_provider,
            'ac_reg' => $this->f_ac_reg,
            'station' => $this->f_station,
            'inspector_name' => $this->f_inspector_name,
            'inspector_id' => $this->f_inspector_id,
            'checklist_no' => $this->f_checklist_no,
            'remarks' => $this->f_remarks,
        ];

        $savedAudit = $service->storeAudit($headerData, $this->checklistItems, $this->defectsData);

        session()->flash('message', "Self Audit {$savedAudit->no_rec} berhasil disimpan dengan {$savedAudit->total_published_findings} Finding ICT.");

        // Buka modal detail dari audit yang baru saja dibuat
        $this->openDetail($savedAudit->id);
        $this->initChecklist($service);
        $this->activeTab = 'history';
    }

    public function clearForm(SelfAuditService $service): void
    {
        $this->initChecklist($service);
        session()->flash('message', 'Form input Self Audit telah di-reset.');
    }

    public function openDetail(int $id): void
    {
        $this->selectedAuditId = $id;
        $this->showDetailModal = true;
    }

    public function closeDetail(): void
    {
        $this->showDetailModal = false;
        $this->selectedAuditId = null;
        $this->previewPhotoUrl = null;
    }

    public function openDefectPhoto(int $defectId): void
    {
        $defect = SelfAuditDefect::find($defectId);
        if (! $defect?->photo_path) {
            return;
        }

        $this->previewPhotoUrl = Storage::url($defect->photo_path);
        $this->previewPhotoTitle = $defect->no_finding;
    }

    public function closePhotoPreview(): void
    {
        $this->previewPhotoUrl = null;
        $this->previewPhotoTitle = null;
    }

    public function toggleDefectStatus(int $defectId, SelfAuditService $service): void
    {
        $defect = SelfAuditDefect::with('selfAudit:id,station')->find($defectId);
        if (! $defect) {
            return;
        }

        $this->authorizeSelfAuditWrite($defect->selfAudit?->station);

        $newStatus = $defect->is_closed ? 'Open' : 'Closed';
        $service->updateDefectStatus($defectId, $newStatus);

        session()->flash('detail_message', "Status Finding {$defect->no_finding} diubah menjadi {$newStatus}.");
    }

    public function deleteAudit(int $id, SelfAuditService $service): void
    {
        $audit = SelfAuditModel::find($id);
        $this->authorizeSelfAuditWrite($audit?->station, requireAdmin: true);
        $noRec = $audit?->no_rec ?? "#{$id}";

        $service->deleteAudit($id);

        if ($this->selectedAuditId === $id) {
            $this->closeDetail();
        }

        session()->flash('message', "Self Audit record {$noRec} berhasil dihapus.");
    }

    /**
     * File ICT PI adalah temuan tim sendiri. Isinya masuk ke ICT Findings kategori PI karena tidak punya 23 item checklist dan skor.
     */
    public function importPi(IctFindingFileImporter $importer): void
    {
        $this->authorizeSelfAuditWrite(null, requireAdmin: true);
        $this->validate(['importFile' => 'required|mimes:xlsx,xls,csv|max:10240']);

        try {
            $stats = $importer->import($this->importFile->getRealPath(), 'PI');
        } catch (\Exception $e) {
            $this->addError('importFile', $e->getMessage());

            return;
        }

        session()->flash('message', "{$stats['imported']} ICT PI findings imported from sheet ".implode(', ', $stats['sheets']).", {$stats['matched']} matched with Daily Report documents.");
        $this->reset('importFile', 'showImportModal');
    }

    public function export()
    {
        $fileName = 'Self_Audit_'.now()->format('Ymd_His').'.xlsx';

        return (new SelfAuditExport(
            $this->search,
            $this->stationFilter,
            $this->providerFilter
        ))->download($fileName);
    }

    public function render()
    {
        // ── 1. Query Riwayat Self Audit ──
        $historyQuery = SelfAuditModel::with(['items', 'defects'])
            ->when($this->search, function ($q) {
                $term = strtolower(trim($this->search));
                $q->where(function ($sub) use ($term) {
                    $sub->where('no_rec', 'like', "%{$term}%")
                        ->orWhere('periode', 'like', "%{$term}%")
                        ->orWhere('ac_reg', 'like', "%{$term}%")
                        ->orWhere('station', 'like', "%{$term}%")
                        ->orWhere('inspector_name', 'like', "%{$term}%")
                        ->orWhere('provider', 'like', "%{$term}%");
                });
            })
            ->when($this->stationFilter, fn ($q) => $q->where('station', $this->stationFilter))
            ->when($this->providerFilter, fn ($q) => $q->where('provider', $this->providerFilter))
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->dateStart, fn ($q) => $q->whereDate('plan_date', '>=', $this->dateStart))
            ->when($this->dateEnd, fn ($q) => $q->whereDate('plan_date', '<=', $this->dateEnd))
            ->orderBy('plan_date', 'desc')
            ->orderBy('id', 'desc');

        $audits = $historyQuery->paginate(1000);

        // ── 2. Query Temuan Finding ICT dari Self Audit ──
        $findingsQuery = SelfAuditDefect::with(['selfAudit.items', 'ictFinding'])
            ->when($this->search, function ($q) {
                $term = strtolower(trim($this->search));
                $q->where(function ($sub) use ($term) {
                    $sub->where('no_finding', 'like', "%{$term}%")
                        ->orWhere('defect_description', 'like', "%{$term}%")
                        ->orWhere('checkpoint_title', 'like', "%{$term}%")
                        ->orWhereHas('selfAudit', function ($aq) use ($term) {
                            $aq->where('ac_reg', 'like', "%{$term}%")
                                ->orWhere('station', 'like', "%{$term}%");
                        });
                });
            })
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->orderBy('id', 'desc');

        $defectFindings = $findingsQuery->paginate(1000, ['*'], 'findings_page');

        // ── 3. Agregat KPI Statistik ──
        $nowMonth = now()->month;
        $nowYear = now()->year;

        $totalMonthAudits = SelfAuditModel::whereMonth('plan_date', $nowMonth)
            ->whereYear('plan_date', $nowYear)
            ->count();

        $allAuditsCount = SelfAuditModel::count();
        $passedAuditsCount = SelfAuditModel::where('status', 'Passed')->count();

        $passRate = $allAuditsCount > 0
            ? number_format(($passedAuditsCount / $allAuditsCount) * 100, 2)
            : '100.00';

        $totalPublishedFindings = SelfAuditDefect::count();
        $openFindingsCount = SelfAuditDefect::where('status', '!=', 'Closed')->count();

        $activeTechCount = SelfAuditModel::distinct('inspector_name')->count('inspector_name');

        $stats = [
            'total_audits_month' => $totalMonthAudits,
            'total_audits_all' => $allAuditsCount,
            'pass_rate' => $passRate.'%',
            'total_findings' => $totalPublishedFindings,
            'open_findings' => $openFindingsCount,
            'active_technicians' => max($activeTechCount, 1),
        ];

        // ── 4. Live Category Summary untuk Form Input ──
        $formSummary = $this->calculateFormCategorySummary();

        // ── 5. Detail Data untuk Modal ──
        $selectedAudit = $this->selectedAuditId
            ? SelfAuditModel::with(['items', 'defects.ictFinding'])->find($this->selectedAuditId)
            : null;

        $dbStations = SelfAuditModel::query()
            ->whereNotNull('station')
            ->where('station', '!=', '')
            ->distinct()
            ->pluck('station')
            ->map(fn ($s) => strtoupper(trim((string) $s)))
            ->filter()
            ->all();
        $stationOptions = array_values(array_unique(array_merge(NsrdiPivotService::STATION_ORDER, $dbStations)));

        $year = $this->summaryYear > 0 ? $this->summaryYear : (int) now()->year;
        $month = $this->summaryMonth >= 1 && $this->summaryMonth <= 12 ? $this->summaryMonth : (int) now()->month;
        $summaryMatrix = app(SelfAuditFindingSummaryService::class)->buildSummary(
            $year,
            $month,
            $this->summaryWeek,
            $this->summarySource,
            $this->summaryStation,
            $this->summarySort
        );

        return view('livewire.modules.inspection.self-audit', [
            'audits' => $audits,
            'defectFindings' => $defectFindings,
            'stats' => $stats,
            'formSummary' => $formSummary,
            'selectedAudit' => $selectedAudit,
            'stationOptions' => $stationOptions,
            'summaryMatrix' => $summaryMatrix,
            'partCategories' => SelfAuditFindingSummaryService::PART_CATEGORIES,
        ])->layout('components.layouts.app', ['title' => 'Self Audit']);
    }

    /**
     * Hitung rekapitulasi Kategori A-E secara real-time pada Form Input
     */
    protected function calculateFormCategorySummary(): array
    {
        $categories = [
            'A' => 'A. GENERAL EXTERIOR AREA',
            'B' => 'B. COCKPIT AREA',
            'C' => 'C. GALLEY AREA',
            'D' => 'D. LAVATORY AREA',
            'E' => 'E. CABIN AREA',
        ];

        $summary = [];
        $totalSat = 0;
        $totalUn = 0;

        foreach ($categories as $code => $title) {
            $sat = 0;
            $un = 0;
            $na = 0;
            $np = 0;

            foreach ($this->checklistItems as $item) {
                if ($item['category_code'] === $code) {
                    $impl = strtoupper($item['implementation'] ?? 'SAT');
                    if ($impl === 'SAT') {
                        $sat++;
                        $totalSat++;
                    } elseif ($impl === 'UN') {
                        $un++;
                        $totalUn++;
                    } elseif ($impl === 'N/A' || $impl === 'NA') {
                        $na++;
                    } else {
                        $np++;
                    }
                }
            }

            $summary[$code] = [
                'code' => $code,
                'name' => $title,
                'sat' => $sat,
                'un' => $un,
                'na' => $na,
                'np' => $np,
                'total' => $sat + $un + $na + $np,
            ];
        }

        $active = $totalSat + $totalUn;
        $score = $active > 0 ? round(($totalSat / $active) * 100, 2) : 100.00;

        return [
            'categories' => $summary,
            'total_sat' => $totalSat,
            'total_un' => $totalUn,
            // Satu checkpoint UN bisa berisi beberapa defect; yang tanpa uraian tetap dihitung satu
            'total_findings' => collect($this->checklistItems)
                ->filter(fn (array $item) => strtoupper($item['implementation'] ?? '') === 'UN')
                ->sum(fn (array $item) => max(1, collect($this->defectsData[$item['key']] ?? [])->filter(fn ($row) => filled($row['defect_description'] ?? null))->count())),
            'score' => $score,
        ];
    }
}
