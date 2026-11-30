<?php

namespace App\Livewire\Concerns;

use App\Exports\WorkforceRequestsExport;
use App\Helpers\RoleHelper;
use App\Models\CbmStation;
use App\Models\Division;
use App\Models\Employee;
use App\Models\RosterScheduleRequest;
use App\Models\TrainingCourse;
use App\Models\TrainingSession;
use App\Services\ApprovalMatrixService;
use App\Services\Master\MasterSettings;
use App\Services\Roster\RosterManpowerService;
use App\Services\Roster\RosterScheduleRequestService;
use App\Services\Training\TrainingConflictService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Maatwebsite\Excel\Facades\Excel;

trait HasWorkforceScheduleRequests
{
    public string $reqStatusFilter = '';

    public string $reqSearch = '';

    public string $reqStationFilter = '';

    public string $reqDivisionFilter = '';

    public string $reqTeamFilter = '';

    #[Url(as: 'rpp')]
    public int $reqPerPage = 1000;

    /** @var array<int, int> */
    public array $selectedRequestIds = [];

    public bool $showRequestModal = false;

    public ?int $editingRequestId = null;

    public string $reqModuleType = 'training';

    /** @var array<int, string> */
    public array $reqSelectedNiks = [];

    public string $reqEmpSearch = '';

    public string $reqStartDate = '';

    public string $reqEndDate = '';

    public string $reqStartTime = '08:00';

    public string $reqEndTime = '16:00';

    public string $reqCertificateExpiryDate = '';

    public string $reqStation = '';

    public string $reqOriginStation = '';

    public string $reqTeam = '';

    public string $reqTitle = '';

    public string $reqCategory = '';

    public string $reqLocation = '';

    public string $reqTransportMode = '';

    public string $reqReferenceNo = '';

    public string $reqNotes = '';

    public ?int $reqTrainingCourseId = null;

    public ?int $reqTrainingSessionId = null;

    public string $reqConflictOverrideReason = '';

    public bool $showDecisionModal = false;

    public ?int $decisionRequestId = null;

    public string $decisionAction = 'approve';

    public string $decisionNotes = '';

    public string $decisionOverrideReason = '';

    public function clampedReqPerPage(): int
    {
        return in_array($this->reqPerPage, [15, 25, 50, 100, 1000], true) ? $this->reqPerPage : 1000;
    }

