<?php

namespace App\Services\Dja;

use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\NsrdiOverdue;
use App\Models\WoLog;
use App\Services\Nsrdi\NsrdiOverdueSync;
use App\Support\CmlKind;
use Illuminate\Database\Eloquent\Builder;

/**
 * Moves finished WO / DMI / NSRDI logs into the Daily Report (the data bank) by flagging them is_submitted.
 *
 * Operational day: rolls over at 18:00 (DjaPersister::activeDate()). A log dated before the active date is past
 * its cutoff and is archived when it is either
 *   - Closed, or
 *   - Open with BOTH a reason code and remarks (a reason may come from CBM or already be in the planner sheet).
 * Open logs without a complete reason are held back and counted, so they can be chased instead of silently
 * missing from the bank. CML has no flag: the Daily Report lists CML rows older than the active date directly.
 */
class DailyReportArchiver
{
    /** model => [date SQL, code columns, remarks columns, label] */
    private const SOURCES = [
        'wo' => [WoLog::class, 'DATE(date)', ['hold_reason_category', 'code_open'], ['hold_remarks', 'reason_open'], 'WO'],
        'dmi' => [DmiLog::class, 'DATE(date)', ['hold_reason_category'], ['hold_remarks', 'remarks'], 'DMI'],
        'nsrdi' => [NsrdiLog::class, 'DATE(COALESCE(plan_date, report_date))', ['hold_reason_category', 'code_open'], ['hold_remarks', 'reason_open'], 'NSRDI'],
    ];

    public function cutoff(): string
    {
        return DjaPersister::activeDate();
    }

    /**
     * Flag every archivable log. Idempotent.
     *
     * @return array<string, int> kind => number of logs moved to the Daily Report
     */
    public function run(): array
    {
        $moved = [];
        CmlKind::sync();
        foreach (self::SOURCES as $kind => [$model, $dateSql, $codes, $remarks]) {
            $moved[$kind] = $this->pastCutoff($model, $dateSql)
                ->where(fn (Builder $q) => $q
                    ->whereRaw("LOWER(TRIM(COALESCE(status, ''))) = 'closed'")
                    ->orWhere(fn (Builder $open) => $this->hasAny($open, $codes)->where(fn (Builder $r) => $this->hasAny($r, $remarks))))
                ->update(['is_submitted' => true]);
        }

        if (array_sum($moved) > 0 && NsrdiOverdueSync::scopeOpen(NsrdiOverdue::query())->exists()) {
            app(NsrdiOverdueSync::class)->closeFromBank();
        }

        return $moved;
    }

    /**
     * Logs past the cutoff that cannot be archived yet (Open without a complete reason).
     *
     * @return array<string, int> kind => count
     */
    public function held(): array
    {
        $held = [];
        foreach (self::SOURCES as $kind => [$model, $dateSql, $codes, $remarks]) {
            $held[$kind] = $this->pastCutoff($model, $dateSql)
                ->whereRaw("LOWER(TRIM(COALESCE(status, 'open'))) != 'closed'")
                ->where(fn (Builder $q) => $q
                    ->where(fn (Builder $c) => $this->blankAll($c, $codes))
                    ->orWhere(fn (Builder $r) => $this->blankAll($r, $remarks)))
                ->count();
        }

        return $held;
    }

    private function pastCutoff(string $model, string $dateSql): Builder
    {
        return $model::query()->where('is_submitted', false)->whereRaw("{$dateSql} < ?", [$this->cutoff()]);
    }

    /** At least one of the columns holds a non-blank value. */
    private function hasAny(Builder $query, array $columns): Builder
    {
        return $query->where(function (Builder $q) use ($columns) {
            foreach ($columns as $column) {
                $q->orWhereRaw("TRIM(COALESCE({$column}, '')) NOT IN ('', '-', '--', '---')");
            }
        });
    }

    /** All of the columns are empty or placeholder dashes. */
    private function blankAll(Builder $query, array $columns): Builder
    {
        foreach ($columns as $column) {
            $query->whereRaw("TRIM(COALESCE({$column}, '')) IN ('', '-', '--', '---')");
        }

        return $query;
    }
}
