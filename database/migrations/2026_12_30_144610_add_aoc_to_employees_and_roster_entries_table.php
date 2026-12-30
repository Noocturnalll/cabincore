<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            if (! Schema::hasColumn('employees', 'aoc')) {
                $table->string('aoc', 10)->nullable()->after('station');
                $table->index(['station', 'aoc'], 'employees_station_aoc_index');
            }
        });

        Schema::table('roster_entries', function (Blueprint $table): void {
            if (! Schema::hasColumn('roster_entries', 'aoc')) {
                $table->string('aoc', 10)->nullable()->after('team');
                $table->index(['work_date', 'station', 'aoc'], 'roster_entries_date_station_aoc_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('roster_entries', function (Blueprint $table): void {
            if (Schema::hasColumn('roster_entries', 'aoc')) {
                $table->dropIndex('roster_entries_date_station_aoc_index');
                $table->dropColumn('aoc');
            }
        });

        Schema::table('employees', function (Blueprint $table): void {
            if (Schema::hasColumn('employees', 'aoc')) {
                $table->dropIndex('employees_station_aoc_index');
                $table->dropColumn('aoc');
            }
        });
    }
};
