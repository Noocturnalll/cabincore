<?php

namespace App\Livewire\Traits;

use App\Models\CbmStation;
use App\Services\Dja\DjaPersister;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

/**
 * The WO / DMI / NSRDI pages default to the active operational day. A log of an earlier day that is still Open and
 * has not been archived (it lacks a code reason / remarks) must not vanish from the page at the 18:00 rollover:
 * it stays listed until it is closed or its reason is complete.
 */
trait ShowsCarryOver
{
    /** Add "unfinished planned logs of earlier days" as an OR branch of the given group. */
    protected function addCarryOver(Builder $group, string $activeDate, string $unplannedDateSql = ''): void
    {
        $table = $group->getModel()->getTable();
        $codeCols = Schema::hasColumn($table, 'code_open')
            ? ['hold_reason_category', 'code_open']
            : ['hold_reason_category'];
        $remarkCols = Schema::hasColumn($table, 'reason_open')
            ? ['hold_remarks', 'reason_open']
            : ['hold_remarks', 'remarks'];

        $group->orWhere(function (Builder $c) use ($activeDate, $codeCols, $remarkCols) {
            $c->where('is_submitted', false)
                ->whereRaw("LOWER(TRIM(COALESCE(status, 'open'))) != 'closed'")
                ->whereHas('dailyJobAssignment', fn ($x) => $x->whereDate('date', '<', $activeDate))
                ->where(function (Builder $missing) use ($codeCols, $remarkCols) {
                    $missing->where(function (Builder $noCode) use ($codeCols) {
                        foreach ($codeCols as $col) {
                            $noCode->whereRaw("TRIM(COALESCE({$col}, '')) IN ('', '-', '--', '---')");
                        }
                    })->orWhere(function (Builder $noRemark) use ($remarkCols) {
                        foreach ($remarkCols as $col) {
                            $noRemark->whereRaw("TRIM(COALESCE({$col}, '')) IN ('', '-', '--', '---')");
                        }
                    });
                });
        });
    }

    protected function carryOverCount(string $model, string $unplannedDateSql = ''): int
    {
        $query = $model::query();
        CbmStation::applyOperationalStationScope($query, auth()->user(), ['act_station', 'plan_station'], true);
        $query->where(fn (Builder $q) => $this->addCarryOver($q, DjaPersister::activeDate(), $unplannedDateSql));

        return $query->count();
    }
}
