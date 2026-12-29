<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('roles')) {
            Schema::table('roles', function (Blueprint $table): void {
                if (! Schema::hasColumn('roles', 'work_sta_scope_mode')) {
                    $after = Schema::hasColumn('roles', 'allowed_stations') ? 'allowed_stations' : 'guard_name';
                    $table->string('work_sta_scope_mode', 30)->nullable()->index()->after($after);
                }
                if (! Schema::hasColumn('roles', 'work_allowed_stations')) {
                    $table->json('work_allowed_stations')->nullable()->after('work_sta_scope_mode');
                }
            });

            $adminAll = Role::where('name', 'Admin All')->where('guard_name', 'web')->first();
            if ($adminAll && $adminAll->users()->count() === 0) {
                $adminAll->syncPermissions([]);
                $adminAll->delete();
                app()[PermissionRegistrar::class]->forgetCachedPermissions();
            }
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'work_sta_scope_mode')) {
                    $after = Schema::hasColumn('users', 'allowed_stations') ? 'allowed_stations' : 'station';
                    $table->string('work_sta_scope_mode', 30)->nullable()->index()->after($after);
                }
                if (! Schema::hasColumn('users', 'work_allowed_stations')) {
                    $table->json('work_allowed_stations')->nullable()->after('work_sta_scope_mode');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (Schema::hasColumn('users', 'work_allowed_stations')) {
                    $table->dropColumn('work_allowed_stations');
                }
                if (Schema::hasColumn('users', 'work_sta_scope_mode')) {
                    $table->dropIndex(['work_sta_scope_mode']);
                    $table->dropColumn('work_sta_scope_mode');
                }
            });
        }

        if (Schema::hasTable('roles')) {
            Schema::table('roles', function (Blueprint $table): void {
                if (Schema::hasColumn('roles', 'work_allowed_stations')) {
                    $table->dropColumn('work_allowed_stations');
                }
                if (Schema::hasColumn('roles', 'work_sta_scope_mode')) {
                    $table->dropIndex(['work_sta_scope_mode']);
                    $table->dropColumn('work_sta_scope_mode');
                }
            });
        }
    }
};
