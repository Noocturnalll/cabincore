<?php

namespace App\Services\Dja;

use App\Models\DailyJobAssignment;
use App\Models\DjaSyncReview;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\WoLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Writes an accepted planner row to daily_job_assignments and the matching WO / DMI / NSRDI log.
 *
 * On re-sync only fields the planner owns are refreshed. Anything a user entered in CBM (status, reason code,
 * remarks, actual station, evidence, submission) is never overwritten by a later sync.
 */
class DjaPersister
{
    /** Log columns that mirror the planner sheet and may be refreshed by a later sync. */
    private const PLANNER_OWNED = [
        'wo' => ['work_group', 'aircraft_registration', 'wo_category', 'description', 'pn_picklist', 'man_hour', 'operator', 'type', 'plan_station', 'remarks_ppc_to_lm',
            'ata', 'task_card', 'task_card_description', 'rii', 'etops', 'eru', 'iera', 'site', 'due_date_wo', 'class_wo',
            'materials', 'tools', 'plan_date', 'planner', 'ppc_onduty', 'close_date', 'highlight', 'refresh_date'],
        'dmi' => ['aircraft_registration', 'description', 'pn_required', 'dmi_category', 'plan_station', 'category',
            'work_group', 'defer_type', 'status_wo', 'wo_number', 'ata', 'due_date_dmi', 'picklist_number', 'aoc',
            'type', 'plan_date', 'close_date', 'highlight', 'operator', 'remarks', 'refresh_date'],
        'nsrdi' => ['work_group', 'aircraft_registration', 'description', 'category', 'report_date', 'due_date', 'part_number', 'part_description', 'defer', 'aoc', 'type', 'plan_station', 'remarks', 'close_date', 'plan_date', 'refresh_date'],
    ];

    private const LOG_MODEL = ['wo' => WoLog::class, 'dmi' => DmiLog::class, 'nsrdi' => NsrdiLog::class];

    public static function activeDate(): string
    {
        return now()->hour >= 18 ? now()->format('Y-m-d') : now()->subDay()->format('Y-m-d');
    }

    /** Stable task id for rows without a number, so repeated syncs do not create duplicates. */
    public static function taskIdFor(array $mapped): string
    {
        if (! empty($mapped['task_id'])) {
            return $mapped['task_id'];
        }

        return 'AUTO-'.strtoupper(substr(md5($mapped['tab'].'|'.$mapped['ac_reg'].'|'.$mapped['description']), 0, 12));
    }

    /**
     * Auto-Recovery: If a document (WO / DMI / NSRDI) exists in DJA R01 (`dja_sync_reviews`)
     * because it was unchecked/forgotten the night before, and the morning report says it is Closed,
     * automatically pull/promote it into `DailyJobAssignment` and its planned log.
     */
    public function promoteFromReviewIfClosed(string $kind, string $docNo, string $status): ?DailyJobAssignment
    {
        if (strcasecmp(trim($status), 'Closed') !== 0) {
            return null;
        }

        $cleanDoc = trim($docNo);
        if ($cleanDoc === '') {
            return null;
        }

        $normKind = strtolower(trim($kind));
        $review = DjaSyncReview::where('kind', $normKind)
            ->whereRaw('UPPER(TRIM(task_id)) = ?', [strtoupper($cleanDoc)])
            ->orderByDesc('last_seen_at')
            ->orderByDesc('id')
            ->first();

        if (! $review || empty($review->payload) || ! is_array($review->payload)) {
            return null;
        }

        $payload = $review->payload;
        $payload['kind'] = $payload['kind'] ?? $normKind;
        $payload['task_id'] = $payload['task_id'] ?? $review->task_id;
        $payload['ac_reg'] = $payload['ac_reg'] ?? $review->aircraft_registration;
        $payload['description'] = $payload['description'] ?? $review->description;
        $payload['job_type'] = $payload['job_type'] ?? match ($normKind) {
            'wo' => 'R01/WO',
            'dmi' => 'DMI',
            'nsrdi' => 'AOC/NSRDI',
            default => 'R01/WO',
        };
        $existingLog = is_array($payload['log'] ?? null) ? $payload['log'] : [];
        $resolvedCloseDate = ! empty($existingLog['close_date']) ? $existingLog['close_date'] : self::activeDate();
        $payload['log'] = array_merge($existingLog, [
            'aircraft_registration' => $payload['ac_reg'],
            'description' => $payload['description'],
            'status' => 'Closed',
            'close_date' => $resolvedCloseDate,
            'code_open' => null,
            'reason_open' => null,
            'hold_reason_category' => null,
            'hold_remarks' => null,
            match ($normKind) {
                'wo' => 'wo_number',
                'dmi' => 'dmi_number',
                'nsrdi' => 'nsrdi_number',
                default => 'wo_number',
            } => $review->task_id,
        ]);

        $this->store($payload, $review->spreadsheet_id);

        $review->update([
            'decision' => 'accepted',
            'rule' => 'auto.morning_closed',
            'reason' => 'Otomatis ditarik ke DJA karena dilaporkan Closed pada laporan pagi.',
            'decided_at' => now(),
        ]);

        if (in_array($normKind, ['wo', 'dmi'], true) && ! empty($review->description)) {
            app(ClassificationMemory::class)->remember($normKind, $review->ata, $review->description, ClassificationMemory::CBM);
        }

        return DailyJobAssignment::where('task_id', $review->task_id)->latest('id')->first();
    }

