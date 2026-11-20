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
        Schema::table('document_accuracy', function (Blueprint $table) {
            $table->json('verified_docs')->nullable()->after('remarks');
            $table->json('missed_docs')->nullable()->after('verified_docs');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('document_accuracy', function (Blueprint $table) {
            $table->dropColumn(['verified_docs', 'missed_docs']);
        });
    }
};
