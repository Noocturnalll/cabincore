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
        if (! Schema::hasColumn('lgt_records', 'import_source')) {
            Schema::table('lgt_records', function (Blueprint $table): void {
                $table->string('import_source', 50)->nullable()->index()->after('source_rotation_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('lgt_records', 'import_source')) {
            Schema::table('lgt_records', function (Blueprint $table): void {
                $table->dropIndex(['import_source']);
                $table->dropColumn('import_source');
            });
        }
    }
};
