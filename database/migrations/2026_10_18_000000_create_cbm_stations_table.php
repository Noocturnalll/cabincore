<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cbm_stations', function (Blueprint $table) {
            $table->id();
            $table->string('station_code', 10)->unique(); // e.g. CGK, SUB, KNO
            $table->string('station_name', 100);
            $table->string('area', 50)->default('Base (CGK)'); // Base (CGK), Out Sta A, Out Sta B
            $table->string('pic_role', 50)->nullable(); // PIC CBM, PIC Out Sta A, PIC Out Sta B
            $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('Aktif');
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cbm_stations');
    }
};
