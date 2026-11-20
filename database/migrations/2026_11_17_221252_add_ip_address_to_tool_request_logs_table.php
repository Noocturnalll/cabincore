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
        Schema::table('tool_request_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('tool_request_logs', 'ip_address')) {
                $table->string('ip_address', 45)->nullable()->after('note');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tool_request_logs', function (Blueprint $table) {
            if (Schema::hasColumn('tool_request_logs', 'ip_address')) {
                $table->dropColumn('ip_address');
            }
        });
    }
};
