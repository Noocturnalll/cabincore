<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('compliance_entries')) {
            Schema::table('compliance_entries', function (Blueprint $table): void {
                if (! Schema::hasColumn('compliance_entries', 'id_5r')) {
                    $table->string('id_5r', 120)->nullable()->after('url_brf');
                }
                if (! Schema::hasColumn('compliance_entries', 'id_att')) {
                    $table->string('id_att', 120)->nullable()->after('id_5r');
                }
                if (! Schema::hasColumn('compliance_entries', 'id_brf')) {
                    $table->string('id_brf', 120)->nullable()->after('id_att');
                }
            });
        }

        if (! Schema::hasTable('compliance_shift_offs')) {
            Schema::create('compliance_shift_offs', function (Blueprint $table): void {
                $table->id();
                $table->string('unit', 12);
                $table->string('station', 10);
                $table->date('work_date');
                $table->string('shift', 10);
                $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['unit', 'station', 'work_date', 'shift'], 'compliance_shift_off_unique');
                $table->index(['unit', 'work_date'], 'compliance_shift_off_period');
            });
        }

        if (Schema::hasTable('compliance_station_configs')) {
            if (! Schema::hasColumn('compliance_station_configs', 'weekdays_only')) {
                Schema::table('compliance_station_configs', function (Blueprint $table): void {
                    $table->boolean('weekdays_only')->default(false)->after('since_date');
                });
            }

            DB::table('compliance_station_configs')
                ->whereIn('station_code', ['AMQ', 'CBN'])
                ->update(['weekdays_only' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('compliance_station_configs') && Schema::hasColumn('compliance_station_configs', 'weekdays_only')) {
            Schema::table('compliance_station_configs', function (Blueprint $table): void {
                $table->dropColumn('weekdays_only');
            });
        }

        Schema::dropIfExists('compliance_shift_offs');

        if (Schema::hasTable('compliance_entries')) {
            $drop = array_values(array_filter(
                ['id_5r', 'id_att', 'id_brf'],
                fn (string $col): bool => Schema::hasColumn('compliance_entries', $col)
            ));
            if ($drop !== []) {
                Schema::table('compliance_entries', function (Blueprint $table) use ($drop): void {
                    $table->dropColumn($drop);
                });
            }
        }
    }
};
