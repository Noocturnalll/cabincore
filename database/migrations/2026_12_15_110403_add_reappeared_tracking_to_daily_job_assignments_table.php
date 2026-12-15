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
        if (! Schema::hasTable('daily_job_assignments')) {
            return;
        }

        Schema::table('daily_job_assignments', function (Blueprint $table): void {
            if (! Schema::hasColumn('daily_job_assignments', 'last_dja_date')) {
                $table->date('last_dja_date')->nullable()->index()->after('date');
            }
            if (! Schema::hasColumn('daily_job_assignments', 'reappeared_note')) {
                $table->string('reappeared_note', 255)->nullable()->after('description');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('daily_job_assignments')) {
            return;
        }

        Schema::table('daily_job_assignments', function (Blueprint $table): void {
            $cols = [];
            foreach (['last_dja_date', 'reappeared_note'] as $col) {
                if (Schema::hasColumn('daily_job_assignments', $col)) {
                    $cols[] = $col;
                }
            }
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