    /**
     * @param  array<string, mixed>  $mapped  output of DjaRowMapper::map()
     * @return array{task_id: string, result: 'created'|'updated'|'unchanged'}
     */
    public function store(array $mapped, ?string $spreadsheetId, ?string $targetDate = null): array
    {
        if (! empty($mapped['is_unplanned'])) {
            return app(UnplannedSheetPuller::class)->storeMappedUnplanned($mapped, $targetDate);
        }

        return DB::transaction(function () use ($mapped, $spreadsheetId, $targetDate) {
            $kind = $mapped['kind'];
            $taskId = self::taskIdFor($mapped);
            $date = $mapped['date']
                ?? $mapped['plan_date']
                ?? ($mapped['log']['plan_date'] ?? null)
                ?? ($mapped['log']['date'] ?? null)
                ?? $targetDate
                ?? self::activeDate();

            // Look up existing DJA by normalized task_id first to keep identity stable
            $normalizedTaskId = strtoupper(trim($taskId));
            $dja = DailyJobAssignment::whereRaw('UPPER(TRIM(task_id)) = ?', [$normalizedTaskId])->latest()->first()
                ?? DailyJobAssignment::where('task_id', $taskId)->where('date', $date)->first();

            $logClass = self::LOG_MODEL[$kind];
            $dateKey = $kind === 'nsrdi' ? 'plan_date' : 'date';
            $wasNew = false;
            if (! $dja) {
                $dja = new DailyJobAssignment(['task_id' => $taskId, 'date' => $date, 'last_dja_date' => $date]);
                $wasNew = true;
            } else {
                $existingClosed = strtolower((string) ($logClass::where('dja_id', $dja->id)->value('status') ?? '')) === 'closed';
                if (! empty($date) && ! $existingClosed) {
                    $dja->date = $date;
                    $dja->last_dja_date = $date;
                }
            }

            $attrs = $mapped['log'] ?? [];
            $description = $mapped['description'] ?: ($dja->description ?: ($attrs['description'] ?? null));

            $incomingStation = $mapped['station'] ?: ($attrs['act_station'] ?? null);
            $existingStation = ($dja->station !== null
                && strtoupper(trim((string) $dja->station)) !== ''
                && strtoupper(trim((string) $dja->station)) !== 'UNKNOWN')
                ? $dja->station
                : null;

            $dja->fill([
                'aircraft_registration' => $mapped['ac_reg'] ?? $dja->aircraft_registration,
                'job_type' => $mapped['job_type'],
                'description' => $description,
                'station' => $incomingStation ?: ($existingStation ?: config('dja.default_station')),
            ]);
            if ($spreadsheetId) {
                $dja->source_spreadsheet_id = $spreadsheetId;
            }
            $dja->save();

            $attrs[$dateKey] = $attrs[$dateKey] ?? $date;
            if (in_array($kind, ['wo', 'dmi', 'nsrdi'], true)) {
                $attrs['plan_date'] = $attrs['plan_date'] ?? $date;
                $attrs['plan_station'] = $attrs['plan_station'] ?? ($mapped['station'] ?: $dja->station);
            }
            if ($kind === 'nsrdi') {
                $attrs['report_date'] = $attrs['report_date'] ?? $date;
            }

            // Normalize incoming status (and status_wo on DMI) so Closed rows are always persisted as Closed
            $normalizedIncomingStatus = DjaRowMapper::normalizeStatus(
                $attrs['status'] ?? null,
                $attrs['close_date'] ?? null
            );
            if ($kind === 'dmi' && $normalizedIncomingStatus !== 'Closed'
                && DjaRowMapper::normalizeStatus($attrs['status_wo'] ?? null) === 'Closed') {
                $normalizedIncomingStatus = 'Closed';
            }
            $attrs['status'] = $normalizedIncomingStatus;
            if ($normalizedIncomingStatus === 'Closed') {
                $attrs['close_date'] = $attrs['close_date'] ?? $date;
                $attrs['code_open'] = null;
                $attrs['reason_open'] = null;
                $attrs['hold_reason_category'] = null;
                $attrs['hold_remarks'] = null;
            }

            $logNumberCol = match ($kind) {
                'wo' => 'wo_number',
                'dmi' => 'dmi_number',
                'nsrdi' => 'nsrdi_number',
            };

            $log = $logClass::where('dja_id', $dja->id)->first();
            if (! $log && trim($taskId) !== '') {
                $log = $logClass::whereRaw("UPPER(TRIM({$logNumberCol})) = ?", [strtoupper(trim($taskId))])->first();
                if ($log) {
                    $log->dja_id = $dja->id;
                }
            }

            if (! $log) {
                $isExcelImport = is_string($spreadsheetId) && str_starts_with($spreadsheetId, 'excel:');
                $createPayload = ['dja_id' => $dja->id] + $attrs;
                if ($kind === 'nsrdi' && empty($createPayload['import_source'])) {
                    $createPayload['import_source'] = 'dja';
                } elseif (in_array($kind, ['wo', 'dmi'], true) && $isExcelImport && empty($createPayload['import_source'])) {
                    $createPayload['import_source'] = 'excel_dja';
                }
                $modelTable = (new $logClass)->getTable();
                if (! Schema::hasColumn($modelTable, 'code_open')) {
                    unset($createPayload['code_open']);
                }
                if (! Schema::hasColumn($modelTable, 'reason_open')) {
                    unset($createPayload['reason_open']);
                }
                $logClass::create($createPayload);

                return ['task_id' => $taskId, 'result' => 'created'];
            }

            $wasUnplanned = $log->wasChanged('dja_id') || $log->isDirty('dja_id');
            $isAlreadyClosed = strtolower((string) $log->status) === 'closed';
            $preservedDate = $isAlreadyClosed ? $log->{$dateKey} : null;
            $preservedCloseDate = $isAlreadyClosed && Schema::hasColumn($log->getTable(), 'close_date') ? $log->close_date : null;

            if (! $log->is_submitted) {
                $log->fill(array_intersect_key($attrs, array_flip(self::PLANNER_OWNED[$kind])));
                if ($isAlreadyClosed && $preservedDate !== null) {
                    $log->{$dateKey} = $preservedDate;
                } elseif (! empty($date) && ! $isAlreadyClosed) {
                    $log->{$dateKey} = $date;
                }
                if (! $isAlreadyClosed && Schema::hasColumn($log->getTable(), 'plan_date') && ! empty($attrs['plan_date'])) {
                    $log->plan_date = $attrs['plan_date'];
                }
                if (! $isAlreadyClosed && Schema::hasColumn($log->getTable(), 'plan_station') && ! empty($attrs['plan_station'])) {
                    $log->plan_station = $attrs['plan_station'];
                }
                if ($isAlreadyClosed && $preservedCloseDate !== null && empty($log->close_date)) {
                    $log->close_date = $preservedCloseDate;
                }
            } else {
                // Preserve user-submitted Daily Report actuals while filling missing planner context
                if (Schema::hasColumn($log->getTable(), 'plan_date') && empty($log->plan_date) && ! empty($date)) {
                    $log->plan_date = $date;
                }
                if (Schema::hasColumn($log->getTable(), 'plan_station') && empty($log->plan_station) && ! empty($dja->station)) {
                    $log->plan_station = $dja->station;
                }
            }

            if ($kind === 'nsrdi' && empty($log->import_source)) {
                $log->import_source = 'dja';
            }

            if (! empty($attrs['refresh_date']) && empty($log->refresh_date)) {
                $log->refresh_date = $attrs['refresh_date'];
            }

            // Synchronize status from planner sheet only when sheet reports Closed or log wasn't submitted yet
            if (! empty($attrs['status'])) {
                if (strcasecmp((string) $attrs['status'], 'Closed') === 0 && strtolower((string) $log->status) !== 'closed') {
                    $log->status = 'Closed';
                    $resolvedCloseDate = ! empty($attrs['close_date'])
                        ? $attrs['close_date']
                        : ($log->close_date ?: $date);

                    if (Schema::hasColumn($log->getTable(), 'close_date') && empty($log->close_date)) {
                        $log->close_date = $resolvedCloseDate;
                    }
                    $log->hold_reason_category = null;
                    $log->hold_remarks = null;
                    if (Schema::hasColumn($log->getTable(), 'code_open')) {
                        $log->code_open = null;
                    }
                    if (Schema::hasColumn($log->getTable(), 'reason_open')) {
                        $log->reason_open = null;
                    }
                    if ($kind !== 'nsrdi' && ! empty($resolvedCloseDate)) {
                        $log->date = $resolvedCloseDate;
                        if ($dja->date !== $resolvedCloseDate) {
                            $dja->date = $resolvedCloseDate;
                            $dja->save();
                        }
                    }
                } elseif (! $log->is_submitted && strtolower((string) $log->status) !== 'closed') {
                    $log->status = $attrs['status'];
                }
            }

            // Synchronize code_open and reason_open if present (only while still Open and unsubmitted)
            $incomingCode = $attrs['code_open'] ?? $attrs['hold_reason_category'] ?? null;
            $incomingReason = $attrs['reason_open'] ?? $attrs['hold_remarks'] ?? null;
            if (! empty($incomingCode) && ! $log->is_submitted && strtolower((string) $log->status) !== 'closed') {
                if (Schema::hasColumn($log->getTable(), 'code_open')) {
                    $log->code_open = $incomingCode;
                }
                $log->hold_reason_category = $incomingCode;
            }
            if (! empty($incomingReason) && ! $log->is_submitted && strtolower((string) $log->status) !== 'closed') {
                if (Schema::hasColumn($log->getTable(), 'reason_open')) {
                    $log->reason_open = $incomingReason;
                }
                $log->hold_remarks = $incomingReason;
            }
            if (! empty($attrs['act_station']) && empty($log->act_station)) {
                $log->act_station = $attrs['act_station'];
            }

            $changed = $log->isDirty();
            $log->save();

            $finalLogIsClosed = strtolower((string) $log->status) === 'closed';
            $incomingIsClosed = strcasecmp((string) ($attrs['status'] ?? ''), 'Closed') === 0;
            $closedDateRef = $log->close_date
                ? Carbon::parse($log->close_date)->toDateString()
                : ($dja->date ? Carbon::parse($dja->date)->toDateString() : null);

            $djaChanged = false;
            if (! empty($date)) {
                $existingLast = $dja->last_dja_date ? Carbon::parse($dja->last_dja_date)->toDateString() : null;
                $nextLast = $existingLast ? max($existingLast, $date) : $date;
                if ($existingLast !== $nextLast) {
                    $dja->last_dja_date = $nextLast;
                    $djaChanged = true;
                }
            }

            if ($finalLogIsClosed && ! $incomingIsClosed && ! empty($date) && $closedDateRef !== null && $date > $closedDateRef) {
                $closedLabel = Carbon::parse($closedDateRef)->format('d M Y');
                $note = "Sudah Closed {$closedLabel} — belum di-remark di DJA";
                if ($dja->reappeared_note !== $note) {
                    $dja->reappeared_note = $note;
                    $djaChanged = true;
                }
            } elseif ($incomingIsClosed || ! $finalLogIsClosed) {
                if ($dja->reappeared_note !== null) {
                    $dja->reappeared_note = null;
                    $djaChanged = true;
                }
            }

            if ($djaChanged) {
                $dja->save();
            }

            return ['task_id' => $taskId, 'result' => ($changed || $wasNew || $wasUnplanned || $djaChanged) ? 'updated' : 'unchanged'];
        });
    }
}
