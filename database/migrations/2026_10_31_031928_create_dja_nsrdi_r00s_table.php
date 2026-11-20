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
        Schema::create('dja_nsrdi_r00s', function (Blueprint $table) {
            $table->id();
            $table->date('plan_date')->index();
            $table->string('nsrdi_number', 100)->index();
            $table->string('aircraft_registration', 20)->index();
            $table->string('aoc', 10)->nullable()->index();
            $table->text('description')->nullable();
            $table->string('category', 50)->default('CBM')->index();
            $table->string('part_number', 100)->nullable()->index();
            $table->text('part_description')->nullable();
            $table->string('plan_station', 10)->nullable()->index();
            $table->date('report_date')->nullable();
            $table->date('due_date')->nullable();
            $table->string('readiness_status', 20)->default('PENDING')->index(); // PENDING, OK, NOT OK
            $table->text('readiness_remarks')->nullable();
            $table->boolean('is_manual_edited')->default(false);
            $table->boolean('is_matched_daily_report')->default(false)->index();
            $table->date('daily_report_closed_date')->nullable();
            $table->integer('gss_row_index')->nullable();
            $table->string('spreadsheet_id')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            $table->unique(['plan_date', 'nsrdi_number', 'aircraft_registration'], 'dja_nsrdi_r00_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dja_nsrdi_r00s');
    }
};
