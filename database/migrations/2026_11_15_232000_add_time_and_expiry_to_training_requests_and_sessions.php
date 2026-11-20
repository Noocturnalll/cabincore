<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('roster_schedule_requests')) {
            Schema::table('roster_schedule_requests', function (Blueprint $table): void {
                if (! Schema::hasColumn('roster_schedule_requests', 'start_time')) {
                    $table->string('start_time', 10)->nullable()->default('08:00')->after('end_date');
                }
                if (! Schema::hasColumn('roster_schedule_requests', 'end_time')) {
                    $table->string('end_time', 10)->nullable()->default('16:00')->after('start_time');
                }
                if (! Schema::hasColumn('roster_schedule_requests', 'certificate_expiry_date')) {
                    $table->date('certificate_expiry_date')->nullable()->after('end_time');
                }
            });
        }

        if (Schema::hasTable('training_sessions')) {
            Schema::table('training_sessions', function (Blueprint $table): void {
                if (! Schema::hasColumn('training_sessions', 'start_time')) {
                    $table->string('start_time', 10)->nullable()->default('08:00')->after('end_date');
                }
                if (! Schema::hasColumn('training_sessions', 'end_time')) {
                    $table->string('end_time', 10)->nullable()->default('16:00')->after('start_time');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('roster_schedule_requests')) {
            Schema::table('roster_schedule_requests', function (Blueprint $table): void {
                $cols = array_filter(
                    ['start_time', 'end_time', 'certificate_expiry_date'],
                    fn (string $c): bool => Schema::hasColumn('roster_schedule_requests', $c)
                );
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('training_sessions')) {
            Schema::table('training_sessions', function (Blueprint $table): void {
                $cols = array_filter(
                    ['start_time', 'end_time'],
                    fn (string $c): bool => Schema::hasColumn('training_sessions', $c)
                );
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
