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
        Schema::table('ppo_schedules', function (Blueprint $table) {
            if (! Schema::hasColumn('ppo_schedules', 'ground_time_hours')) {
                $table->decimal('ground_time_hours', 4, 1)->nullable()->default(8.0)->after('slot');
            }
            if (! Schema::hasColumn('ppo_schedules', 'curing_time_hours')) {
                $table->decimal('curing_time_hours', 4, 1)->default(4.0)->after('ground_time_hours');
            }
            if (! Schema::hasColumn('ppo_schedules', 'ground_time_status')) {
                $table->string('ground_time_status', 20)->default('SUFFICIENT')->after('curing_time_hours'); // SUFFICIENT, INSUFFICIENT, UNVERIFIED
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ppo_schedules', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('ppo_schedules', 'ground_time_hours')) {
                $cols[] = 'ground_time_hours';
            }
            if (Schema::hasColumn('ppo_schedules', 'curing_time_hours')) {
                $cols[] = 'curing_time_hours';
            }
            if (Schema::hasColumn('ppo_schedules', 'ground_time_status')) {
                $cols[] = 'ground_time_status';
            }
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
