<?php

use App\Helpers\RoleHelper;
use App\Support\Security\ModuleAccessRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'aiec_aoc')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('aiec_aoc', 10)->nullable()->after('station')->index();
            });
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            $permNames = [
                ModuleAccessRegistry::GRANULAR_MARKER,
                'module.cleaning_materials.view',
                'module.cleaning_materials.manage',
                'profile.view',
            ];
            foreach ($permNames as $name) {
                Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            }

            $stokerRole = Role::firstOrCreate(['name' => RoleHelper::STOKER_AIEC, 'guard_name' => 'web']);
            $stokerRole->givePermissionTo($permNames);

            app()[PermissionRegistrar::class]->forgetCachedPermissions();
        }

        if (Schema::hasTable('users') && Schema::hasTable('positions') && Schema::hasTable('model_has_roles') && Schema::hasTable('roles')) {
            $leaderRoleId = DB::table('roles')->where('name', RoleHelper::LEADER_AIEC)->value('id');
            if ($leaderRoleId) {
                $cgkLeaders = DB::table('users')
                    ->join('model_has_roles', function ($join) use ($leaderRoleId): void {
                        $join->on('model_has_roles.model_id', '=', 'users.id')
                            ->where('model_has_roles.role_id', '=', $leaderRoleId);
                    })
                    ->leftJoin('positions', 'positions.id', '=', 'users.position_id')
                    ->whereRaw("UPPER(TRIM(COALESCE(users.station, ''))) = 'CGK'")
                    ->whereNull('users.aiec_aoc')
                    ->get(['users.id', 'positions.name as position_name']);

                foreach ($cgkLeaders as $leader) {
                    $upperPos = strtoupper((string) ($leader->position_name ?? ''));
                    $aoc = null;
                    if (str_contains($upperPos, 'T1A')) {
                        $aoc = 'JT';
                    } elseif (str_contains($upperPos, 'T2D')) {
                        $aoc = 'ID';
                    } elseif (str_contains($upperPos, 'T2E')) {
                        $aoc = 'IU';
                    }
                    if ($aoc !== null) {
                        DB::table('users')->where('id', $leader->id)->update(['aiec_aoc' => $aoc]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'aiec_aoc')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropIndex(['aiec_aoc']);
                $table->dropColumn('aiec_aoc');
            });
        }
    }
};
