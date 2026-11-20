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

class AiecCbmMasterTrainingSync
{
    public const MASTER_EXCEL_PATH = 'C:/Users/achai/Downloads/SUMMARY_TRAINING_ALL_AIEC_CBM_2026_MASTER_UPDATE_FIXED.xlsx';

    public const PLAN_2027_PATH = 'C:/Users/achai/Downloads/CBM_Training_Plan_2027.xlsx';

    /**
     * Run full sync: course catalog, employee matrices, and return sync report.
     *
     * @return array<string, mixed>
     */
    public function syncAll(?string $masterPath = null, ?string $planPath = null): array
    {
        $masterFile = $masterPath ?: self::MASTER_EXCEL_PATH;
        $planFile = $planPath ?: self::PLAN_2027_PATH;

        if (! file_exists($masterFile)) {
            throw new \RuntimeException("Master training Excel file not found at: {$masterFile}");
        }

        $catalogReport = $this->syncCourseCatalog($masterFile);
        $matrixReport = $this->syncEmployeeMatrices($masterFile);
        $forecastReport = $this->getAnnualExpiryForecast();
        $planReport = file_exists($planFile) ? $this->getPlan2027Recap($planFile) : [];

        return [
            'catalog' => $catalogReport,
            'matrix' => $matrixReport,
            'annual_forecast' => $forecastReport,
            'plan_2027' => $planReport,
        ];
    }

