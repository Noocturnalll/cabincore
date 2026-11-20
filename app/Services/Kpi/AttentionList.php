<?php

namespace App\Services\Kpi;

use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\RegistryRecord;
use App\Models\RosterScheduleRequest;
use App\Models\User;
use App\Support\TaskStation;
use Illuminate\Support\Facades\DB;

/**
 * "Need Attention" daily hub: counts actionable overdue/expiring operational and HR compliance items
 * scoped by permissions and assigned stations.
 *
 * @phpstan-type Item array{label: string, count: int, route: string, tone: string}
 */
class AttentionList
{
    /** @param array<int, string>|null $stations */
    public function build(User $user, ?array $stations = null): array
    {
        $today = now()->toDateString();
        $items = [];
        $station = fn ($q, string $expr) => $stations === null ? $q : $q->whereIn(DB::raw($expr), $stations);

        $add = function (string $permission, string $label, string $route, string $tone, callable $count) use (&$items, $user): void {
            if (! collect(explode('|', $permission))->contains(fn ($p) => $user->can($p))) {
                return;
            }
            try {
                $n = (int) $count();
            } catch (\Throwable $e) {
                report($e);

                return;
            }
            if ($n > 0) {
                $items[] = ['label' => $label, 'count' => $n, 'route' => $route, 'tone' => $tone];
            }
        };

        // ── Production ──
        $add('menu.production|menu.painting', 'Tugas DJA hari sebelumnya belum selesai', 'modules.dja', 'red', function () use ($today, $station, $user) {
            $tables = [];
            if ($user->can('menu.production')) {
                $tables = ['wo_logs', 'dmi_logs', 'nsrdi_logs'];
            } elseif ($user->can('menu.painting')) {
                $tables = ['nsrdi_logs'];
            }

            return collect($tables)->sum(function ($t) use ($today, $station) {
                $q = DB::table("$t as l")->join('daily_job_assignments as d', 'd.id', '=', 'l.dja_id')
                    ->whereDate('d.date', '<', $today)->whereRaw("LOWER(COALESCE(l.status, '')) <> 'closed'");

                return $station($q, TaskStation::plannedSql('l', 'd'))->count();
            });
        });
        $add('menu.production', 'Hasil sinkron DJA menunggu keputusan', 'modules.dja', 'yellow', fn () => DB::table('dja_sync_reviews')->whereNull('decision')->where('bucket', 'review')->count());
        $add('menu.production', 'CML open lebih dari 2 hari', 'modules.cml', 'yellow', fn () => $station(DB::table('cml_logs')->where('kind', 'CML')->whereRaw("LOWER(status) <> 'closed'")->whereDate('date', '<', now()->subDays(2)->toDateString()), 'station')->count());
        $add('menu.ict', 'Temuan ICT open lebih dari 7 hari', 'modules.inspection.ict-findings', 'yellow', fn () => DB::table('ict_findings')->whereRaw("LOWER(status) <> 'closed'")->whereDate('date', '<', now()->subDays(7)->toDateString())->count());
        $add('menu.nsrdi', 'Record NSRDI overdue masih open', 'modules.nsrdi-overdue', 'red', fn () => DB::table('nsrdi_overdues')->whereNull('closed_at')->count());
        $add('menu.production', 'Request stretcher medevac aktif', 'modules.stretcher.index', 'yellow', fn () => DB::table('stretcher_transactions')->where('status', 'REQUESTED')->count());

        // ── LGT ──
        $add('lgt.manage', 'Draft LGT menunggu diisi task action', 'modules.lgt', 'yellow', fn () => $station(DB::table('lgt_records')->whereDate('work_date', '>=', $today)->whereNull('cbm_action')->whereNull('aiec_action'), 'station')->count());
        $add('lgt.view', 'Task LGT hari lalu masih open', 'modules.lgt', 'red', fn () => $station(DB::table('lgt_records')->whereDate('work_date', '<', $today)->where(fn ($w) => $w->where('cbm_status', 'OPEN')->orWhere('aiec_status', 'OPEN')), 'station')->count());

        // ── Inventory: requests, repair desk, loans, stock ──
        $add('ims.approval.act', 'Permintaan barang menunggu persetujuan Anda', 'ims.approvals', 'yellow', fn () => DB::table('ims_transactions')->where('status', 'pending_approval')->where('type', 'out')->count());
        $add('ims.stock.handover', 'Barang disetujui, belum diserahkan', 'ims.approvals', 'yellow', fn () => DB::table('ims_transactions')->where('type', 'out')->where('status', 'approved')->whereNull('picked_up_at')->count());
        $add('ims.repair.manage', 'Barang rusak menunggu ACC tim repair', 'ims.repairs', 'yellow', fn () => DB::table('ims_repair_waiting')->whereNull('deleted_at')->whereNull('accepted_at')->count());
        $add('ims.repair.back_stage', 'Barang selesai repair (Rak 3), belum kembali ke gudang', 'ims.repairs', 'yellow', fn () => DB::table('ims_repair_completed')->whereNull('deleted_at')->where('result', 'serviceable')->whereNull('returned_to_stock_at')->count());
        $add('ims.approval.view', 'Pinjaman barang lewat jatuh tempo', 'ims.approvals', 'red', fn () => DB::table('ims_transactions as t')->where('t.type', 'out')->where('t.usage_type', 'loan')->where('t.status', 'approved')
            ->whereDate('t.expected_return_date', '<', $today)
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('ims_transactions as r')->whereColumn('r.parent_transaction_id', 't.id')->where('r.usage_type', 'loan_return'))->count());
        $add('ims.approval.view', 'Barang di bawah stok minimum', 'ims.catalog', 'yellow', fn () => DB::table('ims_items as i')->leftJoin('ims_stocks as s', 's.item_id', '=', 'i.id')->where('i.is_active', 1)->where('i.min_stock', '>', 0)
            ->groupBy('i.id', 'i.min_stock')->havingRaw('COALESCE(SUM(s.qty_on_hand),0) < i.min_stock')->select('i.id')->get()->count());

