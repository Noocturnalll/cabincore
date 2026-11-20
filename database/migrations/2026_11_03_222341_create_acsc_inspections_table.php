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
        Schema::create('acsc_inspections', function (Blueprint $table) {
            $table->id();
            $table->string('firestore_id', 64)->nullable()->unique();
            $table->string('ac_reg', 32)->index();
            $table->string('operator', 64)->nullable();
            $table->string('type', 64)->nullable();
            $table->string('aoc', 64)->nullable()->index();
            $table->string('sta_sector', 32)->nullable();
            $table->date('date')->index();
            $table->string('surveyor', 64)->nullable()->index();
            $table->text('remarks')->nullable();
            $table->decimal('score_total', 5, 2);
            $table->string('grade', 4);
            $table->json('area_scores')->nullable();
            $table->timestamps();
        });

        Schema::create('acsc_inspection_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_id')->constrained('acsc_inspections')->cascadeOnDelete();
            $table->string('area', 64)->index();
            $table->string('item', 128);
            $table->unsignedTinyInteger('func')->default(5);
            $table->unsignedTinyInteger('appearance')->default(5);
            $table->timestamps();
        });

        Schema::create('acsc_defects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_id')->constrained('acsc_inspections')->cascadeOnDelete();
            $table->string('area', 64)->index();
            $table->string('doc_type', 32)->default('CML');
            $table->string('no_doc', 64)->nullable()->index();
            $table->text('description')->nullable();
            $table->json('photos')->nullable();
            $table->timestamps();
        });

        Schema::create('acsc_aircraft_summaries', function (Blueprint $table) {
            $table->id();
            $table->string('ac_reg', 32)->unique();
            $table->string('operator', 64)->nullable();
            $table->string('type', 64)->nullable();
            $table->string('aoc', 64)->nullable()->index();
            $table->decimal('last_score', 5, 2)->nullable();
            $table->string('last_grade', 4)->nullable();
            $table->date('last_date')->nullable();
            $table->json('last3_scores')->nullable();
            $table->decimal('avg_score3', 5, 2)->nullable();
            $table->unsignedInteger('inspection_count')->default(0);
            $table->unsignedInteger('last_defect_count')->default(0);
            $table->string('last_inspection_id', 64)->nullable();
            $table->timestamps();
        });

        Schema::create('acsc_calendar_overrides', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('quarter');
            $table->string('reg', 32)->index();
            $table->date('date');
            $table->timestamps();

            $table->unique(['year', 'quarter', 'reg']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('acsc_calendar_overrides');
        Schema::dropIfExists('acsc_aircraft_summaries');
        Schema::dropIfExists('acsc_defects');
        Schema::dropIfExists('acsc_inspection_items');
        Schema::dropIfExists('acsc_inspections');
    }
};
