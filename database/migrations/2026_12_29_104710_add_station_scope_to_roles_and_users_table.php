<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('roles')) {
            Schema::table('roles', function (Blueprint $table): void {
                if (! Schema::hasColumn('roles', 'sta_scope_mode')) {
                    $table->string('sta_scope_mode', 30)->nullable()->index()->after('guard_name');
                }
                if (! Schema::hasColumn('roles', 'allowed_stations')) {
                    $table->json('allowed_stations')->nullable()->after('sta_scope_mode');
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'sta_scope_mode')) {
                    $after = Schema::hasColumn('users', 'korhub') ? 'korhub' : 'station';
                    $table->string('sta_scope_mode', 30)->nullable()->index()->after($after);
                }
                if (! Schema::hasColumn('users', 'allowed_stations')) {
                    $table->json('allowed_stations')->nullable()->after('sta_scope_mode');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (Schema::hasColumn('users', 'allowed_stations')) {
                    $table->dropColumn('allowed_stations');
                }
                if (Schema::hasColumn('users', 'sta_scope_mode')) {
                    $table->dropIndex(['sta_scope_mode']);
                    $table->dropColumn('sta_scope_mode');
                }
            });
        }

        if (Schema::hasTable('roles')) {
            Schema::table('roles', function (Blueprint $table): void {
                if (Schema::hasColumn('roles', 'allowed_stations')) {
                    $table->dropColumn('allowed_stations');
                }
                if (Schema::hasColumn('roles', 'sta_scope_mode')) {
                    $table->dropIndex(['sta_scope_mode']);
                    $table->dropColumn('sta_scope_mode');
                }
            });
        }
    }
};
