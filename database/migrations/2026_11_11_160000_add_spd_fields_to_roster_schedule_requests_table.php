<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roster_schedule_requests')) {
            return;
        }

        Schema::table('roster_schedule_requests', function (Blueprint $table): void {
            if (! Schema::hasColumn('roster_schedule_requests', 'origin_station')) {
                $table->string('origin_station', 10)->nullable()->after('station');
            }
            if (! Schema::hasColumn('roster_schedule_requests', 'transport_mode')) {
                $table->string('transport_mode', 40)->nullable()->after('location');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('roster_schedule_requests')) {
            return;
        }

        Schema::table('roster_schedule_requests', function (Blueprint $table): void {
            foreach (['transport_mode', 'origin_station'] as $col) {
                if (Schema::hasColumn('roster_schedule_requests', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
