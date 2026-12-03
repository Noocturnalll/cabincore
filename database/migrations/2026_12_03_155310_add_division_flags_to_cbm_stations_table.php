<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('cbm_stations')) {
            return;
        }

        Schema::table('cbm_stations', function (Blueprint $table) {
            if (! Schema::hasColumn('cbm_stations', 'has_cbm')) {
                $table->boolean('has_cbm')->default(true)->after('is_painting_hub');
            }

            if (! Schema::hasColumn('cbm_stations', 'has_aiec')) {
                $table->boolean('has_aiec')->default(false)->after('has_cbm');
            }
        });

        $aiecStations = [];

        if (Schema::hasTable('aiec_station_capacities')) {
            $codes = DB::table('aiec_station_capacities')
                ->whereNotNull('station')
                ->pluck('station')
                ->map(static fn ($s): string => strtoupper(trim((string) $s)))
                ->filter()
                ->all();
            $aiecStations = array_merge($aiecStations, $codes);
        }

        if (Schema::hasTable('employees') && Schema::hasTable('divisions')) {
            $aiecDivIds = DB::table('divisions')
                ->where(function ($q): void {
                    $q->whereRaw("LOWER(TRIM(name)) IN ('aiec', 'cleaning', 'aircraft cleaning')")
                        ->orWhereRaw("LOWER(TRIM(name)) LIKE '%aiec%'")
                        ->orWhereRaw("LOWER(TRIM(name)) LIKE '%clean%'");
                })
                ->pluck('id')
                ->all();

            if ($aiecDivIds !== []) {
                $empQuery = DB::table('employees')
                    ->whereIn('division_id', $aiecDivIds)
                    ->whereNotNull('station')
                    ->whereRaw("TRIM(station) != ''")
                    ->whereRaw("UPPER(TRIM(COALESCE(status, 'AKTIF'))) NOT IN ('RESIGN', 'NONAKTIF', 'INACTIVE')");

                if (Schema::hasColumn('employees', 'deleted_at')) {
                    $empQuery->whereNull('deleted_at');
                }

                $empCodes = $empQuery
                    ->pluck('station')
                    ->map(static fn ($s): string => strtoupper(trim((string) $s)))
                    ->filter()
                    ->all();

                $aiecStations = array_merge($aiecStations, $empCodes);
            }
        }

        $aiecStations = array_values(array_unique($aiecStations));
        if ($aiecStations !== [] && Schema::hasColumn('cbm_stations', 'has_aiec')) {
            DB::table('cbm_stations')
                ->whereIn(DB::raw('UPPER(TRIM(station_code))'), $aiecStations)
                ->update(['has_aiec' => true]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('cbm_stations')) {
            return;
        }

        Schema::table('cbm_stations', function (Blueprint $table) {
            if (Schema::hasColumn('cbm_stations', 'has_aiec')) {
                $table->dropColumn('has_aiec');
            }

            if (Schema::hasColumn('cbm_stations', 'has_cbm')) {
                $table->dropColumn('has_cbm');
            }
        });
    }
};
