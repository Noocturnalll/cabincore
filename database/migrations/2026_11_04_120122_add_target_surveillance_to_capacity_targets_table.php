<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('capacity_targets', function (Blueprint $table) {
            $table->integer('target_surveillance_monthly')->default(17)->after('target_nsrdi');
        });

        DB::table('capacity_targets')->updateOrInsert(['aoc' => 'ID'], ['target_surveillance_monthly' => 17]);
        DB::table('capacity_targets')->updateOrInsert(['aoc' => 'JT'], ['target_surveillance_monthly' => 17]);
        DB::table('capacity_targets')->updateOrInsert(['aoc' => 'IU'], ['target_surveillance_monthly' => 17]);
        DB::table('capacity_targets')->updateOrInsert(['aoc' => 'IW'], ['target_surveillance_monthly' => 14]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('capacity_targets', function (Blueprint $table) {
            $table->dropColumn('target_surveillance_monthly');
        });
    }
};
