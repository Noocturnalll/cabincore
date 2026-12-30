<?php

use Database\Seeders\SyncUpcomingRosterFromEmployeesSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        (new SyncUpcomingRosterFromEmployeesSeeder)->run();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Upcoming roster sync adjustments are preserved on rollback.
    }
};
