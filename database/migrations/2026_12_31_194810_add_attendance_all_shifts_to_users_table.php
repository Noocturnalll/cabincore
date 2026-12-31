<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'attendance_all_shifts')) {
                    $after = Schema::hasColumn('users', 'work_allowed_stations') ? 'work_allowed_stations' : 'station';
                    $table->boolean('attendance_all_shifts')->default(false)->after($after);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (Schema::hasColumn('users', 'attendance_all_shifts')) {
                    $table->dropColumn('attendance_all_shifts');
                }
            });
        }
    }
};