    /**
     * Sync and align TrainingCourse catalog with master definition.
     *
     * @return array{synced: int, created: int, updated: int}
     */
    public function syncCourseCatalog(string $masterFile): array
    {
        $reader = IOFactory::createReaderForFile($masterFile);
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly(['SUMMARY', 'AIEC - Matrix', 'CBM - Matrix', 'Sheet1']);
        $wb = $reader->load($masterFile);

        $courses = [];

        // 1. Parse SUMMARY sheet
        $sSum = $wb->getSheetByName('SUMMARY');
        if ($sSum) {
            for ($r = 5; $r <= 57; $r++) {
                $div = trim((string) $sSum->getCell('A'.$r)->getValue());
                $cat = trim((string) $sSum->getCell('B'.$r)->getValue());
                $name = trim((string) $sSum->getCell('C'.$r)->getValue());
                if ($name === '') {
                    continue;
                }

                $cleanName = trim(preg_replace('/\s*\(valid\s+\d+\s+th\)/i', '', $name));
                $upperCat = strtoupper($cat);

                if (! isset($courses[$cleanName])) {
                    $courses[$cleanName] = [
                        'name' => $cleanName,
                        'category' => $this->normalizeCategory($cat),
                        'is_mandatory' => str_contains($upperCat, 'MANDATORY'),
                        'is_recurrent' => str_contains($upperCat, 'RECURR'),
                        'validity_months' => null,
                        'aas_validity_months' => null,
                    ];
                }

                // Parse validity per division / company
                if (str_contains($upperCat, 'RECURR')) {
                    $courses[$cleanName]['is_recurrent'] = true;
                    if (str_contains($name, '3 th')) {
                        $courses[$cleanName]['aas_validity_months'] = 36;
                    } elseif (str_contains($name, '2 th')) {
                        if ($div === 'AIEC') {
                            $courses[$cleanName]['aas_validity_months'] = 24;
                        } else {
                            $courses[$cleanName]['validity_months'] = 24;
                        }
                    }
                }
            }
        }

        // Apply canonical aviation rules
        $canonicalRules = [
            'INTIAL HUMAN FACTORS' => [
                'is_mandatory' => true,
                'is_recurrent' => true,
                'validity_months' => 24, // BAT
                'aas_validity_months' => 36, // AAS
                'code' => 'HF',
                'category' => 'Mandatory Training',
            ],
            'SAFETY MANAGEMENT SAFETY' => [
                'is_mandatory' => true,
                'is_recurrent' => true,
                'validity_months' => 24, // BAT
                'aas_validity_months' => 36, // AAS
                'code' => 'SMS',
                'category' => 'Mandatory Training',
            ],
            'DANGEROUS GOODS AWARENESS' => [
                'is_mandatory' => true,
                'is_recurrent' => true,
                'validity_months' => null, // BAT One-time
                'aas_validity_months' => 24, // AAS 24 months recurrent
                'code' => 'DG',
                'category' => 'Mandatory Training',
            ],
            'DUTY SECURITYTRAINING (DST)' => [
                'is_mandatory' => true,
                'is_recurrent' => true,
                'validity_months' => null, // BAT One-time
                'aas_validity_months' => 24, // AAS 24 months recurrent
                'code' => 'DST',
                'category' => 'Mandatory Training',
            ],
            'DUTY SCURITY TRAINING (DST)' => [
                'is_mandatory' => true,
                'is_recurrent' => true,
                'validity_months' => null,
                'aas_validity_months' => 24,
                'code' => 'DST-2',
                'category' => 'Mandatory Training',
            ],
            'RAMP SAFETY AWARENESS' => [
                'is_mandatory' => true,
                'is_recurrent' => true,
                'validity_months' => null, // BAT One-time
                'aas_validity_months' => 24, // AAS 24 months recurrent
                'code' => 'RAMP',
                'category' => 'Mandatory Training',
            ],
            'RAMP SAFET AWARENESS' => [
                'is_mandatory' => true,
                'is_recurrent' => true,
                'validity_months' => null,
                'aas_validity_months' => 24,
                'code' => 'RAMP-2',
                'category' => 'Mandatory Training',
            ],
            'BASIC INDOCTRINATION' => [
                'is_mandatory' => true,
                'is_recurrent' => false,
                'validity_months' => null,
                'aas_validity_months' => null,
                'code' => 'BASIC-INDOCTRINATION',
                'category' => 'Mandatory Training',
            ],
            'BASIC AIRCRAFT EXTERIOR DAN INTERIOR CLEANING' => [
                'is_mandatory' => true,
                'is_recurrent' => false,
                'validity_months' => null,
                'aas_validity_months' => null,
                'code' => 'BASIC-CLEANING',
                'category' => 'Mandatory Training',
            ],
            'FIRE SAFETY MANAGEMENT TRAINING' => [
                'is_mandatory' => true,
                'is_recurrent' => false,
                'validity_months' => null,
                'aas_validity_months' => null,
                'code' => 'FIRE',
                'category' => 'Mandatory Training',
            ],
            'EWIS TRAINING' => [
                'is_mandatory' => false,
                'is_recurrent' => true,
                'validity_months' => 24,
                'aas_validity_months' => null,
                'code' => 'EWIS',
                'category' => 'Additional Training',
            ],
            'LEADERSHIP' => [
                'is_mandatory' => false,
                'is_recurrent' => false,
                'validity_months' => null,
                'aas_validity_months' => null,
                'code' => 'LEADERSHIP',
                'category' => 'Additional Training',
            ],
        ];

        foreach ($canonicalRules as $name => $rules) {
            $courses[$name] = array_merge($courses[$name] ?? ['name' => $name], $rules);
        }

        $existing = TrainingCourse::all()->keyBy('name');
        $usedCodes = TrainingCourse::whereNotNull('code')->pluck('code')->all();

        $created = 0;
        $updated = 0;

        foreach ($courses as $cName => $cInfo) {
            $model = $existing->get($cName);

            if (! $model) {
                // Check case-insensitive match
                $upper = strtoupper(trim($cName));
                $model = $existing->first(fn ($item) => strtoupper(trim((string) $item->name)) === $upper);
            }

            if ($model) {
                $dirty = false;
                if (isset($cInfo['category']) && $model->category !== $cInfo['category']) {
                    $model->category = $cInfo['category'];
                    $dirty = true;
                }
                if (isset($cInfo['is_mandatory']) && (bool) $model->is_mandatory !== (bool) $cInfo['is_mandatory']) {
                    $model->is_mandatory = $cInfo['is_mandatory'];
                    $dirty = true;
                }
                if (isset($cInfo['is_recurrent']) && (bool) $model->is_recurrent !== (bool) $cInfo['is_recurrent']) {
                    $model->is_recurrent = $cInfo['is_recurrent'];
                    $dirty = true;
                }
                if (array_key_exists('validity_months', $cInfo) && $model->validity_months !== $cInfo['validity_months']) {
                    $model->validity_months = $cInfo['validity_months'];
                    $dirty = true;
                }
                if (array_key_exists('aas_validity_months', $cInfo) && $model->aas_validity_months !== $cInfo['aas_validity_months']) {
                    $model->aas_validity_months = $cInfo['aas_validity_months'];
                    $dirty = true;
                }
                if ($dirty) {
                    $model->save();
                    $updated++;
                }
            } else {
                $code = $cInfo['code'] ?? strtoupper(Str::limit((string) preg_replace('/[^A-Z0-9]+/', '-', strtoupper($cName)), 24, ''));
                $code = trim($code, '-') ?: 'TRG';
                $origCode = $code;
                $seq = 2;
                while (in_array($code, $usedCodes, true)) {
                    $code = Str::limit($origCode, 26, '').'-'.$seq;
                    $seq++;
                }
                $usedCodes[] = $code;

                TrainingCourse::create([
                    'code' => $code,
                    'name' => $cName,
                    'category' => $cInfo['category'] ?? 'Additional Training',
                    'is_mandatory' => $cInfo['is_mandatory'] ?? false,
                    'is_recurrent' => $cInfo['is_recurrent'] ?? false,
                    'validity_months' => $cInfo['validity_months'] ?? null,
                    'aas_validity_months' => $cInfo['aas_validity_months'] ?? null,
                    'renewal_lead_months' => 3,
                    'typical_duration_days' => 2,
                    'default_batch_capacity' => 20,
                    'max_concurrent_per_station' => 2,
                    'min_station_active_pct' => 75,
                    'is_active' => true,
                ]);
                $created++;
            }
        }

        return [
            'synced' => count($courses),
            'created' => $created,
            'updated' => $updated,
        ];
    }

