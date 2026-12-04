<?php

namespace App\Livewire\Modules\Hr;

use App\Exports\TrainingExport;
use App\Livewire\Concerns\HasWorkforceDiscrepancies;
use App\Livewire\Concerns\HasWorkforceScheduleRequests;
use App\Models\Division;
use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\EmployeeTrainingHistory;
use App\Models\RosterEntry;
use App\Models\RosterScheduleRequest;
use App\Models\TrainingCourse;
use App\Models\TrainingSession;
use App\Services\Roster\RosterManpowerService;
use App\Services\Roster\RosterScheduleRequestService;
use App\Services\Training\AiecCbmMasterTrainingSync;
use App\Services\Training\TrainingConflictService;
use App\Services\Training\TrainingExcelImporter;
use App\Services\Training\TrainingPredictionService;
use App\Support\ExpiryStatus;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class Training extends Component
{
    use HasWorkforceDiscrepancies, HasWorkforceScheduleRequests, WithFileUploads, WithPagination;

    #[Url(as: 'tab')]
    public string $tab = 'matrix'; // dashboard, catalog, by_name, matrix, availability, assignments, recurrent, schedule, pivot

    #[Url(as: 'd')]
    public string $activeDate = '';

    #[Url(as: 'search')]
    public string $search = '';

    #[Url(as: 'station')]
    public string $stationFilter = '';

    #[Url(as: 'division')]
    public string $divisionFilter = '';

    #[Url(as: 'company')]
    public string $companyFilter = '';

    #[Url(as: 'category')]
    public string $categoryFilter = '';

    #[Url(as: 'status')]
    public string $statusFilter = '';

    #[Url(as: 'urgency')]
    public string $urgencyFilter = '';

    #[Url(as: 'course')]
    public string $courseFilter = '';

    #[Url(as: 'phase')]
    public string $phaseFilter = '';

    #[Url]
    public int $perPage = 25;

    #[Url(as: 'view')]
    public string $viewMode = 'per_employee'; // 'per_employee' or 'all_records'

    #[Url(as: 'asg_view')]
    public string $assignmentView = 'cards'; // 'cards' or 'table'

    #[Url(as: 'batch_st')]
    public string $batchStatusFilter = ''; // '', 'pending', 'approved', 'needs_ok', 'completed'

    public ?string $expandedNik = null;

    // Transcript Detail Modal
    public bool $isDetailOpen = false;

    public ?string $selectedEmployeeNik = null;

    public ?string $selectedEmployeeName = null;

    public ?string $selectedEmployeeStation = null;

    public ?string $selectedEmployeeJob = null;

    public ?string $selectedEmployeeCompany = null;

    /** @var array<string, array<int, array<string, mixed>>> */
    public array $employeeTrainingsGrouped = [];

    /** @var array<int, array<string, mixed>> */
    public array $employeeTrainingHistories = [];

    // Import Modal
    public bool $isImportOpen = false;

    public $importFile = null;

    public ?array $importResult = null;

    // Quick Schedule TR Modal (1-Click Prediction + Multi-Employee + Anti-Overlap)
    public bool $isQuickScheduleOpen = false;

    public string $quickNik = '';

    /** @var array<int, string> */
    public array $quickSelectedNiks = [];

    public string $quickEmpSearch = '';

    public string $quickEmployeeName = '';

    public string $quickEmployeeStation = '';

    public ?int $quickCourseId = null;

    public ?int $quickSessionId = null;

    public string $quickStartDate = '';

    public string $quickEndDate = '';

    public string $quickStartTime = '08:00';

    public string $quickEndTime = '16:00';

    public string $quickExpiryDate = '';

    public string $quickTitle = '';

    public string $quickLocation = '';

    public string $quickNotes = '';

    public string $quickOverrideReason = '';

    /** @var array<int, array<string, mixed>> */
    public array $quickOpenSessions = [];

    /** @var array<int, array<string, mixed>> */
    public array $quickSuggestedWindows = [];

    /** @var array<int, array<string, mixed>> */
    public array $quickCandidateList = [];

    /** @var array<string, int> */
    public array $quickMonthlyForecast = [];

    // Course Configuration Modal ("Training Types" rule editor)
    public bool $isCourseModalOpen = false;

    public ?int $editingCourseId = null;

    public string $courseCode = '';

    public string $courseName = '';

    public string $courseCategory = 'Mandatory Training';

    public bool $courseIsMandatory = true;

    public bool $courseIsRecurrent = false;

    public ?int $courseValidityMonths = 24;

    public ?int $courseAasValidityMonths = null;

    public int $courseRenewalLeadMonths = 3;

    public int $courseDurationDays = 2;

    public ?int $courseCadenceMonths = 3;

    public int $courseBatchCapacity = 20;

    public int $courseMaxStation = 2;

    public int $courseMinActivePct = 75;

    public string $courseIncompatibleCodes = '';

    // Training Session / Slot Modal
    public bool $isSessionModalOpen = false;

    #[Locked]
    public ?int $editingSessionId = null;

    public ?int $sessionCourseId = null;

    public string $sessionTitle = '';

    public string $sessionProvider = 'Internal BAT';

    public string $sessionDeliveryMode = 'classroom';

    public string $sessionHostStation = 'ALL';

    public string $sessionLocation = 'Batam';

    public string $sessionStartDate = '';

    public string $sessionEndDate = '';

    public string $sessionStartTime = '08:00';

    public string $sessionEndTime = '16:00';

    public int $sessionCapacity = 20;

    public string $sessionStatus = 'planned';

    public string $sessionNotes = '';

    // Balanced Wave Planner Modal
    public bool $isWaveModalOpen = false;

    public ?int $waveCourseId = null;

    public string $waveCourseName = '';

    public string $wavePreferredStart = '';

    /** @var array<int, array<string, mixed>> */
    public array $plannedWaves = [];

    // Timeline anchor date on Availability tab
    public string $timelineStartDate = '';

    // Certificate Update Modal (direct inline renewal / correction)
    public bool $isCertEditOpen = false;

    public bool $allowManualCertDates = false;

    #[Locked]
    public ?int $editingCertId = null;

    public string $certEmployeeNik = '';

    public string $certEmployeeName = '';

    public ?int $certCourseId = null;

    public string $certCourseName = '';

    public ?string $certCourseDate = null;

    public ?string $certLastRecurrentDate = null;

    public ?string $certExpiryDate = null;

    public string $certStatus = 'valid';

    public ?string $certNotes = null;

    public $certFile = null;

    public ?string $existingCertFile = null;

    // Batch Completion Attendance Checklist Modal
    public bool $isCompleteSessionModalOpen = false;

    public ?int $completingSessionId = null;

    public string $completingSessionTitle = '';

    public string $completingSessionDate = '';

    /** @var array<int, array{nik: string, name: string, station: string, request_no: string}> */
    public array $completingAttendees = [];

    /** @var array<int, string> */
    public array $selectedAttendeeNiks = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->canAny(['hr.view', 'workforce.request', 'workforce.approve', 'registry.training.view']), 403);

        if (! app()->runningUnitTests() && EmployeeTraining::count() === 0) {
            try {
                if (Employee::withTrashed()->count() < 50) {
                    app(\Database\Seeders\InitialEmployeesSeeder::class)->run();
                }
                app(\Database\Seeders\InitialTrainingsSeeder::class)->run();
            } catch (\Throwable) {
                // Keep page available if auto-seeding encounters a transient issue.
            }
        }

        if ($this->activeDate === '') {
            $today = now()->toDateString();
            $hasToday = RosterEntry::whereDate('work_date', $today)->exists();
            $latest = $hasToday ? $today : RosterEntry::max('work_date');
            $this->activeDate = $latest ? Carbon::parse($latest)->toDateString() : $today;
        }

        if ($this->timelineStartDate === '') {
            $this->timelineStartDate = today()->toDateString();
        }

        if ($scopedDiv = $this->scopedDivisionId()) {
            $this->divisionFilter = (string) $scopedDiv;
        }

        $this->reqModuleType = RosterScheduleRequest::MODULE_TRAINING;
        $this->autoGroupOrphanRequests();
    }

    public function syncInitialTrainings(): void
    {
        abort_unless(auth()->user()?->can('hr.manage'), 403);

        $beforeCourses = TrainingCourse::count();
        $beforeTrainings = EmployeeTraining::count();
        $beforeHistories = EmployeeTrainingHistory::count();

        if (Employee::withTrashed()->count() < 50) {
            app(\Database\Seeders\InitialEmployeesSeeder::class)->run();
        }
        app(\Database\Seeders\InitialTrainingsSeeder::class)->run();

        $afterCourses = TrainingCourse::count();
        $afterTrainings = EmployeeTraining::count();
        $afterHistories = EmployeeTrainingHistory::count();

        $addedTrainings = max(0, $afterTrainings - $beforeTrainings);
        $addedCourses = max(0, $afterCourses - $beforeCourses);
        $addedHistories = max(0, $afterHistories - $beforeHistories);

        $this->cachedTrainingScope = null;
        $this->resetPage();

        $msg = $addedTrainings > 0 || $addedCourses > 0 || $addedHistories > 0
            ? "Berhasil menarik {$addedCourses} kursus, {$addedTrainings} data training, dan {$addedHistories} riwayat. Total data training: {$afterTrainings}."
            : "Data training sudah sinkron. Total data training: {$afterTrainings}.";

        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
        session()->flash('success', $msg);
    }

    private function scopedDivisionId(): ?int
    {
        $user = auth()->user();
        if (! $user || $user->can('hr.view_all') || $user->division_id === null) {
            return null;
        }

        return (int) $user->division_id;
    }

    /** @var array{has_unlinked: bool, separated_ids: array<int, int>, separated_niks: array<int, string>, division_maps: array<int, array{ids: array<int, int>, niks: array<int, string>}>}|null */
    private ?array $cachedTrainingScope = null;

    /** @return array{has_unlinked: bool, separated_ids: array<int, int>, separated_niks: array<int, string>, division_maps: array<int, array{ids: array<int, int>, niks: array<int, string>}>} */
    private function trainingScopeContext(): array
    {
        if ($this->cachedTrainingScope !== null) {
            return $this->cachedTrainingScope;
        }

        $hasUnlinked = DB::table('employee_trainings')->whereNull('employee_id')->exists();
        $separatedIds = [];
        $separatedNiks = [];
        $divisionMaps = [];

        $emps = DB::table('employees')
            ->whereNull('deleted_at')
            ->get(['id', 'nik', 'division_id', 'status', 'resign_date']);

        foreach ($emps as $emp) {
            $id = (int) $emp->id;
            $nikUp = strtoupper(trim((string) ($emp->nik ?? '')));
            $statusLow = strtolower(trim((string) ($emp->status ?? 'aktif')));
            $isSeparated = $emp->resign_date !== null || in_array($statusLow, ['resign', 'nonaktif'], true);

            if ($isSeparated) {
                $separatedIds[] = $id;
                if ($nikUp !== '') {
                    $separatedNiks[] = $nikUp;
                }
            }

            if ($emp->division_id !== null) {
                $divId = (int) $emp->division_id;
                $divisionMaps[$divId]['ids'][] = $id;
                if ($nikUp !== '') {
                    $divisionMaps[$divId]['niks'][] = $nikUp;
                }
            }
        }

        return $this->cachedTrainingScope = [
            'has_unlinked' => $hasUnlinked,
            'separated_ids' => $separatedIds,
            'separated_niks' => array_values(array_unique($separatedNiks)),
            'division_maps' => $divisionMaps,
        ];
    }

    private function applyTrainingDivisionScope($query, ?int $scopedDivId, string $tablePrefix = ''): void
    {
        if ($scopedDivId === null) {
            return;
        }

        $ctx = $this->trainingScopeContext();
        $div = $ctx['division_maps'][$scopedDivId] ?? ['ids' => [], 'niks' => []];
        $empIds = $div['ids'];
        $niks = array_values(array_unique($div['niks']));

        if ($empIds === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $empCol = $tablePrefix.'employee_id';
        $nikCol = $tablePrefix.'employee_nik';

        if (! $ctx['has_unlinked']) {
            if (count($empIds) <= 450) {
                $query->whereIn($empCol, $empIds);
            } else {
                $query->where(function ($sub) use ($empCol, $empIds): void {
                    foreach (array_chunk($empIds, 450) as $chunk) {
                        $sub->orWhereIn($empCol, $chunk);
                    }
                });
            }

            return;
        }

        $query->where(function ($sub) use ($empCol, $nikCol, $empIds, $niks): void {
            foreach (array_chunk($empIds, 450) as $chunk) {
                $sub->orWhereIn($empCol, $chunk);
            }
            if ($niks !== []) {
                $sub->orWhere(function ($unlinked) use ($empCol, $nikCol, $niks): void {
                    $unlinked->whereNull($empCol)->where(function ($nikGroup) use ($nikCol, $niks): void {
                        foreach (array_chunk($niks, 450) as $chunk) {
                            $nikGroup->orWhereIn(DB::raw('UPPER(TRIM('.$nikCol.'))'), $chunk);
                        }
                    });
                });
            }
        });
    }

    private function applyActiveEmployeeScope($query, string $tablePrefix = ''): void
    {
        $ctx = $this->trainingScopeContext();
        $sepIds = $ctx['separated_ids'];
        $sepNiks = $ctx['separated_niks'];

        if ($sepIds === []) {
            return;
        }

        $empCol = $tablePrefix.'employee_id';
        $nikCol = $tablePrefix.'employee_nik';

        if (! $ctx['has_unlinked']) {
            foreach (array_chunk($sepIds, 450) as $chunk) {
                $query->whereNotIn($empCol, $chunk);
            }

            return;
        }

        $query->where(function ($sub) use ($empCol, $nikCol, $sepIds, $sepNiks): void {
            $sub->where(function ($linked) use ($empCol, $sepIds): void {
                $linked->whereNotNull($empCol);
                foreach (array_chunk($sepIds, 450) as $chunk) {
                    $linked->whereNotIn($empCol, $chunk);
                }
            })->orWhere(function ($unlinked) use ($empCol, $nikCol, $sepNiks): void {
                $unlinked->whereNull($empCol);
                foreach (array_chunk($sepNiks, 450) as $chunk) {
                    $unlinked->whereNotIn(DB::raw('UPPER(TRIM('.$nikCol.'))'), $chunk);
                }
            });
        });
    }

    protected function defaultWorkforceModuleType(): string
    {
        return RosterScheduleRequest::MODULE_TRAINING;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStationFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDivisionFilter(): void
    {
        if ($scoped = $this->scopedDivisionId()) {
            $this->divisionFilter = (string) $scoped;
        }
        $this->resetPage();
    }

    public function setDivision(string $divisionId): void
    {
        if ($scoped = $this->scopedDivisionId()) {
            $this->divisionFilter = (string) $scoped;
            $this->resetPage();

            return;
        }

        if ($divisionId !== '' && ! is_numeric($divisionId)) {
            $resolved = Division::where('name', $divisionId)->value('id');
            $this->divisionFilter = $resolved ? (string) $resolved : '';
        } else {
            $this->divisionFilter = $divisionId;
        }
        $this->resetPage();
    }

    public function setStation(string $station): void
    {
        $this->stationFilter = $station;
        $this->resetPage();
    }

    public function updatingCompanyFilter(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->courseFilter = '';
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingUrgencyFilter(): void
    {
        $this->resetPage();
    }

    public function setUrgencyFilter(string $tier): void
    {
        $this->urgencyFilter = $tier;
        $this->resetPage();
    }

    public function selectUrgencyCard(string $tier): void
    {
        $this->urgencyFilter = $this->urgencyFilter === $tier ? '' : $tier;
        if ($this->urgencyFilter !== '' && ! in_array($this->tab, ['matrix', 'by_name', 'recurrent'], true)) {
            $this->tab = 'by_name';
        }
        $this->resetPage();
    }

    public function updatingCourseFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPhaseFilter(): void
    {
        $this->resetPage();
    }

    public function setPhaseFilter(string $phase): void
    {
        $this->phaseFilter = $phase;
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $perPage = (int) $this->perPage;
        $this->perPage = in_array($perPage, [15, 25, 50, 100, 1000], true) ? $perPage : 25;
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $allowed = ['dashboard', 'catalog', 'by_name', 'matrix', 'availability', 'assignments', 'recurrent', 'schedule', 'pivot'];
        $this->tab = in_array($tab, $allowed, true) ? $tab : 'matrix';
        $this->resetPage();
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = in_array($mode, ['per_employee', 'all_records'], true) ? $mode : 'per_employee';
        $this->resetPage();
    }

    public function setAssignmentView(string $view): void
    {
        $this->assignmentView = in_array($view, ['cards', 'table'], true) ? $view : 'cards';
    }

    public function setBatchStatusFilter(string $status): void
    {
        $this->batchStatusFilter = in_array($status, ['pending', 'approved', 'needs_ok', 'completed'], true) ? $status : '';
    }

    public function toggleExpandNik(string $nik): void
    {
        $clean = strtoupper(trim($nik));
        $this->expandedNik = ($this->expandedNik === $clean) ? null : $clean;
    }

    public function setCategory(string $category): void
    {
        $this->categoryFilter = $category;
        $this->courseFilter = '';
        $this->resetPage();
    }

    public function filterByCourse(string $courseName, string $targetTab = 'matrix'): void
    {
        $this->courseFilter = $courseName;
        $this->setTab($targetTab);
    }

    public function filterByCourseId(int $courseId, string $targetTab = 'matrix'): void
    {
        $course = TrainingCourse::find($courseId);
        if (! $course) {
            return;
        }

        $this->filterByCourse($course->name, $targetTab);
    }

    public function openDetail(string $nik): void
    {
        $cleanNik = strtoupper(trim($nik));
        $scopedDivId = $this->scopedDivisionId();
        $recordsQuery = EmployeeTraining::whereRaw('UPPER(employee_nik) = ?', [$cleanNik]);
        $this->applyTrainingDivisionScope($recordsQuery, $scopedDivId);
        $records = $recordsQuery->orderBy('category')->orderBy('course_name')->get();
        if ($records->isEmpty()) {
            return;
        }

        $first = $records->first();
        $emp = Employee::whereRaw('UPPER(nik) = ?', [$cleanNik])->first();
        $this->selectedEmployeeNik = $first->employee_nik ?: $cleanNik;
        $this->selectedEmployeeName = $first->employee_name;
        $this->selectedEmployeeStation = $first->station;
        $this->selectedEmployeeJob = $first->job_title;
        $this->selectedEmployeeCompany = $first->company ?: $emp?->resolvedCompany();

        $histories = EmployeeTrainingHistory::query()
            ->whereRaw('UPPER(employee_nik) = ?', [$cleanNik])
            ->orderByDesc('completed_at')
            ->orderByDesc('sequence_no')
            ->get();

        $this->employeeTrainingHistories = $histories->map(static fn (EmployeeTrainingHistory $h): array => [
            'id' => $h->id,
            'course_name' => $h->course_name,
            'phase' => $h->phase,
            'sequence_no' => $h->sequence_no,
            'completed_at' => $h->completed_at?->format('d M Y'),
            'expiry_date' => $h->expiry_date?->format('d M Y'),
            'company' => $h->company,
            'notes' => $h->notes,
        ])->all();

        $grouped = [];
        foreach ($records as $rec) {
            $cat = $rec->category ?: 'Other';
            if (! isset($grouped[$cat])) {
                $grouped[$cat] = [];
            }
            $tier = $rec->attentionTier();
            $daysRem = $rec->daysRemaining();
            $grouped[$cat][] = [
                'id' => $rec->id,
                'training_course_id' => $rec->training_course_id,
                'course_name' => $rec->course_name,
                'phase' => $rec->phaseLabel(),
                'completion_count' => max(1, (int) $rec->completion_count),
                'course_date' => $rec->course_date ? $rec->course_date->format('d/m/Y') : null,
                'last_recurrent_date' => $rec->last_recurrent_date ? $rec->last_recurrent_date->format('d/m/Y') : null,
                'expiry_date' => $rec->expiry_date ? $rec->expiry_date->format('d/m/Y') : null,
                'target_next_date' => $rec->target_next_date ? $rec->target_next_date->format('d/m/Y') : null,
                'status' => $rec->status,
                'tier' => $tier,
                'tier_meta' => ExpiryStatus::tierMeta($tier, $daysRem),
                'schedule_status' => $rec->schedule_status,
                'raw_value' => $rec->raw_value,
                'certificate_file' => $rec->certificate_file,
            ];
        }

        $this->employeeTrainingsGrouped = $grouped;
        $this->isDetailOpen = true;
    }

    public function openEditCertModal(int $id): void
    {
        abort_unless(auth()->user()?->canAny(['hr.manage', 'workforce.approve']), 403);

        $scopedDivId = $this->scopedDivisionId();
        $q = EmployeeTraining::query()->where('id', $id);
        $this->applyTrainingDivisionScope($q, $scopedDivId);
        $rec = $q->firstOrFail();

        $this->allowManualCertDates = false;
        $this->editingCertId = $rec->id;
        $this->certEmployeeNik = (string) $rec->employee_nik;
        $this->certEmployeeName = (string) $rec->employee_name;
        $this->certCourseId = $rec->training_course_id;
        $this->certCourseName = (string) $rec->course_name;
        $this->certCourseDate = $rec->course_date?->toDateString();
        $this->certLastRecurrentDate = $rec->last_recurrent_date?->toDateString() ?: $rec->course_date?->toDateString();
        $this->certExpiryDate = $rec->expiry_date?->toDateString();
        $this->certStatus = (string) ($rec->status ?: 'valid');
        $this->certNotes = $rec->notes;
        $this->existingCertFile = $rec->certificate_file;
        $this->certFile = null;
        $this->resetErrorBag();
        $this->isCertEditOpen = true;
    }

    public function updatedCertCourseDate(): void
    {
        if ($this->certCourseDate) {
            $this->certLastRecurrentDate = $this->certCourseDate;
            $this->recomputeCertExpiry();
        }
    }

    public function updatedCertLastRecurrentDate(): void
    {
        $this->recomputeCertExpiry();
    }

    private function resolveCourseValidityMonths(?TrainingCourse $course, ?string $courseName, ?string $company): int
    {
        $months = $course?->validityMonthsForCompany($company);
        if ($months && $months > 0) {
            return (int) $months;
        }

        $default = TrainingCourse::defaultValidityForName($course?->name ?: $courseName, $company);
        if ($default && $default > 0) {
            return (int) $default;
        }

        if ($course?->aas_validity_months && (int) $course->aas_validity_months > 0) {
            return (int) $course->aas_validity_months;
        }
        if ($course?->validity_months && (int) $course->validity_months > 0) {
            return (int) $course->validity_months;
        }

        if ($this->editingCertId) {
            $existing = EmployeeTraining::find($this->editingCertId);
            if ($existing && $existing->expiry_date) {
                $base = $existing->last_recurrent_date ?: $existing->course_date;
                if ($base) {
                    $diffMonths = (int) round($base->diffInMonths($existing->expiry_date));
                    if ($diffMonths > 0) {
                        return $diffMonths;
                    }
                }
            }
        }

        if ($course && ! $course->is_recurrent && ! $course->validity_months && ! $course->aas_validity_months) {
            return 0;
        }

        return 24;
    }

    private function recomputeCertExpiry(): void
    {
        $course = $this->certCourseId
            ? TrainingCourse::find($this->certCourseId)
            : TrainingCourse::where('name', $this->certCourseName)->first();

        $rec = $this->editingCertId ? EmployeeTraining::find($this->editingCertId) : null;
        $emp = $this->certEmployeeNik !== ''
            ? Employee::whereRaw('UPPER(nik) = ?', [strtoupper(trim($this->certEmployeeNik))])->first()
            : null;
        $company = TrainingCourse::normalizeCompanyCode($rec?->company) ?? $emp?->resolvedCompany();

        $base = $this->certLastRecurrentDate ?: $this->certCourseDate;
        if (! $base) {
            return;
        }

        $months = $this->resolveCourseValidityMonths($course, $this->certCourseName, $company);
        if ($months > 0) {
            $exp = Carbon::parse($base)->copy()->addMonthsNoOverflow($months);
            $this->certExpiryDate = $exp->toDateString();

            if ($exp->isFuture()) {
                $daysRem = Carbon::now()->startOfDay()->diffInDays($exp->copy()->startOfDay(), false);
                if ($daysRem > 90 || in_array($this->certStatus, ['expiring_soon', 'expired', 'scheduled', 'unscheduled'], true)) {
                    $this->certStatus = 'valid';
                }
            }
        } elseif ($months === 0) {
            $this->certExpiryDate = null;
            $this->certStatus = 'valid';
        }
    }

    public function saveCertUpdate(): void
    {
        abort_unless(auth()->user()?->canAny(['hr.manage', 'workforce.approve']), 403);

        $this->validate([
            'certCourseDate' => ['nullable', 'date'],
            'certLastRecurrentDate' => ['nullable', 'date'],
            'certExpiryDate' => ['nullable', 'date'],
            'certStatus' => ['required', Rule::in(['valid', 'expiring_soon', 'expired', 'scheduled', 'unscheduled'])],
            'certNotes' => ['nullable', 'string', 'max:1000'],
            'certFile' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $scopedDivId = $this->scopedDivisionId();
        $q = EmployeeTraining::query()->where('id', (int) $this->editingCertId);
        $this->applyTrainingDivisionScope($q, $scopedDivId);
        $rec = $q->firstOrFail();

        $course = $rec->training_course_id
            ? TrainingCourse::find($rec->training_course_id)
            : TrainingCourse::where('name', $rec->course_name)->first();

        $emp = Employee::whereRaw('UPPER(nik) = ?', [strtoupper(trim((string) $rec->employee_nik))])->first();
        $company = TrainingCourse::normalizeCompanyCode($rec->company) ?? $emp?->resolvedCompany();

        $expiry = $this->certExpiryDate ? Carbon::parse($this->certExpiryDate)->startOfDay() : null;
        if (! $expiry && $course && $course->is_recurrent) {
            $base = $this->certLastRecurrentDate ?: $this->certCourseDate;
            if ($base) {
                $expiry = $course->computeExpiryDate(Carbon::parse($base), $company)?->startOfDay();
            }
        }

        $leadMonths = max(1, (int) ($course?->renewal_lead_months ?: 3));
        $targetNext = $expiry ? $expiry->copy()->subMonthsNoOverflow($leadMonths) : null;

        $status = $this->certStatus;
        if ($expiry && in_array($status, ['valid', 'expiring_soon', 'expired'], true)) {
            $todayStr = today()->toDateString();
            $soonStr = today()->addMonthsNoOverflow(max(3, $leadMonths))->toDateString();
            $expStr = $expiry->toDateString();
            $status = match (true) {
                $expStr < $todayStr => 'expired',
                $expStr <= $soonStr => 'expiring_soon',
                default => 'valid',
            };
        }

        $prevRecDate = $rec->last_recurrent_date?->toDateString();
        $prevCourseDate = $rec->course_date?->toDateString();
        $newRecDate = $this->certLastRecurrentDate ?: null;
        $newCourseDate = $this->certCourseDate ?: null;
        $dateChanged = ($newRecDate !== $prevRecDate && $newRecDate !== null) || ($newCourseDate !== $prevCourseDate && $newCourseDate !== null);

        $isRecPhase = ($newRecDate !== null && $newCourseDate !== null && $newRecDate > $newCourseDate)
            || ($newRecDate !== null && $newRecDate !== $prevRecDate)
            || (int) $rec->completion_count >= 2;
        $phase = $isRecPhase ? EmployeeTraining::PHASE_RECURRENT : EmployeeTraining::PHASE_INITIAL;
        $completionCount = $dateChanged
            ? ($isRecPhase ? max(1, (int) $rec->completion_count) + 1 : max(1, (int) $rec->completion_count))
            : max(1, (int) $rec->completion_count);

        $payload = [
            'training_course_id' => $course?->id ?? $rec->training_course_id,
            'company' => $company,
            'phase' => $phase,
            'completion_count' => $completionCount,
            'course_date' => $newCourseDate,
            'last_recurrent_date' => $newRecDate,
            'expiry_date' => $expiry?->toDateString(),
            'target_next_date' => $targetNext?->toDateString(),
            'status' => $status,
            'notes' => $this->certNotes !== null && trim($this->certNotes) !== '' ? trim($this->certNotes) : null,
        ];

        if ($this->certFile) {
            if ($rec->certificate_file) {
                Storage::disk('public')->delete($rec->certificate_file);
            }
            $payload['certificate_file'] = $this->certFile->store('training_certificates', 'public');
        }

        if ($status === 'valid' && $this->certLastRecurrentDate) {
            $payload['schedule_status'] = null;
        }

        $rec->update($payload);

        if ($dateChanged) {
            EmployeeTrainingHistory::create([
                'employee_training_id' => $rec->id,
                'employee_id' => $rec->employee_id ?? $emp?->id,
                'employee_nik' => $rec->employee_nik,
                'training_course_id' => $rec->training_course_id,
                'company' => $company,
                'course_name' => $rec->course_name,
                'phase' => $phase,
                'sequence_no' => $completionCount,
                'completed_at' => $newRecDate ?: $newCourseDate,
                'expiry_date' => $expiry?->toDateString(),
                'notes' => $payload['notes'],
            ]);
        }
        $nik = $rec->employee_nik;
        $courseName = $rec->course_name;

        $syncDate = $this->certLastRecurrentDate ?: $this->certCourseDate;
        $syncedRosterCount = 0;
        if ($nik && $syncDate) {
            $syncedRosterCount = app(RosterManpowerService::class)->syncDirectDutyToRoster(
                (string) $nik,
                (string) $syncDate,
                (string) $syncDate,
                'TR',
                "Training: {$courseName}"
            );
        }

        $this->closeEditCertModal();
        if ($this->isDetailOpen && $this->selectedEmployeeNik) {
            $this->openDetail($this->selectedEmployeeNik);
        }

        $msg = "Updated training certificate {$courseName} for {$nik}.";
        if ($syncedRosterCount > 0) {
            $msg .= " Synced {$syncedRosterCount} Roster entry to TR on {$syncDate}.";
        }
        session()->flash('success', $msg);
    }

    public function closeEditCertModal(): void
    {
        $this->isCertEditOpen = false;
        $this->allowManualCertDates = false;
        $this->editingCertId = null;
        $this->certFile = null;
        $this->existingCertFile = null;
        $this->resetErrorBag();
    }

    public function removeCertificateFile(int $id): void
    {
        abort_unless(auth()->user()?->canAny(['hr.manage', 'workforce.approve']), 403);
        $rec = EmployeeTraining::findOrFail($id);
        if ($rec->certificate_file) {
            Storage::disk('public')->delete($rec->certificate_file);
            $rec->update(['certificate_file' => null]);
        }
        $this->existingCertFile = null;
        $this->certFile = null;
        session()->flash('success', 'Certificate file removed successfully.');
    }

    public function closeDetail(): void
    {
        $this->isDetailOpen = false;
        $this->selectedEmployeeNik = null;
        $this->employeeTrainingsGrouped = [];
        $this->employeeTrainingHistories = [];
    }

    public function launchQuickScheduleFromDetail(string $nik, ?int $courseId = null): void
    {
        $this->closeDetail();
        $this->openQuickSchedule($nik, $courseId);
    }

    // =========================================================================
    // 1-Click Quick Schedule TR (With Slot Matching & Anti-Overlap Preview)
    // =========================================================================

    public function toggleQuickNik(string $nik): void
    {
        $clean = strtoupper(trim($nik));
        if ($clean === '') {
            return;
        }
        if (in_array($clean, $this->quickSelectedNiks, true)) {
            $this->quickSelectedNiks = array_values(array_diff($this->quickSelectedNiks, [$clean]));
        } else {
            $this->quickSelectedNiks[] = $clean;
        }
        $this->quickNik = $this->quickSelectedNiks[0] ?? '';
    }

    public function selectTopQuickCandidates(int $limit = 5): void
    {
        $limit = max(1, min(25, $limit));
        $picked = [];
        foreach ($this->quickCandidateList as $cand) {
            $picked[] = strtoupper(trim((string) $cand['nik']));
            if (count($picked) >= $limit) {
                break;
            }
        }
        $this->quickSelectedNiks = array_values(array_unique($picked));
        $this->quickNik = $this->quickSelectedNiks[0] ?? $this->quickNik;
    }

    public function clearQuickSelectedNiks(): void
    {
        $this->quickSelectedNiks = [];
        $this->quickNik = '';
    }

    protected function syncQuickExpiryDate(): void
    {
        if ($this->quickEndDate === '') {
            return;
        }
        try {
            $endCarbon = Carbon::parse($this->quickEndDate);
        } catch (\Throwable) {
            return;
        }
        $course = $this->quickCourseId ? TrainingCourse::find($this->quickCourseId) : null;
        $months = (int) ($course?->validity_months ?: (TrainingCourse::defaultValidityForName($this->quickTitle) ?: 24));
        $this->quickExpiryDate = $endCarbon->copy()->addMonthsNoOverflow($months)->toDateString();
    }

    public function updatedQuickStartDate(mixed $val): void
    {
        if ($this->quickStartDate !== '' && ($this->quickEndDate === '' || $this->quickEndDate < $this->quickStartDate)) {
            $this->quickEndDate = $this->quickStartDate;
        }
        $this->syncQuickExpiryDate();
    }

    public function updatedQuickEndDate(mixed $val): void
    {
        $this->syncQuickExpiryDate();
    }

    protected function loadQuickCandidates(?int $courseId): void
    {
        $scopedDivId = $this->scopedDivisionId();
        $staLimit = $this->workforceStationLimit() ?: ($this->stationFilter !== '' ? strtoupper(trim($this->stationFilter)) : null);
        $course = $courseId ? TrainingCourse::find($courseId) : null;
        $leadMonths = max(1, (int) ($course?->renewal_lead_months ?: 3));
        $today = today()->startOfDay();

        $q = EmployeeTraining::query()
            ->when($course, function ($sub) use ($course): void {
                $sub->where('training_course_id', $course->id)
                    ->orWhere('course_name', $course->name);
            })
            ->when($staLimit, fn ($sub) => $sub->whereRaw('UPPER(station) = ?', [$staLimit]))
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date')
            ->limit(80);

        $this->applyTrainingDivisionScope($q, $scopedDivId);
        $this->applyActiveEmployeeScope($q);

        $rows = $q->get(['employee_nik', 'employee_name', 'station', 'course_name', 'expiry_date', 'target_next_date', 'status']);
        $seen = [];
        $list = [];

        foreach ($rows as $r) {
            $n = strtoupper(trim((string) $r->employee_nik));
            if ($n === '' || isset($seen[$n])) {
                continue;
            }
            $seen[$n] = true;
            $expCarbon = $r->expiry_date ? Carbon::parse($r->expiry_date)->startOfDay() : null;
            $predCarbon = $r->target_next_date
                ? Carbon::parse($r->target_next_date)->startOfDay()
                : ($expCarbon ? $expCarbon->copy()->subMonthsNoOverflow($leadMonths) : null);

            $isDue = ($expCarbon && $expCarbon->lte($today->copy()->addMonthsNoOverflow(3))) || in_array($r->status, ['expired', 'expiring_soon', 'unscheduled'], true);

            $list[] = [
                'nik' => $n,
                'name' => $r->employee_name ?: $n,
                'station' => strtoupper(trim((string) ($r->station ?: 'CGK'))),
                'course_name' => $r->course_name,
                'expiry_date' => $expCarbon?->toDateString(),
                'expiry_label' => $expCarbon ? $expCarbon->format('d M Y') : 'Belum Ada',
                'predicted_label' => $predCarbon ? $predCarbon->format('d M Y') : 'Segera',
                'days_left' => $expCarbon ? (int) $today->diffInDays($expCarbon, false) : null,
                'is_due' => $isDue,
            ];
        }

        if (count($list) < 25) {
            $empQ = Employee::query()
                ->active()
                ->when($scopedDivId !== null, fn ($sub) => $sub->where('division_id', $scopedDivId))
                ->when($staLimit, fn ($sub) => $sub->whereRaw('UPPER(station) = ?', [$staLimit]))
                ->orderBy('name')
                ->limit(40)
                ->get(['nik', 'name', 'station']);

            foreach ($empQ as $e) {
                $n = strtoupper(trim((string) $e->nik));
                if ($n === '' || isset($seen[$n])) {
                    continue;
                }
                $seen[$n] = true;
                $list[] = [
                    'nik' => $n,
                    'name' => $e->name ?: $n,
                    'station' => strtoupper(trim((string) ($e->station ?: 'CGK'))),
                    'course_name' => $course?->name ?: '-',
                    'expiry_date' => null,
                    'expiry_label' => 'Belum Ada',
                    'predicted_label' => 'Initial / Baru',
                    'days_left' => null,
                    'is_due' => false,
                ];
            }
        }

        $this->quickCandidateList = $list;

        $monthlyMap = [];
        foreach ($list as $cand) {
            if (! empty($cand['expiry_date'])) {
                try {
                    $mKey = Carbon::parse($cand['expiry_date'])->format('M Y');
                    $monthlyMap[$mKey] = ($monthlyMap[$mKey] ?? 0) + 1;
                } catch (\Throwable) {
                }
            }
        }
        $this->quickMonthlyForecast = array_slice($monthlyMap, 0, 4, true);
    }

    public function openCourseSchedule(?int $courseId = null): void
    {
        abort_unless($this->canRequestWorkforce(), 403);

        $course = $courseId ? TrainingCourse::find($courseId) : TrainingCourse::where('is_active', true)->orderByDesc('is_recurrent')->orderBy('name')->first();
        $resolvedCourseId = $course?->id;

        $this->loadQuickCandidates($resolvedCourseId);

        if ($this->quickSelectedNiks === []) {
            $dueCandidates = array_values(array_filter($this->quickCandidateList, static fn (array $c): bool => ! empty($c['is_due'])));
            $source = $dueCandidates !== [] ? $dueCandidates : $this->quickCandidateList;
            $this->quickSelectedNiks = array_slice(array_column($source, 'nik'), 0, 5);
        }

        $firstNik = $this->quickSelectedNiks[0] ?? ($this->quickCandidateList[0]['nik'] ?? '');
        $this->openQuickSchedule($firstNik, $resolvedCourseId);
    }

    public function openQuickSchedule(string $nik = '', ?int $courseId = null): void
    {
        abort_unless($this->canRequestWorkforce(), 403);

        $cleanNik = strtoupper(trim($nik));
        $scopedDivId = $this->scopedDivisionId();

        if ($cleanNik === '' && $this->quickSelectedNiks !== []) {
            $cleanNik = strtoupper(trim((string) $this->quickSelectedNiks[0]));
        }

        $empRec = null;
        if ($cleanNik !== '') {
            $empQuery = EmployeeTraining::whereRaw('UPPER(employee_nik) = ?', [$cleanNik]);
            $this->applyTrainingDivisionScope($empQuery, $scopedDivId);
            $empRec = $empQuery->first();

            if ($scopedDivId !== null && ! $empRec) {
                abort_unless(
                    Employee::whereRaw('UPPER(nik) = ?', [$cleanNik])
                        ->where('division_id', $scopedDivId)
                        ->exists(),
                    403
                );
            }

            if (! in_array($cleanNik, $this->quickSelectedNiks, true)) {
                $this->quickSelectedNiks[] = $cleanNik;
            }
        }

        $course = $courseId ? TrainingCourse::find($courseId) : null;

        if (! $course && $cleanNik !== '') {
            $nearestQuery = EmployeeTraining::whereRaw('UPPER(employee_nik) = ?', [$cleanNik])
                ->whereNotNull('expiry_date')
                ->orderBy('expiry_date');
            $this->applyTrainingDivisionScope($nearestQuery, $scopedDivId);
            $nearest = $nearestQuery->first();
            if ($nearest?->training_course_id) {
                $course = TrainingCourse::find($nearest->training_course_id);
                $courseId = $course?->id;
            }
        }

        $this->loadQuickCandidates($courseId);

        if ($cleanNik === '' && $this->quickCandidateList !== []) {
            $cleanNik = $this->quickCandidateList[0]['nik'];
            $this->quickSelectedNiks = [$cleanNik];
        }

        $prediction = app(TrainingPredictionService::class);
        $rec = $cleanNik !== ''
            ? $prediction->recommendedSessionsForEmployee($cleanNik, $courseId)
            : ['open_sessions' => [], 'suggested_windows' => []];

        $defaultSession = collect($rec['open_sessions'])->firstWhere('conflict_free', true) ?? ($rec['open_sessions'][0] ?? null);
        $defaultWin = $rec['suggested_windows'][0] ?? null;

        $this->quickNik = $cleanNik;
        $this->quickEmpSearch = '';
        $this->quickEmployeeName = $empRec?->employee_name ?: $cleanNik;
        $this->quickEmployeeStation = strtoupper(trim((string) ($empRec?->station ?: ($this->stationFilter ?: 'CGK'))));
        $this->quickCourseId = $courseId;
        $this->quickOpenSessions = $rec['open_sessions'];
        $this->quickSuggestedWindows = $rec['suggested_windows'];

        if ($defaultSession) {
            $this->quickSessionId = (int) $defaultSession['id'];
            $this->quickStartDate = $defaultSession['start_date'];
            $this->quickEndDate = $defaultSession['end_date'];
            $this->quickTitle = $defaultSession['title'];
            $this->quickLocation = (string) ($defaultSession['location'] ?? '');
        } elseif ($defaultWin) {
            $this->quickSessionId = null;
            $this->quickStartDate = $defaultWin['start_date'];
            $this->quickEndDate = $defaultWin['end_date'];
            $this->quickTitle = $course ? $course->name.' Recurrent' : 'Scheduled Training';
            $this->quickLocation = $this->quickEmployeeStation;
        } else {
            $dur = max(1, (int) ($course?->typical_duration_days ?: 2));
            $start = today()->addDays(2)->toDateString();
            $this->quickSessionId = null;
            $this->quickStartDate = $start;
            $this->quickEndDate = Carbon::parse($start)->addDays($dur - 1)->toDateString();
            $this->quickTitle = $course ? $course->name : 'Scheduled Training';
            $this->quickLocation = $this->quickEmployeeStation;
        }

        $this->quickStartTime = '08:00';
        $this->quickEndTime = '16:00';
        $this->syncQuickExpiryDate();

        $this->quickNotes = '';
        $this->quickOverrideReason = '';
        $this->resetErrorBag();
        $this->isQuickScheduleOpen = true;
    }

    public function updatedQuickCourseId(mixed $val): void
    {
        if (! $this->isQuickScheduleOpen) {
            return;
        }
        $courseId = $val ? (int) $val : null;
        $course = $courseId ? TrainingCourse::find($courseId) : null;
        $this->loadQuickCandidates($courseId);

        $anchorNik = $this->quickNik !== '' ? $this->quickNik : ($this->quickSelectedNiks[0] ?? ($this->quickCandidateList[0]['nik'] ?? ''));
        $rec = $anchorNik !== ''
            ? app(TrainingPredictionService::class)->recommendedSessionsForEmployee($anchorNik, $courseId)
            : ['open_sessions' => [], 'suggested_windows' => []];
        $this->quickOpenSessions = $rec['open_sessions'];
        $this->quickSuggestedWindows = $rec['suggested_windows'];

        $defaultSession = collect($rec['open_sessions'])->firstWhere('conflict_free', true);
        if ($defaultSession) {
            $this->quickSessionId = (int) $defaultSession['id'];
            $this->quickStartDate = $defaultSession['start_date'];
            $this->quickEndDate = $defaultSession['end_date'];
            $this->quickTitle = $defaultSession['title'];
            $this->quickLocation = (string) ($defaultSession['location'] ?? '');
        } else {
            $this->quickSessionId = null;
            if ($course) {
                $this->quickTitle = $course->name;
            }
            if (! empty($rec['suggested_windows'][0])) {
                $this->quickStartDate = $rec['suggested_windows'][0]['start_date'];
                $this->quickEndDate = $rec['suggested_windows'][0]['end_date'];
            }
        }
        $this->syncQuickExpiryDate();
    }

    public function updatedQuickSessionId(mixed $val): void
    {
        if (! $val) {
            return;
        }
        $session = TrainingSession::with('course')->find((int) $val);
        if (! $session) {
            return;
        }
        $this->quickCourseId = $session->training_course_id;
        $this->quickStartDate = $session->start_date->toDateString();
        $this->quickEndDate = $session->end_date->toDateString();
        $this->quickStartTime = (string) ($session->start_time ?: '08:00');
        $this->quickEndTime = (string) ($session->end_time ?: '16:00');
        $this->quickTitle = $session->title;
        $this->quickLocation = (string) ($session->location ?? $this->quickLocation);
        $this->syncQuickExpiryDate();
    }

    public function pickSuggestedWindow(string $startDate, string $endDate): void
    {
        $this->quickSessionId = null;
        $this->quickStartDate = $startDate;
        $this->quickEndDate = $endDate;
        $this->syncQuickExpiryDate();
    }

    public function closeQuickSchedule(): void
    {
        $this->isQuickScheduleOpen = false;
        $this->resetErrorBag();
    }

    /**
     * @return array<string, mixed>
     */
    public function quickConflictPreview(): array
    {
        $niks = $this->quickSelectedNiks !== []
            ? $this->quickSelectedNiks
            : ($this->quickNik !== '' ? [$this->quickNik] : []);

        if (! $this->isQuickScheduleOpen || $niks === [] || $this->quickStartDate === '' || $this->quickEndDate === '') {
            return ['ok' => true, 'has_hard_block' => false, 'has_station_block' => false, 'hard_blocks' => [], 'cohort_warnings' => [], 'station_checks' => [], 'capacity_error' => null, 'summary_message' => null];
        }

        return app(TrainingConflictService::class)->assessCandidates(
            $niks,
            $this->quickStartDate,
            $this->quickEndDate,
            $this->quickCourseId,
            $this->quickSessionId
        );
    }

    public function submitQuickSchedule(RosterScheduleRequestService $service): void
    {
        abort_unless($this->canRequestWorkforce(), 403);

        $niks = array_values(array_unique(array_filter(array_map(
            static fn ($v): string => strtoupper(trim((string) $v)),
            $this->quickSelectedNiks !== [] ? $this->quickSelectedNiks : ($this->quickNik !== '' ? [$this->quickNik] : [])
        ))));

        if ($niks !== []) {
            $this->quickSelectedNiks = $niks;
            $this->quickNik = $niks[0];
        }

        $this->validate([
            'quickNik' => ['required', 'string'],
            'quickStartDate' => ['required', 'date'],
            'quickEndDate' => ['required', 'date', 'after_or_equal:quickStartDate'],
            'quickStartTime' => ['nullable', 'string', 'max:10'],
            'quickEndTime' => ['nullable', 'string', 'max:10'],
            'quickExpiryDate' => ['nullable', 'date'],
            'quickTitle' => ['required', 'string', 'max:255'],
        ]);

        $course = $this->quickCourseId ? TrainingCourse::find($this->quickCourseId) : null;

        if (! $this->quickSessionId) {
            if (! $course && $this->quickTitle !== '') {
                $course = TrainingCourse::whereRaw('UPPER(TRIM(name)) = ?', [strtoupper(trim($this->quickTitle))])->first();
                if (! $course) {
                    $course = TrainingCourse::create([
                        'name' => trim($this->quickTitle),
                        'category' => 'Mandatory Training',
                        'is_mandatory' => true,
                        'is_recurrent' => true,
                        'validity_months' => 24,
                    ]);
                }
            }

            $prefix = 'TR-BATCH-'.now()->format('Ym');
            $sessionSeq = TrainingSession::withTrashed()->where('session_code', 'like', $prefix.'-%')->count() + 1;
            $sessionCode = sprintf('%s-%04d', $prefix, $sessionSeq);

            $newSession = TrainingSession::create([
                'session_code' => $sessionCode,
                'training_course_id' => $course?->id ?? 1,
                'title' => $this->quickTitle,
                'provider' => 'Internal BAT / Training Dept',
                'delivery_mode' => 'classroom',
                'host_station' => count($niks) === 1 ? ($this->quickEmployeeStation ?: 'ALL') : 'ALL',
                'location' => $this->quickLocation !== '' ? $this->quickLocation : 'Training Room / Base',
                'start_date' => $this->quickStartDate,
                'end_date' => $this->quickEndDate,
                'start_time' => $this->quickStartTime !== '' ? $this->quickStartTime : '08:00',
                'end_time' => $this->quickEndTime !== '' ? $this->quickEndTime : '16:00',
                'capacity' => max(count($niks), 20),
                'status' => TrainingSession::STATUS_PLANNED,
                'created_by' => auth()->id(),
                'notes' => $this->quickNotes !== '' ? $this->quickNotes : null,
            ]);

            $this->quickSessionId = $newSession->id;
        }

        $createdList = $service->submitBatch($niks, [
            'module_type' => RosterScheduleRequest::MODULE_TRAINING,
            'station' => count($niks) === 1 ? ($this->quickEmployeeStation ?: null) : null,
            'start_date' => $this->quickStartDate,
            'end_date' => $this->quickEndDate,
            'start_time' => $this->quickStartTime !== '' ? $this->quickStartTime : '08:00',
            'end_time' => $this->quickEndTime !== '' ? $this->quickEndTime : '16:00',
            'certificate_expiry_date' => $this->quickExpiryDate !== '' ? $this->quickExpiryDate : null,
            'title' => $this->quickTitle,
            'category' => $course?->category ?: 'Mandatory Recurrent',
            'location' => $this->quickLocation !== '' ? $this->quickLocation : null,
            'notes' => $this->quickNotes !== '' ? $this->quickNotes : null,
            'training_course_id' => $this->quickCourseId ?? $course?->id,
            'training_session_id' => $this->quickSessionId,
            'conflict_override_reason' => $this->quickOverrideReason !== '' ? $this->quickOverrideReason : null,
        ], auth()->user());

        $this->isQuickScheduleOpen = false;
        $this->quickSelectedNiks = [];
        $count = count($createdList);
        $first = $createdList[0] ?? null;

        $this->setTab('assignments');

        if ($count === 1 && $first) {
            session()->flash('success', "Batch pengajuan training {$first->request_no} untuk {$first->employee_name} berhasil dikirim (Menunggu Approval). Membuka Jadwal Batch & Approval.");
        } else {
            session()->flash('success', "Batch training '{$this->quickTitle}' berhasil diajukan untuk {$count} peserta (Menunggu Approval). Membuka Jadwal Batch & Approval.");
        }
    }

    // =========================================================================
    // Training Types Configuration ("Jenis Training" Catalog)
    // =========================================================================

    public function openCreateCourseModal(): void
    {
        abort_unless(auth()->user()?->canAny(['hr.manage', 'workforce.approve']), 403);

        $this->editingCourseId = null;
        $this->courseCode = '';
        $this->courseName = '';
        $this->courseCategory = 'Mandatory Training';
        $this->courseIsMandatory = true;
        $this->courseIsRecurrent = true;
        $this->courseValidityMonths = 24;
        $this->courseAasValidityMonths = null;
        $this->courseRenewalLeadMonths = 3;
        $this->courseDurationDays = 2;
        $this->courseCadenceMonths = 3;
        $this->courseBatchCapacity = 20;
        $this->courseMaxStation = 2;
        $this->courseMinActivePct = 75;
        $this->courseIncompatibleCodes = '';
        $this->resetErrorBag();
        $this->isCourseModalOpen = true;
    }

    public function openCourseConfigModal(int $courseId): void
    {
        abort_unless(auth()->user()?->canAny(['hr.manage', 'workforce.approve']), 403);

        $course = TrainingCourse::findOrFail($courseId);
        $this->editingCourseId = $course->id;
        $this->courseCode = (string) ($course->code ?? '');
        $this->courseName = $course->name;
        $this->courseCategory = (string) ($course->category ?? 'Mandatory Training');
        $this->courseIsMandatory = (bool) $course->is_mandatory;
        $this->courseIsRecurrent = (bool) $course->is_recurrent;
        $this->courseValidityMonths = $course->validity_months;
        $this->courseAasValidityMonths = $course->aas_validity_months;
        $this->courseRenewalLeadMonths = max(1, (int) $course->renewal_lead_months);
        $this->courseDurationDays = max(1, (int) $course->typical_duration_days);
        $this->courseCadenceMonths = $course->typical_cadence_months;
        $this->courseBatchCapacity = max(2, (int) $course->default_batch_capacity);
        $this->courseMaxStation = max(1, (int) $course->max_concurrent_per_station);
        $this->courseMinActivePct = max(50, min(95, (int) $course->min_station_active_pct));
        $this->courseIncompatibleCodes = is_array($course->incompatible_course_codes)
            ? implode(', ', $course->incompatible_course_codes)
            : '';
        $this->resetErrorBag();
        $this->isCourseModalOpen = true;
    }

    public function closeCourseModal(): void
    {
        $this->isCourseModalOpen = false;
        $this->editingCourseId = null;
        $this->resetErrorBag();
    }

    public function saveCourseConfig(TrainingPredictionService $prediction, bool $recalculate = false): void
    {
        abort_unless(auth()->user()?->canAny(['hr.manage', 'workforce.approve']), 403);

        $this->courseCode = strtoupper(trim($this->courseCode));
        $this->courseName = trim($this->courseName);
        $isCreating = $this->editingCourseId === null;

        $rules = [
            'courseCode' => [
                'nullable',
                'string',
                'max:32',
                Rule::unique('training_courses', 'code')->ignore($this->editingCourseId),
            ],
            'courseCategory' => ['required', 'string', 'max:60'],
            'courseValidityMonths' => ['nullable', 'integer', 'min:1', 'max:120'],
            'courseAasValidityMonths' => ['nullable', 'integer', 'min:1', 'max:120'],
            'courseRenewalLeadMonths' => ['required', 'integer', 'min:1', 'max:12'],
            'courseDurationDays' => ['required', 'integer', 'min:1', 'max:30'],
            'courseBatchCapacity' => ['required', 'integer', 'min:2', 'max:200'],
            'courseMaxStation' => ['required', 'integer', 'min:1', 'max:20'],
            'courseMinActivePct' => ['required', 'integer', 'min:50', 'max:95'],
        ];

        if ($isCreating) {
            $rules['courseName'] = ['required', 'string', 'max:255', Rule::unique('training_courses', 'name')];
        }

        $this->validate($rules);

        $incompat = array_values(array_unique(array_filter(array_map(
            static fn ($v): string => strtoupper(trim($v)),
            explode(',', $this->courseIncompatibleCodes)
        ))));

        $payload = [
            'category' => trim($this->courseCategory),
            'is_mandatory' => $this->courseIsMandatory,
            'is_recurrent' => $this->courseIsRecurrent,
            'validity_months' => $this->courseIsRecurrent ? ($this->courseValidityMonths ?: 24) : null,
            'aas_validity_months' => $this->courseIsRecurrent && $this->courseAasValidityMonths ? $this->courseAasValidityMonths : null,
            'renewal_lead_months' => $this->courseRenewalLeadMonths,
            'typical_duration_days' => $this->courseDurationDays,
            'typical_cadence_months' => $this->courseIsRecurrent ? ($this->courseCadenceMonths ?: 3) : null,
            'default_batch_capacity' => $this->courseBatchCapacity,
            'max_concurrent_per_station' => $this->courseMaxStation,
            'min_station_active_pct' => $this->courseMinActivePct,
            'incompatible_course_codes' => $incompat ?: null,
        ];

        if ($isCreating) {
            $course = TrainingCourse::create(array_merge($payload, [
                'code' => $this->courseCode !== '' ? $this->courseCode : null,
                'name' => $this->courseName,
                'is_active' => true,
            ]));
            $msg = "Created training type {$course->name}.";
        } else {
            $course = TrainingCourse::findOrFail($this->editingCourseId);
            $course->update(array_merge($payload, [
                'code' => $this->courseCode !== '' ? $this->courseCode : $course->code,
            ]));
            $msg = "Updated training course rules for {$course->name}.";
        }

        if ($recalculate) {
            $res = $prediction->recalculateCourseExpiries($course->id, forceFromCourseDate: true);
            $msg .= " Recalculated {$res['updated']} employee records.";
        }

        $this->closeCourseModal();
        session()->flash('success', $msg);
    }

    public function recalculateCourse(int $courseId, TrainingPredictionService $prediction): void
    {
        abort_unless(auth()->user()?->canAny(['hr.manage', 'workforce.approve']), 403);
        $course = TrainingCourse::findOrFail($courseId);
        $res = $prediction->recalculateCourseExpiries($course->id, forceFromCourseDate: true);
        session()->flash('success', "Recalculated {$res['updated']} record(s) for {$course->name} ({$course->validitySummaryLabel()}).");
    }

    // =========================================================================
    // Training Sessions (Availability & Slots) + Balanced Wave Planner
    // =========================================================================

    public function openCreateSessionModal(?int $courseId = null, ?string $start = null, ?string $end = null): void
    {
        abort_unless(auth()->user()?->canAny(['hr.manage', 'workforce.request', 'workforce.approve']), 403);

        $course = $courseId ? TrainingCourse::find($courseId) : TrainingCourse::where('is_active', true)->orderBy('name')->first();
        $dur = max(1, (int) ($course?->typical_duration_days ?? 2));
        $startDate = $start ? Carbon::parse($start)->toDateString() : today()->addDays(7)->toDateString();
        $endDate = $end ? Carbon::parse($end)->toDateString() : Carbon::parse($startDate)->addDays($dur - 1)->toDateString();

        $this->editingSessionId = null;
        $this->sessionCourseId = $course?->id;
        $this->sessionTitle = $course ? $course->name.' Batch' : '';
        $this->sessionProvider = 'Internal BAT';
        $this->sessionDeliveryMode = 'classroom';
        $this->sessionHostStation = $this->stationFilter ?: ($this->workforceStationLimit() ?: 'ALL');
        $this->sessionLocation = $this->sessionHostStation === 'ALL' ? 'Batam Training Center' : $this->sessionHostStation;
        $this->sessionStartDate = $startDate;
        $this->sessionEndDate = $endDate;
        $this->sessionStartTime = '08:00';
        $this->sessionEndTime = '16:00';
        $this->sessionCapacity = max(2, (int) ($course?->default_batch_capacity ?? 20));
        $this->sessionStatus = TrainingSession::STATUS_OPEN;
        $this->sessionNotes = '';
        $this->resetErrorBag();
        $this->isSessionModalOpen = true;
    }

    public function openEditSessionModal(int $sessionId): void
    {
        abort_unless(auth()->user()?->canAny(['hr.manage', 'workforce.approve']), 403);

        $session = TrainingSession::findOrFail($sessionId);
        $this->editingSessionId = $session->id;
        $this->sessionCourseId = $session->training_course_id;
        $this->sessionTitle = $session->title;
        $this->sessionProvider = (string) ($session->provider ?? 'Internal BAT');
        $this->sessionDeliveryMode = (string) $session->delivery_mode;
        $this->sessionHostStation = (string) $session->host_station;
        $this->sessionLocation = (string) ($session->location ?? '');
        $this->sessionStartDate = $session->start_date->toDateString();
        $this->sessionEndDate = $session->end_date->toDateString();
        $this->sessionStartTime = (string) ($session->start_time ?: '08:00');
        $this->sessionEndTime = (string) ($session->end_time ?: '16:00');
        $this->sessionCapacity = (int) $session->capacity;
        $this->sessionStatus = (string) $session->status;
        $this->sessionNotes = (string) ($session->notes ?? '');
        $this->resetErrorBag();
        $this->isSessionModalOpen = true;
    }

    public function closeSessionModal(): void
    {
        $this->isSessionModalOpen = false;
        $this->editingSessionId = null;
        $this->resetErrorBag();
    }

    public function updatedSessionCourseId(mixed $val): void
    {
        if (! $val || $this->editingSessionId !== null) {
            return;
        }
        $course = TrainingCourse::find((int) $val);
        if (! $course) {
            return;
        }
        $this->sessionTitle = $course->name.' Batch';
        $this->sessionCapacity = max(2, (int) $course->default_batch_capacity);
        if ($this->sessionStartDate !== '') {
            $dur = max(1, (int) $course->typical_duration_days);
            $this->sessionEndDate = Carbon::parse($this->sessionStartDate)->addDays($dur - 1)->toDateString();
        }
    }

    public function saveTrainingSession(): void
    {
        abort_unless(auth()->user()?->canAny(['hr.manage', 'workforce.request', 'workforce.approve']), 403);

        $this->validate([
            'sessionCourseId' => ['required', 'integer', 'exists:training_courses,id'],
            'sessionTitle' => ['required', 'string', 'max:255'],
            'sessionDeliveryMode' => ['required', 'in:classroom,online,ojt,external'],
            'sessionHostStation' => ['required', 'string', 'max:20'],
            'sessionStartDate' => ['required', 'date'],
            'sessionEndDate' => ['required', 'date'],
            'sessionCapacity' => ['required', 'integer', 'min:1', 'max:200'],
            'sessionStatus' => ['required', 'in:planned,open,full,ongoing,completed,cancelled'],
        ]);

        $start = Carbon::parse($this->sessionStartDate)->toDateString();
        $end = Carbon::parse($this->sessionEndDate)->toDateString();
        if ($end < $start) {
            [$start, $end] = [$end, $start];
        }

        if ($this->editingSessionId) {
            $session = TrainingSession::findOrFail($this->editingSessionId);
            $session->update([
                'training_course_id' => $this->sessionCourseId,
                'title' => trim($this->sessionTitle),
                'provider' => $this->sessionProvider !== '' ? trim($this->sessionProvider) : null,
                'delivery_mode' => $this->sessionDeliveryMode,
                'host_station' => strtoupper(trim($this->sessionHostStation)),
                'location' => $this->sessionLocation !== '' ? trim($this->sessionLocation) : null,
                'start_date' => $start,
                'end_date' => $end,
                'start_time' => $this->sessionStartTime !== '' ? trim($this->sessionStartTime) : '08:00',
                'end_time' => $this->sessionEndTime !== '' ? trim($this->sessionEndTime) : '16:00',
                'capacity' => $this->sessionCapacity,
                'status' => $this->sessionStatus,
                'notes' => $this->sessionNotes !== '' ? trim($this->sessionNotes) : null,
            ]);
            session()->flash('success', "Training batch {$session->session_code} updated.");
        } else {
            $course = TrainingCourse::findOrFail($this->sessionCourseId);
            $codePrefix = strtoupper($course->code ?: 'TRG');
            $ym = Carbon::parse($start)->format('Ym');
            $seq = TrainingSession::where('session_code', 'like', "{$codePrefix}-{$ym}-%")->count() + 1;
            $sessionCode = sprintf('%s-%s-%02d', $codePrefix, $ym, $seq);
            while (TrainingSession::where('session_code', $sessionCode)->exists()) {
                $seq++;
                $sessionCode = sprintf('%s-%s-%02d', $codePrefix, $ym, $seq);
            }

            $session = TrainingSession::create([
                'session_code' => $sessionCode,
                'training_course_id' => $course->id,
                'title' => trim($this->sessionTitle),
                'provider' => $this->sessionProvider !== '' ? trim($this->sessionProvider) : null,
                'delivery_mode' => $this->sessionDeliveryMode,
                'host_station' => strtoupper(trim($this->sessionHostStation)),
                'location' => $this->sessionLocation !== '' ? trim($this->sessionLocation) : null,
                'start_date' => $start,
                'end_date' => $end,
                'start_time' => $this->sessionStartTime !== '' ? trim($this->sessionStartTime) : '08:00',
                'end_time' => $this->sessionEndTime !== '' ? trim($this->sessionEndTime) : '16:00',
                'capacity' => $this->sessionCapacity,
                'status' => $this->sessionStatus,
                'notes' => $this->sessionNotes !== '' ? trim($this->sessionNotes) : null,
                'created_by' => auth()->id(),
            ]);
            session()->flash('success', "Created open training batch {$session->session_code} ({$start} to {$end}).");
        }

        $this->closeSessionModal();
        $this->setTab('availability');
    }

    public function completeSession(int $sessionId, RosterScheduleRequestService $service): void
    {
        abort_unless(auth()->user()?->canAny(['hr.manage', 'workforce.approve']), 403);
        $session = TrainingSession::findOrFail($sessionId);
        $res = $service->completeTrainingSession($session);
        session()->flash('success', "Completed batch {$session->session_code}: synced {$res['completed_count']} employee certificate(s).");
    }

    public function openCompleteSessionModal(int $sessionId): void
    {
        abort_unless(auth()->user()?->canAny(['hr.manage', 'workforce.approve']), 403);

        $session = TrainingSession::findOrFail($sessionId);
        $reqs = RosterScheduleRequest::query()
            ->where('training_session_id', $session->id)
            ->where('status', RosterScheduleRequest::STATUS_APPROVED)
            ->orderBy('employee_name')
            ->get(['employee_nik', 'employee_name', 'station', 'request_no']);

        $this->completingSessionId = $session->id;
        $this->completingSessionTitle = "{$session->session_code} · {$session->title}";
        $this->completingSessionDate = $session->end_date->toDateString();
        $this->completingAttendees = $reqs->map(static fn (RosterScheduleRequest $r): array => [
            'nik' => strtoupper(trim((string) $r->employee_nik)),
            'name' => $r->employee_name,
            'station' => (string) ($r->station ?: '-'),
            'request_no' => $r->request_no,
        ])->all();
        $this->selectedAttendeeNiks = array_column($this->completingAttendees, 'nik');
        $this->resetErrorBag();
        $this->isCompleteSessionModalOpen = true;
    }

    public function toggleAttendeeNik(string $nik): void
    {
        $clean = strtoupper(trim($nik));
        if (in_array($clean, $this->selectedAttendeeNiks, true)) {
            $this->selectedAttendeeNiks = array_values(array_diff($this->selectedAttendeeNiks, [$clean]));
        } else {
            $this->selectedAttendeeNiks[] = $clean;
        }
    }

    public function confirmCompleteSession(RosterScheduleRequestService $service): void
    {
        abort_unless(auth()->user()?->canAny(['hr.manage', 'workforce.approve']), 403);

        $this->validate([
            'completingSessionId' => ['required', 'integer', 'exists:training_sessions,id'],
            'completingSessionDate' => ['required', 'date'],
        ]);

        $session = TrainingSession::findOrFail((int) $this->completingSessionId);
        $res = $service->completeTrainingSession(
            $session,
            $this->selectedAttendeeNiks,
            $this->completingSessionDate
        );

        $this->closeCompleteSessionModal();
        session()->flash('success', "Completed batch {$session->session_code}: renewed {$res['completed_count']} attendee certificate(s).");
    }

    public function closeCompleteSessionModal(): void
    {
        $this->isCompleteSessionModalOpen = false;
        $this->completingSessionId = null;
        $this->completingAttendees = [];
        $this->selectedAttendeeNiks = [];
        $this->resetErrorBag();
    }

    public function approveSessionBatch(int $sessionId, RosterScheduleRequestService $service): void
    {
        abort_unless(auth()->user()?->canAny(['hr.manage', 'workforce.approve']), 403);
        $session = TrainingSession::with('scheduleRequests')->findOrFail($sessionId);

        $pendingReqs = $session->scheduleRequests()
            ->where('status', RosterScheduleRequest::STATUS_PENDING)
            ->get();

        $count = 0;
        foreach ($pendingReqs as $req) {
            $service->approve($req, auth()->user());
            $count++;
        }

        $session->update(['status' => TrainingSession::STATUS_OPEN]);
        $msg = "Batch {$session->session_code} ('{$session->title}') berhasil di-approve untuk {$count} peserta. Jadwal di Roster telah aktif (TR).";
        session()->flash('success', $msg);
        $this->dispatch('cbm-approved', ['title' => 'Batch Approved', 'message' => $msg]);
    }

    public function rejectSessionBatch(int $sessionId, RosterScheduleRequestService $service): void
    {
        abort_unless(auth()->user()?->canAny(['hr.manage', 'workforce.approve']), 403);
        $session = TrainingSession::with('scheduleRequests')->findOrFail($sessionId);

        $pendingReqs = $session->scheduleRequests()
            ->where('status', RosterScheduleRequest::STATUS_PENDING)
            ->get();

        foreach ($pendingReqs as $req) {
            $service->reject($req, auth()->user(), 'Batch ditolak oleh approver');
        }

        $session->update(['status' => TrainingSession::STATUS_CANCELLED]);
        session()->flash('success', "Batch {$session->session_code} ('{$session->title}') telah ditolak.");
    }

    public function confirmBatchOk(int $sessionId, RosterScheduleRequestService $service): void
    {
        abort_unless(auth()->user()?->canAny(['hr.manage', 'workforce.approve']), 403);
        $session = TrainingSession::findOrFail($sessionId);

        $res = $service->completeTrainingSession($session, null, $session->end_date->toDateString(), auth()->user());

        $msg = "Training OK. Batch {$session->session_code} ('{$session->title}') telah divalidasi untuk {$res['completed_count']} peserta dan masa berlaku sertifikat diperbarui.";
        session()->flash('success', $msg);
        $this->dispatch('cbm-approved', ['title' => 'Training Validated', 'message' => $msg]);
    }

    public function autoGroupOrphanRequests(): void
    {
        $orphanReqs = RosterScheduleRequest::query()
            ->where('module_type', RosterScheduleRequest::MODULE_TRAINING)
            ->whereNull('training_session_id')
            ->get();

        if ($orphanReqs->isEmpty()) {
            return;
        }

        $grouped = $orphanReqs->groupBy(fn ($r) => $r->title.'|'.$r->start_date->toDateString().'|'.$r->end_date->toDateString());
        foreach ($grouped as $group) {
            $first = $group->first();
            $c = $first->training_course_id
                ? TrainingCourse::find($first->training_course_id)
                : TrainingCourse::whereRaw('UPPER(TRIM(name)) = ?', [strtoupper(trim((string) $first->title))])->first();

            if (! $c) {
                $c = TrainingCourse::firstOrCreate(
                    ['name' => $first->title ?: 'General Training'],
                    ['category' => $first->category ?: 'Mandatory', 'code' => 'TR-'.strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $first->title), 0, 8) ?: 'GEN')]
                );
            }

            $prefix = 'TR-BATCH-'.now()->format('Ym');
            $sessionSeq = TrainingSession::withTrashed()->where('session_code', 'like', $prefix.'-%')->count() + 1;
            $sessionCode = sprintf('%s-%04d', $prefix, $sessionSeq);

            $sess = TrainingSession::create([
                'session_code' => $sessionCode,
                'training_course_id' => $c->id,
                'title' => $first->title,
                'provider' => 'Internal BAT / Training Dept',
                'delivery_mode' => 'classroom',
                'host_station' => 'ALL',
                'location' => 'Training Room / Base',
                'start_date' => $first->start_date,
                'end_date' => $first->end_date,
                'start_time' => $first->start_time ?: '08:00',
                'end_time' => $first->end_time ?: '16:00',
                'capacity' => max(count($group), 20),
                'status' => $group->contains('status', RosterScheduleRequest::STATUS_APPROVED) ? TrainingSession::STATUS_OPEN : TrainingSession::STATUS_PLANNED,
                'created_by' => $first->requested_by,
            ]);

            foreach ($group as $item) {
                $item->update(['training_session_id' => $sess->id]);
            }
        }
    }

    public function openWavePlanner(int $courseId, TrainingPredictionService $prediction): void
    {
        abort_unless($this->canRequestWorkforce(), 403);

        $course = TrainingCourse::findOrFail($courseId);
        $d90NextStr = today()->addMonthsNoOverflow(3)->addDay()->toDateString();
        $staLimit = $this->workforceStationLimit() ?: ($this->stationFilter !== '' ? strtoupper(trim($this->stationFilter)) : null);
        $scopedDivId = $this->scopedDivisionId();

        $dueNiksQuery = EmployeeTraining::query()
            ->where(function ($q) use ($course): void {
                $q->where('training_course_id', $course->id)->orWhere('course_name', $course->name);
            })
            ->when($staLimit, fn ($q) => $q->whereRaw('UPPER(station) = ?', [$staLimit]))
            ->where(function ($q) use ($d90NextStr): void {
                $q->where(function ($sub) use ($d90NextStr): void {
                    $sub->whereNotNull('expiry_date')->where('expiry_date', '<', $d90NextStr);
                })->orWhere('status', 'unscheduled');
            })
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date')
            ->limit(60);
        $this->applyTrainingDivisionScope($dueNiksQuery, $scopedDivId);
        $this->applyActiveEmployeeScope($dueNiksQuery);

        $dueNiks = $dueNiksQuery
            ->pluck('employee_nik')
            ->map(static fn ($n): string => strtoupper(trim((string) $n)))
            ->unique()
            ->values()
            ->all();

        if ($dueNiks === []) {
            session()->flash('warning', "No personnel currently in the 3-month due or unscheduled queue for {$course->name}.");

            return;
        }

        $prefStart = today()->addDays(3)->toDateString();
        $this->waveCourseId = $course->id;
        $this->waveCourseName = $course->name;
        $this->wavePreferredStart = $prefStart;
        $this->plannedWaves = $prediction->planBalancedWaves($course->id, $dueNiks, Carbon::parse($prefStart));
        $this->isWaveModalOpen = true;
    }

    public function recomputeWaves(TrainingPredictionService $prediction): void
    {
        if (! $this->waveCourseId || $this->plannedWaves === []) {
            return;
        }
        $allNiks = collect($this->plannedWaves)->flatMap(fn (array $w) => $w['niks'])->unique()->values()->all();
        $pref = $this->wavePreferredStart !== '' ? Carbon::parse($this->wavePreferredStart) : today()->addDays(3);
        $this->plannedWaves = $prediction->planBalancedWaves($this->waveCourseId, $allNiks, $pref);
    }

    public function commitPlannedWaves(RosterScheduleRequestService $service): void
    {
        abort_unless($this->canRequestWorkforce(), 403);
        if (! $this->waveCourseId || $this->plannedWaves === []) {
            return;
        }

        $course = TrainingCourse::findOrFail($this->waveCourseId);
        $createdRequests = 0;
        $createdBatches = 0;

        foreach ($this->plannedWaves as $w) {
            if (empty($w['niks'])) {
                continue;
            }
            $ym = Carbon::parse($w['start_date'])->format('Ym');
            $codePrefix = strtoupper($course->code ?: 'TRG');
            $seq = TrainingSession::where('session_code', 'like', "{$codePrefix}-{$ym}-%")->count() + 1;
            $sessionCode = sprintf('%s-%s-%02d', $codePrefix, $ym, $seq);
            while (TrainingSession::where('session_code', $sessionCode)->exists()) {
                $seq++;
                $sessionCode = sprintf('%s-%s-%02d', $codePrefix, $ym, $seq);
            }

            $session = TrainingSession::create([
                'session_code' => $sessionCode,
                'training_course_id' => $course->id,
                'title' => "{$course->name} · Wave {$w['wave']}",
                'provider' => 'Internal BAT',
                'delivery_mode' => 'classroom',
                'host_station' => 'ALL',
                'location' => 'Batam Training Center',
                'start_date' => $w['start_date'],
                'end_date' => $w['end_date'],
                'capacity' => max((int) $course->default_batch_capacity, count($w['niks'])),
                'status' => TrainingSession::STATUS_OPEN,
                'notes' => 'Auto-balanced multi-station anti-overlap wave.',
                'created_by' => auth()->id(),
            ]);
            $createdBatches++;

            $reqs = $service->submitBatch($w['niks'], [
                'module_type' => RosterScheduleRequest::MODULE_TRAINING,
                'training_course_id' => $course->id,
                'training_session_id' => $session->id,
                'start_date' => $w['start_date'],
                'end_date' => $w['end_date'],
                'title' => $session->title,
                'category' => $course->category ?: 'Mandatory Recurrent',
                'location' => $session->location,
            ], auth()->user());

            $createdRequests += count($reqs);
        }

        $this->isWaveModalOpen = false;
        $this->plannedWaves = [];
        session()->flash('success', "Created {$createdBatches} anti-overlap wave batch(es) and submitted {$createdRequests} Pending TR approval request(s).");
        $this->setTab('assignments');
    }

    public function closeWaveModal(): void
    {
        $this->isWaveModalOpen = false;
        $this->plannedWaves = [];
    }

    public function openImportModal(): void
    {
        $this->isImportOpen = true;
        $this->importFile = null;
        $this->importResult = null;
    }

    public function closeImportModal(): void
    {
        $this->isImportOpen = false;
        $this->importFile = null;
        $this->importResult = null;
    }

    public function importExcel(): void
    {
        abort_unless(auth()->user()?->can('hr.manage'), 403);

        $this->validate([
            'importFile' => 'required|file|extensions:xlsx,xls,xlsm,csv|max:51200',
        ], [
            'importFile.required' => 'Please select a training Excel workbook first.',
            'importFile.extensions' => 'File must be an Excel workbook xlsx, xls, xlsm, or csv.',
            'importFile.max' => 'Maximum file size is 50MB.',
        ]);

        $path = $this->importFile->getRealPath();

        try {
            $importer = app(TrainingExcelImporter::class);
            $stats = $importer->import($path);

            $this->importResult = $stats;
            session()->flash('success', "Import complete! {$stats['trainings_recorded']} training records across {$stats['employees_processed']} employees synced.");
            $this->resetPage();
        } catch (\Throwable $e) {
            $this->addError('importFile', 'Failed to import Excel file: '.$e->getMessage());
        }
    }

    public function exportExcel(): BinaryFileResponse
    {
        $filename = 'Training_Database_All_Stations_'.now()->format('Ymd_His').'.xlsx';
        $scopedDivId = $this->scopedDivisionId();

        return Excel::download(new TrainingExport(
            search: $this->search,
            stationFilter: $this->stationFilter,
            companyFilter: $this->companyFilter,
            categoryFilter: $this->categoryFilter,
            statusFilter: $this->statusFilter,
            courseFilter: $this->courseFilter,
            divisionFilter: $scopedDivId !== null ? (string) $scopedDivId : $this->divisionFilter,
            urgencyFilter: $this->urgencyFilter,
            allowedDivisionId: $scopedDivId,
            phaseFilter: $this->phaseFilter,
        ), $filename);
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->stationFilter = '';
        $this->divisionFilter = ($scoped = $this->scopedDivisionId()) ? (string) $scoped : '';
        $this->companyFilter = '';
        $this->categoryFilter = '';
        $this->statusFilter = '';
        $this->urgencyFilter = '';
        $this->courseFilter = '';
        $this->phaseFilter = '';
        $this->resetPage();
    }

    public function render(
        RosterManpowerService $manpowerService,
        RosterScheduleRequestService $requestService,
        TrainingPredictionService $prediction
    ) {
        $this->cachedTrainingScope = null;
        $today = today()->startOfDay();
        $todayStr = $today->toDateString();
        $d30 = $today->copy()->addMonthsNoOverflow(1);
        $d60 = $today->copy()->addMonthsNoOverflow(2);
        $d90 = $today->copy()->addMonthsNoOverflow(3);
        $d30Str = $d30->toDateString();
        $d60Str = $d60->toDateString();
        $d90Str = $d90->toDateString();
        $t30NextStr = $d30->copy()->addDay()->toDateString();
        $t60NextStr = $d60->copy()->addDay()->toDateString();
        $t90NextStr = $d90->copy()->addDay()->toDateString();

        $scopedDivId = $this->scopedDivisionId();
        $effectiveDivisionFilter = $scopedDivId !== null ? (string) $scopedDivId : $this->divisionFilter;
        $ctx = $this->trainingScopeContext();

        // 1. KPI Stats Summary + 5-Tier (3-2-1 Month) Breakdown
        $tierQuery = DB::table('employee_trainings')
            ->when($this->stationFilter !== '', fn ($q) => $q->whereRaw('UPPER(station) = ?', [strtoupper(trim($this->stationFilter))]));
        $this->applyTrainingDivisionScope($tierQuery, $scopedDivId, 'employee_trainings.');
        $this->applyActiveEmployeeScope($tierQuery, 'employee_trainings.');

        $tierCounts = $tierQuery->selectRaw('
                COUNT(*) as total_trainings,
                COUNT(DISTINCT employee_nik) as total_employees,
                SUM(CASE WHEN status = ? AND (expiry_date IS NULL OR expiry_date >= ?) THEN 1 ELSE 0 END) as safe_valid,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as valid_raw,
                SUM(CASE WHEN expiry_date IS NOT NULL AND expiry_date < ? THEN 1 ELSE 0 END) as tier_expired,
                SUM(CASE WHEN expiry_date IS NOT NULL AND expiry_date >= ? AND expiry_date < ? THEN 1 ELSE 0 END) as tier_critical,
                SUM(CASE WHEN expiry_date IS NOT NULL AND expiry_date >= ? AND expiry_date < ? THEN 1 ELSE 0 END) as tier_attention,
                SUM(CASE WHEN expiry_date IS NOT NULL AND expiry_date >= ? AND expiry_date < ? THEN 1 ELSE 0 END) as tier_early,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as expiring_raw,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as expired_raw,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as scheduled_cnt,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as unscheduled_cnt
            ', [
            'valid', $t90NextStr,
            'valid',
            $todayStr,
            $todayStr, $t30NextStr,
            $t30NextStr, $t60NextStr,
            $t60NextStr, $t90NextStr,
            'expiring_soon',
            'expired',
            'scheduled',
            'unscheduled',
        ])
            ->first();

        $totalTrainings = (int) ($tierCounts->total_trainings ?? 0);
        $totalEmployees = (int) ($tierCounts->total_employees ?? 0);
        $validCount = (int) ($tierCounts->valid_raw ?? 0);
        $expiredCount = (int) ($tierCounts->tier_expired ?? 0);
        $criticalCount = (int) ($tierCounts->tier_critical ?? 0);
        $attentionCount = (int) ($tierCounts->tier_attention ?? 0);
        $earlyNoticeCount = (int) ($tierCounts->tier_early ?? 0);
        $due90Count = $expiredCount + $criticalCount + $attentionCount + $earlyNoticeCount;
        $scheduledCount = (int) ($tierCounts->scheduled_cnt ?? 0);
        $unscheduledCount = (int) ($tierCounts->unscheduled_cnt ?? 0);

        // 2. All-Station Discovery & Filter Counts
        $divisions = Division::where('status', 'Aktif')
            ->when($scopedDivId !== null, fn ($q) => $q->where('id', $scopedDivId))
            ->orderBy('name')
            ->get();

        $divisionCounts = EmployeeTraining::join('employees', 'employee_trainings.employee_id', '=', 'employees.id')
            ->whereNull('employees.deleted_at')
            ->whereNull('employees.resign_date')
            ->where(function ($q): void {
                $q->whereNull('employees.status')
                    ->orWhereRaw("LOWER(TRIM(employees.status)) NOT IN ('resign', 'nonaktif')");
            })
            ->when($scopedDivId !== null, fn ($q) => $q->where('employees.division_id', $scopedDivId))
            ->selectRaw('employees.division_id, count(employee_trainings.id) as cnt')
            ->groupBy('employees.division_id')
            ->pluck('cnt', 'division_id')
            ->all();

        if ($ctx['has_unlinked']) {
            $activeEmpDivByNik = DB::table('employees')
                ->whereNull('deleted_at')
                ->whereNull('resign_date')
                ->whereRaw("LOWER(TRIM(COALESCE(status, 'aktif'))) NOT IN ('resign', 'nonaktif')")
                ->whereNotNull('division_id')
                ->when($scopedDivId !== null, fn ($q) => $q->where('division_id', $scopedDivId))
                ->get(['nik', 'division_id'])
                ->mapWithKeys(static fn ($e): array => [strtoupper(trim((string) $e->nik)) => (int) $e->division_id])
                ->all();

            if ($activeEmpDivByNik !== []) {
                DB::table('employee_trainings')
                    ->whereNull('employee_id')
                    ->whereNotNull('employee_nik')
                    ->get(['employee_nik'])
                    ->each(function ($row) use (&$divisionCounts, $activeEmpDivByNik): void {
                        $nik = strtoupper(trim((string) $row->employee_nik));
                        if (isset($activeEmpDivByNik[$nik])) {
                            $dId = $activeEmpDivByNik[$nik];
                            $divisionCounts[$dId] = ($divisionCounts[$dId] ?? 0) + 1;
                        }
                    });
            }
        }

        $stationCountsQ = EmployeeTraining::whereNotNull('station')->where('station', '!=', '');
        $this->applyTrainingDivisionScope($stationCountsQ, $scopedDivId, 'employee_trainings.');
        $this->applyActiveEmployeeScope($stationCountsQ, 'employee_trainings.');
        $rawStationCounts = $stationCountsQ
            ->selectRaw('UPPER(station) as stn, count(id) as cnt')
            ->groupBy('stn')
            ->pluck('cnt', 'stn')
            ->all();

        $stationCounts = [];
        foreach ($rawStationCounts as $stn => $cnt) {
            $stnStr = strtoupper(trim((string) $stn));
            if (str_contains($stnStr, ':') || preg_match('/^[A-Z]{3}[A-Z]\d+/', $stnStr)) {
                $cleanStn = substr($stnStr, 0, 3);
            } elseif (preg_match('/^[A-Z]{3}$/', $stnStr)) {
                $cleanStn = $stnStr;
            } else {
                continue;
            }
            $stationCounts[$cleanStn] = ($stationCounts[$cleanStn] ?? 0) + $cnt;
        }

        $stations = collect($prediction->allStations())
            ->merge(array_keys($stationCounts))
            ->filter(fn ($s) => preg_match('/^[A-Z]{3}$/', (string) $s))
            ->unique()
            ->sort()
            ->values()
            ->all();

        $companiesQ = EmployeeTraining::whereNotNull('company')->where('company', '!=', '');
        $this->applyTrainingDivisionScope($companiesQ, $scopedDivId);
        $this->applyActiveEmployeeScope($companiesQ);
        $companies = $companiesQ->distinct()->orderBy('company')->pluck('company')
            ->map(static fn ($c): ?string => TrainingCourse::normalizeCompanyCode((string) $c))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $categoryCountsQ = EmployeeTraining::query();
        $this->applyTrainingDivisionScope($categoryCountsQ, $scopedDivId);
        $this->applyActiveEmployeeScope($categoryCountsQ);
        $categoryCounts = $categoryCountsQ->selectRaw('category, count(id) as cnt')
            ->groupBy('category')
            ->pluck('cnt', 'category')
            ->all();
        $categories = collect(array_keys($categoryCounts))->filter()->sort()->values()->all();

        $coursesQ = EmployeeTraining::query()
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category', $this->categoryFilter));
        $this->applyTrainingDivisionScope($coursesQ, $scopedDivId);
        $this->applyActiveEmployeeScope($coursesQ);
        $courses = $coursesQ->distinct()->orderBy('course_name')->pluck('course_name')->all();

        // 3. Matrix / Watchlist / Queue Paginator Query
        $query = EmployeeTraining::with([
            'course:id,code,name,is_recurrent,validity_months,aas_validity_months,renewal_lead_months',
            'employee:id,nik,division_id,position_id,job_title,company,directorate',
            'employee.division:id,name',
            'employee.position:id,name',
        ]);
        $this->applyTrainingDivisionScope($query, $scopedDivId, 'employee_trainings.');
        $this->applyActiveEmployeeScope($query, 'employee_trainings.');

        if ($this->search !== '') {
            $query->where(function ($q): void {
                $q->where('employee_name', 'like', "%{$this->search}%")
                    ->orWhere('employee_nik', 'like', "%{$this->search}%")
                    ->orWhere('job_title', 'like', "%{$this->search}%")
                    ->orWhere('course_name', 'like', "%{$this->search}%");
            });
        }

        if ($this->stationFilter !== '') {
            $query->whereRaw('UPPER(station) = ?', [strtoupper(trim($this->stationFilter))]);
        }

        if ($effectiveDivisionFilter !== '' && $scopedDivId === null) {
            $this->applyTrainingDivisionScope($query, (int) $effectiveDivisionFilter, 'employee_trainings.');
        }

        if ($this->companyFilter !== '') {
            $cmp = TrainingCourse::normalizeCompanyCode($this->companyFilter) ?? strtoupper(trim($this->companyFilter));
            $query->where(function ($q) use ($cmp): void {
                $q->whereRaw("UPPER(TRIM(COALESCE(company, ''))) = ?", [$cmp])
                    ->orWhere(function ($sub) use ($cmp): void {
                        $sub->where(function ($blank): void {
                            $blank->whereNull('company')->orWhere('company', '');
                        })->whereHas('employee', function ($empQ) use ($cmp): void {
                            $empQ->whereRaw("UPPER(TRIM(COALESCE(company, directorate, ''))) = ?", [$cmp]);
                        });
                    });
            });
        }

        if ($this->categoryFilter !== '') {
            $query->where('category', $this->categoryFilter);
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->urgencyFilter !== '') {
            match ($this->urgencyFilter) {
                'expired' => $query->whereNotNull('expiry_date')->where('expiry_date', '<', $todayStr),
                'critical' => $query->whereNotNull('expiry_date')->where('expiry_date', '>=', $todayStr)->where('expiry_date', '<', $t30NextStr),
                'attention' => $query->whereNotNull('expiry_date')->where('expiry_date', '>=', $t30NextStr)->where('expiry_date', '<', $t60NextStr),
                'early_notice' => $query->whereNotNull('expiry_date')->where('expiry_date', '>=', $t60NextStr)->where('expiry_date', '<', $t90NextStr),
                'urgent' => $query->whereNotNull('expiry_date')->where('expiry_date', '<', $t90NextStr),
                default => null,
            };
        }

        if ($this->courseFilter !== '') {
            $query->where('course_name', $this->courseFilter);
        }

        if ($this->phaseFilter !== '') {
            if (strcasecmp($this->phaseFilter, EmployeeTraining::PHASE_RECURRENT) === 0) {
                $query->where(function ($q): void {
                    $q->where('phase', EmployeeTraining::PHASE_RECURRENT)
                        ->orWhere('completion_count', '>=', 2);
                });
            } elseif (strcasecmp($this->phaseFilter, EmployeeTraining::PHASE_INITIAL) === 0) {
                $query->where(function ($q): void {
                    $q->whereNull('phase')
                        ->orWhere('phase', EmployeeTraining::PHASE_INITIAL);
                })->where('completion_count', '<', 2);
            }
        }

        if ($this->tab === 'recurrent') {
            $query->where(function ($q) use ($t90NextStr): void {
                $q->where(function ($exp) use ($t90NextStr): void {
                    $exp->whereNotNull('expiry_date')->where('expiry_date', '<', $t90NextStr);
                })->orWhereIn('status', ['expired', 'expiring_soon']);
            })->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('expiry_date');
        } elseif ($this->tab === 'schedule') {
            $query->where(function ($q): void {
                $q->whereNotNull('schedule_status')
                    ->orWhereIn('status', ['scheduled', 'unscheduled']);
            })->orderBy('schedule_status');
        } else {
            $query->orderByRaw('CASE 
                WHEN expiry_date IS NOT NULL AND expiry_date < ? THEN 0 
                WHEN expiry_date IS NOT NULL THEN 1 
                ELSE 2 
            END', [$todayStr])
                ->orderBy('expiry_date', 'asc')
                ->orderBy('station')
                ->orderBy('employee_name');
        }

        $perPage = in_array($this->perPage, [15, 25, 50, 100, 1000], true) ? $this->perPage : 25;
        $records = in_array($this->tab, ['matrix', 'recurrent', 'schedule'], true)
            ? $query->paginate($perPage)
            : EmployeeTraining::whereRaw('1 = 0')->paginate($perPage);

        $recordProfiles = in_array($this->tab, ['matrix', 'recurrent', 'schedule'], true)
            ? $manpowerService->resolveEmployeeProfileMap($records->getCollection()->pluck('employee_nik')->all())
            : [];

        $courseQuotaMap = [];
        if (in_array($this->tab, ['matrix', 'recurrent', 'schedule'], true)) {
            $bookableSessions = TrainingSession::query()
                ->whereDate('end_date', '>=', $todayStr)
                ->whereIn('status', TrainingSession::BOOKABLE_STATUSES)
                ->withCount(['scheduleRequests as occupied_count' => fn ($q) => $q->whereIn('status', [RosterScheduleRequest::STATUS_PENDING, RosterScheduleRequest::STATUS_APPROVED])])
                ->orderBy('start_date')
                ->get();

            foreach ($bookableSessions as $bs) {
                $cid = (int) $bs->training_course_id;
                $rem = max(0, (int) $bs->capacity - (int) $bs->occupied_count);
                if (! isset($courseQuotaMap[$cid]) || ($courseQuotaMap[$cid]['remaining'] === 0 && $rem > 0)) {
                    $courseQuotaMap[$cid] = [
                        'has_session' => true,
                        'available' => $rem > 0,
                        'remaining' => $rem,
                        'capacity' => (int) $bs->capacity,
                        'session_code' => $bs->session_code,
                        'date_label' => $bs->start_date->format('d M').'–'.$bs->end_date->format('d M Y'),
                    ];
                }
            }
        }

        // Per-Employee Directory Summary & Accordion Records for Tab 1
        $currPage = (int) $this->getPage();
        $employeeSummary = ($this->tab === 'matrix' && $this->viewMode === 'per_employee')
            ? $prediction->employeeDirectorySummary(
                $this->stationFilter,
                $effectiveDivisionFilter,
                $this->search,
                $this->urgencyFilter,
                $this->companyFilter,
                $this->categoryFilter,
                $this->courseFilter,
                $this->statusFilter,
                $this->phaseFilter
            )
            : collect();

        $employeeTotal = $employeeSummary->count();
        $employeeSlice = $employeeSummary->slice(($currPage - 1) * $perPage, $perPage)->values();
        $employeeRecords = new LengthAwarePaginator(
            $employeeSlice,
            $employeeTotal,
            $perPage,
            $currPage,
            ['path' => Paginator::resolveCurrentPath(), 'pageName' => 'page']
        );

        $expandedTrainings = ($this->tab === 'matrix' && $this->viewMode === 'per_employee' && $this->expandedNik !== null)
            ? EmployeeTraining::query()
                ->where(function ($q): void {
                    $q->where(DB::raw('UPPER(TRIM(employee_nik))'), $this->expandedNik);
                })
                ->orderByRaw('CASE WHEN expiry_date IS NOT NULL AND expiry_date < ? THEN 0 WHEN expiry_date IS NOT NULL THEN 1 ELSE 2 END', [$todayStr])
                ->orderBy('expiry_date', 'asc')
                ->orderBy('course_name', 'asc')
                ->get()
            : collect();

        // 4. Tab-specific Heavy Views (Lazy Loaded Only When Active)
        $catalogRows = $this->tab === 'catalog'
            ? $prediction->courseCatalogSummary($this->stationFilter, $this->search, $this->categoryFilter, $effectiveDivisionFilter)
            : collect();

        $byNameRows = $this->tab === 'by_name'
            ? $prediction->employeeDirectorySummary($this->stationFilter, $effectiveDivisionFilter, $this->search, $this->urgencyFilter, $this->companyFilter)
            : collect();

        $availabilitySessions = $this->tab === 'availability'
            ? TrainingSession::with('course:id,code,name,category,max_concurrent_per_station,min_station_active_pct')
                ->withCount(['scheduleRequests as occupied_count' => fn ($q) => $q->whereIn('status', [RosterScheduleRequest::STATUS_PENDING, RosterScheduleRequest::STATUS_APPROVED])])
                ->when($this->stationFilter !== '', fn ($q) => $q->whereIn('host_station', ['ALL', strtoupper(trim($this->stationFilter))]))
                ->orderByDesc('start_date')
                ->get()
            : collect();

        $availabilityTimeline = $this->tab === 'availability'
            ? $prediction->dailyConflictsTimeline($this->timelineStartDate ?: $todayStr, 14, $this->stationFilter ?: null)
            : ['dates' => [], 'rows' => []];

        $pivots = $this->tab === 'pivot' ? $this->computePivots($scopedDivId) : null;

        // 5. Cross-Module Workforce Telemetry
        $date = $this->activeDate ?: $todayStr;
        $staLimit = $this->workforceStationLimit() ?: ($this->stationFilter !== '' ? strtoupper(trim($this->stationFilter)) : null);
        $crossSummary = $requestService->crossModuleSummary($date, $staLimit);

        $alerts = $this->tab === 'dashboard'
            ? $manpowerService->unrecordedRosterAlerts($date, $date, $staLimit, capAtToday: false)
            : ['pending' => [], 'resolved' => [], 'summary' => ['unresolved' => 0]];
        $leaveSummary = $this->tab === 'dashboard'
            ? $manpowerService->leaveAndSickSummary($date, $date, $staLimit)
            : ['cuti_count' => 0, 'sakit_count' => 0, 'cuti_items' => [], 'sakit_items' => []];

        $batchSessions = collect();
        $batchStats = [
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'needs_ok' => 0,
            'completed' => 0,
        ];

        if ($this->tab === 'assignments') {
            $this->autoGroupOrphanRequests();

            $allSessionsQuery = TrainingSession::query()
                ->with([
                    'course:id,code,name,category,validity_months,aas_validity_months',
                    'creator:id,name',
                    'scheduleRequests' => fn ($q) => $q->with('employee:id,nik,name,station,company,department,job_title')
                        ->orderBy('employee_name'),
                ])
                ->when($staLimit, fn ($q) => $q->where(function ($sub) use ($staLimit) {
                    $sub->where('host_station', 'ALL')
                        ->orWhere('host_station', $staLimit)
                        ->orWhereHas('scheduleRequests', fn ($r) => $r->whereRaw('UPPER(station) = ?', [$staLimit]));
                }))
                ->when($this->search !== '', fn ($q) => $q->where(function ($sub) {
                    $s = '%'.trim($this->search).'%';
                    $sub->where('title', 'like', $s)
                        ->orWhere('session_code', 'like', $s)
                        ->orWhere('location', 'like', $s)
                        ->orWhereHas('scheduleRequests', fn ($r) => $r->where('employee_name', 'like', $s)->orWhere('employee_nik', 'like', $s));
                }))
                ->orderByRaw("CASE 
                    WHEN status = 'planned' OR status = 'open' THEN 1 
                    WHEN status = 'ongoing' THEN 2 
                    WHEN status = 'completed' THEN 4 
                    ELSE 3 END")
                ->orderByDesc('start_date')
                ->get();

            $batchStats = [
                'total' => $allSessionsQuery->count(),
                'pending' => $allSessionsQuery->filter(fn ($s) => $s->status !== 'completed' && $s->status !== 'cancelled' && $s->scheduleRequests->contains('status', RosterScheduleRequest::STATUS_PENDING))->count(),
                'approved' => $allSessionsQuery->filter(fn ($s) => $s->status !== 'completed' && $s->status !== 'cancelled' && ! $s->scheduleRequests->contains('status', RosterScheduleRequest::STATUS_PENDING))->count(),
                'needs_ok' => $allSessionsQuery->filter(fn ($s) => $s->status !== 'completed' && $s->status !== 'cancelled' && $s->end_date->toDateString() <= today()->toDateString())->count(),
                'completed' => $allSessionsQuery->filter(fn ($s) => $s->status === 'completed')->count(),
            ];

            if ($this->batchStatusFilter === 'pending') {
                $batchSessions = $allSessionsQuery->filter(fn ($s) => $s->status !== 'completed' && $s->status !== 'cancelled' && $s->scheduleRequests->contains('status', RosterScheduleRequest::STATUS_PENDING));
            } elseif ($this->batchStatusFilter === 'approved') {
                $batchSessions = $allSessionsQuery->filter(fn ($s) => $s->status !== 'completed' && $s->status !== 'cancelled' && ! $s->scheduleRequests->contains('status', RosterScheduleRequest::STATUS_PENDING));
            } elseif ($this->batchStatusFilter === 'needs_ok') {
                $batchSessions = $allSessionsQuery->filter(fn ($s) => $s->status !== 'completed' && $s->status !== 'cancelled' && $s->end_date->toDateString() <= today()->toDateString());
            } elseif ($this->batchStatusFilter === 'completed') {
                $batchSessions = $allSessionsQuery->filter(fn ($s) => $s->status === 'completed');
            } else {
                $batchSessions = $allSessionsQuery;
            }
        }

        $trRequests = $this->tab === 'assignments'
            ? $this->queryWorkforceRequests(RosterScheduleRequest::MODULE_TRAINING, $staLimit)->paginate($this->clampedReqPerPage())
            : collect();

        $dateNext = Carbon::parse($date)->addDay()->toDateString();
        $activeTodayTr = $this->tab === 'dashboard'
            ? RosterScheduleRequest::query()
                ->with(['approver:id,name', 'employee.division:id,name'])
                ->where('module_type', RosterScheduleRequest::MODULE_TRAINING)
                ->where('status', RosterScheduleRequest::STATUS_APPROVED)
                ->where('start_date', '<', $dateNext)
                ->where('end_date', '>=', $date)
                ->when($staLimit, fn ($q) => $q->whereRaw('UPPER(station) = ?', [$staLimit]))
                ->orderBy('station')
                ->orderBy('employee_name')
                ->get()
            : collect();

        $activeTrDivMap = $this->tab === 'dashboard'
            ? $this->resolveRequestDivisionMap($activeTodayTr)
            : [];

        $employeeDirectory = $this->showRequestModal
            ? $requestService->employeeDirectory($this->workforceStationLimits())
            : [];

        $allCourseOptions = ($this->isQuickScheduleOpen || $this->isSessionModalOpen)
            ? TrainingCourse::where('is_active', true)->orderByDesc('is_recurrent')->orderBy('name')->get(['id', 'code', 'name', 'category', 'typical_duration_days', 'default_batch_capacity'])
            : collect();

        $courseCatalogCount = max(count($courses), TrainingCourse::count());

        return view('livewire.modules.hr.training', [
            'records' => $records,
            'employeeRecords' => $employeeRecords,
            'expandedTrainings' => $expandedTrainings,
            'viewMode' => $this->viewMode,
            'expandedNik' => $this->expandedNik,
            'recordProfiles' => $recordProfiles,
            'courseQuotaMap' => $courseQuotaMap,
            'catalogRows' => $catalogRows,
            'byNameRows' => $byNameRows,
            'availabilitySessions' => $availabilitySessions,
            'availabilityTimeline' => $availabilityTimeline,
            'allCourseOptions' => $allCourseOptions,
            'stations' => $stations,
            'stationCounts' => $stationCounts,
            'divisions' => $divisions,
            'divisionCounts' => $divisionCounts,
            'companies' => $companies,
            'categories' => $categories,
            'categoryCounts' => $categoryCounts,
            'courses' => $courses,
            'courseCatalogCount' => $courseCatalogCount,
            'pivots' => $pivots,
            'canManage' => auth()->user()?->can('hr.manage') ?? false,
            'date' => $date,
            'crossSummary' => $crossSummary,
            'trStats' => $crossSummary['training'],
            'alerts' => $alerts,
            'leaveSummary' => $leaveSummary,
            'trRequests' => $trRequests,
            'batchSessions' => $batchSessions,
            'batchStats' => $batchStats,
            'assignmentView' => $this->assignmentView,
            'batchStatusFilter' => $this->batchStatusFilter,
            'activeTodayTr' => $activeTodayTr,
            'activeTrDivMap' => $activeTrDivMap,
            'employeeDirectory' => $employeeDirectory,
            'categoriesSchedule' => $this->workforceCategoriesFor(RosterScheduleRequest::MODULE_TRAINING),
            'seesAllStations' => $this->seesAllWorkforceStations(),
            'canRequest' => $this->canRequestWorkforce(),
            'canApprove' => $this->canApproveWorkforce(),
            'canResolve' => $this->canResolveWorkforce(),
            'summary' => [
                'total_trainings' => $totalTrainings,
                'total_employees' => $totalEmployees,
                'valid' => $validCount,
                'expiring_soon' => $criticalCount + $attentionCount + $earlyNoticeCount,
                'expired' => $expiredCount,
                'critical' => $criticalCount,
                'attention' => $attentionCount,
                'early_notice' => $earlyNoticeCount,
                'due_90' => $due90Count,
                'scheduled' => $scheduledCount,
                'unscheduled' => $unscheduledCount,
            ],
        ])->layout('components.layouts.app', ['title' => 'Training Database']);
    }

    /**
     * @return array{
     *     stations: array<string, array{valid: int, expiring_soon: int, expired: int, scheduled: int, unscheduled: int, total: int, compliance: float}>,
     *     categories: array<string, array{valid: int, expiring_soon: int, expired: int, scheduled: int, unscheduled: int, total: int, compliance: float}>,
     *     divisions: array<string, array{valid: int, expiring_soon: int, expired: int, scheduled: int, unscheduled: int, total: int, compliance: float}>,
     *     stationTotals: array{valid: int, expiring_soon: int, expired: int, scheduled: int, unscheduled: int, total: int, compliance: float},
     *     categoryTotals: array{valid: int, expiring_soon: int, expired: int, scheduled: int, unscheduled: int, total: int, compliance: float},
     *     divisionTotals: array{valid: int, expiring_soon: int, expired: int, scheduled: int, unscheduled: int, total: int, compliance: float},
     * }
     */
    private function computePivots(?int $scopedDivId = null): array
    {
        // 1. Station Pivot (single-quoted fallback strings for PostgreSQL/SQLite compatibility)
        $stnQuery = EmployeeTraining::selectRaw("COALESCE(NULLIF(station, ''), 'Unassigned') as stn, status, count(id) as cnt");
        $this->applyTrainingDivisionScope($stnQuery, $scopedDivId, 'employee_trainings.');
        $this->applyActiveEmployeeScope($stnQuery, 'employee_trainings.');
        $stnRows = $stnQuery->groupBy('stn', 'status')->get();

        $stationPivot = [];
        $stationTotals = ['valid' => 0, 'expiring_soon' => 0, 'expired' => 0, 'scheduled' => 0, 'unscheduled' => 0, 'total' => 0, 'compliance' => 0.0];

        foreach ($stnRows as $r) {
            $stn = (string) $r->stn;
            if (! isset($stationPivot[$stn])) {
                $stationPivot[$stn] = ['valid' => 0, 'expiring_soon' => 0, 'expired' => 0, 'scheduled' => 0, 'unscheduled' => 0, 'total' => 0, 'compliance' => 0.0];
            }
            $status = (string) $r->status;
            $cnt = (int) $r->cnt;
            if (isset($stationPivot[$stn][$status])) {
                $stationPivot[$stn][$status] += $cnt;
            }
            $stationPivot[$stn]['total'] += $cnt;

            if (isset($stationTotals[$status])) {
                $stationTotals[$status] += $cnt;
            }
            $stationTotals['total'] += $cnt;
        }

        foreach ($stationPivot as $stn => &$data) {
            $data['compliance'] = $data['total'] > 0 ? round(($data['valid'] / $data['total']) * 100, 1) : 0.0;
        }
        unset($data);
        ksort($stationPivot);

        $stationTotals['compliance'] = $stationTotals['total'] > 0 ? round(($stationTotals['valid'] / $stationTotals['total']) * 100, 1) : 0.0;

        // 2. Category Pivot
        $catQuery = EmployeeTraining::selectRaw("COALESCE(NULLIF(category, ''), 'Other') as cat, status, count(id) as cnt");
        $this->applyTrainingDivisionScope($catQuery, $scopedDivId, 'employee_trainings.');
        $this->applyActiveEmployeeScope($catQuery, 'employee_trainings.');
        $catRows = $catQuery->groupBy('cat', 'status')->get();

        $categoryPivot = [];
        $categoryTotals = ['valid' => 0, 'expiring_soon' => 0, 'expired' => 0, 'scheduled' => 0, 'unscheduled' => 0, 'total' => 0, 'compliance' => 0.0];

        foreach ($catRows as $r) {
            $cat = (string) $r->cat;
            if (! isset($categoryPivot[$cat])) {
                $categoryPivot[$cat] = ['valid' => 0, 'expiring_soon' => 0, 'expired' => 0, 'scheduled' => 0, 'unscheduled' => 0, 'total' => 0, 'compliance' => 0.0];
            }
            $status = (string) $r->status;
            $cnt = (int) $r->cnt;
            if (isset($categoryPivot[$cat][$status])) {
                $categoryPivot[$cat][$status] += $cnt;
            }
            $categoryPivot[$cat]['total'] += $cnt;

            if (isset($categoryTotals[$status])) {
                $categoryTotals[$status] += $cnt;
            }
            $categoryTotals['total'] += $cnt;
        }

        foreach ($categoryPivot as $cat => &$data) {
            $data['compliance'] = $data['total'] > 0 ? round(($data['valid'] / $data['total']) * 100, 1) : 0.0;
        }
        unset($data);
        ksort($categoryPivot);

        $categoryTotals['compliance'] = $categoryTotals['total'] > 0 ? round(($categoryTotals['valid'] / $categoryTotals['total']) * 100, 1) : 0.0;

        // 3. Division Pivot
        $ctx = $this->trainingScopeContext();
        $divRows = EmployeeTraining::join('employees', 'employee_trainings.employee_id', '=', 'employees.id')
            ->join('divisions', 'employees.division_id', '=', 'divisions.id')
            ->whereNull('employees.deleted_at')
            ->whereNull('employees.resign_date')
            ->where(function ($q): void {
                $q->whereNull('employees.status')
                    ->orWhereRaw("LOWER(TRIM(employees.status)) NOT IN ('resign', 'nonaktif')");
            })
            ->when($scopedDivId !== null, fn ($q) => $q->where('employees.division_id', $scopedDivId))
            ->selectRaw('divisions.name as div_name, employee_trainings.status, count(employee_trainings.id) as cnt')
            ->groupBy('divisions.name', 'employee_trainings.status')
            ->get();

        if ($ctx['has_unlinked']) {
            $divByNik = DB::table('employees as e')
                ->join('divisions as d', 'e.division_id', '=', 'd.id')
                ->whereNull('e.deleted_at')
                ->whereNull('e.resign_date')
                ->whereRaw("LOWER(TRIM(COALESCE(e.status, 'aktif'))) NOT IN ('resign', 'nonaktif')")
                ->when($scopedDivId !== null, fn ($q) => $q->where('e.division_id', $scopedDivId))
                ->get(['e.nik', 'd.name as div_name'])
                ->mapWithKeys(static fn ($e): array => [strtoupper(trim((string) $e->nik)) => (string) $e->div_name])
                ->all();

            if ($divByNik !== []) {
                DB::table('employee_trainings')
                    ->whereNull('employee_id')
                    ->whereNotNull('employee_nik')
                    ->get(['employee_nik', 'status'])
                    ->each(function ($row) use ($divByNik, $divRows): void {
                        $nik = strtoupper(trim((string) $row->employee_nik));
                        if (isset($divByNik[$nik])) {
                            $divRows->push((object) [
                                'div_name' => $divByNik[$nik],
                                'status' => $row->status,
                                'cnt' => 1,
                            ]);
                        }
                    });
            }
        }

        $divisionPivot = [];
        $divisionTotals = ['valid' => 0, 'expiring_soon' => 0, 'expired' => 0, 'scheduled' => 0, 'unscheduled' => 0, 'total' => 0, 'compliance' => 0.0];

        foreach ($divRows as $r) {
            $div = (string) $r->div_name;
            if (! isset($divisionPivot[$div])) {
                $divisionPivot[$div] = ['valid' => 0, 'expiring_soon' => 0, 'expired' => 0, 'scheduled' => 0, 'unscheduled' => 0, 'total' => 0, 'compliance' => 0.0];
            }
            $status = (string) $r->status;
            $cnt = (int) $r->cnt;
            if (isset($divisionPivot[$div][$status])) {
                $divisionPivot[$div][$status] += $cnt;
            }
            $divisionPivot[$div]['total'] += $cnt;

            if (isset($divisionTotals[$status])) {
                $divisionTotals[$status] += $cnt;
            }
            $divisionTotals['total'] += $cnt;
        }

        foreach ($divisionPivot as $div => &$data) {
            $data['compliance'] = $data['total'] > 0 ? round(($data['valid'] / $data['total']) * 100, 1) : 0.0;
        }
        unset($data);
        ksort($divisionPivot);

        $divisionTotals['compliance'] = $divisionTotals['total'] > 0 ? round(($divisionTotals['valid'] / $divisionTotals['total']) * 100, 1) : 0.0;

        $syncService = app(AiecCbmMasterTrainingSync::class);
        $annualForecast = $syncService->getAnnualExpiryForecast();
        $plan2027 = file_exists(AiecCbmMasterTrainingSync::PLAN_2027_PATH)
            ? $syncService->getPlan2027Recap(AiecCbmMasterTrainingSync::PLAN_2027_PATH)
            : [];

        return [
            'stations' => $stationPivot,
            'categories' => $categoryPivot,
            'divisions' => $divisionPivot,
            'stationTotals' => $stationTotals,
            'categoryTotals' => $categoryTotals,
            'divisionTotals' => $divisionTotals,
            'annualForecast' => $annualForecast,
            'plan2027' => $plan2027,
        ];
    }
}
