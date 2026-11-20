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
        Schema::table('specialist_projects', function (Blueprint $table) {
            $table->string('wo_number', 60)->nullable()->after('code');
            $table->unsignedBigInteger('asset_id')->nullable()->after('rack_location');

            $table->foreign('asset_id')->references('id')->on('assets')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('specialist_projects', function (Blueprint $table) {
            $table->dropForeign(['asset_id']);
            $table->dropColumn(['wo_number', 'asset_id']);
        });
    }
};
