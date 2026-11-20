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
        Schema::create('aiec_station_capacities', function (Blueprint $table) {
            $table->id();
            $table->string('station', 20)->unique();
            $table->unsignedInteger('dci_capacity')->default(0); // Deep Cleaning Interior per day
            $table->unsignedInteger('dce_capacity')->default(0); // Deep Cleaning Exterior per day
            $table->unsignedInteger('gc_capacity')->default(0);  // General Cleaning per day
            $table->string('remarks')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aiec_station_capacities');
    }
};
