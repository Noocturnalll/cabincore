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
        Schema::table('stretcher_transactions', function (Blueprint $table) {
            $table->unsignedInteger('pob_unit')->nullable()->after('medical_notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stretcher_transactions', function (Blueprint $table) {
            $table->dropColumn('pob_unit');
        });
    }
};
