<?php

use App\Helpers\RoleHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cbm_stations') && ! Schema::hasColumn('cbm_stations', 'is_painting_hub')) {
            Schema::table('cbm_stations', function (Blueprint $table): void {
                $table->boolean('is_painting_hub')->default(false)->after('korhub');
            });

            $paintingStations = RoleHelper::KORHUB_STATIONS[RoleHelper::KORHUB_PAINTING] ?? ['CGK', 'SUB', 'KNO', 'UPG'];
            DB::table('cbm_stations')
                ->whereIn('station_code', $paintingStations)
                ->update(['is_painting_hub' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('cbm_stations') && Schema::hasColumn('cbm_stations', 'is_painting_hub')) {
            Schema::table('cbm_stations', function (Blueprint $table): void {
                $table->dropColumn('is_painting_hub');
            });
        }
    }
};
