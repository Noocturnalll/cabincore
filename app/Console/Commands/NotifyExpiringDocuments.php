<?php

namespace App\Console\Commands;

use App\Helpers\RoleHelper;
use App\Models\Employee;
use App\Models\ExpiryNotificationLog;
use App\Models\RegistryRecord;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Daily: alerts HR and station PICs across the 3-2-1 month escalation staircase
 * for Airport Pass (PAS), Contract (PKWT), Passport, and ID Card.
 * Deduplicates both per-day (cache) and per-milestone (expiry_notification_logs).
 */
class NotifyExpiringDocuments extends Command
{
    protected $signature = 'hr:notify-expiring {--force : send again even if today was already sent}';

    protected $description = 'Notify HR and station PICs about airport passes, contracts, passports, and ID cards reaching 3-2-1 month milestones';

    /** document => [label, milestone days before due date] */
    private const STEPS = [
        'pas' => ['PAS Bandara', [90, 75, 60, 30, 14, 7, 3, 1, 0, -1]],
        'contract' => ['Kontrak', [90, 75, 60, 30, 14, 7, 3, 1, 0, -1]],
        'passport' => ['Paspor', [180, 90, 60, 30, 14, 7, 3, 1, 0, -1]],
        'id_card' => ['ID Card', [90, 75, 60, 30, 14, 7, 3, 1, 0, -1]],
    ];

    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $key = 'hr-documents-notify:'.today()->toDateString();

        if (! $force && ! Cache::add($key, 1, now()->addDay())) {
            $this->info('Pengingat dokumen hari ini sudah dikirim.');

            return self::SUCCESS;
        }

        $lines = [];
        $stationLines = [];
        $logsToPersist = [];
        $total = 0;

        foreach (self::STEPS as $doc => [$label, $days]) {
            foreach ($days as $d) {
                $targetDate = today()->addDays($d)->toDateString();
                $entries = $this->due($doc, $targetDate);

                if ($entries->isEmpty()) {
                    continue;
                }

                // Filter out items already logged at this exact milestone & due date unless --force
                if (! $force) {
                    $alreadySent = ExpiryNotificationLog::query()
                        ->where('subject_type', $doc)
                        ->whereDate('due_date', $targetDate)
                        ->where('milestone_days', $d)
                        ->pluck('subject_key')
                        ->all();
                    $alreadySet = array_flip($alreadySent);

                    $entries = $entries->reject(fn (array $item): bool => isset($alreadySet[$item['key']]))->values();
                    if ($entries->isEmpty()) {
                        continue;
                    }
                }

                $total += $entries->count();
                $when = match (true) {
                    $d > 0 => "{$d} hari lagi",
                    $d === 0 => 'berakhir hari ini',
                    default => 'sudah kedaluwarsa kemarin',
                };

                $labels = $entries->pluck('display');
                $names = $labels->take(5)->implode('; ');
                $more = $labels->count() > 5 ? ' dan '.($labels->count() - 5).' lainnya' : '';
                $lines[] = "{$label} {$when}: {$entries->count()} orang - {$names}{$more}";

                // Collect station-grouped lines for station PICs
                foreach ($entries->groupBy(fn (array $item): string => $item['station'] !== '' ? $item['station'] : 'UNASSIGNED') as $sta => $staEntries) {
                    if ($sta === 'UNASSIGNED') {
                        continue;
                    }
                    $staNames = $staEntries->pluck('display')->take(5)->implode('; ');
                    $staMore = $staEntries->count() > 5 ? ' dan '.($staEntries->count() - 5).' lainnya' : '';
                    $stationLines[$sta][] = "{$label} {$when}: {$staEntries->count()} orang - {$staNames}{$staMore}";
                }

                foreach ($entries as $item) {
                    $logsToPersist[] = [
                        'subject_type' => $doc,
                        'subject_key' => $item['key'],
                        'due_date' => $targetDate,
                        'milestone_days' => $d,
                        'sent_at' => now(),
                    ];
                }
            }
        }

        if ($total === 0) {
            $this->info('Tidak ada dokumen pada ambang pengingat hari ini.');

            return self::SUCCESS;
        }

