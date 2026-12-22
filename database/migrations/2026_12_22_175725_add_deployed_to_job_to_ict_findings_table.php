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
        Schema::table('ict_findings', function (Blueprint $table): void {
            $table->timestamp('deployed_to_job_at')->nullable()->index()->after('status');
            $table->unsignedBigInteger('deployed_to_job_by')->nullable()->after('deployed_to_job_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ict_findings', function (Blueprint $table): void {
            $table->dropIndex(['deployed_to_job_at']);
            $table->dropColumn(['deployed_to_job_at', 'deployed_to_job_by']);
        });
    }
};