    /**
     * Ingest training qualifications from AIEC - Matrix, CBM - Matrix, and Sheet1.
     *
     * @return array<string, int>
     */
    public function syncEmployeeMatrices(string $masterFile): array
    {
        @ini_set('memory_limit', '1024M');
        @set_time_limit(300);

        $reader = IOFactory::createReaderForFile($masterFile);
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly(['AIEC - Matrix', 'CBM - Matrix', 'Sheet1']);
        $wb = $reader->load($masterFile);

        $employeeIdMap = [];
        $employeeCompanyMap = [];
        Employee::query()->get(['id', 'nik', 'company', 'directorate'])->each(function (Employee $emp) use (&$employeeIdMap, &$employeeCompanyMap): void {
            $nikKey = strtoupper(trim((string) $emp->nik));
            if ($nikKey === '') {
                return;
            }
            $employeeIdMap[$nikKey] = $emp->id;
            $normComp = $emp->resolvedCompany();
            if ($normComp !== null) {
                $employeeCompanyMap[$nikKey] = $normComp;
            }
        });

        $courseCatalog = TrainingCourse::all()->keyBy('name');

        $stats = [
            'sheets_processed' => 0,
            'employees_processed' => 0,
            'records_upserted' => 0,
            'histories_seeded' => 0,
        ];

        $targetSheets = ['AIEC - Matrix', 'CBM - Matrix', 'Sheet1'];
        $batch = [];
        $now = now();
        $today = today()->startOfDay();

        foreach ($targetSheets as $sheetName) {
            $sheet = $wb->getSheetByName($sheetName);
            if (! $sheet) {
                continue;
            }

            $stats['sheets_processed']++;
            $courseCols = $this->parseSheetCourseColumns($sheet);
            $startRow = ($sheetName === 'Sheet1') ? 4 : 5;
            $highestRow = $sheet->getHighestRow();

            for ($r = $startRow; $r <= $highestRow; $r++) {
                $nikRaw = $sheet->getCell([3, $r])->getValue();
                $nik = $this->normalizeId($nikRaw);
                $nama = trim((string) $sheet->getCell([2, $r])->getValue());

                if (! $nik || $nama === '') {
                    continue;
                }

                $stats['employees_processed']++;
                $employeeId = $employeeIdMap[$nik] ?? null;
                $jabatan = trim((string) $sheet->getCell([4, $r])->getValue()) ?: null;
                $station = strtoupper(trim((string) $sheet->getCell([5, $r])->getValue())) ?: null;
                $rawCompany = trim((string) $sheet->getCell([6, $r])->getValue());
                $company = TrainingCourse::normalizeCompanyCode($rawCompany) ?? ($employeeCompanyMap[$nik] ?? null);

                // Update employee company if empty
                if ($employeeId !== null && $company !== null && ! isset($employeeCompanyMap[$nik])) {
                    Employee::where('id', $employeeId)->where(function ($q): void {
                        $q->whereNull('company')->orWhere('company', '');
                    })->update(['company' => $company]);
                    $employeeCompanyMap[$nik] = $company;
                }

                foreach ($courseCols as $cName => $cols) {
                    $courseModel = $courseCatalog->get($cName)
                        ?? $courseCatalog->first(fn ($m) => strtoupper(trim((string) $m->name)) === strtoupper(trim($cName)));

                    $courseDate = $cols['course_date_col'] ? $this->parseDate($sheet->getCell([$cols['course_date_col'], $r])->getValue()) : null;
                    $lastRec = $cols['last_rec_col'] ? $this->parseDate($sheet->getCell([$cols['last_rec_col'], $r])->getValue()) : null;
                    $expRec = $cols['exp_rec_col'] ? $this->parseDate($sheet->getCell([$cols['exp_rec_col'], $r])->getValue()) : null;
                    $recDate = $cols['rec_date_col'] ? $this->parseDate($sheet->getCell([$cols['rec_date_col'], $r])->getValue()) : null;
                    $effectiveLastRec = $lastRec ?? $recDate;

                    $rawCell = $cols['course_date_col'] ? trim((string) $sheet->getCell([$cols['course_date_col'], $r])->getValue()) : '';

                    // Compute expiry if missing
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
                            $leadMonths = max(1, (int) ($courseModel?->renewal_lead_months ?: 3));
                            $targetNext = Carbon::parse($expRec)->subMonthsNoOverflow($leadMonths)->toDateString();
                        } catch (\Throwable) {
                            $targetNext = null;
                        }
                    }

                    $hasTaken = ($courseDate !== null) || ($lastRec !== null) || ($expRec !== null) || in_array(strtoupper($rawCell), ['X', 'V', 'CHECK', 'YA'], true);

                    if (! $hasTaken) {
                        continue;
                    }

                    $status = 'valid';
                    if ($expRec) {
                        $expCarbon = Carbon::parse($expRec)->startOfDay();
                        if ($expCarbon->lt($today)) {
                            $status = 'expired';
                        } elseif ($expCarbon->lte($today->copy()->addMonthsNoOverflow(3))) {
                            $status = 'expiring_soon';
                        } else {
                            $status = 'valid';
                        }
                    }

                    $batch[] = [
                        'employee_id' => $employeeId,
                        'employee_nik' => $nik,
                        'employee_name' => $nama,
                        'station' => $station,
                        'job_title' => $jabatan,
                        'company' => $company,
                        'category' => $cols['category'] ?? ($courseModel?->category ?: 'Mandatory Training'),
                        'training_course_id' => $courseModel?->id,
                        'course_name' => $courseModel?->name ?: $cName,
                        'phase' => $phase,
                        'completion_count' => $completionCount,
                        'course_date' => $courseDate,
                        'last_recurrent_date' => $effectiveLastRec,
                        'expiry_date' => $expRec,
                        'target_next_date' => $targetNext,
                        'status' => $status,
                        'schedule_status' => null,
                        'raw_value' => $rawCell !== '' ? substr($rawCell, 0, 100) : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    if (count($batch) >= 400) {
                        $this->flushBatch($batch);
                        $stats['records_upserted'] += count($batch);
                        $batch = [];
                    }
                }
            }
        }

