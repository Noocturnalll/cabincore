<?php

use Database\Seeders\AiecLeaderUsersSeeder;
use Database\Seeders\AiecMaterialSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        (new AiecMaterialSeeder)->run();
        (new AiecLeaderUsersSeeder)->run();
    }

    public function down(): void
    {
        // Accounts and standard catalog materials are preserved on rollback.
    }
};
