<?php

use Database\Seeders\AiecCgkStatusUpdatesSeeder;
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

        (new AiecCgkStatusUpdatesSeeder)->run();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Employee transfer and resignation updates are preserved on rollback.
    }
};
