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
        Schema::table('tools_equipment', function (Blueprint $table) {
            $table->string('serial_number', 50)->nullable()->after('nama');
            $table->string('category', 50)->default('Hand Tools')->after('serial_number');
            $table->date('calibration_expiry')->nullable()->after('kondisi');
            $table->string('status', 30)->default('Available')->after('calibration_expiry');
            $table->string('location', 100)->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tools_equipment', function (Blueprint $table) {
            $table->dropColumn(['serial_number', 'category', 'calibration_expiry', 'status', 'location']);
        });
    }
};
