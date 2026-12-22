<?php

use App\Models\InspectionChecklistItem;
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
        if (Schema::hasTable('acsc_defects') && ! Schema::hasColumn('acsc_defects', 'closed_at')) {
            Schema::table('acsc_defects', function (Blueprint $table) {
                $table->timestamp('closed_at')->nullable()->after('status');
            });
        }

        if (Schema::hasTable('acsc_aircraft_summaries') && ! Schema::hasColumn('acsc_aircraft_summaries', 'last_inspection_date')) {
            Schema::table('acsc_aircraft_summaries', function (Blueprint $table) {
                $table->date('last_inspection_date')->nullable()->after('last_date');
            });
        }

        if (Schema::hasTable('inspection_checklist_items')) {
            DB::table('inspection_checklist_items')
                ->where('checklist_type', InspectionChecklistItem::TYPE_ACSC)
                ->where('area_name', 'EXTERIOR')
                ->where('item_label', 'BALLY')
                ->update(['item_label' => 'BELLY']);
            InspectionChecklistItem::flushCache();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('acsc_aircraft_summaries') && Schema::hasColumn('acsc_aircraft_summaries', 'last_inspection_date')) {
            Schema::table('acsc_aircraft_summaries', function (Blueprint $table) {
                $table->dropColumn('last_inspection_date');
            });
        }

        if (Schema::hasTable('acsc_defects') && Schema::hasColumn('acsc_defects', 'closed_at')) {
            Schema::table('acsc_defects', function (Blueprint $table) {
                $table->dropColumn('closed_at');
            });
        }
    }
};
