<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('self_audit_defects') && ! Schema::hasColumn('self_audit_defects', 'part_category')) {
            Schema::table('self_audit_defects', function (Blueprint $table): void {
                $table->string('part_category', 80)->nullable()->after('checkpoint_title')->index();
            });
        }

        if (Schema::hasTable('ict_findings') && ! Schema::hasColumn('ict_findings', 'part_category')) {
            Schema::table('ict_findings', function (Blueprint $table): void {
                $table->string('part_category', 80)->nullable()->after('area_dept')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('self_audit_defects') && Schema::hasColumn('self_audit_defects', 'part_category')) {
            Schema::table('self_audit_defects', function (Blueprint $table): void {
                $table->dropIndex(['part_category']);
                $table->dropColumn('part_category');
            });
        }

        if (Schema::hasTable('ict_findings') && Schema::hasColumn('ict_findings', 'part_category')) {
            Schema::table('ict_findings', function (Blueprint $table): void {
                $table->dropIndex(['part_category']);
                $table->dropColumn('part_category');
            });
        }
    }
};
