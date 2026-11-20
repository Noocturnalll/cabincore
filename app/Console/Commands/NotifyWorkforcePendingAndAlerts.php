<?php

namespace App\Console\Commands;

use App\Helpers\RoleHelper;
use App\Models\RosterScheduleRequest;
use App\Models\User;
use App\Notifications\SystemNotification;
use App\Services\Roster\RosterManpowerService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Daily: sends a workforce operations digest summarizing pending Training/SPD/Assessment
 * schedule requests and unresolved Unrecorded Scheduled Staff alerts, scoped per station PIC
 * or across all stations for central managers/HC.
 */
class NotifyWorkforcePendingAndAlerts extends Command
{
    protected $signature = 'workforce:notify-pending-and-alerts
        {--force : Send digest again even if already sent for the target date}
        {--date= : Target roster date (YYYY-MM-DD, defaults to today)}';

    protected $description = 'Notify station PICs and central managers about pending TR/SPD/ASM approvals and unrecorded scheduled staff alerts';

    public function handle(RosterManpowerService $manpower): int
    {
        $dateInput = trim((string) ($this->option('date') ?? ''));
        if ($dateInput !== '') {
            try {
                $date = Carbon::parse($dateInput)->toDateString();
            } catch (Throwable) {
                $this->error("Invalid date value [{$dateInput}]. Expected YYYY-MM-DD.");

                return self::FAILURE;
            }
        } else {
            $date = today()->toDateString();
        }

        $force = (bool) $this->option('force');
        $cacheKey = 'workforce-digest:'.$date;
        if (! $force && ! Cache::add($cacheKey, 1, now()->addDay())) {
            $this->info("Workforce digest for {$date} has already been sent.");

            return self::SUCCESS;
        }

        $pendingRequests = RosterScheduleRequest::query()
            ->where('status', RosterScheduleRequest::STATUS_PENDING)
            ->orderBy('start_date')
            ->orderBy('id')
            ->get(['id', 'request_no', 'module_type', 'station', 'employee_name', 'employee_nik', 'start_date', 'end_date']);

        $alertData = $manpower->unrecordedRosterAlerts($date, $date, null, null, null, capAtToday: false);
        /** @var array<int, array<string, mixed>> $unrecordedAlerts */
        $unrecordedAlerts = $alertData['pending'] ?? [];

        if ($pendingRequests->isEmpty() && $unrecordedAlerts === []) {
            $this->info("No pending workforce requests or unrecorded scheduled staff alerts for {$date}.");

            return self::SUCCESS;
        }

        $centralLines = $this->buildSummaryLines($pendingRequests, $unrecordedAlerts, $date);
        $centralPendingCount = $pendingRequests->count();
        $centralAlertCount = count($unrecordedAlerts);

        $pendingByStation = $pendingRequests->groupBy(fn (RosterScheduleRequest $r): string => strtoupper(trim((string) ($r->station ?: ''))));
        $alertsByStation = collect($unrecordedAlerts)->groupBy(fn (array $row): string => strtoupper(trim((string) ($row['station'] ?? ''))));

        $eligibleUsers = User::query()
            ->with('roles:id,name')
            ->where('status', 'active')
            ->get();

        $centralRoleNames = [
            RoleHelper::SUPER_ADMIN,
            RoleHelper::MANAGER,
            RoleHelper::ADMIN_HC,
            RoleHelper::DEPUTY,
        ];

        $recipientCount = 0;

        foreach ($eligibleUsers as $user) {
            $roleNames = $user->getRoleNames()->all();
            $hasCentralRole = array_intersect($roleNames, $centralRoleNames) !== [];
            $hasWorkforcePerm = $user->canAny([
                'workforce.approve',
                'workforce.request',
                'hr.view',
                'attendance.view',
                'kpi.view',
            ]);

            if (! $hasCentralRole && ! $hasWorkforcePerm) {
                continue;
            }

            $userStation = strtoupper(trim((string) ($user->station ?? '')));
            $isCentralScope = $hasCentralRole || $user->can('registry.view_all') || $userStation === '';

            if ($isCentralScope) {
                $user->notify(new SystemNotification([
                    'type' => 'warning',
                    'title' => "Workforce Digest ({$date}): {$centralPendingCount} pending approvals, {$centralAlertCount} unrecorded alerts",
                    'message' => implode("\n", $centralLines),
                    'domain' => 'workforce',
                    'route' => 'modules.workforce-dashboard',
                    'url' => route('modules.workforce-dashboard', [
                        'tab' => $centralPendingCount > 0 ? 'requests' : 'alerts',
                        'd' => $date,
                    ]),
                ]));
                $recipientCount++;

                continue;
            }

            /** @var Collection<int, RosterScheduleRequest> $staPending */
            $staPending = $pendingByStation->get($userStation, collect());
            /** @var Collection<int, array<string, mixed>> $staAlerts */
            $staAlerts = $alertsByStation->get($userStation, collect());

            if ($staPending->isEmpty() && $staAlerts->isEmpty()) {
                continue;
            }

            $staPendingCount = $staPending->count();
            $staAlertCount = $staAlerts->count();
            $staLines = $this->buildSummaryLines($staPending, $staAlerts->all(), $date, $userStation);

            $user->notify(new SystemNotification([
                'type' => 'warning',
                'title' => "Workforce Digest {$userStation} ({$date}): {$staPendingCount} pending, {$staAlertCount} unrecorded alerts",
                'message' => implode("\n", $staLines),
                'domain' => 'workforce',
                'route' => 'modules.workforce-dashboard',
                'url' => route('modules.workforce-dashboard', [
                    'tab' => $staPendingCount > 0 ? 'requests' : 'alerts',
                    'd' => $date,
                    'sta' => $userStation,
                ]),
            ]));
            $recipientCount++;
        }

        $this->info("Sent workforce digest ({$centralPendingCount} pending, {$centralAlertCount} alerts) to {$recipientCount} recipient(s).");

        return self::SUCCESS;
    }

