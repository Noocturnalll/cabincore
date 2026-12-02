<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('divisions', function (Blueprint $table) {
            if (! Schema::hasColumn('divisions', 'effective_days_per_year')) {
                $table->unsignedSmallInteger('effective_days_per_year')->default(260)->after('status');
            }

            if (! Schema::hasColumn('divisions', 'effective_hours_per_day')) {
                $table->decimal('effective_hours_per_day', 4, 2)->default(8.00)->after('effective_days_per_year');
            }
        });
    }

    public function down(): void
    {
        Schema::table('divisions', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['effective_days_per_year', 'effective_hours_per_day'],
                fn (string $col): bool => Schema::hasColumn('divisions', $col)
            ));

            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
