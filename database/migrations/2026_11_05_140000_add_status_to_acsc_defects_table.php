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
        Schema::table('acsc_defects', function (Blueprint $table) {
            $table->string('status', 16)->default('Open')->after('no_doc');
        });

        Schema::table('acsc_aircraft_summaries', function (Blueprint $table) {
            $table->integer('last_open_defect_count')->default(0)->after('last_defect_count');
        });

        // Every existing defect starts Open, so the open count equals the total until the first status sync.
        DB::table('acsc_aircraft_summaries')->update(['last_open_defect_count' => DB::raw('last_defect_count')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('acsc_aircraft_summaries', function (Blueprint $table) {
            $table->dropColumn('last_open_defect_count');
        });

        Schema::table('acsc_defects', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