    public function updatingReqPerPage(): void
    {
        $this->selectedRequestIds = [];
        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    public function updatingReqStatusFilter(): void
    {
        $this->selectedRequestIds = [];
        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    public function updatingReqSearch(): void
    {
        $this->selectedRequestIds = [];
        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    public function updatingReqStationFilter(): void
    {
        $this->selectedRequestIds = [];
        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    public function updatingReqDivisionFilter(): void
    {
        $this->selectedRequestIds = [];
        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    public function updatingReqTeamFilter(): void
    {
        $this->selectedRequestIds = [];
        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    public function resetReqFilters(): void
    {
        $this->reqStatusFilter = '';
        $this->reqSearch = '';
        $this->reqStationFilter = '';
        $this->reqDivisionFilter = '';
        $this->reqTeamFilter = '';
        $this->selectedRequestIds = [];
        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    /**
     * @return array{stations: array<int, string>, divisions: Collection<int, Division>, teams: array<int, string>}
     */
    public function reqFilterOptions(): array
    {
        $manpower = app(RosterManpowerService::class);

        return [
            'stations' => $manpower->availableStations($this->workforceStationLimits()),
            'divisions' => Division::where('status', 'Aktif')->orderBy('name')->get(['id', 'name']),
            'teams' => $manpower->availableTeams(),
        ];
    }

    /**
     * Batch resolves Division names by UPPER(NIK) for request rows whose employee relation wasn't linked.
     *
     * @param  iterable<int, RosterScheduleRequest>  $requests
     * @return array<string, string>
     */
    public function resolveRequestDivisionMap(iterable $requests): array
    {
        $missingNiks = [];
        $map = [];

        foreach ($requests as $req) {
            $nik = strtoupper(trim((string) $req->employee_nik));
            if ($nik === '') {
                continue;
            }
            $div = $req->relationLoaded('employee') ? $req->employee?->division?->name : null;
            if ($div) {
                $map[$nik] = $div;
            } else {
                $missingNiks[] = $nik;
            }
        }

        if ($missingNiks !== []) {
            $profiles = app(RosterManpowerService::class)->resolveEmployeeProfileMap($missingNiks);
            foreach ($missingNiks as $nik) {
                if (! isset($map[$nik])) {
                    $map[$nik] = $profiles[$nik]['division'] ?? '-';
                }
            }
        }

        return $map;
    }

    protected function defaultWorkforceModuleType(): string
    {
        return RosterScheduleRequest::MODULE_TRAINING;
    }

    protected function seesAllWorkforceStations(): bool
    {
        return $this->workforceStationLimits() === null;
    }

    /**
     * Multi-station scope for Workforce / Training / SPD / Assessment:
     * - Central Development approvers (`workforce.approve` / `registry.view_all` / General roles) see ALL stations (null)
     * - KORHUB users see all stations belonging to their Korhub(s)
     * - Single-station users see only their assigned station
     *
     * @return array<int, string>|null
     */
    protected function workforceStationLimits(): ?array
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        if ($user->can('workforce.approve') || $user->can('registry.view_all') || $user->hasAnyRole(RoleHelper::GENERAL_SCOPE_ROLES)) {
            return null;
        }

        $korhubs = CbmStation::korhubsForUser($user);
        if (! empty($korhubs)) {
            $stations = CbmStation::stationsForUser($user);
            if (! empty($stations)) {
                return $stations;
            }
        }

        if ($user->station) {
            return [strtoupper(trim((string) $user->station))];
        }

        return null;
    }

    protected function workforceStationLimit(): ?string
    {
        $limits = $this->workforceStationLimits();
        if ($limits !== null && count($limits) === 1) {
            return $limits[0];
        }

        return null;
    }

    protected function isStationAllowedInWorkforce(?string $station): bool
    {
        $limits = $this->workforceStationLimits();
        if ($limits === null) {
            return true;
        }

        return in_array(strtoupper(trim((string) $station)), $limits, true);
    }

    public function canRequestWorkforce(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->canAny([
            'workforce.request',
            'hr.manage',
            'attendance.manage',
            'menu.production',
            'menu.painting',
            'menu.cleaning',
            'registry.training.manage',
            'registry.assess_internal.manage',
            'registry.assess_hc.manage',
        ]);
    }

    public function canApproveWorkforce(?string $moduleType = null, ?string $station = null): bool
    {
        return app(ApprovalMatrixService::class)
            ->canApproveWorkforce(auth()->user(), $moduleType, $station);
    }

    /**
     * @return array<int, string>
     */
    public function workforceCategoriesFor(string $moduleType): array
    {
        $fallback = match ($moduleType) {
            RosterScheduleRequest::MODULE_SPD => [
                'Operational Support',
                'Station Audit',
                'AOG / Recovery',
                'Training Travel',
                'Coordination / Meeting',
                'Other',
            ],
            RosterScheduleRequest::MODULE_ASSESSMENT => [
                'Internal Assessment',
                'HC Assessment',
                'Practical Skill Test',
                'Authorization / License',
                'Promotion Evaluation',
                'Other',
            ],
            default => [
                'Mandatory Recurrent',
                'Technical Qualification',
                'Human Factors & SMS',
                'Leadership & Management',
                'External Certification',
                'Other',
            ],
        };

        return app(MasterSettings::class)->workforceCategories($moduleType, $fallback);
    }

    public function openCreateRequestModal(?string $moduleType = null): void
    {
        abort_unless($this->canRequestWorkforce(), 403);

        $mod = $moduleType && array_key_exists($moduleType, RosterScheduleRequest::MODULE_TARGET_CODES)
            ? $moduleType
            : $this->defaultWorkforceModuleType();

        $anchor = $this->resolveWorkforceAnchorDate();

        $this->editingRequestId = null;
        $this->reqModuleType = $mod;
        $this->reqSelectedNiks = [];
        $this->reqEmpSearch = '';
        $this->reqStartDate = $anchor;
        $this->reqEndDate = $anchor;
        $this->reqStartTime = '08:00';
        $this->reqEndTime = '16:00';
        $this->reqCertificateExpiryDate = '';
        $this->reqStation = $this->workforceStationLimit() ?? '';
        $this->reqOriginStation = $this->workforceStationLimit() ?? '';
        $this->reqTeam = '';
        $this->reqTitle = '';
        $this->reqCategory = '';
        $this->reqLocation = '';
        $this->reqTransportMode = '';
        $this->reqReferenceNo = '';
        $this->reqNotes = '';
        $this->reqTrainingCourseId = null;
        $this->reqTrainingSessionId = null;
        $this->reqConflictOverrideReason = '';
        $this->syncReqCertificateExpiry();
        $this->resetErrorBag();
        $this->showRequestModal = true;
    }

    protected function syncReqCertificateExpiry(): void
    {
        if ($this->reqModuleType !== RosterScheduleRequest::MODULE_TRAINING || $this->reqEndDate === '') {
            return;
        }
        try {
            $endCarbon = Carbon::parse($this->reqEndDate);
        } catch (\Throwable) {
            return;
        }
        $course = $this->reqTrainingCourseId ? TrainingCourse::find($this->reqTrainingCourseId) : null;
        $months = (int) ($course?->validity_months ?: (TrainingCourse::defaultValidityForName($this->reqTitle) ?: 24));
        $this->reqCertificateExpiryDate = $endCarbon->copy()->addMonthsNoOverflow($months)->toDateString();
    }

    public function updatedReqStartDate(mixed $value): void
    {
        if ($this->reqStartDate !== '' && ($this->reqEndDate === '' || $this->reqEndDate < $this->reqStartDate)) {
            $this->reqEndDate = $this->reqStartDate;
        }
        $this->syncReqCertificateExpiry();
    }

    public function updatedReqEndDate(mixed $value): void
    {
        $this->syncReqCertificateExpiry();
    }

    public function updatedReqTrainingCourseId(mixed $value): void
    {
        if (! $value) {
            return;
        }
        $course = TrainingCourse::find((int) $value);
        if (! $course) {
            return;
        }
        if (trim($this->reqTitle) === '') {
            $this->reqTitle = $course->name;
        }
        if (trim($this->reqCategory) === '' && $course->category) {
            $this->reqCategory = $course->category;
        }
        if ($this->reqStartDate !== '' && $course->typical_duration_days > 1) {
            try {
                $this->reqEndDate = Carbon::parse($this->reqStartDate)
                    ->addDays(max(0, (int) $course->typical_duration_days - 1))
                    ->toDateString();
            } catch (\Throwable) {
            }
        }
        $this->syncReqCertificateExpiry();
    }

    public function updatedReqTrainingSessionId(mixed $value): void
    {
        if (! $value) {
            return;
        }
        $session = TrainingSession::with('course')->find((int) $value);
        if (! $session) {
            return;
        }
        $this->reqTrainingCourseId = $session->training_course_id;
        $this->reqStartDate = $session->start_date->toDateString();
        $this->reqEndDate = $session->end_date->toDateString();
        $this->reqStartTime = (string) ($session->start_time ?: '08:00');
        $this->reqEndTime = (string) ($session->end_time ?: '16:00');
        if (trim($this->reqTitle) === '') {
            $this->reqTitle = $session->title;
        }
        if (trim($this->reqLocation) === '' && $session->location) {
            $this->reqLocation = $session->location;
        }
        if (trim($this->reqCategory) === '' && $session->course?->category) {
            $this->reqCategory = $session->course->category;
        }
        $this->syncReqCertificateExpiry();
    }

    public function toggleNikSelection(string $nik): void
    {
        $clean = strtoupper(trim($nik));
        if ($clean === '') {
            return;
        }

        if ($this->editingRequestId !== null) {
            $this->reqSelectedNiks = [$clean];

            return;
        }

        if (in_array($clean, $this->reqSelectedNiks, true)) {
            $this->reqSelectedNiks = array_values(array_diff($this->reqSelectedNiks, [$clean]));
        } else {
            $this->reqSelectedNiks[] = $clean;
        }
    }

    public function editScheduleRequest(int $id): void
    {
        abort_unless($this->canRequestWorkforce(), 403);

        $request = RosterScheduleRequest::findOrFail($id);
        $staLimit = $this->workforceStationLimit();
        if ($staLimit !== null && strtoupper((string) $request->station) !== $staLimit) {
            abort(403);
        }

        $this->editingRequestId = $request->id;
        $this->reqModuleType = $request->module_type;
        $this->reqSelectedNiks = [strtoupper(trim((string) $request->employee_nik))];
        $this->reqEmpSearch = $request->employee_nik;
        $this->reqStartDate = $request->start_date->toDateString();
        $this->reqEndDate = $request->end_date->toDateString();
        $this->reqStartTime = (string) ($request->start_time ?: '08:00');
        $this->reqEndTime = (string) ($request->end_time ?: '16:00');
        $this->reqCertificateExpiryDate = $request->certificate_expiry_date?->toDateString() ?? '';
        $this->reqStation = strtoupper((string) $request->station);
        $this->reqOriginStation = strtoupper((string) ($request->origin_station ?? ''));
        $this->reqTeam = (string) ($request->team ?? '');
        $this->reqTitle = $request->title;
        $this->reqCategory = (string) ($request->category ?? '');
        $this->reqLocation = (string) ($request->location ?? '');
        $this->reqTransportMode = (string) ($request->transport_mode ?? '');
        $this->reqReferenceNo = (string) ($request->reference_no ?? '');
        $this->reqNotes = (string) ($request->notes ?? '');
        $this->reqTrainingCourseId = $request->training_course_id;
        $this->reqTrainingSessionId = $request->training_session_id;
        $this->reqConflictOverrideReason = (string) ($request->conflict_override_reason ?? '');
        if ($this->reqCertificateExpiryDate === '') {
            $this->syncReqCertificateExpiry();
        }
        $this->resetErrorBag();
        $this->showRequestModal = true;
    }

    public function closeRequestModal(): void
    {
        $this->showRequestModal = false;
        $this->editingRequestId = null;
        $this->reqOriginStation = '';
        $this->reqTransportMode = '';
        $this->reqTrainingCourseId = null;
        $this->reqTrainingSessionId = null;
        $this->reqConflictOverrideReason = '';
        $this->resetErrorBag();
    }

    public function saveScheduleRequest(RosterScheduleRequestService $service): void
    {
        abort_unless($this->canRequestWorkforce(), 403);

        $this->validate([
            'reqModuleType' => ['required', Rule::in(array_keys(RosterScheduleRequest::MODULE_TARGET_CODES))],
            'reqSelectedNiks' => ['required', 'array', 'min:1'],
            'reqSelectedNiks.*' => ['required', 'string', 'max:40'],
            'reqStartDate' => ['required', 'date'],
            'reqEndDate' => ['required', 'date'],
            'reqStartTime' => ['nullable', 'string', 'max:10'],
            'reqEndTime' => ['nullable', 'string', 'max:10'],
            'reqCertificateExpiryDate' => ['nullable', 'date'],
            'reqTitle' => ['required', 'string', 'max:255'],
            'reqStation' => ['nullable', 'string', 'max:10'],
            'reqOriginStation' => ['nullable', 'string', 'max:10'],
            'reqTeam' => ['nullable', 'string', 'max:20'],
            'reqCategory' => ['nullable', 'string', 'max:60'],
            'reqLocation' => ['nullable', 'string', 'max:120'],
            'reqTransportMode' => ['nullable', 'string', 'max:40'],
            'reqReferenceNo' => ['nullable', 'string', 'max:80'],
            'reqNotes' => ['nullable', 'string', 'max:1000'],
            'reqTrainingCourseId' => ['nullable', 'integer'],
            'reqTrainingSessionId' => ['nullable', 'integer'],
            'reqConflictOverrideReason' => ['nullable', 'string', 'max:500'],
        ], [
            'reqSelectedNiks.required' => 'Select at least one employee.',
            'reqSelectedNiks.min' => 'Select at least one employee.',
            'reqTitle.required' => 'Title / description is required.',
        ]);

        $staLimit = $this->workforceStationLimit();
        $stationVal = $staLimit ?: ($this->reqStation !== '' ? strtoupper(trim($this->reqStation)) : null);
        $user = auth()->user();

        $basePayload = [
            'module_type' => $this->reqModuleType,
            'start_date' => $this->reqStartDate,
            'end_date' => $this->reqEndDate,
            'start_time' => $this->reqStartTime !== '' ? $this->reqStartTime : '08:00',
            'end_time' => $this->reqEndTime !== '' ? $this->reqEndTime : '16:00',
            'certificate_expiry_date' => $this->reqModuleType === RosterScheduleRequest::MODULE_TRAINING && $this->reqCertificateExpiryDate !== ''
                ? $this->reqCertificateExpiryDate
                : null,
            'station' => $stationVal,
            'origin_station' => $this->reqModuleType === RosterScheduleRequest::MODULE_SPD && trim($this->reqOriginStation) !== ''
                ? strtoupper(trim($this->reqOriginStation))
                : null,
            'team' => $this->reqTeam !== '' ? strtoupper(trim($this->reqTeam)) : null,
            'title' => $this->reqTitle,
            'category' => $this->reqCategory !== '' ? $this->reqCategory : null,
            'location' => $this->reqLocation !== '' ? $this->reqLocation : null,
            'transport_mode' => $this->reqModuleType === RosterScheduleRequest::MODULE_SPD && trim($this->reqTransportMode) !== ''
                ? trim($this->reqTransportMode)
                : null,
            'reference_no' => $this->reqReferenceNo !== '' ? $this->reqReferenceNo : null,
            'notes' => $this->reqNotes !== '' ? $this->reqNotes : null,
            'training_course_id' => $this->reqModuleType === RosterScheduleRequest::MODULE_TRAINING ? $this->reqTrainingCourseId : null,
            'training_session_id' => $this->reqModuleType === RosterScheduleRequest::MODULE_TRAINING ? $this->reqTrainingSessionId : null,
            'conflict_override_reason' => $this->reqConflictOverrideReason !== '' ? $this->reqConflictOverrideReason : null,
        ];

        if ($this->editingRequestId !== null) {
            $req = RosterScheduleRequest::findOrFail($this->editingRequestId);
            if ($staLimit !== null && strtoupper((string) $req->station) !== $staLimit) {
                abort(403);
            }
            $updated = $service->update($req, array_merge($basePayload, [
                'employee_nik' => $this->reqSelectedNiks[0],
            ]), $user);

            $this->showRequestModal = false;
            $this->editingRequestId = null;
            session()->flash('success', "Request {$updated->request_no} updated and reset to Pending Approval. Roster stays unchanged until approved.");

            return;
        }

        $created = $service->submitBatch($this->reqSelectedNiks, $basePayload, $user);
        $count = count($created);
        $targetCode = RosterScheduleRequest::MODULE_TARGET_CODES[$this->reqModuleType] ?? 'TR';

        $this->showRequestModal = false;
        session()->flash('success', "Submitted {$count} request(s) for Approval ({$targetCode}). Roster will update once approved.");
    }

    public function openDecisionModal(int $id, string $action): void
    {
        $req = RosterScheduleRequest::findOrFail($id);
        $action = in_array($action, ['approve', 'reject', 'cancel'], true) ? $action : 'approve';
        if (in_array($action, ['approve', 'reject'], true)) {
            abort_unless($this->canApproveWorkforce($req->module_type, $req->station), 403);
        } else {
            abort_unless($this->canRequestWorkforce() || $this->canApproveWorkforce($req->module_type, $req->station), 403);
        }

        $staLimit = $this->workforceStationLimit();
        if ($staLimit !== null && strtoupper((string) $req->station) !== $staLimit && ! $this->canApproveWorkforce($req->module_type, $req->station)) {
            abort(403);
        }

        $this->decisionRequestId = $id;
        $this->decisionAction = $action;
        $this->decisionNotes = '';
        $this->decisionOverrideReason = (string) ($req->conflict_override_reason ?? '');
        $this->resetErrorBag();
        $this->showDecisionModal = true;
    }

    public function closeDecisionModal(): void
    {
        $this->showDecisionModal = false;
        $this->decisionRequestId = null;
        $this->decisionNotes = '';
        $this->decisionOverrideReason = '';
        $this->resetErrorBag();
    }

    public function confirmDecision(RosterScheduleRequestService $service): void
    {
        if (! $this->decisionRequestId) {
            return;
        }

        $req = RosterScheduleRequest::findOrFail($this->decisionRequestId);
        $staLimit = $this->workforceStationLimit();
        if ($staLimit !== null && strtoupper((string) $req->station) !== $staLimit && ! $this->canApproveWorkforce($req->module_type, $req->station)) {
            abort(403);
        }

        $user = auth()->user();
        $notes = $this->decisionNotes !== '' ? $this->decisionNotes : null;
        $overrideReason = $this->decisionOverrideReason !== '' ? $this->decisionOverrideReason : null;

        if ($this->decisionAction === 'approve') {
            abort_unless($this->canApproveWorkforce($req->module_type, $req->station), 403);
            $updated = $service->approve($req, $user, $notes, $overrideReason);
            $msg = "Approved {$updated->request_no}: {$updated->employee_name} roster updated to {$updated->target_code}.";
            session()->flash('success', $msg);
            $this->dispatch('cbm-approved', ['title' => 'Approved', 'message' => $msg]);
        } elseif ($this->decisionAction === 'reject') {
            abort_unless($this->canApproveWorkforce($req->module_type, $req->station), 403);
            $updated = $service->reject($req, $user, $notes);
            session()->flash('success', "Rejected {$updated->request_no}. Prior roster schedule remains active.");
        } else {
            abort_unless($this->canRequestWorkforce() || $this->canApproveWorkforce($req->module_type, $req->station), 403);
            $updated = $service->cancel($req, $user, $notes);
            session()->flash('success', "Cancelled {$updated->request_no}. Prior roster schedule restored if previously synced.");
        }

        $this->closeDecisionModal();
    }

    public function approveRequestNow(RosterScheduleRequestService $service, int $id): void
    {
        $req = RosterScheduleRequest::findOrFail($id);
        abort_unless($this->canApproveWorkforce($req->module_type, $req->station), 403);

        $staLimit = $this->workforceStationLimit();
        if ($staLimit !== null && strtoupper((string) $req->station) !== $staLimit && ! $this->canApproveWorkforce($req->module_type, $req->station)) {
            abort(403);
        }

        try {
            $updated = $service->approve($req, auth()->user());
            $msg = "Approved {$updated->request_no}: {$updated->employee_name} roster updated to {$updated->target_code}.";
            session()->flash('success', $msg);
            $this->dispatch('cbm-approved', ['title' => 'Approved', 'message' => $msg]);
        } catch (ValidationException $e) {
            $this->decisionRequestId = $id;
            $this->decisionAction = 'approve';
            $this->decisionNotes = '';
            $this->decisionOverrideReason = (string) ($req->conflict_override_reason ?? '');
            $this->showDecisionModal = true;
            foreach ($e->errors() as $key => $msgs) {
                foreach ($msgs as $msg) {
                    $this->addError($key, $msg);
                }
            }
        }
    }

    public function rejectRequestNow(RosterScheduleRequestService $service, int $id): void
    {
        $req = RosterScheduleRequest::findOrFail($id);
        abort_unless($this->canApproveWorkforce($req->module_type, $req->station), 403);

        $staLimit = $this->workforceStationLimit();
        if ($staLimit !== null && strtoupper((string) $req->station) !== $staLimit && ! $this->canApproveWorkforce($req->module_type, $req->station)) {
            abort(403);
        }

        $updated = $service->reject($req, auth()->user());
        session()->flash('success', "Rejected {$updated->request_no}. Prior roster schedule remains active.");
    }

    public function completeTrainingRequestNow(RosterScheduleRequestService $service, int $id): void
    {
        abort_unless($this->canApproveWorkforce() || $this->canRequestWorkforce(), 403);

        $req = RosterScheduleRequest::findOrFail($id);
        $staLimit = $this->workforceStationLimit();
        if ($staLimit !== null && strtoupper((string) $req->station) !== $staLimit) {
            abort(403);
        }

        if ($service->markTrainingRequestCompleted($req, null, auth()->user())) {
            session()->flash('success', "Completed {$req->request_no}: updated training record for {$req->employee_name}.");
        } else {
            session()->flash('error', "Unable to complete {$req->request_no}: request must be an approved TR schedule.");
        }
    }

    public function toggleSelectAllPendingRequests(?string $moduleType = null): void
    {
        abort_unless($this->canApproveWorkforce(), 403);

        $pendingIds = $this->queryWorkforceRequests($moduleType, $this->resolveHostStationFilter())
            ->where('status', RosterScheduleRequest::STATUS_PENDING)
            ->limit(500)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $current = array_map('intval', $this->selectedRequestIds);
        $allSelected = $pendingIds !== [] && array_diff($pendingIds, $current) === [];

        $this->selectedRequestIds = $allSelected ? [] : $pendingIds;
    }

    public function clearSelectedRequests(): void
    {
        $this->selectedRequestIds = [];
    }

    public function bulkApproveSelected(RosterScheduleRequestService $service): void
    {
        abort_unless($this->canApproveWorkforce(), 403);

        $ids = array_values(array_unique(array_filter(array_map('intval', $this->selectedRequestIds))));
        if ($ids === []) {
            session()->flash('error', 'Select at least one pending request to approve.');

            return;
        }

        $user = auth()->user();
        $staLimit = $this->workforceStationLimit();
        $requests = RosterScheduleRequest::whereIn('id', $ids)
            ->where('status', RosterScheduleRequest::STATUS_PENDING)
            ->orderBy('id')
            ->get();

        $approved = 0;
        $errors = [];

        foreach ($requests as $req) {
            if (! $this->canApproveWorkforce($req->module_type, $req->station)) {
                $errors[] = "{$req->request_no}: Anda tidak terdaftar sebagai approver untuk modul/station ini.";

                continue;
            }
            try {
                $service->approve($req, $user);
                $approved++;
            } catch (ValidationException $e) {
                $firstMsg = collect($e->errors())->flatten()->first() ?: 'Schedule conflict';
                $errors[] = "{$req->request_no} ({$req->employee_name}): {$firstMsg}";
            }
        }

        $this->selectedRequestIds = [];

        if ($approved > 0) {
            $msg = "Bulk approved {$approved} request(s) and updated active Roster schedules.";
            session()->flash('success', $msg);
            $this->dispatch('cbm-approved', ['title' => 'Bulk Approved', 'message' => $msg]);
        }
        if ($errors !== []) {
            session()->flash('error', implode(' | ', array_slice($errors, 0, 5)));
        }
    }

    public function bulkRejectSelected(RosterScheduleRequestService $service): void
    {
        abort_unless($this->canApproveWorkforce(), 403);

        $ids = array_values(array_unique(array_filter(array_map('intval', $this->selectedRequestIds))));
        if ($ids === []) {
            session()->flash('error', 'Select at least one pending request to reject.');

            return;
        }

        $user = auth()->user();
        $staLimit = $this->workforceStationLimit();
        $requests = RosterScheduleRequest::whereIn('id', $ids)
            ->where('status', RosterScheduleRequest::STATUS_PENDING)
            ->orderBy('id')
            ->get();

        $rejected = 0;
        foreach ($requests as $req) {
            if (! $this->canApproveWorkforce($req->module_type, $req->station)) {
                continue;
            }
            $service->reject($req, $user, 'Bulk rejected by approver');
            $rejected++;
        }

        $this->selectedRequestIds = [];
        session()->flash('success', "Bulk rejected {$rejected} request(s). Prior roster schedules remain active.");
    }

    public function exportWorkforceRequests(?string $moduleType = null)
    {
        if (method_exists($this, 'canView')) {
            abort_unless($this->canView(), 403);
        } else {
            abort_unless($this->canRequestWorkforce() || $this->canApproveWorkforce(), 403);
        }

        $mod = $moduleType !== null && $moduleType !== '' ? $moduleType : null;
        $staFilter = $this->resolveHostStationFilter();
        $rows = $this->queryWorkforceRequests($mod, $staFilter)->get();

        $moduleTitle = match ($mod) {
            RosterScheduleRequest::MODULE_TRAINING => 'TRAINING SCHEDULE REQUESTS (TR)',
            RosterScheduleRequest::MODULE_SPD => 'OFFICIAL TRAVEL REQUESTS (SPD)',
            RosterScheduleRequest::MODULE_ASSESSMENT => 'ASSESSMENT SCHEDULE REQUESTS (ASM)',
            default => 'WORKFORCE SCHEDULE REQUESTS (TR / SPD / ASM)',
        };
        $filePrefix = match ($mod) {
            RosterScheduleRequest::MODULE_TRAINING => 'Training-Requests',
            RosterScheduleRequest::MODULE_SPD => 'SPD-Requests',
            RosterScheduleRequest::MODULE_ASSESSMENT => 'Assessment-Requests',
            default => 'Workforce-Requests',
        };
        $staLabel = $staFilter ?: ($this->reqStationFilter !== '' ? strtoupper(trim($this->reqStationFilter)) : 'All Stations');

        $metadata = [
            'Module Scope' => $mod ? (RosterScheduleRequest::MODULE_LABELS[$mod] ?? strtoupper($mod)) : 'All (TR / SPD / ASM)',
            'Station Filter' => $staLabel,
            'Status Filter' => $this->reqStatusFilter !== '' ? ucfirst($this->reqStatusFilter) : 'All Statuses',
            'Search Query' => $this->reqSearch !== '' ? $this->reqSearch : 'None',
        ];

        return Excel::download(
            new WorkforceRequestsExport($rows, $metadata, $moduleTitle, 'Request Detail'),
            "{$filePrefix}-".now()->format('Y-m-d').'.xlsx'
        );
    }

    protected function resolveHostStationFilter(): ?string
    {
        $limit = $this->workforceStationLimit();
        if ($limit !== null) {
            return $limit;
        }
        foreach (['station', 'stationFilter'] as $prop) {
            if (property_exists($this, $prop) && is_string($this->{$prop}) && trim($this->{$prop}) !== '') {
                return strtoupper(trim($this->{$prop}));
            }
        }

        return null;
    }

    /**
     * Evaluates live conflict status inside the open Request modal without round-tripping on unrelated submits.
     *
     * @return array<string, mixed>
     */
    public function currentRequestConflictPreview(): array
    {
        if (! $this->showRequestModal || $this->reqSelectedNiks === [] || $this->reqStartDate === '' || $this->reqEndDate === '') {
            return ['ok' => true, 'has_hard_block' => false, 'has_station_block' => false, 'hard_blocks' => [], 'cohort_warnings' => [], 'station_checks' => [], 'capacity_error' => null, 'summary_message' => null];
        }

        return app(TrainingConflictService::class)->assessCandidates(
            $this->reqSelectedNiks,
            $this->reqStartDate,
            $this->reqEndDate,
            $this->reqModuleType === RosterScheduleRequest::MODULE_TRAINING ? $this->reqTrainingCourseId : null,
            $this->reqModuleType === RosterScheduleRequest::MODULE_TRAINING ? $this->reqTrainingSessionId : null,
            $this->editingRequestId
        );
    }

    /**
     * Evaluates conflict status when opening the Approval Decision modal.
     *
     * @return array<string, mixed>|null
     */
    public function decisionConflictPreview(): ?array
    {
        if (! $this->showDecisionModal || $this->decisionAction !== 'approve' || ! $this->decisionRequestId) {
            return null;
        }
        $req = RosterScheduleRequest::find($this->decisionRequestId);
        if (! $req) {
            return null;
        }

        return app(TrainingConflictService::class)->assessCandidates(
            [strtoupper(trim((string) $req->employee_nik))],
            $req->start_date->toDateString(),
            $req->end_date->toDateString(),
            $req->training_course_id,
            $req->training_session_id,
            $req->id
        );
    }

    /**
     * @return Collection<int, TrainingCourse>
     */
    public function trainingCourseOptions(): Collection
    {
        if (! $this->showRequestModal || $this->reqModuleType !== RosterScheduleRequest::MODULE_TRAINING) {
            return collect();
        }

        return TrainingCourse::query()
            ->where('is_active', true)
            ->orderByDesc('is_recurrent')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'category', 'typical_duration_days']);
    }

    /**
     * @return Collection<int, TrainingSession>
     */
    public function bookableSessionOptions(): Collection
    {
        if (! $this->showRequestModal || $this->reqModuleType !== RosterScheduleRequest::MODULE_TRAINING) {
            return collect();
        }

        return TrainingSession::query()
            ->with('course:id,code,name')
            ->whereDate('end_date', '>=', today()->toDateString())
            ->whereIn('status', TrainingSession::BOOKABLE_STATUSES)
            ->when($this->reqTrainingCourseId, fn (Builder $q) => $q->where('training_course_id', $this->reqTrainingCourseId))
            ->orderBy('start_date')
            ->get();
    }

    protected function resolveWorkforceAnchorDate(): string
    {
        foreach (['activeDate', 'date'] as $prop) {
            if (property_exists($this, $prop) && is_string($this->{$prop}) && $this->{$prop} !== '') {
                return $this->{$prop};
            }
        }

        return now()->toDateString();
    }

    protected function queryWorkforceRequests(?string $moduleType = null, ?string $stationFilter = null): Builder
    {
        $limits = $this->workforceStationLimits();
        $selectedSta = ($stationFilter !== null && $stationFilter !== '')
            ? strtoupper(trim($stationFilter))
            : ($this->reqStationFilter !== '' ? strtoupper(trim($this->reqStationFilter)) : null);

        if ($selectedSta !== null && $limits !== null && ! in_array($selectedSta, $limits, true)) {
            $selectedSta = null;
        }

        $divId = $this->reqDivisionFilter !== '' ? (int) $this->reqDivisionFilter : null;
        $teamVal = $this->reqTeamFilter !== '' ? strtoupper(trim($this->reqTeamFilter)) : null;

        return RosterScheduleRequest::query()
            ->with(['requester:id,name', 'approver:id,name', 'rejector:id,name', 'employee.division:id,name'])
            ->when($moduleType !== null && $moduleType !== '', fn (Builder $q) => $q->where('module_type', $moduleType))
            ->when($selectedSta !== null, fn (Builder $q) => $q->whereRaw('UPPER(station) = ?', [$selectedSta]))
            ->when($selectedSta === null && $limits !== null, fn (Builder $q) => $q->whereIn(DB::raw('UPPER(station)'), $limits))
            ->when($teamVal, fn (Builder $q) => $q->whereRaw('UPPER(team) = ?', [$teamVal]))
            ->when($divId, function (Builder $q) use ($divId): void {
                $q->where(function (Builder $sub) use ($divId): void {
                    $sub->whereHas('employee', fn (Builder $empQ) => $empQ->where('division_id', $divId))
                        ->orWhereIn(
                            DB::raw('UPPER(TRIM(employee_nik))'),
                            Employee::where('division_id', $divId)->selectRaw('UPPER(TRIM(nik))')
                        );
                });
            })
            ->when($this->reqStatusFilter !== '', fn (Builder $q) => $q->where('status', $this->reqStatusFilter))
            ->when($this->reqSearch !== '', function (Builder $q): void {
                $needle = '%'.trim($this->reqSearch).'%';
                $q->where(function (Builder $sub) use ($needle): void {
                    $sub->where('request_no', 'like', $needle)
                        ->orWhere('employee_nik', 'like', $needle)
                        ->orWhere('employee_name', 'like', $needle)
                        ->orWhere('station', 'like', $needle)
                        ->orWhere('team', 'like', $needle)
                        ->orWhere('title', 'like', $needle)
                        ->orWhere('location', 'like', $needle)
                        ->orWhere('origin_station', 'like', $needle)
                        ->orWhere('transport_mode', 'like', $needle)
                        ->orWhere('reference_no', 'like', $needle)
                        ->orWhereHas('employee.division', fn (Builder $dQ) => $dQ->where('name', 'like', $needle));
                });
            })
            ->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'approved' THEN 2 WHEN 'rejected' THEN 3 ELSE 4 END")
            ->orderByDesc('start_date')
            ->orderByDesc('id');
    }
}
