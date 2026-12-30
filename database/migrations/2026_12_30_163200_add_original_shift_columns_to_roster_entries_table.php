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
        if (! Schema::hasTable('roster_entries')) {
            return;
        }

        Schema::table('roster_entries', function (Blueprint $table): void {
            if (! Schema::hasColumn('roster_entries', 'original_shift_code')) {
                $table->string('original_shift_code', 20)->nullable()->after('shift');
            }
            if (! Schema::hasColumn('roster_entries', 'original_shift')) {
                $table->string('original_shift', 20)->nullable()->after('original_shift_code');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('roster_entries')) {
            return;
        }

        Schema::table('roster_entries', function (Blueprint $table): void {
            $drop = [];
            if (Schema::hasColumn('roster_entries', 'original_shift')) {
                $drop[] = 'original_shift';
            }
            if (Schema::hasColumn('roster_entries', 'original_shift_code')) {
                $drop[] = 'original_shift_code';
            }
            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
