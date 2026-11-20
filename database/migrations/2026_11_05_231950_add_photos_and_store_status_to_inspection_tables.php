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
        Schema::table('ict_findings', function (Blueprint $table) {
            if (! Schema::hasColumn('ict_findings', 'photo_path')) {
                $table->string('photo_path')->nullable()->after('remarks');
            }
            if (! Schema::hasColumn('ict_findings', 'photos')) {
                $table->json('photos')->nullable()->after('photo_path');
            }
        });

        Schema::table('pn_investigations', function (Blueprint $table) {
            if (! Schema::hasColumn('pn_investigations', 'store_status')) {
                $table->string('store_status')->nullable()->default('Waiting Store')->after('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ict_findings', function (Blueprint $table) {
            $table->dropColumn(['photo_path', 'photos']);
        });

        Schema::table('pn_investigations', function (Blueprint $table) {
            $table->dropColumn('store_status');
        });
    }
};
