<?php

namespace App\Services\Training;

use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\EmployeeTrainingHistory;
use App\Models\TrainingCourse;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TrainingExcelImporter
{
    /**
     * Import training records from Excel workbook.
     *
     * @return array{
     *     employees_processed: int,
     *     trainings_recorded: int,
     *     valid_count: int,
     *     expiring_soon: int,
     *     expired: int,
     *     scheduled: int,
     *     unscheduled: int
     * }
     */
    public function import(string $path, bool $dryRun = false): array
    {
        @ini_set('memory_limit', '512M');

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $availableSheets = $reader->listWorksheetNames($path);

        if (in_array('AIEC - Matrix', $availableSheets, true) || in_array('CBM - Matrix', $availableSheets, true)) {
            $syncService = app(AiecCbmMasterTrainingSync::class);
            $syncService->syncCourseCatalog($path);
            $matrixResult = $syncService->syncEmployeeMatrices($path);

            return [
                'employees_processed' => $matrixResult['employees_processed'],
                'trainings_recorded' => $matrixResult['records_upserted'],
                'valid_count' => EmployeeTraining::where('status', 'valid')->count(),
                'expiring_soon' => EmployeeTraining::where('status', 'expiring_soon')->count(),
                'expired' => EmployeeTraining::where('status', 'expired')->count(),
                'scheduled' => EmployeeTraining::where('status', 'scheduled')->count(),
                'unscheduled' => EmployeeTraining::where('status', 'unscheduled')->count(),
            ];
        }

        $targetSheets = array_intersect(
            $availableSheets,
            ['AIRCRAFT PERFORMEN TRAINING (2', 'AIRCRAFT PERFORMEN TRAINING', 'DATABASE', 'schedule', 'unschedule', 'BAT']
        );
        if (! empty($targetSheets)) {
            $reader->setLoadSheetsOnly(array_values($targetSheets));
        }

        $spreadsheet = $reader->load($path);

        // Find primary training matrix sheet
        $matrixSheet = $this->findMatrixSheet($spreadsheet);
        if (! $matrixSheet) {
            throw new \RuntimeException('Sheet data pelatihan utama tidak ditemukan di file Excel.');
        }

        // Schedule & Unschedule lookup
        $scheduleMap = $this->extractScheduleMap($spreadsheet);
        $unscheduleMap = $this->extractUnscheduleMap($spreadsheet);

        // Employee ID, company, & station map
        $employeeIdMap = [];
        $employeeCompanyMap = [];
        $employeeStationMap = [];
        Employee::query()->get(['id', 'nik', 'company', 'directorate', 'station'])->each(function (Employee $emp) use (&$employeeIdMap, &$employeeCompanyMap, &$employeeStationMap): void {
            $nikKey = strtoupper(trim((string) $emp->nik));
            if ($nikKey === '') {
                return;
            }
            $employeeIdMap[$nikKey] = $emp->id;
            $normComp = $emp->resolvedCompany();
            if ($normComp !== null) {
                $employeeCompanyMap[$nikKey] = $normComp;
            }
            if (! empty($emp->station)) {
                $employeeStationMap[$nikKey] = strtoupper(trim($emp->station));
            }
        });

        // Extract course column definitions from rows 1-3
        $courses = $this->extractCourseColumns($matrixSheet);

        // Resolve/sync TrainingCourse catalog records
        $courseCatalog = $this->resolveCourseCatalog($courses, $dryRun);
        $earlyNoticeMonths = max(1, (int) config('hr.training.early', 3));

        $stats = [
            'employees_processed' => 0,
            'trainings_recorded' => 0,
            'valid_count' => 0,
            'expiring_soon' => 0,
            'expired' => 0,
            'scheduled' => 0,
            'unscheduled' => 0,
        ];

        $highestRow = $matrixSheet->getHighestRow();
        $batch = [];
        $now = now()->startOfDay();

        for ($r = 4; $r <= $highestRow; $r++) {
            $nikRaw = $matrixSheet->getCell([3, $r])->getValue();
            $nik = $this->normalizeId($nikRaw);
            $nama = trim((string) $matrixSheet->getCell([2, $r])->getValue());

            if (! $nik || $nama === '') {
                continue;
            }

            $stats['employees_processed']++;
            $employeeId = $employeeIdMap[$nik] ?? null;
            $jabatan = trim((string) $matrixSheet->getCell([4, $r])->getValue()) ?: null;
            $rawStation = strtoupper(trim((string) $matrixSheet->getCell([5, $r])->getValue())) ?: null;
            $station = null;
            if ($rawStation !== null) {
                if (str_contains($rawStation, ':') || preg_match('/^[A-Z]{3}[A-Z]\d+/', $rawStation)) {
                    $station = substr($rawStation, 0, 3);
                } elseif (preg_match('/^[A-Z]{3}$/', $rawStation)) {
                    $station = $rawStation;
                }
            }
            if ($station === null) {
                $station = $employeeStationMap[$nik] ?? null;
            }
            $rawCompany = trim((string) $matrixSheet->getCell([6, $r])->getValue());
            $company = TrainingCourse::normalizeCompanyCode($rawCompany) ?? ($employeeCompanyMap[$nik] ?? null);

            if (! $dryRun && $employeeId !== null && $company !== null && ! isset($employeeCompanyMap[$nik])) {
                Employee::where('id', $employeeId)->where(function ($q): void {
                    $q->whereNull('company')->orWhere('company', '');
                })->update(['company' => $company]);
                $employeeCompanyMap[$nik] = $company;
            }

            $isScheduled = isset($scheduleMap[$nik]);
            $unschedNote = $unscheduleMap[$nik] ?? null;

            foreach ($courses as $cName => $cInfo) {
                $courseModel = $courseCatalog[$cName] ?? null;
                $courseDate = $cInfo['course_date_col'] ? $this->parseDate($matrixSheet->getCell([$cInfo['course_date_col'], $r])->getValue()) : null;
                $lastRec = $cInfo['last_rec_col'] ? $this->parseDate($matrixSheet->getCell([$cInfo['last_rec_col'], $r])->getValue()) : null;
                $expRec = $cInfo['exp_rec_col'] ? $this->parseDate($matrixSheet->getCell([$cInfo['exp_rec_col'], $r])->getValue()) : null;
                $recDate = $cInfo['rec_date_col'] ? $this->parseDate($matrixSheet->getCell([$cInfo['rec_date_col'], $r])->getValue()) : null;
                $effectiveLastRec = $lastRec ?? $recDate;

                $rawCell = $cInfo['course_date_col'] ? trim((string) $matrixSheet->getCell([$cInfo['course_date_col'], $r])->getValue()) : '';

                $refForExpiry = $effectiveLastRec ?: (($courseModel?->is_recurrent && $courseDate) ? $courseDate : null);
                if (! $expRec && $refForExpiry) {
                    try {
                        $validityMonths = $courseModel?->validityMonthsForCompany($company)
                            ?? TrainingCourse::defaultValidityForName($cName, $company);
                        if ($validityMonths !== null && $validityMonths > 0) {
                            $expRec = Carbon::parse($refForExpiry)->addMonthsNoOverflow($validityMonths)->toDateString();
                        }
                    } catch (\Throwable) {
                        $expRec = null;
                    }
                }

                $isRecurrentCompleted = $effectiveLastRec !== null && $courseDate !== null && $effectiveLastRec > $courseDate;
                $phase = $isRecurrentCompleted ? EmployeeTraining::PHASE_RECURRENT : EmployeeTraining::PHASE_INITIAL;
                $completionCount = $isRecurrentCompleted ? 2 : 1;

                $targetNext = null;
                if ($expRec) {
                    try {
                        $leadMonths = max(1, (int) ($courseModel?->renewal_lead_months ?: $earlyNoticeMonths));
                        $targetNext = Carbon::parse($expRec)->subMonthsNoOverflow($leadMonths)->toDateString();
                    } catch (\Throwable) {
                        $targetNext = null;
                    }
                }

                $hasTaken = ($courseDate !== null) || ($lastRec !== null) || ($expRec !== null) || in_array(strtoupper($rawCell), ['X', 'V', 'CHECK', 'YA'], true);

                if (! $hasTaken && ! $isScheduled && ! $unschedNote) {
                    continue; // Skip courses with zero record for this person to save memory and clean tables
                }

                // Determine status using 3-month early threshold
                $status = 'valid';
                if ($expRec) {
                    $expCarbon = Carbon::parse($expRec)->startOfDay();
                    if ($expCarbon->lt($now)) {
                        $status = 'expired';
                        $stats['expired']++;
                    } elseif ($expCarbon->lte($now->copy()->addMonthsNoOverflow($earlyNoticeMonths))) {
                        $status = 'expiring_soon';
                        $stats['expiring_soon']++;
                    } else {
                        $status = 'valid';
                        $stats['valid_count']++;
                    }
                } elseif ($hasTaken) {
                    $status = 'valid';
                    $stats['valid_count']++;
                } elseif ($isScheduled) {
                    $status = 'scheduled';
                    $stats['scheduled']++;
                } elseif ($unschedNote) {
                    $status = 'unscheduled';
                    $stats['unscheduled']++;
                }

                $scheduleStatus = null;
                if ($isScheduled) {
                    $scheduleStatus = 'TERJADWAL';
                } elseif ($unschedNote) {
                    $scheduleStatus = $unschedNote;
                }

                $stats['trainings_recorded']++;

                if (! $dryRun) {
                    $batch[] = [
                        'employee_id' => $employeeId,
                        'employee_nik' => $nik,
                        'employee_name' => $nama,
                        'station' => $station,
                        'job_title' => $jabatan,
                        'company' => $company,
                        'category' => $cInfo['category'],
                        'training_course_id' => $courseModel?->id,
                        'course_name' => $cName,
                        'phase' => $phase,
                        'completion_count' => $completionCount,
                        'course_date' => $courseDate,
                        'last_recurrent_date' => $effectiveLastRec,
                        'expiry_date' => $expRec,
                        'target_next_date' => $targetNext,
                        'status' => $status,
                        'schedule_status' => $scheduleStatus,
                        'raw_value' => $rawCell !== '' ? substr($rawCell, 0, 100) : null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    if (count($batch) >= 500) {
                        DB::transaction(function () use (&$batch): void {
                            DB::table('employee_trainings')->upsert(
                                $batch,
                                ['employee_nik', 'course_name'],
                                ['employee_id', 'employee_name', 'station', 'job_title', 'company', 'category', 'training_course_id', 'phase', 'completion_count', 'course_date', 'last_recurrent_date', 'expiry_date', 'target_next_date', 'status', 'schedule_status', 'raw_value', 'updated_at']
                            );
                        });
                        $batch = [];
                    }
                }
            }
        }

        if (! $dryRun && ! empty($batch)) {
            DB::transaction(function () use (&$batch): void {
                DB::table('employee_trainings')->upsert(
                    $batch,
                    ['employee_nik', 'course_name'],
                    ['employee_id', 'employee_name', 'station', 'job_title', 'company', 'category', 'training_course_id', 'phase', 'completion_count', 'course_date', 'last_recurrent_date', 'expiry_date', 'target_next_date', 'status', 'schedule_status', 'raw_value', 'updated_at']
                );
            });
            $batch = [];
        }

        if (! $dryRun) {
            $this->seedMissingHistories();
        }

        return $stats;
    }

    /**
     * Resolves existing TrainingCourse rows or creates missing catalog entries on live import.
     *
     * @param  array<string, array<string, mixed>>  $courses
     * @return array<string, TrainingCourse>
     */
    private function resolveCourseCatalog(array $courses, bool $dryRun): array
    {
        $existing = TrainingCourse::query()->get()->keyBy('name');
        $usedCodes = TrainingCourse::query()->whereNotNull('code')->pluck('code')->all();
        $out = [];

        foreach ($courses as $cName => $cInfo) {
            if ($existing->has($cName)) {
                $out[$cName] = $existing->get($cName);

                continue;
            }

            if ($dryRun) {
                continue;
            }

            $upper = strtoupper($cName);
            $isHfOrSms = TrainingCourse::isHfOrSmsName($cName);
            $isRec = $isHfOrSms;
            $isSuggestedRec = $isRec
                || str_contains($upper, 'DANGEROUS GOODS')
                || str_contains($upper, 'RAMP')
                || str_contains($upper, 'SECURITY')
                || str_contains($upper, 'SCURITY')
                || str_contains($upper, 'DST')
                || str_contains($upper, 'FIRE SAFETY')
                || str_contains($upper, 'EWIS');

            $baseCode = match (true) {
                str_contains($upper, 'FIRE SAFETY') => 'FIRE',
                str_contains($upper, 'SAFETY MANAGEMENT') => 'SMS',
                str_contains($upper, 'HUMAN FACTOR') => 'HF',
                str_contains($upper, 'DANGEROUS GOODS') => 'DG',
                str_contains($upper, 'RAMP') => 'RAMP',
                str_contains($upper, 'DST') || str_contains($upper, 'SCURITY') || str_contains($upper, 'SECURITY') => 'DST',
                str_contains($upper, 'EWIS') => 'EWIS',
                default => strtoupper(Str::limit((string) preg_replace('/[^A-Z0-9]+/', '-', $upper), 24, '')),
            };
            $baseCode = trim($baseCode, '-') ?: 'TRG';
            $code = $baseCode;
            $seq = 2;
            while (in_array($code, $usedCodes, true)) {
                $code = Str::limit($baseCode, 28, '').'-'.$seq;
                $seq++;
            }
            $usedCodes[] = $code;

            $course = TrainingCourse::create([
                'code' => $code,
                'name' => $cName,
                'category' => $cInfo['category'] ?? 'Mandatory Training',
                'is_mandatory' => $isSuggestedRec || str_contains(strtoupper((string) ($cInfo['category'] ?? '')), 'MANDATORY'),
                'is_recurrent' => $isRec,
                'validity_months' => $isSuggestedRec ? 24 : null,
                'aas_validity_months' => $isHfOrSms ? 36 : null,
                'renewal_lead_months' => 3,
                'typical_duration_days' => $isSuggestedRec ? 2 : 3,
                'typical_cadence_months' => $isRec ? 3 : null,
                'default_batch_capacity' => 20,
                'max_concurrent_per_station' => 2,
                'min_station_active_pct' => 75,
                'is_active' => true,
            ]);

            $out[$cName] = $course;
        }

        return $out;
    }

    private function seedMissingHistories(): void
    {
        $existingIds = EmployeeTrainingHistory::query()
            ->whereNotNull('employee_training_id')
            ->pluck('employee_training_id')
            ->flip()
            ->all();

        $now = now();
        $batch = [];

        EmployeeTraining::query()
            ->where(function ($q): void {
                $q->whereNotNull('course_date')->orWhereNotNull('last_recurrent_date');
            })
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($existingIds, $now, &$batch): void {
                foreach ($rows as $row) {
                    if (isset($existingIds[$row->id])) {
                        continue;
                    }
                    $courseDateStr = $row->course_date?->toDateString();
                    $lastRecStr = $row->last_recurrent_date?->toDateString();
                    $expStr = $row->expiry_date?->toDateString();
                    $isRec = $lastRecStr !== null && $courseDateStr !== null && $lastRecStr > $courseDateStr;

                    if ($courseDateStr !== null) {
                        $batch[] = [
                            'employee_training_id' => $row->id,
                            'employee_id' => $row->employee_id,
                            'employee_nik' => $row->employee_nik,
                            'training_course_id' => $row->training_course_id,
                            'company' => $row->company,
                            'course_name' => $row->course_name,
                            'phase' => EmployeeTraining::PHASE_INITIAL,
                            'sequence_no' => 1,
                            'completed_at' => $courseDateStr,
                            'expiry_date' => $isRec ? null : $expStr,
                            'notes' => $row->notes,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                    if ($isRec || ($courseDateStr === null && $lastRecStr !== null)) {
                        $batch[] = [
                            'employee_training_id' => $row->id,
                            'employee_id' => $row->employee_id,
                            'employee_nik' => $row->employee_nik,
                            'training_course_id' => $row->training_course_id,
                            'company' => $row->company,
                            'course_name' => $row->course_name,
                            'phase' => $isRec ? EmployeeTraining::PHASE_RECURRENT : EmployeeTraining::PHASE_INITIAL,
                            'sequence_no' => $isRec ? 2 : 1,
                            'completed_at' => $lastRecStr,
                            'expiry_date' => $expStr,
                            'notes' => $row->notes,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                    if (count($batch) >= 250) {
                        EmployeeTrainingHistory::insert($batch);
                        $batch = [];
                    }
                }
            });

        if ($batch !== []) {
            EmployeeTrainingHistory::insert($batch);
        }
    }

    private function findMatrixSheet($spreadsheet): ?Worksheet
    {
        $names = ['AIRCRAFT PERFORMEN TRAINING (2', 'DATABASE', 'AIRCRAFT PERFORMEN TRAINING', 'TRAINING', 'Sheet1'];
        foreach ($names as $name) {
            $s = $spreadsheet->getSheetByName($name);
            if ($s && $s->getHighestRow() >= 10) {
                return $s;
            }
        }

        // Fallback: sheet with highest row & col
        foreach ($spreadsheet->getAllSheets() as $s) {
            if ($s->getHighestRow() > 50 && Coordinate::columnIndexFromString($s->getHighestColumn()) > 20) {
                return $s;
            }
        }

        return $spreadsheet->getSheet(0);
    }

    private function extractScheduleMap($spreadsheet): array
    {
        $sheet = $spreadsheet->getSheetByName('schedule');
        if (! $sheet) {
            return [];
        }

        $map = [];
        $max = $sheet->getHighestRow();
        for ($r = 3; $r <= $max; $r++) {
            $nik = $this->normalizeId($sheet->getCell([4, $r])->getValue());
            if ($nik) {
                $map[$nik] = true;
            }
        }

        return $map;
    }

    private function extractUnscheduleMap($spreadsheet): array
    {
        $sheet = $spreadsheet->getSheetByName('unschedule');
        if (! $sheet) {
            return [];
        }

        $map = [];
        $max = $sheet->getHighestRow();
        for ($r = 3; $r <= $max; $r++) {
            $nik = $this->normalizeId($sheet->getCell([3, $r])->getValue());
            if ($nik) {
                $note = trim((string) $sheet->getCell([19, $r])->getValue());
                $map[$nik] = $note ?: 'BELUM DAPAT SCHEDULE';
            }
        }

        return $map;
    }

    private function extractCourseColumns(Worksheet $sheet): array
    {
        $highestColIndex = Coordinate::columnIndexFromString($sheet->getHighestColumn());
        $courses = [];
        $currentCategory = 'MANDATORY TRAINING';
        $currentCourse = '';

        for ($c = 7; $c <= $highestColIndex; $c++) {
            $cat = $sheet->getCell([$c, 1])->getValue();
            if ($cat !== null && trim((string) $cat) !== '' && ! str_starts_with(trim((string) $cat), '=')) {
                $currentCategory = trim((string) $cat);
            }

            $cName = $sheet->getCell([$c, 2])->getValue();
            if ($cName !== null && trim((string) $cName) !== '') {
                $currentCourse = preg_replace('/\s+/', ' ', trim((string) $cName));
            }

            $subHeader = strtoupper(trim((string) $sheet->getCell([$c, 3])->getValue()));

            if ($currentCourse === '') {
                continue;
            }

            if (! isset($courses[$currentCourse])) {
                $courses[$currentCourse] = [
                    'category' => $this->cleanCategory($currentCategory),
                    'name' => $currentCourse,
                    'course_date_col' => null,
                    'last_rec_col' => null,
                    'exp_rec_col' => null,
                    'rec_date_col' => null,
                ];
            }

            if (str_contains($subHeader, 'LAST REC')) {
                $courses[$currentCourse]['last_rec_col'] = $c;
            } elseif (str_contains($subHeader, 'EXP REC')) {
                $courses[$currentCourse]['exp_rec_col'] = $c;
            } elseif (str_contains($subHeader, 'REC COURSE') || str_contains($subHeader, 'REC .COURSE')) {
                $courses[$currentCourse]['rec_date_col'] = $c;
            } elseif (str_contains($subHeader, 'COURSE DATE') || str_contains($subHeader, 'LAST COURSE')) {
                if ($courses[$currentCourse]['course_date_col'] === null) {
                    $courses[$currentCourse]['course_date_col'] = $c;
                }
            } else {
                if ($courses[$currentCourse]['course_date_col'] === null) {
                    $courses[$currentCourse]['course_date_col'] = $c;
                }
            }
        }

        return $courses;
    }

    private function cleanCategory(string $cat): string
    {
        $upper = strtoupper(trim($cat));
        if (str_contains($upper, 'MANDATORY')) {
            return 'Mandatory Training';
        }
        if (str_contains($upper, 'TYPE RATING')) {
            return 'Type Rating & Systems';
        }
        if (str_contains($upper, 'ADDITONAL') || str_contains($upper, 'ADDITIONAL')) {
            return 'Additional Training';
        }

        return ucwords(strtolower(trim($cat)));
    }

    private function normalizeId(mixed $value): ?string
    {
        if (is_float($value) && floor($value) === $value) {
            $value = (int) $value;
        }
        $id = strtoupper(trim((string) $value));

        return $id === '' ? null : $id;
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === '-' || strtolower((string) $value) === 'x') {
            return null;
        }

        try {
            if (is_numeric($value)) {
                return (float) $value > 20000
                    ? Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->toDateString()
                    : null;
            }

            return Carbon::parse((string) $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
