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
        Schema::table('assets', function (Blueprint $table) {
            $table->string('item_state', 20)->default('NEW')->after('condition');
        });

        // Migrate existing Indonesian condition values to English standard
        DB::table('assets')->where('condition', 'BAIK')->update(['condition' => 'GOOD']);
        DB::table('assets')->where('condition', 'PERBAIKAN')->update(['condition' => 'UNDER REPAIR']);
        DB::table('assets')->where('condition', 'RUSAK')->update(['condition' => 'BAD']);
        DB::table('assets')->where('condition', 'HILANG')->update(['condition' => 'LOST']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert conditions
        DB::table('assets')->where('condition', 'GOOD')->update(['condition' => 'BAIK']);
        DB::table('assets')->where('condition', 'UNDER REPAIR')->update(['condition' => 'PERBAIKAN']);
        DB::table('assets')->where('condition', 'BAD')->update(['condition' => 'RUSAK']);
        DB::table('assets')->where('condition', 'LOST')->update(['condition' => 'HILANG']);

        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn('item_state');
        });
    }
};
