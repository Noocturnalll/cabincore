<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('audit_logs', 'actor_id')) {
                $table->unsignedBigInteger('actor_id')->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('audit_logs', 'prev_hash')) {
                $table->string('prev_hash', 64)->nullable()->after('ip_address');
            }
            if (! Schema::hasColumn('audit_logs', 'integrity_hash')) {
                $table->string('integrity_hash', 64)->nullable()->index()->after('prev_hash');
            }
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $columns = array_values(array_filter(
                ['actor_id', 'prev_hash', 'integrity_hash'],
                fn (string $col): bool => Schema::hasColumn('audit_logs', $col)
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
