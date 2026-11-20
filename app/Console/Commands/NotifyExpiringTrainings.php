<?php

namespace App\Console\Commands;

use App\Helpers\RoleHelper;
use App\Models\EmployeeTraining;
use App\Models\ExpiryNotificationLog;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Daily: synchronizes training status against the 3-month (early notice) expiry horizon
 * and notifies HR & station PICs along the 3-2-1 month escalation staircase
 * ([90, 75, 60, 30, 14, 7, 3, 1, 0, -1] days) with persistent milestone deduplication.
 */
class NotifyExpiringTrainings extends Command
{
    protected $signature = 'training:notify-expiring {--force : send again even if today was already sent}';

    protected $description = 'Refresh training status against 3-month window and notify HR/station PICs at 3-2-1 month milestones';

    /** days left => label */
    private const STEPS = [
        90 => '90 hari lagi (Early Notice 3 Bln)',
        75 => '75 hari lagi (3-2 Bln)',
        60 => '60 hari lagi (Need Attention 2 Bln)',
        30 => '30 hari lagi (Critical <= 1 Bln)',
        14 => '14 hari lagi (Critical)',
        7 => '7 hari lagi (Critical)',
        3 => '3 hari lagi (Urgent)',
        1 => '1 hari lagi (Besok berakhir)',
        0 => 'berakhir hari ini',
        -1 => 'baru kedaluwarsa kemarin',
    ];

