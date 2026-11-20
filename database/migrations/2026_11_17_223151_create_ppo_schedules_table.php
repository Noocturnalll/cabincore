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
        if (! Schema::hasTable('ppo_schedules')) {
            Schema::create('ppo_schedules', function (Blueprint $table) {
                $table->id();
                $table->string('ac_reg', 30);
                $table->string('operator', 50)->nullable();
                $table->string('ac_type', 30)->nullable();
                $table->string('station', 10); // Strictly CGK or SUB (only 2 stations with MP painting)
                $table->date('plan_date');
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('quarter'); // 1, 2, 3, 4
                $table->unsignedTinyInteger('week_number'); // 1..53
                $table->string('slot', 30)->default('Day'); // Day, Night, Hangar
                $table->string('status', 30)->default('PLANNED'); // PLANNED, IN_PROGRESS, COMPLETED, CANCELLED
                $table->string('work_scope')->default('Paint Peel Off & Touch-up');
                $table->string('severity', 20)->default('Medium'); // Minor, Medium, Major
                $table->string('technician_lead')->nullable();
                $table->unsignedTinyInteger('manpower_count')->default(2);
                $table->text('notes')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['station', 'plan_date']);
                $table->index(['year', 'quarter', 'station']);
                $table->index(['ac_reg', 'plan_date']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ppo_schedules');
    }
};
