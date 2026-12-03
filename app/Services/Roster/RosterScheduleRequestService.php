<?php

namespace App\Services\Roster;

use App\Helpers\RoleHelper;
use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\EmployeeTrainingHistory;
use App\Models\RosterEntry;
use App\Models\RosterScheduleRequest;
use App\Models\ShiftCode;
use App\Models\TrainingCourse;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\Training\TrainingConflictService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Approval workflow for Training (TR), Official Travel (SPD), and Assessment (ASM) schedule changes.
 * Creating or modifying a request remains in `pending` state and NEVER modifies `roster_entries` until approved.
 */
class RosterScheduleRequestService
{
    public function __construct(
        private ?TrainingConflictService $conflictService = null
    ) {}

    private function conflicts(): TrainingConflictService
    {
        return $this->conflictService ??= app(TrainingConflictService::class);
    }

    /**
     * Generates a unique request reference number, e.g. TR-202611-0001.
     */
    public function nextRequestNumber(string $moduleType): string
    {
        $prefix = RosterScheduleRequest::MODULE_TARGET_CODES[$moduleType] ?? 'REQ';
        $ym = now()->format('Ym');
        $like = $prefix.'-'.$ym.'-%';

        $latest = RosterScheduleRequest::withTrashed()
            ->where('request_no', 'like', $like)
            ->orderByDesc('request_no')
            ->value('request_no');

        $seq = 1;
        if ($latest && preg_match('/-(\d+)$/', (string) $latest, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        return sprintf('%s-%s-%04d', $prefix, $ym, $seq);
    }

    /**
     * Searches employees across Master Employee & Roster directory for dropdown pickers.
     *
     * @param  string|array<int, string>|null  $station
     * @return array<int, array{employee_id: ?int, nik: string, name: string, division: ?string, station: string, team: ?string, position: ?string}>
     */
    public function employeeDirectory(string|array|null $station = null): array
    {
        $staList = null;
        if (is_array($station)) {
            $clean = array_values(array_unique(array_filter(array_map(static fn ($v): string => strtoupper(trim((string) $v)), $station))));
            $staList = $clean !== [] ? $clean : null;
        } elseif (is_string($station) && trim($station) !== '') {
            $staList = [strtoupper(trim($station))];
        }

        $map = [];

        $separatedNiks = Employee::query()
            ->separated()
            ->pluck('nik')
            ->map(static fn ($v): string => strtoupper(trim((string) $v)))
            ->filter()
            ->flip()
            ->all();

        Employee::query()
            ->with('division:id,name')
            ->active()
            ->when($staList !== null, fn ($q) => $q->whereIn(DB::raw('UPPER(station)'), $staList))
            ->orderBy('name')
            ->get(['id', 'nik', 'name', 'division_id', 'station', 'directorate', 'job_title'])
            ->each(function (Employee $emp) use (&$map): void {
                $nik = strtoupper(trim((string) $emp->nik));
                if ($nik === '') {
                    return;
                }
                $map[$nik] = [
                    'employee_id' => $emp->id,
                    'nik' => $nik,
                    'name' => $emp->name ?: $nik,
                    'division' => $emp->division?->name,
                    'station' => strtoupper(trim((string) ($emp->station ?: 'CGK'))),
                    'team' => $emp->directorate ? strtoupper(trim((string) $emp->directorate)) : null,
                    'position' => $emp->job_title,
                ];
            });

        DB::table('roster_entries')
            ->when($staList !== null, fn ($q) => $q->whereIn(DB::raw('UPPER(station)'), $staList))
            ->select(['employee_id', 'employee_name', 'station', 'team', 'position'])
            ->orderByDesc('work_date')
            ->cursor()
            ->each(function (object $re) use (&$map, $separatedNiks): void {
                $nik = strtoupper(trim((string) $re->employee_id));
                if ($nik === '' || isset($map[$nik]) || isset($separatedNiks[$nik])) {
                    return;
                }
                $map[$nik] = [
                    'employee_id' => null,
                    'nik' => $nik,
                    'name' => $re->employee_name ?: $nik,
                    'division' => null,
                    'station' => strtoupper(trim((string) ($re->station ?: 'CGK'))),
                    'team' => $re->team ? strtoupper(trim((string) $re->team)) : null,
                    'position' => $re->position,
                ];
            });

        $list = array_values($map);
        usort($list, fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

        return $list;
    }

    /**
     * Submits a new Training, SPD, or Assessment request in `pending` state.
     * Roster entries remain completely untouched until explicitly approved.
     *
     * @param  array{
     *   module_type: string,
     *   employee_nik: string,
     *   start_date: string,
     *   end_date: string,
     *   title: string,
     *   station?: ?string,
     *   origin_station?: ?string,
     *   team?: ?string,
     *   category?: ?string,
     *   location?: ?string,
     *   transport_mode?: ?string,
     *   reference_no?: ?string,
     *   notes?: ?string,
     *   training_course_id?: ?int,
     *   training_session_id?: ?int,
     *   conflict_override_reason?: ?string,
     *   skip_conflict_check?: bool
     * }  $data
     */
    public function submit(array $data, User $actor): RosterScheduleRequest
    {
        $moduleType = strtolower(trim($data['module_type']));
        $targetCode = RosterScheduleRequest::MODULE_TARGET_CODES[$moduleType] ?? null;
        if ($targetCode === null) {
            throw new InvalidArgumentException("Unsupported schedule request module type: {$moduleType}");
        }

        $sessionId = ! empty($data['training_session_id']) ? (int) $data['training_session_id'] : null;
        $session = $sessionId ? TrainingSession::find($sessionId) : null;
        $courseId = ! empty($data['training_course_id'])
            ? (int) $data['training_course_id']
            : ($session?->training_course_id);

        $resolved = $this->resolveEmployeePayload(
            strtoupper(trim($data['employee_nik'])),
            $data['station'] ?? null,
            $data['team'] ?? null
        );

        $startDate = Carbon::parse($data['start_date'])->toDateString();
        $endDate = Carbon::parse($data['end_date'])->toDateString();
        if ($endDate < $startDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $overrideReason = isset($data['conflict_override_reason']) && trim((string) $data['conflict_override_reason']) !== ''
            ? trim((string) $data['conflict_override_reason'])
            : null;

        $originStationRaw = trim((string) ($data['origin_station'] ?? ''));
        $originStation = $originStationRaw !== ''
            ? strtoupper($originStationRaw)
            : ($moduleType === RosterScheduleRequest::MODULE_SPD ? $resolved['station'] : null);
        $transportMode = isset($data['transport_mode']) && trim((string) $data['transport_mode']) !== ''
            ? trim((string) $data['transport_mode'])
            : null;

        $startTime = isset($data['start_time']) && trim((string) $data['start_time']) !== ''
            ? trim((string) $data['start_time'])
            : ($session?->start_time ?: '08:00');
        $endTime = isset($data['end_time']) && trim((string) $data['end_time']) !== ''
            ? trim((string) $data['end_time'])
            : ($session?->end_time ?: '16:00');

        $certExpiry = null;
        if (! empty($data['certificate_expiry_date'])) {
            $certExpiry = Carbon::parse($data['certificate_expiry_date'])->toDateString();
        } elseif ($moduleType === RosterScheduleRequest::MODULE_TRAINING) {
            $courseObj = $courseId ? TrainingCourse::find($courseId) : null;
            $computedExp = $this->computeCompletionExpiry($courseObj, Carbon::parse($endDate), null, trim((string) ($data['title'] ?? '')));
            $certExpiry = $computedExp?->toDateString();
        }

        if (empty($data['skip_conflict_check'])) {
            $this->assertNoBlockingConflicts(
                [$resolved['nik']],
                $moduleType,
                $startDate,
                $endDate,
                $courseId,
                $sessionId,
                null,
                $actor,
                $overrideReason
            );
        }

        return RosterScheduleRequest::create([
            'request_no' => $this->nextRequestNumber($moduleType),
            'module_type' => $moduleType,
            'target_code' => $targetCode,
            'training_course_id' => $courseId,
            'training_session_id' => $sessionId,
            'employee_id' => $resolved['employee_id'],
            'employee_nik' => $resolved['nik'],
            'employee_name' => $resolved['name'],
            'station' => $resolved['station'],
            'origin_station' => $originStation,
            'team' => $resolved['team'],
            'start_date' => $startDate,
            'end_date' => $endDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'certificate_expiry_date' => $certExpiry,
            'title' => trim($data['title']),
            'category' => isset($data['category']) && trim((string) $data['category']) !== '' ? trim((string) $data['category']) : null,
            'location' => isset($data['location']) && trim((string) $data['location']) !== '' ? trim((string) $data['location']) : null,
            'transport_mode' => $transportMode,
            'reference_no' => isset($data['reference_no']) && trim((string) $data['reference_no']) !== '' ? trim((string) $data['reference_no']) : null,
            'notes' => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
            'conflict_override_reason' => $overrideReason,
            'status' => RosterScheduleRequest::STATUS_PENDING,
            'requested_by' => $actor->id,
            'requested_at' => now(),
        ]);
    }

    /**
     * Submits a request for multiple employees at once (e.g. a training batch or team travel).
     *
     * @param  array<int, string>  $employeeNiks
     * @param  array<string, mixed>  $baseData
     * @return array<int, RosterScheduleRequest>
     */
    public function submitBatch(array $employeeNiks, array $baseData, User $actor): array
    {
        $niks = array_values(array_unique(array_filter(array_map(fn ($v): string => strtoupper(trim((string) $v)), $employeeNiks))));
        if ($niks === []) {
            return [];
        }

        $moduleType = strtolower(trim((string) ($baseData['module_type'] ?? 'training')));
        $sessionId = ! empty($baseData['training_session_id']) ? (int) $baseData['training_session_id'] : null;
        $session = $sessionId ? TrainingSession::find($sessionId) : null;
        $courseId = ! empty($baseData['training_course_id'])
            ? (int) $baseData['training_course_id']
            : ($session?->training_course_id);

        $startDate = Carbon::parse($baseData['start_date'])->toDateString();
        $endDate = Carbon::parse($baseData['end_date'])->toDateString();
        if ($endDate < $startDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $overrideReason = isset($baseData['conflict_override_reason']) && trim((string) $baseData['conflict_override_reason']) !== ''
            ? trim((string) $baseData['conflict_override_reason'])
            : null;

        if (empty($baseData['skip_conflict_check'])) {
            $this->assertNoBlockingConflicts(
                $niks,
                $moduleType,
                $startDate,
                $endDate,
                $courseId,
                $sessionId,
                null,
                $actor,
                $overrideReason
            );
        }

        return DB::transaction(function () use ($niks, $baseData, $actor): array {
            $created = [];
            foreach ($niks as $nik) {
                $created[] = $this->submit(array_merge($baseData, [
                    'employee_nik' => $nik,
                    'skip_conflict_check' => true,
                ]), $actor);
            }

            return $created;
        });
    }

    /**
     * Updates an existing request. Any modification resets status to `pending` (and restores prior
     * roster entries if it had previously been approved), ensuring unapproved changes never alter roster.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(RosterScheduleRequest $request, array $data, User $actor): RosterScheduleRequest
    {
        return DB::transaction(function () use ($request, $data, $actor): RosterScheduleRequest {
            if ($request->status === RosterScheduleRequest::STATUS_APPROVED) {
                $this->restoreRosterFromSnapshot($request);
                $this->syncTrainingScheduleStatus($request, clear: true);
            }

            $nik = strtoupper(trim((string) ($data['employee_nik'] ?? $request->employee_nik)));
            $resolved = $this->resolveEmployeePayload(
                $nik,
                $data['station'] ?? $request->station,
                $data['team'] ?? $request->team
            );

            $startDate = Carbon::parse($data['start_date'] ?? $request->start_date)->toDateString();
            $endDate = Carbon::parse($data['end_date'] ?? $request->end_date)->toDateString();
            if ($endDate < $startDate) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }

            $sessionId = array_key_exists('training_session_id', $data)
                ? (! empty($data['training_session_id']) ? (int) $data['training_session_id'] : null)
                : $request->training_session_id;
            $session = $sessionId ? TrainingSession::find($sessionId) : null;
            $courseId = array_key_exists('training_course_id', $data)
                ? (! empty($data['training_course_id']) ? (int) $data['training_course_id'] : null)
                : ($session?->training_course_id ?? $request->training_course_id);

            $overrideReason = isset($data['conflict_override_reason']) && trim((string) $data['conflict_override_reason']) !== ''
                ? trim((string) $data['conflict_override_reason'])
                : null;

            $this->assertNoBlockingConflicts(
                [$resolved['nik']],
                $request->module_type,
                $startDate,
                $endDate,
                $courseId,
                $sessionId,
                $request->id,
                $actor,
                $overrideReason
            );

            $originStation = array_key_exists('origin_station', $data)
                ? (trim((string) $data['origin_station']) !== '' ? strtoupper(trim((string) $data['origin_station'])) : ($request->module_type === RosterScheduleRequest::MODULE_SPD ? $resolved['station'] : null))
                : $request->origin_station;
            $transportMode = array_key_exists('transport_mode', $data)
                ? (trim((string) $data['transport_mode']) !== '' ? trim((string) $data['transport_mode']) : null)
                : $request->transport_mode;

            $startTime = array_key_exists('start_time', $data) && trim((string) $data['start_time']) !== ''
                ? trim((string) $data['start_time'])
                : ($request->start_time ?: '08:00');
            $endTime = array_key_exists('end_time', $data) && trim((string) $data['end_time']) !== ''
                ? trim((string) $data['end_time'])
                : ($request->end_time ?: '16:00');
            $certExpiry = array_key_exists('certificate_expiry_date', $data)
                ? (! empty($data['certificate_expiry_date']) ? Carbon::parse($data['certificate_expiry_date'])->toDateString() : null)
                : $request->certificate_expiry_date?->toDateString();

            $request->update([
                'training_course_id' => $courseId,
                'training_session_id' => $sessionId,
                'employee_id' => $resolved['employee_id'],
                'employee_nik' => $resolved['nik'],
                'employee_name' => $resolved['name'],
                'station' => $resolved['station'],
                'origin_station' => $originStation,
                'team' => $resolved['team'],
                'start_date' => $startDate,
                'end_date' => $endDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'certificate_expiry_date' => $certExpiry,
                'title' => trim((string) ($data['title'] ?? $request->title)),
                'category' => isset($data['category']) && trim((string) $data['category']) !== '' ? trim((string) $data['category']) : null,
                'location' => isset($data['location']) && trim((string) $data['location']) !== '' ? trim((string) $data['location']) : null,
                'transport_mode' => $transportMode,
                'reference_no' => isset($data['reference_no']) && trim((string) $data['reference_no']) !== '' ? trim((string) $data['reference_no']) : null,
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
                'conflict_override_reason' => $overrideReason,
                'status' => RosterScheduleRequest::STATUS_PENDING,
                'requested_by' => $actor->id,
                'requested_at' => now(),
                'approved_by' => null,
                'approved_at' => null,
                'rejected_by' => null,
                'rejected_at' => null,
                'decision_notes' => null,
                'original_roster_snapshot' => null,
                'roster_synced_at' => null,
            ]);

            return $request->fresh();
        });
    }

    /**
     * Approves a request and converts the employee's roster cells in [start_date .. end_date]
     * from their scheduled shift (e.g. P40 / PAGI) into TR, SPD, or ASM (`shift = null`).
     */
    public function approve(
        RosterScheduleRequest $request,
        User $approver,
        ?string $decisionNotes = null,
        ?string $overrideReason = null
    ): RosterScheduleRequest {
        return DB::transaction(function () use ($request, $approver, $decisionNotes, $overrideReason): RosterScheduleRequest {
            $request->refresh();
            if ($request->status === RosterScheduleRequest::STATUS_APPROVED) {
                return $request;
            }

            if (! $approver->hasRole(RoleHelper::SUPER_ADMIN)) {
                $isSelfRequester = $request->requested_by !== null && (int) $request->requested_by === (int) $approver->id;
                $approverNik = strtoupper(trim((string) ($approver->nik ?? '')));
                $targetNik = strtoupper(trim((string) $request->employee_nik));
                $isSelfEmployee = $approverNik !== '' && $approverNik === $targetNik;

                if ($isSelfRequester || $isSelfEmployee) {
                    throw ValidationException::withMessages([
                        'decision' => 'Tidak diperbolehkan menyetujui pengajuan milik sendiri (Self-Approval diblokir).',
                    ]);
                }
            }

            $effectiveOverride = trim((string) ($overrideReason ?: $request->conflict_override_reason));

            $this->assertNoBlockingConflicts(
                [strtoupper(trim((string) $request->employee_nik))],
                $request->module_type,
                $request->start_date->toDateString(),
                $request->end_date->toDateString(),
                $request->training_course_id,
                $request->training_session_id,
                $request->id,
                $approver,
                $effectiveOverride !== '' ? $effectiveOverride : null
            );

            $targetCode = strtoupper(trim((string) $request->target_code));
            $this->ensureShiftCodeExists($targetCode, $request->module_type);

            $empProfile = $this->resolveEmployeePayload($request->employee_nik, $request->station, $request->team);
            $snapshot = [];
            $noteTag = '['.$request->request_no.'] '.$request->title;

            foreach (CarbonPeriod::create($request->start_date, $request->end_date) as $dt) {
                $ds = $dt->toDateString();

                $entry = RosterEntry::query()
                    ->whereDate('work_date', $ds)
                    ->where('employee_id', $request->employee_nik)
                    ->orderByRaw('CASE WHEN UPPER(station) = ? THEN 0 ELSE 1 END', [strtoupper((string) $request->station)])
                    ->first();

                if ($entry) {
                    $snapshot[$ds] = [
                        'existed' => true,
                        'station' => $entry->station,
                        'shift_code' => $entry->shift_code,
                        'shift' => $entry->shift,
                        'notes' => $entry->notes,
                    ];
                    $entry->update([
                        'shift_code' => $targetCode,
                        'shift' => null,
                        'notes' => mb_substr($noteTag, 0, 250),
                    ]);
                } else {
                    $snapshot[$ds] = [
                        'existed' => false,
                        'station' => $empProfile['station'],
                        'shift_code' => null,
                        'shift' => null,
                        'notes' => null,
                    ];
                    RosterEntry::create([
                        'work_date' => $ds,
                        'station' => $empProfile['station'],
                        'employee_id' => $request->employee_nik,
                        'employee_name' => $empProfile['name'],
                        'position' => $empProfile['position'],
                        'team' => $empProfile['team'] ?? 'CBM',
                        'shift_code' => $targetCode,
                        'shift' => null,
                        'notes' => mb_substr($noteTag, 0, 250),
                    ]);
                }
            }

            $request->update([
                'status' => RosterScheduleRequest::STATUS_APPROVED,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'rejected_by' => null,
                'rejected_at' => null,
                'decision_notes' => $decisionNotes ? trim($decisionNotes) : null,
                'conflict_override_reason' => $effectiveOverride !== '' ? $effectiveOverride : $request->conflict_override_reason,
                'original_roster_snapshot' => $snapshot,
                'roster_synced_at' => now(),
            ]);

            $this->syncTrainingScheduleStatus($request->fresh(), clear: false);

            return $request->fresh();
        });
    }

    /**
     * Rejects a pending (or reverses & rejects an approved) schedule request.
     */
    public function reject(RosterScheduleRequest $request, User $approver, ?string $decisionNotes = null): RosterScheduleRequest
    {
        return DB::transaction(function () use ($request, $approver, $decisionNotes): RosterScheduleRequest {
            $request->refresh();
            if ($request->status === RosterScheduleRequest::STATUS_APPROVED) {
                $this->restoreRosterFromSnapshot($request);
                $this->syncTrainingScheduleStatus($request, clear: true);
            }

            $request->update([
                'status' => RosterScheduleRequest::STATUS_REJECTED,
                'rejected_by' => $approver->id,
                'rejected_at' => now(),
                'decision_notes' => $decisionNotes ? trim($decisionNotes) : null,
                'original_roster_snapshot' => null,
                'roster_synced_at' => null,
            ]);

            return $request->fresh();
        });
    }

    /**
     * Cancels a request and restores pre-approval roster schedules if already synced.
     */
    public function cancel(RosterScheduleRequest $request, User $actor, ?string $reason = null): RosterScheduleRequest
    {
        return DB::transaction(function () use ($request, $reason): RosterScheduleRequest {
            $request->refresh();
            if ($request->status === RosterScheduleRequest::STATUS_APPROVED) {
                $this->restoreRosterFromSnapshot($request);
                $this->syncTrainingScheduleStatus($request, clear: true);
            }

            $request->update([
                'status' => RosterScheduleRequest::STATUS_CANCELLED,
                'decision_notes' => $reason ? trim($reason) : $request->decision_notes,
                'original_roster_snapshot' => null,
                'roster_synced_at' => null,
            ]);

            return $request->fresh();
        });
    }

    /**
     * Marks a scheduled TrainingSession as completed and automatically updates employee certificate
     * dates (`phase`, `completion_count`, `last_recurrent_date`, `expiry_date`, `target_next_date`, `status = valid`).
     *
     * @param  array<int, string>|null  $attendedNiks
     * @return array{completed_count: int, expiry_date: ?string}
     */
    public function completeTrainingSession(
        TrainingSession $session,
        ?array $attendedNiks = null,
        ?string $completionDate = null,
        ?User $actor = null,
        ?string $notes = null
    ): array {
        return DB::transaction(function () use ($session, $attendedNiks, $completionDate, $actor, $notes): array {
            $session->loadMissing('course');
            $course = $session->course;
            $doneDate = Carbon::parse($completionDate ?: $session->end_date)->startOfDay();

            $allReqs = RosterScheduleRequest::query()
                ->where('training_session_id', $session->id)
                ->whereIn('status', [RosterScheduleRequest::STATUS_PENDING, RosterScheduleRequest::STATUS_APPROVED])
                ->get()
                ->keyBy(static fn (RosterScheduleRequest $r): string => strtoupper(trim((string) $r->employee_nik)));

            $targetNiks = $attendedNiks !== null
                ? array_values(array_unique(array_filter(array_map(fn ($v): string => strtoupper(trim((string) $v)), $attendedNiks))))
                : $allReqs->keys()->all();

            $count = 0;
            $lastExpiry = null;

            foreach ($targetNiks as $nik) {
                $matchedReq = $allReqs->get($nik);
                if ($matchedReq && $matchedReq->status === RosterScheduleRequest::STATUS_PENDING) {
                    $this->approve($matchedReq, $actor ?? auth()->user() ?? User::first());
                }

                $lastExpiry = $this->applyCompletionToEmployee(
                    $nik,
                    $course,
                    $session->title,
                    $doneDate,
                    $matchedReq?->id,
                    $session->id,
                    $notes
                );

                if ($matchedReq && ! $matchedReq->isCompleted()) {
                    $matchedReq->update([
                        'completed_at' => now(),
                        'completed_by' => $actor?->id ?? auth()->id(),
                        'completion_notes' => $notes ? trim($notes) : $matchedReq->completion_notes,
                    ]);
                }

                $count++;
            }

            $session->update(['status' => TrainingSession::STATUS_COMPLETED]);

            return [
                'completed_count' => $count,
                'expiry_date' => $lastExpiry?->toDateString(),
            ];
        });
    }

    /**
     * Marks a single approved TR schedule request as completed on the training matrix
     * and transitions Initial -> Recurrent with audit history.
     */
    public function markTrainingRequestCompleted(
        RosterScheduleRequest $request,
        ?string $completionDate = null,
        ?User $actor = null,
        ?string $notes = null
    ): bool {
        if ($request->module_type !== RosterScheduleRequest::MODULE_TRAINING || $request->status !== RosterScheduleRequest::STATUS_APPROVED) {
            return false;
        }

        if ($request->isCompleted()) {
            return true;
        }

        return DB::transaction(function () use ($request, $completionDate, $actor, $notes): bool {
            $course = $request->training_course_id
                ? TrainingCourse::find($request->training_course_id)
                : TrainingCourse::whereRaw('UPPER(name) = ?', [strtoupper(trim((string) $request->title))])->first();
            $doneDate = Carbon::parse($completionDate ?: $request->end_date)->startOfDay();
            $effectiveNotes = $notes !== null && trim($notes) !== '' ? trim($notes) : $request->notes;

            $this->applyCompletionToEmployee(
                strtoupper(trim((string) $request->employee_nik)),
                $course,
                $request->title,
                $doneDate,
                $request->id,
                $request->training_session_id,
                $effectiveNotes
            );

            $request->update([
                'completed_at' => now(),
                'completed_by' => $actor?->id,
                'completion_notes' => $effectiveNotes ?: $request->completion_notes,
            ]);

            return true;
        });
    }

    /**
     * Links a completed Assessment registry score record back to an approved ASM schedule request.
     */
    public function markAssessmentRequestCompleted(
        RosterScheduleRequest $request,
        int $registryRecordId,
        ?User $actor = null,
        ?string $notes = null
    ): RosterScheduleRequest {
        if ($request->module_type !== RosterScheduleRequest::MODULE_ASSESSMENT) {
            return $request;
        }

        $request->update([
            'completed_at' => now(),
            'completed_by' => $actor?->id,
            'registry_record_id' => $registryRecordId,
            'completion_notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : $request->completion_notes,
        ]);

        return $request->fresh();
    }

    /**
     * Cross-module summary across Training (TR), Official Travel (SPD), and Assessment (ASM)
     * so every module dashboard displays both its own KPIs and sibling module summaries.
     *
     * @return array{
     *   training: array{pending: int, approved: int, rejected: int, active_today: int},
     *   spd: array{pending: int, approved: int, rejected: int, active_today: int},
     *   assessment: array{pending: int, approved: int, rejected: int, active_today: int},
     *   total_pending: int,
     *   total_active_today: int
     * }
     */
    /**
     * @param  string|array<int, string>|null  $station
     */
    public function crossModuleSummary(?string $activeDate = null, string|array|null $station = null): array
    {
        $date = $activeDate ?: now()->toDateString();
        $stations = null;
        if (is_array($station)) {
            $stations = array_values(array_unique(array_filter(array_map(
                static fn ($v): string => strtoupper(trim((string) $v)),
                $station
            ))));
        } elseif (is_string($station) && trim($station) !== '') {
            $stations = [strtoupper(trim($station))];
        }

        $applySta = static function ($q) use ($stations): void {
            if ($stations === null) {
                return;
            }
            if ($stations === []) {
                $q->whereRaw('1 = 0');

                return;
            }
            $placeholders = implode(', ', array_fill(0, count($stations), '?'));
            $q->whereRaw("UPPER(station) IN ({$placeholders})", $stations);
        };

        $counts = DB::table('roster_schedule_requests')
            ->whereNull('deleted_at')
            ->tap($applySta)
            ->selectRaw('module_type, status, COUNT(*) as cnt')
            ->groupBy('module_type', 'status')
            ->get();

        $activeToday = DB::table('roster_schedule_requests')
            ->whereNull('deleted_at')
            ->where('status', RosterScheduleRequest::STATUS_APPROVED)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->tap($applySta)
            ->selectRaw('module_type, COUNT(DISTINCT employee_nik) as cnt')
            ->groupBy('module_type')
            ->pluck('cnt', 'module_type');

        $out = [];
        foreach ([RosterScheduleRequest::MODULE_TRAINING, RosterScheduleRequest::MODULE_SPD, RosterScheduleRequest::MODULE_ASSESSMENT] as $mod) {
            $out[$mod] = [
                'pending' => 0,
                'approved' => 0,
                'rejected' => 0,
                'active_today' => (int) ($activeToday[$mod] ?? 0),
            ];
        }

        foreach ($counts as $row) {
            $mod = $row->module_type;
            $st = $row->status;
            if (isset($out[$mod][$st])) {
                $out[$mod][$st] = (int) $row->cnt;
            }
        }

        $out['total_pending'] = $out['training']['pending'] + $out['spd']['pending'] + $out['assessment']['pending'];
        $out['total_active_today'] = $out['training']['active_today'] + $out['spd']['active_today'] + $out['assessment']['active_today'];

        return $out;
    }

    /**
     * Restores exact shift_code / shift / notes recorded prior to approval.
     */
    private function restoreRosterFromSnapshot(RosterScheduleRequest $request): void
    {
        $snapshot = $request->original_roster_snapshot;
        if (! is_array($snapshot)) {
            return;
        }

        foreach ($snapshot as $ds => $meta) {
            $sta = $meta['station'] ?? $request->station;
            $entry = RosterEntry::query()
                ->whereDate('work_date', $ds)
                ->where('employee_id', $request->employee_nik)
                ->when($sta, fn ($q) => $q->where('station', $sta))
                ->first();

            if (! $entry) {
                continue;
            }

            if (($meta['existed'] ?? false) === true) {
                $entry->update([
                    'shift_code' => $meta['shift_code'] ?? 'OFF',
                    'shift' => $meta['shift'] ?? null,
                    'notes' => $meta['notes'] ?? null,
                ]);
            } elseif (strtoupper((string) $entry->shift_code) === strtoupper((string) $request->target_code)) {
                $entry->delete();
            }
        }
    }

    private function ensureShiftCodeExists(string $code, string $moduleType): void
    {
        $label = match ($moduleType) {
            RosterScheduleRequest::MODULE_TRAINING => 'TRAINING',
            RosterScheduleRequest::MODULE_SPD => 'SPD',
            RosterScheduleRequest::MODULE_ASSESSMENT => 'ASSESSMENT',
            default => strtoupper($moduleType),
        };

        ShiftCode::firstOrCreate(
            ['code' => $code],
            ['shift' => null, 'time_range' => null, 'label' => $label]
        );
    }

    /**
     * @return array{employee_id: ?int, nik: string, name: string, station: string, team: ?string, position: ?string}
     */
    private function resolveEmployeePayload(string $nik, ?string $stationOverride = null, ?string $teamOverride = null): array
    {
        $cleanNik = strtoupper(trim($nik));
        $emp = Employee::query()->whereRaw('UPPER(nik) = ?', [$cleanNik])->first();
        $rosterLatest = RosterEntry::query()
            ->whereRaw('UPPER(employee_id) = ?', [$cleanNik])
            ->orderByDesc('work_date')
            ->first();

        $station = strtoupper(trim((string) ($stationOverride ?: $rosterLatest?->station ?: $emp?->station ?: 'CGK')));
        $team = $teamOverride ?: $rosterLatest?->team ?: ($emp?->division?->name ? strtoupper($emp->division->name) : null);

        return [
            'employee_id' => $emp?->id,
            'nik' => $nik,
            'name' => $emp?->name ?: ($rosterLatest?->employee_name ?: $nik),
            'station' => $station ?: 'CGK',
            'team' => $team ? strtoupper(trim((string) $team)) : null,
            'position' => $emp?->job_title ?: $rosterLatest?->position,
        ];
    }

    /**
     * Enforces Layer 1 personal schedule & capacity collisions across all modules,
     * and Layer 3 All-Station operational quorum for Training (TR) with written approver override support.
     *
     * @param  array<int, string>  $niks
     */
    private function assertNoBlockingConflicts(
        array $niks,
        string $moduleType,
        string $startDate,
        string $endDate,
        ?int $courseId,
        ?int $sessionId,
        ?int $ignoreRequestId,
        User $actor,
        ?string $overrideReason = null
    ): void {
        $assessment = $this->conflicts()->assessCandidates(
            $niks,
            $startDate,
            $endDate,
            $courseId,
            $sessionId,
            $ignoreRequestId
        );

        if ($assessment['has_hard_block']) {
            throw ValidationException::withMessages([
                'training_conflict' => $assessment['summary_message'] ?? 'Personal schedule conflict detected on the selected dates.',
            ]);
        }

        if ($moduleType === RosterScheduleRequest::MODULE_TRAINING && $assessment['has_station_block']) {
            $canOverride = $actor->can('workforce.approve') && trim((string) $overrideReason) !== '';
            if (! $canOverride) {
                throw ValidationException::withMessages([
                    'training_conflict' => ($assessment['summary_message'] ?? 'Minimum active personnel quorum per station exceeded.')
                        .' Shift dates/wave or enter an official Approver override reason.',
                ]);
            }
        }
    }

    /**
     * Reflects approved/cancelled TR status on `employee_trainings.schedule_status` so the matrix stays live.
     */
    private function syncTrainingScheduleStatus(RosterScheduleRequest $request, bool $clear): void
    {
        if ($request->module_type !== RosterScheduleRequest::MODULE_TRAINING) {
            return;
        }

        $nik = strtoupper(trim((string) $request->employee_nik));
        if ($nik === '') {
            return;
        }

        $courseId = $request->training_course_id;
        $query = EmployeeTraining::query()->whereRaw('UPPER(employee_nik) = ?', [$nik]);

        if ($courseId) {
            $courseName = TrainingCourse::where('id', $courseId)->value('name');
            $query->where(function ($q) use ($courseId, $courseName): void {
                $q->where('training_course_id', $courseId);
                if ($courseName) {
                    $q->orWhere('course_name', $courseName);
                }
            });
        } else {
            $query->whereRaw('UPPER(course_name) = ?', [strtoupper(trim((string) $request->title))]);
        }

        $rows = $query->get();
        if ($rows->isEmpty()) {
            return;
        }

        $session = $request->training_session_id ? TrainingSession::find($request->training_session_id) : null;
        $tag = $session?->session_code
            ? 'SCHEDULED ('.$session->session_code.' · '.$request->start_date->format('d M').')'
            : 'SCHEDULED ('.$request->start_date->format('d M').')';

        foreach ($rows as $row) {
            if ($clear) {
                if (is_string($row->schedule_status) && (str_starts_with($row->schedule_status, 'SCHEDULED') || str_starts_with($row->schedule_status, 'TERJADWAL'))) {
                    $row->schedule_status = null;
                    if ($row->status === 'scheduled' && $row->expiry_date === null) {
                        $row->status = 'unscheduled';
                    }
                    $row->save();
                }

                continue;
            }

            $row->schedule_status = mb_substr($tag, 0, 120);
            if ($row->status === 'unscheduled' && $row->expiry_date === null) {
                $row->status = 'scheduled';
            }
            $row->save();
        }
    }

    private function computeCompletionExpiry(?TrainingCourse $course, Carbon $doneDate, ?string $company = null, ?string $fallbackTitle = null): ?Carbon
    {
        if ($course) {
            return $course->computeExpiryDate($doneDate, $company);
        }

        $fallbackMonths = TrainingCourse::defaultValidityForName($fallbackTitle, $company);
        if ($fallbackMonths !== null && $fallbackMonths > 0) {
            return $doneDate->copy()->addMonthsNoOverflow($fallbackMonths);
        }

        return null;
    }

    private function computeTargetNextDate(?TrainingCourse $course, ?Carbon $expiryDate): ?Carbon
    {
        if (! $expiryDate) {
            return null;
        }

        $leadMonths = max(1, (int) ($course?->renewal_lead_months ?: 3));

        return $expiryDate->copy()->subMonthsNoOverflow($leadMonths);
    }

    private function applyCompletionToEmployee(
        string $nik,
        ?TrainingCourse $course,
        string $fallbackTitle,
        Carbon $doneDate,
        ?int $requestId = null,
        ?int $sessionId = null,
        ?string $notes = null
    ): ?Carbon {
        $emp = Employee::whereRaw('UPPER(nik) = ?', [$nik])->first();
        $courseName = $course?->name ?: trim($fallbackTitle);

        $record = EmployeeTraining::query()
            ->whereRaw('UPPER(employee_nik) = ?', [$nik])
            ->where(function ($q) use ($course, $courseName): void {
                if ($course) {
                    $q->where('training_course_id', $course->id)
                        ->orWhere('course_name', $course->name);
                } else {
                    $q->where('course_name', $courseName);
                }
            })
            ->first();

        $company = TrainingCourse::normalizeCompanyCode($record?->company) ?? $emp?->resolvedCompany() ?? 'BAT';
        $computedExpiry = $this->computeCompletionExpiry($course, $doneDate, $company, $courseName);
        $targetNext = $this->computeTargetNextDate($course, $computedExpiry);

        $hasPriorCompletion = $record !== null && ($record->course_date !== null || $record->last_recurrent_date !== null);
        if ($hasPriorCompletion) {
            $phase = EmployeeTraining::PHASE_RECURRENT;
            $completionCount = max(1, (int) $record->completion_count) + 1;
            $courseDateVal = $record->course_date?->toDateString() ?? $doneDate->toDateString();
            $lastRecurrentVal = $doneDate->toDateString();
        } else {
            $phase = EmployeeTraining::PHASE_INITIAL;
            $completionCount = 1;
            $courseDateVal = $doneDate->toDateString();
            $lastRecurrentVal = $doneDate->toDateString();
        }

        $payload = [
            'employee_id' => $emp?->id ?? $record?->employee_id,
            'employee_nik' => $nik,
            'employee_name' => $emp?->name ?: ($record?->employee_name ?: $nik),
            'station' => $emp?->station ? strtoupper(trim((string) $emp->station)) : ($record?->station ?: 'CGK'),
            'job_title' => $emp?->job_title ?? $record?->job_title,
            'company' => $company,
            'category' => $course?->category ?: ($record?->category ?: 'Mandatory Training'),
            'training_course_id' => $course?->id ?? $record?->training_course_id,
            'course_name' => $courseName,
            'phase' => $phase,
            'completion_count' => $completionCount,
            'course_date' => $courseDateVal,
            'last_recurrent_date' => $lastRecurrentVal,
            'expiry_date' => $computedExpiry?->toDateString(),
            'target_next_date' => $targetNext?->toDateString(),
            'status' => 'valid',
            'schedule_status' => null,
        ];

        if ($record) {
            $record->update($payload);
            $saved = $record->fresh();
        } else {
            $saved = EmployeeTraining::create($payload);
        }

        EmployeeTrainingHistory::create([
            'employee_training_id' => $saved->id,
            'employee_id' => $saved->employee_id,
            'employee_nik' => $nik,
            'training_course_id' => $saved->training_course_id,
            'roster_schedule_request_id' => $requestId,
            'training_session_id' => $sessionId,
            'company' => $company,
            'course_name' => $courseName,
            'phase' => $phase,
            'sequence_no' => $completionCount,
            'completed_at' => $doneDate->toDateString(),
            'expiry_date' => $computedExpiry?->toDateString(),
            'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
        ]);

        return $computedExpiry;
    }
}
