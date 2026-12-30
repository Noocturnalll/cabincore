<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\RegistryRecord;
use App\Models\TrainingCourse;
use App\Support\ExpiryStatus;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class EmployeeExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<int, int>|null  $allowedDivisionIds
     * @param  array<int, string>|null  $allowedStations
     */
    public function __construct(
        protected string $search = '',
        protected string $divisionFilter = '',
        protected string $expiryFilter = '',
        protected ?array $allowedDivisionIds = null,
        protected string $stationFilter = '',
        protected string $tierFilter = '',
        protected string $sortBy = 'attention',
        protected string $statusFilter = '',
        protected string $companyFilter = '',
        protected ?array $allowedStations = null,
        protected string $aocFilter = '',
    ) {}

    public function sheets(): array
    {
        $employees = Employee::query()
            ->with(['division', 'position'])
            ->when($this->allowedDivisionIds !== null, fn ($q) => $q->whereIn('division_id', $this->allowedDivisionIds))
            ->when($this->allowedStations !== null, function ($q): void {
                if ($this->allowedStations === []) {
                    $q->whereRaw('1 = 0');

                    return;
                }
                $placeholders = implode(', ', array_fill(0, count($this->allowedStations), '?'));
                $q->whereRaw("UPPER(TRIM(COALESCE(station, ''))) IN ({$placeholders})", $this->allowedStations);
            })
            ->when($this->divisionFilter !== '', fn ($q) => $q->where('division_id', $this->divisionFilter))
            ->when($this->stationFilter !== '', fn ($q) => $q->whereRaw('UPPER(station) = ?', [strtoupper(trim($this->stationFilter))]))
            ->when($this->aocFilter !== '', function ($q): void {
                $want = strtoupper(trim($this->aocFilter));
                if ($want === 'UNASSIGNED') {
                    $q->whereRaw("UPPER(TRIM(COALESCE(station, ''))) = 'CGK'")
                        ->whereHas('division', fn ($dq) => $dq->whereRaw("UPPER(TRIM(COALESCE(name, ''))) IN ('AIEC', 'AIC')"))
                        ->where(fn ($sub) => $sub->whereNull('aoc')->orWhereRaw("TRIM(aoc) = ''"));

                    return;
                }
                $q->whereRaw("UPPER(TRIM(COALESCE(station, ''))) = 'CGK'")
                    ->whereHas('division', fn ($dq) => $dq->whereRaw("UPPER(TRIM(COALESCE(name, ''))) IN ('AIEC', 'AIC')"))
                    ->whereRaw("UPPER(TRIM(COALESCE(aoc, ''))) = ?", [$want]);
            })
            ->when(
                $this->statusFilter === '',
                fn ($q) => $q->active(),
                function ($q) {
                    $st = strtolower(trim($this->statusFilter));
                    if ($st === 'resign') {
                        return $q->where(fn ($sub) => $sub->whereRaw("LOWER(TRIM(COALESCE(status, ''))) = ?", ['resign'])->orWhereNotNull('resign_date'));
                    }
                    if ($st === 'nonaktif') {
                        return $q->whereRaw("LOWER(TRIM(COALESCE(status, ''))) = ?", ['nonaktif'])->whereNull('resign_date');
                    }
                    if ($st === 'aktif') {
                        return $q->active()->where(fn ($sub) => $sub->whereNull('status')->orWhereRaw("LOWER(TRIM(status)) <> 'cuti'"));
                    }

                    return $q->active()->whereRaw("LOWER(TRIM(COALESCE(status, ''))) = ?", [$st]);
                }
            )
            ->orderBy('name')
            ->get()
            ->when($this->companyFilter !== '', function ($c) {
                $want = TrainingCourse::normalizeCompanyCode($this->companyFilter) ?? strtoupper(trim($this->companyFilter));

                return $c->filter(fn (Employee $e): bool => ($e->resolvedCompany() ?? '') === $want)->values();
            });

        // Batch-load PAS Bandara records once
        $rawNiks = $employees->pluck('nik')->filter()->map(static fn ($v): string => trim((string) $v))->all();
        $upperNiks = $employees->pluck('nik')->filter()->map(static fn ($v): string => strtoupper(trim((string) $v)))->unique()->values()->all();
        $lookupNiks = array_values(array_unique(array_merge($rawNiks, $upperNiks)));

        $pasByNik = [];
        foreach (array_chunk($lookupNiks, 400) as $chunk) {
            RegistryRecord::query()
                ->where('module', 'pas')
                ->whereIn('data->nik', $chunk)
                ->get()
                ->each(function (RegistryRecord $r) use (&$pasByNik): void {
                    $k = strtoupper(trim((string) ($r->data['nik'] ?? '')));
                    if ($k !== '' && ! isset($pasByNik[$k])) {
                        $pasByNik[$k] = $r;
                    }
                });
        }

        // Batch-load Training counts & nearest expiry once
        $today = today()->startOfDay();
        $todayStr = $today->toDateString();
        $d30Str = $today->copy()->addMonthsNoOverflow(1)->toDateString();
        $d60Str = $today->copy()->addMonthsNoOverflow(2)->toDateString();
        $d90Str = $today->copy()->addMonthsNoOverflow(3)->toDateString();

        $trainAgg = [];
        foreach (array_chunk($upperNiks, 400) as $chunk) {
            DB::table('employee_trainings')
                ->whereIn(DB::raw('UPPER(employee_nik)'), $chunk)
                ->selectRaw('
                    UPPER(employee_nik) as nik_key,
                    COUNT(*) as total_cnt,
                    SUM(CASE WHEN status = ? AND (expiry_date IS NULL OR DATE(expiry_date) > ?) THEN 1 ELSE 0 END) as valid_cnt,
                    SUM(CASE WHEN expiry_date IS NOT NULL AND DATE(expiry_date) < ? THEN 1 ELSE 0 END) as expired_cnt,
                    SUM(CASE WHEN expiry_date IS NOT NULL AND DATE(expiry_date) <= ? THEN 1 ELSE 0 END) as urgent_cnt
                ', ['valid', $d90Str, $todayStr, $d90Str])
                ->groupBy('nik_key')
                ->get()
                ->each(function (object $r) use (&$trainAgg): void {
                    $trainAgg[$r->nik_key] = [
                        'total' => (int) $r->total_cnt,
                        'valid' => (int) $r->valid_cnt,
                        'expired' => (int) $r->expired_cnt,
                        'urgent' => (int) $r->urgent_cnt,
                    ];
                });
        }

        $nearestTrainByNik = [];
        foreach (array_chunk($upperNiks, 400) as $chunk) {
            EmployeeTraining::query()
                ->whereIn(DB::raw('UPPER(employee_nik)'), $chunk)
                ->whereNotNull('expiry_date')
                ->orderBy('expiry_date')
                ->get(['employee_nik', 'course_name', 'expiry_date'])
                ->each(function (EmployeeTraining $t) use (&$nearestTrainByNik): void {
                    $k = strtoupper(trim((string) $t->employee_nik));
                    if (! isset($nearestTrainByNik[$k])) {
                        $nearestTrainByNik[$k] = $t;
                    }
                });
        }

        $enriched = $employees->map(function (Employee $e) use ($pasByNik, $trainAgg, $nearestTrainByNik, $today): array {
            $k = strtoupper(trim((string) $e->nik));
            $pas = $pasByNik[$k] ?? null;
            $nearestTrain = $nearestTrainByNik[$k] ?? null;
            $tSummary = $trainAgg[$k] ?? ['total' => 0, 'valid' => 0, 'expired' => 0, 'urgent' => 0];

            $pasTier = ExpiryStatus::tier(
                $pas?->due_date,
                (int) config('registry.modules.pas.early', 3),
                (int) config('registry.modules.pas.yellow', 2),
                (int) config('registry.modules.pas.red', 1),
                $today,
                treatNullAsMissing: false
            );
            $contractTier = $e->contractTier($today);
            $idCardTier = $e->idCardTier($today);
            $trainingTier = ExpiryStatus::tier(
                $nearestTrain?->expiry_date,
                (int) config('hr.training.early', 3),
                (int) config('hr.training.yellow', 2),
                (int) config('hr.training.red', 1),
                $today,
                treatNullAsMissing: false
            );
            $passportTier = $e->passportTier($today);

            $overall = $e->overallAttentionMeta($pas?->due_date, $nearestTrain?->expiry_date, $today);

            return [
                'emp' => $e,
                'pas' => $pas,
                'nearest_train' => $nearestTrain,
                'train_summary' => $tSummary,
                'pas_tier' => $pasTier,
                'contract_tier' => $contractTier,
                'id_card_tier' => $idCardTier,
                'training_tier' => $trainingTier,
                'passport_tier' => $passportTier,
                'overall' => $overall,
                'pas_days' => ExpiryStatus::daysRemaining($pas?->due_date, $today),
                'contract_days' => $e->contract_type === 'PKWTT' ? null : ExpiryStatus::daysRemaining($e->contract_end, $today),
                'id_card_days' => ExpiryStatus::daysRemaining($e->id_card_expiry, $today),
                'training_days' => ExpiryStatus::daysRemaining($nearestTrain?->expiry_date, $today),
            ];
        })->filter(function (array $row) use ($today): bool {
            $e = $row['emp'];
            $pas = $row['pas'];

            if ($this->search !== '') {
                $needle = mb_strtolower(trim($this->search));
                $hay = mb_strtolower(implode(' ', array_filter([
                    $e->nik,
                    $e->name,
                    $e->job_title,
                    $e->station,
                    $e->passport_no,
                    $e->id_card_no,
                    $pas?->data['pas_no'] ?? null,
                ])));
                if (! str_contains($hay, $needle)) {
                    return false;
                }
            }

            if ($this->expiryFilter === 'contract' && ! ExpiryStatus::isUrgentTier($row['contract_tier'])) {
                return false;
            }
            if ($this->expiryFilter === 'pas' && ! ExpiryStatus::isUrgentTier($row['pas_tier'])) {
                return false;
            }
            if ($this->expiryFilter === 'id_card' && ! ExpiryStatus::isUrgentTier($row['id_card_tier'])) {
                return false;
            }
            if ($this->expiryFilter === 'id_card_missing' && $e->id_card_expiry !== null) {
                return false;
            }
            if ($this->expiryFilter === 'training' && ! ExpiryStatus::isUrgentTier($row['training_tier'])) {
                return false;
            }
            if ($this->expiryFilter === 'passport' && ! ($e->passport_expiry && $e->passport_expiry->copy()->startOfDay()->lte($today->copy()->addMonthsNoOverflow((int) config('hr.passport.yellow', 6))))) {
                return false;
            }
            if ($this->expiryFilter === 'any') {
                $anyUrgent = ExpiryStatus::isUrgentTier($row['contract_tier'])
                    || ExpiryStatus::isUrgentTier($row['pas_tier'])
                    || ExpiryStatus::isUrgentTier($row['id_card_tier'])
                    || ExpiryStatus::isUrgentTier($row['training_tier'])
                    || ($e->passport_expiry && $e->passport_expiry->copy()->startOfDay()->lte($today->copy()->addMonthsNoOverflow((int) config('hr.passport.yellow', 6))));
                if (! $anyUrgent) {
                    return false;
                }
            }

            if ($this->tierFilter !== '') {
                $tierMatch = match ($this->tierFilter) {
                    'urgent' => $row['overall']['urgent_domains'] > 0,
                    'missing' => $row['id_card_tier'] === ExpiryStatus::TIER_MISSING || $row['contract_tier'] === ExpiryStatus::TIER_MISSING,
                    default => in_array($this->tierFilter, [
                        $row['pas_tier'],
                        $row['contract_tier'],
                        $row['id_card_tier'],
                        $row['training_tier'],
                    ], true),
                };
                if (! $tierMatch) {
                    return false;
                }
            }

            return true;
        });

        $enriched = (match ($this->sortBy) {
            'nik' => $enriched->sortBy(fn (array $r): string => strtolower($r['emp']->nik)),
            'station' => $enriched->sortBy(fn (array $r): array => [strtolower($r['emp']->station ?: 'zzz'), strtolower($r['emp']->name)]),
            'name' => $enriched->sortBy(fn (array $r): string => strtolower($r['emp']->name)),
            default => $enriched->sortBy(fn (array $r): array => [
                -$r['overall']['score'],
                $r['overall']['soonest_days'] ?? 999999,
                strtolower($r['emp']->name),
            ]),
        })->values();

        $mapped = $enriched->map(function (array $row): array {
            /** @var Employee $e */
            $e = $row['emp'];
            $pas = $row['pas'];
            $t = $row['nearest_train'];
            $ts = $row['train_summary'];

            return [
                'nik' => $e->nik,
                'name' => $e->name,
                'company' => $e->resolvedCompany() ?: '-',
                'division_name' => $e->division?->name ?: 'Unassigned Division',
                'position_name' => $e->position?->name ?: ($e->job_title ?: '-'),
                'station' => $e->station ?: '-',
                'aoc' => Employee::normalizeAiecCgkAoc($e->aoc, $e->station, $e->division?->name) ?: '-',
                'directorate' => $e->directorate ?: '-',
                'supervisor_name' => $e->supervisor_name ?: '-',
                'status' => $e->status ?: 'Aktif',
                'overall_tier' => $row['overall']['meta']['label'],
                'urgent_domains' => $row['overall']['urgent_domains'],
                'pas_no' => $pas?->data['pas_no'] ?? '-',
                'pas_airport' => $pas?->data['airport'] ?? '-',
                'pas_codes' => $pas?->data['codes'] ?? '-',
                'pas_expiry' => $pas?->due_date?->format('Y-m-d') ?? '-',
                'pas_tier' => ExpiryStatus::tierMeta($row['pas_tier'], $row['pas_days'])['label'],
                'contract_type' => $e->contract_type ?: 'PKWT',
                'contract_start' => $e->contract_start?->format('Y-m-d') ?? '-',
                'contract_end' => $e->contract_type === 'PKWTT' ? 'Permanent' : ($e->contract_end?->format('Y-m-d') ?? '-'),
                'contract_tier' => ExpiryStatus::tierMeta($row['contract_tier'], $row['contract_days'])['label'],
                'id_card_no' => $e->id_card_no ?: '-',
                'id_card_expiry' => $e->id_card_expiry?->format('Y-m-d') ?? '-',
                'id_card_tier' => ExpiryStatus::tierMeta($row['id_card_tier'], $row['id_card_days'])['label'],
                'training_coverage' => $ts['total'] > 0 ? "{$ts['valid']}/{$ts['total']}" : '0/0',
                'training_urgent_cnt' => $ts['urgent'],
                'training_nearest_course' => $t?->course_name ?: '-',
                'training_nearest_expiry' => $t?->expiry_date?->format('Y-m-d') ?? '-',
                'training_tier' => ExpiryStatus::tierMeta($row['training_tier'], $row['training_days'])['label'],
                'passport_no' => $e->passport_no ?: '-',
                'passport_expiry' => $e->passport_expiry?->format('Y-m-d') ?? '-',
                'notes' => $e->notes ?: '',
            ];
        });

        $matrixDivStatus = PivotBuilder::matrix($mapped, 'division_name', 'status', null, 'count', [], 'Division', '1. Division vs Employment Status');
        $matrixStationStatus = PivotBuilder::matrix($mapped, 'station', 'status', null, 'count', [], 'Station', '2. Station vs Employment Status');
        $matrixStationAttention = PivotBuilder::matrix($mapped, 'station', 'overall_tier', null, 'count', [], 'Station', '3. Station vs 4-Domain Attention Tier');

        $countTier = fn (string $field, string $tier): int => $enriched->where($field, $tier)->count();

        $domainRows = [
            ['1. Airport Pass (PAS)', $countTier('pas_tier', ExpiryStatus::TIER_EXPIRED), $countTier('pas_tier', ExpiryStatus::TIER_CRITICAL), $countTier('pas_tier', ExpiryStatus::TIER_ATTENTION), $countTier('pas_tier', ExpiryStatus::TIER_EARLY), '3–2–1 month reminder before PAS expiry'],
            ['2. Contract', $countTier('contract_tier', ExpiryStatus::TIER_EXPIRED), $countTier('contract_tier', ExpiryStatus::TIER_CRITICAL), $countTier('contract_tier', ExpiryStatus::TIER_ATTENTION), $countTier('contract_tier', ExpiryStatus::TIER_EARLY), '3–2–1 month notice before contract end'],
            ['3. ID Card', $countTier('id_card_tier', ExpiryStatus::TIER_EXPIRED), $countTier('id_card_tier', ExpiryStatus::TIER_CRITICAL), $countTier('id_card_tier', ExpiryStatus::TIER_ATTENTION), $countTier('id_card_tier', ExpiryStatus::TIER_EARLY), 'Missing expiry dates: '.$enriched->where('id_card_tier', ExpiryStatus::TIER_MISSING)->count().' personnel'],
            ['4. Training Certificates', $countTier('training_tier', ExpiryStatus::TIER_EXPIRED), $countTier('training_tier', ExpiryStatus::TIER_CRITICAL), $countTier('training_tier', ExpiryStatus::TIER_ATTENTION), $countTier('training_tier', ExpiryStatus::TIER_EARLY), 'Based on nearest expiring course per employee'],
        ];

        $tables = [
            $matrixDivStatus,
            $matrixStationStatus,
            $matrixStationAttention,
            [
                'title' => '4. Mandatory 4-Domain Expiry Matrix (3–2–1 Months)',
                'headers' => ['Document / Compliance Domain', 'Expired (<0d)', 'Critical (<=1m)', 'Need Attention (2–1m)', 'Early Notice (3–2m)', 'Notes'],
                'rows' => $domainRows,
            ],
        ];

        $metadata = [
            'Total Personnel Exported' => (string) $enriched->count(),
            'Search Filter' => $this->search ?: 'None',
            'Company Filter' => $this->companyFilter ?: 'All Companies',
            'Division Filter' => $this->divisionFilter ? ($enriched->first()['emp']->division?->name ?: $this->divisionFilter) : 'All Divisions',
            'Station Filter' => $this->stationFilter ?: 'All Stations',
            'AOC Filter (AIEC CGK)' => $this->aocFilter ?: 'All AOC',
            'Employment Status Filter' => $this->statusFilter ?: 'Active Only',
            'Document / Tier Filter' => trim(($this->expiryFilter ?: 'All').($this->tierFilter !== '' ? ' · Tier: '.$this->tierFilter : '')),
            'Exported At' => Carbon::now()->format('d M Y H:i'),
        ];

        return [
            new PivotRekapSheet('Summary Pivot', 'EMPLOYEE 4-DOMAIN EXPIRY & ATTENTION REPORT', $metadata, $tables),
            new DetailDataSheet('Employee Database', [
                'ID',
                'Employee Name',
                'Company',
                'Division',
                'Job Title',
                'Station',
                'AOC (AIEC CGK)',
                'Directorate',
                'Supervisor',
                'Status',
                'Overall Attention Tier',
                'Urgent Domains Count',
                'Airport Pass No.',
                'PAS Airport',
                'PAS Codes',
                'PAS Valid Until',
                'PAS Attention Tier',
                'Contract Type',
                'Contract Start',
                'Contract End',
                'Contract Attention Tier',
                'ID Card No.',
                'ID Card Expiry',
                'ID Card Attention Tier',
                'Training Valid / Total',
                'Training Due / Expired Count',
                'Nearest Expiring Course',
                'Nearest Training Expiry',
                'Training Attention Tier',
                'Passport No.',
                'Passport Expiry',
                'Notes',
            ], $mapped->map(static fn (array $r): array => array_values($r))),
        ];
    }
}
