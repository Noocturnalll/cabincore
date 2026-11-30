<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rotations') && ! Schema::hasColumn('rotations', 'pdf_path')) {
            Schema::table('rotations', function (Blueprint $table): void {
                $table->string('pdf_path', 500)->nullable()->after('html_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('rotations') && Schema::hasColumn('rotations', 'pdf_path')) {
            Schema::table('rotations', function (Blueprint $table): void {
                $table->dropColumn('pdf_path');
            });
        }
    }
};