        if (! empty($batch)) {
            $this->flushBatch($batch);
            $stats['records_upserted'] += count($batch);
            $batch = [];
        }

        $stats['histories_seeded'] = $this->seedHistories();

        return $stats;
    }

    /**
     * Compute annual expiration forecast (years 2024 to 2030) per course and division.
     *
     * @return array{
     *     years: array<int, int>,
     *     courses: array<string, array<string, mixed>>,
     *     totals: array<int, array<string, int>>
     * }
     */
    public function getAnnualExpiryForecast(): array
    {
        $years = [2024, 2025, 2026, 2027, 2028, 2029, 2030];
        $divisions = ['CBM', 'AIEC_BAT', 'AIEC'];

        $keyCourses = [
            'HUMAN FACTOR' => ['INTIAL HUMAN FACTORS', 'HUMAN FACTOR'],
            'SAFETY MANAGEMENT SYSTEM (SMS)' => ['SAFETY MANAGEMENT SAFETY', 'SMS'],
            'DANGEROUS GOODS AWARENESS' => ['DANGEROUS GOODS AWARENESS', 'DG'],
            'DUTY SECURITY TRAINING (DST)' => ['DUTY SECURITYTRAINING (DST)', 'DUTY SCURITY TRAINING (DST)', 'DST'],
            'RAMP SAFETY AWARENESS' => ['RAMP SAFETY AWARENESS', 'RAMP SAFET AWARENESS', 'RAMP'],
        ];

        $report = [];
        $totals = [];
        foreach ($years as $yr) {
            foreach ($divisions as $div) {
                $totals[$yr][$div] = 0;
            }
        }

        foreach ($keyCourses as $label => $patterns) {
            $report[$label] = [
                'name' => $label,
                'forecast' => [],
            ];

            foreach ($years as $yr) {
                $start = "{$yr}-01-01";
                $end = "{$yr}-12-31";

                $q = DB::table('employee_trainings as et')
                    ->leftJoin('employees as e', 'e.id', '=', 'et.employee_id')
                    ->whereNotNull('et.expiry_date')
                    ->whereBetween('et.expiry_date', [$start, $end])
                    ->where(function ($sub) use ($patterns) {
                        foreach ($patterns as $p) {
                            $sub->orWhere('et.course_name', 'like', "%{$p}%");
                        }
                    });

                // Division breakdown
                $cbmCount = (clone $q)->where(function ($divSub) {
                    $divSub->where('et.company', 'BAT')
                        ->orWhere('e.company', 'BAT')
                        ->orWhere('e.directorate', 'BAT');
                })->where('et.job_title', 'like', '%CBM%')->count();

                $aiecBatCount = (clone $q)->where(function ($divSub) {
                    $divSub->where('et.company', 'BAT')
                        ->orWhere('e.company', 'BAT')
                        ->orWhere('e.directorate', 'BAT');
                })->where('et.job_title', 'not like', '%CBM%')->count();

                $aiecAasCount = (clone $q)->where(function ($divSub) {
                    $divSub->where('et.company', 'AAS')
                        ->orWhere('e.company', 'AAS')
                        ->orWhere('e.directorate', 'AAS');
                })->count();

                $report[$label]['forecast'][$yr] = [
                    'CBM' => $cbmCount,
                    'AIEC_BAT' => $aiecBatCount,
                    'AIEC' => $aiecAasCount,
                    'TOTAL' => $cbmCount + $aiecBatCount + $aiecAasCount,
                ];

                $totals[$yr]['CBM'] += $cbmCount;
                $totals[$yr]['AIEC_BAT'] += $aiecBatCount;
                $totals[$yr]['AIEC'] += $aiecAasCount;
            }
        }

        return [
            'years' => $years,
            'courses' => $report,
            'totals' => $totals,
        ];
    }

    /**
     * Get CBM 2027 planned batch recap per month from CBM_Training_Plan_2027.xlsx.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPlan2027Recap(string $planFile): array
    {
        $reader = IOFactory::createReaderForFile($planFile);
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly(['CBM - Plan Rekap']);
        $wb = $reader->load($planFile);
        $s = $wb->getSheetByName('CBM - Plan Rekap');

        if (! $s) {
            return [];
        }

        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $rows = [];

        for ($r = 5; $r <= 21; $r++) {
            $name = trim((string) $s->getCell('A'.$r)->getValue());
            if ($name === '') {
                continue;
            }

            $monthly = [];
            $colLetter = 'B';
            for ($m = 0; $m < 12; $m++) {
                $val = (int) $s->getCell($colLetter.$r)->getCalculatedValue();
                $monthly[$months[$m]] = $val;
                $colLetter++;
            }

            $totalPlan = (int) $s->getCell('O'.$r)->getCalculatedValue();
            $target = (int) $s->getCell('P'.$r)->getCalculatedValue();

            $rows[] = [
                'course' => $name,
                'monthly' => $monthly,
                'total_plan' => $totalPlan,
                'target' => $target,
            ];
        }

        return $rows;
    }

    private function flushBatch(array $batch): void
    {
        DB::transaction(function () use ($batch): void {
            DB::table('employee_trainings')->upsert(
                $batch,
                ['employee_nik', 'course_name'],
                ['employee_id', 'employee_name', 'station', 'job_title', 'company', 'category', 'training_course_id', 'phase', 'completion_count', 'course_date', 'last_recurrent_date', 'expiry_date', 'target_next_date', 'status', 'schedule_status', 'raw_value', 'updated_at']
            );
        });
    }

    private function seedHistories(): int
    {
        $existing = EmployeeTrainingHistory::pluck('employee_training_id')->flip()->all();
        $batch = [];
        $count = 0;
        $now = now();

        EmployeeTraining::query()
            ->where(function ($q): void {
                $q->whereNotNull('course_date')->orWhereNotNull('last_recurrent_date');
            })
            ->chunkById(500, function ($rows) use (&$existing, &$batch, &$count, $now): void {
                foreach ($rows as $row) {
                    if (isset($existing[$row->id])) {
                        continue;
                    }
                    $cStr = $row->course_date?->toDateString();
                    $rStr = $row->last_recurrent_date?->toDateString();
                    $eStr = $row->expiry_date?->toDateString();
                    $isRec = $rStr !== null && $cStr !== null && $rStr > $cStr;

                    if ($cStr !== null) {
                        $batch[] = [
                            'employee_training_id' => $row->id,
                            'employee_id' => $row->employee_id,
                            'employee_nik' => $row->employee_nik,
                            'training_course_id' => $row->training_course_id,
                            'company' => $row->company,
                            'course_name' => $row->course_name,
                            'phase' => EmployeeTraining::PHASE_INITIAL,
                            'sequence_no' => 1,
                            'completed_at' => $cStr,
                            'expiry_date' => $isRec ? null : $eStr,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                    if ($isRec || ($cStr === null && $rStr !== null)) {
                        $batch[] = [
                            'employee_training_id' => $row->id,
                            'employee_id' => $row->employee_id,
                            'employee_nik' => $row->employee_nik,
                            'training_course_id' => $row->training_course_id,
                            'company' => $row->company,
                            'course_name' => $row->course_name,
                            'phase' => $isRec ? EmployeeTraining::PHASE_RECURRENT : EmployeeTraining::PHASE_INITIAL,
                            'sequence_no' => $isRec ? 2 : 1,
                            'completed_at' => $rStr,
                            'expiry_date' => $eStr,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if (count($batch) >= 400) {
                        EmployeeTrainingHistory::insert($batch);
                        $count += count($batch);
                        $batch = [];
                    }
                }
            });

        if (! empty($batch)) {
            EmployeeTrainingHistory::insert($batch);
            $count += count($batch);
        }

        return $count;
    }

    private function parseSheetCourseColumns(Worksheet $sheet): array
    {
        $maxCol = Coordinate::columnIndexFromString($sheet->getHighestColumn());
        $courses = [];
        $currentCat = 'Mandatory Training';
        $currentCourse = '';

        $isSheet1 = ($sheet->getTitle() === 'Sheet1');
        $headerRow = $isSheet1 ? 1 : 2;
        $subHeaderRow = $isSheet1 ? 3 : 4;

        for ($c = 7; $c <= $maxCol; $c++) {
            $catCell = $sheet->getCell([$c, 1])->getValue();
            if ($catCell && ! str_starts_with(trim((string) $catCell), '=')) {
                $currentCat = $this->normalizeCategory((string) $catCell);
            }

            $nameCell = $sheet->getCell([$c, $headerRow])->getValue();
            if ($nameCell && ! str_starts_with(trim((string) $nameCell), '=')) {
                $currentCourse = trim(preg_replace('/\s+/', ' ', (string) $nameCell));
                $currentCourse = trim(preg_replace('/\s*\(valid\s+\d+\s+th\)/i', '', $currentCourse));
            }

            $sub = strtoupper(trim((string) $sheet->getCell([$c, $subHeaderRow])->getValue()));

            if ($currentCourse === '') {
                continue;
            }

            if (! isset($courses[$currentCourse])) {
                $courses[$currentCourse] = [
                    'name' => $currentCourse,
                    'category' => $currentCat,
                    'course_date_col' => null,
                    'last_rec_col' => null,
                    'exp_rec_col' => null,
                    'rec_date_col' => null,
                ];
            }

            if (str_contains($sub, 'LAST REC')) {
                $courses[$currentCourse]['last_rec_col'] = $c;
            } elseif (str_contains($sub, 'EXPIRE') || str_contains($sub, 'EXP REC')) {
                $courses[$currentCourse]['exp_rec_col'] = $c;
            } elseif (str_contains($sub, 'REC COURSE') || str_contains($sub, 'REC .COURSE')) {
                $courses[$currentCourse]['rec_date_col'] = $c;
            } elseif (str_contains($sub, 'COURSE DATE') || str_contains($sub, 'LAST COURSE')) {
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

    private function normalizeCategory(string $cat): string
    {
        $u = strtoupper(trim($cat));
        if (str_contains($u, 'MANDATORY')) {
            return 'Mandatory Training';
        }
        if (str_contains($u, 'TYPE RATING')) {
            return 'Type Rating & Systems';
        }
        if (str_contains($u, 'ADDITONAL') || str_contains($u, 'ADDITIONAL')) {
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
