<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Clean legacy DJA rows where missing planning stations were defaulted to 'BTH' or 'UNKNOWN'.
     */
    public function up(): void
    {
        if (! Schema::hasTable('daily_job_assignments')) {
            return;
        }

        $jobTables = [
            'AOC/NSRDI' => 'nsrdi_logs',
            'R01/WO' => 'wo_logs',
            'DMI' => 'dmi_logs',
        ];

        foreach ($jobTables as $jobType => $logTable) {
            if (! Schema::hasTable($logTable)) {
                continue;
            }

            DB::table('daily_job_assignments')
                ->where('job_type', $jobType)
                ->where(function ($query): void {
                    $query->whereNull('station')
                        ->orWhereRaw("UPPER(TRIM(station)) IN ('BTH', 'UNKNOWN', '')");
                })
                ->orderBy('id')
                ->chunkById(500, function ($djaRows) use ($logTable): void {
                    $djaIds = $djaRows->pluck('id')->all();
                    if ($djaIds === []) {
                        return;
                    }

                    $logsByDja = DB::table($logTable)
                        ->whereIn('dja_id', $djaIds)
                        ->orderBy('id')
                        ->get(['dja_id', 'plan_station', 'act_station'])
                        ->groupBy('dja_id');

                    foreach ($djaRows as $dja) {
                        $currentStation = $this->normalizeStation($dja->station);
                        $logs = $logsByDja->get($dja->id);

                        if ($logs === null || $logs->isEmpty()) {
                            if ($currentStation === null && $dja->station !== null) {
                                DB::table('daily_job_assignments')
                                    ->where('id', $dja->id)
                                    ->update(['station' => null]);
                            }

                            continue;
                        }

                        $planStation = null;
                        $actStation = null;
                        $hasExplicitBth = false;

                        foreach ($logs as $log) {
                            $plan = $this->normalizeStation($log->plan_station);
                            $act = $this->normalizeStation($log->act_station);

                            if ($plan === 'BTH' || $act === 'BTH') {
                                $hasExplicitBth = true;
                            }
                            if ($planStation === null && $plan !== null) {
                                $planStation = $plan;
                            }
                            if ($actStation === null && $act !== null) {
                                $actStation = $act;
                            }
                        }

                        $resolvedLogStation = $planStation ?? $actStation;
                        $nextStation = $dja->station;

                        if ($currentStation === 'BTH') {
                            if ($resolvedLogStation === null) {
                                $nextStation = null;
                            } elseif (! $hasExplicitBth && $resolvedLogStation !== 'BTH') {
                                $nextStation = $resolvedLogStation;
                            }
                        } else {
                            if ($resolvedLogStation !== null) {
                                $nextStation = $resolvedLogStation;
                            } elseif ($dja->station !== null) {
                                $nextStation = null;
                            }
                        }

                        if ($nextStation !== $dja->station) {
                            DB::table('daily_job_assignments')
                                ->where('id', $dja->id)
                                ->update(['station' => $nextStation]);
                        }
                    }
                });
        }
    }

    /**
     * Irreversible data-hygiene cleanup; intentionally no-op on rollback.
     */
    public function down(): void
    {
        //
    }

    private function normalizeStation(mixed $value): ?string
    {
        $clean = strtoupper(trim((string) ($value ?? '')));
        if ($clean === '' || in_array($clean, ['-', '--', 'N/A', 'NA', 'NONE', 'NULL', 'UNKNOWN'], true)) {
            return null;
        }

        return $clean;
    }
};
