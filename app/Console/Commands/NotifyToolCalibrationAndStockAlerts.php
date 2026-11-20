<?php

namespace App\Console\Commands;

use App\Helpers\RoleHelper;
use App\Models\CbmStation;
use App\Models\ToolEquipment;
use App\Models\ToolPicAssignment;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;

/**
 * Daily: scans Tools & Equipment for calibration due (<= H-30 or expired) and low stock (< min_stock),
 * then sends consolidated alerts to central management and targeted alerts per KORHUB station scope.
 */
class NotifyToolCalibrationAndStockAlerts extends Command
{
    protected $signature = 'tools:notify-alerts {--force : send again even if today was already sent}';

    protected $description = 'Notify Korhub & Central about tools calibration due (<= 30 days / expired) and low stock items';

    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $cacheKey = 'tools-alerts-notify:'.today()->toDateString();

        if (! $force && ! Cache::add($cacheKey, 1, now()->addDay())) {
            $this->info('Alert tools & kalibrasi hari ini sudah dikirim.');

            return self::SUCCESS;
        }

        $today = today();
        $horizon = today()->addDays(30);

        $items = ToolEquipment::with('airport')->get();

        $expiredCal = $items->filter(fn (ToolEquipment $t): bool => $t->calibration_expiry !== null && $t->calibration_expiry->lt($today))->values();
        $dueCal = $items->filter(fn (ToolEquipment $t): bool => $t->calibration_expiry !== null && $t->calibration_expiry->gte($today) && $t->calibration_expiry->lte($horizon))->values();
        $lowStock = $items->filter(fn (ToolEquipment $t): bool => $t->isLowStock())->values();

        if ($expiredCal->isEmpty() && $dueCal->isEmpty() && $lowStock->isEmpty()) {
            $this->info('Tidak ada alert kalibrasi (H-30) maupun stok kritis hari ini.');

            return self::SUCCESS;
        }

        // 1. Central Management (General)
        $centralRoleNames = Role::whereIn('name', [
            RoleHelper::SUPER_ADMIN,
            RoleHelper::MANAGER,
            RoleHelper::PEMBINA,
            RoleHelper::PIC_CBM_PRODUCTION,
        ])->pluck('name')->all();

        $centralUsers = $centralRoleNames !== []
            ? User::role($centralRoleNames)->where('status', 'active')->get()->unique('id')
            : collect();

        $centralMessage = $this->formatSummary($expiredCal, $dueCal, $lowStock);

        foreach ($centralUsers as $user) {
            $user->notify(new SystemNotification([
                'type' => $expiredCal->isNotEmpty() || $lowStock->isNotEmpty() ? 'danger' : 'warning',
                'title' => 'Alert Kalibrasi & Stok Kritis Tools',
                'message' => $centralMessage,
                'domain' => 'tools_equipment',
                'route' => 'tools.equipment',
                'url' => route('tools.equipment', ['alert' => 'low_stock']),
            ]));
        }

        $centralIds = $centralUsers->pluck('id')->all();

        // 2. Targeted Per-KORHUB recipients (only stations they supervise)
        $korhubUsers = $this->resolveKorhubRecipients($centralIds);
        $korhubNotified = 0;

        foreach ($korhubUsers as $user) {
            $stations = CbmStation::stationsForUser($user);
            if ($stations === null || $stations === []) {
                continue;
            }

            $uExpired = $expiredCal->filter(fn (ToolEquipment $t): bool => in_array(strtoupper((string) ($t->airport?->kode ?? '')), $stations, true))->values();
            $uDue = $dueCal->filter(fn (ToolEquipment $t): bool => in_array(strtoupper((string) ($t->airport?->kode ?? '')), $stations, true))->values();
            $uLow = $lowStock->filter(fn (ToolEquipment $t): bool => in_array(strtoupper((string) ($t->airport?->kode ?? '')), $stations, true))->values();

            if ($uExpired->isEmpty() && $uDue->isEmpty() && $uLow->isEmpty()) {
                continue;
            }

            $korhubLabel = implode(', ', CbmStation::korhubsForUser($user)) ?: implode(', ', $stations);
            $user->notify(new SystemNotification([
                'type' => $uExpired->isNotEmpty() || $uLow->isNotEmpty() ? 'danger' : 'warning',
                'title' => "Alert Tools ({$korhubLabel})",
                'message' => $this->formatSummary($uExpired, $uDue, $uLow),
                'domain' => 'tools_equipment',
                'route' => 'tools.equipment',
                'url' => route('tools.equipment', ['alert' => 'low_stock']),
            ]));
            $korhubNotified++;
        }

        $this->info("Alert terkirim: {$centralUsers->count()} pusat, {$korhubNotified} Korhub (Expired: {$expiredCal->count()}, H-30: {$dueCal->count()}, Low Stock: {$lowStock->count()}).");

        return self::SUCCESS;
    }

    /**
     * @param  Collection<int, ToolEquipment>  $expiredCal
     * @param  Collection<int, ToolEquipment>  $dueCal
     * @param  Collection<int, ToolEquipment>  $lowStock
     */
    private function formatSummary(Collection $expiredCal, Collection $dueCal, Collection $lowStock): string
    {
        $lines = [];

        if ($expiredCal->isNotEmpty()) {
            $sample = $expiredCal->take(4)->map(fn (ToolEquipment $t): string => "{$t->nama} (".($t->airport?->kode ?? '-').')')->implode('; ');
            $more = $expiredCal->count() > 4 ? ' +'.($expiredCal->count() - 4).' lainnya' : '';
            $lines[] = "Kalibrasi Expired ({$expiredCal->count()}): {$sample}{$more}";
        }

        if ($dueCal->isNotEmpty()) {
            $sample = $dueCal->take(4)->map(fn (ToolEquipment $t): string => "{$t->nama} (".($t->airport?->kode ?? '-').', '.$t->calibration_expiry->format('d M Y').')')->implode('; ');
            $more = $dueCal->count() > 4 ? ' +'.($dueCal->count() - 4).' lainnya' : '';
            $lines[] = "Kalibrasi <= 30 Hari ({$dueCal->count()}): {$sample}{$more}";
        }

        if ($lowStock->isNotEmpty()) {
            $sample = $lowStock->take(4)->map(fn (ToolEquipment $t): string => "{$t->nama} (".($t->airport?->kode ?? '-').": {$t->stok}/{$t->min_stock})")->implode('; ');
            $more = $lowStock->count() > 4 ? ' +'.($lowStock->count() - 4).' lainnya' : '';
            $lines[] = "Stok Kritis ({$lowStock->count()}): {$sample}{$more}";
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, int>  $excludeIds
     * @return Collection<int, User>
     */
    private function resolveKorhubRecipients(array $excludeIds): Collection
    {
        $korhubRoleNames = Role::whereIn('name', RoleHelper::KORHUB_ROLES)->pluck('name')->all();
        $roleUserIds = $korhubRoleNames !== []
            ? User::role($korhubRoleNames)->where('status', 'active')->pluck('id')->all()
            : [];

        $assignedUserIds = ToolPicAssignment::query()
            ->where('role_type', ToolPicAssignment::ROLE_KORHUB)
            ->pluck('user_id')
            ->all();

        $ids = array_values(array_diff(array_unique(array_merge($roleUserIds, $assignedUserIds)), $excludeIds));

        if ($ids === []) {
            return collect();
        }

        return User::whereIn('id', $ids)->where('status', 'active')->get();
    }
}
