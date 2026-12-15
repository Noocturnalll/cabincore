<?php

use Database\Seeders\StretcherSeeder;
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
        if (! Schema::hasColumn('stretchers', 'manufacture')) {
            Schema::table('stretchers', function (Blueprint $table) {
                $table->string('manufacture', 50)->nullable()->after('serial_number');
            });
        }

        if (app()->runningUnitTests()) {
            return;
        }

        (new StretcherSeeder)->run();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('stretchers', 'manufacture')) {
            Schema::table('stretchers', function (Blueprint $table) {
                $table->dropColumn('manufacture');
            });
        }
    }
};
