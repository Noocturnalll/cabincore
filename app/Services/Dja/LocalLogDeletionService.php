<?php

namespace App\Services\Dja;

use App\Models\AuditLog;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Models\DailyJobAssignment;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use App\Services\Dashboard\DashboardSummarySyncService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Deletes WO / DMI / NSRDI / CML records strictly from the local CBM database.
 *
 * Never writes to or deletes from Google Spreadsheet R01 — removing a record here
 * cleans only the local database (and soft-deletes an orphaned local DJA header
 * when no other child logs reference it), whereas removing a task from GSS R01
 * is propagated into the local database during Google Sheets sync.
 */
class LocalLogDeletionService
{
    /**
     * Delete a single log strictly from the local database.
     *
     * @return array{kind: string, doc_no: string, ac_reg: string, dja_cleaned: bool}
     */
    public function deleteLog(Model $log, string $moduleKey, ?User $user = null): array
    {
        $user ??= auth()->user();
        $this->authorize($log, $moduleKey, $user);

        $meta = $this->describeLog($log);
        $djaCleaned = false;

        DB::transaction(function () use ($log, $user, $meta, &$djaCleaned): void {
            $djaId = ! empty($log->dja_id) ? (int) $log->dja_id : null;

            $log->delete();

            if ($djaId !== null) {
                $djaCleaned = $this->softDeleteOrphanedLocalDja($djaId);
            }

            if ($user) {
                $sourceTag = $meta['is_planned'] ? 'Planned/DJA' : 'Unplanned';
                $detailParts = array_filter([
                    $meta['ac_reg'] !== '' ? $meta['ac_reg'] : null,
                    $meta['station'] !== '' ? $meta['station'] : null,
                    $sourceTag,
                ]);
                $context = $detailParts !== [] ? ' ('.implode(' · ', $detailParts).')' : '';

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'Hapus '.$meta['kind'].' (Lokal)',
                    'description' => "{$meta['kind']} {$meta['doc_no']}{$context} dihapus dari database lokal (GSS R01 tidak berubah)",
                    'ip_address' => request()?->ip(),
                ]);
            }
        });

        app(DashboardSummarySyncService::class)->invalidateAll();

        return [
            'kind' => $meta['kind'],
            'doc_no' => $meta['doc_no'],
            'ac_reg' => $meta['ac_reg'],
            'dja_cleaned' => $djaCleaned,
        ];
    }

    /**
     * Bulk delete multiple logs strictly from the local database.
     *
     * @param  class-string<Model>  $modelClass
     * @param  array<int, int|string>  $ids
     */
    public function deleteMany(string $modelClass, array $ids, string $moduleKey, ?User $user = null): int
    {
        $user ??= auth()->user();
        RbacTierService::authorizeWrite($user);
        if ($user) {
            ModulePermissionService::authorizeManage($user, $moduleKey);
        }

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        if ($cleanIds === []) {
            return 0;
        }

        $logs = $modelClass::whereIn('id', $cleanIds)->get();
        if ($logs->isEmpty()) {
            return 0;
        }

        $deletedCount = 0;
        $docSamples = [];
        $kindLabel = 'LOG';

        DB::transaction(function () use ($logs, $user, &$deletedCount, &$docSamples, &$kindLabel): void {
            foreach ($logs as $log) {
                $this->authorizeStationScope($log, $user);
                $meta = $this->describeLog($log);
                $kindLabel = $meta['kind'];
                $djaId = ! empty($log->dja_id) ? (int) $log->dja_id : null;

                $log->delete();

                if ($djaId !== null) {
                    $this->softDeleteOrphanedLocalDja($djaId);
                }

                if (count($docSamples) < 5 && $meta['doc_no'] !== '-') {
                    $docSamples[] = $meta['doc_no'];
                }
                $deletedCount++;
            }

            if ($user && $deletedCount > 0) {
                $sampleText = $docSamples !== []
                    ? ' ('.implode(', ', $docSamples).($deletedCount > count($docSamples) ? ', dll.' : '').')'
                    : '';

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'Hapus Massal '.$kindLabel.' (Lokal)',
                    'description' => "{$deletedCount} data {$kindLabel}{$sampleText} dihapus dari database lokal (GSS R01 tidak berubah)",
                    'ip_address' => request()?->ip(),
                ]);
            }
        });

        if ($deletedCount > 0) {
            app(DashboardSummarySyncService::class)->invalidateAll();
        }

        return $deletedCount;
    }

    private function authorize(Model $log, string $moduleKey, ?User $user): void
    {
        RbacTierService::authorizeWrite($user);
        if ($user) {
            ModulePermissionService::authorizeManage($user, $moduleKey);
        }
        $this->authorizeStationScope($log, $user);
    }

    private function authorizeStationScope(Model $log, ?User $user): void
    {
        if (! $user) {
            return;
        }

        $allowedStations = CbmStation::operationalStationsForUser($user);
        if ($allowedStations === null) {
            return;
        }

        $sta = $log instanceof CmlLog
            ? strtoupper(trim((string) ($log->station ?? '')))
            : strtoupper(trim((string) ($log->act_station ?: ($log->plan_station ?: ''))));

        if ($sta === '' && ! empty($log->dja_id)) {
            $sta = strtoupper(trim((string) DailyJobAssignment::whereKey($log->dja_id)->value('station')));
        }

        abort_unless(
            $sta !== '' && in_array($sta, $allowedStations, true),
            403,
            'Anda tidak memiliki akses untuk menghapus data station lain.'
        );
    }

    /**
     * Soft-delete a local DailyJobAssignment only when no local child logs remain attached to it.
     */
    private function softDeleteOrphanedLocalDja(int $djaId): bool
    {
        $dja = DailyJobAssignment::find($djaId);
        if (! $dja) {
            return false;
        }

        $hasOtherChildren = WoLog::where('dja_id', $djaId)->exists()
            || DmiLog::where('dja_id', $djaId)->exists()
            || NsrdiLog::where('dja_id', $djaId)->exists()
            || CmlLog::where('dja_id', $djaId)->exists();

        if ($hasOtherChildren) {
            return false;
        }

        $dja->delete();

        return true;
    }

    /**
     * @return array{kind: string, doc_no: string, ac_reg: string, station: string, is_planned: bool}
     */
    private function describeLog(Model $log): array
    {
        $kind = match (true) {
            $log instanceof WoLog => 'WO',
            $log instanceof DmiLog => 'DMI',
            $log instanceof NsrdiLog => 'NSRDI',
            $log instanceof CmlLog => strtoupper((string) ($log->kind ?: 'CML')),
            default => class_basename($log),
        };

        $docNo = trim((string) (
            $log->wo_number
            ?? $log->dmi_number
            ?? $log->nsrdi_number
            ?? $log->no_doc
            ?? ('#'.$log->getKey())
        ));

        $station = $log instanceof CmlLog
            ? strtoupper(trim((string) ($log->station ?? '')))
            : strtoupper(trim((string) ($log->act_station ?: ($log->plan_station ?: ''))));

        return [
            'kind' => $kind,
            'doc_no' => $docNo !== '' ? $docNo : ('#'.$log->getKey()),
            'ac_reg' => strtoupper(trim((string) ($log->aircraft_registration ?? ''))),
            'station' => $station,
            'is_planned' => ! empty($log->dja_id),
        ];
    }
}