    /**
     * @param  Collection<int, RosterScheduleRequest>  $pendingRequests
     * @param  array<int, array<string, mixed>>  $unrecordedAlerts
     * @return array<int, string>
     */
    private function buildSummaryLines(Collection $pendingRequests, array $unrecordedAlerts, string $date, ?string $station = null): array
    {
        $lines = [];
        $scopePrefix = $station !== null ? "[{$station}] " : '';

        if ($pendingRequests->isNotEmpty()) {
            $trCount = $pendingRequests->where('module_type', RosterScheduleRequest::MODULE_TRAINING)->count();
            $spdCount = $pendingRequests->where('module_type', RosterScheduleRequest::MODULE_SPD)->count();
            $asmCount = $pendingRequests->where('module_type', RosterScheduleRequest::MODULE_ASSESSMENT)->count();

            $sample = $pendingRequests->take(5)
                ->map(fn (RosterScheduleRequest $r): string => "{$r->request_no} ({$r->employee_name})")
                ->implode('; ');
            $more = $pendingRequests->count() > 5 ? ' and '.($pendingRequests->count() - 5).' more' : '';

            $lines[] = "{$scopePrefix}Pending Schedule Approvals ({$pendingRequests->count()} total: TR {$trCount}, SPD {$spdCount}, ASM {$asmCount}) - {$sample}{$more}";
        }

        if ($unrecordedAlerts !== []) {
            $sampleAlerts = collect($unrecordedAlerts)->take(5)
                ->map(fn (array $row): string => ($row['employee_name'] ?? $row['employee_id'] ?? '-').' ('.($row['station'] ?? '-').')')
                ->implode('; ');
            $moreAlerts = count($unrecordedAlerts) > 5 ? ' and '.(count($unrecordedAlerts) - 5).' more' : '';

            $lines[] = "{$scopePrefix}Unrecorded Scheduled Staff on {$date} (".count($unrecordedAlerts)." unresolved) - {$sampleAlerts}{$moreAlerts}";
        }

        return $lines;
    }
}
