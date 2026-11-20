<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Models\Division;
use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\TrainingCourse;
use App\Services\Training\AiecCbmMasterTrainingSync;
use App\Services\Training\TrainingPredictionService;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class TrainingExport implements Export, WithMultipleSheets
{
    public function __construct(
        protected string $search = '',
        protected string $stationFilter = '',
        protected string $companyFilter = '',
        protected string $categoryFilter = '',
        protected string $statusFilter = '',
        protected string $courseFilter = '',
        protected string $divisionFilter = '',
        protected string $urgencyFilter = '',
        protected ?int $allowedDivisionId = null,
        protected string $phaseFilter = '',
    ) {}

    public function sheets(): array
    {
        @ini_set('memory_limit', '1024M');

        $hasUnlinked = DB::table('employee_trainings')->whereNull('employee_id')->exists();
        $sepEmps = Employee::query()->separated()->get(['id', 'nik']);
        $sepIds = $sepEmps->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $sepNiks = $sepEmps->pluck('nik')->map(static fn ($n): string => strtoupper(trim((string) $n)))->filter()->unique()->values()->all();

        $query = EmployeeTraining::query();

        if ($sepIds !== []) {
            if (! $hasUnlinked) {
                foreach (array_chunk($sepIds, 450) as $chunk) {
                    $query->whereNotIn('employee_id', $chunk);
                }
            } else {
                $query->where(function ($sub) use ($sepIds, $sepNiks): void {
                    $sub->where(function ($linked) use ($sepIds): void {
                        $linked->whereNotNull('employee_id');
                        foreach (array_chunk($sepIds, 450) as $chunk) {
                            $linked->whereNotIn('employee_id', $chunk);
                        }
                    })->orWhere(function ($unlinked) use ($sepNiks): void {
                        $unlinked->whereNull('employee_id');
                        foreach (array_chunk($sepNiks, 450) as $chunk) {
                            $unlinked->whereNotIn(DB::raw('UPPER(TRIM(employee_nik))'), $chunk);
                        }
                    });
                });
            }
        }

        if ($this->allowedDivisionId !== null) {
            $scopedDivId = $this->allowedDivisionId;
            $divEmps = Employee::query()->where('division_id', $scopedDivId)->get(['id', 'nik']);
            $divIds = $divEmps->pluck('id')->map(static fn ($id): int => (int) $id)->all();
            $divNiks = $divEmps->pluck('nik')->map(static fn ($n): string => strtoupper(trim((string) $n)))->filter()->unique()->values()->all();

            if ($divIds === []) {
                $query->whereRaw('1 = 0');
            } elseif (! $hasUnlinked) {
                $query->where(function ($sub) use ($divIds): void {
                    foreach (array_chunk($divIds, 450) as $chunk) {
                        $sub->orWhereIn('employee_id', $chunk);
                    }
                });
            } else {
                $query->where(function ($sub) use ($divIds, $divNiks): void {
                    foreach (array_chunk($divIds, 450) as $chunk) {
                        $sub->orWhereIn('employee_id', $chunk);
                    }
                    if ($divNiks !== []) {
                        $sub->orWhere(function ($u) use ($divNiks): void {
                            $u->whereNull('employee_id')->where(function ($ng) use ($divNiks): void {
                                foreach (array_chunk($divNiks, 450) as $chunk) {
                                    $ng->orWhereIn(DB::raw('UPPER(TRIM(employee_nik))'), $chunk);
                                }
                            });
                        });
                    }
                });
            }
        }

        if ($this->search !== '') {
            $query->where(function ($q): void {
                $q->where('employee_name', 'like', "%{$this->search}%")
                    ->orWhere('employee_nik', 'like', "%{$this->search}%")
                    ->orWhere('job_title', 'like', "%{$this->search}%")
                    ->orWhere('course_name', 'like', "%{$this->search}%");
            });
        }

        if ($this->stationFilter !== '') {
            $query->whereRaw('UPPER(station) = ?', [strtoupper(trim($this->stationFilter))]);
        }

        if ($this->companyFilter !== '') {
            $cmp = TrainingCourse::normalizeCompanyCode($this->companyFilter) ?? strtoupper(trim($this->companyFilter));
            $query->where(function ($q) use ($cmp): void {
                $q->whereRaw("UPPER(TRIM(COALESCE(company, ''))) = ?", [$cmp])
                    ->orWhere(function ($sub) use ($cmp): void {
                        $sub->where(function ($blank): void {
                            $blank->whereNull('company')->orWhere('company', '');
                        })->whereHas('employee', function ($empQ) use ($cmp): void {
                            $empQ->whereRaw("UPPER(TRIM(COALESCE(company, directorate, ''))) = ?", [$cmp]);
                        });
                    });
            });
        }

        if ($this->categoryFilter !== '') {
            $query->where('category', $this->categoryFilter);
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->courseFilter !== '') {
            $query->where('course_name', $this->courseFilter);
        }

        if ($this->phaseFilter !== '') {
            if (strcasecmp($this->phaseFilter, EmployeeTraining::PHASE_RECURRENT) === 0) {
                $query->where(function ($q): void {
                    $q->where('phase', EmployeeTraining::PHASE_RECURRENT)
                        ->orWhere('completion_count', '>=', 2);
                });
            } elseif (strcasecmp($this->phaseFilter, EmployeeTraining::PHASE_INITIAL) === 0) {
                $query->where(function ($q): void {
                    $q->whereNull('phase')
                        ->orWhere('phase', EmployeeTraining::PHASE_INITIAL);
                })->where('completion_count', '<', 2);
            }
        }

        $effectiveDivision = $this->allowedDivisionId !== null
            ? (string) $this->allowedDivisionId
            : $this->divisionFilter;

        if ($effectiveDivision !== '' && $this->allowedDivisionId === null) {
            $query->whereHas('employee', fn ($q) => $q->where('division_id', $effectiveDivision));
        }

        if ($this->urgencyFilter !== '') {
            $todayStr = today()->toDateString();
            $d30Str = today()->addMonthsNoOverflow(1)->toDateString();
            $d60Str = today()->addMonthsNoOverflow(2)->toDateString();
            $d90Str = today()->addMonthsNoOverflow(3)->toDateString();

            match ($this->urgencyFilter) {
                'expired' => $query->whereNotNull('expiry_date')->whereDate('expiry_date', '<', $todayStr),
                'critical' => $query->whereNotNull('expiry_date')->whereDate('expiry_date', '>=', $todayStr)->whereDate('expiry_date', '<=', $d30Str),
                'attention' => $query->whereNotNull('expiry_date')->whereDate('expiry_date', '>', $d30Str)->whereDate('expiry_date', '<=', $d60Str),
                'early_notice' => $query->whereNotNull('expiry_date')->whereDate('expiry_date', '>', $d60Str)->whereDate('expiry_date', '<=', $d90Str),
                'urgent' => $query->whereNotNull('expiry_date')->whereDate('expiry_date', '<=', $d90Str),
                default => null,
            };
        }

        $records = $query->select([
            'id',
            'employee_id',
            'employee_nik',
            'employee_name',
            'station',
            'job_title',
            'company',
            'category',
            'course_name',
            'phase',
            'completion_count',
            'course_date',
            'last_recurrent_date',
            'expiry_date',
            'target_next_date',
            'status',
            'schedule_status',
            'raw_value',
        ])->orderBy('station')->orderBy('employee_name')->orderBy('course_name')->toBase()->get();

        $empLookup = Employee::query()
            ->with(['division:id,name', 'position:id,name'])
            ->get(['id', 'nik', 'division_id', 'position_id', 'job_title', 'company', 'directorate']);
        $empById = $empLookup->keyBy('id');
        $empByNik = [];
        foreach ($empLookup as $empRow) {
            $k = strtoupper(trim((string) $empRow->nik));
            if ($k !== '' && ! isset($empByNik[$k])) {
                $empByNik[$k] = $empRow;
            }
        }
        unset($empLookup);

        $now = now()->startOfDay();
        $todayStr = $now->toDateString();
        $todayTs = strtotime($todayStr);
        $critStr = $now->copy()->addMonthsNoOverflow((int) config('hr.training.red', 1))->toDateString();
        $attStr = $now->copy()->addMonthsNoOverflow((int) config('hr.training.yellow', 2))->toDateString();
        $earlyStr = $now->copy()->addMonthsNoOverflow((int) config('hr.training.early', 3))->toDateString();

        $mapped = $records->map(function (object $t) use ($todayStr, $todayTs, $critStr, $attStr, $earlyStr, $empById, $empByNik): array {
            $nikKey = strtoupper(trim((string) $t->employee_nik));
            $emp = ($t->employee_id ? ($empById[$t->employee_id] ?? null) : null) ?? ($empByNik[$nikKey] ?? null);
            $division = $emp?->division?->name ?? '-';
            $jobTitle = $t->job_title ?: ($emp?->job_title ?: ($emp?->position?->name ?? '-'));

            $courseDate = $t->course_date ? substr((string) $t->course_date, 0, 10) : '-';
            $lastRecDate = $t->last_recurrent_date ? substr((string) $t->last_recurrent_date, 0, 10) : '-';
            $expDate = $t->expiry_date ? substr((string) $t->expiry_date, 0, 10) : '-';
            $targetDate = $t->target_next_date ? substr((string) $t->target_next_date, 0, 10) : '-';

            $daysLeft = null;
            $tierLabel = '-';
            if ($expDate !== '-' && strlen($expDate) === 10) {
                $expTs = strtotime($expDate);
                if ($expTs !== false && $todayTs !== false) {
                    $daysLeft = (int) round(($expTs - $todayTs) / 86400);
                }
                if ($expDate < $todayStr) {
                    $tierLabel = 'Expired';
                } elseif ($expDate <= $critStr) {
                    $tierLabel = 'Critical (<= 1 Mo)';
                } elseif ($expDate <= $attStr) {
                    $tierLabel = 'Need Attention (2-1 Mo)';
                } elseif ($expDate <= $earlyStr) {
                    $tierLabel = 'Early Notice (3-2 Mo)';
                } else {
                    $tierLabel = 'Safe (> 3 Mo)';
                }
            }

            $phaseLabel = (strcasecmp((string) $t->phase, EmployeeTraining::PHASE_RECURRENT) === 0 || (int) $t->completion_count >= 2)
                ? EmployeeTraining::PHASE_RECURRENT
                : EmployeeTraining::PHASE_INITIAL;

            return [
                'nik' => $t->employee_nik,
                'name' => $t->employee_name,
                'division' => $division ?: '-',
                'station' => $t->station ?: '-',
                'job_title' => $jobTitle ?: '-',
                'company' => $t->company ?: ($emp?->resolvedCompany() ?: '-'),
                'category' => $t->category,
                'course_name' => $t->course_name,
                'phase' => $phaseLabel,
                'completion_count' => max(1, (int) $t->completion_count),
                'course_date' => $courseDate,
                'last_recurrent_date' => $lastRecDate,
                'expiry_date' => $expDate,
                'target_next_date' => $targetDate,
                'tier' => $tierLabel,
                'status' => match ($t->status) {
                    'valid' => 'Valid',
                    'expiring_soon' => 'Expiring Soon',
                    'expired' => 'Expired',
                    'scheduled' => 'Scheduled',
                    'unscheduled' => 'Unscheduled',
                    default => ucfirst((string) $t->status),
                },
                'schedule_status' => $t->schedule_status ?: '-',
                'days_left' => $daysLeft !== null ? $daysLeft : '-',
                'raw_value' => $t->raw_value ?: '-',
            ];
        });

        // 1. Pivot Station vs Status
        $matrixStation = PivotBuilder::matrix(
            $mapped,
            'station',
            'status',
            null,
            'count',
            ['Valid', 'Expiring Soon', 'Expired', 'Scheduled', 'Unscheduled'],
            'Station',
            '1. Training Compliance by Station (All Stations)'
        );

        // 2. Pivot Category vs Status
        $matrixCategory = PivotBuilder::matrix(
            $mapped,
            'category',
            'status',
            null,
            'count',
            ['Valid', 'Expiring Soon', 'Expired', 'Scheduled', 'Unscheduled'],
            'Training Category',
            '2. Training Compliance by Category'
        );

        // 3. 5-Tier Attention Summary
        $summaryRows = [
            ['Expired (< 0 Days)', $mapped->where('tier', 'Expired')->count(), 'Qualification has expired; prioritize immediate refresher slot'],
            ['Critical (<= 1 Month)', $mapped->where('tier', 'Critical (<= 1 Mo)')->count(), 'Must enroll and lock roster TR slot immediately'],
            ['Need Attention (2–1 Months)', $mapped->where('tier', 'Need Attention (2-1 Mo)')->count(), 'Confirm batch seat and assign station wave'],
            ['Early Notice (3–2 Months)', $mapped->where('tier', 'Early Notice (3-2 Mo)')->count(), 'Early renewal notice window for batch planning'],
            ['Safe / Compliant (> 3 Months)', $mapped->where('tier', 'Safe (> 3 Mo)')->count(), 'Valid qualification beyond the 3-month notice horizon'],
            ['Scheduled (TR Queue)', $records->where('status', 'scheduled')->count(), 'Currently assigned to an active schedule'],
            ['Unscheduled (Waiting Queue)', $records->where('status', 'unscheduled')->count(), 'Awaiting training batch assignment'],
        ];

        $phaseRows = [
            ['Initial (First Completion)', $mapped->where('phase', EmployeeTraining::PHASE_INITIAL)->count(), 'First-time course completion'],
            ['Recurrent (2nd+ Cycle)', $mapped->where('phase', EmployeeTraining::PHASE_RECURRENT)->count(), 'Renewed after Initial completion'],
        ];

        $tables = [
            $matrixStation,
            $matrixCategory,
            [
                'title' => '3. 5-Tier Renewal Attention Summary (3–2–1 Months)',
                'headers' => ['Attention Tier', 'Record Count', 'Operational Action'],
                'rows' => $summaryRows,
            ],
            [
                'title' => '4. Training Phase Summary (Initial vs Recurrent)',
                'headers' => ['Phase', 'Record Count', 'Description'],
                'rows' => $phaseRows,
            ],
        ];

        $totalRecords = $records->count();
        $uniquePersonnel = $records->pluck('employee_nik')->unique()->count();
        unset($records, $empById, $empByNik);

        $metadata = [
            'Total Training Records' => (string) $totalRecords,
            'Unique Personnel' => (string) $uniquePersonnel,
            'Station Filter' => $this->stationFilter ?: 'All Stations',
            'Division Filter' => $effectiveDivision !== '' ? (Division::find($effectiveDivision)?->name ?: $effectiveDivision) : 'All Divisions',
            'Company Filter' => $this->companyFilter ?: 'All Companies',
            'Category Filter' => $this->categoryFilter ?: 'All Categories',
            'Phase Filter' => $this->phaseFilter ?: 'All Phases',
            'Status Filter' => $this->statusFilter ?: 'All Statuses',
            'Urgency Filter' => $this->urgencyFilter !== '' ? ucwords(str_replace('_', ' ', $this->urgencyFilter)) : 'All Urgency Tiers',
            'Exported At' => now()->format('d M Y H:i'),
        ];

        $sheets = [
            new PivotRekapSheet('Summary Pivot', 'ALL-STATION TRAINING COMPLIANCE & FORECAST REPORT', $metadata, $tables),
        ];

        // Sheet 2: Detail Training Data
        $detailHeadings = [
            'ID',
            'Employee Name',
            'Division',
            'Station',
            'Job Title',
            'Company',
            'Category',
            'Training Course',
            'Course Date',
            'Last Recurrent',
            'Expiry Date',
            'Target Renewal (-3 Mo)',
            'Attention Tier',
            'Status',
            'Schedule Status',
            'Notes / Raw',
        ];

        $detailCollection = $mapped->map(fn (array $r): array => [
            $r['nik'],
            $r['name'],
            $r['division'],
            $r['station'],
            $r['job_title'],
            $r['company'],
            $r['category'],
            $r['course_name'],
            $r['course_date'],
            $r['last_recurrent_date'],
            $r['expiry_date'],
            $r['target_next_date'],
            $r['tier'],
            $r['status'],
            $r['schedule_status'],
            $r['raw_value'],
        ]);

        $sheets[] = new DetailDataSheet('Training Matrix Data', $detailHeadings, $detailCollection);

        // Sheet 3: Recurrent & 3-2-1 Month Expiry Watchlist
        $recurrentMapped = $mapped->filter(fn (array $r): bool => $r['expiry_date'] !== '-' || in_array($r['status'], ['Expiring Soon', 'Expired'], true));

        $recurrentHeadings = [
            'ID',
            'Employee Name',
            'Division',
            'Station',
            'Job Title',
            'Company',
            'Training Course',
            'Last Recurrent',
            'Expiry Date',
            'Target Renewal',
            'Days Left',
            'Attention Tier',
            'Status',
            'Schedule Status',
        ];

        $recurrentCollection = $recurrentMapped->map(fn (array $r): array => [
            $r['nik'],
            $r['name'],
            $r['division'],
            $r['station'],
            $r['job_title'],
            $r['company'],
            $r['course_name'],
            $r['last_recurrent_date'],
            $r['expiry_date'],
            $r['target_next_date'],
            $r['days_left'],
            $r['tier'],
            $r['status'],
            $r['schedule_status'],
        ]);

        $sheets[] = new DetailDataSheet('Recurrent Expiry (HF & SMS)', $recurrentHeadings, $recurrentCollection);
        unset($mapped, $recurrentMapped);

        // Sheet 4: Training Types & Predicted Batch Forecast
        $catalog = app(TrainingPredictionService::class)->courseCatalogSummary(
            $this->stationFilter,
            '',
            $this->categoryFilter,
            $effectiveDivision
        );

        $catalogHeadings = [
            'Code',
            'Training Course',
            'Category',
            'Recurrent',
            'Validity (Mo)',
            'Lead Notice (Mo)',
            'Holders',
            'Expired',
            'Critical (<=1m)',
            'Attention (2-1m)',
            'Early Notice (3-2m)',
            'Compliance %',
            'Predicted Next Batch',
            'Prediction Reason',
            'Max/Station/Day',
        ];

        $catalogRows = $catalog->map(fn (array $c): array => [
            $c['code'] ?: '-',
            $c['name'],
            $c['category'],
            $c['is_recurrent'] ? 'Yes' : 'No',
            ($c['aas_validity_months'] && $c['aas_validity_months'] !== $c['validity_months'])
                ? 'BAT '.($c['validity_months'] ?: '-').' / AAS '.$c['aas_validity_months']
                : ($c['validity_months'] ?: '-'),
            $c['renewal_lead_months'],
            $c['total_holders'],
            $c['expired_count'],
            $c['critical_count'],
            $c['attention_count'],
            $c['early_notice_count'],
            $c['compliance_pct'].'%',
            $c['predicted_window_label'],
            $c['predicted_reason'],
            $c['max_concurrent_per_station'],
        ]);

        $sheets[] = new DetailDataSheet('Training Types & Forecast', $catalogHeadings, $catalogRows);

        // Sheet 5: Annual Expiry Forecast (2024-2030)
        $syncService = app(AiecCbmMasterTrainingSync::class);
        $annualData = $syncService->getAnnualExpiryForecast();

        $forecastHeadings = [
            'TRAINING COURSE',
            'DIVISION / ENTITY',
            '2024',
            '2025',
            '2026',
            '2027',
            '2028',
            '2029',
            '2030',
            'TOTAL (2024-2030)',
        ];

        $forecastRows = collect();
        foreach ($annualData['courses'] as $courseName => $cData) {
            $cbmRow = [$courseName, 'CBM'];
            $aiecBatRow = [$courseName, 'AIEC BAT'];
            $aiecAasRow = [$courseName, 'AIEC AAS'];
            $subtotalRow = [$courseName, 'SUBTOTAL'];

            $cbmTot = 0;
            $aiecBatTot = 0;
            $aiecAasTot = 0;
            $subTot = 0;

            foreach ($annualData['years'] as $yr) {
                $f = $cData['forecast'][$yr] ?? ['CBM' => 0, 'AIEC_BAT' => 0, 'AIEC' => 0, 'TOTAL' => 0];
                $cbmRow[] = $f['CBM'];
                $aiecBatRow[] = $f['AIEC_BAT'];
                $aiecAasRow[] = $f['AIEC'];
                $subtotalRow[] = $f['TOTAL'];

                $cbmTot += $f['CBM'];
                $aiecBatTot += $f['AIEC_BAT'];
                $aiecAasTot += $f['AIEC'];
                $subTot += $f['TOTAL'];
            }

            $cbmRow[] = $cbmTot;
            $aiecBatRow[] = $aiecBatTot;
            $aiecAasRow[] = $aiecAasTot;
            $subtotalRow[] = $subTot;

            $forecastRows->push($cbmRow);
            $forecastRows->push($aiecBatRow);
            $forecastRows->push($aiecAasRow);
            $forecastRows->push($subtotalRow);
        }

        // Grand totals
        $totCbmRow = ['GRAND TOTAL', 'CBM'];
        $totAiecBatRow = ['GRAND TOTAL', 'AIEC BAT'];
        $totAiecAasRow = ['GRAND TOTAL', 'AIEC AAS'];
        $totGrandRow = ['GRAND TOTAL', 'ALL DIVISIONS'];

        $gCbm = 0;
        $gBat = 0;
        $gAas = 0;
        $gAll = 0;
        foreach ($annualData['years'] as $yr) {
            $t = $annualData['totals'][$yr] ?? ['CBM' => 0, 'AIEC_BAT' => 0, 'AIEC' => 0];
            $yAll = $t['CBM'] + $t['AIEC_BAT'] + $t['AIEC'];
            $totCbmRow[] = $t['CBM'];
            $totAiecBatRow[] = $t['AIEC_BAT'];
            $totAiecAasRow[] = $t['AIEC'];
            $totGrandRow[] = $yAll;

            $gCbm += $t['CBM'];
            $gBat += $t['AIEC_BAT'];
            $gAas += $t['AIEC'];
            $gAll += $yAll;
        }
        $totCbmRow[] = $gCbm;
        $totAiecBatRow[] = $gBat;
        $totAiecAasRow[] = $gAas;
        $totGrandRow[] = $gAll;

        $forecastRows->push($totCbmRow);
        $forecastRows->push($totAiecBatRow);
        $forecastRows->push($totAiecAasRow);
        $forecastRows->push($totGrandRow);

        $sheets[] = new DetailDataSheet('Annual Forecast (2024-2030)', $forecastHeadings, $forecastRows);

        // Sheet 6: CBM Training Plan 2027 Recap
        $planPath = AiecCbmMasterTrainingSync::PLAN_2027_PATH;
        $planData = file_exists($planPath) ? $syncService->getPlan2027Recap($planPath) : [];

        if (! empty($planData)) {
            $planHeadings = [
                'TRAINING COURSE',
                'Jan',
                'Feb',
                'Mar',
                'Apr',
                'Mei',
                'Jun',
                'Jul',
                'Agu',
                'Sep',
                'Okt',
                'Nov',
                'Des',
                'TARGET 2027',
                'PLAN BATCHES',
            ];
            $planRows = collect();
            foreach ($planData as $p) {
                $m = $p['monthly'] ?? [];
                $planRows->push([
                    $p['course'] ?? $p['name'] ?? '',
                    $m['Jan'] ?? 0,
                    $m['Feb'] ?? 0,
                    $m['Mar'] ?? 0,
                    $m['Apr'] ?? 0,
                    $m['Mei'] ?? 0,
                    $m['Jun'] ?? 0,
                    $m['Jul'] ?? 0,
                    $m['Agu'] ?? 0,
                    $m['Sep'] ?? 0,
                    $m['Okt'] ?? 0,
                    $m['Nov'] ?? 0,
                    $m['Des'] ?? 0,
                    $p['target'] ?? $p['total'] ?? 0,
                    $p['total_plan'] ?? $p['plan_batch'] ?? 0,
                ]);
            }
            $sheets[] = new DetailDataSheet('CBM Training Plan 2027', $planHeadings, $planRows);
        }

        return $sheets;
    }
}