    public function handle(): int
    {
        $refreshed = self::refreshStatuses();
        $force = (bool) $this->option('force');

        $key = 'training-notify:'.today()->toDateString();
        if (! $force && ! Cache::add($key, 1, now()->addDay())) {
            $this->info("Status diperbarui: {$refreshed}. Pengingat hari ini sudah dikirim.");

            return self::SUCCESS;
        }

        $lines = [];
        $stationLines = [];
        $logsToPersist = [];
        $total = 0;

        foreach (self::STEPS as $days => $label) {
            $date = today()->addDays($days)->toDateString();
            $rows = EmployeeTraining::query()
                ->whereDate('expiry_date', $date)
                ->orderBy('employee_name')
                ->get(['id', 'employee_nik', 'employee_name', 'training_course_id', 'course_name', 'station']);

            if ($rows->isEmpty()) {
                continue;
            }

            $keyForRow = static function (EmployeeTraining $r): string {
                $nik = strtoupper(trim((string) $r->employee_nik));
                $courseRef = $r->training_course_id ? "c{$r->training_course_id}" : substr(md5((string) $r->course_name), 0, 12);

                return Str::limit("{$nik}|{$courseRef}", 118, '');
            };

            if (! $force) {
                $alreadySent = ExpiryNotificationLog::query()
                    ->where('subject_type', 'training')
                    ->whereDate('due_date', $date)
                    ->where('milestone_days', $days)
                    ->pluck('subject_key')
                    ->all();
                $alreadySet = array_flip($alreadySent);

                $rows = $rows->reject(fn (EmployeeTraining $r): bool => isset($alreadySet[$keyForRow($r)]))->values();
                if ($rows->isEmpty()) {
                    continue;
                }
            }

            $total += $rows->count();
            $names = $rows->take(5)->map(fn (EmployeeTraining $r): string => "{$r->employee_name} ({$r->course_name})")->implode('; ');
            $more = $rows->count() > 5 ? ' dan '.($rows->count() - 5).' lainnya' : '';
            $lines[] = "{$label}: {$rows->count()} sertifikat - {$names}{$more}";

            foreach ($rows->groupBy(fn (EmployeeTraining $r): string => strtoupper(trim((string) ($r->station ?: '')))) as $sta => $staRows) {
                if ($sta === '') {
                    continue;
                }
                $staNames = $staRows->take(5)->map(fn (EmployeeTraining $r): string => "{$r->employee_name} ({$r->course_name})")->implode('; ');
                $staMore = $staRows->count() > 5 ? ' dan '.($staRows->count() - 5).' lainnya' : '';
                $stationLines[$sta][] = "{$label}: {$staRows->count()} sertifikat - {$staNames}{$staMore}";
            }

            foreach ($rows as $r) {
                $logsToPersist[] = [
                    'subject_type' => 'training',
                    'subject_key' => $keyForRow($r),
                    'due_date' => $date,
                    'milestone_days' => $days,
                    'sent_at' => now(),
                ];
            }
        }

        if ($total === 0) {
            $this->info("Status diperbarui: {$refreshed}. Tidak ada sertifikat pada ambang peringatan hari ini.");

            return self::SUCCESS;
        }

        $centralRoles = Role::whereIn('name', [
            RoleHelper::ADMIN_HC,
            RoleHelper::MANAGER,
            RoleHelper::SUPER_ADMIN,
            RoleHelper::DEPUTY,
        ])->pluck('name')->all();

        $centralRecipients = $centralRoles
            ? User::role($centralRoles)->where('status', 'active')->get()->unique('id')
            : collect();

        foreach ($centralRecipients as $user) {
            $user->notify(new SystemNotification([
                'type' => 'warning',
                'title' => 'Training mendekati kedaluwarsa',
                'message' => implode("\n", $lines),
                'domain' => 'training',
                'route' => 'hr.training',
                'url' => route('hr.training', ['tab' => 'recurrent', 'urgency' => 'urgent']),
            ]));
        }

        // Notify active station PICs for their station only (without double-notifying central users)
        $centralIds = $centralRecipients->pluck('id')->all();
        $stationRecipientCount = 0;

        if ($stationLines !== []) {
            User::query()
                ->where('status', 'active')
                ->whereNotNull('station')
                ->where('station', '!=', '')
                ->whereNotIn('id', $centralIds)
                ->get()
                ->each(function (User $user) use ($stationLines, &$stationRecipientCount): void {
                    if (! $user->canAny(['hr.view', 'registry.training.view', 'workforce.request'])) {
                        return;
                    }
                    $sta = strtoupper(trim((string) $user->station));
                    if (! isset($stationLines[$sta])) {
                        return;
                    }
                    $stationRecipientCount++;
                    $user->notify(new SystemNotification([
                        'type' => 'warning',
                        'title' => "Training station {$sta} mendekati kedaluwarsa",
                        'message' => implode("\n", $stationLines[$sta]),
                        'domain' => 'training',
                        'route' => 'hr.training',
                        'url' => route('hr.training', ['tab' => 'recurrent', 'urgency' => 'urgent', 'station' => $sta]),
                    ]));
                });
        }

        if ($logsToPersist !== []) {
            ExpiryNotificationLog::insertOrIgnore($logsToPersist);
        }

        $recipientCount = $centralRecipients->count() + $stationRecipientCount;
        $this->info("Status diperbarui: {$refreshed}. Pengingat {$total} sertifikat dikirim ke {$recipientCount} penerima.");

        return self::SUCCESS;
    }

    /**
     * Keeps `valid` / `expiring_soon` / `expired` synchronized with the 3-month (`hr.training.early`) threshold.
     * Leaves `scheduled`, `unscheduled`, and null-expiry records untouched.
     *
     * @return int rows whose status changed
     */
    public static function refreshStatuses(): int
    {
        $today = today()->toDateString();
        $earlyMonths = (int) config('hr.training.early', 3);
        $soon = today()->addMonthsNoOverflow($earlyMonths)->toDateString();
        $changed = 0;

        $changed += EmployeeTraining::whereNotNull('expiry_date')->whereIn('status', ['valid', 'expiring_soon'])
            ->whereDate('expiry_date', '<', $today)->update(['status' => 'expired']);
        $changed += EmployeeTraining::whereNotNull('expiry_date')->whereIn('status', ['valid', 'expired'])
            ->whereDate('expiry_date', '>=', $today)->whereDate('expiry_date', '<=', $soon)->update(['status' => 'expiring_soon']);
        $changed += EmployeeTraining::whereNotNull('expiry_date')->whereIn('status', ['expiring_soon', 'expired'])
            ->whereDate('expiry_date', '>', $soon)->update(['status' => 'valid']);

        return $changed;
    }
}
