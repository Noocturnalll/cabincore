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
        foreach (['wo_logs', 'dmi_logs'] as $tableName) {
            if (! Schema::hasColumn($tableName, 'import_source')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->string('import_source', 50)->nullable()->index()->after('is_submitted');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['wo_logs', 'dmi_logs'] as $tableName) {
            if (Schema::hasColumn($tableName, 'import_source')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropIndex(['import_source']);
                    $table->dropColumn('import_source');
                });
            }
        }
    }
};
