<?php

use Database\Seeders\AiecCgkAocSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        (new AiecCgkAocSeeder)->run();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // AIEC CGK AOC assignments are preserved on rollback.
    }
};
