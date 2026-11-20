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
        Schema::create('workshop_catalog_items', function (Blueprint $table) {
            $table->id();
            $table->string('part_name', 120);
            $table->string('part_number', 60);
            $table->string('category', 60)->default('Cabin Furnishings');
            $table->string('ata_chapter', 20)->default('25');
            $table->unsignedInteger('standard_lead_time_days')->default(3);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('workshop_racks', function (Blueprint $table) {
            $table->id();
            $table->string('rack_code', 30)->unique();
            $table->string('rack_name', 100);
            $table->string('station', 30)->default('BTH');
            $table->string('zone', 40)->default('WORKSHOP_ACTIVE'); // INFLOW_STAGING, WORKSHOP_ACTIVE, READY_SERVICEABLE, MAIN_WAREHOUSE
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workshop_racks');
        Schema::dropIfExists('workshop_catalog_items');
    }
};
