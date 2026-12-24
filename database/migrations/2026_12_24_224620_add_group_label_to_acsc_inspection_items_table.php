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
        if (Schema::hasTable('acsc_inspection_items') && ! Schema::hasColumn('acsc_inspection_items', 'group_label')) {
            Schema::table('acsc_inspection_items', function (Blueprint $table): void {
                $table->string('group_label', 120)->nullable()->after('area');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('acsc_inspection_items') && Schema::hasColumn('acsc_inspection_items', 'group_label')) {
            Schema::table('acsc_inspection_items', function (Blueprint $table): void {
                $table->dropColumn('group_label');
            });
        }
    }
};
