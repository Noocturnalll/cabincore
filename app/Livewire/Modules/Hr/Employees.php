<?php

namespace App\Livewire\Modules\Hr;

use App\Exports\EmployeeExport;
use App\Exports\IdCardPasTemplateExport;
use App\Exports\QuickExpiryMonitorExport;
use App\Models\CbmStation;
use App\Models\Division;
use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\EmployeeTrainingHistory;
use App\Models\Position;
use App\Models\RegistryRecord;
use App\Models\RosterScheduleRequest;
use App\Models\TrainingCourse;
use App\Models\TrainingSession;
use App\Services\Hr\EmployeeSqlExporter;
use App\Services\Hr\HrExcelImporter;
use App\Services\Roster\RosterManpowerService;
use App\Services\Roster\RosterScheduleRequestService;
use App\Services\Training\TrainingConflictService;
use App\Services\Training\TrainingPredictionService;
use App\Support\ExpiryStatus;
use App\Support\ScrollPaginator;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Employee Database (Development & GA): unifies personnel profiles with the 4 mandatory
 * expiring domains (Airport Pass, Contract, ID Card, Training) and 3-2-1 month attention tiers.
 * Division admins are strictly scoped to their own division; hr.view_all sees all divisions.
 */
class Employees extends Component
{
    use WithFileUploads, WithPagination;

    public $importFile = null;

    public bool $isImportOpen = false;

    public bool $updateExisting = true;

    #[Url(as: 'view')]
    public string $viewMode = 'all'; // all | quick_expiry

    #[Url(as: 'qwin')]
    public string $quickWindowFilter = ''; // '', expired, critical, attention, window_4_2

    /** @var array<int, string> */
    public array $selectedQuickKeys = [];

