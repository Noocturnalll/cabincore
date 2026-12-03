<?php

namespace App\Services\Inspection;

use App\Models\Aircraft;
use App\Models\SelfAudit;
use App\Models\SelfAuditDefect;
use App\Models\SelfAuditPlan;
use App\Services\Ict\QaaOverlapService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class SelfAuditPlanService
{
    public const DEFAULT_DOUBLE_CHECK_WINDOW_DAYS = 14;

    /**
     * Check whether an aircraft registration already has an active Self Audit Plan
     * or a completed Self Audit within the rolling window to prevent double-checking.
     *
     * @return array{
     *     registration: string,
     *     window_days: int,
     *     has_exact_plan: bool,
     *     has_conflict: bool,
     *     plans: array<int, array<string, mixed>>,
     *     audits: array<int, array<string, mixed>>
     * }
     */
    public function checkDoubleCheck(
        string $registration,
        string $referenceDate,
        int $windowDays = self::DEFAULT_DOUBLE_CHECK_WINDOW_DAYS,
        ?int $ignorePlanId = null
    ): array {
        $reg = SelfAuditPlan::normalizeRegistration($registration);
        if ($reg === '') {
            return [
                'registration' => '',
                'window_days' => $windowDays,
                'has_exact_plan' => false,
                'has_conflict' => false,
                'plans' => [],
                'audits' => [],
            ];
        }

        $ref = Carbon::parse($referenceDate)->startOfDay();
        $from = $ref->copy()->subDays($windowDays)->toDateString();
        $to = $ref->copy()->addDays($windowDays)->toDateString();
        $exactDate = $ref->toDateString();
        $compactReg = str_replace('-', '', $reg);

        $plans = [];
        $hasExactPlan = false;

        if (Schema::hasTable('self_audit_plans')) {
            $planRows = SelfAuditPlan::query()
                ->whereIn('aircraft_registration', array_unique([$reg, $compactReg]))
                ->where('status', '!=', SelfAuditPlan::STATUS_CANCELLED)
                ->whereDate('plan_date', '>=', $from)
                ->whereDate('plan_date', '<=', $to)
                ->when($ignorePlanId !== null, fn ($q) => $q->where('id', '!=', $ignorePlanId))
                ->orderBy('plan_date', 'desc')
                ->get();

            foreach ($planRows as $plan) {
                $planDateStr = $plan->plan_date ? $plan->plan_date->toDateString() : '';
                if ($planDateStr === $exactDate) {
                    $hasExactPlan = true;
                }

                $plans[] = [
                    'id' => (int) $plan->id,
                    'plan_date' => $planDateStr,
                    'division' => (string) $plan->division,
                    'station' => (string) $plan->station,
                    'status' => (string) $plan->status,
                    'assigned_inspector' => (string) ($plan->assigned_inspector ?? ''),
                ];
            }
        }

        $audits = [];
        if (Schema::hasTable('self_audits')) {
            $auditRows = SelfAudit::query()
                ->whereIn('ac_reg', array_unique([$reg, $compactReg]))
                ->whereDate('plan_date', '>=', $from)
                ->whereDate('plan_date', '<=', $to)
                ->orderBy('plan_date', 'desc')
                ->get(['id', 'no_rec', 'plan_date', 'schedule_type', 'station', 'inspector_name', 'status', 'total_published_findings']);

            foreach ($auditRows as $audit) {
                $audits[] = [
                    'id' => (int) $audit->id,
                    'no_rec' => (string) $audit->no_rec,
                    'plan_date' => $audit->plan_date ? $audit->plan_date->toDateString() : '',
                    'division' => strtoupper(trim((string) ($audit->schedule_type ?: 'CBM'))),
                    'station' => (string) $audit->station,
                    'inspector_name' => (string) ($audit->inspector_name ?? ''),
                    'status' => (string) $audit->status,
                    'findings_count' => (int) ($audit->total_published_findings ?? 0),
                ];
            }
        }

        return [
            'registration' => $reg,
            'window_days' => $windowDays,
            'has_exact_plan' => $hasExactPlan,
            'has_conflict' => $plans !== [] || $audits !== [],
            'plans' => $plans,
            'audits' => $audits,
        ];
    }

    /**
     * Automatically mark matching Planned entries as Done when a Self Audit is saved.
     */
    public function completeMatchingPlans(SelfAudit $audit): int
    {
        if (! Schema::hasTable('self_audit_plans') || $audit->isRoomAudit()) {
            return 0;
        }

        $reg = SelfAuditPlan::normalizeRegistration($audit->ac_reg);
        if ($reg === '' || ! $audit->plan_date) {
            return 0;
        }

        $ref = Carbon::parse($audit->plan_date)->startOfDay();
        $from = $ref->copy()->subDays(7)->toDateString();
        $to = $ref->copy()->addDays(7)->toDateString();
        $compactReg = str_replace('-', '', $reg);

        return SelfAuditPlan::query()
            ->whereIn('aircraft_registration', array_unique([$reg, $compactReg]))
            ->where('status', SelfAuditPlan::STATUS_PLANNED)
            ->whereDate('plan_date', '>=', $from)
            ->whereDate('plan_date', '<=', $to)
            ->update([
                'status' => SelfAuditPlan::STATUS_DONE,
                'self_audit_id' => $audit->id,
            ]);
    }

    /**
     * Multi-division readiness summary toward Quality Inspection (Feb 2027).
     *
     * @return array{
     *     divisions: array<string, array{audits: int, unique_aircraft: int, findings: int, open_findings: int, planned: int}>,
     *     active_fleet_total: int,
     *     unique_audited_fleet: int,
     *     fleet_coverage_pct: float,
     *     qaa_overlap: array{total: int, also_found: int, percent: float, average_lead_days: float|null, not_audited: array<int, string>}
     * }
     */
    public function readinessSummary(): array
    {
        $divisions = [];
        foreach (SelfAuditPlan::DIVISIONS as $div) {
            $divisions[$div] = [
                'audits' => 0,
                'unique_aircraft' => 0,
                'findings' => 0,
                'open_findings' => 0,
                'planned' => 0,
            ];
        }

        $allAuditedRegs = [];
        $divRegs = [];

        if (Schema::hasTable('self_audits')) {
            $hasAuditType = Schema::hasColumn('self_audits', 'audit_type');
            $audits = SelfAudit::query()
                ->when($hasAuditType, fn ($q) => $q->where(fn ($sub) => $sub->whereNull('audit_type')->orWhere('audit_type', '!=', SelfAudit::TYPE_ROOM)))
                ->select(['id', 'schedule_type', 'ac_reg'])
                ->get();

            $auditDivMap = [];
            foreach ($audits as $a) {
                $div = $this->normalizeDivision($a->schedule_type);
                $auditDivMap[$a->id] = $div;
                $divisions[$div]['audits']++;

                $reg = SelfAuditPlan::normalizeRegistration($a->ac_reg);
                if ($reg !== '') {
                    $allAuditedRegs[$reg] = true;
                    $divRegs[$div][$reg] = true;
                }
            }

            foreach ($divRegs as $div => $regs) {
                $divisions[$div]['unique_aircraft'] = count($regs);
            }

            if (Schema::hasTable('self_audit_defects') && $auditDivMap !== []) {
                foreach (SelfAuditDefect::query()->whereIn('self_audit_id', array_keys($auditDivMap))->select(['self_audit_id', 'status'])->get() as $d) {
                    $div = $auditDivMap[$d->self_audit_id] ?? 'CBM';
                    $divisions[$div]['findings']++;
                    if ($d->status !== 'Closed') {
                        $divisions[$div]['open_findings']++;
                    }
                }
            }
        }

        if (Schema::hasTable('self_audit_plans')) {
            $plannedRows = SelfAuditPlan::query()
                ->where('status', SelfAuditPlan::STATUS_PLANNED)
                ->select(['division'])
                ->get();

            foreach ($plannedRows as $p) {
                $div = $this->normalizeDivision($p->division);
                $divisions[$div]['planned']++;
            }
        }

        $activeFleetTotal = Schema::hasTable('aircraft')
            ? Aircraft::query()->where('status', 'Aktif')->count()
            : 0;
        $uniqueAuditedFleet = count($allAuditedRegs);
        $coveragePct = $activeFleetTotal > 0
            ? min(100.0, round(($uniqueAuditedFleet / $activeFleetTotal) * 100, 1))
            : 0.0;

        $qaaOverlap = Schema::hasTable('ict_findings')
            ? app(QaaOverlapService::class)->summary()
            : ['total' => 0, 'also_found' => 0, 'percent' => 0.0, 'average_lead_days' => null, 'not_audited' => []];

        return [
            'divisions' => $divisions,
            'active_fleet_total' => $activeFleetTotal,
            'unique_audited_fleet' => $uniqueAuditedFleet,
            'fleet_coverage_pct' => $coveragePct,
            'qaa_overlap' => $qaaOverlap,
        ];
    }

    public function normalizeDivision(?string $value): string
    {
        $raw = strtoupper(trim((string) $value));
        if (str_contains($raw, 'PAINT')) {
            return 'PAINTING';
        }
        if (str_contains($raw, 'AIEC') || str_contains($raw, 'CLEAN')) {
            return 'AIEC';
        }
        if ($raw === 'PI' || str_contains($raw, 'PRODUCT')) {
            return 'PI';
        }

        return 'CBM';
    }
}
