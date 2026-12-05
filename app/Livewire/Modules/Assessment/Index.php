<?php

namespace App\Livewire\Modules\Assessment;

use App\Exports\RegistryExport;
use App\Livewire\Concerns\HasWorkforceDiscrepancies;
use App\Livewire\Concerns\HasWorkforceScheduleRequests;
use App\Models\Division;
use App\Models\Employee;
use App\Models\RegistryRecord;
use App\Models\RosterEntry;
use App\Models\RosterScheduleRequest;
use App\Services\Roster\RosterManpowerService;
use App\Services\Roster\RosterScheduleRequestService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class Index extends Component
{
    use HasWorkforceDiscrepancies, HasWorkforceScheduleRequests, WithFileUploads, WithPagination;

    #[Url(as: 'tab')]
    public string $tab = 'dashboard'; // dashboard | requests | internal | hc

    #[Url(as: 'd')]
    public string $activeDate = '';

    #[Url(as: 'sta')]
    public string $station = '';

    #[Url(as: 'pp')]
    public int $perPage = 25;

    public string $scoreSearch = '';

    public string $scoreDivisionFilter = '';

    public string $scoreStationFilter = '';

    public bool $showScoreModal = false;

    public string $scoreModule = 'assess_internal';

    public ?int $scoreRecordId = null;

    public ?int $completingRequestId = null;

    public $scoreDivisionId = null;

    /** @var array<string, mixed> */
    public array $scoreForm = [
        'nik' => '',
        'employee' => '',
        'station' => '',
        'period' => '',
        'assessment_date' => '',
        'score' => '',
        'grade' => '',
        'assessor' => '',
        'valid_until' => '',
        'notes' => '',
    ];

    public bool $showImportScoreModal = false;

    public string $importScoreModule = 'assess_internal';

    public $importScoreFile = null;

    public function mount(): void
    {
        abort_unless($this->canView(), 403);

        $today = now()->toDateString();
        if ($this->activeDate === '') {
            $hasToday = RosterEntry::whereDate('work_date', $today)->exists();
            $latest = $hasToday ? $today : RosterEntry::max('work_date');
            $this->activeDate = $latest ? Carbon::parse($latest)->toDateString() : $today;
        }
        if (! in_array($this->perPage, [15, 25, 50, 100, 1000], true)) {
            $this->perPage = 25;
        }
        $this->reqModuleType = RosterScheduleRequest::MODULE_ASSESSMENT;
    }

    protected function defaultWorkforceModuleType(): string
    {
        return RosterScheduleRequest::MODULE_ASSESSMENT;
    }

    public function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->canAny([
            'workforce.request',
            'workforce.approve',
            'hr.view',
            'attendance.view',
            'kpi.view',
            'registry.assess_internal.view',
            'registry.assess_hc.view',
            'menu.production',
            'menu.painting',
            'menu.cleaning',
        ]);
    }

    public function canManageScore(string $moduleKey): bool
    {
        $user = auth()->user();

        return $user !== null && $user->can("registry.{$moduleKey}.manage");
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['dashboard', 'requests', 'internal', 'hc'], true) ? $tab : 'dashboard';
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [15, 25, 50, 100, 1000], true)) {
            $this->perPage = 25;
        }
        $this->resetPage();
    }

    public function updatingScoreSearch(): void
    {
        $this->resetPage();
    }

    public function updatingScoreDivisionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingScoreStationFilter(): void
    {
        $this->resetPage();
    }

    public function resetScoreFilters(): void
    {
        $this->scoreSearch = '';
        $this->scoreDivisionFilter = '';
        $this->scoreStationFilter = '';
        $this->resetPage();
    }

    public function updatingStation(): void
    {
        $this->resetPage();
    }

    public function updatedScoreFormNik(mixed $value): void
    {
        $nik = strtoupper(trim((string) $value));
        if ($nik === '') {
            return;
        }
        $emp = Employee::whereRaw('UPPER(TRIM(nik)) = ?', [$nik])->first(['name', 'station', 'division_id']);
        if (! $emp) {
            return;
        }
        if (trim((string) $this->scoreForm['employee']) === '') {
            $this->scoreForm['employee'] = $emp->name;
        }
        if (trim((string) $this->scoreForm['station']) === '' && $emp->station) {
            $this->scoreForm['station'] = strtoupper(trim((string) $emp->station));
        }
        if (empty($this->scoreDivisionId) && auth()->user()?->can('registry.view_all') && $emp->division_id) {
            $this->scoreDivisionId = $emp->division_id;
        }
    }

    public function openCreateScoreModal(string $moduleKey): void
    {
        $moduleKey = $moduleKey === 'assess_hc' ? 'assess_hc' : 'assess_internal';
        abort_unless($this->canManageScore($moduleKey), 403);

        $this->completingRequestId = null;
        $this->scoreModule = $moduleKey;
        $this->scoreRecordId = null;
        $this->scoreDivisionId = $this->seesAllWorkforceStations() ? null : auth()->user()?->division_id;
        $this->scoreForm = [
            'nik' => '',
            'employee' => '',
            'station' => $this->workforceStationLimit() ?? '',
            'period' => now()->format('Y-m'),
            'assessment_date' => $this->activeDate ?: now()->toDateString(),
            'score' => '',
            'grade' => '',
            'assessor' => auth()->user()?->name ?? '',
            'valid_until' => now()->addYear()->toDateString(),
            'notes' => '',
        ];
        $this->resetErrorBag();
        $this->showScoreModal = true;
    }

    public function openCompleteToScoreModal(int $requestId): void
    {
        $req = RosterScheduleRequest::with('employee')->findOrFail($requestId);
        abort_unless($req->module_type === RosterScheduleRequest::MODULE_ASSESSMENT, 404);
        $staLimit = $this->workforceStationLimit();
        if ($staLimit !== null && strtoupper((string) $req->station) !== $staLimit) {
            abort(403);
        }

        $isHc = str_contains(strtolower((string) $req->category), 'hc');
        $targetModule = $isHc ? 'assess_hc' : 'assess_internal';
        if (! $this->canManageScore($targetModule)) {
            $fallback = $targetModule === 'assess_hc' ? 'assess_internal' : 'assess_hc';
            abort_unless($this->canManageScore($fallback), 403);
            $targetModule = $fallback;
        }

        $nik = strtoupper(trim((string) $req->employee_nik));
        $emp = $req->employee ?: ($nik !== '' ? Employee::whereRaw('UPPER(TRIM(nik)) = ?', [$nik])->first() : null);

        $this->completingRequestId = $req->id;
        $this->scoreModule = $targetModule;
        $this->scoreRecordId = null;
        $this->scoreDivisionId = auth()->user()?->can('registry.view_all')
            ? ($emp?->division_id ?? auth()->user()?->division_id)
            : auth()->user()?->division_id;
        $baseExpiry = ($req->end_date ?? $req->start_date ?? now())->copy()->addYear()->toDateString();
        $this->scoreForm = [
            'nik' => $nik,
            'employee' => $req->employee_name ?: ($emp?->name ?? ''),
            'station' => strtoupper(trim((string) ($req->station ?: ($emp?->station ?? '')))),
            'period' => $req->start_date ? $req->start_date->format('Y-m') : now()->format('Y-m'),
            'assessment_date' => $req->start_date ? $req->start_date->toDateString() : now()->toDateString(),
            'score' => '',
            'grade' => '',
            'assessor' => auth()->user()?->name ?? '',
            'valid_until' => $baseExpiry,
            'notes' => trim("Completed from ASM {$req->request_no}: {$req->title}"),
        ];
        $this->resetErrorBag();
        $this->showScoreModal = true;
    }

    public function editScoreRecord(int $id): void
    {
        $rec = RegistryRecord::findOrFail($id);
        abort_unless(in_array($rec->module, ['assess_internal', 'assess_hc'], true), 404);
        abort_unless($this->canManageScore($rec->module), 403);
        if (! auth()->user()?->can('registry.view_all') && (int) $rec->division_id !== (int) auth()->user()?->division_id) {
            abort(403);
        }

        $this->completingRequestId = null;
        $this->scoreModule = $rec->module;
        $this->scoreRecordId = $rec->id;
        $this->scoreDivisionId = $rec->division_id;
        $this->scoreForm = [
            'nik' => $rec->data['nik'] ?? '',
            'employee' => $rec->data['employee'] ?? $rec->title,
            'station' => $rec->data['station'] ?? '',
            'period' => $rec->data['period'] ?? '',
            'assessment_date' => $rec->data['assessment_date'] ?? '',
            'score' => $rec->data['score'] ?? '',
            'grade' => $rec->data['grade'] ?? '',
            'assessor' => $rec->data['assessor'] ?? '',
            'valid_until' => $rec->due_date?->toDateString() ?? ($rec->data['valid_until'] ?? ''),
            'notes' => $rec->data['notes'] ?? '',
        ];
        $this->resetErrorBag();
        $this->showScoreModal = true;
    }

    public function saveScoreRecord(): void
    {
        abort_unless($this->canManageScore($this->scoreModule), 403);

        $seesAllDivs = (bool) auth()->user()?->can('registry.view_all');
        $divisionRule = $seesAllDivs
            ? ['required', 'integer', 'exists:divisions,id']
            : ['required', 'integer', Rule::in([auth()->user()?->division_id])];

        $this->validate([
            'scoreModule' => ['required', Rule::in(['assess_internal', 'assess_hc'])],
            'scoreDivisionId' => $divisionRule,
            'scoreForm.nik' => ['nullable', 'string', 'max:50'],
            'scoreForm.employee' => ['required', 'string', 'max:255'],
            'scoreForm.station' => ['nullable', 'string', 'max:20'],
            'scoreForm.period' => ['required', 'string', 'max:255'],
            'scoreForm.assessment_date' => ['nullable', 'date'],
            'scoreForm.score' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'scoreForm.grade' => ['nullable', Rule::in(['A', 'B', 'C', 'D'])],
            'scoreForm.assessor' => ['nullable', 'string', 'max:255'],
            'scoreForm.valid_until' => ['nullable', 'date'],
            'scoreForm.notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $cleanNik = strtoupper(trim((string) ($this->scoreForm['nik'] ?? '')));
        $cleanStation = strtoupper(trim((string) ($this->scoreForm['station'] ?? '')));
        $asmDate = ! empty($this->scoreForm['assessment_date'])
            ? Carbon::parse((string) $this->scoreForm['assessment_date'])->toDateString()
            : null;
        $validUntil = ! empty($this->scoreForm['valid_until'])
            ? Carbon::parse((string) $this->scoreForm['valid_until'])->toDateString()
            : null;

        $payload = [
            'module' => $this->scoreModule,
            'division_id' => $this->scoreDivisionId,
            'title' => trim((string) $this->scoreForm['employee']),
            'due_date' => $validUntil,
            'data' => [
                'nik' => $cleanNik !== '' ? $cleanNik : null,
                'employee' => trim((string) $this->scoreForm['employee']),
                'station' => $cleanStation !== '' ? $cleanStation : null,
                'period' => trim((string) $this->scoreForm['period']),
                'assessment_date' => $asmDate,
                'score' => $this->scoreForm['score'],
                'grade' => $this->scoreForm['grade'] !== '' ? $this->scoreForm['grade'] : null,
                'assessor' => $this->scoreForm['assessor'] !== '' ? $this->scoreForm['assessor'] : null,
                'valid_until' => $validUntil,
                'notes' => $this->scoreForm['notes'] !== '' ? $this->scoreForm['notes'] : null,
            ],
        ];

        $savedRec = null;
        if ($this->scoreRecordId !== null) {
            $rec = RegistryRecord::where('module', $this->scoreModule)->findOrFail($this->scoreRecordId);
            if (! $seesAllDivs && (int) $rec->division_id !== (int) auth()->user()?->division_id) {
                abort(403);
            }
            $rec->update($payload);
            $savedRec = $rec->fresh();
            $flashMsg = 'Assessment score record updated.';
        } else {
            $savedRec = RegistryRecord::create($payload + ['created_by' => auth()->id()]);
            $flashMsg = 'Assessment score record created.';
        }

        if ($this->completingRequestId !== null && $savedRec !== null) {
            $req = RosterScheduleRequest::find($this->completingRequestId);
            if ($req) {
                app(RosterScheduleRequestService::class)->markAssessmentRequestCompleted(
                    $req,
                    (int) $savedRec->id,
                    auth()->user(),
                    $this->scoreForm['notes'] ?: null
                );
            }
        }

        if ($cleanNik !== '' && $asmDate !== null) {
            $syncedCount = app(RosterManpowerService::class)->syncDirectDutyToRoster(
                $cleanNik,
                $asmDate,
                $asmDate,
                'ASM',
                ($this->scoreModule === 'assess_hc' ? 'HC Assessment' : 'Internal Assessment').' ('.$this->scoreForm['period'].')'
            );
            if ($syncedCount > 0) {
                $flashMsg .= " Synced {$syncedCount} Roster entry to ASM on {$asmDate}.";
            }
        }

        session()->flash('success', $flashMsg);

        $this->completingRequestId = null;
        $this->showScoreModal = false;
    }

    public function deleteScoreRecord(int $id): void
    {
        $rec = RegistryRecord::findOrFail($id);
        abort_unless(in_array($rec->module, ['assess_internal', 'assess_hc'], true), 404);
        abort_unless($this->canManageScore($rec->module), 403);
        if (! auth()->user()?->can('registry.view_all') && (int) $rec->division_id !== (int) auth()->user()?->division_id) {
            abort(403);
        }

        $rec->delete();
        session()->flash('success', 'Assessment score record deleted.');
    }

    public function openImportScoreModal(string $moduleKey): void
    {
        $moduleKey = $moduleKey === 'assess_hc' ? 'assess_hc' : 'assess_internal';
        abort_unless($this->canManageScore($moduleKey), 403);

        $this->importScoreModule = $moduleKey;
        $this->importScoreFile = null;
        $this->resetErrorBag();
        $this->showImportScoreModal = true;
    }

    public function closeImportScoreModal(): void
    {
        $this->showImportScoreModal = false;
        $this->importScoreFile = null;
        $this->resetErrorBag();
    }

    public function importScoreExcel(): void
    {
        abort_unless($this->canManageScore($this->importScoreModule), 403);

        $this->validate([
            'importScoreFile' => 'required|file|extensions:xlsx,xls,xlsm,csv|max:51200',
        ]);

        try {
            $spreadsheet = IOFactory::load($this->importScoreFile->getRealPath());
            $rows = $spreadsheet->getActiveSheet()->toArray();
            if (count($rows) < 2) {
                throw new \RuntimeException('Spreadsheet has no data rows.');
            }

            $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
            $findIdx = function (array $candidates) use ($headers): int|false {
                foreach ($candidates as $c) {
                    $idx = array_search($c, $headers, true);
                    if ($idx !== false) {
                        return $idx;
                    }
                }

                return false;
            };

            $nikIdx = $findIdx(['id / nik', 'nik', 'id', 'employee id']);
            $empIdx = $findIdx(['employee name', 'name', 'employee', 'nama karyawan', 'nama']);
            $staIdx = $findIdx(['station', 'sta']);
            $divIdx = $findIdx(['division', 'divisi']);
            $periodIdx = $findIdx(['period', 'periode']);
            $scoreIdx = $findIdx(['score', 'skor', 'nilai']);
            $gradeIdx = $findIdx(['grade']);
            $assessorIdx = $findIdx(['assessor']);
            $notesIdx = $findIdx(['notes', 'catatan']);

            if ($empIdx === false || $periodIdx === false || $scoreIdx === false) {
                throw new \RuntimeException('Required headers missing. Include Employee Name, Period, and Score columns.');
            }

            $seesAllDivs = (bool) auth()->user()?->can('registry.view_all');
            $defaultDivId = $seesAllDivs
                ? (Division::first()?->id ?? 1)
                : (auth()->user()?->division_id ?? (Division::first()?->id ?? 1));

            $allDivs = Division::all(['id', 'name']);
            $imported = 0;

            for ($i = 1; $i < count($rows); $i++) {
                $r = $rows[$i];
                if (empty(array_filter($r, fn ($v) => $v !== null && $v !== ''))) {
                    continue;
                }

                $empName = trim((string) ($r[$empIdx] ?? ''));
                $periodVal = trim((string) ($r[$periodIdx] ?? ''));
                $scoreRaw = $r[$scoreIdx] ?? null;
                if ($empName === '' || $periodVal === '' || $scoreRaw === null || $scoreRaw === '' || ! is_numeric($scoreRaw)) {
                    continue;
                }

                $nikVal = $nikIdx !== false ? strtoupper(trim((string) ($r[$nikIdx] ?? ''))) : '';
                $staVal = $staIdx !== false ? strtoupper(trim((string) ($r[$staIdx] ?? ''))) : '';
                $gradeVal = $gradeIdx !== false ? strtoupper(trim((string) ($r[$gradeIdx] ?? ''))) : '';
                if (! in_array($gradeVal, ['A', 'B', 'C', 'D'], true)) {
                    $gradeVal = '';
                }

                $empMatch = $nikVal !== ''
                    ? Employee::whereRaw('UPPER(TRIM(nik)) = ?', [$nikVal])->first(['station', 'division_id'])
                    : Employee::whereRaw('UPPER(TRIM(name)) = ?', [strtoupper($empName)])->first(['nik', 'station', 'division_id']);

                if ($nikVal === '' && $empMatch?->nik) {
                    $nikVal = strtoupper(trim((string) $empMatch->nik));
                }
                if ($staVal === '' && $empMatch?->station) {
                    $staVal = strtoupper(trim((string) $empMatch->station));
                }

                $rowDivId = $defaultDivId;
                if ($seesAllDivs) {
                    if ($divIdx !== false && trim((string) ($r[$divIdx] ?? '')) !== '') {
                        $divName = strtolower(trim((string) $r[$divIdx]));
                        $foundDiv = $allDivs->first(fn ($d) => str_contains(strtolower($d->name), $divName));
                        if ($foundDiv) {
                            $rowDivId = $foundDiv->id;
                        }
                    } elseif ($empMatch?->division_id) {
                        $rowDivId = $empMatch->division_id;
                    }
                }

                RegistryRecord::create([
                    'module' => $this->importScoreModule,
                    'division_id' => $rowDivId,
                    'title' => $empName,
                    'due_date' => null,
                    'data' => [
                        'nik' => $nikVal !== '' ? $nikVal : null,
                        'employee' => $empName,
                        'station' => $staVal !== '' ? $staVal : null,
                        'period' => $periodVal,
                        'score' => (float) $scoreRaw,
                        'grade' => $gradeVal !== '' ? $gradeVal : null,
                        'assessor' => $assessorIdx !== false ? (trim((string) ($r[$assessorIdx] ?? '')) ?: null) : null,
                        'notes' => $notesIdx !== false ? (trim((string) ($r[$notesIdx] ?? '')) ?: null) : null,
                    ],
                    'created_by' => auth()->id(),
                ]);

                $imported++;
            }

            $this->showImportScoreModal = false;
            $this->importScoreFile = null;
            session()->flash('success', "Successfully imported {$imported} assessment score records.");
        } catch (\Throwable $e) {
            $this->addError('importScoreFile', 'Import failed: '.$e->getMessage());
        }
    }

    public function exportScores(string $moduleKey)
    {
        $moduleKey = $moduleKey === 'assess_hc' ? 'assess_hc' : 'assess_internal';

        return Excel::download(
            new RegistryExport($moduleKey, $this->scoreSearch, $this->scoreDivisionFilter, false, $this->scoreStationFilter),
            "Assessment-{$moduleKey}-".now()->format('Y-m-d').'.xlsx'
        );
    }

    public function render(RosterManpowerService $manpowerService, RosterScheduleRequestService $requestService)
    {
        $date = $this->activeDate ?: now()->toDateString();
        $staLimit = $this->workforceStationLimit() ?: ($this->station !== '' ? strtoupper(trim($this->station)) : null);

        $crossSummary = $requestService->crossModuleSummary($date, $staLimit);
        $alerts = $this->tab === 'dashboard'
            ? $manpowerService->unrecordedRosterAlerts($date, $date, $staLimit, capAtToday: false)
            : ['pending' => [], 'resolved' => [], 'summary' => ['unresolved' => 0]];
        $leaveSummary = $this->tab === 'dashboard'
            ? $manpowerService->leaveAndSickSummary($date, $date, $staLimit)
            : ['cuti_count' => 0, 'sakit_count' => 0, 'cuti_items' => [], 'sakit_items' => []];

        $requests = $this->queryWorkforceRequests(RosterScheduleRequest::MODULE_ASSESSMENT, $staLimit)->scrollPaginate($this->clampedReqPerPage());

        $seesAllDivs = (bool) auth()->user()?->can('registry.view_all');
        $internalCount = RegistryRecord::where('module', 'assess_internal')
            ->when(! $seesAllDivs, fn ($q) => $q->where('division_id', auth()->user()?->division_id))
            ->count();
        $hcCount = RegistryRecord::where('module', 'assess_hc')
            ->when(! $seesAllDivs, fn ($q) => $q->where('division_id', auth()->user()?->division_id))
            ->count();

        $scoreRecords = null;
        $scoreProfiles = [];
        $activeScoreModule = $this->tab === 'hc' ? 'assess_hc' : 'assess_internal';
        if (in_array($this->tab, ['internal', 'hc'], true)) {
            $stFilter = strtoupper(trim($this->scoreStationFilter));
            $scoreRecords = RegistryRecord::query()
                ->with('division:id,name')
                ->where('module', $activeScoreModule)
                ->when(! $seesAllDivs, fn ($q) => $q->where('division_id', auth()->user()?->division_id))
                ->when($this->scoreDivisionFilter !== '' && $seesAllDivs, fn ($q) => $q->where('division_id', $this->scoreDivisionFilter))
                ->when($stFilter !== '', function ($q) use ($stFilter): void {
                    $q->where(function ($sub) use ($stFilter): void {
                        $sub->where('data', 'like', '%"station":"'.$stFilter.'"%')
                            ->orWhere('data', 'like', '%"station": "'.$stFilter.'"%')
                            ->orWhereIn(
                                DB::raw('UPPER(TRIM(title))'),
                                Employee::whereRaw('UPPER(TRIM(station)) = ?', [$stFilter])->selectRaw('UPPER(TRIM(name))')
                            )
                            ->orWhereIn(
                                'data->nik',
                                Employee::whereRaw('UPPER(TRIM(station)) = ?', [$stFilter])->selectRaw('UPPER(TRIM(nik))')
                            )
                            ->orWhereIn(
                                'data->nik',
                                Employee::whereRaw('UPPER(TRIM(station)) = ?', [$stFilter])->select('nik')
                            );
                    });
                })
                ->when($this->scoreSearch !== '', function ($q): void {
                    $needle = '%'.trim($this->scoreSearch).'%';
                    $q->where(fn ($sub) => $sub->where('title', 'like', $needle)->orWhere('data', 'like', $needle));
                })
                ->latest('id')
                ->scrollPaginate($this->perPage);

            $scoreProfiles = $this->resolveScoreProfiles($scoreRecords->getCollection());
        }

        $activeTodayAsm = RosterScheduleRequest::query()
            ->with(['approver:id,name', 'employee.division:id,name'])
            ->where('module_type', RosterScheduleRequest::MODULE_ASSESSMENT)
            ->where('status', RosterScheduleRequest::STATUS_APPROVED)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->when($staLimit, fn ($q) => $q->whereRaw('UPPER(station) = ?', [$staLimit]))
            ->orderBy('station')
            ->orderBy('employee_name')
            ->get();

        $activeAsmDivMap = $this->tab === 'dashboard'
            ? $this->resolveRequestDivisionMap($activeTodayAsm)
            : [];

        $employeeDirectory = $this->showRequestModal
            ? $requestService->employeeDirectory($this->workforceStationLimits())
            : [];

        return view('livewire.modules.assessment.index', [
            'date' => $date,
            'crossSummary' => $crossSummary,
            'asmStats' => $crossSummary['assessment'],
            'activeTodayAsm' => $activeTodayAsm,
            'activeAsmDivMap' => $activeAsmDivMap,
            'internalCount' => $internalCount,
            'hcCount' => $hcCount,
            'scoreRecords' => $scoreRecords,
            'scoreProfiles' => $scoreProfiles,
            'activeScoreModule' => $activeScoreModule,
            'divisions' => Division::where('status', 'Aktif')->orderBy('name')->get(),
            'seesAllDivs' => $seesAllDivs,
            'alerts' => $alerts,
            'leaveSummary' => $leaveSummary,
            'requests' => $requests,
            'stationOptions' => $manpowerService->availableStations($this->workforceStationLimits()),
            'teamOptions' => $manpowerService->availableTeams(),
            'employeeDirectory' => $employeeDirectory,
            'categories' => $this->workforceCategoriesFor(RosterScheduleRequest::MODULE_ASSESSMENT),
            'seesAllStations' => $this->seesAllWorkforceStations(),
            'canRequest' => $this->canRequestWorkforce(),
            'canApprove' => $this->canApproveWorkforce(),
            'canResolve' => $this->canResolveWorkforce(),
            'canManageScore' => $this->canManageScore($activeScoreModule),
            'canManageAnyScore' => $this->canManageScore('assess_internal') || $this->canManageScore('assess_hc'),
        ])->layout('components.layouts.app', ['title' => 'Assessment']);
    }

    /**
     * Batch resolves NIK, station, division, and position fallback values for assessment score rows.
     *
     * @param  iterable<int, RegistryRecord>  $records
     * @return array<int, array{nik: string, station: string, division: string, position: string}>
     */
    private function resolveScoreProfiles(iterable $records): array
    {
        $nikKeys = [];
        $nameKeys = [];

        foreach ($records as $rec) {
            $nik = strtoupper(trim((string) ($rec->data['nik'] ?? '')));
            $name = strtoupper(trim((string) ($rec->data['employee'] ?? $rec->title ?? '')));
            if ($nik !== '') {
                $nikKeys[] = $nik;
            }
            if ($name !== '') {
                $nameKeys[] = $name;
            }
        }

        $byNik = [];
        $nikKeys = array_values(array_unique($nikKeys));
        foreach (array_chunk($nikKeys, 300) as $chunk) {
            $rows = Employee::with(['division:id,name', 'position:id,name'])
                ->whereIn(DB::raw('UPPER(TRIM(nik))'), $chunk)
                ->get(['id', 'nik', 'name', 'station', 'division_id', 'position_id', 'job_title']);
            foreach ($rows as $emp) {
                $byNik[strtoupper(trim((string) $emp->nik))] = $emp;
            }
        }

        $byName = [];
        $nameKeys = array_values(array_unique($nameKeys));
        foreach (array_chunk($nameKeys, 300) as $chunk) {
            $rows = Employee::with(['division:id,name', 'position:id,name'])
                ->whereIn(DB::raw('UPPER(TRIM(name))'), $chunk)
                ->get(['id', 'nik', 'name', 'station', 'division_id', 'position_id', 'job_title']);
            foreach ($rows as $emp) {
                $key = strtoupper(trim((string) $emp->name));
                if (! isset($byName[$key])) {
                    $byName[$key] = $emp;
                }
            }
        }

        $result = [];
        foreach ($records as $rec) {
            $nik = strtoupper(trim((string) ($rec->data['nik'] ?? '')));
            $name = strtoupper(trim((string) ($rec->data['employee'] ?? $rec->title ?? '')));
            $station = strtoupper(trim((string) ($rec->data['station'] ?? '')));
            $emp = ($nik !== '' ? ($byNik[$nik] ?? null) : null) ?? ($name !== '' ? ($byName[$name] ?? null) : null);
            $positionVal = trim((string) ($rec->data['position'] ?? ($emp?->job_title ?: ($emp?->position?->name ?? ''))));

            $result[$rec->id] = [
                'nik' => $nik !== '' ? $nik : ($emp?->nik ? strtoupper(trim((string) $emp->nik)) : '-'),
                'station' => $station !== '' ? $station : ($emp?->station ? strtoupper(trim((string) $emp->station)) : '-'),
                'division' => $rec->division?->name ?? ($emp?->division?->name ?? '-'),
                'position' => $positionVal !== '' ? $positionVal : '-',
            ];
        }

        return $result;
    }
}
