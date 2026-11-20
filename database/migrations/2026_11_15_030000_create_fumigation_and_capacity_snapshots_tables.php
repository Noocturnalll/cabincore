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
        if (! Schema::hasTable('fumigation_wos')) {
            Schema::create('fumigation_wos', function (Blueprint $table) {
                $table->id();
                $table->string('wo_number')->index();
                $table->string('aircraft_registration')->index();
                $table->date('date')->index();
                $table->string('station')->default('CGK')->index();
                $table->string('operator')->default('JT')->nullable();
                $table->text('description')->nullable();
                $table->string('status')->default('Closed')->index();
                $table->string('chemical_used')->nullable();
                $table->string('dosage')->nullable();
                $table->string('performed_by')->nullable();
                $table->text('remarks')->nullable();
                $table->string('source')->default('Daily Report');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('capacity_snapshots')) {
            Schema::create('capacity_snapshots', function (Blueprint $table) {
                $table->id();
                $table->date('date')->index();
                $table->string('station')->index();
                $table->string('aoc')->default('JT')->index();
                $table->integer('target_capacity')->default(0);
                $table->integer('actual_closed')->default(0);
                $table->integer('actual_open')->default(0);
                $table->decimal('achievement_percentage', 6, 2)->default(0);
                $table->string('indicator_status', 20)->default('green')->index(); // 'green', 'yellow', 'red'
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['date', 'station', 'aoc'], 'cap_snap_date_sta_aoc_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('capacity_snapshots');
        Schema::dropIfExists('fumigation_wos');
    }
};
