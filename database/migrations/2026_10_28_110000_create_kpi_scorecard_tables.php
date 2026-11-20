<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Monthly KPI scorecard: a target per KPI and year (overrides config/kpi_scorecard.php), and the monthly values of the
 * KPIs the system cannot count itself (e.g. dispatch reliability, which comes from the delay report).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_targets', function (Blueprint $table) {
            $table->id();
            $table->string('kpi_key', 60);
            $table->unsignedSmallInteger('year');
            $table->decimal('target', 12, 2);
            $table->timestamps();
            $table->unique(['kpi_key', 'year']);
        });

        Schema::create('kpi_manual_values', function (Blueprint $table) {
            $table->id();
            $table->string('kpi_key', 60);
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->decimal('value', 12, 2);
            $table->foreignId('updated_by')->nullable();
            $table->timestamps();
            $table->unique(['kpi_key', 'year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_manual_values');
        Schema::dropIfExists('kpi_targets');
    }
};
