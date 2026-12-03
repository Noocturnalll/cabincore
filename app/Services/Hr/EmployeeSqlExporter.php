<?php

namespace App\Services\Hr;

use App\Models\Employee;
use App\Models\RegistryRecord;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EmployeeSqlExporter
{
    private const DATASET_PATH = 'seeders/data/initial_employees.json.gz';

    /** @var array<int, string> */
    private const REGISTRY_MODULES = ['pas', 'assess_internal', 'assess_external'];

    public function buildMysqlDump(): string
    {
        [$divisions, $positions, $employees, $registryRecords] = $this->collectDataset();

        $lines = [
            '-- CBM Complete HR, PAS Bandara, ID Card, Passport & Training Export for MySQL',
            '-- Generated at: '.now()->toDateTimeString(),
            '',
            'SET NAMES utf8mb4;',
            'SET FOREIGN_KEY_CHECKS = 0;',
            '',
        ];

        if ($divisions !== []) {
            $lines[] = '-- 1. Divisions';
            foreach ($divisions as $divisionName) {
                $quotedName = $this->quote($divisionName);
                $lines[] = "INSERT INTO `divisions` (`name`, `status`, `created_at`, `updated_at`) SELECT {$quotedName}, 'Aktif', NOW(), NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `divisions` WHERE `name` = {$quotedName});";
            }
            $lines[] = '';
        }

        if ($positions !== []) {
            $lines[] = '-- 2. Positions';
            foreach ($positions as $positionName) {
                $quotedName = $this->quote($positionName);
                $lines[] = "INSERT INTO `positions` (`name`, `status`, `created_at`, `updated_at`) SELECT {$quotedName}, 'Aktif', NOW(), NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `positions` WHERE `name` = {$quotedName});";
            }
            $lines[] = '';
        }

        if ($employees !== []) {
            $lines[] = '-- 3. Employees (Profile, Contract, Passport, ID Card)';
            $columns = '`nik`, `name`, `division_id`, `position_id`, `station`, `job_title`, `gender`, `company`, `directorate`, `supervisor_name`, `phone`, `join_date`, `resign_date`, `resign_reason`, `status`, `contract_type`, `contract_start`, `contract_end`, `passport_no`, `passport_expiry`, `id_card_no`, `id_card_expiry`, `notes`, `created_at`, `updated_at`';

            foreach ($employees as $row) {
                $divisionExpr = $row['division'] !== null && $row['division'] !== ''
                    ? '(SELECT `id` FROM `divisions` WHERE `name` = '.$this->quote($row['division']).' LIMIT 1)'
                    : 'NULL';
                $positionExpr = $row['position'] !== null && $row['position'] !== ''
                    ? '(SELECT `id` FROM `positions` WHERE `name` = '.$this->quote($row['position']).' LIMIT 1)'
                    : 'NULL';

                $values = [
                    $this->quote($row['nik']),
                    $this->quote($row['name']),
                    $divisionExpr,
                    $positionExpr,
                    $this->quote($row['station']),
                    $this->quote($row['job_title']),
                    $this->quote($row['gender']),
                    $this->quote($row['company']),
                    $this->quote($row['directorate']),
                    $this->quote($row['supervisor_name']),
                    $this->quote($row['phone']),
                    $this->quote($row['join_date']),
                    $this->quote($row['resign_date']),
                    $this->quote($row['resign_reason']),
                    $this->quote($row['status']),
                    $this->quote($row['contract_type']),
                    $this->quote($row['contract_start']),
                    $this->quote($row['contract_end']),
                    $this->quote($row['passport_no']),
                    $this->quote($row['passport_expiry']),
                    $this->quote($row['id_card_no']),
                    $this->quote($row['id_card_expiry']),
                    $this->quote($row['notes']),
                    'NOW()',
                    'NOW()',
                ];

                $lines[] = "INSERT IGNORE INTO `employees` ({$columns}) VALUES (".implode(', ', $values).');';
            }
            $lines[] = '';
        }

        if ($registryRecords !== []) {
            $lines[] = '-- 4. Airport Pass (PAS Bandara) & HR Registry Records';
            $regCols = '`module`, `division_id`, `title`, `due_date`, `data`, `created_by`, `created_at`, `updated_at`';

            foreach ($registryRecords as $rec) {
                $divisionExpr = $rec['division'] !== null && $rec['division'] !== ''
                    ? '(SELECT `id` FROM `divisions` WHERE `name` = '.$this->quote($rec['division']).' LIMIT 1)'
                    : 'NULL';
                $quotedModule = $this->quote($rec['module']);
                $quotedTitle = $this->quote($rec['title']);
                $quotedDueDate = $this->quote($rec['due_date']);
                $dueMatch = $this->quote($rec['due_date'] ?? '');
                $quotedJson = $this->quote($rec['data_json']);

                $lines[] = "INSERT INTO `registry_records` ({$regCols}) SELECT {$quotedModule}, {$divisionExpr}, {$quotedTitle}, {$quotedDueDate}, {$quotedJson}, NULL, NOW(), NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `registry_records` WHERE `module` = {$quotedModule} AND `title` = {$quotedTitle} AND COALESCE(`due_date`, '') = {$dueMatch});";
            }
            $lines[] = '';
        }

        $this->appendTrainingCourses($lines);
        $this->appendEmployeeTrainings($lines);
        $this->appendEmployeeTrainingHistories($lines);

        $lines[] = 'SET FOREIGN_KEY_CHECKS = 1;';
        $lines[] = '';

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function appendTrainingCourses(array &$lines): void
    {
        if (! Schema::hasTable('training_courses')) {
            return;
        }

        $courses = DB::table('training_courses')->orderBy('id')->get();
        if ($courses->isEmpty()) {
            return;
        }

        $lines[] = '-- 5. Training Courses Catalog';
        $cols = '`code`, `name`, `category`, `is_mandatory`, `is_recurrent`, `validity_months`, `aas_validity_months`, `renewal_lead_months`, `typical_duration_days`, `typical_cadence_months`, `default_batch_capacity`, `max_concurrent_per_station`, `min_station_active_pct`, `incompatible_course_codes`, `description`, `is_active`, `created_at`, `updated_at`';

        foreach ($courses as $course) {
            $values = [
                $this->quote($this->cleanText($course->code ?? null)),
                $this->quote($this->cleanText($course->name ?? null) ?? ''),
                $this->quote($this->cleanText($course->category ?? null) ?? 'Mandatory Training'),
                $this->boolInt($course->is_mandatory ?? false),
                $this->boolInt($course->is_recurrent ?? false),
                $this->intOrNull($course->validity_months ?? null),
                $this->intOrNull($course->aas_validity_months ?? null),
                $this->intOrNull($course->renewal_lead_months ?? 3) ?? '3',
                $this->intOrNull($course->typical_duration_days ?? 2) ?? '2',
                $this->intOrNull($course->typical_cadence_months ?? null),
                $this->intOrNull($course->default_batch_capacity ?? 20) ?? '20',
                $this->intOrNull($course->max_concurrent_per_station ?? 2) ?? '2',
                $this->intOrNull($course->min_station_active_pct ?? 75) ?? '75',
                $this->quote($this->normalizeJsonValue($course->incompatible_course_codes ?? null)),
                $this->quote($this->cleanText($course->description ?? null)),
                $this->boolInt($course->is_active ?? true),
                'NOW()',
                'NOW()',
            ];

            $lines[] = "INSERT IGNORE INTO `training_courses` ({$cols}) VALUES (".implode(', ', $values).');';
        }
        $lines[] = '';
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function appendEmployeeTrainings(array &$lines): void
    {
        if (! Schema::hasTable('employee_trainings')) {
            return;
        }

        if (! DB::table('employee_trainings')->exists()) {
            return;
        }

        $lines[] = '-- 6. Employee Trainings';
        $cols = '`employee_id`, `employee_nik`, `employee_name`, `station`, `job_title`, `company`, `category`, `course_name`, `training_course_id`, `course_date`, `last_recurrent_date`, `expiry_date`, `target_next_date`, `status`, `schedule_status`, `phase`, `completion_count`, `certificate_file`, `raw_value`, `notes`, `created_at`, `updated_at`';

        DB::table('employee_trainings')
            ->orderBy('id')
            ->chunk(200, function ($chunk) use (&$lines, $cols): void {
                $tuples = [];
                foreach ($chunk as $row) {
                    $nik = $this->cleanText($row->employee_nik ?? null);
                    $courseName = $this->cleanText($row->course_name ?? null);
                    if ($nik === null || $courseName === null) {
                        continue;
                    }

                    $tuples[] = '('.implode(', ', [
                        'NULL',
                        $this->quote($nik),
                        $this->quote($this->cleanText($row->employee_name ?? null) ?? $nik),
                        $this->quote($this->cleanText($row->station ?? null, true)),
                        $this->quote($this->cleanText($row->job_title ?? null)),
                        $this->quote($this->cleanText($row->company ?? null)),
                        $this->quote($this->cleanText($row->category ?? null) ?? 'Mandatory'),
                        $this->quote($courseName),
                        'NULL',
                        $this->quote($this->formatDate($row->course_date ?? null)),
                        $this->quote($this->formatDate($row->last_recurrent_date ?? null)),
                        $this->quote($this->formatDate($row->expiry_date ?? null)),
                        $this->quote($this->formatDate($row->target_next_date ?? null)),
                        $this->quote($this->cleanText($row->status ?? null) ?? 'valid'),
                        $this->quote($this->cleanText($row->schedule_status ?? null)),
                        $this->quote($this->cleanText($row->phase ?? null) ?? 'Initial'),
                        $this->intOrNull($row->completion_count ?? 0) ?? '0',
                        $this->quote($this->cleanText($row->certificate_file ?? null)),
                        $this->quote($this->cleanText($row->raw_value ?? null)),
                        $this->quote($this->cleanText($row->notes ?? null)),
                        'NOW()',
                        'NOW()',
                    ]).')';
                }

                if ($tuples !== []) {
                    $lines[] = "INSERT IGNORE INTO `employee_trainings` ({$cols}) VALUES\n".implode(",\n", $tuples).';';
                }
            });

        $lines[] = 'UPDATE `employee_trainings` `et` INNER JOIN `employees` `e` ON UPPER(TRIM(`e`.`nik`)) = UPPER(TRIM(`et`.`employee_nik`)) SET `et`.`employee_id` = `e`.`id` WHERE `et`.`employee_id` IS NULL;';
        $lines[] = 'UPDATE `employee_trainings` `et` INNER JOIN `training_courses` `tc` ON `tc`.`name` = `et`.`course_name` SET `et`.`training_course_id` = `tc`.`id` WHERE `et`.`training_course_id` IS NULL;';
        $lines[] = '';
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function appendEmployeeTrainingHistories(array &$lines): void
    {
        if (! Schema::hasTable('employee_training_histories')) {
            return;
        }

        if (! DB::table('employee_training_histories')->exists()) {
            return;
        }

        $lines[] = '-- 7. Employee Training Histories';
        $cols = '`employee_training_id`, `employee_id`, `employee_nik`, `training_course_id`, `training_session_id`, `roster_schedule_request_id`, `company`, `course_name`, `phase`, `sequence_no`, `completed_at`, `expiry_date`, `provider`, `certificate_no`, `notes`, `created_by`, `created_at`, `updated_at`';

        DB::table('employee_training_histories')
            ->orderBy('id')
            ->chunk(250, function ($chunk) use (&$lines, $cols): void {
                foreach ($chunk as $row) {
                    $nik = $this->cleanText($row->employee_nik ?? null);
                    $courseName = $this->cleanText($row->course_name ?? null);
                    if ($nik === null || $courseName === null) {
                        continue;
                    }

                    $completedAt = $this->formatDate($row->completed_at ?? null);
                    $seqNo = (int) ($row->sequence_no ?? 1);
                    $quotedNik = $this->quote($nik);
                    $quotedCourse = $this->quote($courseName);
                    $completedMatch = $this->quote($completedAt ?? '');

                    $selectVals = implode(', ', [
                        'NULL',
                        'NULL',
                        $quotedNik,
                        'NULL',
                        'NULL',
                        'NULL',
                        $this->quote($this->cleanText($row->company ?? null)),
                        $quotedCourse,
                        $this->quote($this->cleanText($row->phase ?? null) ?? 'Initial'),
                        (string) $seqNo,
                        $this->quote($completedAt),
                        $this->quote($this->formatDate($row->expiry_date ?? null)),
                        $this->quote($this->cleanText($row->provider ?? null)),
                        $this->quote($this->cleanText($row->certificate_no ?? null)),
                        $this->quote($this->cleanText($row->notes ?? null)),
                        'NULL',
                        'NOW()',
                        'NOW()',
                    ]);

                    $lines[] = "INSERT INTO `employee_training_histories` ({$cols}) SELECT {$selectVals} FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `employee_training_histories` WHERE `employee_nik` = {$quotedNik} AND `course_name` = {$quotedCourse} AND `sequence_no` = {$seqNo} AND COALESCE(`completed_at`, '') = {$completedMatch});";
                }
            });

        $lines[] = 'UPDATE `employee_training_histories` `eth` INNER JOIN `employees` `e` ON UPPER(TRIM(`e`.`nik`)) = UPPER(TRIM(`eth`.`employee_nik`)) SET `eth`.`employee_id` = `e`.`id` WHERE `eth`.`employee_id` IS NULL;';
        $lines[] = 'UPDATE `employee_training_histories` `eth` INNER JOIN `training_courses` `tc` ON `tc`.`name` = `eth`.`course_name` SET `eth`.`training_course_id` = `tc`.`id` WHERE `eth`.`training_course_id` IS NULL;';
        $lines[] = 'UPDATE `employee_training_histories` `eth` INNER JOIN `employee_trainings` `et` ON UPPER(TRIM(`et`.`employee_nik`)) = UPPER(TRIM(`eth`.`employee_nik`)) AND `et`.`course_name` = `eth`.`course_name` SET `eth`.`employee_training_id` = `et`.`id` WHERE `eth`.`employee_training_id` IS NULL;';
        $lines[] = '';
    }

    /**
     * @return array{
     *     0: array<int, string>,
     *     1: array<int, string>,
     *     2: array<int, array<string, ?string>>,
     *     3: array<int, array{module: string, division: ?string, title: string, due_date: ?string, data_json: string}>
     * }
     */
    private function collectDataset(): array
    {
        $divisions = [];
        $positions = [];
        $employees = [];
        $registryRecords = [];

        $hasLiveEmployees = Schema::hasTable('employees') && Employee::query()->exists();

        if ($hasLiveEmployees) {
            $liveEmployees = Employee::query()
                ->with(['division:id,name', 'position:id,name'])
                ->orderBy('id')
                ->get();

            foreach ($liveEmployees as $emp) {
                $nik = trim((string) $emp->nik);
                if ($nik === '') {
                    continue;
                }

                $divName = trim((string) ($emp->division?->name ?? ''));
                $posName = trim((string) ($emp->position?->name ?? ''));
                if ($divName !== '') {
                    $divisions[$divName] = true;
                }
                if ($posName !== '') {
                    $positions[$posName] = true;
                }

                $employees[] = [
                    'nik' => $nik,
                    'name' => trim((string) $emp->name) ?: $nik,
                    'division' => $divName !== '' ? $divName : null,
                    'position' => $posName !== '' ? $posName : null,
                    'station' => $this->cleanText($emp->station, true),
                    'job_title' => $this->cleanText($emp->job_title),
                    'gender' => $this->cleanText($emp->gender),
                    'company' => $this->cleanText($emp->company),
                    'directorate' => $this->cleanText($emp->directorate),
                    'supervisor_name' => $this->cleanText($emp->supervisor_name),
                    'phone' => $this->cleanText($emp->phone),
                    'join_date' => $this->formatDate($emp->join_date),
                    'resign_date' => $this->formatDate($emp->resign_date),
                    'resign_reason' => $this->cleanText($emp->resign_reason),
                    'status' => $this->cleanText($emp->status) ?: 'Aktif',
                    'contract_type' => $this->cleanText($emp->contract_type) ?: 'PKWT',
                    'contract_start' => $this->formatDate($emp->contract_start),
                    'contract_end' => $this->formatDate($emp->contract_end),
                    'passport_no' => $this->cleanText($emp->passport_no),
                    'passport_expiry' => $this->formatDate($emp->passport_expiry),
                    'id_card_no' => $this->cleanText($emp->id_card_no),
                    'id_card_expiry' => $this->formatDate($emp->id_card_expiry),
                    'notes' => $this->cleanText($emp->notes),
                ];
            }

            if (Schema::hasTable('registry_records')) {
                $liveRegistry = RegistryRecord::query()
                    ->whereIn('module', self::REGISTRY_MODULES)
                    ->with('division:id,name')
                    ->orderBy('id')
                    ->get();

                foreach ($liveRegistry as $rec) {
                    $divName = trim((string) ($rec->division?->name ?? ''));
                    if ($divName !== '') {
                        $divisions[$divName] = true;
                    }

                    $dataArr = is_array($rec->data) ? $rec->data : [];
                    $dataJson = json_encode($dataArr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

                    $registryRecords[] = [
                        'module' => (string) $rec->module,
                        'division' => $divName !== '' ? $divName : null,
                        'title' => trim((string) ($rec->title ?: ($dataArr['holder'] ?? 'Record'))),
                        'due_date' => $this->formatDate($rec->due_date),
                        'data_json' => $dataJson,
                    ];
                }
            }

            return [array_keys($divisions), array_keys($positions), $employees, $registryRecords];
        }

        $jsonPath = database_path(self::DATASET_PATH);
        if (! is_file($jsonPath)) {
            return [[], [], [], []];
        }

        $compressed = file_get_contents($jsonPath);
        $raw = $compressed !== false ? gzdecode($compressed) : false;
        $dataset = is_string($raw) ? json_decode($raw, true) : null;
        if (! is_array($dataset)) {
            return [[], [], [], []];
        }

        foreach ($dataset['employees'] ?? [] as $row) {
            $nik = trim((string) ($row['nik'] ?? ''));
            if ($nik === '') {
                continue;
            }

            $divName = trim((string) ($row['division'] ?? ''));
            $posName = trim((string) ($row['position'] ?? ''));
            if ($divName !== '') {
                $divisions[$divName] = true;
            }
            if ($posName !== '') {
                $positions[$posName] = true;
            }

            $employees[] = [
                'nik' => $nik,
                'name' => trim((string) ($row['name'] ?? $nik)) ?: $nik,
                'division' => $divName !== '' ? $divName : null,
                'position' => $posName !== '' ? $posName : null,
                'station' => $this->cleanText($row['station'] ?? null, true),
                'job_title' => $this->cleanText($row['job_title'] ?? null),
                'gender' => $this->cleanText($row['gender'] ?? null),
                'company' => $this->cleanText($row['company'] ?? null),
                'directorate' => $this->cleanText($row['directorate'] ?? null),
                'supervisor_name' => $this->cleanText($row['supervisor_name'] ?? null),
                'phone' => $this->cleanText($row['phone'] ?? null),
                'join_date' => $this->formatDate($row['join_date'] ?? null),
                'resign_date' => $this->formatDate($row['resign_date'] ?? null),
                'resign_reason' => $this->cleanText($row['resign_reason'] ?? null),
                'status' => $this->cleanText($row['status'] ?? null) ?: 'Aktif',
                'contract_type' => $this->cleanText($row['contract_type'] ?? null) ?: 'PKWT',
                'contract_start' => $this->formatDate($row['contract_start'] ?? null),
                'contract_end' => $this->formatDate($row['contract_end'] ?? null),
                'passport_no' => $this->cleanText($row['passport_no'] ?? null),
                'passport_expiry' => $this->formatDate($row['passport_expiry'] ?? null),
                'id_card_no' => $this->cleanText($row['id_card_no'] ?? null),
                'id_card_expiry' => $this->formatDate($row['id_card_expiry'] ?? null),
                'notes' => $this->cleanText($row['notes'] ?? null),
            ];
        }

        foreach ($dataset['pas_records'] ?? [] as $p) {
            $dataArr = is_array($p['data'] ?? null) ? $p['data'] : [];
            $divName = trim((string) ($p['division'] ?? ''));
            if ($divName !== '') {
                $divisions[$divName] = true;
            }

            $registryRecords[] = [
                'module' => 'pas',
                'division' => $divName !== '' ? $divName : null,
                'title' => trim((string) ($p['title'] ?? ($dataArr['holder'] ?? 'Airport Pass'))),
                'due_date' => $this->formatDate($p['due_date'] ?? null),
                'data_json' => json_encode($dataArr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
            ];
        }

        return [array_keys($divisions), array_keys($positions), $employees, $registryRecords];
    }

    private function normalizeJsonValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            return $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null;
    }

    private function cleanText(mixed $value, bool $uppercase = false): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = trim((string) $value);
        if ($clean === '') {
            return null;
        }

        return $uppercase ? strtoupper($clean) : $clean;
    }

    private function formatDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return $value->format('Y-m-d');
        }

        $clean = trim((string) $value);

        return $clean !== '' ? substr($clean, 0, 10) : null;
    }

    private function boolInt(mixed $value): string
    {
        return ((bool) $value) ? '1' : '0';
    }

    private function intOrNull(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (string) ((int) $value) : null;
    }

    private function quote(?string $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        $escaped = str_replace(
            ['\\', "\0", "\n", "\r", "'"],
            ['\\\\', '\\0', '\\n', '\\r', "''"],
            $value
        );

        return "'{$escaped}'";
    }
}
