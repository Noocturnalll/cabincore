<?php

namespace App\Services\JobDesk;

use App\Models\AcscDefect;
use App\Models\Aircraft;
use App\Models\AircraftCleaning;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Models\FumigationWo;
use App\Models\IctFinding;
use App\Models\LgtRecord;
use App\Models\PpoSchedule;
use App\Models\User;
use App\Services\Acsc\AcscInspectionService;
use App\Services\Audit\AocResolver;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use App\Services\Ict\IctFindingMatcher;
use App\Support\DocNoNormalizer;
use Carbon\Carbon;

/**
 * Handles direct two-way create/update synchronization between Station Jobdesk
 * and real underlying operational module tables without touching WO/DMI evidence rules.
 */
class StationJobModuleSyncService
{
    /** @var array<int, string> */
    public const EDITABLE_SOURCES = [
        'lgt',
        'ict',
        'acsc',
        'fumigation',
        'cleaning',
        'ppo',
        'cml',
        'dbi',
    ];

    /** @var array<int, string> */
    public const CREATABLE_SOURCES = [
        'lgt',
        'ict',
        'fumigation',
        'cleaning',
        'ppo',
    ];

    /**
     * Determine whether the user is allowed to create or edit records for the given module source from Jobdesk.
     */
    public function canManageSource(?User $user, string $sourceKey): bool
    {
        if (! $user || RbacTierService::isViewOnly($user)) {
            return false;
        }

        $sourceKey = strtolower(trim($sourceKey));
        if (! in_array($sourceKey, self::EDITABLE_SOURCES, true)) {
            return false;
        }

        $allowedDivisions = StationJobAggregator::allowedDivisionsForUser($user);
        $divisionAllowed = match ($sourceKey) {
            'cleaning' => in_array('aiec', $allowedDivisions, true),
            'ppo' => in_array('painting', $allowedDivisions, true),
            'fumigation', 'ict', 'acsc', 'cml', 'dbi' => in_array('cbm', $allowedDivisions, true),
            'lgt' => in_array('cbm', $allowedDivisions, true) || in_array('aiec', $allowedDivisions, true),
            default => false,
        };
        if (! $divisionAllowed) {
            return false;
        }

        if (ModulePermissionService::canManage($user, 'jobs')) {
            return true;
        }

        return match ($sourceKey) {
            'lgt' => ModulePermissionService::canManage($user, 'lgt')
                || $user->can('lgt.manage')
                || $user->can('lgt.plan'),
            'ict' => ModulePermissionService::canManage($user, 'ict_pi')
                || ModulePermissionService::canManage($user, 'ict_qaa')
                || $user->can('menu.ict')
                || $user->can('menu.production'),
            'acsc' => ModulePermissionService::canManage($user, 'ac_surveillance')
                || $user->can('menu.ict')
                || $user->can('menu.production'),
            'fumigation' => ModulePermissionService::canManage($user, 'fumigation')
                || ModulePermissionService::canManage($user, 'wo'),
            'cleaning' => ModulePermissionService::canManage($user, 'cleaning'),
            'ppo' => ModulePermissionService::canManage($user, 'ppo'),
            'cml', 'dbi' => ModulePermissionService::canManage($user, 'cml')
                || ModulePermissionService::canManage($user, 'dbi'),
            default => false,
        };
    }

