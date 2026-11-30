<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<string, array<string, array<int, string>>> */
    private const INDEXES = [
        'wo_logs' => [
            'wo_logs_date_act_station_status_idx' => ['date', 'act_station', 'status'],
        ],
        'dmi_logs' => [
            'dmi_logs_date_act_station_status_idx' => ['date', 'act_station', 'status'],
        ],
        'nsrdi_logs' => [
            'nsrdi_logs_plan_date_act_station_status_idx' => ['plan_date', 'act_station', 'status'],
        ],
        'daily_job_assignments' => [
            'dja_date_station_job_type_idx' => ['date', 'station', 'job_type'],
        ],
        'ict_findings' => [
            'ict_findings_date_status_idx' => ['date', 'status'],
            'ict_findings_station_status_idx' => ['station', 'status'],
        ],
        'aircraft_cleanings' => [
            'ac_clean_date_status_idx' => ['date', 'status'],
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $tableName => $indexes) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $existingNames = collect(Schema::getIndexes($tableName))
                ->pluck('name')
                ->all();

            foreach ($indexes as $indexName => $columns) {
                if (in_array($indexName, $existingNames, true)) {
                    continue;
                }

                $allColumnsExist = true;
                foreach ($columns as $col) {
                    if (! Schema::hasColumn($tableName, $col)) {
                        $allColumnsExist = false;
                        break;
                    }
                }

                if (! $allColumnsExist) {
                    continue;
                }

                Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName): void {
                    $table->index($columns, $indexName);
                });
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $tableName => $indexes) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $existingNames = collect(Schema::getIndexes($tableName))
                ->pluck('name')
                ->all();

            foreach (array_keys($indexes) as $indexName) {
                if (! in_array($indexName, $existingNames, true)) {
                    continue;
                }

                Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
                    $table->dropIndex($indexName);
                });
            }
        }
    }
};
