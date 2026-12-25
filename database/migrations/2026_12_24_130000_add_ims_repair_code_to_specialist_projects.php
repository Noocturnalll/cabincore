<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('specialist_projects') && ! Schema::hasColumn('specialist_projects', 'ims_repair_code')) {
            Schema::table('specialist_projects', function (Blueprint $table): void {
                $table->string('ims_repair_code', 40)->nullable()->after('ro_number')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('specialist_projects') && Schema::hasColumn('specialist_projects', 'ims_repair_code')) {
            Schema::table('specialist_projects', function (Blueprint $table): void {
                $table->dropIndex(['ims_repair_code']);
                $table->dropColumn('ims_repair_code');
            });
        }
    }
};
