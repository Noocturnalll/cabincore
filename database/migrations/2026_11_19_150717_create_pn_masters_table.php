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
        Schema::create('pn_masters', function (Blueprint $table) {
            $table->id();
            $table->string('part_number')->index();
            $table->string('description')->index();
            $table->string('category')->nullable()->index();
            $table->string('ata_chapter', 20)->nullable()->index();
            $table->string('effectivity_aoc')->nullable()->index();
            $table->string('effectivity_ac_type')->nullable()->index();
            $table->text('effectivity_ac_reg')->nullable();
            $table->string('effectivity_summary')->nullable();
            $table->string('amm_ref')->nullable();
            $table->string('cmm_ref')->nullable();
            $table->string('ipc_ref')->nullable();
            $table->text('alternate_pn')->nullable();
            $table->string('vendor_name')->nullable();
            $table->string('drawing_no')->nullable();
            $table->string('catalog_source')->default('CMM / IPC');
            $table->text('remarks')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->string('created_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pn_masters');
    }
};
