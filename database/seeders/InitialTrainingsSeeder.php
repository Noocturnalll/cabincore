<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Production Training Courses, Employee Trainings & Training Histories seeder backed by
 * database/seeders/data/initial_trainings.json.gz.
 *   php artisan db:seed --class=InitialTrainingsSeeder --force
 *
 * Strictly idempotent: existing course names, NIK+course pairs, and history sequences are never overwritten.
 */
class InitialTrainingsSeeder extends Seeder
{
    private const DATASET_PATH = __DIR__.'/data/initial_trainings.json.gz';

    public function run(): void
    {
        if (! is_file(self::DATASET_PATH) || ! Schema::hasTable('employee_trainings')) {
            return;
        }

        @ini_set('memory_limit', '512M');

        $compressed = file_get_contents(self::DATASET_PATH);
        if ($compressed === false) {
            return;
        }

        $raw = gzdecode($compressed);
        if ($raw === false) {
            return;
        }

        /** @var array<string, mixed>|null $dataset */
        $dataset = json_decode($raw, true);
        if (! is_array($dataset)) {
            return;
        }

        $now = now();

        if (Schema::hasTable('training_courses')) {
            $existingCourses = array_flip(
                DB::table('training_courses')
                    ->pluck('name')
                    ->map(static fn ($name): string => trim((string) $name))
                    ->all()
            );

            $courseRows = [];
            foreach ($dataset['courses'] ?? [] as $course) {
                $name = trim((string) ($course['name'] ?? ''));
                if ($name === '' || isset($existingCourses[$name])) {
                    continue;
                }
                $existingCourses[$name] = true;

                $incompat = $course['incompatible_course_codes'] ?? null;
                if (is_array($incompat)) {
                    $incompat = json_encode($incompat, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }

                $courseRows[] = [
                    'code' => $course['code'] ?? null,
                    'name' => $name,
                    'category' => $course['category'] ?? 'Mandatory Training',
                    'is_mandatory' => (bool) ($course['is_mandatory'] ?? false),
                    'is_recurrent' => (bool) ($course['is_recurrent'] ?? false),
                    'validity_months' => $course['validity_months'] ?? null,
                    'aas_validity_months' => $course['aas_validity_months'] ?? null,
                    'renewal_lead_months' => (int) ($course['renewal_lead_months'] ?? 3),
                    'typical_duration_days' => (int) ($course['typical_duration_days'] ?? 2),
                    'typical_cadence_months' => $course['typical_cadence_months'] ?? null,
                    'default_batch_capacity' => (int) ($course['default_batch_capacity'] ?? 20),
                    'max_concurrent_per_station' => (int) ($course['max_concurrent_per_station'] ?? 2),
                    'min_station_active_pct' => (int) ($course['min_station_active_pct'] ?? 75),
                    'incompatible_course_codes' => $incompat,
                    'description' => $course['description'] ?? null,
                    'is_active' => (bool) ($course['is_active'] ?? true),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($courseRows !== []) {
                DB::transaction(static function () use ($courseRows): void {
                    foreach (array_chunk($courseRows, 100) as $chunk) {
                        DB::table('training_courses')->insert($chunk);
                    }
                });
            }
        }

        $employeeIdsByNik = [];
        if (Schema::hasTable('employees')) {
            DB::table('employees')->orderBy('id')->get(['id', 'nik'])->each(static function ($emp) use (&$employeeIdsByNik): void {
                $nikKey = strtoupper(trim((string) ($emp->nik ?? '')));
                if ($nikKey !== '') {
                    $employeeIdsByNik[$nikKey] = (int) $emp->id;
                }
            });
        }

        $courseIdsByName = Schema::hasTable('training_courses')
            ? DB::table('training_courses')->pluck('id', 'name')->all()
            : [];

        $existingTrainingKeys = [];
        DB::table('employee_trainings')
            ->orderBy('id')
            ->get(['employee_nik', 'course_name'])
            ->each(static function ($row) use (&$existingTrainingKeys): void {
                $key = strtoupper(trim((string) ($row->employee_nik ?? ''))).'|'.trim((string) ($row->course_name ?? ''));
                $existingTrainingKeys[$key] = true;
            });

        $trCols = $dataset['training_cols'] ?? [];
        $trCountCols = count($trCols);
        $trRows = [];

        foreach ($dataset['trainings'] ?? [] as $tuple) {
            if (! is_array($tuple) || count($tuple) !== $trCountCols) {
                continue;
            }
            $row = array_combine($trCols, $tuple);
            $nik = trim((string) ($row['employee_nik'] ?? ''));
            $courseName = trim((string) ($row['course_name'] ?? ''));
            if ($nik === '' || $courseName === '') {
                continue;
            }

            $nikKey = strtoupper($nik);
            $pairKey = $nikKey.'|'.$courseName;
            if (isset($existingTrainingKeys[$pairKey])) {
                continue;
            }
            $existingTrainingKeys[$pairKey] = true;

            $trRows[] = [
                'employee_id' => $employeeIdsByNik[$nikKey] ?? null,
                'employee_nik' => $nik,
                'employee_name' => $row['employee_name'] ?? $nik,
                'station' => $row['station'] ?? null,
                'job_title' => $row['job_title'] ?? null,
                'company' => $row['company'] ?? null,
                'category' => $row['category'] ?? 'Mandatory',
                'course_name' => $courseName,
                'training_course_id' => $courseIdsByName[$courseName] ?? null,
                'course_date' => $row['course_date'] ?? null,
                'last_recurrent_date' => $row['last_recurrent_date'] ?? null,
                'expiry_date' => $row['expiry_date'] ?? null,
                'target_next_date' => $row['target_next_date'] ?? null,
                'status' => $row['status'] ?? 'valid',
                'schedule_status' => $row['schedule_status'] ?? null,
                'phase' => $row['phase'] ?? 'Initial',
                'completion_count' => (int) ($row['completion_count'] ?? 0),
                'certificate_file' => $row['certificate_file'] ?? null,
                'raw_value' => $row['raw_value'] ?? null,
                'notes' => $row['notes'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($trRows !== []) {
            DB::transaction(static function () use ($trRows): void {
                foreach (array_chunk($trRows, 500) as $chunk) {
                    DB::table('employee_trainings')->insert($chunk);
                }
            });
        }

        if (! Schema::hasTable('employee_training_histories')) {
            return;
        }

        $trainingIdsByPair = [];
        DB::table('employee_trainings')
            ->orderBy('id')
            ->get(['id', 'employee_nik', 'course_name'])
            ->each(static function ($row) use (&$trainingIdsByPair): void {
                $pairKey = strtoupper(trim((string) ($row->employee_nik ?? ''))).'|'.trim((string) ($row->course_name ?? ''));
                $trainingIdsByPair[$pairKey] = (int) $row->id;
            });

        $existingHistoryKeys = [];
        DB::table('employee_training_histories')
            ->orderBy('id')
            ->get(['employee_nik', 'course_name', 'sequence_no', 'completed_at'])
            ->each(static function ($row) use (&$existingHistoryKeys): void {
                $key = strtoupper(trim((string) ($row->employee_nik ?? '')))
                    .'|'.trim((string) ($row->course_name ?? ''))
                    .'|'.(int) ($row->sequence_no ?? 1)
                    .'|'.trim((string) ($row->completed_at ?? ''));
                $existingHistoryKeys[$key] = true;
            });

        $histCols = $dataset['history_cols'] ?? [];
        $histCountCols = count($histCols);
        $histRows = [];

        foreach ($dataset['histories'] ?? [] as $tuple) {
            if (! is_array($tuple) || count($tuple) !== $histCountCols) {
                continue;
            }
            $row = array_combine($histCols, $tuple);
            $nik = trim((string) ($row['employee_nik'] ?? ''));
            $courseName = trim((string) ($row['course_name'] ?? ''));
            if ($nik === '' || $courseName === '') {
                continue;
            }

            $nikKey = strtoupper($nik);
            $seqNo = (int) ($row['sequence_no'] ?? 1);
            $completedAt = $row['completed_at'] ?? null;
            $histKey = $nikKey.'|'.$courseName.'|'.$seqNo.'|'.trim((string) $completedAt);
            if (isset($existingHistoryKeys[$histKey])) {
                continue;
            }
            $existingHistoryKeys[$histKey] = true;

            $pairKey = $nikKey.'|'.$courseName;

            $histRows[] = [
                'employee_training_id' => $trainingIdsByPair[$pairKey] ?? null,
                'employee_id' => $employeeIdsByNik[$nikKey] ?? null,
                'employee_nik' => $nik,
                'training_course_id' => $courseIdsByName[$courseName] ?? null,
                'training_session_id' => null,
                'roster_schedule_request_id' => null,
                'company' => $row['company'] ?? null,
                'course_name' => $courseName,
                'phase' => $row['phase'] ?? 'Initial',
                'sequence_no' => $seqNo,
                'completed_at' => $completedAt,
                'expiry_date' => $row['expiry_date'] ?? null,
                'provider' => $row['provider'] ?? null,
                'certificate_no' => $row['certificate_no'] ?? null,
                'notes' => $row['notes'] ?? null,
                'created_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($histRows !== []) {
            DB::transaction(static function () use ($histRows): void {
                foreach (array_chunk($histRows, 500) as $chunk) {
                    DB::table('employee_training_histories')->insert($chunk);
                }
            });
        }
    }
}
