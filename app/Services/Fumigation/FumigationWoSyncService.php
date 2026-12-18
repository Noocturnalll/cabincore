<?php

namespace App\Services\Fumigation;

use App\Models\FumigationWo;
use App\Models\WoLog;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Schema;

/**
 * Synchronizes fumigation and pest-control work orders from `wo_logs`
 * (both planned DJA WO and Unplanned WO) into `fumigation_wos`.
 */
class FumigationWoSyncService
{
    /**
     * Regex matching aircraft fumigation / pest control / disinsection jobs while avoiding potable water disinfection.
     */
    public const FUMIGATION_PATTERN = '/(FUMIG|PEST[\s\-]*CONTROL|DISINSECT|DISINSEKSI|BAIT[\s\-]*STATION|BIT[\s\-]*STATION|FOGGING|COCKROACH|KECOA|\bINSECT)/i';

    /** @var array<int, string> */
    private const SQL_LIKE_TOKENS = [
        'fumig',
        'pest',
        'disinsect',
        'disinseksi',
        'bait',
        'fogging',
        'cockroach',
        'kecoa',
        'insect',
    ];

    /**
     * Determine whether any provided text belongs to fumigation / pest-control work.
     */
    public static function isFumigationText(?string ...$texts): bool
    {
        foreach ($texts as $text) {
            $value = trim((string) $text);
            if ($value !== '' && preg_match(self::FUMIGATION_PATTERN, $value) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether a WoLog represents a fumigation or pest-control job.
     */
    public static function isFumigationWo(WoLog $wo): bool
    {
        return self::isFumigationText(
            $wo->description,
            $wo->task_card_description,
            $wo->task_card,
            $wo->wo_category
        );
    }

    /**
     * Sync a single WoLog record into `fumigation_wos` if it matches fumigation/pest-control criteria.
     */
    public function syncFromWoLog(WoLog $wo): ?FumigationWo
    {
        if (! Schema::hasTable('fumigation_wos')) {
            return null;
        }

        $hasWoLogId = Schema::hasColumn('fumigation_wos', 'wo_log_id');

        if (! self::isFumigationWo($wo)) {
            if (! $wo->wasRecentlyCreated && $hasWoLogId) {
                $this->removeSyncedForWoLog($wo);
            }

            return null;
        }

        $dja = $wo->relationLoaded('dailyJobAssignment')
            ? $wo->dailyJobAssignment
            : ($wo->dja_id ? $wo->dailyJobAssignment()->first() : null);

        $woNumber = strtoupper(trim((string) ($wo->wo_number ?: 'WO-'.$wo->id)));
        $reg = strtoupper(trim((string) ($wo->aircraft_registration ?: 'PK-XXX')));
        $status = $this->normalizeStatus($wo->status, empty($wo->dja_id));

        $rawDate = ($status === 'Closed' ? $wo->close_date : null)
            ?? $wo->date
            ?? $wo->plan_date
            ?? $dja?->date
            ?? $wo->refresh_date
            ?? $wo->created_at;
        $dateStr = $this->formatDate($rawDate) ?? now()->toDateString();

        $station = strtoupper(trim((string) ($wo->act_station ?: $wo->plan_station ?: $dja?->station ?: 'CGK')));
        $operator = strtoupper(trim((string) ($wo->operator ?: ''))) ?: null;
        $description = $this->resolveDescription($wo);
        $source = ! empty($wo->dja_id) ? 'DJA WO' : 'Unplanned WO';

        $workGroup = trim((string) ($wo->work_group ?? '')) ?: null;
        $woRemarks = trim((string) ($wo->reason_open ?: $wo->remarks_ppc_to_lm ?: '')) ?: null;

        $existing = null;
        if ($hasWoLogId) {
            $existing = FumigationWo::query()->where('wo_log_id', $wo->id)->first();
        }
        if (! $existing) {
            $existing = FumigationWo::query()
                ->where('wo_number', $woNumber)
                ->where('aircraft_registration', $reg)
                ->first();
        }

        if ($existing) {
            $updates = [
                'wo_number' => $woNumber,
                'aircraft_registration' => $reg,
                'date' => $dateStr,
                'station' => $station,
                'operator' => $operator,
                'description' => $description,
                'status' => $status,
                'source' => $existing->source === 'Manual Record' ? 'Manual Record' : $source,
            ];

            if ($hasWoLogId) {
                $updates['wo_log_id'] = $wo->id;
            }

            if (trim((string) ($existing->performed_by ?? '')) === '' && $workGroup !== null) {
                $updates['performed_by'] = $workGroup;
            }

            if (trim((string) ($existing->remarks ?? '')) === '' && $woRemarks !== null) {
                $updates['remarks'] = $woRemarks;
            }

            $existing->fill($updates);
            $existing->save();
            $existing->wasRecentlyCreated = false;

            return $existing;
        }

        $payload = [
            'wo_number' => $woNumber,
            'aircraft_registration' => $reg,
            'date' => $dateStr,
            'station' => $station,
            'operator' => $operator,
            'description' => $description,
            'status' => $status,
            'performed_by' => $workGroup,
            'remarks' => $woRemarks,
            'source' => $source,
        ];

        if ($hasWoLogId) {
            $payload['wo_log_id'] = $wo->id;
        }

        return FumigationWo::create($payload);
    }

    /**
     * Remove auto-synced `fumigation_wos` entries linked to a deleted or reclassified WoLog.
     */
    public function removeSyncedForWoLog(WoLog $wo): void
    {
        if (! Schema::hasTable('fumigation_wos') || ! Schema::hasColumn('fumigation_wos', 'wo_log_id')) {
            return;
        }

        FumigationWo::query()
            ->where('wo_log_id', $wo->id)
            ->whereIn('source', ['DJA WO', 'Unplanned WO'])
            ->delete();
    }

    /**
     * Backfill all matching fumigation/pest-control work orders from `wo_logs` into `fumigation_wos`.
     *
     * @return array{scanned: int, created: int, updated: int}
     */
    public function syncAllFromWoLogs(): array
    {
        if (! Schema::hasTable('fumigation_wos') || ! Schema::hasTable('wo_logs')) {
            return [
                'scanned' => 0,
                'created' => 0,
                'updated' => 0,
            ];
        }

        $scanned = 0;
        $created = 0;
        $updated = 0;

        WoLog::query()
            ->with('dailyJobAssignment')
            ->where(function ($query): void {
                foreach (self::SQL_LIKE_TOKENS as $token) {
                    $pattern = '%'.$token.'%';
                    $query->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(COALESCE(task_card_description, \'\')) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(COALESCE(task_card, \'\')) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(COALESCE(wo_category, \'\')) LIKE ?', [$pattern]);
                }
            })
            ->orderBy('id')
            ->chunk(200, function ($logs) use (&$scanned, &$created, &$updated): void {
                foreach ($logs as $wo) {
                    $scanned++;
                    $record = $this->syncFromWoLog($wo);
                    if (! $record) {
                        continue;
                    }

                    if ($record->wasRecentlyCreated) {
                        $created++;
                    } else {
                        $updated++;
                    }
                }
            });

        return [
            'scanned' => $scanned,
            'created' => $created,
            'updated' => $updated,
        ];
    }

    private function resolveDescription(WoLog $wo): string
    {
        $desc = trim((string) ($wo->description ?: $wo->task_card_description ?: 'Fumigation Work Order'));
        $taskCard = trim((string) ($wo->task_card ?? ''));

        if ($taskCard !== '' && ! str_contains(strtoupper($desc), strtoupper($taskCard))) {
            return "{$desc} [{$taskCard}]";
        }

        return $desc;
    }

    private function normalizeStatus(?string $status, bool $isUnplanned): string
    {
        $raw = strtolower(trim((string) ($status ?? '')));
        if ($raw === 'closed') {
            return 'Closed';
        }
        if ($raw === 'in progress' || $raw === 'in_progress') {
            return 'In Progress';
        }
        if ($raw === 'open') {
            return 'Open';
        }

        return $isUnplanned ? 'Closed' : 'Open';
    }

    private function formatDate(mixed $raw): ?string
    {
        if (empty($raw)) {
            return null;
        }

        if ($raw instanceof CarbonInterface) {
            return $raw->toDateString();
        }

        try {
            return Carbon::parse((string) $raw)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
