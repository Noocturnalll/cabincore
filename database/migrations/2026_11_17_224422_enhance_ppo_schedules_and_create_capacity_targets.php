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
        // 1. Add photo_before, photo_after, and component_area to ppo_schedules
        Schema::table('ppo_schedules', function (Blueprint $table) {
            if (! Schema::hasColumn('ppo_schedules', 'component_area')) {
                $table->string('component_area', 60)->default('Radome')->after('work_scope');
            }
            if (! Schema::hasColumn('ppo_schedules', 'photo_before')) {
                $table->string('photo_before')->nullable()->after('notes');
            }
            if (! Schema::hasColumn('ppo_schedules', 'photo_after')) {
                $table->string('photo_after')->nullable()->after('photo_before');
            }
        });

        // 2. Create ppo_capacity_targets for dynamic quarterly target setting
        if (! Schema::hasTable('ppo_capacity_targets')) {
            Schema::create('ppo_capacity_targets', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('quarter'); // 1, 2, 3, 4
                $table->string('station', 10); // CGK or SUB
                $table->unsignedInteger('target_capacity')->default(24);
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['year', 'quarter', 'station'], 'ppo_quarter_station_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ppo_capacity_targets');

        Schema::table('ppo_schedules', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('ppo_schedules', 'component_area')) {
                $cols[] = 'component_area';
            }
            if (Schema::hasColumn('ppo_schedules', 'photo_before')) {
                $cols[] = 'photo_before';
            }
            if (Schema::hasColumn('ppo_schedules', 'photo_after')) {
                $cols[] = 'photo_after';
            }
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
