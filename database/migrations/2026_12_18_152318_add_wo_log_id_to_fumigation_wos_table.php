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
        if (Schema::hasTable('fumigation_wos') && ! Schema::hasColumn('fumigation_wos', 'wo_log_id')) {
            Schema::table('fumigation_wos', function (Blueprint $table): void {
                $table->foreignId('wo_log_id')->nullable()->after('id')->constrained('wo_logs')->nullOnDelete();
                $table->unique('wo_log_id', 'fumigation_wos_wo_log_id_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('fumigation_wos') && Schema::hasColumn('fumigation_wos', 'wo_log_id')) {
            Schema::table('fumigation_wos', function (Blueprint $table): void {
                $table->dropUnique('fumigation_wos_wo_log_id_unique');
                $table->dropConstrainedForeignId('wo_log_id');
            });
        }
    }
};
