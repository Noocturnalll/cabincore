<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom mengikuti file ICT PI (Sheet1) dan ICT QAA. File QAA tidak punya tanggal temuan, jadi `date` boleh kosong.
     */
    public function up(): void
    {
        Schema::table('ict_findings', function (Blueprint $table) {
            $table->date('date')->nullable()->change();

            $table->string('no_rec')->nullable()->index();
            $table->string('reference')->nullable();
            $table->string('type_of_finding')->nullable();
            $table->string('finding_class')->nullable();
            $table->date('qc_verf_date')->nullable();
            $table->string('extend')->nullable();
            $table->string('source_status')->nullable();
            $table->string('month_submitted')->nullable();
            $table->string('source_sheet')->nullable();

            $table->unsignedBigInteger('own_finding_id')->nullable()->index();
            $table->unsignedTinyInteger('own_finding_score')->nullable();
            $table->integer('own_finding_lead_days')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ict_findings', function (Blueprint $table) {
            $table->dropIndex(['no_rec']);
            $table->dropIndex(['own_finding_id']);
            $table->dropColumn([
                'no_rec', 'reference', 'type_of_finding', 'finding_class', 'qc_verf_date', 'extend',
                'source_status', 'month_submitted', 'source_sheet',
                'own_finding_id', 'own_finding_score', 'own_finding_lead_days',
            ]);
        });
    }
};