    public string $bulkExpiryDate = '';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'company')]
    public string $companyFilter = '';

    #[Url(as: 'division')]
    public string $divisionFilter = '';

    #[Url(as: 'station')]
    public string $stationFilter = '';

    #[Url(as: 'aoc')]
    public string $aocFilter = '';

    #[Url(as: 'domain')]
    public string $expiryFilter = ''; // '', any, pas, contract, id_card, id_card_missing, training, assessment, passport

    #[Url(as: 'tier')]
    public string $tierFilter = ''; // '', urgent, expired, critical, attention, early_notice, missing

    #[Url(as: 'status')]
    public string $statusFilter = ''; // '', Aktif, Nonaktif, Cuti, Resign

    #[Url(as: 'sort')]
    public string $sortBy = 'attention'; // attention, name, nik, station

    #[Url]
    public int $perPage = 50;

    // Edit / Create Modal
    public bool $isOpen = false;

    public string $modalTab = 'profile'; // profile, contract, id_passport, pas, training, assessment

    #[Locked]
    public ?int $employeeId = null;

    public string $nik = '';

    public string $name = '';

    public $division_id = null;

    public $position_id = null;

    public ?string $station = null;

    public ?string $aoc = null;

    public ?string $job_title = null;

    public ?string $company = null;

    public ?string $directorate = null;

    public ?string $supervisor_name = null;

    public ?string $phone = null;

    public ?string $join_date = null;

    public ?string $resign_date = null;

    public ?string $resign_reason = null;

    public string $status = 'Aktif';

    public string $contract_type = 'PKWT';

    public ?string $contract_start = null;

    public ?string $contract_end = null;

    public ?string $passport_no = null;

    public ?string $passport_expiry = null;

    public ?string $id_card_no = null;

    public ?string $id_card_expiry = null;

    public ?string $pas_no = null;

    public ?string $pas_airport = null;

    public ?string $pas_codes = null;

    public ?string $pas_type = 'Tetap';

    public ?string $pas_valid_until = null;

    public ?string $notes = null;

    // Inline 5th-domain Assessment Quick-Update inside Edit Modal
    public ?int $asmRecordId = null;

    public string $asm_module = 'assess_internal';

    public string $asm_period = '';

    public $asm_score = null;

    public string $asm_grade = 'A';

    public string $asm_assessor = '';

    public ?string $asm_date = null;

    public ?string $asm_valid_until = null;

    public ?string $asm_notes = null;

    /** @var array<int, array<string, mixed>> */
    public array $modalEmployeeTrainings = [];

    /** @var array<int, array<string, mixed>> */
    public array $modalEmployeeAssessments = [];

    // Inline 4th-domain Training Certificate Sub-Form inside Edit Modal
    public ?int $trEditId = null;

    public ?int $trCourseId = null;

    public string $trCourseName = '';

    public string $trCategory = 'Mandatory Training';

    public ?string $trCourseDate = null;

    public ?string $trLastRecurrentDate = null;

    public ?string $trExpiryDate = null;

    public string $trStatus = 'valid';

    public ?string $trNotes = null;

    // Quick Schedule TR Modal (launched straight from 4th domain cell or Edit Modal)
    public bool $isQuickTrOpen = false;

    public string $quickTrNik = '';

    /** @var array<int, string> */
    public array $quickTrSelectedNiks = [];

    public string $quickTrEmpSearch = '';

    public string $quickTrName = '';

    public string $quickTrStation = '';

    public ?int $quickTrCourseId = null;

    public ?int $quickTrSessionId = null;

    public string $quickTrStartDate = '';

    public string $quickTrEndDate = '';

    public string $quickTrStartTime = '08:00';

    public string $quickTrEndTime = '16:00';

    public string $quickTrExpiryDate = '';

    public string $quickTrTitle = '';

    public string $quickTrLocation = '';

    public string $quickTrNotes = '';

    public string $quickTrOverrideReason = '';

    /** @var array<int, array<string, mixed>> */
    public array $quickTrOpenSessions = [];

    /** @var array<int, array<string, mixed>> */
    public array $quickTrSuggestedWindows = [];

    /** @var array<int, array<string, mixed>> */
    public array $quickTrCandidates = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('hr.view'), 403);

        if (! app()->runningUnitTests() && Employee::withTrashed()->count() < 50) {
            try {
                app(\Database\Seeders\InitialEmployeesSeeder::class)->run();
            } catch (\Throwable) {
                // Keep page available if auto-seeding encounters a transient issue.
            }
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCompanyFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDivisionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStationFilter(): void
    {
        $this->resetPage();
    }

    public function updatingAocFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStation(): void
    {
        if (! $this->isFormAiecCgk()) {
            $this->aoc = null;
        }
    }

    public function updatedDivisionId(): void
    {
        if (! $this->isFormAiecCgk()) {
            $this->aoc = null;
        }
    }

    private function isFormAiecCgk(): bool
    {
        if (! $this->division_id) {
            return false;
        }

        $divisionName = Division::whereKey($this->division_id)->value('name');

        return Employee::isAiecCgk($this->station, $divisionName);
    }

    public function updatingExpiryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingTierFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSortBy(): void
    {
        $this->resetPage();
    }

    public function setSortBy(string $sort): void
    {
        $this->sortBy = $this->sortBy === $sort ? 'attention' : $sort;
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $perPage = (int) $this->perPage;
        $this->perPage = in_array($perPage, [15, 25, 50, 100, 1000], true) ? $perPage : 25;
        $this->resetPage();
    }

    public function setDivision(string $id): void
    {
        $this->divisionFilter = $id;
        $this->resetPage();
    }

    public function setStation(string $station): void
    {
        $this->stationFilter = $station;
        $this->resetPage();
    }

    public function setExpiryFilter(string $filter): void
    {
        $this->expiryFilter = $this->expiryFilter === $filter ? '' : $filter;
        $this->resetPage();
    }

    public function setTierFilter(string $tier): void
    {
        $this->tierFilter = $this->tierFilter === $tier ? '' : $tier;
        $this->resetPage();
    }

    public function setStatusFilter(string $status): void
    {
        $this->statusFilter = $this->statusFilter === $status ? '' : $status;
        $this->resetPage();
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = $mode === 'quick_expiry' ? 'quick_expiry' : 'all';
        $this->resetPage();
    }

    public function setQuickWindowFilter(string $win): void
    {
        $this->quickWindowFilter = $this->quickWindowFilter === $win ? '' : $win;
        $this->resetPage();
    }

    public function setModalTab(string $tab): void
    {
        $this->modalTab = in_array($tab, ['profile', 'contract', 'id_passport', 'pas', 'training', 'assessment'], true) ? $tab : 'profile';
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->companyFilter = '';
        $this->divisionFilter = '';
        $this->stationFilter = '';
        $this->aocFilter = '';
        $this->expiryFilter = '';
        $this->tierFilter = '';
        $this->quickWindowFilter = '';
        $this->statusFilter = '';
        $this->sortBy = 'attention';
        $this->resetPage();
    }

    private function canManage(): bool
    {
        return (bool) auth()->user()?->can('hr.manage');
    }

    private function canRequestTr(): bool
    {
        return (bool) auth()->user()?->canAny(['workforce.request', 'hr.manage', 'workforce.approve']);
    }

    private function seesAll(): bool
    {
        return (bool) auth()->user()?->canAny(['hr.view_all', 'workforce.approve']);
    }

    /**
     * Stations the current user may work with (null = All Stations).
     *
     * @return array<int, string>|null
     */
    private function allowedStations(): ?array
    {
        return CbmStation::hrStationsForUser(auth()->user());
    }

    /** Divisions the current user may work with. */
    private function allowedDivisionIds(): ?array
    {
        if ($this->seesAll()) {
            return null;
        }

        $user = auth()->user();
        // Korhub users oversee all divisions within their Korhub stations unless explicitly tied to a single division
        if ($user && ! empty(CbmStation::korhubsForUser($user)) && ! $user->division_id) {
            return null;
        }

        return array_filter([$user?->division_id]);
    }

    private function scoped()
    {
        $ids = $this->allowedDivisionIds();
        $stations = $this->allowedStations();

        return Employee::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('division_id', $ids))
            ->when($stations !== null, function ($q) use ($stations): void {
                if ($stations === []) {
                    $q->whereRaw('1 = 0');

                    return;
                }
                $placeholders = implode(', ', array_fill(0, count($stations), '?'));
                $q->whereRaw("UPPER(TRIM(COALESCE(station, ''))) IN ({$placeholders})", $stations);
            });
    }

    private function findAllowed(int $id): Employee
    {
        return $this->scoped()->findOrFail($id);
    }

    public function create(): void
    {
        abort_unless($this->canManage(), 403);
        $this->resetForm();
        $this->division_id = $this->seesAll() ? null : auth()->user()->division_id;
        $allowedStations = $this->allowedStations();
        if ($allowedStations !== null && ! empty($allowedStations)) {
            $this->station = $allowedStations[0];
        }
        $this->isOpen = true;
    }

    public function edit(int $id, string $initialTab = 'profile'): void
    {
        abort_unless($this->canManage(), 403);
        $e = $this->findAllowed($id);

        $this->employeeId = $e->id;
        $this->nik = $e->nik;
        $this->name = $e->name;
        $this->division_id = $e->division_id;
        $this->position_id = $e->position_id;
        $this->station = $e->station;
        $this->aoc = Employee::normalizeAiecCgkAoc($e->aoc, $e->station, $e->division?->name);
        $this->job_title = $e->job_title;
        $resolvedCompany = $e->resolvedCompany();
        $this->company = in_array($resolvedCompany, ['BAT', 'AAS'], true) ? $resolvedCompany : ($e->company ?: null);
        $this->directorate = $e->directorate;
        $this->supervisor_name = $e->supervisor_name;
        $this->phone = $e->phone;
        $this->join_date = $e->join_date?->format('Y-m-d');
        $this->resign_date = $e->resign_date?->format('Y-m-d');
        $this->resign_reason = $e->resign_reason;
        $this->status = $e->status;
        $this->contract_type = $e->contract_type;
        $this->contract_start = $e->contract_start?->format('Y-m-d');
        $this->contract_end = $e->contract_end?->format('Y-m-d');
        $this->passport_no = $e->passport_no;
        $this->passport_expiry = $e->passport_expiry?->format('Y-m-d');
        $this->id_card_no = $e->id_card_no;
        $this->id_card_expiry = $e->id_card_expiry?->format('Y-m-d');
        $this->notes = $e->notes;

        // Populate inline Airport Pass (PAS Bandara)
        $cleanNik = strtoupper(trim((string) $e->nik));
        $pas = RegistryRecord::query()
            ->where('module', 'pas')
            ->whereIn('data->nik', array_values(array_unique([$e->nik, $cleanNik, strtolower($cleanNik)])))
            ->first();

        $this->pas_no = $pas?->data['pas_no'] ?? null;
        $this->pas_airport = $pas?->data['airport'] ?? ($e->station ?: null);
        $this->pas_codes = $pas?->data['codes'] ?? null;
        $this->pas_type = $pas?->data['pas_type'] ?? 'Tetap';
        $this->pas_valid_until = $pas?->due_date?->format('Y-m-d');

        // Load employee trainings sorted soonest first
        $this->resetTrainingSubForm();
        $this->reloadModalTrainings($cleanNik);

        // Populate inline Assessment (Domain 5)
        $asm = RegistryRecord::query()
            ->whereIn('module', ['assess_internal', 'assess_hc'])
            ->where(function ($q) use ($e, $cleanNik): void {
                $q->whereIn('data->nik', array_values(array_unique([$e->nik, $cleanNik, strtolower($cleanNik)])))
                    ->orWhereRaw('UPPER(TRIM(title)) = ?', [strtoupper(trim((string) $e->name))]);
            })
            ->latest('id')
            ->first();

        $this->asmRecordId = $asm?->id;
        $this->asm_module = $asm?->module ?: 'assess_internal';
        $this->asm_period = (string) ($asm?->data['period'] ?? now()->format('Y-m'));
        $this->asm_score = $asm?->data['score'] ?? null;
        $this->asm_grade = (string) ($asm?->data['grade'] ?? 'A');
        $this->asm_assessor = (string) ($asm?->data['assessor'] ?? (auth()->user()?->name ?? ''));
        $this->asm_date = $asm?->data['assessment_date'] ?? null;
        $this->asm_valid_until = $asm?->due_date?->format('Y-m-d') ?? ($asm?->data['valid_until'] ?? null);
        $this->asm_notes = $asm?->data['notes'] ?? null;
        $this->reloadModalAssessments($cleanNik, (string) $e->name);

        $this->modalTab = in_array($initialTab, ['profile', 'contract', 'id_passport', 'pas', 'training', 'assessment'], true) ? $initialTab : 'profile';
        $this->resetErrorBag();
        $this->isOpen = true;
    }

    public function save(HrExcelImporter $importer): void
    {
        abort_unless($this->canManage(), 403);

        // Domain-specific partial updates for existing employees (allow updating 1 domain independently)
        if ($this->employeeId !== null && $this->modalTab === 'contract') {
            $this->validate([
                'contract_type' => 'required|in:PKWT,PKWTT',
                'contract_start' => 'nullable|date',
                'contract_end' => [$this->contract_type === 'PKWT' ? 'required' : 'nullable', 'date', 'after_or_equal:contract_start'],
            ], [
                'contract_end.required' => 'Contract end date is required for PKWT employees.',
                'contract_end.after_or_equal' => 'Contract end date cannot be earlier than contract start date.',
            ]);

            $employee = $this->findAllowed($this->employeeId);
            $employee->update([
                'contract_type' => $this->contract_type,
                'contract_start' => $this->contract_start ?: null,
                'contract_end' => $this->contract_type === 'PKWT' ? $this->contract_end : null,
            ]);

            $this->close();
            $this->dispatch('notify', ['icon' => 'success', 'message' => 'Contract (PKWT/PKWTT) updated.']);

            return;
        }

        if ($this->employeeId !== null && $this->modalTab === 'id_passport') {
            $this->validate([
                'id_card_no' => 'nullable|string|max:50',
                'id_card_expiry' => 'nullable|date',
                'passport_no' => 'nullable|string|max:50',
                'passport_expiry' => ['nullable', 'date', 'required_with:passport_no'],
            ], [
                'passport_expiry.required_with' => 'Passport expiry date is required when a passport number is entered.',
            ]);

            $employee = $this->findAllowed($this->employeeId);
            $employee->update([
                'id_card_no' => $this->id_card_no ?: null,
                'id_card_expiry' => $this->id_card_expiry ?: null,
                'passport_no' => $this->passport_no ?: null,
                'passport_expiry' => $this->passport_no ? $this->passport_expiry : null,
            ]);

            $this->close();
            $this->dispatch('notify', ['icon' => 'success', 'message' => 'ID Card & Passport updated.']);

            return;
        }

        if ($this->employeeId !== null && $this->modalTab === 'pas') {
            $this->validate([
                'pas_no' => 'nullable|string|max:50',
                'pas_airport' => 'nullable|string|max:12',
                'pas_codes' => 'nullable|string|max:50',
                'pas_type' => 'nullable|in:Tetap,Sementara',
                'pas_valid_until' => 'nullable|date',
            ]);

            $employee = $this->findAllowed($this->employeeId);
            $this->syncPasRecordForEmployee($employee, $importer, forceSyncIfExisting: true);

            $this->close();
            $this->dispatch('notify', ['icon' => 'success', 'message' => 'Airport Pass (PAS) updated.']);

            return;
        }

        if ($this->employeeId !== null && $this->modalTab === 'training') {
            if ($this->trEditId !== null || $this->trCourseId !== null || trim($this->trCourseName) !== '') {
                $this->saveEmployeeTraining(closeAfter: true);

                return;
            }

            $this->close();
            $this->dispatch('notify', ['icon' => 'success', 'message' => 'Training summary synced.']);

            return;
        }

        if ($this->employeeId !== null && $this->modalTab === 'assessment') {
            $this->validate([
                'asm_module' => ['required', Rule::in(['assess_internal', 'assess_hc'])],
                'asm_period' => ['required', 'string', 'max:255'],
                'asm_score' => ['required', 'numeric', 'min:0', 'max:1000000'],
                'asm_grade' => ['nullable', Rule::in(['A', 'B', 'C', 'D', 'E'])],
                'asm_assessor' => ['nullable', 'string', 'max:255'],
                'asm_date' => ['nullable', 'date'],
                'asm_valid_until' => ['nullable', 'date'],
                'asm_notes' => ['nullable', 'string', 'max:2000'],
            ]);

            $employee = $this->findAllowed($this->employeeId);
            $this->syncAssessmentFor($employee);

            $this->close();
            $this->dispatch('notify', ['icon' => 'success', 'message' => 'Assessment record & expiry updated.']);

            return;
        }

        $allowed = $this->allowedDivisionIds();
        $this->validate([
            'nik' => ['required', 'string', 'max:50', Rule::unique('employees', 'nik')->ignore($this->employeeId)->whereNull('deleted_at')],
            'name' => 'required|string|max:255',
            'division_id' => ['required', 'integer', 'exists:divisions,id', $allowed === null ? 'nullable' : Rule::in($allowed)],
            'position_id' => 'nullable|integer|exists:positions,id',
            'station' => 'nullable|string|max:12',
            'aoc' => ['nullable', 'string', Rule::in(Employee::AIEC_CGK_AOCS)],
            'job_title' => 'nullable|string|max:120',
            'company' => 'nullable|in:BAT,AAS',
            'directorate' => 'nullable|string|max:40',
            'supervisor_name' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:30',
            'join_date' => 'nullable|date',
            'resign_date' => 'nullable|date',
            'resign_reason' => 'nullable|string|max:500',
            'status' => 'required|in:Aktif,Nonaktif,Resign,Cuti',
            'contract_type' => 'required|in:PKWT,PKWTT',
            'contract_start' => 'nullable|date',
            'contract_end' => [$this->contract_type === 'PKWT' && ! in_array($this->status, ['Resign', 'Nonaktif'], true) ? 'required' : 'nullable', 'date', 'after_or_equal:contract_start'],
            'passport_no' => 'nullable|string|max:50',
            'passport_expiry' => ['nullable', 'date', 'required_with:passport_no'],
            'id_card_no' => 'nullable|string|max:50',
            'id_card_expiry' => 'nullable|date',
            'pas_no' => 'nullable|string|max:50',
            'pas_airport' => 'nullable|string|max:12',
            'pas_codes' => 'nullable|string|max:50',
            'pas_type' => 'nullable|in:Tetap,Sementara',
            'pas_valid_until' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ], [
            'contract_end.required' => 'Contract end date is required for PKWT employees.',
            'contract_end.after_or_equal' => 'Contract end date cannot be earlier than contract start date.',
            'passport_expiry.required_with' => 'Passport expiry date is required when a passport number is entered.',
            'division_id.in' => 'You can only manage employees within your own division.',
        ]);

        $cleanNik = trim($this->nik);
        $cleanStation = $this->station !== null && trim($this->station) !== '' ? strtoupper(trim($this->station)) : null;

        $allowedStations = $this->allowedStations();
        if ($allowedStations !== null && ($cleanStation === null || ! in_array($cleanStation, $allowedStations, true))) {
            $this->addError('station', 'You can only manage employees within your assigned station(s).');

            return;
        }

        $divisionName = Division::whereKey($this->division_id)->value('name');
        $resolvedAoc = Employee::normalizeAiecCgkAoc($this->aoc, $cleanStation, $divisionName);

        $data = [
            'nik' => $cleanNik,
            'name' => trim($this->name),
            'division_id' => $this->division_id,
            'position_id' => $this->position_id ?: null,
            'station' => $cleanStation,
            'aoc' => $resolvedAoc,
            'job_title' => $this->job_title !== null && trim($this->job_title) !== '' ? trim($this->job_title) : null,
            'company' => $this->company ? TrainingCourse::normalizeCompanyCode($this->company) : null,
            'directorate' => $this->directorate !== null && trim($this->directorate) !== '' ? trim($this->directorate) : null,
            'supervisor_name' => $this->supervisor_name !== null && trim($this->supervisor_name) !== '' ? trim($this->supervisor_name) : null,
            'phone' => $this->phone ?: null,
            'join_date' => $this->join_date ?: null,
            'resign_date' => $this->status === 'Resign' ? ($this->resign_date ?: now()->toDateString()) : ($this->resign_date ?: null),
            'resign_reason' => $this->resign_reason ?: null,
            'status' => $this->status,
            'contract_type' => $this->contract_type,
            'contract_start' => $this->contract_start ?: null,
            'contract_end' => $this->contract_type === 'PKWT' ? $this->contract_end : null,
            'passport_no' => $this->passport_no ?: null,
            'passport_expiry' => $this->passport_no ? $this->passport_expiry : null,
            'id_card_no' => $this->id_card_no ?: null,
            'id_card_expiry' => $this->id_card_expiry ?: null,
            'notes' => $this->notes ?: null,
        ];

        if ($this->employeeId) {
            $employee = $this->findAllowed($this->employeeId);
            $oldUpperNik = strtoupper(trim((string) $employee->nik));
            $employee->update($data);

            EmployeeTraining::query()
                ->where(function ($q) use ($employee, $oldUpperNik): void {
                    $q->where('employee_id', $employee->id)
                        ->orWhereRaw('UPPER(employee_nik) = ?', [$oldUpperNik]);
                })
                ->update(array_filter([
                    'employee_id' => $employee->id,
                    'employee_nik' => $employee->nik,
                    'employee_name' => $employee->name,
                    'station' => $employee->station,
                    'job_title' => $employee->job_title,
                    'company' => $employee->resolvedCompany(),
                ], static fn ($v): bool => $v !== null && $v !== ''));

            $employee->load(['division:id,name', 'position:id,name']);
            $newUpperNik = strtoupper(trim((string) $employee->nik));
            $syncNiks = array_values(array_unique(array_filter([$oldUpperNik, $newUpperNik])));
            if ($syncNiks !== []) {
                $placeholders = implode(', ', array_fill(0, count($syncNiks), '?'));
                $todayStr = now()->toDateString();
                $monthStartStr = now()->startOfMonth()->toDateString();

                DB::table('roster_entries')
                    ->whereRaw("UPPER(TRIM(employee_id)) IN ({$placeholders})", $syncNiks)
                    ->whereDate('work_date', '>=', $monthStartStr)
                    ->update([
                        'employee_name' => $employee->name,
                        'aoc' => $resolvedAoc,
                    ]);

                $upcomingRosterUpdates = [
                    'employee_name' => $employee->name,
                    'aoc' => $resolvedAoc,
                    'updated_at' => now(),
                ];
                $canonicalTeam = $employee->canonicalTeam();
                if ($canonicalTeam !== null) {
                    $upcomingRosterUpdates['team'] = $canonicalTeam;
                }
                $canonicalPos = trim((string) ($employee->position?->name ?: ($employee->job_title ?: '')));
                if ($canonicalPos !== '') {
                    $upcomingRosterUpdates['position'] = $canonicalPos;
                }

                $targetSta = ($employee->station !== null && trim((string) $employee->station) !== '')
                    ? strtoupper(trim((string) $employee->station))
                    : null;

                $upcomingRows = DB::table('roster_entries')
                    ->whereRaw("UPPER(TRIM(employee_id)) IN ({$placeholders})", $syncNiks)
                    ->whereDate('work_date', '>=', $todayStr)
                    ->get(['id', 'work_date', 'station', 'employee_id']);

                foreach ($upcomingRows as $row) {
                    $rowUpdates = $upcomingRosterUpdates;
                    if ($targetSta !== null && strtoupper(trim((string) $row->station)) !== $targetSta) {
                        $conflict = DB::table('roster_entries')
                            ->where('id', '!=', $row->id)
                            ->whereDate('work_date', substr((string) $row->work_date, 0, 10))
                            ->whereRaw('UPPER(TRIM(station)) = ?', [$targetSta])
                            ->whereRaw('UPPER(TRIM(employee_id)) = ?', [strtoupper(trim((string) $row->employee_id))])
                            ->exists();
                        if (! $conflict) {
                            $rowUpdates['station'] = $targetSta;
                        }
                    }

                    DB::table('roster_entries')
                        ->where('id', $row->id)
                        ->update($rowUpdates);
                }

                $upcomingAttUpdates = [
                    'employee_name' => $employee->name,
                    'updated_at' => now(),
                ];
                if ($employee->station !== null && trim((string) $employee->station) !== '') {
                    $upcomingAttUpdates['station'] = strtoupper(trim((string) $employee->station));
                }
                DB::table('attendance_records')
                    ->whereRaw("UPPER(TRIM(employee_nik)) IN ({$placeholders})", $syncNiks)
                    ->whereDate('work_date', '>=', $todayStr)
                    ->update($upcomingAttUpdates);

                if ($employee->isSeparatedOn($todayStr)) {
                    $cutoff = $employee->resign_date?->toDateString() ?? $todayStr;
                    DB::table('roster_entries')
                        ->whereRaw("UPPER(TRIM(employee_id)) IN ({$placeholders})", $syncNiks)
                        ->whereDate('work_date', '>=', $cutoff)
                        ->delete();
                }
            }

            $msg = 'Employee record updated.';
        } else {
            $employee = Employee::create($data);
            $msg = 'Employee added.';
        }

        // Sync inline Airport Pass (PAS Bandara) record only if PAS details were filled
        $this->syncPasRecordForEmployee($employee, $importer, forceSyncIfExisting: false);

        $this->close();
        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
    }

    private function syncPasRecordForEmployee(Employee $employee, HrExcelImporter $importer, bool $forceSyncIfExisting = false): void
    {
        $cleanNik = trim((string) $employee->nik);
        $upperNik = strtoupper($cleanNik);
        $cleanStation = $employee->station ? strtoupper(trim((string) $employee->station)) : null;

        $existingPas = RegistryRecord::query()
            ->where('module', 'pas')
            ->whereIn('data->nik', array_values(array_unique([$cleanNik, $upperNik, strtolower($upperNik)])))
            ->first();

        $hasPasInput = ($this->pas_valid_until !== null && $this->pas_valid_until !== '')
            || ($this->pas_no !== null && trim($this->pas_no) !== '')
            || ($this->pas_codes !== null && trim($this->pas_codes) !== '');

        if (! $hasPasInput && ! ($forceSyncIfExisting && $existingPas !== null)) {
            return;
        }

        $pasRecord = $existingPas ?? new RegistryRecord(['module' => 'pas']);
        $codes = $this->pas_codes !== null && trim($this->pas_codes) !== ''
            ? $importer->pasCodes($this->pas_codes)
            : ($pasRecord->data['codes'] ?? null);
        $airport = $this->pas_airport !== null && trim($this->pas_airport) !== ''
            ? strtoupper(trim($this->pas_airport))
            : ($cleanStation ?: ($pasRecord->data['airport'] ?? ''));

        $pasRecord->fill([
            'division_id' => $employee->division_id,
            'title' => $employee->name,
            'due_date' => $this->pas_valid_until ?: $pasRecord->due_date,
            'data' => array_merge($pasRecord->data ?? [], array_filter([
                'nik' => $cleanNik,
                'holder' => $employee->name,
                'airport' => $airport !== '' ? $airport : null,
                'pas_no' => $this->pas_no !== null && trim($this->pas_no) !== '' ? trim($this->pas_no) : ($pasRecord->data['pas_no'] ?? null),
                'codes' => $codes ?: null,
                'pas_type' => $this->pas_type ?: ($pasRecord->data['pas_type'] ?? 'Tetap'),
                'valid_until' => $this->pas_valid_until ?: $pasRecord->due_date?->toDateString(),
            ], static fn ($v): bool => $v !== null && $v !== '')),
        ])->save();
    }

    private function findPasFor(string $nik): ?RegistryRecord
    {
        $cleanNik = trim($nik);
        $upperNik = strtoupper($cleanNik);

        return RegistryRecord::query()
            ->where('module', 'pas')
            ->whereIn('data->nik', array_values(array_unique([$cleanNik, $upperNik, strtolower($upperNik)])))
            ->first();
    }

    private function syncPasFor(Employee $employee): void
    {
        $this->syncPasRecordForEmployee($employee, app(HrExcelImporter::class), forceSyncIfExisting: true);
    }

    private function findAssessmentFor(string $nik, ?string $name = null): ?RegistryRecord
    {
        $cleanNik = trim($nik);
        $upperNik = strtoupper($cleanNik);
        $upperName = $name ? strtoupper(trim($name)) : '';

        return RegistryRecord::query()
            ->whereIn('module', ['assess_internal', 'assess_hc'])
            ->where(function ($q) use ($cleanNik, $upperNik, $upperName): void {
                $q->whereIn('data->nik', array_values(array_unique([$cleanNik, $upperNik, strtolower($upperNik)])));
                if ($upperName !== '') {
                    $q->orWhereRaw('UPPER(TRIM(title)) = ?', [$upperName]);
                }
            })
            ->latest('id')
            ->first();
    }

    private function syncAssessmentFor(Employee $employee): void
    {
        $cleanNik = strtoupper(trim((string) $employee->nik));
        $cleanSta = $employee->station ? strtoupper(trim((string) $employee->station)) : null;
        $asmDate = $this->asm_date ? Carbon::parse($this->asm_date)->toDateString() : null;
        $validUntil = $this->asm_valid_until ? Carbon::parse($this->asm_valid_until)->toDateString() : null;

        $payload = [
            'module' => $this->asm_module ?: 'assess_internal',
            'division_id' => $employee->division_id,
            'title' => $employee->name,
            'due_date' => $validUntil,
            'data' => [
                'nik' => $cleanNik !== '' ? $cleanNik : null,
                'employee' => $employee->name,
                'station' => $cleanSta,
                'period' => trim($this->asm_period ?: now()->format('Y-m')),
                'assessment_date' => $asmDate,
                'score' => (float) ($this->asm_score ?? 85),
                'grade' => $this->asm_grade !== '' ? $this->asm_grade : null,
                'assessor' => $this->asm_assessor !== '' ? trim($this->asm_assessor) : null,
                'valid_until' => $validUntil,
                'notes' => $this->asm_notes !== null && trim($this->asm_notes) !== '' ? trim($this->asm_notes) : null,
            ],
        ];

        $existingAsm = $this->asmRecordId ? RegistryRecord::find($this->asmRecordId) : $this->findAssessmentFor($cleanNik, $employee->name);
        if ($existingAsm) {
            $existingAsm->update($payload);
        } else {
            RegistryRecord::create($payload + ['created_by' => auth()->id()]);
        }

        if ($cleanNik !== '' && $asmDate !== null) {
            app(RosterManpowerService::class)->syncDirectDutyToRoster(
                $cleanNik,
                $asmDate,
                $asmDate,
                'ASM',
                ($this->asm_module === 'assess_hc' ? 'HC Assessment' : 'Internal Assessment').' ('.$this->asm_period.')'
            );
        }
    }

    private function reloadModalAssessments(string $nik, string $name): void
    {
        $cleanNik = strtoupper(trim($nik));
        $upperName = strtoupper(trim($name));
        $today = today()->startOfDay();

        $this->modalEmployeeAssessments = RegistryRecord::query()
            ->whereIn('module', ['assess_internal', 'assess_hc'])
            ->where(function ($q) use ($nik, $cleanNik, $upperName): void {
                $q->whereIn('data->nik', array_values(array_unique([$nik, $cleanNik, strtolower($cleanNik)])));
                if ($upperName !== '') {
                    $q->orWhereRaw('UPPER(TRIM(title)) = ?', [$upperName]);
                }
            })
            ->orderByDesc('id')
            ->get()
            ->map(function (RegistryRecord $r) use ($today): array {
                $due = $r->due_date ?? (! empty($r->data['valid_until']) ? Carbon::parse((string) $r->data['valid_until'])->startOfDay() : null);
                $tier = ExpiryStatus::tier($due, 3, 2, 1, $today, treatNullAsMissing: false);
                $days = ExpiryStatus::daysRemaining($due, $today);

                return [
                    'id' => $r->id,
                    'module' => $r->module,
                    'module_label' => $r->module === 'assess_hc' ? 'HC Assessment' : 'Internal Assessment',
                    'period' => (string) ($r->data['period'] ?? '-'),
                    'assessment_date' => (string) ($r->data['assessment_date'] ?? '-'),
                    'score' => $r->data['score'] ?? '-',
                    'grade' => (string) ($r->data['grade'] ?? '-'),
                    'assessor' => (string) ($r->data['assessor'] ?? '-'),
                    'valid_until' => $due?->format('d M Y') ?? '-',
                    'meta' => ExpiryStatus::tierMeta($tier, $days),
                    'notes' => (string) ($r->data['notes'] ?? ''),
                ];
            })
            ->all();
    }

    // =========================================================================
    // Inline Training Certificate CRUD (Tab 4 Partial Domain Update)
    // =========================================================================

    public function updatedTrCourseId(mixed $val): void
    {
        if (! $val) {
            return;
        }

        $course = TrainingCourse::find((int) $val);
        if (! $course) {
            return;
        }

        $this->trCourseName = $course->name;
        $this->trCategory = $course->category ?: 'Mandatory Training';
        $this->recomputeTrExpiryFromCourse($course);
    }

    public function updatedTrCourseDate(): void
    {
        if ($this->trCourseDate) {
            $this->trLastRecurrentDate = $this->trCourseDate;
            if ($this->trCourseId) {
                $course = TrainingCourse::find($this->trCourseId);
                if ($course) {
                    $this->recomputeTrExpiryFromCourse($course);
                }
            }
        }
    }

    public function updatedTrLastRecurrentDate(): void
    {
        if ($this->trCourseId) {
            $course = TrainingCourse::find($this->trCourseId);
            if ($course) {
                $this->recomputeTrExpiryFromCourse($course);
            }
        }
    }

    private function recomputeTrExpiryFromCourse(TrainingCourse $course): void
    {
        $emp = $this->employeeId ? Employee::find($this->employeeId) : null;
        $company = $emp?->resolvedCompany() ?: TrainingCourse::normalizeCompanyCode($this->company);
        $months = $course->validityMonthsForCompany($company)
            ?? TrainingCourse::defaultValidityForName($course->name, $company)
            ?? ($course->aas_validity_months ? (int) $course->aas_validity_months : null)
            ?? ($course->validity_months ? (int) $course->validity_months : null)
            ?? 24;

        if (! $months || $months <= 0) {
            return;
        }

        $base = $this->trLastRecurrentDate ?: $this->trCourseDate;
        if (! $base) {
            return;
        }

        $exp = Carbon::parse($base)->addMonthsNoOverflow($months);
        $this->trExpiryDate = $exp->toDateString();

        if ($exp->isFuture()) {
            $daysRem = Carbon::now()->startOfDay()->diffInDays($exp->copy()->startOfDay(), false);
            if ($daysRem > 90 || in_array($this->trStatus, ['expiring_soon', 'expired', 'scheduled', 'unscheduled'], true)) {
                $this->trStatus = 'valid';
            }
        }
    }

    public function editEmployeeTraining(int $trainingId): void
    {
        abort_unless($this->canManage(), 403);
        $employee = $this->findAllowed((int) $this->employeeId);
        $upperNik = strtoupper(trim((string) $employee->nik));

        $rec = EmployeeTraining::query()
            ->where('id', $trainingId)
            ->where(function ($q) use ($employee, $upperNik): void {
                $q->where('employee_id', $employee->id)
                    ->orWhereRaw('UPPER(employee_nik) = ?', [$upperNik]);
            })
            ->firstOrFail();

        $this->trEditId = $rec->id;
        $this->trCourseId = $rec->training_course_id;
        $this->trCourseName = $rec->course_name;
        $this->trCategory = $rec->category ?: 'Mandatory Training';
        $this->trCourseDate = $rec->course_date?->toDateString();
        $this->trLastRecurrentDate = $rec->last_recurrent_date?->toDateString();
        $this->trExpiryDate = $rec->expiry_date?->toDateString();
        $this->trStatus = $rec->status ?: 'valid';
        $this->trNotes = $rec->notes;
        $this->resetErrorBag();
    }

    public function cancelEmployeeTrainingEdit(): void
    {
        $this->resetTrainingSubForm();
        $this->resetErrorBag();
    }

    public function saveEmployeeTraining(bool $closeAfter = false): void
    {
        abort_unless($this->canManage(), 403);
        $employee = $this->findAllowed((int) $this->employeeId);

        $course = $this->trCourseId ? TrainingCourse::find($this->trCourseId) : null;
        if ($course && trim($this->trCourseName) === '') {
            $this->trCourseName = $course->name;
            $this->trCategory = $course->category ?: $this->trCategory;
        }

        $this->validate([
            'trCourseId' => 'nullable|integer|exists:training_courses,id',
            'trCourseName' => 'required|string|max:255',
            'trCategory' => 'required|string|max:50',
            'trCourseDate' => 'nullable|date',
            'trLastRecurrentDate' => 'nullable|date',
            'trExpiryDate' => 'nullable|date',
            'trStatus' => 'required|in:valid,expiring_soon,expired,scheduled,unscheduled',
            'trNotes' => 'nullable|string|max:1000',
        ]);

        $cleanCourseName = trim($this->trCourseName);
        if (! $course) {
            $course = TrainingCourse::where('name', $cleanCourseName)->first();
        }

        $upperNik = strtoupper(trim((string) $employee->nik));
        $duplicate = EmployeeTraining::query()
            ->whereRaw('UPPER(employee_nik) = ?', [$upperNik])
            ->where('course_name', $cleanCourseName)
            ->when($this->trEditId, fn ($q) => $q->where('id', '!=', $this->trEditId))
            ->first();

        if ($this->trEditId && $duplicate) {
            $this->addError('trCourseName', 'Another certificate record for this course already exists for this employee.');

            return;
        }

        $targetRecord = $this->trEditId
            ? EmployeeTraining::query()
                ->where('id', $this->trEditId)
                ->where(function ($q) use ($employee, $upperNik): void {
                    $q->where('employee_id', $employee->id)
                        ->orWhereRaw('UPPER(employee_nik) = ?', [$upperNik]);
                })
                ->firstOrFail()
            : $duplicate;

        $empCompany = $employee->resolvedCompany()
            ?: ($targetRecord?->company ? TrainingCourse::normalizeCompanyCode($targetRecord->company) : null);
        $months = $course?->validityMonthsForCompany($empCompany)
            ?? TrainingCourse::defaultValidityForName($cleanCourseName, $empCompany);

        $expiry = $this->trExpiryDate ? Carbon::parse($this->trExpiryDate)->startOfDay() : null;
        if (! $expiry && $months && $months > 0) {
            $base = $this->trLastRecurrentDate ?: $this->trCourseDate;
            if ($base) {
                $expiry = Carbon::parse($base)->addMonthsNoOverflow($months)->startOfDay();
            }
        }

        $leadMonths = max(1, (int) ($course?->renewal_lead_months ?: 3));
        $targetNext = $expiry ? $expiry->copy()->subMonthsNoOverflow($leadMonths) : null;

        $status = $this->trStatus;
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

        if ($this->trEditId !== null && $targetRecord) {
            if (! empty($this->trLastRecurrentDate)) {
                $phase = EmployeeTraining::PHASE_RECURRENT;
                $dateChanged = $targetRecord->last_recurrent_date?->toDateString() !== $this->trLastRecurrentDate;
                $completionCount = $dateChanged
                    ? max(2, (int) $targetRecord->completion_count + 1)
                    : max(2, (int) $targetRecord->completion_count);
            } else {
                $phase = EmployeeTraining::PHASE_INITIAL;
                $completionCount = max(1, (int) $targetRecord->completion_count);
            }
        } elseif ($targetRecord !== null) {
            $hasPrior = $targetRecord->course_date !== null || $targetRecord->last_recurrent_date !== null || ! empty($this->trLastRecurrentDate);
            $phase = $hasPrior ? EmployeeTraining::PHASE_RECURRENT : EmployeeTraining::PHASE_INITIAL;
            $completionCount = $hasPrior ? max(2, (int) $targetRecord->completion_count + 1) : 1;
        } else {
            $hasPrior = ! empty($this->trLastRecurrentDate);
            $phase = $hasPrior ? EmployeeTraining::PHASE_RECURRENT : EmployeeTraining::PHASE_INITIAL;
            $completionCount = $hasPrior ? 2 : 1;
        }

        $payload = [
            'employee_id' => $employee->id,
            'employee_nik' => $employee->nik,
            'employee_name' => $employee->name,
            'station' => $employee->station ? strtoupper(trim((string) $employee->station)) : null,
            'job_title' => $employee->job_title,
            'company' => $empCompany,
            'category' => trim($this->trCategory) ?: 'Mandatory Training',
            'training_course_id' => $course?->id,
            'course_name' => $cleanCourseName,
            'phase' => $phase,
            'completion_count' => $completionCount,
            'course_date' => $this->trCourseDate ?: ($targetRecord?->course_date?->toDateString() ?: null),
            'last_recurrent_date' => $this->trLastRecurrentDate ?: null,
            'expiry_date' => $expiry?->toDateString(),
            'target_next_date' => $targetNext?->toDateString(),
            'status' => $status,
            'notes' => $this->trNotes !== null && trim($this->trNotes) !== '' ? trim($this->trNotes) : null,
        ];

        if ($status === 'valid' && $this->trLastRecurrentDate) {
            $payload['schedule_status'] = null;
        }

        if ($targetRecord) {
            $targetRecord->update($payload);
            $savedTraining = $targetRecord->fresh();
        } else {
            $savedTraining = EmployeeTraining::create($payload);
        }

        $completedAt = $this->trLastRecurrentDate ?: $this->trCourseDate;
        if ($completedAt || $expiry) {
            $existsSameHistory = EmployeeTrainingHistory::query()
                ->where('employee_training_id', $savedTraining->id)
                ->where('sequence_no', $completionCount)
                ->whereDate('completed_at', $completedAt ?: today()->toDateString())
                ->exists();

            if (! $existsSameHistory) {
                EmployeeTrainingHistory::create([
                    'employee_training_id' => $savedTraining->id,
                    'employee_id' => $employee->id,
                    'employee_nik' => $upperNik,
                    'training_course_id' => $savedTraining->training_course_id,
                    'company' => $empCompany,
                    'course_name' => $cleanCourseName,
                    'phase' => $phase,
                    'sequence_no' => $completionCount,
                    'completed_at' => $completedAt ?: today()->toDateString(),
                    'expiry_date' => $expiry?->toDateString(),
                    'notes' => $this->trNotes !== null && trim($this->trNotes) !== '' ? trim($this->trNotes) : 'Updated via Employee Database',
                    'created_by' => auth()->id(),
                ]);
            }
        }

        $syncDate = $this->trLastRecurrentDate ?: $this->trCourseDate;
        if ($upperNik !== '' && $syncDate) {
            app(RosterManpowerService::class)->syncDirectDutyToRoster(
                $upperNik,
                (string) $syncDate,
                (string) $syncDate,
                'TR',
                "Training: {$cleanCourseName}"
            );
        }

        $this->reloadModalTrainings($upperNik);
        $this->resetTrainingSubForm();
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Training certificate {$cleanCourseName} updated."]);

        if ($closeAfter) {
            $this->close();
        }
    }

    public function deleteEmployeeTraining(int $trainingId): void
    {
        abort_unless($this->canManage(), 403);
        $employee = $this->findAllowed((int) $this->employeeId);
        $upperNik = strtoupper(trim((string) $employee->nik));

        EmployeeTraining::query()
            ->where('id', $trainingId)
            ->where(function ($q) use ($employee, $upperNik): void {
                $q->where('employee_id', $employee->id)
                    ->orWhereRaw('UPPER(employee_nik) = ?', [$upperNik]);
            })
            ->delete();

        if ($this->trEditId === $trainingId) {
            $this->resetTrainingSubForm();
        }

        $this->reloadModalTrainings($upperNik);
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Training certificate removed.']);
    }

    private function reloadModalTrainings(string $nik): void
    {
        $cleanNik = strtoupper(trim($nik));
        $today = today()->startOfDay();

        $this->modalEmployeeTrainings = EmployeeTraining::query()
            ->whereRaw('UPPER(employee_nik) = ?', [$cleanNik])
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date')
            ->orderBy('course_name')
            ->get()
            ->map(function (EmployeeTraining $t) use ($today): array {
                $tier = $t->attentionTier($today);
                $days = $t->daysRemaining($today);

                return [
                    'id' => $t->id,
                    'training_course_id' => $t->training_course_id,
                    'course_name' => $t->course_name,
                    'company' => TrainingCourse::normalizeCompanyCode($t->company),
                    'phase' => $t->phaseLabel(),
                    'completion_count' => (int) ($t->completion_count ?: 1),
                    'category' => $t->category,
                    'course_date' => $t->course_date?->format('d M Y'),
                    'last_recurrent_date' => $t->last_recurrent_date?->format('d M Y'),
                    'expiry_date' => $t->expiry_date?->format('d M Y'),
                    'tier' => $tier,
                    'meta' => ExpiryStatus::tierMeta($tier, $days),
                    'status' => $t->status,
                    'schedule_status' => $t->schedule_status,
                ];
            })
            ->all();
    }

    private function resetTrainingSubForm(): void
    {
        $this->trEditId = null;
        $this->trCourseId = null;
        $this->trCourseName = '';
        $this->trCategory = 'Mandatory Training';
        $this->trCourseDate = null;
        $this->trLastRecurrentDate = null;
        $this->trExpiryDate = null;
        $this->trStatus = 'valid';
        $this->trNotes = null;
    }

    public function delete(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $this->findAllowed($id)->delete();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Employee deleted.']);
    }

    // =========================================================================
    // Quick Schedule TR Modal (4th Domain Integration + Anti-Overlap Preview)
    // =========================================================================

    public function toggleQuickTrNik(string $nik): void
    {
        $clean = strtoupper(trim($nik));
        if ($clean === '') {
            return;
        }
        if (in_array($clean, $this->quickTrSelectedNiks, true)) {
            $this->quickTrSelectedNiks = array_values(array_diff($this->quickTrSelectedNiks, [$clean]));
        } else {
            $this->quickTrSelectedNiks[] = $clean;
        }
        if (! empty($this->quickTrSelectedNiks)) {
            $this->quickTrNik = $this->quickTrSelectedNiks[0];
        }
    }

    public function selectTopQuickTrCandidates(int $limit = 5): void
    {
        $niks = collect($this->quickTrCandidates)
            ->pluck('nik')
            ->filter()
            ->take(max(1, $limit))
            ->map(fn ($n) => strtoupper(trim((string) $n)))
            ->values()
            ->all();

        if (! empty($niks)) {
            $this->quickTrSelectedNiks = $niks;
            $this->quickTrNik = $niks[0];
        }
    }

    public function clearQuickTrSelectedNiks(): void
    {
        $this->quickTrSelectedNiks = $this->quickTrNik !== '' ? [$this->quickTrNik] : [];
    }

    protected function syncQuickTrExpiryDate(): void
    {
        if ($this->quickTrEndDate === '') {
            return;
        }
        $course = $this->quickTrCourseId ? TrainingCourse::find($this->quickTrCourseId) : null;
        $validityMonths = (int) ($course?->validity_months ?: 24);
        if ($course && ! $course->is_recurrent) {
            $this->quickTrExpiryDate = '';

            return;
        }
        try {
            $this->quickTrExpiryDate = Carbon::parse($this->quickTrEndDate)
                ->addMonths(max(1, $validityMonths))
                ->toDateString();
        } catch (\Throwable) {
            // ignore invalid date input
        }
    }

    protected function loadQuickTrCandidates(?int $courseId, string $primaryNik = ''): void
    {
        $employees = $this->scoped()
            ->where('status', 'active')
            ->orderBy('name')
            ->limit(150)
            ->get(['nik', 'name', 'station', 'company', 'division_id']);

        $recordsByNik = collect();
        if ($courseId) {
            $recordsByNik = EmployeeTraining::query()
                ->where('training_course_id', $courseId)
                ->whereIn('employee_nik', $employees->pluck('nik')->all())
                ->orderBy('expiry_date')
                ->get()
                ->keyBy(fn (EmployeeTraining $r) => strtoupper(trim((string) $r->employee_nik)));
        }

        $today = today();
        $candidates = [];
        foreach ($employees as $emp) {
            $eNik = strtoupper(trim((string) $emp->nik));
            /** @var EmployeeTraining|null $rec */
            $rec = $recordsByNik->get($eNik);
            $expDate = $rec?->expiry_date;
            $predDate = $rec?->target_next_date ?: ($expDate ? $expDate->copy()->subMonths(3) : null);
            $daysLeft = $expDate ? (int) $today->diffInDays($expDate, false) : null;

            $candidates[] = [
                'nik' => $eNik,
                'name' => $emp->name,
                'station' => strtoupper(trim((string) ($emp->station ?: 'CGK'))),
                'expiry_label' => $expDate ? $expDate->format('d M Y') : 'Belum ada',
                'predicted_label' => $predDate ? $predDate->format('d M Y') : 'Segera / Baru',
                'days_left' => $daysLeft,
                'sort_Priority' => $eNik === $primaryNik ? -999999 : ($daysLeft ?? 99999),
            ];
        }

        usort($candidates, fn (array $a, array $b) => $a['sort_Priority'] <=> $b['sort_Priority']);
        $this->quickTrCandidates = array_slice($candidates, 0, 80);
    }

    public function openQuickTrModal(string $nik, ?int $courseId = null): void
    {
        abort_unless($this->canRequestTr(), 403);

        $cleanNik = strtoupper(trim($nik));
        $emp = $this->scoped()->whereRaw('UPPER(nik) = ?', [$cleanNik])->firstOrFail();

        if (! $courseId) {
            $nearest = EmployeeTraining::query()
                ->whereRaw('UPPER(employee_nik) = ?', [$cleanNik])
                ->whereNotNull('expiry_date')
                ->orderBy('expiry_date')
                ->first();
            $courseId = $nearest?->training_course_id;
        }

        $course = $courseId ? TrainingCourse::find($courseId) : null;
        $rec = app(TrainingPredictionService::class)->recommendedSessionsForEmployee($cleanNik, $courseId);

        $defaultSession = collect($rec['open_sessions'])->firstWhere('conflict_free', true) ?? ($rec['open_sessions'][0] ?? null);
        $defaultWin = $rec['suggested_windows'][0] ?? null;

        $this->quickTrNik = $cleanNik;
        $this->quickTrSelectedNiks = [$cleanNik];
        $this->quickTrEmpSearch = '';
        $this->quickTrName = $emp->name;
        $this->quickTrStation = strtoupper(trim((string) ($emp->station ?: 'CGK')));
        $this->quickTrCourseId = $courseId;
        $this->quickTrOpenSessions = $rec['open_sessions'];
        $this->quickTrSuggestedWindows = $rec['suggested_windows'];
        $this->quickTrStartTime = '08:00';
        $this->quickTrEndTime = '16:00';

        if ($defaultSession) {
            $this->quickTrSessionId = (int) $defaultSession['id'];
            $this->quickTrStartDate = $defaultSession['start_date'];
            $this->quickTrEndDate = $defaultSession['end_date'];
            $this->quickTrTitle = $defaultSession['title'];
            $this->quickTrLocation = (string) ($defaultSession['location'] ?? $this->quickTrStation);
        } elseif ($defaultWin) {
            $this->quickTrSessionId = null;
            $this->quickTrStartDate = $defaultWin['start_date'];
            $this->quickTrEndDate = $defaultWin['end_date'];
            $this->quickTrTitle = $course ? $course->name.' Recurrent' : 'Scheduled Training';
            $this->quickTrLocation = $this->quickTrStation;
        } else {
            $start = today()->addDays(2)->toDateString();
            $this->quickTrSessionId = null;
            $this->quickTrStartDate = $start;
            $this->quickTrEndDate = $start;
            $this->quickTrTitle = $course ? $course->name : 'Scheduled Training';
            $this->quickTrLocation = $this->quickTrStation;
        }

        $this->syncQuickTrExpiryDate();
        $this->loadQuickTrCandidates($courseId, $cleanNik);

        $this->quickTrNotes = '';
        $this->quickTrOverrideReason = '';
        $this->resetErrorBag();
        $this->isQuickTrOpen = true;
    }

    public function updatedQuickTrCourseId(mixed $val): void
    {
        if (! $this->isQuickTrOpen || $this->quickTrNik === '') {
            return;
        }

        $courseId = $val ? (int) $val : null;
        $course = $courseId ? TrainingCourse::find($courseId) : null;
        $rec = app(TrainingPredictionService::class)->recommendedSessionsForEmployee($this->quickTrNik, $courseId);

        $this->quickTrOpenSessions = $rec['open_sessions'];
        $this->quickTrSuggestedWindows = $rec['suggested_windows'];

        $defaultSession = collect($rec['open_sessions'])->firstWhere('conflict_free', true);
        if ($defaultSession) {
            $this->quickTrSessionId = (int) $defaultSession['id'];
            $this->quickTrStartDate = $defaultSession['start_date'];
            $this->quickTrEndDate = $defaultSession['end_date'];
            $this->quickTrTitle = $defaultSession['title'];
            $this->quickTrLocation = (string) ($defaultSession['location'] ?? $this->quickTrLocation);
        } else {
            $this->quickTrSessionId = null;
            if ($course) {
                $this->quickTrTitle = $course->name;
            }
            if (! empty($rec['suggested_windows'][0])) {
                $this->quickTrStartDate = $rec['suggested_windows'][0]['start_date'];
                $this->quickTrEndDate = $rec['suggested_windows'][0]['end_date'];
            }
        }
        $this->syncQuickTrExpiryDate();
        $this->loadQuickTrCandidates($courseId, $this->quickTrNik);
    }

    public function updatedQuickTrSessionId(mixed $val): void
    {
        if (! $val) {
            return;
        }
        $session = TrainingSession::find((int) $val);
        if (! $session) {
            return;
        }
        $this->quickTrCourseId = $session->training_course_id;
        $this->quickTrStartDate = $session->start_date->toDateString();
        $this->quickTrEndDate = $session->end_date->toDateString();
        $this->quickTrStartTime = $session->start_time ?: '08:00';
        $this->quickTrEndTime = $session->end_time ?: '16:00';
        $this->quickTrTitle = $session->title;
        $this->quickTrLocation = (string) ($session->location ?? $this->quickTrLocation);
        $this->syncQuickTrExpiryDate();
    }

    public function updatedQuickTrEndDate(): void
    {
        $this->syncQuickTrExpiryDate();
    }

    public function pickQuickTrWindow(string $startDate, string $endDate): void
    {
        $this->quickTrSessionId = null;
        $this->quickTrStartDate = $startDate;
        $this->quickTrEndDate = $endDate;
        $this->syncQuickTrExpiryDate();
    }

    /** @return array<string, mixed> */
    public function quickTrConflictPreview(): array
    {
        $niks = array_values(array_filter(array_unique(
            ! empty($this->quickTrSelectedNiks) ? $this->quickTrSelectedNiks : ($this->quickTrNik !== '' ? [$this->quickTrNik] : [])
        )));

        if (! $this->isQuickTrOpen || empty($niks) || $this->quickTrStartDate === '' || $this->quickTrEndDate === '') {
            return ['ok' => true, 'has_hard_block' => false, 'has_station_block' => false, 'hard_blocks' => [], 'cohort_warnings' => [], 'station_checks' => [], 'capacity_error' => null, 'summary_message' => null];
        }

        return app(TrainingConflictService::class)->assessCandidates(
            $niks,
            $this->quickTrStartDate,
            $this->quickTrEndDate,
            $this->quickTrCourseId,
            $this->quickTrSessionId
        );
    }

    public function submitQuickTr(RosterScheduleRequestService $service): void
    {
        abort_unless($this->canRequestTr(), 403);

        $niks = array_values(array_filter(array_unique(array_map(
            fn ($n) => strtoupper(trim((string) $n)),
            ! empty($this->quickTrSelectedNiks) ? $this->quickTrSelectedNiks : ($this->quickTrNik !== '' ? [$this->quickTrNik] : [])
        ))));

        $this->quickTrSelectedNiks = $niks;
        if (! empty($niks)) {
            $this->quickTrNik = $niks[0];
        }

        $this->validate([
            'quickTrSelectedNiks' => ['required', 'array', 'min:1'],
            'quickTrStartDate' => ['required', 'date'],
            'quickTrEndDate' => ['required', 'date', 'after_or_equal:quickTrStartDate'],
            'quickTrStartTime' => ['required', 'string', 'max:10'],
            'quickTrEndTime' => ['required', 'string', 'max:10'],
            'quickTrExpiryDate' => ['nullable', 'date'],
            'quickTrTitle' => ['required', 'string', 'max:255'],
        ]);

        $course = $this->quickTrCourseId ? TrainingCourse::find($this->quickTrCourseId) : null;

        $createdList = $service->submitBatch($niks, [
            'module_type' => RosterScheduleRequest::MODULE_TRAINING,
            'station' => $this->quickTrStation ?: null,
            'start_date' => $this->quickTrStartDate,
            'end_date' => $this->quickTrEndDate,
            'start_time' => $this->quickTrStartTime ?: '08:00',
            'end_time' => $this->quickTrEndTime ?: '16:00',
            'certificate_expiry_date' => $this->quickTrExpiryDate !== '' ? $this->quickTrExpiryDate : null,
            'title' => $this->quickTrTitle,
            'category' => $course?->category ?: 'Mandatory Recurrent',
            'location' => $this->quickTrLocation !== '' ? $this->quickTrLocation : null,
            'notes' => $this->quickTrNotes !== '' ? $this->quickTrNotes : null,
            'training_course_id' => $this->quickTrCourseId,
            'training_session_id' => $this->quickTrSessionId,
            'conflict_override_reason' => $this->quickTrOverrideReason !== '' ? $this->quickTrOverrideReason : null,
        ], auth()->user());

        $count = count($createdList);
        $first = $createdList[0];
        $this->isQuickTrOpen = false;
        $msg = $count === 1
            ? "Request {$first->request_no} submitted (Pending Approval). Roster updates only after approval."
            : "{$count} pengajuan training berhasil dikirim ({$first->request_no} dkk.) — Menunggu Approval.";
        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
        session()->flash('success', $msg);
    }

    public function closeQuickTr(): void
    {
        $this->isQuickTrOpen = false;
        $this->resetErrorBag();
    }

    public function launchQuickTrFromModal(string $nik, ?int $courseId = null): void
    {
        $this->close();
        $this->openQuickTrModal($nik, $courseId);
    }

    // =========================================================================
    // Excel Export / Bulk ID Card & PAS Template / Auto-Detect Import
    // =========================================================================

    public function exportExcel(): BinaryFileResponse
    {
        abort_unless(auth()->user()?->can('hr.view'), 403);

        $allowedDivisions = $this->allowedDivisionIds();
        $filename = 'Employee Database 4Domain '.date('Y-m-d').'.xlsx';

        return Excel::download(
            new EmployeeExport(
                $this->search,
                $this->divisionFilter,
                $this->expiryFilter,
                $allowedDivisions,
                $this->stationFilter,
                $this->tierFilter,
                $this->sortBy,
                $this->statusFilter,
                $this->companyFilter,
                $this->allowedStations(),
                $this->aocFilter
            ),
            $filename
        );
    }

    public function downloadIdCardTemplate(): BinaryFileResponse
    {
        abort_unless(auth()->user()?->can('hr.view'), 403);

        return Excel::download(
            new IdCardPasTemplateExport(
                $this->allowedDivisionIds(),
                $this->divisionFilter,
                $this->stationFilter,
                $this->allowedStations()
            ),
            'ID Card and PAS Template '.date('Y-m-d').'.xlsx'
        );
    }

    public function exportQuickExpiryExcel(): BinaryFileResponse
    {
        abort_unless(auth()->user()?->can('hr.view'), 403);

        // Render once to populate filtered quick items
        $view = $this->render();
        $data = $view->getData();
        /** @var LengthAwarePaginator $paginator */
        $paginator = $data['quickExpiryItems'];
        $items = isset($data['allFilteredQuickItems'])
            ? collect($data['allFilteredQuickItems'])
            : collect($paginator->items());

        return Excel::download(
            new QuickExpiryMonitorExport($items, [
                'Station Filter' => $this->stationFilter ?: 'All Stations',
                'Domain Filter' => $this->expiryFilter ?: 'All 5 Domains',
                'Window Filter' => $this->quickWindowFilter ?: 'All Expiring <= 4 Mo',
            ]),
            'Expiring Monitor 4 2 1 Mo '.date('Y-m-d').'.xlsx'
        );
    }

    // =========================================================================
    // 1-Click Quick Extend (+1 Yr / +2 Yrs), Renewal Process Toggle & Bulk Actions
    // =========================================================================

    public function quickExtendItem(int $employeeId, string $domainKey, int $months = 12, ?int $trainingRecordId = null): void
    {
        abort_unless($this->canManage(), 403);

        $months = in_array($months, [6, 12, 24, 36], true) ? $months : 12;
        $emp = $this->findAllowed($employeeId);
        $newDateStr = $this->applyDomainExpiryUpdate($emp, $domainKey, null, $months, $trainingRecordId);

        $label = $months === 24 ? '+2 Years' : ($months === 12 ? '+1 Year' : "+{$months} Months");
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "{$emp->name} ({$domainKey}) extended {$label} until {$newDateStr}.",
        ]);
    }

    public function toggleRenewalInProgress(int $employeeId, string $domainKey, ?int $trainingRecordId = null): void
    {
        abort_unless($this->canManage(), 403);

        $emp = $this->findAllowed($employeeId);
        $nowInProcess = $this->setDomainRenewalStatus($emp, $domainKey, null, $trainingRecordId);

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => $nowInProcess
                ? "{$emp->name} ({$domainKey}) marked as Renewal In Progress."
                : "{$emp->name} ({$domainKey}) unmarked from Renewal In Progress.",
        ]);
    }

    public function clearQuickSelection(): void
    {
        $this->selectedQuickKeys = [];
    }

    public function bulkExtendQuickItems(int $months = 12): void
    {
        abort_unless($this->canManage(), 403);

        $months = in_array($months, [6, 12, 24, 36], true) ? $months : 12;
        $count = 0;

        foreach (array_unique($this->selectedQuickKeys) as $key) {
            [$empId, $domainKey, $trId] = array_pad(explode(':', (string) $key), 3, '0');
            $emp = $this->scoped()->find((int) $empId);
            if (! $emp) {
                continue;
            }
            $this->applyDomainExpiryUpdate($emp, (string) $domainKey, null, $months, ((int) $trId) ?: null);
            $count++;
        }

        $this->selectedQuickKeys = [];
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Extended {$count} selected expiring item(s) by +".($months === 24 ? '2 Years' : '1 Year').'.',
        ]);
    }

    public function bulkSetQuickExpiryDate(): void
    {
        abort_unless($this->canManage(), 403);

        $this->validate([
            'bulkExpiryDate' => ['required', 'date'],
        ]);

        $targetDate = Carbon::parse($this->bulkExpiryDate)->toDateString();
        $count = 0;

        foreach (array_unique($this->selectedQuickKeys) as $key) {
            [$empId, $domainKey, $trId] = array_pad(explode(':', (string) $key), 3, '0');
            $emp = $this->scoped()->find((int) $empId);
            if (! $emp) {
                continue;
            }
            $this->applyDomainExpiryUpdate($emp, (string) $domainKey, $targetDate, 12, ((int) $trId) ?: null);
            $count++;
        }

        $this->selectedQuickKeys = [];
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Updated expiry date to {$targetDate} for {$count} selected item(s).",
        ]);
    }

    public function bulkMarkInRenewalProcess(bool $inProgress = true): void
    {
        abort_unless($this->canManage(), 403);

        $count = 0;
        foreach (array_unique($this->selectedQuickKeys) as $key) {
            [$empId, $domainKey, $trId] = array_pad(explode(':', (string) $key), 3, '0');
            $emp = $this->scoped()->find((int) $empId);
            if (! $emp) {
                continue;
            }
            $this->setDomainRenewalStatus($emp, (string) $domainKey, $inProgress, ((int) $trId) ?: null);
            $count++;
        }

        $this->selectedQuickKeys = [];
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => $inProgress
                ? "Marked {$count} selected item(s) as Renewal In Progress."
                : "Cleared Renewal In Progress status for {$count} selected item(s).",
        ]);
    }

    protected function applyDomainExpiryUpdate(
        Employee $emp,
        string $domainKey,
        ?string $explicitDate = null,
        int $months = 12,
        ?int $trainingRecordId = null
    ): string {
        $today = today()->startOfDay();

        if ($domainKey === 'contract') {
            $base = ($emp->contract_end && $emp->contract_end->gt($today)) ? $emp->contract_end->copy() : $today->copy();
            $newDate = $explicitDate ?: $base->addMonthsNoOverflow($months)->toDateString();
            $emp->update([
                'contract_type' => 'PKWT',
                'contract_end' => $newDate,
            ]);
            $this->setDomainRenewalStatus($emp, 'contract', false);

            return $newDate;
        }

        if ($domainKey === 'id_card') {
            $base = ($emp->id_card_expiry && $emp->id_card_expiry->gt($today)) ? $emp->id_card_expiry->copy() : $today->copy();
            $newDate = $explicitDate ?: $base->addMonthsNoOverflow($months)->toDateString();
            $emp->update([
                'id_card_expiry' => $newDate,
            ]);
            $this->setDomainRenewalStatus($emp, 'id_card', false);

            return $newDate;
        }

        if ($domainKey === 'pas') {
            $pas = $this->findPasFor($emp->nik);
            $base = ($pas?->due_date && $pas->due_date->gt($today)) ? $pas->due_date->copy() : $today->copy();
            $newDate = $explicitDate ?: $base->addMonthsNoOverflow($months)->toDateString();
            $this->pas_no = $pas?->data['pas_no'] ?? $this->pas_no;
            $this->pas_airport = $pas?->data['airport'] ?? $emp->station ?? 'CGK';
            $this->pas_codes = $pas?->data['codes'] ?? 'A';
            $this->pas_type = $pas?->data['pas_type'] ?? 'Tetap';
            $this->pas_valid_until = $newDate;
            $this->syncPasFor($emp);
            $this->setDomainRenewalStatus($emp, 'pas', false);

            return $newDate;
        }

        if ($domainKey === 'training') {
            $tr = $trainingRecordId
                ? EmployeeTraining::where('id', $trainingRecordId)->whereRaw('UPPER(employee_nik) = ?', [strtoupper(trim($emp->nik))])->first()
                : EmployeeTraining::whereRaw('UPPER(employee_nik) = ?', [strtoupper(trim($emp->nik))])->whereNotNull('expiry_date')->orderBy('expiry_date')->first();

            $base = ($tr?->expiry_date && $tr->expiry_date->gt($today)) ? $tr->expiry_date->copy() : $today->copy();
            $newDate = $explicitDate ?: $base->addMonthsNoOverflow($months)->toDateString();

            if ($tr) {
                $nextCount = max(2, (int) $tr->completion_count + 1);
                $empCompany = $tr->company ? TrainingCourse::normalizeCompanyCode($tr->company) : $emp->resolvedCompany();
                $tr->update([
                    'company' => $empCompany,
                    'phase' => EmployeeTraining::PHASE_RECURRENT,
                    'completion_count' => $nextCount,
                    'last_recurrent_date' => $today->toDateString(),
                    'expiry_date' => $newDate,
                    'status' => 'valid',
                    'schedule_status' => null,
                ]);

                EmployeeTrainingHistory::create([
                    'employee_training_id' => $tr->id,
                    'employee_id' => $emp->id,
                    'employee_nik' => strtoupper(trim((string) $emp->nik)),
                    'training_course_id' => $tr->training_course_id,
                    'company' => $empCompany,
                    'course_name' => $tr->course_name,
                    'phase' => EmployeeTraining::PHASE_RECURRENT,
                    'sequence_no' => $nextCount,
                    'completed_at' => $today->toDateString(),
                    'expiry_date' => $newDate,
                    'notes' => 'Quick extend via Expiry Monitor',
                    'created_by' => auth()->id(),
                ]);
            }

            return $newDate;
        }

        if ($domainKey === 'assessment') {
            $asm = $this->findAssessmentFor($emp->nik, $emp->name);
            $asmDue = $asm?->due_date ?? (! empty($asm?->data['valid_until']) ? Carbon::parse((string) $asm->data['valid_until']) : null);
            $base = ($asmDue && $asmDue->gt($today)) ? $asmDue->copy() : $today->copy();
            $newDate = $explicitDate ?: $base->addMonthsNoOverflow($months)->toDateString();

            $this->asmRecordId = $asm?->id;
            $this->asm_module = $asm?->module ?: 'assess_internal';
            $this->asm_period = (string) ($asm?->data['period'] ?? now()->format('Y-m'));
            $this->asm_score = $asm?->data['score'] ?? 85;
            $this->asm_grade = (string) ($asm?->data['grade'] ?? 'A');
            $this->asm_assessor = (string) ($asm?->data['assessor'] ?? (auth()->user()?->name ?? ''));
            $this->asm_valid_until = $newDate;
            $this->asm_notes = $asm?->data['notes'] ?? null;
            $this->syncAssessmentFor($emp);
            $this->setDomainRenewalStatus($emp, 'assessment', false);

            return $newDate;
        }

        return $today->toDateString();
    }

    protected function setDomainRenewalStatus(
        Employee $emp,
        string $domainKey,
        ?bool $forceState = null,
        ?int $trainingRecordId = null
    ): bool {
        if ($domainKey === 'training') {
            $tr = $trainingRecordId
                ? EmployeeTraining::where('id', $trainingRecordId)->whereRaw('UPPER(employee_nik) = ?', [strtoupper(trim($emp->nik))])->first()
                : EmployeeTraining::whereRaw('UPPER(employee_nik) = ?', [strtoupper(trim($emp->nik))])->whereNotNull('expiry_date')->orderBy('expiry_date')->first();

            if (! $tr) {
                return false;
            }
            $nextState = $forceState ?? ($tr->status !== 'scheduled');
            $tr->update([
                'status' => $nextState ? 'scheduled' : 'expiring_soon',
                'schedule_status' => $nextState ? 'Renewal In Progress' : null,
            ]);

            return $nextState;
        }

        $cleanNik = strtoupper(trim($emp->nik));
        $rec = RegistryRecord::query()
            ->where('module', 'expiry_renewal')
            ->get()
            ->first(fn (RegistryRecord $r): bool => strtoupper(trim((string) ($r->data['nik'] ?? ''))) === $cleanNik);

        $data = $rec?->data ?? ['nik' => $emp->nik];
        $flagKey = "{$domainKey}_in_progress";
        $nextState = $forceState ?? empty($data[$flagKey]);
        $data[$flagKey] = $nextState;

        if ($rec) {
            $rec->update(['data' => $data]);
        } else {
            RegistryRecord::create([
                'module' => 'expiry_renewal',
                'division_id' => $emp->division_id,
                'title' => $emp->name,
                'data' => $data,
                'created_by' => auth()->id(),
            ]);
        }

        return $nextState;
    }

    public function openImport(): void
    {
        abort_unless($this->canManage(), 403);
        $this->importFile = null;
        $this->isImportOpen = true;
    }

    public function closeImport(): void
    {
        $this->importFile = null;
        $this->isImportOpen = false;
        $this->resetErrorBag();
    }

    public function syncInitialEmployees(): void
    {
        abort_unless($this->canManage(), 403);

        $before = Employee::count();
        app(\Database\Seeders\InitialEmployeesSeeder::class)->run();
        $after = Employee::count();
        $added = max(0, $after - $before);

        $beforeTrainings = EmployeeTraining::count();
        if ($beforeTrainings === 0) {
            app(\Database\Seeders\InitialTrainingsSeeder::class)->run();
        }
        $addedTrainings = max(0, EmployeeTraining::count() - $beforeTrainings);

        $this->resetPage();

        $msg = $added > 0
            ? "Berhasil menarik {$added} data karyawan baru. Total karyawan terdaftar: {$after}."
            : "Data karyawan sudah sinkron. Total karyawan terdaftar: {$after}.";
        if ($addedTrainings > 0) {
            $msg .= " Turut menarik {$addedTrainings} data training.";
        }

        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
    }

    public function exportSql(EmployeeSqlExporter $exporter): StreamedResponse
    {
        abort_unless($this->canManage(), 403);

        $sql = $exporter->buildMysqlDump();
        $filename = 'Employees Data MySQL '.now()->format('Y-m-d').'.sql';

        return response()->streamDownload(function () use ($sql): void {
            echo $sql;
        }, $filename, [
            'Content-Type' => 'application/sql; charset=UTF-8',
        ]);
    }

    public function importExcel(HrExcelImporter $importer): void
    {
        abort_unless($this->canManage(), 403);
        $this->validate([
            'importFile' => 'required|file|extensions:xlsx,xls,xlsm,csv|max:51200',
        ], [], ['importFile' => 'file Excel karyawan']);

        $tmpPath = null;

        try {
            $path = $this->importFile->getRealPath();
            if (! is_string($path) || $path === '' || ! is_file($path) || ! is_readable($path)) {
                $ext = trim((string) $this->importFile->getClientOriginalExtension());
                $base = tempnam(sys_get_temp_dir(), 'cbm_hr_');
                if ($base === false) {
                    throw new \RuntimeException('Tidak dapat membuat file sementara di server.');
                }
                $tmpPath = $ext !== '' ? $base.'.'.$ext : $base;
                if ($tmpPath !== $base) {
                    @unlink($base);
                }
                $stream = $this->importFile->readStream();
                if (! is_resource($stream)) {
                    throw new \RuntimeException('File upload sementara tidak dapat dibaca.');
                }
                $out = fopen($tmpPath, 'wb');
                if ($out === false) {
                    fclose($stream);
                    throw new \RuntimeException('Gagal menyimpan file sementara.');
                }
                stream_copy_to_stream($stream, $out);
                fclose($out);
                fclose($stream);
                $path = $tmpPath;
            }

            $stats = $importer->autoImport($path, false, ! $this->updateExisting);

            $this->closeImport();
            $this->resetPage();

            if (($stats['type'] ?? '') === 'id_card_pas') {
                $message = "ID Card & Airport Pass import completed: {$stats['updated']} employee record updated and {$stats['pas_updated']} Airport Pass record synced.";
            } elseif (($stats['type'] ?? '') === 'contracts') {
                $message = "Contract import succeeded: {$stats['updated']} employee contract updated".($stats['created'] > 0 ? ", {$stats['created']} new employee added." : '.');
            } elseif (($stats['type'] ?? '') === 'pasban') {
                $message = "Passport / Airport Pass import succeeded: {$stats['pas']} Airport Pass record and {$stats['passports']} passport number processed.";
            } else {
                $message = $this->updateExisting
                    ? "Import succeeded: {$stats['created']} new record added, {$stats['updated']} employee record updated."
                    : "Import succeeded: {$stats['created']} new record added, {$stats['skipped']} existing record kept.";
            }

            $this->dispatch('swal:modal', [
                'type' => 'success',
                'title' => 'Import Successful',
                'message' => $message,
            ]);
            $this->dispatch('notify', ['icon' => 'success', 'message' => $message]);
        } catch (\Throwable $e) {
            $this->dispatch('swal:modal', [
                'type' => 'error',
                'title' => 'Import Failed',
                'message' => 'Failed to process Excel file: '.$e->getMessage(),
            ]);
            $this->dispatch('notify', ['icon' => 'error', 'message' => 'Import failed: '.$e->getMessage()]);
        } finally {
            if (is_string($tmpPath) && $tmpPath !== '') {
                @unlink($tmpPath);
            }
        }
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset([
            'employeeId', 'nik', 'name', 'division_id', 'position_id',
            'station', 'aoc', 'job_title', 'company', 'directorate', 'supervisor_name',
            'phone', 'join_date', 'resign_date', 'resign_reason',
            'contract_start', 'contract_end', 'passport_no', 'passport_expiry',
            'id_card_no', 'id_card_expiry', 'pas_no', 'pas_airport', 'pas_codes', 'pas_valid_until', 'notes',
            'asmRecordId', 'asm_score', 'asm_date', 'asm_valid_until', 'asm_notes',
        ]);
        $this->status = 'Aktif';
        $this->contract_type = 'PKWT';
        $this->pas_type = 'Tetap';
        $this->asm_module = 'assess_internal';
        $this->asm_period = now()->format('Y-m');
        $this->asm_grade = 'A';
        $this->asm_assessor = auth()->user()?->name ?? '';
        $this->modalTab = 'profile';
        $this->modalEmployeeTrainings = [];
        $this->modalEmployeeAssessments = [];
        $this->resetTrainingSubForm();
        $this->resetErrorBag();
    }

    public function render()
    {
        $today = today()->startOfDay();
        $todayStr = $today->toDateString();

        $all = $this->scoped()->with(['division', 'position'])->get();
        $activeStaff = $all->reject(static fn (Employee $e): bool => $e->isSeparated())->values();

        // Batch-load PAS Bandara (Domain 1) once in a single query
        $pasByNik = [];
        RegistryRecord::query()
            ->where('module', 'pas')
            ->get(['id', 'module', 'division_id', 'title', 'due_date', 'data'])
            ->each(function (RegistryRecord $r) use (&$pasByNik): void {
                $k = strtoupper(trim((string) ($r->data['nik'] ?? '')));
                if ($k !== '' && ! isset($pasByNik[$k])) {
                    $pasByNik[$k] = $r;
                }
            });

        // Batch-load Assessment (Domain 5) once in a single query (latest record per employee)
        $asmByNik = [];
        $asmByName = [];
        RegistryRecord::query()
            ->whereIn('module', ['assess_internal', 'assess_hc'])
            ->orderByDesc('id')
            ->get(['id', 'module', 'division_id', 'title', 'due_date', 'data'])
            ->each(function (RegistryRecord $r) use (&$asmByNik, &$asmByName): void {
                $k = strtoupper(trim((string) ($r->data['nik'] ?? '')));
                if ($k !== '' && ! isset($asmByNik[$k])) {
                    $asmByNik[$k] = $r;
                }
                $nm = strtoupper(trim((string) ($r->data['employee'] ?? $r->title ?? '')));
                if ($nm !== '' && ! isset($asmByName[$nm])) {
                    $asmByName[$nm] = $r;
                }
            });

        $buildComputed = function () use ($all, $activeStaff, $pasByNik, $asmByNik, $asmByName, $today, $todayStr): array {
            $upperNiks = $all->pluck('nik')->filter()->map(static fn ($v): string => strtoupper(trim((string) $v)))->unique()->values()->all();

        // Batch-load Renewal In Progress flags once
        $renewalByNik = [];
        RegistryRecord::query()
            ->where('module', 'expiry_renewal')
            ->get(['id', 'data'])
            ->each(function (RegistryRecord $r) use (&$renewalByNik): void {
                $k = strtoupper(trim((string) ($r->data['nik'] ?? '')));
                if ($k !== '') {
                    $renewalByNik[$k] = is_array($r->data) ? $r->data : [];
                }
            });

        // Batch-load Training counts & nearest expiry (Domain 4) once using indexed employee_id queries
        $today = today()->startOfDay();
        $todayStr = $today->toDateString();
        $d30Str = $today->copy()->addMonthsNoOverflow(1)->toDateString();
        $d60Str = $today->copy()->addMonthsNoOverflow(2)->toDateString();
        $t30NextStr = $today->copy()->addMonthsNoOverflow(1)->addDay()->toDateString();
        $t60NextStr = $today->copy()->addMonthsNoOverflow(2)->addDay()->toDateString();
        $t90NextStr = $today->copy()->addMonthsNoOverflow(3)->addDay()->toDateString();
        $d90Str = $today->copy()->addMonthsNoOverflow(3)->toDateString();
        $d120Str = $today->copy()->addMonthsNoOverflow(4)->toDateString();

        $empIds = $all->pluck('id')->filter()->map(static fn ($v): int => (int) $v)->values()->all();
        $hasUnlinkedTrainings = DB::table('employee_trainings')->whereNull('employee_id')->exists();

        $trainAgg = [];
        $aggSelect = '
            UPPER(employee_nik) as nik_key,
            COUNT(*) as total_cnt,
            SUM(CASE WHEN status = ? AND (expiry_date IS NULL OR expiry_date >= ?) THEN 1 ELSE 0 END) as valid_cnt,
            SUM(CASE WHEN expiry_date IS NOT NULL AND expiry_date < ? THEN 1 ELSE 0 END) as expired_cnt,
            SUM(CASE WHEN expiry_date IS NOT NULL AND expiry_date >= ? AND expiry_date < ? THEN 1 ELSE 0 END) as critical_cnt,
            SUM(CASE WHEN expiry_date IS NOT NULL AND expiry_date >= ? AND expiry_date < ? THEN 1 ELSE 0 END) as attention_cnt,
            SUM(CASE WHEN expiry_date IS NOT NULL AND expiry_date >= ? AND expiry_date < ? THEN 1 ELSE 0 END) as early_cnt,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as scheduled_cnt,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as unscheduled_cnt
        ';
        $aggBindings = ['valid', $t90NextStr, $todayStr, $todayStr, $t30NextStr, $t30NextStr, $t60NextStr, $t60NextStr, $t90NextStr, 'scheduled', 'unscheduled'];

        if (! $hasUnlinkedTrainings) {
            foreach (array_chunk($empIds, 450) as $chunk) {
                DB::table('employee_trainings')
                    ->whereIn('employee_id', $chunk)
                    ->selectRaw($aggSelect, $aggBindings)
                    ->groupByRaw('UPPER(employee_nik)')
                    ->get()
                    ->each(function (object $r) use (&$trainAgg): void {
                        $trainAgg[$r->nik_key] = [
                            'total' => (int) $r->total_cnt,
                            'valid' => (int) $r->valid_cnt,
                            'expired' => (int) $r->expired_cnt,
                            'critical' => (int) $r->critical_cnt,
                            'attention' => (int) $r->attention_cnt,
                            'early' => (int) $r->early_cnt,
                            'due_total' => (int) $r->expired_cnt + (int) $r->critical_cnt + (int) $r->attention_cnt + (int) $r->early_cnt,
                            'scheduled' => (int) $r->scheduled_cnt,
                            'unscheduled' => (int) $r->unscheduled_cnt,
                        ];
                    });
            }
        } else {
            foreach (array_chunk($upperNiks, 400) as $chunk) {
                DB::table('employee_trainings')
                    ->whereIn(DB::raw('UPPER(employee_nik)'), $chunk)
                    ->selectRaw($aggSelect, $aggBindings)
                    ->groupByRaw('UPPER(employee_nik)')
                    ->get()
                    ->each(function (object $r) use (&$trainAgg): void {
                        $trainAgg[$r->nik_key] = [
                            'total' => (int) $r->total_cnt,
                            'valid' => (int) $r->valid_cnt,
                            'expired' => (int) $r->expired_cnt,
                            'critical' => (int) $r->critical_cnt,
                            'attention' => (int) $r->attention_cnt,
                            'early' => (int) $r->early_cnt,
                            'due_total' => (int) $r->expired_cnt + (int) $r->critical_cnt + (int) $r->attention_cnt + (int) $r->early_cnt,
                            'scheduled' => (int) $r->scheduled_cnt,
                            'unscheduled' => (int) $r->unscheduled_cnt,
                        ];
                    });
            }
        }

        // Only load training rows that actually have an expiry_date or expiring/expired status
        $nearestTrainByNik = [];
        $dueCoursesByNik = [];
        $due4MoCoursesByNik = [];
        $earlyTrainMonths = (int) config('hr.training.early', 3);
        $yellowTrainMonths = (int) config('hr.training.yellow', 2);
        $redTrainMonths = (int) config('hr.training.red', 1);

        $nearestChunks = ! $hasUnlinkedTrainings ? array_chunk($empIds, 450) : array_chunk($upperNiks, 400);
        foreach ($nearestChunks as $chunk) {
            $nq = DB::table('employee_trainings');
            if (! $hasUnlinkedTrainings) {
                $nq->whereIn('employee_id', $chunk);
            } else {
                $nq->whereIn(DB::raw('UPPER(employee_nik)'), $chunk);
            }
            $nq->where(function ($q): void {
                $q->whereNotNull('expiry_date')
                    ->orWhereIn('status', ['expired', 'expiring_soon']);
            })
                ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('expiry_date')
                ->get(['id', 'employee_nik', 'training_course_id', 'course_name', 'phase', 'completion_count', 'expiry_date', 'status', 'schedule_status'])
                ->each(function (object $t) use (&$nearestTrainByNik, &$dueCoursesByNik, &$due4MoCoursesByNik, $today, $d90Str, $d120Str, $earlyTrainMonths, $yellowTrainMonths, $redTrainMonths): void {
                    $k = strtoupper(trim((string) $t->employee_nik));
                    $rawExp = $t->expiry_date ? trim((string) $t->expiry_date) : null;
                    $expStr = ($rawExp !== null && strlen($rawExp) >= 10 && preg_match('/^\d{4}-\d{2}-\d{2}/', $rawExp))
                        ? substr($rawExp, 0, 10)
                        : ($rawExp ? Carbon::parse($rawExp)->toDateString() : null);

                    $needNearest = $expStr !== null && ! isset($nearestTrainByNik[$k]);
                    $isDue90 = ($expStr !== null && $expStr <= $d90Str)
                        || in_array($t->status, ['expired', 'expiring_soon'], true);
                    $isDue120 = $isDue90 || ($expStr !== null && $expStr <= $d120Str);

                    if (! $needNearest && ! $isDue120) {
                        return;
                    }

                    $expCarbon = $expStr !== null ? Carbon::createFromFormat('Y-m-d', $expStr)->startOfDay() : null;
                    $t->expiry_date = $expCarbon;
                    $phaseLabel = (strcasecmp((string) ($t->phase ?? ''), EmployeeTraining::PHASE_RECURRENT) === 0 || (int) ($t->completion_count ?? 1) >= 2)
                        ? EmployeeTraining::PHASE_RECURRENT
                        : EmployeeTraining::PHASE_INITIAL;
                    $t->phase = $phaseLabel;

                    if ($needNearest) {
                        $nearestTrainByNik[$k] = $t;
                    }

                    if ($isDue120) {
                        $tier = $expCarbon
                            ? ExpiryStatus::tier($expCarbon, $earlyTrainMonths, $yellowTrainMonths, $redTrainMonths, $today)
                            : ($t->status === 'expired' ? ExpiryStatus::TIER_EXPIRED : ExpiryStatus::TIER_ATTENTION);
                        $days = ExpiryStatus::daysRemaining($expCarbon, $today);
                        $courseItem = [
                            'id' => (int) $t->id,
                            'training_course_id' => $t->training_course_id ? (int) $t->training_course_id : null,
                            'course_name' => $t->course_name,
                            'phase' => $phaseLabel,
                            'expiry_date' => $expStr,
                            'expiry_label' => $expCarbon?->format('d M Y'),
                            'days_remaining' => $days,
                            'tier' => $tier,
                            'meta' => ExpiryStatus::tierMeta($tier, $days),
                            'status' => $t->status,
                            'schedule_status' => $t->schedule_status,
                        ];
                        $due4MoCoursesByNik[$k][] = $courseItem;
                        if ($isDue90) {
                            $dueCoursesByNik[$k][] = $courseItem;
                        }
                    }
                });
        }

        // Compute per-employee 5-domain attention metadata + summary counters across active staff
        $summary = [
            'total' => $activeStaff->count(),
            'active_count' => $activeStaff->filter(static fn (Employee $e): bool => strtolower(trim((string) ($e->status ?: 'Aktif'))) !== 'cuti')->count(),
            'resigned_count' => $all->filter(static fn (Employee $e): bool => $e->isResigned())->count(),
            'inactive_count' => $all->filter(static fn (Employee $e): bool => $e->isSeparated() && ! $e->isResigned())->count(),
            'leave_count' => $activeStaff->filter(static fn (Employee $e): bool => strtolower(trim((string) $e->status)) === 'cuti')->count(),
            'pkwtt_count' => $activeStaff->where('contract_type', 'PKWTT')->count(),
            'pkwt_count' => $activeStaff->where('contract_type', '!=', 'PKWTT')->count(),
            'pas_expired' => 0,
            'pas_urgent' => 0,
            'pas_yellow' => 0,
            'pas_red' => 0,
            'contract_expired' => 0,
            'contract_urgent' => 0,
            'contract_yellow' => 0,
            'contract_red' => 0,
            'id_card_expired' => 0,
            'id_card_urgent' => 0,
            'id_card_yellow' => 0,
            'id_card_red' => 0,
            'id_card_missing' => 0,
            'training_expired_emp' => 0,
            'training_urgent_emp' => 0,
            'training_urgent_records' => 0,
            'assessment_expired' => 0,
            'assessment_urgent' => 0,
            'assessment_recorded' => 0,
            'passport_yellow' => 0,
            'passport_red' => 0,
        ];

        $metaById = [];
        $quickExpiryAll = [];
        $quickExpiryStats = [
            'total' => 0,
            'expired' => 0,
            'critical' => 0,
            'attention' => 0,
            'window_4_2' => 0,
            'in_renewal' => 0,
            'by_domain' => [
                'pas' => 0,
                'contract' => 0,
                'id_card' => 0,
                'training' => 0,
                'assessment' => 0,
            ],
        ];

        $pushQuickItem = static function (
            Employee $emp,
            string $domainKey,
            string $domainLabel,
            string $modalTab,
            string $itemTitle,
            Carbon $expDate,
            ?int $courseId = null,
            ?int $trainingRecordId = null,
            bool $inRenewalProcess = false
        ) use (&$quickExpiryAll, &$quickExpiryStats, $today, $todayStr, $d30Str, $d60Str): void {
            $expStr = $expDate->toDateString();
            $days = ExpiryStatus::daysRemaining($expDate, $today) ?? 0;

            if ($expStr < $todayStr) {
                $winKey = 'expired';
                $winLabel = 'Expired';
                $badgeClass = 'exp-tier-expired';
                $rowClass = 'exp-row-expired';
            } elseif ($expStr <= $d30Str) {
                $winKey = 'critical';
                $winLabel = 'Critical (<= 1 Mo)';
                $badgeClass = 'exp-tier-critical';
                $rowClass = 'exp-row-critical';
            } elseif ($expStr <= $d60Str) {
                $winKey = 'attention';
                $winLabel = 'Need Attention (2–1 Mo)';
                $badgeClass = 'exp-tier-attention';
                $rowClass = 'exp-row-attention';
            } else {
                $winKey = 'window_4_2';
                $winLabel = 'Early Monitor (4–2 Mo)';
                $badgeClass = 'exp-tier-early';
                $rowClass = 'exp-row-early';
            }

            $daysText = $days < 0 ? abs($days).'d overdue' : ($days === 0 ? 'Expires today' : $days.'d left');

            $quickExpiryStats['total']++;
            $quickExpiryStats[$winKey]++;
            $quickExpiryStats['by_domain'][$domainKey]++;
            if ($inRenewalProcess) {
                $quickExpiryStats['in_renewal']++;
            }

            $quickExpiryAll[] = [
                'item_key' => $emp->id.':'.$domainKey.':'.($trainingRecordId ?? 0),
                'employee_id' => $emp->id,
                'nik' => $emp->nik,
                'name' => $emp->name,
                'company' => $emp->resolvedCompany() ?: '-',
                'division_id' => $emp->division_id,
                'division_name' => $emp->division?->name ?? 'Unassigned',
                'station' => $emp->station ? strtoupper(trim((string) $emp->station)) : '-',
                'position' => $emp->job_title ?? $emp->position?->name ?? '-',
                'status' => $emp->status ?: 'Aktif',
                'domain_key' => $domainKey,
                'domain_label' => $domainLabel,
                'modal_tab' => $modalTab,
                'item_title' => $itemTitle,
                'expiry_date' => $expStr,
                'expiry_label' => $expDate->format('d M Y'),
                'days_remaining' => $days,
                'days_text' => $daysText,
                'window_key' => $winKey,
                'window_label' => $winLabel,
                'badge_class' => $badgeClass,
                'row_class' => $rowClass,
                'training_course_id' => $courseId,
                'training_record_id' => $trainingRecordId,
                'in_renewal_process' => $inRenewalProcess,
            ];
        };

        foreach ($all as $e) {
            $k = strtoupper(trim((string) $e->nik));
            $nmKey = strtoupper(trim((string) $e->name));
            $pas = $pasByNik[$k] ?? null;
            $asm = $asmByNik[$k] ?? ($asmByName[$nmKey] ?? null);
            $asmDue = $asm?->due_date ?? (! empty($asm?->data['valid_until']) ? Carbon::parse((string) $asm->data['valid_until'])->startOfDay() : null);
            $nearestTrain = $nearestTrainByNik[$k] ?? null;
            $tSummary = $trainAgg[$k] ?? ['total' => 0, 'valid' => 0, 'expired' => 0, 'critical' => 0, 'attention' => 0, 'early' => 0, 'due_total' => 0, 'scheduled' => 0, 'unscheduled' => 0];
            $renFlags = $renewalByNik[$k] ?? [];

            $pasTier = ExpiryStatus::tier(
                $pas?->due_date,
                (int) config('registry.modules.pas.early', 3),
                (int) config('registry.modules.pas.yellow', 2),
                (int) config('registry.modules.pas.red', 1),
                $today,
                treatNullAsMissing: false
            );
            $contractTier = $e->contractTier($today);
            $idCardTier = $e->idCardTier($today);
            $trainingTier = ExpiryStatus::tier(
                $nearestTrain?->expiry_date,
                (int) config('hr.training.early', 3),
                (int) config('hr.training.yellow', 2),
                (int) config('hr.training.red', 1),
                $today,
                treatNullAsMissing: false
            );
            $assessmentTier = ExpiryStatus::tier(
                $asmDue,
                (int) config('hr.assessment.early', 3),
                (int) config('hr.assessment.yellow', 2),
                (int) config('hr.assessment.red', 1),
                $today,
                treatNullAsMissing: false
            );
            $overall = $e->overallAttentionMeta($pas?->due_date, null, $today, $asmDue);

            if (! $e->isSeparated()) {
                // Collect 4-Month Quick-Access Expiring Items across all 5 domains (active staff only)
                if ($pas?->due_date && $pas->due_date->toDateString() <= $d120Str) {
                    $pasTitle = 'Airport Pass'.(! empty($pas->data['pas_no']) ? ' #'.$pas->data['pas_no'] : '').(! empty($pas->data['codes']) ? ' ('.$pas->data['codes'].')' : '');
                    $pushQuickItem($e, 'pas', 'Airport Pass', 'pas', $pasTitle, $pas->due_date->copy()->startOfDay(), null, null, ! empty($renFlags['pas_in_progress']));
                }
                if ($e->contract_type !== 'PKWTT' && $e->contract_end && $e->contract_end->toDateString() <= $d120Str) {
                    $pushQuickItem($e, 'contract', 'Contract', 'contract', 'Fixed-Term Contract', $e->contract_end->copy()->startOfDay(), null, null, ! empty($renFlags['contract_in_progress']));
                }
                if ($e->id_card_expiry && $e->id_card_expiry->toDateString() <= $d120Str) {
                    $idTitle = 'ID Card'.($e->id_card_no ? ' #'.$e->id_card_no : '');
                    $pushQuickItem($e, 'id_card', 'ID Card', 'id_passport', $idTitle, $e->id_card_expiry->copy()->startOfDay(), null, null, ! empty($renFlags['id_card_in_progress']));
                }
                foreach ($due4MoCoursesByNik[$k] ?? [] as $dc4) {
                    if (! empty($dc4['expiry_date'])) {
                        $pushQuickItem(
                            $e,
                            'training',
                            'Training',
                            'training',
                            (string) $dc4['course_name'],
                            Carbon::parse((string) $dc4['expiry_date'])->startOfDay(),
                            $dc4['training_course_id'] ?? null,
                            isset($dc4['id']) ? (int) $dc4['id'] : null,
                            ($dc4['status'] ?? '') === 'scheduled' || ! empty($dc4['schedule_status'])
                        );
                    }
                }
                if ($asmDue && $asmDue->toDateString() <= $d120Str) {
                    $asmLabel = ($asm?->module === 'assess_hc' ? 'HC Assessment' : 'Internal Assessment')
                        .(! empty($asm?->data['grade']) ? ' · Grade '.$asm->data['grade'] : '')
                        .(isset($asm?->data['score']) && $asm->data['score'] !== '' ? ' ('.$asm->data['score'].')' : '');
                    $pushQuickItem($e, 'assessment', 'Assessment', 'assessment', $asmLabel, $asmDue->copy()->startOfDay(), null, null, ! empty($renFlags['assessment_in_progress']));
                }

                // Tally summary strip counters (active staff only)
                if ($pasTier === ExpiryStatus::TIER_EXPIRED) {
                    $summary['pas_expired']++;
                }
                if (ExpiryStatus::isUrgentTier($pasTier)) {
                    $summary['pas_urgent']++;
                }
                $legacyPas = $pas?->expiryStatus() ?? ExpiryStatus::NONE;
                if ($legacyPas === ExpiryStatus::YELLOW) {
                    $summary['pas_yellow']++;
                } elseif (in_array($legacyPas, [ExpiryStatus::RED, ExpiryStatus::EXPIRED], true)) {
                    $summary['pas_red']++;
                }

                if ($contractTier === ExpiryStatus::TIER_EXPIRED) {
                    $summary['contract_expired']++;
                }
                if (ExpiryStatus::isUrgentTier($contractTier)) {
                    $summary['contract_urgent']++;
                }
                $legacyContract = $e->contractStatus();
                if ($legacyContract === ExpiryStatus::YELLOW) {
                    $summary['contract_yellow']++;
                } elseif (in_array($legacyContract, [ExpiryStatus::RED, ExpiryStatus::EXPIRED], true)) {
                    $summary['contract_red']++;
                }

                if ($idCardTier === ExpiryStatus::TIER_MISSING) {
                    $summary['id_card_missing']++;
                } elseif ($idCardTier === ExpiryStatus::TIER_EXPIRED) {
                    $summary['id_card_expired']++;
                }
                if (ExpiryStatus::isUrgentTier($idCardTier)) {
                    $summary['id_card_urgent']++;
                }
                $legacyIdCard = $e->idCardStatus();
                if ($legacyIdCard === ExpiryStatus::YELLOW) {
                    $summary['id_card_yellow']++;
                } elseif (in_array($legacyIdCard, [ExpiryStatus::RED, ExpiryStatus::EXPIRED], true)) {
                    $summary['id_card_red']++;
                }

                if ($trainingTier === ExpiryStatus::TIER_EXPIRED) {
                    $summary['training_expired_emp']++;
                }
                if (ExpiryStatus::isUrgentTier($trainingTier)) {
                    $summary['training_urgent_emp']++;
                }
                $summary['training_urgent_records'] += $tSummary['due_total'];

                if ($asm !== null) {
                    $summary['assessment_recorded']++;
                }
                if ($assessmentTier === ExpiryStatus::TIER_EXPIRED) {
                    $summary['assessment_expired']++;
                }
                if (ExpiryStatus::isUrgentTier($assessmentTier)) {
                    $summary['assessment_urgent']++;
                }

                $legacyPassport = $e->passportStatus();
                if ($legacyPassport === ExpiryStatus::YELLOW) {
                    $summary['passport_yellow']++;
                } elseif (in_array($legacyPassport, [ExpiryStatus::RED, ExpiryStatus::EXPIRED], true)) {
                    $summary['passport_red']++;
                }
            }

            $metaById[$e->id] = [
                'nik_key' => $k,
                'pas_tier' => $pasTier,
                'pas_days' => ExpiryStatus::daysRemaining($pas?->due_date, $today),
                'pas_meta' => ExpiryStatus::tierMeta($pasTier, ExpiryStatus::daysRemaining($pas?->due_date, $today)),
                'contract_tier' => $contractTier,
                'contract_days' => $e->contract_type === 'PKWTT' ? null : ExpiryStatus::daysRemaining($e->contract_end, $today),
                'contract_meta' => ExpiryStatus::tierMeta($contractTier, $e->contract_type === 'PKWTT' ? null : ExpiryStatus::daysRemaining($e->contract_end, $today)),
                'id_card_tier' => $idCardTier,
                'id_card_days' => ExpiryStatus::daysRemaining($e->id_card_expiry, $today),
                'id_card_meta' => ExpiryStatus::tierMeta($idCardTier, ExpiryStatus::daysRemaining($e->id_card_expiry, $today)),
                'nearest_train_arr' => $nearestTrain ? [
                    'id' => (int) $nearestTrain->id,
                    'employee_nik' => (string) $nearestTrain->employee_nik,
                    'training_course_id' => $nearestTrain->training_course_id ? (int) $nearestTrain->training_course_id : null,
                    'course_name' => (string) $nearestTrain->course_name,
                    'phase' => (string) $nearestTrain->phase,
                    'completion_count' => (int) ($nearestTrain->completion_count ?? 1),
                    'expiry_date' => $nearestTrain->expiry_date instanceof Carbon ? $nearestTrain->expiry_date->toDateString() : ($nearestTrain->expiry_date ? (string) $nearestTrain->expiry_date : null),
                    'status' => (string) ($nearestTrain->status ?? ''),
                    'schedule_status' => $nearestTrain->schedule_status,
                ] : null,
                'due_courses' => $dueCoursesByNik[$k] ?? [],
                'train_summary' => $tSummary,
                'training_tier' => $trainingTier,
                'training_days' => ExpiryStatus::daysRemaining($nearestTrain?->expiry_date, $today),
                'training_meta' => ExpiryStatus::tierMeta($trainingTier, ExpiryStatus::daysRemaining($nearestTrain?->expiry_date, $today)),
                'asm_due_str' => $asmDue?->toDateString(),
                'assessment_tier' => $assessmentTier,
                'assessment_days' => ExpiryStatus::daysRemaining($asmDue, $today),
                'assessment_meta' => ExpiryStatus::tierMeta($assessmentTier, ExpiryStatus::daysRemaining($asmDue, $today)),
                'passport_tier' => $e->passportTier($today),
                'passport_days' => $e->passport_expiry ? ExpiryStatus::daysRemaining($e->passport_expiry, $today) : null,
                'passport_meta' => ExpiryStatus::tierMeta($e->passportTier($today), $e->passport_expiry ? ExpiryStatus::daysRemaining($e->passport_expiry, $today) : null),
                'overall' => $overall,
            ];
            }

            return compact('summary', 'metaById', 'quickExpiryAll', 'quickExpiryStats');
        };

        if (app()->runningUnitTests()) {
            $computed = $buildComputed();
        } else {
            $empSig = DB::table('employees')->selectRaw('COUNT(*) as c, MAX(id) as m, MAX(updated_at) as u')->first();
            $trnSig = DB::table('employee_trainings')->selectRaw('COUNT(*) as c, MAX(id) as m, MAX(updated_at) as u')->first();
            $regSig = DB::table('registry_records')
                ->whereIn('module', ['pas', 'assess_internal', 'assess_hc', 'expiry_renewal'])
                ->selectRaw('COUNT(*) as c, MAX(id) as m, MAX(updated_at) as u')
                ->first();
            $cacheKey = 'hr_employees:dataset:v2:'.md5(json_encode([
                DB::connection()->getDatabaseName(),
                $todayStr,
                $this->allowedDivisionIds(),
                $this->allowedStations(),
                config('hr.training'),
                config('hr.pas'),
                config('hr.contract'),
                config('hr.id_card'),
                config('hr.assessment'),
                config('hr.passport'),
                [$empSig?->c, $empSig?->m, $empSig?->u],
                [$trnSig?->c, $trnSig?->m, $trnSig?->u],
                [$regSig?->c, $regSig?->m, $regSig?->u],
            ]));
            $computed = Cache::remember($cacheKey, 300, $buildComputed);
        }

        $summary = $computed['summary'];
        $metaById = $computed['metaById'];
        $quickExpiryAll = $computed['quickExpiryAll'];
        $quickExpiryStats = $computed['quickExpiryStats'];

        // Re-attach live Eloquent RegistryRecord references (fast in-memory lookup; keeps cache 100% plain arrays/scalars)
        foreach ($all as $e) {
            $id = $e->id;
            if (! isset($metaById[$id])) {
                continue;
            }
            $k = $metaById[$id]['nik_key'];
            $nm = strtoupper(trim((string) $e->name));
            $metaById[$id]['pas'] = $pasByNik[$k] ?? null;
            $metaById[$id]['asm'] = $asmByNik[$k] ?? ($asmByName[$nm] ?? null);
            $metaById[$id]['asm_due'] = null;
            $metaById[$id]['nearest_train'] = null;
        }

        // Exclude separated staff by default; show them when explicitly filtered to Resign or Nonaktif
        $wantsSeparated = in_array(strtolower(trim($this->statusFilter)), ['resign', 'nonaktif'], true);
        $basePool = $wantsSeparated ? $all : $activeStaff;

        // Apply Search, Company, Division, Station, Domain Expiry & Tier filters
        $filtered = $basePool->filter(function (Employee $e) use ($metaById, $today): bool {
            $m = $metaById[$e->id];

            if ($this->companyFilter !== '') {
                $wantComp = TrainingCourse::normalizeCompanyCode($this->companyFilter) ?? strtoupper(trim($this->companyFilter));
                if (($e->resolvedCompany() ?? '') !== $wantComp) {
                    return false;
                }
            }

            if ($this->search !== '') {
                $needle = mb_strtolower(trim($this->search));
                $hay = mb_strtolower(implode(' ', array_filter([
                    $e->name,
                    $e->nik,
                    $e->job_title,
                    $e->station,
                    $e->passport_no,
                    $e->id_card_no,
                    $m['pas']?->data['pas_no'] ?? null,
                    $m['pas']?->data['codes'] ?? null,
                    $m['asm']?->data['period'] ?? null,
                    $m['asm']?->data['grade'] ?? null,
                ])));
                if (! str_contains($hay, $needle)) {
                    return false;
                }
            }

            if ($this->divisionFilter !== '' && (string) $e->division_id !== (string) $this->divisionFilter) {
                return false;
            }

            if ($this->stationFilter !== '' && strcasecmp((string) $e->station, $this->stationFilter) !== 0) {
                return false;
            }

            if ($this->aocFilter !== '') {
                $wantAoc = strtoupper(trim($this->aocFilter));
                $empAoc = Employee::normalizeAiecCgkAoc($e->aoc, $e->station, $e->division?->name);
                if ($wantAoc === 'UNASSIGNED') {
                    if (! Employee::isAiecCgk($e->station, $e->division?->name) || $empAoc !== null) {
                        return false;
                    }
                } elseif ($empAoc !== $wantAoc) {
                    return false;
                }
            }

            if ($this->statusFilter !== '') {
                $stFilter = strtolower(trim($this->statusFilter));
                if ($stFilter === 'resign') {
                    if (! $e->isResigned()) {
                        return false;
                    }
                } elseif ($stFilter === 'nonaktif') {
                    if (! ($e->isSeparated() && ! $e->isResigned())) {
                        return false;
                    }
                } elseif ($stFilter === 'aktif') {
                    if ($e->isSeparated() || strcasecmp(trim((string) ($e->status ?: 'Aktif')), 'Cuti') === 0) {
                        return false;
                    }
                } elseif ($e->isSeparated() || strcasecmp((string) $e->status, $this->statusFilter) !== 0) {
                    return false;
                }
            }

            if ($this->expiryFilter === 'contract' && ! ExpiryStatus::isUrgentTier($m['contract_tier'])) {
                return false;
            }
            if ($this->expiryFilter === 'pas' && ! ExpiryStatus::isUrgentTier($m['pas_tier'])) {
                return false;
            }
            if ($this->expiryFilter === 'id_card' && ! ExpiryStatus::isUrgentTier($m['id_card_tier'])) {
                return false;
            }
            if ($this->expiryFilter === 'id_card_missing' && $e->id_card_expiry !== null) {
                return false;
            }
            if ($this->expiryFilter === 'training' && ! ExpiryStatus::isUrgentTier($m['training_tier'])) {
                return false;
            }
            if ($this->expiryFilter === 'assessment' && ! ExpiryStatus::isUrgentTier($m['assessment_tier'])) {
                return false;
            }
            if ($this->expiryFilter === 'passport') {
                $pCutoff = $today->copy()->addMonthsNoOverflow((int) config('hr.passport.yellow', 6));
                if (! ($e->passport_expiry && $e->passport_expiry->copy()->startOfDay()->lte($pCutoff))) {
                    return false;
                }
            }
            if ($this->expiryFilter === 'any') {
                $pCutoff = $today->copy()->addMonthsNoOverflow((int) config('hr.passport.yellow', 6));
                $anyUrgent = ExpiryStatus::isUrgentTier($m['contract_tier'])
                    || ExpiryStatus::isUrgentTier($m['pas_tier'])
                    || ExpiryStatus::isUrgentTier($m['id_card_tier'])
                    || ExpiryStatus::isUrgentTier($m['assessment_tier'])
                    || ($e->passport_expiry && $e->passport_expiry->copy()->startOfDay()->lte($pCutoff));
                if (! $anyUrgent) {
                    return false;
                }
            }

            if ($this->tierFilter !== '') {
                $matchTier = match ($this->tierFilter) {
                    'urgent' => $m['overall']['urgent_domains'] > 0,
                    'missing' => $m['id_card_tier'] === ExpiryStatus::TIER_MISSING || $m['contract_tier'] === ExpiryStatus::TIER_MISSING,
                    default => in_array($this->tierFilter, [
                        $m['pas_tier'],
                        $m['contract_tier'],
                        $m['id_card_tier'],
                        $m['assessment_tier'],
                    ], true),
                };
                if (! $matchTier) {
                    return false;
                }
            }

            return true;
        });

        // Resolve Effective Sort Mode:
        // 1. If sortBy is explicitly set to a specific domain ('pas', 'contract', 'id_card', 'passport', 'assessment') or ('name', 'nik', 'station'), use that.
        // 2. If sortBy is 'attention' (default), automatically sort by active expiryFilter domain if one is chosen ('pas', 'contract', 'id_card', 'passport', 'assessment').
        // 3. Otherwise fall back to overall multi-domain attention priority score.
        $effectiveSort = match ($this->sortBy) {
            'attention' => in_array($this->expiryFilter, ['pas', 'contract', 'id_card', 'id_card_missing', 'passport', 'assessment'], true)
                ? ($this->expiryFilter === 'id_card_missing' ? 'id_card' : $this->expiryFilter)
                : 'attention',
            default => $this->sortBy,
        };

        // Apply Sorting
        $sorted = (match ($effectiveSort) {
            'pas' => $filtered->sortBy(function (Employee $e) use ($metaById): array {
                $days = $metaById[$e->id]['pas_days'] ?? null;

                return [
                    $days === null ? 1 : 0,
                    $days ?? 999999,
                    mb_strtolower($e->name),
                ];
            }),
            'contract' => $filtered->sortBy(function (Employee $e) use ($metaById): array {
                $days = $metaById[$e->id]['contract_days'] ?? null;

                return [
                    $days === null ? 1 : 0,
                    $days ?? 999999,
                    mb_strtolower($e->name),
                ];
            }),
            'id_card' => $filtered->sortBy(function (Employee $e) use ($metaById): array {
                $days = $metaById[$e->id]['id_card_days'] ?? null;

                return [
                    $days === null ? 1 : 0,
                    $days ?? 999999,
                    mb_strtolower($e->name),
                ];
            }),
            'passport' => $filtered->sortBy(function (Employee $e) use ($metaById, $today): array {
                $days = $metaById[$e->id]['passport_days'] ?? ($e->passport_expiry ? ExpiryStatus::daysRemaining($e->passport_expiry, $today) : null);

                return [
                    $days === null ? 1 : 0,
                    $days ?? 999999,
                    mb_strtolower($e->name),
                ];
            }),
            'assessment' => $filtered->sortBy(function (Employee $e) use ($metaById): array {
                $days = $metaById[$e->id]['assessment_days'] ?? null;

                return [
                    $days === null ? 1 : 0,
                    $days ?? 999999,
                    mb_strtolower($e->name),
                ];
            }),
            'name' => $filtered->sortBy(static fn (Employee $e): string => mb_strtolower($e->name)),
            'nik' => $filtered->sortBy(static fn (Employee $e): string => mb_strtolower($e->nik)),
            'station' => $filtered->sortBy(static fn (Employee $e): array => [mb_strtolower((string) ($e->station ?: 'zzz')), mb_strtolower($e->name)]),
            default => $filtered->sortBy(function (Employee $e) use ($metaById): array {
                $days = $metaById[$e->id]['overall']['soonest_days'] ?? null;

                return [
                    $days === null ? 1 : 0,
                    $days ?? 999999,
                    mb_strtolower($e->name),
                ];
            }),
        })->values();

        $perPage = in_array($this->perPage, [15, 25, 50, 100, 1000], true) ? $this->perPage : 25;
        $page = max(1, (int) $this->getPage());
        $paged = ScrollPaginator::fromCollection($sorted, $perPage, 'page', $page);

        // Hydrate Carbon / object fields only for visible paginated rows
        foreach ($paged as $empRow) {
            $id = $empRow->id;
            if (! isset($metaById[$id])) {
                continue;
            }
            if (! empty($metaById[$id]['asm_due_str'])) {
                $metaById[$id]['asm_due'] = Carbon::createFromFormat('Y-m-d', $metaById[$id]['asm_due_str'])->startOfDay();
            }
            if (! empty($metaById[$id]['nearest_train_arr'])) {
                $nt = $metaById[$id]['nearest_train_arr'];
                $ntObj = (object) $nt;
                $ntObj->expiry_date = ! empty($nt['expiry_date']) ? Carbon::createFromFormat('Y-m-d', $nt['expiry_date'])->startOfDay() : null;
                $metaById[$id]['nearest_train'] = $ntObj;
            }
        }

        // Filter & sort Quick-Access Expiring Monitor items (4-2-1 months & expired across all 5 domains)
        $filteredQuickItems = collect($quickExpiryAll)
            ->filter(function (array $item): bool {
                if ($this->search !== '') {
                    $needle = mb_strtolower(trim($this->search));
                    $hay = mb_strtolower($item['nik'].' '.$item['name'].' '.$item['position'].' '.$item['station'].' '.$item['division_name'].' '.$item['item_title'].' '.$item['domain_label']);
                    if (! str_contains($hay, $needle)) {
                        return false;
                    }
                }
                if ($this->companyFilter !== '') {
                    $wantComp = TrainingCourse::normalizeCompanyCode($this->companyFilter) ?? strtoupper(trim($this->companyFilter));
                    if (strtoupper((string) ($item['company'] ?? '')) !== $wantComp) {
                        return false;
                    }
                }
                if ($this->divisionFilter !== '' && (string) $item['division_id'] !== (string) $this->divisionFilter) {
                    return false;
                }
                if ($this->stationFilter !== '' && strcasecmp((string) $item['station'], $this->stationFilter) !== 0) {
                    return false;
                }
                if ($this->aocFilter !== '') {
                    $wantAoc = strtoupper(trim($this->aocFilter));
                    $emp = $all->firstWhere('id', $item['employee_id'] ?? null);
                    $empAoc = $emp ? Employee::normalizeAiecCgkAoc($emp->aoc, $emp->station, $emp->division?->name) : null;
                    if ($wantAoc === 'UNASSIGNED') {
                        if (! $emp || ! Employee::isAiecCgk($emp->station, $emp->division?->name) || $empAoc !== null) {
                            return false;
                        }
                    } elseif ($empAoc !== $wantAoc) {
                        return false;
                    }
                }
                if ($this->statusFilter !== '' && strcasecmp((string) $item['status'], $this->statusFilter) !== 0) {
                    return false;
                }
                if (in_array($this->expiryFilter, ['pas', 'contract', 'id_card', 'training', 'assessment'], true) && $item['domain_key'] !== $this->expiryFilter) {
                    return false;
                }
                if ($this->quickWindowFilter === 'in_renewal') {
                    return ! empty($item['in_renewal_process']);
                }
                if ($this->quickWindowFilter !== '' && $item['window_key'] !== $this->quickWindowFilter) {
                    return false;
                }

                return true;
            })
            ->sortBy(fn (array $item): array => [$item['days_remaining'], mb_strtolower($item['name']), $item['domain_key']])
            ->values();

        $quickExpiryPaginator = ScrollPaginator::fromCollection($filteredQuickItems, $perPage, 'page', $page);

        $tabCounts = $activeStaff->groupBy('division_id')->map->count();
        $stationCounts = $activeStaff->whereNotNull('station')->where('station', '!=', '')->map(static fn (Employee $e): string => strtoupper(trim((string) $e->station)))->countBy();
        $stations = $stationCounts->keys()->sort()->values();

        return view('livewire.modules.hr.employees', [
            'employees' => $paged,
            'quickExpiryItems' => $quickExpiryPaginator,
            'allFilteredQuickItems' => $filteredQuickItems,
            'quickExpiryStats' => $quickExpiryStats,
            'metaById' => $metaById,
            'tabCounts' => $tabCounts,
            'stationCounts' => $stationCounts,
            'stations' => $stations,
            'divisions' => Division::where('status', 'Aktif')->orderBy('name')->get(),
            'positions' => Position::where('status', 'Aktif')->orderBy('name')->get(),
            'aocOptions' => Employee::AIEC_CGK_AOCS,
            'isFormAiecCgk' => $this->isOpen && $this->isFormAiecCgk(),
            'canManage' => $this->canManage(),
            'canRequestTr' => $this->canRequestTr(),
            'canApproveTr' => (bool) auth()->user()?->can('workforce.approve'),
            'seesAll' => $this->seesAll(),
            'summary' => $summary,
            'effectiveSort' => $effectiveSort,
            'quickTrCourseOptions' => $this->isQuickTrOpen
                ? TrainingCourse::where('is_active', true)->orderByDesc('is_recurrent')->orderBy('name')->get(['id', 'code', 'name'])
                : collect(),
            'trCourseOptions' => $this->isOpen
                ? TrainingCourse::where('is_active', true)->orderByDesc('is_recurrent')->orderBy('name')->get(['id', 'code', 'name', 'category', 'is_recurrent', 'validity_months'])
                : collect(),
        ])->layout('components.layouts.app', ['title' => 'Employee Database']);
    }
}
