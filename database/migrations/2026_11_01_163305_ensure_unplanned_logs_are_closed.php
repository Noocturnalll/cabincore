<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * All unplanned records (dja_id is NULL) are permanently and always Closed upon execution.
     */
    public function up(): void
    {
        DB::table('wo_logs')
            ->whereNull('dja_id')
            ->update([
                'status' => 'Closed',
                'is_submitted' => 1,
                'hold_reason_category' => null,
                'hold_remarks' => null,
                'code_open' => null,
                'reason_open' => null,
            ]);

        DB::table('dmi_logs')
            ->whereNull('dja_id')
            ->update([
                'status' => 'Closed',
                'is_submitted' => 1,
                'hold_reason_category' => null,
                'hold_remarks' => null,
            ]);

        DB::table('nsrdi_logs')
            ->whereNull('dja_id')
            ->update([
                'status' => 'Closed',
                'is_submitted' => 1,
                'hold_reason_category' => null,
                'hold_remarks' => null,
                'code_open' => null,
                'reason_open' => null,
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Unplanned tasks are intrinsically closed upon field execution; no reversal.
    }
};
