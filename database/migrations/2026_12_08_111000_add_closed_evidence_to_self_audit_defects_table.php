<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('self_audit_defects')) {
            Schema::table('self_audit_defects', function (Blueprint $table): void {
                if (! Schema::hasColumn('self_audit_defects', 'closed_photo_path')) {
                    $table->string('closed_photo_path')->nullable()->after('photo_path');
                }
                if (! Schema::hasColumn('self_audit_defects', 'closing_remarks')) {
                    $table->text('closing_remarks')->nullable()->after('corrective_action');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('self_audit_defects')) {
            Schema::table('self_audit_defects', function (Blueprint $table): void {
                if (Schema::hasColumn('self_audit_defects', 'closed_photo_path')) {
                    $table->dropColumn('closed_photo_path');
                }
                if (Schema::hasColumn('self_audit_defects', 'closing_remarks')) {
                    $table->dropColumn('closing_remarks');
                }
            });
        }
    }
};
