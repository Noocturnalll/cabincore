<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lgt_records', function (Blueprint $table) {
            $table->string('flight_in', 20)->nullable()->after('std_time');
            $table->string('flight_out', 20)->nullable()->after('flight_in');
            $table->foreignId('source_rotation_id')->nullable()->after('drafted_by')->constrained('rotations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lgt_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_rotation_id');
            $table->dropColumn(['flight_in', 'flight_out']);
        });
    }
};
