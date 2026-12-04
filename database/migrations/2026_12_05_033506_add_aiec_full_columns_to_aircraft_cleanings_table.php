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
        Schema::table('aircraft_cleanings', function (Blueprint $table): void {
            if (! Schema::hasColumn('aircraft_cleanings', 'doc_type')) {
                $table->string('doc_type', 60)->nullable()->after('task_type');
            }
            if (! Schema::hasColumn('aircraft_cleanings', 'individual_mhrs')) {
                $table->decimal('individual_mhrs', 8, 2)->nullable()->after('man_hour');
            }
            for ($i = 1; $i <= 15; $i++) {
                $col = 'mp_'.$i;
                if (! Schema::hasColumn('aircraft_cleanings', $col)) {
                    $table->string($col, 100)->nullable();
                }
            }
        });

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('aircraft_cleanings', function (Blueprint $table): void {
                if (Schema::hasColumn('aircraft_cleanings', 'mp_ids')) {
                    $table->text('mp_ids')->nullable()->change();
                }
                if (Schema::hasColumn('aircraft_cleanings', 'ref_no')) {
                    $table->string('ref_no', 100)->nullable()->change();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aircraft_cleanings', function (Blueprint $table): void {
            $cols = ['doc_type', 'individual_mhrs'];
            for ($i = 1; $i <= 15; $i++) {
                $cols[] = 'mp_'.$i;
            }
            foreach ($cols as $col) {
                if (Schema::hasColumn('aircraft_cleanings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
