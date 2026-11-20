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
        Schema::create('ppo_stations', function (Blueprint $table) {
            $table->id();
            $table->string('station_code', 10)->unique();
            $table->string('station_name');
            $table->string('hangar_facility')->nullable();
            $table->string('pic_lead_name')->nullable();
            $table->integer('baseline_capacity')->default(4);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Seed initial CGK & SUB stations
        DB::table('ppo_stations')->insert([
            [
                'station_code' => 'CGK',
                'station_name' => 'Jakarta (Soekarno-Hatta & Hangar)',
                'hangar_facility' => 'Batavia / Lion Hangar CGK',
                'pic_lead_name' => 'Budi Santoso',
                'baseline_capacity' => 5,
                'is_active' => true,
                'sort_order' => 1,
                'notes' => 'Primary Painting Base Jakarta',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'station_code' => 'SUB',
                'station_name' => 'Surabaya (Juanda Painting Base)',
                'hangar_facility' => 'Juanda Painting Hangar',
                'pic_lead_name' => 'Ahmad Fikri',
                'baseline_capacity' => 4,
                'is_active' => true,
                'sort_order' => 2,
                'notes' => 'Main Painting Base Surabaya',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ppo_stations');
    }
};