        $centralRoles = Role::whereIn('name', [
            RoleHelper::ADMIN_HC,
            RoleHelper::MANAGER,
            RoleHelper::SUPER_ADMIN,
            RoleHelper::ADMIN_DOCUMENT,
            RoleHelper::DEPUTY,
        ])->pluck('name')->all();

        $centralRecipients = $centralRoles
            ? User::role($centralRoles)->where('status', 'active')->get()->unique('id')
            : collect();

        foreach ($centralRecipients as $user) {
            $user->notify(new SystemNotification([
                'type' => 'warning',
                'title' => 'Dokumen karyawan mendekati habis',
                'message' => implode("\n", $lines),
                'domain' => 'documents',
                'route' => 'hr.employees',
                'url' => route('hr.employees', ['tier' => 'urgent']),
            ]));
        }

        // Notify active station PICs not already in central recipients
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
                    if (! $user->can('hr.view')) {
                        return;
                    }
                    $sta = strtoupper(trim((string) $user->station));
                    if (! isset($stationLines[$sta])) {
                        return;
                    }
                    $stationRecipientCount++;
                    $user->notify(new SystemNotification([
                        'type' => 'warning',
                        'title' => "Dokumen karyawan station {$sta} mendekati habis",
                        'message' => implode("\n", $stationLines[$sta]),
                        'domain' => 'documents',
                        'route' => 'hr.employees',
                        'url' => route('hr.employees', ['tier' => 'urgent', 'station' => $sta]),
                    ]));
                });
        }

        if ($logsToPersist !== []) {
            ExpiryNotificationLog::insertOrIgnore($logsToPersist);
        }

        $recipientCount = $centralRecipients->count() + $stationRecipientCount;
        $this->info("Pengingat {$total} dokumen dikirim ke {$recipientCount} penerima.");

        return self::SUCCESS;
    }

    /**
     * @return Collection<int, array{key: string, display: string, station: string}>
     */
    private function due(string $doc, string $date): Collection
    {
        $active = fn ($q) => $q->whereNull('resign_date')->where(fn ($w) => $w->whereNull('status')->orWhere('status', '!=', 'Resign'));
        $label = fn (string $name, string $id): string => trim("{$name} ({$id})");

        return match ($doc) {
            'pas' => RegistryRecord::where('module', 'pas')->whereDate('due_date', $date)->get()
                ->map(function (RegistryRecord $r) use ($label): array {
                    $nik = strtoupper(trim((string) ($r->data['nik'] ?? '-')));
                    $holder = trim((string) ($r->data['holder'] ?? $r->title));
                    $airport = strtoupper(trim((string) ($r->data['airport'] ?? '')));

                    return [
                        'key' => Str::limit("pas:{$nik}:{$r->id}", 118, ''),
                        'display' => $label($holder, $nik),
                        'station' => $airport,
                    ];
                }),
            'contract' => $active(Employee::query())->where('contract_type', 'PKWT')->whereDate('contract_end', $date)->orderBy('name')->get()
                ->map(fn (Employee $e): array => [
                    'key' => Str::limit('contract:'.strtoupper(trim((string) $e->nik)), 118, ''),
                    'display' => $label($e->name, $e->nik),
                    'station' => strtoupper(trim((string) ($e->station ?? ''))),
                ]),
            'passport' => $active(Employee::query())->whereDate('passport_expiry', $date)->orderBy('name')->get()
                ->map(fn (Employee $e): array => [
                    'key' => Str::limit('passport:'.strtoupper(trim((string) $e->nik)), 118, ''),
                    'display' => $label($e->name, $e->nik),
                    'station' => strtoupper(trim((string) ($e->station ?? ''))),
                ]),
            'id_card' => $active(Employee::query())->whereDate('id_card_expiry', $date)->orderBy('name')->get()
                ->map(fn (Employee $e): array => [
                    'key' => Str::limit('id_card:'.strtoupper(trim((string) $e->nik)), 118, ''),
                    'display' => $label($e->name, $e->nik),
                    'station' => strtoupper(trim((string) ($e->station ?? ''))),
                ]),
            default => collect(),
        };
    }
}