        // ── Workforce Approvals (TR / SPD / ASM) ──
        $add('workforce.approve', 'Pengajuan Jadwal (TR / SPD / ASM) menunggu approval', 'hr.training', 'yellow', function () use ($stations) {
            return RosterScheduleRequest::query()
                ->where('status', RosterScheduleRequest::STATUS_PENDING)
                ->when($stations !== null, fn ($q) => $q->whereIn(DB::raw('UPPER(station)'), array_map(static fn (string $s): string => strtoupper(trim($s)), $stations)))
                ->count();
        });

        // ── Training & Kualifikasi (3-2-1 Month Horizon) ──
        $upperStations = $stations !== null ? array_map(static fn (string $s): string => strtoupper(trim($s)), $stations) : null;
        $trainingHorizonNext = today()->addMonthsNoOverflow((int) config('hr.training.early', 3))->addDay()->toDateString();

        $separatedEmps = Employee::query()->separated()->get(['id', 'nik']);
        $sepIds = $separatedEmps->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $sepNiks = $separatedEmps->pluck('nik')->map(static fn ($n): string => strtoupper(trim((string) $n)))->filter()->unique()->values()->all();
        $hasUnlinkedTrainings = null;

        $excludeSeparatedTraining = static function ($query) use ($sepIds, $sepNiks, &$hasUnlinkedTrainings): void {
            if ($sepIds === []) {
                return;
            }
            $hasUnlinkedTrainings ??= DB::table('employee_trainings')->whereNull('employee_id')->exists();
            if (! $hasUnlinkedTrainings) {
                foreach (array_chunk($sepIds, 450) as $chunk) {
                    $query->whereNotIn('employee_id', $chunk);
                }

                return;
            }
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
        };

        $add('hr.view', 'Sertifikasi / Training telah kedaluwarsa (Expired)', 'hr.training', 'red', function () use ($upperStations, $excludeSeparatedTraining, $today): int {
            $q = EmployeeTraining::query()
                ->when($upperStations !== null, fn ($q) => $q->whereIn(DB::raw('UPPER(station)'), $upperStations))
                ->whereNotNull('expiry_date')->where('expiry_date', '<', $today);
            $excludeSeparatedTraining($q);

            return $q->count();
        });
        $add('hr.view', 'Sertifikasi / Training mendekati kedaluwarsa (<= 3 bulan)', 'hr.training', 'yellow', function () use ($upperStations, $trainingHorizonNext, $excludeSeparatedTraining, $today): int {
            $q = EmployeeTraining::query()
                ->when($upperStations !== null, fn ($q) => $q->whereIn(DB::raw('UPPER(station)'), $upperStations))
                ->whereNotNull('expiry_date')->where('expiry_date', '>=', $today)
                ->where('expiry_date', '<', $trainingHorizonNext);
            $excludeSeparatedTraining($q);

            return $q->count();
        });

