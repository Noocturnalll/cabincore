<?php

namespace Database\Seeders;

use App\Helpers\RoleHelper;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * A Super Admin account for checking the screens on a developer machine. Runs only in the local environment and only
 * when UI_TESTER_PASSWORD is set in .env, so it can never create an account on the server.
 *
 *   php artisan db:seed --class=LocalUiTesterSeeder
 */
class LocalUiTesterSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('UI_TESTER_PASSWORD');
        if (! app()->environment('local') || ! $password) {
            $this->command?->warn('Skipped: only for APP_ENV=local with UI_TESTER_PASSWORD set.');

            return;
        }

        $user = User::updateOrCreate(['nik' => 'UITEST01'], [
            'name' => 'UI Tester',
            'email' => 'ui-tester@localhost.test',
            'password' => Hash::make($password),
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $user->syncRoles([Role::findOrCreate(RoleHelper::SUPER_ADMIN)]);
    }
}
