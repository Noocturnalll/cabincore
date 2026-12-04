<?php

namespace App\Services\Dja;

use App\Models\CmlLog;
use App\Models\DailyJobAssignment;
use App\Models\DjaSyncReview;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\WoLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Matches imported DJA assignments (and parked review candidates) with existing Daily Report logs
 * by normalized document number so Planned vs Unplanned classifications stay accurate regardless of
 * whether DJA or Daily Report was imported first.
 */
class DjaDailyReportMatcher
{
    public static function normalizeDoc(?string $value): ?string
    {
        $clean = strtoupper(trim((string) preg_replace('/\s+/', ' ', (string) $value)));
        if ($clean === '' || $clean === '-' || $clean === '---' || $clean === 'N/A' || $clean === 'NA') {
            return null;
        }

        return $clean;
    }

    /**
     * Collects all existing non-empty document numbers from Daily Report tables.
     *
     * @return array<string, true>
     */
    public function collectExistingDocNumbers(): array
    {
        $docs = [];

        $collect = static function (iterable $values) use (&$docs): void {
            foreach ($values as $value) {
                $norm = self::normalizeDoc($value !== null ? (string) $value : null);
                if ($norm !== null) {
                    $docs[$norm] = true;
                }
            }
        };

        $collect(WoLog::query()->whereNotNull('wo_number')->pluck('wo_number'));
        $collect(DmiLog::query()->whereNotNull('dmi_number')->pluck('dmi_number'));
        $collect(NsrdiLog::query()->whereNotNull('nsrdi_number')->pluck('nsrdi_number'));
        $collect(CmlLog::query()->whereNotNull('no_doc')->pluck('no_doc'));

        return $docs;
    }

    /**
     * Links every unlinked Daily Report row (`dja_id IS NULL`) whose document number exists in DJA
     * (or in DjaSyncReview, promoting it into DJA first), leaving non-matching rows as Unplanned.
     *
     * @return array{
     *     matched_total: int,
     *     matched_wo: int,
     *     matched_dmi: int,
     *     matched_nsrdi: int,
     *     matched_cml: int,
     *     remaining_unplanned: int
     * }
     */
    public function reconcile(): array
    {
        $djaByTaskId = [];
        DailyJobAssignment::query()
            ->orderByDesc('id')
            ->get(['id', 'task_id', 'date', 'station', 'description', 'aircraft_registration'])
            ->each(static function (DailyJobAssignment $dja) use (&$djaByTaskId): void {
                $key = self::normalizeDoc($dja->task_id);
                if ($key !== null && ! isset($djaByTaskId[$key])) {
                    $djaByTaskId[$key] = $dja;
                }
            });

        $reviewByTaskId = [];
        DjaSyncReview::query()
            ->whereNotNull('task_id')
            ->orderByRaw('CASE WHEN decision IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('last_seen_at')
            ->orderByDesc('id')
            ->get()
            ->each(static function (DjaSyncReview $review) use (&$reviewByTaskId): void {
                $key = self::normalizeDoc($review->task_id);
                if ($key !== null && ! isset($reviewByTaskId[$key])) {
                    $reviewByTaskId[$key] = $review;
                }
            });

        $persister = app(DjaPersister::class);

        $stats = [
            'matched_total' => 0,
            'matched_wo' => 0,
            'matched_dmi' => 0,
            'matched_nsrdi' => 0,
            'matched_cml' => 0,
            'remaining_unplanned' => 0,
        ];

        $matchTable = function (string $modelClass, string $docCol, string $statKey) use (&$djaByTaskId, &$reviewByTaskId, $persister, &$stats): void {
            /** @var \Illuminate\Database\Eloquent\Collection<int, Model> $rows */
            $rows = $modelClass::query()->whereNull('dja_id')->whereNotNull($docCol)->get();

            foreach ($rows as $log) {
                $key = self::normalizeDoc((string) $log->{$docCol});
                if ($key === null) {
                    continue;
                }

                $dja = $djaByTaskId[$key] ?? null;

                if (! $dja && isset($reviewByTaskId[$key])) {
                    $review = $reviewByTaskId[$key];
                    $payload = is_array($review->payload) ? $review->payload : null;
                    if ($payload !== null && ! empty($payload['kind'])) {
                        $persister->store($payload, $review->spreadsheet_id);
                        $review->update([
                            'decision' => 'accepted',
                            'rule' => 'matched.daily_report',
                            'reason' => 'Ditarik ke Planned karena nomor dokumen cocok dengan Daily Report.',
                            'decided_by' => auth()->id(),
                            'decided_at' => now(),
                        ]);

                        $dja = DailyJobAssignment::query()
                            ->whereRaw('UPPER(TRIM(task_id)) = ?', [$key])
                            ->latest('id')
                            ->first();
                        if ($dja) {
                            $djaByTaskId[$key] = $dja;
                        }
                    }
                }

                if (! $dja) {
                    continue;
                }

                $updates = ['dja_id' => $dja->id];
                $table = $log->getTable();
                if (Schema::hasColumn($table, 'plan_station') && empty($log->plan_station) && ! empty($dja->station)) {
                    $updates['plan_station'] = $dja->station;
                }
                if (Schema::hasColumn($table, 'plan_date') && empty($log->plan_date) && ! empty($dja->date)) {
                    $updates['plan_date'] = $dja->date;
                }
                if ($modelClass === NsrdiLog::class && empty($log->import_source)) {
                    $updates['import_source'] = 'dja';
                }

                $log->forceFill($updates)->save();

                $stats[$statKey]++;
                $stats['matched_total']++;
            }
        };

        $matchTable(WoLog::class, 'wo_number', 'matched_wo');
        $matchTable(DmiLog::class, 'dmi_number', 'matched_dmi');
        $matchTable(NsrdiLog::class, 'nsrdi_number', 'matched_nsrdi');
        $matchTable(CmlLog::class, 'no_doc', 'matched_cml');

        $stats['remaining_unplanned'] = WoLog::whereNull('dja_id')->count()
            + DmiLog::whereNull('dja_id')->count()
            + NsrdiLog::whereNull('dja_id')->count();

        return $stats;
    }
}