        // ── Employee Documents (4 Mandatory Expiry Domains + Passport): 3-2-1 Month Early Notice ──
        $employees = fn () => Employee::query()
            ->when($upperStations !== null, fn ($q) => $q->whereIn(DB::raw('UPPER(station)'), $upperStations))
            ->active();
        $within = fn ($q, string $col, string $key) => $q->whereNotNull($col)
            ->whereDate($col, '>=', today()->toDateString())
            ->whereDate($col, '<=', today()->addMonthsNoOverflow((int) config("hr.{$key}.early", config("hr.{$key}.yellow", 3)))->toDateString());
        $past = fn ($q, string $col) => $q->whereNotNull($col)->whereDate($col, '<', today()->toDateString());

        $add('hr.view', 'Kontrak PKWT sudah habis', 'hr.employees', 'red', fn () => $past($employees()->where('contract_type', 'PKWT'), 'contract_end')->count());
        $add('hr.view', 'Kontrak PKWT mendekati habis', 'hr.employees', 'yellow', fn () => $within($employees()->where('contract_type', 'PKWT'), 'contract_end', 'contract')->count());
        $add('hr.view', 'Paspor sudah habis', 'hr.employees', 'red', fn () => $past($employees(), 'passport_expiry')->count());
        $add('hr.view', 'Paspor mendekati habis', 'hr.employees', 'yellow', fn () => $within($employees(), 'passport_expiry', 'passport')->count());
        $add('hr.view', 'ID Card sudah habis', 'hr.employees', 'red', fn () => $past($employees(), 'id_card_expiry')->count());
        $add('hr.view', 'ID Card mendekati habis', 'hr.employees', 'yellow', fn () => $within($employees(), 'id_card_expiry', 'id_card')->count());

        $separatedNiks = null;
        $getSeparatedNiks = static function () use (&$separatedNiks): array {
            if ($separatedNiks !== null) {
                return $separatedNiks;
            }
            $separatedNiks = [];
            foreach (Employee::query()->separated()->pluck('nik') as $sepNik) {
                $cleanSep = strtoupper(trim((string) $sepNik));
                if ($cleanSep !== '') {
                    $separatedNiks[$cleanSep] = true;
                }
            }

            return $separatedNiks;
        };

        $pasHorizon = today()->addMonthsNoOverflow((int) config('registry.modules.pas.early', 3))->toDateString();
        $pasBase = function () use ($stations, $upperStations) {
            return RegistryRecord::where('module', 'pas')
                ->when($upperStations !== null, function ($q) use ($stations, $upperStations) {
                    $variants = array_values(array_unique(array_merge(
                        $stations ?? [],
                        $upperStations,
                        array_map('strtolower', $upperStations)
                    )));

                    return $q->whereIn('data->airport', $variants);
                });
        };
        $add('hr.view', 'PAS Bandara sudah habis', 'hr.employees', 'red', function () use ($pasBase, $getSeparatedNiks): int {
            $sep = $getSeparatedNiks();

            return $pasBase()
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', today()->toDateString())
                ->get(['id', 'data'])
                ->reject(fn (RegistryRecord $r): bool => isset($sep[strtoupper(trim((string) ($r->data['nik'] ?? '')))]))
                ->count();
        });
        $add('hr.view', 'PAS Bandara mendekati habis (<= 3 bulan)', 'hr.employees', 'yellow', function () use ($pasBase, $pasHorizon, $getSeparatedNiks): int {
            $sep = $getSeparatedNiks();

            return $pasBase()
                ->whereNotNull('due_date')
                ->whereDate('due_date', '>=', today()->toDateString())
                ->whereDate('due_date', '<=', $pasHorizon)
                ->get(['id', 'data'])
                ->reject(fn (RegistryRecord $r): bool => isset($sep[strtoupper(trim((string) ($r->data['nik'] ?? '')))]))
                ->count();
        });

        // ── System ──
        $add('sources.view', 'Sumber data gagal sinkron', 'sources.index', 'red', fn () => DB::table('sync_settings')->where('last_status', 'failed')->count());

        usort($items, fn ($a, $b) => [$a['tone'] === 'red' ? 0 : 1, -$a['count']] <=> [$b['tone'] === 'red' ? 0 : 1, -$b['count']]);

        return $items;
    }
}
