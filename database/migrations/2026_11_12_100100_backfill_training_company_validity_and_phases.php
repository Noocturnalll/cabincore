<?php

use App\Models\TrainingCourse;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Link orphan employee_trainings.employee_id rows by NIK
        $empIdByNik = DB::table('employees')
            ->whereNull('deleted_at')
            ->get(['id', 'nik'])
            ->mapWithKeys(static fn (object $e): array => [strtoupper(trim((string) $e->nik)) => (int) $e->id])
            ->all();

        if ($empIdByNik !== []) {
            DB::table('employee_trainings')
                ->whereNull('employee_id')
                ->select(['id', 'employee_nik'])
                ->orderBy('id')
                ->chunkById(500, function ($rows) use ($empIdByNik): void {
                    foreach ($rows as $row) {
                        $nik = strtoupper(trim((string) $row->employee_nik));
                        if ($nik !== '' && isset($empIdByNik[$nik])) {
                            DB::table('employee_trainings')
                                ->where('id', $row->id)
                                ->update(['employee_id' => $empIdByNik[$nik]]);
                        }
                    }
                });
        }

        // 2. Configure AAS 36-month validity on Human Factors & Safety Management System courses
        DB::table('training_courses')
            ->select(['id', 'name', 'validity_months', 'aas_validity_months'])
            ->orderBy('id')
            ->get()
            ->each(function (object $course): void {
                $upper = strtoupper((string) $course->name);
                $isHfOrSms = str_contains($upper, 'HUMAN FACTOR')
                    || (str_contains($upper, 'SAFETY MANAGEMENT') && ! str_contains($upper, 'FIRE'));

                if ($isHfOrSms) {
                    DB::table('training_courses')
                        ->where('id', $course->id)
                        ->update([
                            'is_recurrent' => true,
                            'validity_months' => $course->validity_months ?: 24,
                            'aas_validity_months' => $course->aas_validity_months ?: 36,
                        ]);
                }
            });

        // 3. Backfill employees.company from employee_trainings.company or directorate
        $trainingCompanyByNik = [];
        DB::table('employee_trainings')
            ->whereNotNull('company')
            ->where('company', '!=', '')
            ->select(['employee_nik', 'company'])
            ->orderByDesc('last_recurrent_date')
            ->orderByDesc('course_date')
            ->get()
            ->each(function (object $row) use (&$trainingCompanyByNik): void {
                $nik = strtoupper(trim((string) $row->employee_nik));
                if ($nik === '' || isset($trainingCompanyByNik[$nik])) {
                    return;
                }
                $norm = TrainingCourse::normalizeCompanyCode($row->company);
                if ($norm !== null) {
                    $trainingCompanyByNik[$nik] = $norm;
                }
            });

        DB::table('employees')
            ->select(['id', 'nik', 'directorate', 'company'])
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($trainingCompanyByNik): void {
                foreach ($rows as $emp) {
                    if ($emp->company !== null && trim((string) $emp->company) !== '') {
                        continue;
                    }
                    $nik = strtoupper(trim((string) $emp->nik));
                    $company = $trainingCompanyByNik[$nik] ?? TrainingCourse::normalizeCompanyCode($emp->directorate);
                    if ($company !== null) {
                        DB::table('employees')
                            ->where('id', $emp->id)
                            ->update(['company' => $company]);
                    }
                }
            });

        // 4. Backfill phase, completion_count, and AAS 36-month expiry on HF / SMS records
        $todayStr = today()->toDateString();
        $soonStr = today()->addMonthsNoOverflow(3)->toDateString();
        $now = now();

        $existingHistoryIds = DB::table('employee_training_histories')
            ->whereNotNull('employee_training_id')
            ->pluck('employee_training_id')
            ->flip()
            ->all();

        $historyBatch = [];
        $flushBatch = static function () use (&$historyBatch): void {
            if ($historyBatch !== []) {
                DB::table('employee_training_histories')->insert($historyBatch);
                $historyBatch = [];
            }
        };

        DB::table('employee_trainings')
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($todayStr, $soonStr, $now, $existingHistoryIds, &$historyBatch, $flushBatch): void {
                foreach ($rows as $row) {
                    $courseDate = $row->course_date ? substr((string) $row->course_date, 0, 10) : null;
                    $lastRecDate = $row->last_recurrent_date ? substr((string) $row->last_recurrent_date, 0, 10) : null;

                    $isRecurrent = ($lastRecDate !== null && $courseDate !== null && $lastRecDate > $courseDate);
                    $phase = $isRecurrent ? 'Recurrent' : 'Initial';
                    $completionCount = $isRecurrent ? max(2, (int) ($row->completion_count ?? 1)) : 1;

                    $updates = [];
                    if (($row->phase ?? null) !== $phase) {
                        $updates['phase'] = $phase;
                    }
                    if ((int) ($row->completion_count ?? 1) !== $completionCount) {
                        $updates['completion_count'] = $completionCount;
                    }

                    $upperCourse = strtoupper((string) $row->course_name);
                    $isHfOrSms = str_contains($upperCourse, 'HUMAN FACTOR')
                        || (str_contains($upperCourse, 'SAFETY MANAGEMENT') && ! str_contains($upperCourse, 'FIRE'));
                    $normCompany = TrainingCourse::normalizeCompanyCode($row->company);

                    $expiryStr = $row->expiry_date ? substr((string) $row->expiry_date, 0, 10) : null;

                    if ($isHfOrSms && $normCompany === 'AAS') {
                        $refDate = $lastRecDate ?: $courseDate;
                        if ($refDate !== null) {
                            try {
                                $exp = Carbon::parse($refDate)->addMonthsNoOverflow(36);
                                $newExpStr = $exp->toDateString();
                                $newTargetStr = $exp->copy()->subMonthsNoOverflow(3)->toDateString();

                                if ($expiryStr !== $newExpStr) {
                                    $updates['expiry_date'] = $newExpStr;
                                    $expiryStr = $newExpStr;
                                }
                                if ($row->target_next_date !== $newTargetStr) {
                                    $updates['target_next_date'] = $newTargetStr;
                                }
                                if (in_array($row->status, ['valid', 'expiring_soon', 'expired'], true)) {
                                    $newStatus = match (true) {
                                        $newExpStr < $todayStr => 'expired',
                                        $newExpStr <= $soonStr => 'expiring_soon',
                                        default => 'valid',
                                    };
                                    if ($newStatus !== $row->status) {
                                        $updates['status'] = $newStatus;
                                    }
                                }
                            } catch (Throwable) {
                                // Skip unparseable dates
                            }
                        }
                    }

                    if ($updates !== []) {
                        $updates['updated_at'] = $now;
                        DB::table('employee_trainings')->where('id', $row->id)->update($updates);
                    }

                    if (! isset($existingHistoryIds[$row->id]) && ($courseDate !== null || $lastRecDate !== null || $expiryStr !== null)) {
                        if ($courseDate !== null) {
                            $historyBatch[] = [
                                'employee_training_id' => $row->id,
                                'employee_id' => $row->employee_id,
                                'employee_nik' => $row->employee_nik,
                                'training_course_id' => $row->training_course_id,
                                'training_session_id' => null,
                                'roster_schedule_request_id' => null,
                                'company' => $normCompany ?: $row->company,
                                'course_name' => $row->course_name,
                                'phase' => 'Initial',
                                'sequence_no' => 1,
                                'completed_at' => $courseDate,
                                'expiry_date' => $isRecurrent ? null : $expiryStr,
                                'provider' => null,
                                'certificate_no' => null,
                                'notes' => $row->notes ?? null,
                                'created_by' => null,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }

                        if ($isRecurrent || ($courseDate === null && $lastRecDate !== null)) {
                            $historyBatch[] = [
                                'employee_training_id' => $row->id,
                                'employee_id' => $row->employee_id,
                                'employee_nik' => $row->employee_nik,
                                'training_course_id' => $row->training_course_id,
                                'training_session_id' => null,
                                'roster_schedule_request_id' => null,
                                'company' => $normCompany ?: $row->company,
                                'course_name' => $row->course_name,
                                'phase' => $isRecurrent ? 'Recurrent' : 'Initial',
                                'sequence_no' => $isRecurrent ? 2 : 1,
                                'completed_at' => $lastRecDate,
                                'expiry_date' => $expiryStr,
                                'provider' => null,
                                'certificate_no' => null,
                                'notes' => $row->notes ?? null,
                                'created_by' => null,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }

                        if (count($historyBatch) >= 250) {
                            $flushBatch();
                        }
                    }
                }
            });

        $flushBatch();
    }

    public function down(): void
    {
        // Non-destructive backfill
    }
};
