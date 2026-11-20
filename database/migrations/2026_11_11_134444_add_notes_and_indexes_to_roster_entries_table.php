<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('roster_entries', function (Blueprint $table): void {
            if (! Schema::hasColumn('roster_entries', 'notes')) {
                $table->string('notes', 255)->nullable()->after('shift');
            }

            $table->index(['employee_id', 'work_date'], 'roster_entries_emp_date_idx');
            $table->index(['station', 'work_date'], 'roster_entries_station_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('roster_entries', function (Blueprint $table): void {
            $table->dropIndex('roster_entries_emp_date_idx');
            $table->dropIndex('roster_entries_station_date_idx');

            if (Schema::hasColumn('roster_entries', 'notes')) {
                $table->dropColumn('notes');
            }
        });
    }
};
