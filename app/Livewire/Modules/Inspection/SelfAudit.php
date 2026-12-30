<?php

namespace App\Livewire\Modules\Inspection;

use App\Exports\SelfAuditExport;
use App\Exports\SelfAuditStationMonitorExport;
use App\Helpers\RoleHelper;
use App\Models\Aircraft;
use App\Models\CbmStation;
use App\Models\Ims\Location as ImsLocation;
use App\Models\SelfAudit as SelfAuditModel;
use App\Models\SelfAuditDefect;
use App\Models\SelfAuditPlan;
use App\Models\WorkshopRack;
use App\Services\Auth\RbacTierService;
use App\Services\Ict\IctFindingFileImporter;
use App\Services\Inspection\SelfAuditFindingSummaryService;
use App\Services\Inspection\SelfAuditManualImporter;
use App\Services\Inspection\SelfAuditPlanService;
use App\Services\Inspection\SelfAuditService;
use App\Services\Inspection\SelfAuditStationMonitorService;
use App\Services\Kpi\NsrdiPivotService;
use App\Support\DocNoNormalizer;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SelfAudit extends Component
{
    use WithFileUploads, WithPagination;

    /** @var array<int, string> */
    public const ROOM_AREAS = [
        'Cleanliness & Housekeeping',
        'Layout & Organization',
        'Safety & Emergency Readiness',
        'Tools & Calibration',
        'Materials & Chemical Control',
        'Documentation & Compliance',
        'Facility & Infrastructure',
        'Other',
    ];

    /** @var array<int, string> */
    public const STANDARD_ROOMS = [
        'CBM Workshop',
        'Cabin Store',
        'Tool Store',
        'Painting Booth',
        'Chemical Room',
        'Briefing Room',
        'Admin Office',
        'Locker Room',
        'Quarantine Room',
    ];

    // Navigation Tab: 'history', 'monitoring', 'defects', 'room_findings', 'plan', 'summary', 'form'
    public string $activeTab = 'history';

    // STA Monitoring Tab Filters
    public string $monitorMode = 'range'; // 'daily' | 'range'

    public string $monitorDate = '';

    public string $monitorDateFrom = '';

    public string $monitorDateTo = '';

    public string $monitorDivision = '';

    public string $monitorAuditType = '';

    public string $monitorStatusFilter = 'all'; // 'all' | 'reported' | 'missing'

    // Filters & Search
    public string $search = '';

    public string $auditTypeFilter = '';

    public string $divisionFilter = '';

    public string $stationFilter = '';

    public string $providerFilter = '';

    public string $inspectorFilter = '';

    public string $statusFilter = '';

    public string $dateStart = '';

    public string $dateEnd = '';

    // Input Choice Modal (Aircraft vs Room)
    public bool $showInputChoiceModal = false;

    // Self Audit Plan (PI & Multi-Division) Filters & Modal State
    public string $planSearch = '';

    public string $planDivisionFilter = '';

    public string $planStationFilter = '';

    public string $planStatusFilter = '';

    public string $planDateFrom = '';

    public string $planDateTo = '';

    public bool $showPlanModal = false;

    public string $p_plan_date = '';

    public string $p_division = 'PI';

    public string $p_registrations = '';

    public string $p_station = 'CGK';

    public string $p_inspector = '';

    public string $p_notes = '';

    public bool $p_allow_recent_overlap = false;

    public int $doubleCheckWindowDays = SelfAuditPlanService::DEFAULT_DOUBLE_CHECK_WINDOW_DAYS;

    // Manual / GForm Self Audit Import Modal State
    public bool $showManualImportModal = false;

    public $manualImportFile = null;

    public string $manualImportDivision = 'CBM';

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

    // Close / Evidence Upload Modal
    public bool $showEvidenceModal = false;

    #[Locked]
    public ?int $evidenceDefectId = null;

    public bool $evidenceMarkClosed = true;

    public $openEvidencePhoto = null;

    public $closedEvidencePhoto = null;

    public string $evidenceClosingRemarks = '';

    // ── Form Input State ──
    public string $f_audit_type = SelfAuditModel::TYPE_AIRCRAFT;

    public string $f_no_rec = '';

    public string $f_schedule_type = 'CBM';

    public string $f_objectivity = 'BEAUTIFICATION_INSP';

    public string $f_insp_svr_no = '';

    public string $f_plan_date = '';

    public string $f_provider = 'JT';

    public string $f_ac_reg = '';

    public string $f_room_name = '';

    public string $f_room_location = '';

    public string $f_room_condition = 'passed';

    public string $f_station = 'CGK';

    public string $f_inspector_name = '';

    public string $f_inspector_id = '';

    public string $f_checklist_no = 'SELF-AUDIT';

    public string $f_remarks = '';

    // 23 Checklist Items evaluation (Aircraft only)
    public array $checklistItems = [];

    // Defect details for UN items keyed by "category_code_item_no"
    public array $defectsData = [];

    // Uploaded photos keyed by itemKey
    public array $defectPhotos = [];

    // Room Form Findings (Room only)
    public array $roomFindings = [];

    public array $roomFindingPhotos = [];

    public bool $showImportModal = false;

    public $importFile;

    protected $paginationTheme = 'tailwind';

    /**
     * @return array<int, string>|null
     */
    protected function allowedStationsForCurrentUser(): ?array
    {
        return CbmStation::operationalStationsForUser(auth()->user());
    }

    protected function lockedDivisionForCurrentUser(): ?string
    {
        return RoleHelper::selfAuditDivisionScope(auth()->user());
    }

    protected function isStationLockedForCurrentUser(): bool
    {
        return RoleHelper::isSingleStationLeader(auth()->user());
    }

    protected function defaultStationForCurrentUser(): string
    {
        $allowedStations = $this->allowedStationsForCurrentUser();
        if (is_array($allowedStations) && $allowedStations !== []) {
            $filtered = array_values(array_filter(
                $allowedStations,
                fn (string $sta): bool => $sta !== '__NO_STATION__'
            ));
            if ($filtered === []) {
                return '';
            }

            $userStation = strtoupper(trim((string) (auth()->user()?->station ?? '')));
            if ($userStation !== '' && in_array($userStation, $filtered, true)) {
                return $userStation;
            }

            return (string) $filtered[0];
        }

        return 'CGK';
    }

    public function mount(SelfAuditService $service): void
    {
        $defaultStation = $this->defaultStationForCurrentUser();
        $lockedDivision = $this->lockedDivisionForCurrentUser();

        $this->f_plan_date = now()->toDateString();
        $this->f_inspector_name = auth()->user()?->name ?? 'Auditor';
        $this->f_station = $defaultStation;
        $this->f_provider = 'JT';
        $this->p_plan_date = now()->toDateString();
        $this->p_station = $defaultStation;
        $this->p_inspector = auth()->user()?->name ?? '';
        if ($lockedDivision !== null) {
            $this->f_schedule_type = $lockedDivision;
            $this->p_division = $lockedDivision;
            $this->divisionFilter = $lockedDivision;
        }
        $this->summaryYear = (int) now()->year;
        $this->summaryMonth = (int) now()->month;
        $this->monitorDate = now()->toDateString();
        $this->monitorDateFrom = now()->subDays(6)->toDateString();
        $this->monitorDateTo = now()->toDateString();
        if ($lockedDivision !== null) {
            $this->monitorDivision = $lockedDivision;
        }

        $this->initChecklist($service);
        $this->roomFindings = [$this->blankRoomFinding()];
        $this->roomFindingPhotos = [];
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
                'implementation' => 'SAT',
                'remarks' => '',
            ];

            $this->defectsData[$key] = [$this->blankDefect()];
        }

        $this->f_no_rec = $service->generateNoRec();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['history', 'monitoring', 'defects', 'room_findings', 'plan', 'summary', 'form'], true) ? $tab : 'history';
        $this->resetPage();
    }

    public function setMonitorMode(string $mode): void
    {
        $this->monitorMode = $mode === 'daily' ? 'daily' : 'range';
    }

    public function setMonitorPreset(string $preset): void
    {
        $today = now();
        match ($preset) {
            'today' => [
                $this->monitorMode = 'daily',
                $this->monitorDate = $today->toDateString(),
            ],
            'yesterday' => [
                $this->monitorMode = 'daily',
                $this->monitorDate = $today->copy()->subDay()->toDateString(),
            ],
            '14d' => [
                $this->monitorMode = 'range',
                $this->monitorDateFrom = $today->copy()->subDays(13)->toDateString(),
                $this->monitorDateTo = $today->toDateString(),
            ],
            'month' => [
                $this->monitorMode = 'range',
                $this->monitorDateFrom = $today->copy()->startOfMonth()->toDateString(),
                $this->monitorDateTo = $today->toDateString(),
            ],
            default => [
                $this->monitorMode = 'range',
                $this->monitorDateFrom = $today->copy()->subDays(6)->toDateString(),
                $this->monitorDateTo = $today->toDateString(),
            ],
        };
    }

    public function setMonitorStatusFilter(string $status): void
    {
        $this->monitorStatusFilter = in_array($status, ['all', 'reported', 'missing'], true) ? $status : 'all';
    }

    public function inspectStationDate(string $station, string $date): void
    {
        $sta = strtoupper(trim($station));
        $lockedDivision = $this->lockedDivisionForCurrentUser();

        $this->stationFilter = $sta;
        $this->dateStart = $date;
        $this->dateEnd = $date;
        $this->divisionFilter = $lockedDivision ?? $this->monitorDivision;
        $this->activeTab = 'history';
        $this->resetPage();
    }

    public function startAuditForStationDate(string $station, string $date, SelfAuditService $service): void
    {
        $sta = strtoupper(trim($station));
        $allowedStations = $this->allowedStationsForCurrentUser();

        $this->startInput(SelfAuditModel::TYPE_AIRCRAFT, $service);
        $this->f_plan_date = $date;

        if (! $this->isStationLockedForCurrentUser()) {
            if ($allowedStations === null || in_array($sta, $allowedStations, true)) {
                $this->f_station = $sta;
            }
        }
    }

    public function exportStationMonitor(SelfAuditStationMonitorService $monitorService)
    {
        $rangeFrom = $this->monitorMode === 'daily' ? $this->monitorDate : $this->monitorDateFrom;
        $rangeTo = $this->monitorMode === 'daily' ? $this->monitorDate : $this->monitorDateTo;
        $division = $this->lockedDivisionForCurrentUser() ?? $this->monitorDivision;

        $data = $monitorService->build(
            $rangeFrom,
            $rangeTo,
            $division,
            $this->monitorAuditType,
            $this->allowedStationsForCurrentUser(),
            $this->monitorStatusFilter
        );

        $fromTag = str_replace('-', '', $data['date_from']);
        $toTag = str_replace('-', '', $data['date_to']);
        $fileName = $fromTag === $toTag
            ? "Self Audit STA Monitoring {$fromTag}.xlsx"
            : "Self Audit STA Monitoring {$fromTag} {$toTag}.xlsx";

        return (new SelfAuditStationMonitorExport($data))->download($fileName);
    }

    public function openInputChoiceModal(): void
    {
        $this->showInputChoiceModal = true;
    }

    public function closeInputChoiceModal(): void
    {
        $this->showInputChoiceModal = false;
    }

    public function startInput(string $type, SelfAuditService $service): void
    {
        $normalized = strtolower(trim($type)) === SelfAuditModel::TYPE_ROOM
            ? SelfAuditModel::TYPE_ROOM
            : SelfAuditModel::TYPE_AIRCRAFT;

        $this->f_audit_type = $normalized;
        $this->f_ac_reg = '';
        $this->f_room_name = '';
        $this->f_room_location = '';
        $this->f_remarks = '';
        $this->f_insp_svr_no = '';
        $this->f_room_condition = 'passed';
        $this->roomFindings = [$this->blankRoomFinding()];
        $this->roomFindingPhotos = [];

        if ($normalized === SelfAuditModel::TYPE_ROOM) {
            $this->f_provider = 'ROOM';
            $this->f_checklist_no = 'ROOM-FORM';
            $this->f_objectivity = 'SELF_AUDIT';
            $this->f_no_rec = $service->generateNoRec();
        } else {
            $this->f_provider = 'JT';
            $this->f_checklist_no = 'SELF-AUDIT';
            $this->f_objectivity = 'BEAUTIFICATION_INSP';
            $this->initChecklist($service);
        }

        $this->f_station = $this->defaultStationForCurrentUser();
        $lockedDivision = $this->lockedDivisionForCurrentUser();
        if ($lockedDivision !== null) {
            $this->f_schedule_type = $lockedDivision;
        }

        $this->resetValidation();
        $this->showInputChoiceModal = false;
        $this->activeTab = 'form';
    }

    public function switchAuditType(string $type, SelfAuditService $service): void
    {
        $this->startInput($type, $service);
    }

    public function setRoomCondition(string $condition): void
    {
        $this->f_room_condition = $condition === 'finding' ? 'finding' : 'passed';
        if ($this->f_room_condition === 'finding' && $this->roomFindings === []) {
            $this->roomFindings = [$this->blankRoomFinding()];
        }
    }

    public function addRoomFinding(): void
    {
        $this->roomFindings[] = $this->blankRoomFinding();
    }

    public function removeRoomFinding(int $index): void
    {
        if (count($this->roomFindings) <= 1) {
            return;
        }

        unset($this->roomFindings[$index], $this->roomFindingPhotos[$index]);
        $this->roomFindings = array_values($this->roomFindings);
        $this->roomFindingPhotos = array_values($this->roomFindingPhotos);
    }

    /**
     * @return array{area: string, defect_description: string, severity: string, corrective_action: string}
     */
    private function blankRoomFinding(): array
    {
        return [
            'area' => self::ROOM_AREAS[0],
            'defect_description' => '',
            'severity' => 'Minor',
            'corrective_action' => '',
        ];
    }

    public function updatedFAcReg(string $value): void
    {
        $reg = SelfAuditPlan::normalizeRegistration($value);
        if ($reg === '') {
            return;
        }

        $ac = Aircraft::where('registration', $reg)->first();
        if ($ac && $ac->maskapai) {
            $m = strtoupper((string) $ac->maskapai);
            if (str_contains($m, 'BATIK')) {
                $this->f_provider = 'ID';
            } elseif (str_contains($m, 'SUPER')) {
                $this->f_provider = 'IU';
            } elseif (str_contains($m, 'WINGS')) {
                $this->f_provider = 'IW';
            } elseif (str_contains($m, 'LION')) {
                $this->f_provider = 'JT';
            }
        }
    }

    public function updatedInspectorFilter(): void
    {
        $this->resetPage();
        $this->resetPage('findings_page');
        $this->resetPage('room_findings_page');
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->auditTypeFilter = '';
        $this->divisionFilter = $this->lockedDivisionForCurrentUser() ?? '';
        $this->stationFilter = '';
        $this->providerFilter = '';
        $this->inspectorFilter = '';
        $this->statusFilter = '';
        $this->dateStart = '';
        $this->dateEnd = '';
        $this->resetPage();
    }

    public function resetPlanFilters(): void
    {
        $this->planSearch = '';
        $this->planDivisionFilter = '';
        $this->planStationFilter = '';
        $this->planStatusFilter = '';
        $this->planDateFrom = '';
        $this->planDateTo = '';
        $this->resetPage('plans_page');
    }

    public function openPlanModal(): void
    {
        $this->p_plan_date = now()->toDateString();
        $this->p_division = $this->lockedDivisionForCurrentUser() ?? 'PI';
        $this->p_registrations = '';
        $this->p_station = $this->defaultStationForCurrentUser();
        $this->p_inspector = auth()->user()?->name ?? '';
        $this->p_notes = '';
        $this->p_allow_recent_overlap = false;
        $this->resetValidation();
        $this->showPlanModal = true;
    }

    public function closePlanModal(): void
    {
        $this->showPlanModal = false;
        $this->resetValidation();
    }

    /**
     * Parse one or multiple aircraft registrations separated by comma, newline, semicolon, or space.
     *
     * @return array<int, string>
     */
    private function parsePlanRegistrations(string $input): array
    {
        $parts = preg_split('/[\s,;]+/', trim($input)) ?: [];
        $regs = [];
        foreach ($parts as $part) {
            $norm = SelfAuditPlan::normalizeRegistration($part);
            if ($norm !== '') {
                $regs[$norm] = $norm;
            }
        }

        return array_values($regs);
    }

    public function savePlan(SelfAuditPlanService $planService): void
    {
        $this->authorizeSelfAuditWrite($this->p_station);

        $this->validate([
            'p_plan_date' => 'required|date',
            'p_division' => 'required|in:CBM,PAINTING,AIEC,PI',
            'p_registrations' => 'required|string|max:2000',
            'p_station' => 'required|string|max:10',
            'p_inspector' => 'nullable|string|max:100',
            'p_notes' => 'nullable|string|max:1000',
        ], [
            'p_registrations.required' => 'Enter at least one aircraft registration such as PK-LQP.',
            'p_plan_date.required' => 'Plan date is required.',
            'p_station.required' => 'Station is required.',
        ]);

        $regs = $this->parsePlanRegistrations($this->p_registrations);
        if ($regs === []) {
            $this->addError('p_registrations', 'Aircraft registration is invalid.');

            return;
        }

        $exactBlocked = [];
        $windowBlocked = [];

        foreach ($regs as $reg) {
            $check = $planService->checkDoubleCheck($reg, $this->p_plan_date, $this->doubleCheckWindowDays);
            if ($check['has_exact_plan']) {
                $exactBlocked[] = $reg;
            } elseif ($check['has_conflict'] && ! $this->p_allow_recent_overlap) {
                $windowBlocked[] = $reg;
            }
        }

        if ($exactBlocked !== []) {
            $this->addError(
                'p_registrations',
                'Double check blocked: '.implode(', ', $exactBlocked).' already has an active plan on '.$this->p_plan_date.'.'
            );

            return;
        }

        if ($windowBlocked !== []) {
            $this->addError(
                'p_registrations',
                'Double check warning within '.$this->doubleCheckWindowDays.' days: '.implode(', ', $windowBlocked).' already has a recent plan or audit. Tick the confirmation box below to schedule anyway.'
            );

            return;
        }

        $station = strtoupper(trim($this->p_station));
        $aircraftMap = Aircraft::whereIn('registration', $regs)->pluck('maskapai', 'registration');

        foreach ($regs as $reg) {
            $maskapai = strtoupper((string) ($aircraftMap[$reg] ?? ''));
            $operator = match (true) {
                str_contains($maskapai, 'BATIK') => 'ID',
                str_contains($maskapai, 'SUPER') => 'IU',
                str_contains($maskapai, 'WINGS') => 'IW',
                str_contains($maskapai, 'THAI') => 'SL',
                str_contains($maskapai, 'MALAYSIA') || str_contains($maskapai, 'MALINDO') => 'OD',
                $maskapai !== '' => 'JT',
                default => null,
            };

            SelfAuditPlan::create([
                'plan_date' => $this->p_plan_date,
                'division' => $this->p_division,
                'aircraft_registration' => $reg,
                'operator' => $operator,
                'station' => $station,
                'assigned_inspector' => trim($this->p_inspector) ?: null,
                'status' => SelfAuditPlan::STATUS_PLANNED,
                'notes' => trim($this->p_notes) ?: null,
                'created_by' => auth()->id(),
            ]);
        }

        $count = count($regs);
        $this->showPlanModal = false;
        $this->p_registrations = '';
        $this->p_allow_recent_overlap = false;
        session()->flash('message', "{$count} aircraft registrations added to Self Audit Plan for {$this->p_division} on {$this->p_plan_date}.");
    }

    public function startAuditFromPlan(int $planId, SelfAuditService $service): void
    {
        $plan = SelfAuditPlan::find($planId);
        if (! $plan) {
            return;
        }

        $this->f_audit_type = SelfAuditModel::TYPE_AIRCRAFT;
        $this->f_room_name = '';
        $this->f_room_location = '';
        $this->f_checklist_no = 'SELF-AUDIT';
        $this->initChecklist($service);
        $this->f_schedule_type = $plan->division ?: 'PI';
        $this->f_objectivity = 'SELF_AUDIT';
        $this->f_plan_date = $plan->plan_date ? $plan->plan_date->toDateString() : now()->toDateString();
        $this->f_ac_reg = $plan->aircraft_registration;
        $this->f_station = $plan->station ?: 'CGK';
        $this->f_provider = $plan->operator ?: 'JT';
        $this->f_inspector_name = $plan->assigned_inspector ?: (auth()->user()?->name ?? 'Auditor');
        $this->updatedFAcReg($this->f_ac_reg);
        $this->activeTab = 'form';
    }

    public function markPlanStatus(int $planId, string $status): void
    {
        if (! in_array($status, [SelfAuditPlan::STATUS_PLANNED, SelfAuditPlan::STATUS_DONE, SelfAuditPlan::STATUS_CANCELLED], true)) {
            return;
        }

        $plan = SelfAuditPlan::find($planId);
        if (! $plan) {
            return;
        }

        $this->authorizeSelfAuditWrite($plan->station);
        $plan->update(['status' => $status]);
        session()->flash('message', "Plan status for {$plan->aircraft_registration} updated to {$status}.");
    }

    public function deletePlan(int $planId): void
    {
        $plan = SelfAuditPlan::find($planId);
        if (! $plan) {
            return;
        }

        $this->authorizeSelfAuditWrite($plan->station, requireAdmin: true);
        $reg = $plan->aircraft_registration;
        $plan->delete();
        session()->flash('message', "Self Audit Plan for {$reg} deleted.");
    }

    public function importManualSelfAudit(SelfAuditManualImporter $importer): void
    {
        $this->authorizeSelfAuditWrite(null);
        $this->validate([
            'manualImportFile' => 'required|file|extensions:xlsx,xls,xlsm,csv,txt|max:51200',
            'manualImportDivision' => 'required|in:CBM,PAINTING,AIEC,PI',
        ]);

        try {
            $stats = $importer->import($this->manualImportFile->getRealPath(), $this->manualImportDivision);
        } catch (\Throwable $e) {
            $this->addError('manualImportFile', $e->getMessage());

            return;
        }

        session()->flash(
            'message',
            "Manual Self Audit import succeeded: {$stats['audits_created']} audit sessions and {$stats['findings_created']} findings saved."
            .(($stats['skipped_duplicates'] ?? 0) > 0 ? " {$stats['skipped_duplicates']} duplicate NO_REC session(s) skipped." : '')
            .($stats['skipped_rows'] > 0 ? " {$stats['skipped_rows']} rows without registration were skipped." : '')
        );
        $this->reset('manualImportFile', 'showManualImportModal');
    }

    public function downloadManualTemplate(): StreamedResponse
    {
        $csv = SelfAuditManualImporter::templateCsvContent();

        return response()->streamDownload(function () use ($csv): void {
            echo $csv;
        }, 'Template Self Audit Import.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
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
                    'Only Admin, PIC, or Korhub may delete audits or bulk import findings.'
                );
            }
        }

        if ($user && $station !== null) {
            $allowedStations = CbmStation::writableStationsForUser($user);
            if ($allowedStations !== null) {
                $sta = strtoupper(trim($station));
                abort_unless($sta !== '' && in_array($sta, $allowedStations, true), 403, 'You do not have permission to modify Self Audit records at this station.');
            }
        }
    }

    public function saveAudit(SelfAuditService $service): void
    {
        $lockedDivision = $this->lockedDivisionForCurrentUser();
        if ($lockedDivision !== null) {
            $this->f_schedule_type = $lockedDivision;
        }

        if ($this->isStationLockedForCurrentUser()) {
            $this->f_station = strtoupper(trim((string) (auth()->user()?->station ?? '')));
        }

        $this->authorizeSelfAuditWrite($this->f_station);

        if ($this->f_audit_type === SelfAuditModel::TYPE_ROOM) {
            $rules = [
                'f_plan_date' => 'required|date',
                'f_room_name' => 'required|string|max:120',
                'f_room_location' => 'nullable|string|max:120',
                'f_station' => 'required|string|max:10',
                'f_inspector_name' => 'required|string|max:100',
                'f_remarks' => 'nullable|string|max:2000',
                'roomFindingPhotos.*' => 'nullable|file|image|max:15360',
            ];

            if ($this->f_room_condition === 'finding') {
                $rules['roomFindings.*.area'] = 'required|string|max:120';
                $rules['roomFindings.*.defect_description'] = 'required|string|max:2000';
                $rules['roomFindings.*.severity'] = 'required|in:Minor,Major,Critical';
            }

            $this->validate($rules, [
                'f_plan_date.required' => 'Audit date is required.',
                'f_room_name.required' => 'Room name is required.',
                'f_station.required' => 'Station is required.',
                'f_inspector_name.required' => 'Inspector name is required.',
                'roomFindings.*.defect_description.required' => 'Finding description is required.',
                'roomFindingPhotos.*.image' => 'Evidence photo must be a valid image file.',
                'roomFindingPhotos.*.max' => 'Evidence photo may not exceed 15 MB.',
            ]);

            $findingsPayload = [];
            if ($this->f_room_condition === 'finding') {
                foreach ($this->roomFindings as $idx => $findingRow) {
                    $photoFile = $this->roomFindingPhotos[$idx] ?? null;
                    if ($photoFile && is_object($photoFile)) {
                        $findingRow['photo_path'] = app(\App\Services\Cloud\ModuleMediaDriveService::class)->store($photoFile, 'self-audit-defects', 'self-audit-defects', true);
                    }
                    $findingsPayload[] = $findingRow;
                }
            }

            $this->f_no_rec = DocNoNormalizer::normalizeOrEmpty($this->f_no_rec);
            $savedAudit = $service->storeRoomAudit([
                'no_rec' => $this->f_no_rec !== '' ? $this->f_no_rec : $service->generateNoRec(),
                'schedule_type' => $this->f_schedule_type,
                'objectivity' => $this->f_objectivity ?: 'SELF_AUDIT',
                'insp_svr_no' => $this->f_insp_svr_no,
                'plan_date' => $this->f_plan_date,
                'room_name' => $this->f_room_name,
                'room_location' => $this->f_room_location,
                'station' => $this->f_station,
                'inspector_name' => $this->f_inspector_name,
                'inspector_id' => $this->f_inspector_id,
                'remarks' => $this->f_remarks,
            ], $findingsPayload);

            session()->flash('message', "Room Self Audit {$savedAudit->no_rec} saved with {$savedAudit->total_published_findings} findings.");

            $this->openDetail($savedAudit->id);
            $this->startInput(SelfAuditModel::TYPE_ROOM, $service);
            $this->activeTab = 'history';

            return;
        }

        $this->validate([
            'f_plan_date' => 'required|date',
            'f_provider' => 'required|string|max:10',
            'f_ac_reg' => 'required|string|max:20',
            'f_station' => 'required|string|max:10',
            'f_inspector_name' => 'required|string|max:100',
            'defectPhotos.*.*' => 'nullable|file|image|max:15360',
        ], [
            'f_ac_reg.required' => 'Aircraft registration is required.',
            'f_station.required' => 'Station is required.',
            'f_inspector_name.required' => 'Inspector name is required.',
            'defectPhotos.*.*.image' => 'Evidence photo must be a valid image file.',
            'defectPhotos.*.*.max' => 'Evidence photo may not exceed 15 MB.',
        ]);

        // Process uploaded defect photos
        foreach ($this->defectPhotos as $key => $files) {
            foreach ((array) $files as $defectIndex => $file) {
                if ($file && is_object($file) && isset($this->defectsData[$key][$defectIndex])) {
                    $this->defectsData[$key][$defectIndex]['photo_path'] = app(\App\Services\Cloud\ModuleMediaDriveService::class)->store($file, 'self-audit-defects', 'self-audit-defects', true);
                }
            }
        }

        $this->f_no_rec = DocNoNormalizer::normalizeOrEmpty($this->f_no_rec);
        $headerData = [
            'no_rec' => $this->f_no_rec !== '' ? $this->f_no_rec : $service->generateNoRec(),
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

        session()->flash('message', "Self Audit {$savedAudit->no_rec} saved with {$savedAudit->total_published_findings} findings.");

        // Open detail modal for the newly created audit
        $this->openDetail($savedAudit->id);
        $this->initChecklist($service);
        $this->activeTab = 'history';
    }

    public function clearForm(SelfAuditService $service): void
    {
        $this->startInput($this->f_audit_type, $service);
        session()->flash('message', 'Self Audit input form has been reset.');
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

    public function openDefectPhoto(int $defectId, string $type = 'open'): void
    {
        $defect = SelfAuditDefect::find($defectId);
        if (! $defect) {
            return;
        }

        $isClosed = strtolower(trim($type)) === 'closed';
        $hasPhoto = $isClosed ? filled($defect->closed_photo_path) : filled($defect->photo_path);
        if (! $hasPhoto) {
            return;
        }

        $this->previewPhotoUrl = route(
            'modules.inspection.self-audit.defect-photo',
            $isClosed ? ['defect' => $defect->id, 'type' => 'closed'] : $defect->id,
            false
        );
        $this->previewPhotoTitle = $isClosed
            ? $defect->no_finding.' — Closed Evidence'
            : $defect->no_finding;
    }

    public function closePhotoPreview(): void
    {
        $this->previewPhotoUrl = null;
        $this->previewPhotoTitle = null;
    }

    public function openEvidenceModal(int $defectId, bool $markClosed = true): void
    {
        $defect = SelfAuditDefect::with('selfAudit:id,station,audit_type,room_name,ac_reg')->find($defectId);
        if (! $defect) {
            return;
        }

        $this->authorizeSelfAuditWrite($defect->selfAudit?->station);
        $this->resetValidation();
        $this->evidenceDefectId = $defect->id;
        $this->evidenceMarkClosed = $markClosed;
        $this->openEvidencePhoto = null;
        $this->closedEvidencePhoto = null;
        $this->evidenceClosingRemarks = (string) ($defect->closing_remarks ?? '');
        $this->showEvidenceModal = true;
    }

    public function closeEvidenceModal(): void
    {
        $this->showEvidenceModal = false;
        $this->evidenceDefectId = null;
        $this->openEvidencePhoto = null;
        $this->closedEvidencePhoto = null;
        $this->evidenceClosingRemarks = '';
        $this->resetValidation();
    }

    public function saveDefectEvidence(SelfAuditService $service): void
    {
        if (! $this->evidenceDefectId) {
            return;
        }

        $defect = SelfAuditDefect::with('selfAudit:id,station')->findOrFail($this->evidenceDefectId);
        $this->authorizeSelfAuditWrite($defect->selfAudit?->station);

        $this->validate([
            'openEvidencePhoto' => 'nullable|file|image|max:15360',
            'closedEvidencePhoto' => 'nullable|file|image|max:15360',
            'evidenceClosingRemarks' => 'nullable|string|max:2000',
        ], [
            'openEvidencePhoto.image' => 'Open evidence photo must be a valid image file.',
            'openEvidencePhoto.max' => 'Open evidence photo may not exceed 15 MB.',
            'closedEvidencePhoto.image' => 'Closed evidence photo must be a valid image file.',
            'closedEvidencePhoto.max' => 'Closed evidence photo may not exceed 15 MB.',
        ]);

        $mediaDrive = app(\App\Services\Cloud\ModuleMediaDriveService::class);
        $openPath = $this->openEvidencePhoto && is_object($this->openEvidencePhoto)
            ? $mediaDrive->store($this->openEvidencePhoto, 'self-audit-defects', 'self-audit-defects', true)
            : null;
        $closedPath = $this->closedEvidencePhoto && is_object($this->closedEvidencePhoto)
            ? $mediaDrive->store($this->closedEvidencePhoto, 'self-audit-defects', 'self-audit-defects', true)
            : null;
        $remarks = trim($this->evidenceClosingRemarks);

        if ($this->evidenceMarkClosed && ! $defect->is_closed) {
            $service->updateDefectStatus(
                $defect->id,
                'Closed',
                auth()->user()?->name,
                $closedPath,
                $remarks,
                $openPath
            );
            $msg = "Finding {$defect->no_finding} closed with evidence updated.";
        } else {
            $service->updateDefectEvidence($defect->id, $openPath, $closedPath, $remarks);
            $msg = "Evidence for finding {$defect->no_finding} updated.";
        }

        $this->closeEvidenceModal();
        session()->flash('message', $msg);
        if ($this->showDetailModal) {
            session()->flash('detail_message', $msg);
        }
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

        session()->flash('detail_message', "Finding {$defect->no_finding} status updated to {$newStatus}.");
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

        session()->flash('message', "Self Audit record {$noRec} deleted.");
    }

    /**
     * File ICT PI adalah temuan tim sendiri. Isinya masuk ke ICT Findings kategori PI karena tidak punya 23 item checklist dan skor.
     */
    public function importPi(IctFindingFileImporter $importer): void
    {
        $this->authorizeSelfAuditWrite(null, requireAdmin: true);
        $this->validate(['importFile' => 'required|file|extensions:xlsx,xls,xlsm,csv|max:51200']);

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
        $fileName = 'Self Audit '.now()->format('Ymd His').'.xlsx';

        return (new SelfAuditExport(
            $this->search,
            $this->stationFilter,
            $this->providerFilter,
            $this->inspectorFilter
        ))->download($fileName);
    }

    public function render()
    {
        $allowedStations = $this->allowedStationsForCurrentUser();
        $lockedDivision = $this->lockedDivisionForCurrentUser();

        $applyStationScope = function ($query, string $column = 'station') use ($allowedStations): void {
            if ($allowedStations === null) {
                return;
            }

            if ($allowedStations === []) {
                $query->whereRaw('1 = 0');

                return;
            }

            $placeholders = implode(', ', array_fill(0, count($allowedStations), '?'));
            $query->whereRaw("UPPER(TRIM({$column})) IN ({$placeholders})", $allowedStations);
        };

        $applyDivisionScope = function ($query, string $column = 'schedule_type') use ($lockedDivision): void {
            if ($lockedDivision === null) {
                return;
            }

            $query->whereRaw("UPPER(TRIM({$column})) = ?", [$lockedDivision]);
        };

        // ── 1. Self Audit History Query ──
        $historyBaseQuery = SelfAuditModel::query()
            ->tap(function ($q) use ($applyStationScope, $applyDivisionScope): void {
                $applyStationScope($q, 'station');
                $applyDivisionScope($q, 'schedule_type');
            })
            ->when($this->search, function ($q) {
                $term = strtolower(trim($this->search));
                $q->where(function ($sub) use ($term) {
                    $sub->where('no_rec', 'like', "%{$term}%")
                        ->orWhere('periode', 'like', "%{$term}%")
                        ->orWhere('ac_reg', 'like', "%{$term}%")
                        ->orWhere('room_name', 'like', "%{$term}%")
                        ->orWhere('room_location', 'like', "%{$term}%")
                        ->orWhere('station', 'like', "%{$term}%")
                        ->orWhere('inspector_name', 'like', "%{$term}%")
                        ->orWhere('provider', 'like', "%{$term}%")
                        ->orWhere('schedule_type', 'like', "%{$term}%");
                });
            })
            ->when($this->auditTypeFilter === SelfAuditModel::TYPE_ROOM, fn ($q) => $q->where('audit_type', SelfAuditModel::TYPE_ROOM))
            ->when($this->auditTypeFilter === SelfAuditModel::TYPE_AIRCRAFT, fn ($q) => $q->where(fn ($sub) => $sub->whereNull('audit_type')->orWhere('audit_type', SelfAuditModel::TYPE_AIRCRAFT)))
            ->when($this->divisionFilter && $lockedDivision === null, fn ($q) => $q->whereRaw('UPPER(TRIM(schedule_type)) = ?', [strtoupper($this->divisionFilter)]))
            ->when($this->stationFilter, fn ($q) => $q->where('station', $this->stationFilter))
            ->when($this->providerFilter, fn ($q) => $q->where('provider', $this->providerFilter))
            ->when($this->inspectorFilter !== '', fn ($q) => $q->whereRaw('LOWER(TRIM(inspector_name)) = ?', [mb_strtolower(trim($this->inspectorFilter))]))
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->dateStart, fn ($q) => $q->whereDate('plan_date', '>=', $this->dateStart))
            ->when($this->dateEnd, fn ($q) => $q->whereDate('plan_date', '<=', $this->dateEnd));

        $audits = $this->activeTab === 'history'
            ? (clone $historyBaseQuery)
                ->with(['items', 'defects'])
                ->orderBy('plan_date', 'desc')
                ->orderBy('id', 'desc')
                ->scrollPaginate(25)
            : new LengthAwarePaginator([], (clone $historyBaseQuery)->count(), 25, 1);

        // ── 2. Self Audit Aircraft Findings Query (separated from Room Findings) ──
        if ($this->activeTab === 'defects') {
            $aircraftFindingsQuery = SelfAuditDefect::with(['selfAudit.items', 'ictFinding'])
                ->whereHas('selfAudit', function ($aq) use ($applyStationScope, $applyDivisionScope): void {
                    $aq->where(fn ($sub) => $sub
                        ->whereNull('audit_type')
                        ->orWhere('audit_type', SelfAuditModel::TYPE_AIRCRAFT));
                    $applyStationScope($aq, 'station');
                    $applyDivisionScope($aq, 'schedule_type');
                })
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
                ->when($this->divisionFilter && $lockedDivision === null, fn ($q) => $q->whereHas('selfAudit', fn ($aq) => $aq->whereRaw('UPPER(TRIM(schedule_type)) = ?', [strtoupper($this->divisionFilter)])))
                ->when($this->stationFilter, fn ($q) => $q->whereHas('selfAudit', fn ($aq) => $aq->where('station', $this->stationFilter)))
                ->when($this->inspectorFilter !== '', fn ($q) => $q->whereHas('selfAudit', fn ($aq) => $aq->whereRaw('LOWER(TRIM(inspector_name)) = ?', [mb_strtolower(trim($this->inspectorFilter))])))
                ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
                ->orderByRaw("CASE WHEN status = 'Closed' THEN 1 ELSE 0 END")
                ->orderBy('id', 'desc');

            $defectFindings = $aircraftFindingsQuery->scrollPaginate(25, ['*'], 'findings_page');
        } else {
            $defectFindings = new LengthAwarePaginator([], 0, 25, 1, ['pageName' => 'findings_page']);
        }

        // ── 2a. Self Audit Room Findings Query (standalone facility clearance tracking) ──
        if ($this->activeTab === 'room_findings') {
            $roomFindingsQuery = SelfAuditDefect::with(['selfAudit'])
                ->whereHas('selfAudit', function ($aq) use ($applyStationScope, $applyDivisionScope): void {
                    $aq->where('audit_type', SelfAuditModel::TYPE_ROOM);
                    $applyStationScope($aq, 'station');
                    $applyDivisionScope($aq, 'schedule_type');
                })
                ->when($this->search, function ($q) {
                    $term = strtolower(trim($this->search));
                    $q->where(function ($sub) use ($term) {
                        $sub->where('no_finding', 'like', "%{$term}%")
                            ->orWhere('defect_description', 'like', "%{$term}%")
                            ->orWhere('checkpoint_title', 'like', "%{$term}%")
                            ->orWhereHas('selfAudit', function ($aq) use ($term) {
                                $aq->where('room_name', 'like', "%{$term}%")
                                    ->orWhere('room_location', 'like', "%{$term}%")
                                    ->orWhere('station', 'like', "%{$term}%");
                            });
                    });
                })
                ->when($this->divisionFilter && $lockedDivision === null, fn ($q) => $q->whereHas('selfAudit', fn ($aq) => $aq->whereRaw('UPPER(TRIM(schedule_type)) = ?', [strtoupper($this->divisionFilter)])))
                ->when($this->stationFilter, fn ($q) => $q->whereHas('selfAudit', fn ($aq) => $aq->where('station', $this->stationFilter)))
                ->when($this->inspectorFilter !== '', fn ($q) => $q->whereHas('selfAudit', fn ($aq) => $aq->whereRaw('LOWER(TRIM(inspector_name)) = ?', [mb_strtolower(trim($this->inspectorFilter))])))
                ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
                ->orderByRaw("CASE WHEN status = 'Closed' THEN 1 ELSE 0 END")
                ->orderBy('id', 'desc');

            $roomFindingsList = $roomFindingsQuery->scrollPaginate(25, ['*'], 'room_findings_page');
        } else {
            $roomFindingsList = new LengthAwarePaginator([], 0, 25, 1, ['pageName' => 'room_findings_page']);
        }

        // ── 2b. Query Self Audit Plan Registrasi (PI & Multi-Divisi) ──
        $planService = app(SelfAuditPlanService::class);
        if ($this->activeTab === 'plan') {
            $plansQuery = SelfAuditPlan::with('selfAudit:id,no_rec,score,status')
                ->tap(function ($q) use ($applyStationScope, $applyDivisionScope): void {
                    $applyStationScope($q, 'station');
                    $applyDivisionScope($q, 'division');
                })
                ->when($this->planSearch, function ($q) {
                    $term = strtolower(trim($this->planSearch));
                    $q->where(function ($sub) use ($term) {
                        $sub->where('aircraft_registration', 'like', "%{$term}%")
                            ->orWhere('station', 'like', "%{$term}%")
                            ->orWhere('operator', 'like', "%{$term}%")
                            ->orWhere('assigned_inspector', 'like', "%{$term}%")
                            ->orWhere('notes', 'like', "%{$term}%");
                    });
                })
                ->when($this->planDivisionFilter && $lockedDivision === null, fn ($q) => $q->where('division', $this->planDivisionFilter))
                ->when($this->planStationFilter, fn ($q) => $q->where('station', $this->planStationFilter))
                ->when($this->planStatusFilter, fn ($q) => $q->where('status', $this->planStatusFilter))
                ->when($this->planDateFrom, fn ($q) => $q->whereDate('plan_date', '>=', $this->planDateFrom))
                ->when($this->planDateTo, fn ($q) => $q->whereDate('plan_date', '<=', $this->planDateTo))
                ->orderBy('plan_date', 'desc')
                ->orderBy('id', 'desc');

            $plans = $plansQuery->scrollPaginate(25, ['*'], 'plans_page');
        } else {
            $plans = new LengthAwarePaginator([], 0, 25, 1, ['pageName' => 'plans_page']);
        }

        $planAgg = SelfAuditPlan::query()
            ->tap(function ($q) use ($applyStationScope, $applyDivisionScope): void {
                $applyStationScope($q, 'station');
                $applyDivisionScope($q, 'division');
            })
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as planned, '
                .'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as done, '
                .'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as cancelled, '
                ."SUM(CASE WHEN division = 'PI' AND status = ? THEN 1 ELSE 0 END) as pi_planned",
                [
                    SelfAuditPlan::STATUS_PLANNED,
                    SelfAuditPlan::STATUS_DONE,
                    SelfAuditPlan::STATUS_CANCELLED,
                    SelfAuditPlan::STATUS_PLANNED,
                ]
            )
            ->first();

        $planStats = [
            'planned' => (int) ($planAgg->planned ?? 0),
            'done' => (int) ($planAgg->done ?? 0),
            'cancelled' => (int) ($planAgg->cancelled ?? 0),
            'pi_planned' => (int) ($planAgg->pi_planned ?? 0),
        ];

        // Live Anti-Double-Check for Aircraft Input Form & Plan Modal
        $formDoubleCheck = $this->activeTab === 'form' && $this->f_audit_type === SelfAuditModel::TYPE_AIRCRAFT && trim($this->f_ac_reg) !== ''
            ? $planService->checkDoubleCheck($this->f_ac_reg, $this->f_plan_date ?: now()->toDateString(), $this->doubleCheckWindowDays)
            : null;

        $planPreviewConflicts = [];
        if ($this->showPlanModal && trim($this->p_registrations) !== '') {
            $planRefDate = $this->p_plan_date ?: now()->toDateString();
            foreach ($this->parsePlanRegistrations($this->p_registrations) as $reg) {
                $check = $planService->checkDoubleCheck($reg, $planRefDate, $this->doubleCheckWindowDays);
                if ($check['has_conflict']) {
                    $planPreviewConflicts[$reg] = $check;
                }
            }
        }

        // Ringkasan Kesiapan Multi-Divisi menuju Quality Inspection Feb 2027
        $readiness = $planService->readinessSummary();

        // ── 3. Agregat KPI Statistik (Single-Pass Aggregates) ──
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString().' 23:59:59';

        $scopedAuditBase = function () use ($applyStationScope, $applyDivisionScope) {
            $query = SelfAuditModel::query();
            $applyStationScope($query, 'station');
            $applyDivisionScope($query, 'schedule_type');

            return $query;
        };

        $auditAgg = $scopedAuditBase()
            ->selectRaw(
                'COUNT(*) as total_all, '
                ."SUM(CASE WHEN status = 'Passed' THEN 1 ELSE 0 END) as passed_cnt, "
                .'SUM(CASE WHEN plan_date >= ? AND plan_date <= ? THEN 1 ELSE 0 END) as month_cnt, '
                .'COUNT(DISTINCT inspector_name) as active_techs',
                [$monthStart, $monthEnd]
            )
            ->first();

        $allAuditsCount = (int) ($auditAgg->total_all ?? 0);
        $passedAuditsCount = (int) ($auditAgg->passed_cnt ?? 0);
        $totalMonthAudits = (int) ($auditAgg->month_cnt ?? 0);
        $activeTechCount = (int) ($auditAgg->active_techs ?? 0);

        $passRate = $allAuditsCount > 0
            ? number_format(($passedAuditsCount / $allAuditsCount) * 100, 2)
            : '100.00';

        $defectAggQuery = DB::table('self_audit_defects as d')
            ->join('self_audits as a', 'a.id', '=', 'd.self_audit_id');
        $applyStationScope($defectAggQuery, 'a.station');
        $applyDivisionScope($defectAggQuery, 'a.schedule_type');

        $defectAgg = $defectAggQuery
            ->selectRaw(
                'COUNT(*) as total_findings, '
                ."SUM(CASE WHEN d.status != 'Closed' THEN 1 ELSE 0 END) as open_findings, "
                .'SUM(CASE WHEN a.audit_type IS NULL OR a.audit_type = ? THEN 1 ELSE 0 END) as aircraft_findings, '
                ."SUM(CASE WHEN d.status != 'Closed' AND (a.audit_type IS NULL OR a.audit_type = ?) THEN 1 ELSE 0 END) as open_aircraft_findings, "
                .'SUM(CASE WHEN a.audit_type = ? THEN 1 ELSE 0 END) as room_findings, '
                ."SUM(CASE WHEN d.status != 'Closed' AND a.audit_type = ? THEN 1 ELSE 0 END) as open_room_findings",
                [
                    SelfAuditModel::TYPE_AIRCRAFT,
                    SelfAuditModel::TYPE_AIRCRAFT,
                    SelfAuditModel::TYPE_ROOM,
                    SelfAuditModel::TYPE_ROOM,
                ]
            )
            ->first();

        $stats = [
            'total_audits_month' => $totalMonthAudits,
            'total_audits_all' => $allAuditsCount,
            'pass_rate' => $passRate.'%',
            'total_findings' => (int) ($defectAgg->total_findings ?? 0),
            'open_findings' => (int) ($defectAgg->open_findings ?? 0),
            'aircraft_findings' => (int) ($defectAgg->aircraft_findings ?? 0),
            'open_aircraft_findings' => (int) ($defectAgg->open_aircraft_findings ?? 0),
            'room_findings' => (int) ($defectAgg->room_findings ?? 0),
            'open_room_findings' => (int) ($defectAgg->open_room_findings ?? 0),
            'active_technicians' => max($activeTechCount, 1),
        ];

        // ── 4. Live Category Summary untuk Form Input ──
        $formSummary = $this->activeTab === 'form'
            ? $this->calculateFormCategorySummary()
            : [
                'categories' => [],
                'total_sat' => 0,
                'total_un' => 0,
                'total_findings' => 0,
                'score' => 100.00,
            ];

        // ── 5. Detail Data untuk Modal ──
        $selectedAudit = $this->selectedAuditId
            ? SelfAuditModel::with(['items', 'defects.ictFinding'])->find($this->selectedAuditId)
            : null;

        $evidenceDefect = ($this->showEvidenceModal && $this->evidenceDefectId)
            ? SelfAuditDefect::with(['selfAudit:id,no_rec,audit_type,room_name,room_location,ac_reg,station'])->find($this->evidenceDefectId)
            : null;

        if ($allowedStations !== null) {
            $stationOptions = array_values(array_filter(
                $allowedStations,
                fn (string $s): bool => $s !== '__NO_STATION__'
            ));
        } else {
            $dbStations = SelfAuditModel::query()
                ->whereNotNull('station')
                ->where('station', '!=', '')
                ->distinct()
                ->pluck('station')
                ->map(fn ($s) => strtoupper(trim((string) $s)))
                ->filter()
                ->all();
            $masterStations = CbmStation::query()
                ->where('status', 'Aktif')
                ->orderBy('station_code')
                ->pluck('station_code')
                ->map(fn ($s) => strtoupper(trim((string) $s)))
                ->filter()
                ->all();
            $stationOptions = array_values(array_unique(array_merge(NsrdiPivotService::STATION_ORDER, $masterStations, $dbStations)));
        }

        $inspectorOptions = in_array($this->activeTab, ['history', 'defects', 'room_findings'], true)
            ? $scopedAuditBase()
                ->whereNotNull('inspector_name')
                ->where('inspector_name', '!=', '')
                ->distinct()
                ->pluck('inspector_name')
                ->map(fn ($name) => trim((string) $name))
                ->filter()
                ->unique(fn (string $name) => mb_strtolower($name))
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->all()
            : [];

        $aircraftList = $this->activeTab === 'form'
            ? Aircraft::query()
                ->where('status', 'Aktif')
                ->orderBy('registration')
                ->pluck('registration')
                ->all()
            : [];

        if ($this->activeTab === 'form') {
            $dbRooms = Schema::hasColumn('self_audits', 'room_name')
                ? SelfAuditModel::query()
                    ->whereNotNull('room_name')
                    ->where('room_name', '!=', '')
                    ->distinct()
                    ->pluck('room_name')
                    ->all()
                : [];
            $imsLocations = Schema::hasTable('ims_locations')
                ? ImsLocation::query()->where('is_active', true)->pluck('name')->all()
                : [];
            $workshopRacks = Schema::hasTable('workshop_racks')
                ? WorkshopRack::query()->pluck('rack_name')->all()
                : [];
            $roomOptions = array_values(array_unique(array_filter(array_map(
                fn ($v) => trim((string) $v),
                array_merge(self::STANDARD_ROOMS, $dbRooms, $imsLocations, $workshopRacks)
            ))));
            sort($roomOptions);
        } else {
            $roomOptions = [];
        }

        $summaryMatrix = [];
        if ($this->activeTab === 'summary') {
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
        }

        $stationMonitor = null;
        if ($this->activeTab === 'monitoring') {
            $rangeFrom = $this->monitorMode === 'daily' ? $this->monitorDate : $this->monitorDateFrom;
            $rangeTo = $this->monitorMode === 'daily' ? $this->monitorDate : $this->monitorDateTo;
            $monitorDiv = $lockedDivision ?? $this->monitorDivision;
            $stationMonitor = app(SelfAuditStationMonitorService::class)->build(
                $rangeFrom,
                $rangeTo,
                $monitorDiv,
                $this->monitorAuditType,
                $allowedStations,
                $this->monitorStatusFilter
            );
        }

        return view('livewire.modules.inspection.self-audit', [
            'audits' => $audits,
            'stationMonitor' => $stationMonitor,
            'defectFindings' => $defectFindings,
            'roomFindingsList' => $roomFindingsList,
            'plans' => $plans,
            'planStats' => $planStats,
            'formDoubleCheck' => $formDoubleCheck,
            'planPreviewConflicts' => $planPreviewConflicts,
            'readiness' => $readiness,
            'aircraftList' => $aircraftList,
            'roomOptions' => $roomOptions,
            'roomAreas' => self::ROOM_AREAS,
            'stats' => $stats,
            'formSummary' => $formSummary,
            'selectedAudit' => $selectedAudit,
            'evidenceDefect' => $evidenceDefect,
            'stationOptions' => $stationOptions,
            'inspectorOptions' => $inspectorOptions,
            'isStationLocked' => $this->isStationLockedForCurrentUser(),
            'lockedDivision' => $lockedDivision,
            'allowedStations' => $allowedStations,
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
