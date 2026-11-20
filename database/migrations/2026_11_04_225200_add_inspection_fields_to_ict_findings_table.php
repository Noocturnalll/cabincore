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
            // Kolom dari file export inspeksi
            $table->string('nomor')->nullable();
            $table->string('periode')->nullable();
            $table->date('perform_date')->nullable();
            $table->string('schedule_type')->nullable();
            $table->string('provider')->nullable();
            $table->string('station')->nullable();
            $table->string('inspector_name')->nullable();
            $table->string('inspector_id')->nullable();
            $table->string('area_dept')->nullable();
            $table->string('responsible_dept')->nullable();
            $table->text('scope')->nullable();
            $table->date('due_date')->nullable();
            $table->date('closed_date')->nullable();

            // Hasil pencocokan dengan dokumen CML / NSRDI di Daily Report
            $table->string('defer')->nullable();
            $table->string('doc_status')->nullable();
            $table->date('closed_date_doc')->nullable();
            $table->string('no_doc')->nullable()->index();
            $table->string('doc_source')->nullable();
            $table->string('closed_sta')->nullable();
            $table->unsignedTinyInteger('match_score')->nullable();
            $table->string('match_hint')->nullable();
            $table->timestamp('matched_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ict_findings', function (Blueprint $table) {
            $table->dropIndex(['no_doc']);
            $table->dropColumn([
                'nomor', 'periode', 'perform_date', 'schedule_type', 'provider', 'station',
                'inspector_name', 'inspector_id', 'area_dept', 'responsible_dept', 'scope',
                'due_date', 'closed_date', 'defer', 'doc_status', 'closed_date_doc', 'no_doc',
                'doc_source', 'closed_sta', 'match_score', 'match_hint', 'matched_at',
            ]);
        });
    }
};