    /**
     * Enforce operational station scope for one or more station tokens.
     *
     * @param  array<int, string>|string  $stations
     */
    public function authorizeStation(User $user, array|string $stations): void
    {
        $allowedStations = CbmStation::writableStationsForUser($user);
        if ($allowedStations === null) {
            return;
        }

        $rawList = is_array($stations) ? $stations : [$stations];
        $tokens = [];
        foreach ($rawList as $raw) {
            $clean = strtoupper(trim((string) $raw));
            if ($clean === '') {
                continue;
            }
            $normalized = preg_replace('/\s*-\s*/', ' ', $clean) ?? '';
            $parts = preg_split('/[\s\/,;|&+]+/', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($parts as $part) {
                $tok = trim($part);
                if ($tok !== '') {
                    $tokens[] = $tok;
                }
            }
        }
        $tokens = array_values(array_unique($tokens));

        abort_unless(
            $tokens !== [] && array_intersect($tokens, $allowedStations) !== [],
            403,
            'Station berada di luar kewenangan station Anda.'
        );
    }

    /**
     * Load an authorized record and return normalized form field values for the Jobdesk module modal.
     *
     * @return array<string, mixed>
     */
    public function findForEdit(User $user, string $sourceKey, int $id): array
    {
        RbacTierService::authorizeWrite($user);
        $sourceKey = strtolower(trim($sourceKey));
        abort_unless($this->canManageSource($user, $sourceKey), 403, 'Anda tidak memiliki izin untuk mengubah item ini.');

        return match ($sourceKey) {
            'lgt' => $this->mapLgtForEdit($user, $id),
            'ict' => $this->mapIctForEdit($user, $id),
            'acsc' => $this->mapAcscForEdit($user, $id),
            'fumigation' => $this->mapFumigationForEdit($user, $id),
            'cleaning' => $this->mapCleaningForEdit($user, $id),
            'ppo' => $this->mapPpoForEdit($user, $id),
            'cml', 'dbi' => $this->mapCmlForEdit($user, $id),
            default => abort(404, 'Sumber modul tidak didukung untuk edit langsung.'),
        };
    }

    /**
     * Create or update an LGT record directly inside lgt_records.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveLgt(User $user, ?int $id, array $data): LgtRecord
    {
        RbacTierService::authorizeWrite($user);
        abort_unless($this->canManageSource($user, 'lgt'), 403, 'Anda tidak memiliki izin mengelola LGT.');

        $station = strtoupper(trim((string) ($data['station'] ?? '')));
        $this->authorizeStation($user, $station);

        $existing = null;
        if ($id !== null) {
            $existing = LgtRecord::findOrFail($id);
            $this->authorizeStation($user, (string) $existing->station);
        }

        $allowedDivisions = StationJobAggregator::allowedDivisionsForUser($user);
        $canCbm = in_array('cbm', $allowedDivisions, true);
        $canAiec = in_array('aiec', $allowedDivisions, true);

        $reg = strtoupper(trim((string) ($data['aircraft_registration'] ?? '')));
        $cbmAction = $canCbm ? trim((string) ($data['cbm_action'] ?? '')) : trim((string) ($existing?->cbm_action ?? ''));
        $cbmMp = $canCbm ? trim((string) ($data['cbm_mp'] ?? '')) : trim((string) ($existing?->cbm_mp ?? ''));
        $cbmStatus = $canCbm
            ? (strtoupper(trim((string) ($data['cbm_status'] ?? 'OPEN'))) ?: 'OPEN')
            : (strtoupper(trim((string) ($existing?->cbm_status ?? 'OPEN'))) ?: 'OPEN');
        $aiecAction = $canAiec ? trim((string) ($data['aiec_action'] ?? '')) : trim((string) ($existing?->aiec_action ?? ''));
        $aiecMp = $canAiec ? trim((string) ($data['aiec_mp'] ?? '')) : trim((string) ($existing?->aiec_mp ?? ''));
        $aiecStatus = $canAiec
            ? (strtoupper(trim((string) ($data['aiec_status'] ?? 'OPEN'))) ?: 'OPEN')
            : (strtoupper(trim((string) ($existing?->aiec_status ?? 'OPEN'))) ?: 'OPEN');
        $reason = trim((string) ($data['reason'] ?? ''));
        $staTime = trim((string) ($data['sta_time'] ?? ''));
        $stdTime = trim((string) ($data['std_time'] ?? ''));

        $aoc = app(AocResolver::class)->resolve($reg)?->name;
        $hasJobs = $cbmAction !== '' || $aiecAction !== '';

        $payload = [
            'work_date' => (string) ($data['work_date'] ?? now()->toDateString()),
            'station' => $station,
            'aircraft_registration' => $reg,
            'aoc' => $aoc ?: $existing?->aoc,
            'sta_time' => $staTime !== '' ? $staTime : null,
            'std_time' => $stdTime !== '' ? $stdTime : null,
            'cbm_action' => $cbmAction !== '' ? $cbmAction : null,
            'cbm_mp' => $cbmMp !== '' ? $cbmMp : null,
            'cbm_status' => $cbmAction !== '' ? $cbmStatus : null,
            'aiec_action' => $aiecAction !== '' ? $aiecAction : null,
            'aiec_mp' => $aiecMp !== '' ? $aiecMp : null,
            'aiec_status' => $aiecAction !== '' ? $aiecStatus : null,
            'reason' => $reason !== '' ? $reason : null,
        ];

        if ($existing) {
            if ($hasJobs && ! $existing->filled_at) {
                $payload['filled_by'] = $user->id;
                $payload['filled_at'] = now();
            }
            $existing->update($payload);

            return $existing->fresh();
        }

        $payload['drafted_by'] = $user->id;
        if ($hasJobs) {
            $payload['filled_by'] = $user->id;
            $payload['filled_at'] = now();
        }

        return LgtRecord::create($payload);
    }

    /**
     * Create or update an ICT Finding directly inside ict_findings and sync ACSC score.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveIctFinding(User $user, ?int $id, array $data): IctFinding
    {
        RbacTierService::authorizeWrite($user);
        abort_unless($this->canManageSource($user, 'ict'), 403, 'Anda tidak memiliki izin mengelola ICT Findings.');

        $station = strtoupper(trim((string) ($data['station'] ?? '')));
        $this->authorizeStation($user, $station);

        $status = ucfirst(strtolower(trim((string) ($data['status'] ?? 'Open'))));
        if (! in_array($status, ['Open', 'Closed'], true)) {
            $status = 'Open';
        }

        if ($id !== null) {
            $finding = IctFinding::findOrFail($id);
            $this->authorizeStation($user, (string) $finding->station);

            $description = trim((string) ($data['defect_description'] ?? ''));
            $remarks = trim((string) ($data['remarks'] ?? ''));

            $finding->update([
                'status' => $status,
                'remarks' => $remarks !== '' ? $remarks : null,
                'defect_description' => $description !== '' ? $description : $finding->defect_description,
                'closed_date' => $status === 'Closed' ? ($finding->closed_date ?? now()) : null,
                'closed_sta' => $status === 'Closed' ? ($finding->closed_sta ?: $finding->station) : null,
            ]);

            if (! empty($finding->aircraft_registration)) {
                app(AcscInspectionService::class)->recalculateAircraftFromIct($finding->aircraft_registration);
            }

            return $finding->fresh();
        }

        $reg = strtoupper(trim((string) ($data['aircraft_registration'] ?? '')));
        $category = strtoupper(trim((string) ($data['category'] ?? 'PI')));
        if (! in_array($category, ['PI', 'QAA'], true)) {
            $category = 'PI';
        }

        $noFinding = DocNoNormalizer::normalizeOrEmpty($data['no_finding'] ?? '');
        if ($noFinding === '') {
            $noFinding = 'ICT-'.$category.'-'.now()->format('Ym').'-'.str_pad((string) (IctFinding::count() + 1), 4, '0', STR_PAD_LEFT);
        }

        $operator = strtoupper(trim((string) ($data['operator'] ?? '')));
        if ($operator === '' && $reg !== '') {
            $operator = (string) (app(AocResolver::class)->resolve($reg)?->code ?? 'JT');
        }
        if ($operator === '') {
            $operator = 'JT';
        }

        $date = (string) ($data['date'] ?? now()->toDateString());
        $areaDept = strtoupper(trim((string) ($data['area_dept'] ?? 'CABIN'))) ?: 'CABIN';
        $remarks = trim((string) ($data['remarks'] ?? ''));

        $finding = IctFinding::create([
            'category' => $category,
            'no_finding' => $noFinding,
            'date' => $date,
            'perform_date' => $date,
            'operator' => $operator,
            'aircraft_registration' => $reg,
            'station' => $station,
            'area_dept' => $areaDept,
            'inspector_name' => $user->name,
            'defect_description' => trim((string) ($data['defect_description'] ?? '')),
            'remarks' => $remarks !== '' ? $remarks : null,
            'status' => $status,
            'closed_date' => $status === 'Closed' ? now() : null,
            'closed_sta' => $status === 'Closed' ? $station : null,
            'deployed_to_job_at' => now(),
            'deployed_to_job_by' => $user->id,
        ]);

        app(IctFindingMatcher::class)->run(collect([$finding]));
        if ($reg !== '') {
            app(AcscInspectionService::class)->recalculateAircraftFromIct($reg);
        }

        return $finding->fresh();
    }

    /**
     * Update an AC Surveillance defect directly inside acsc_defects and recalculate aircraft score.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateAcscDefect(User $user, int $id, array $data): AcscDefect
    {
        RbacTierService::authorizeWrite($user);
        abort_unless($this->canManageSource($user, 'acsc'), 403, 'Anda tidak memiliki izin mengelola AC Surveillance.');

        $defect = AcscDefect::with('inspection')->findOrFail($id);
        $stations = $this->extractStationsFromSector((string) ($defect->inspection?->sta_sector ?? ''));
        $this->authorizeStation($user, $stations);

        $status = ucfirst(strtolower(trim((string) ($data['status'] ?? 'Open'))));
        if (! in_array($status, [AcscDefect::STATUS_OPEN, AcscDefect::STATUS_CLOSED], true)) {
            $status = AcscDefect::STATUS_OPEN;
        }

        $description = trim((string) ($data['description'] ?? ''));
        $defect->update([
            'status' => $status,
            'description' => $description !== '' ? $description : $defect->description,
        ]);

        $acReg = trim((string) ($defect->inspection?->ac_reg ?? ''));
        if ($acReg !== '') {
            app(AcscInspectionService::class)->recalculateAircraftFromIct($acReg);
        }

        return $defect->fresh('inspection');
    }

    /**
     * Create or update a Fumigation WO directly inside fumigation_wos.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveFumigation(User $user, ?int $id, array $data): FumigationWo
    {
        RbacTierService::authorizeWrite($user);
        abort_unless($this->canManageSource($user, 'fumigation'), 403, 'Anda tidak memiliki izin mengelola Fumigasi.');

        $station = strtoupper(trim((string) ($data['station'] ?? '')));
        $this->authorizeStation($user, $station);

        $rawStatus = trim((string) ($data['status'] ?? 'Open'));
        $status = match (strtolower($rawStatus)) {
            'closed' => 'Closed',
            'in progress', 'in_progress' => 'In Progress',
            default => 'Open',
        };

        $payload = [
            'wo_number' => DocNoNormalizer::normalizeOrEmpty($data['wo_number'] ?? ''),
            'aircraft_registration' => strtoupper(trim((string) ($data['aircraft_registration'] ?? ''))),
            'date' => (string) ($data['date'] ?? now()->toDateString()),
            'station' => $station,
            'chemical_used' => trim((string) ($data['chemical_used'] ?? '')) ?: null,
            'dosage' => trim((string) ($data['dosage'] ?? '')) ?: null,
            'performed_by' => trim((string) ($data['performed_by'] ?? '')) ?: null,
            'description' => trim((string) ($data['description'] ?? '')) ?: 'Disinsection & Fumigasi Cockpit & Cabin Area',
            'remarks' => trim((string) ($data['remarks'] ?? '')) ?: null,
            'status' => $status,
        ];

        if ($id !== null) {
            $record = FumigationWo::findOrFail($id);
            $this->authorizeStation($user, (string) $record->station);
            $record->update($payload);

            return $record->fresh();
        }

        return FumigationWo::create($payload + [
            'source' => 'Manual Record',
        ]);
    }

    /**
     * Create or update an AIEC Aircraft Cleaning log directly inside aircraft_cleanings.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveCleaning(User $user, ?int $id, array $data): AircraftCleaning
    {
        RbacTierService::authorizeWrite($user);
        abort_unless($this->canManageSource($user, 'cleaning'), 403, 'Anda tidak memiliki izin mengelola AIEC Cleaning.');

        $station = strtoupper(trim((string) ($data['station'] ?? '')));
        $this->authorizeStation($user, $station);

        $type = trim((string) ($data['type'] ?? 'DCI'));
        if (! in_array($type, ['General', 'DCI', 'DCE', 'Transit', 'LGT'], true)) {
            $type = 'DCI';
        }

        $shift = trim((string) ($data['shift'] ?? 'Night'));
        if (! in_array($shift, ['Morning', 'Afternoon', 'Night'], true)) {
            $shift = 'Night';
        }

        $status = ucfirst(strtolower(trim((string) ($data['status'] ?? 'Open'))));
        if (! in_array($status, ['Open', 'Closed'], true)) {
            $status = 'Open';
        }

        $payload = [
            'aircraft_registration' => strtoupper(trim((string) ($data['aircraft_registration'] ?? ''))),
            'station' => $station,
            'date' => (string) ($data['date'] ?? now()->toDateString()),
            'type' => $type,
            'shift' => $shift,
            'ref_no' => DocNoNormalizer::normalize($data['ref_no'] ?? null),
            'remarks' => trim((string) ($data['remarks'] ?? '')) ?: null,
            'status' => $status,
        ];

        if ($id !== null) {
            $record = AircraftCleaning::query()->where('type', '!=', 'DBI')->findOrFail($id);
            $this->authorizeStation($user, (string) $record->station);
            $record->update($payload);

            return $record->fresh();
        }

        return AircraftCleaning::create($payload);
    }

    /**
     * Create or update a PPO Painting schedule directly inside ppo_schedules.
     *
     * @param  array<string, mixed>  $data
     */
    public function savePpo(User $user, ?int $id, array $data): PpoSchedule
    {
        RbacTierService::authorizeWrite($user);
        abort_unless($this->canManageSource($user, 'ppo'), 403, 'Anda tidak memiliki izin mengelola PPO Painting.');

        $station = strtoupper(trim((string) ($data['station'] ?? '')));
        $this->authorizeStation($user, $station);

        $existing = null;
        if ($id !== null) {
            $existing = PpoSchedule::findOrFail($id);
            $this->authorizeStation($user, (string) $existing->station);
        }

        $planDate = Carbon::parse((string) ($data['plan_date'] ?? now()->toDateString()));
        $reg = strtoupper(trim((string) ($data['ac_reg'] ?? '')));
        $status = strtoupper(trim((string) ($data['status'] ?? PpoSchedule::STATUS_PLANNED)));
        if (! in_array($status, [
            PpoSchedule::STATUS_PLANNED,
            PpoSchedule::STATUS_IN_PROGRESS,
            PpoSchedule::STATUS_COMPLETED,
            PpoSchedule::STATUS_CANCELLED,
        ], true)) {
            $status = PpoSchedule::STATUS_PLANNED;
        }

        $operator = strtoupper(trim((string) ($data['operator'] ?? '')));
        if ($operator === '' && $reg !== '') {
            $aircraft = Aircraft::where('registration', $reg)->first();
            $operator = (string) ($aircraft?->maskapai ?: app(AocResolver::class)->resolve($reg)?->code ?: $existing?->operator ?: 'JT');
        }
        if ($operator === '') {
            $operator = 'JT';
        }

        $payload = [
            'ac_reg' => $reg,
            'operator' => $operator,
            'station' => $station,
            'plan_date' => $planDate->toDateString(),
            'year' => (int) $planDate->year,
            'quarter' => (int) $planDate->quarter,
            'week_number' => (int) $planDate->weekOfYear,
            'status' => $status,
            'work_scope' => trim((string) ($data['work_scope'] ?? '')) ?: null,
            'component_area' => trim((string) ($data['component_area'] ?? '')) ?: null,
            'severity' => strtoupper(trim((string) ($data['severity'] ?? 'MODERATE'))) ?: 'MODERATE',
            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
            'completed_at' => $status === PpoSchedule::STATUS_COMPLETED ? ($existing?->completed_at ?? now()) : null,
        ];

        if ($existing) {
            $existing->update($payload);

            return $existing->fresh();
        }

        return PpoSchedule::create($payload + [
            'created_by' => $user->id,
        ]);
    }

    /**
     * Update a CML or DBI log directly inside cml_logs.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateCml(User $user, int $id, array $data): CmlLog
    {
        RbacTierService::authorizeWrite($user);
        $log = CmlLog::findOrFail($id);
        $sourceKey = strtoupper(trim((string) $log->kind)) === 'DBI' ? 'dbi' : 'cml';
        abort_unless($this->canManageSource($user, $sourceKey), 403, 'Anda tidak memiliki izin mengelola '.$sourceKey.'.');
        $this->authorizeStation($user, (string) $log->station);

        $status = ucfirst(strtolower(trim((string) ($data['status'] ?? 'Open'))));
        if (! in_array($status, ['Open', 'Closed'], true)) {
            $status = 'Open';
        }

        $description = trim((string) ($data['description'] ?? ''));
        $remarks = trim((string) ($data['remarks'] ?? ''));

        $log->update([
            'status' => $status,
            'hold_remarks' => $remarks !== '' ? $remarks : null,
            'description' => $description !== '' ? $description : $log->description,
        ]);

        return $log->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function mapLgtForEdit(User $user, int $id): array
    {
        $record = LgtRecord::findOrFail($id);
        $this->authorizeStation($user, (string) $record->station);

        return [
            'id' => $record->id,
            'source' => 'lgt',
            'station' => strtoupper(trim((string) $record->station)),
            'date' => $record->work_date?->format('Y-m-d') ?? now()->toDateString(),
            'aircraft_registration' => strtoupper(trim((string) $record->aircraft_registration)),
            'sta_time' => (string) ($record->sta_time ?? ''),
            'std_time' => (string) ($record->std_time ?? ''),
            'cbm_action' => (string) ($record->cbm_action ?? ''),
            'cbm_mp' => (string) ($record->cbm_mp ?? ''),
            'cbm_status' => strtoupper(trim((string) ($record->cbm_status ?: 'OPEN'))),
            'aiec_action' => (string) ($record->aiec_action ?? ''),
            'aiec_mp' => (string) ($record->aiec_mp ?? ''),
            'aiec_status' => strtoupper(trim((string) ($record->aiec_status ?: 'OPEN'))),
            'reason' => (string) ($record->reason ?? ''),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapIctForEdit(User $user, int $id): array
    {
        $finding = IctFinding::findOrFail($id);
        $this->authorizeStation($user, (string) $finding->station);

        return [
            'id' => $finding->id,
            'source' => 'ict',
            'station' => strtoupper(trim((string) $finding->station)),
            'date' => ($finding->perform_date ?? $finding->date)?->format('Y-m-d') ?? now()->toDateString(),
            'aircraft_registration' => strtoupper(trim((string) $finding->aircraft_registration)),
            'doc_no' => (string) ($finding->no_finding ?? ''),
            'category' => (string) ($finding->category ?: 'PI'),
            'area' => (string) ($finding->area_dept ?: 'CABIN'),
            'operator' => (string) ($finding->operator ?? ''),
            'description' => (string) ($finding->defect_description ?? ''),
            'remarks' => (string) ($finding->remarks ?? ''),
            'status' => ucfirst(strtolower(trim((string) ($finding->status ?: 'Open')))) === 'Closed' ? 'Closed' : 'Open',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapAcscForEdit(User $user, int $id): array
    {
        $defect = AcscDefect::with('inspection')->findOrFail($id);
        $stations = $this->extractStationsFromSector((string) ($defect->inspection?->sta_sector ?? ''));
        $this->authorizeStation($user, $stations);

        return [
            'id' => $defect->id,
            'source' => 'acsc',
            'station' => $stations[0] ?? '',
            'date' => $defect->inspection?->date?->format('Y-m-d') ?? now()->toDateString(),
            'aircraft_registration' => strtoupper(trim((string) ($defect->inspection?->ac_reg ?? ''))),
            'doc_no' => (string) ($defect->no_doc ?: 'ACSC-'.$defect->id),
            'area' => (string) ($defect->area ?? ''),
            'category' => (string) ($defect->doc_type ?? ''),
            'description' => (string) ($defect->description ?? ''),
            'remarks' => '',
            'status' => ucfirst(strtolower(trim((string) ($defect->status ?: 'Open')))) === 'Closed' ? 'Closed' : 'Open',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapFumigationForEdit(User $user, int $id): array
    {
        $record = FumigationWo::findOrFail($id);
        $this->authorizeStation($user, (string) $record->station);

        return [
            'id' => $record->id,
            'source' => 'fumigation',
            'station' => strtoupper(trim((string) $record->station)),
            'date' => $record->date?->format('Y-m-d') ?? now()->toDateString(),
            'aircraft_registration' => strtoupper(trim((string) $record->aircraft_registration)),
            'doc_no' => (string) ($record->wo_number ?? ''),
            'chemical_used' => (string) ($record->chemical_used ?? ''),
            'dosage' => (string) ($record->dosage ?? ''),
            'performed_by' => (string) ($record->performed_by ?? ''),
            'description' => (string) ($record->description ?? ''),
            'remarks' => (string) ($record->remarks ?? ''),
            'status' => (string) ($record->status ?: 'Open'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapCleaningForEdit(User $user, int $id): array
    {
        $record = AircraftCleaning::query()->where('type', '!=', 'DBI')->findOrFail($id);
        $this->authorizeStation($user, (string) $record->station);

        return [
            'id' => $record->id,
            'source' => 'cleaning',
            'station' => strtoupper(trim((string) $record->station)),
            'date' => substr((string) ($record->date ?? now()->toDateString()), 0, 10),
            'aircraft_registration' => strtoupper(trim((string) $record->aircraft_registration)),
            'doc_no' => (string) ($record->ref_no ?? ''),
            'type' => (string) ($record->type ?: 'DCI'),
            'shift' => (string) ($record->shift ?: 'Night'),
            'remarks' => (string) ($record->remarks ?? ''),
            'status' => ucfirst(strtolower(trim((string) ($record->status ?: 'Open')))) === 'Closed' ? 'Closed' : 'Open',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapPpoForEdit(User $user, int $id): array
    {
        $record = PpoSchedule::findOrFail($id);
        $this->authorizeStation($user, (string) $record->station);

        return [
            'id' => $record->id,
            'source' => 'ppo',
            'station' => strtoupper(trim((string) $record->station)),
            'date' => $record->plan_date?->format('Y-m-d') ?? now()->toDateString(),
            'aircraft_registration' => strtoupper(trim((string) $record->ac_reg)),
            'operator' => (string) ($record->operator ?? ''),
            'area' => (string) ($record->component_area ?? ''),
            'severity' => (string) ($record->severity ?: 'MODERATE'),
            'description' => (string) ($record->work_scope ?? ''),
            'remarks' => (string) ($record->notes ?? ''),
            'status' => strtoupper(trim((string) ($record->status ?: PpoSchedule::STATUS_PLANNED))),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapCmlForEdit(User $user, int $id): array
    {
        $log = CmlLog::findOrFail($id);
        $sourceKey = strtoupper(trim((string) $log->kind)) === 'DBI' ? 'dbi' : 'cml';
        $this->authorizeStation($user, (string) $log->station);

        return [
            'id' => $log->id,
            'source' => $sourceKey,
            'station' => strtoupper(trim((string) $log->station)),
            'date' => $log->date?->format('Y-m-d') ?? now()->toDateString(),
            'aircraft_registration' => strtoupper(trim((string) $log->aircraft_registration)),
            'doc_no' => (string) ($log->no_doc ?? ''),
            'description' => (string) ($log->description ?? ''),
            'remarks' => (string) ($log->hold_remarks ?? ''),
            'status' => ucfirst(strtolower(trim((string) ($log->status ?: 'Open')))) === 'Closed' ? 'Closed' : 'Open',
        ];
    }

    /**
     * Extract canonical 3-letter station codes from sector strings like "CGK" or "CGK - DPS".
     *
     * @return array<int, string>
     */
    private function extractStationsFromSector(string $sector): array
    {
        preg_match_all('/\b[A-Z]{3}\b/', strtoupper($sector), $matches);

        return array_values(array_unique($matches[0] ?? []));
    }
}
