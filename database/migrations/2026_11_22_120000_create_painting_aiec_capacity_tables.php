<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('painting_capacity_configs')) {
            Schema::create('painting_capacity_configs', function (Blueprint $table): void {
                $table->id();
                $table->string('station_code', 10)->index();
                $table->string('aoc_code', 12)->index();
                $table->unsignedSmallInteger('qty')->default(1);
                $table->string('qty_mode', 20)->default('per_aoc'); // per_aoc | shared_station
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->string('notes', 255)->nullable();
                $table->timestamps();

                $table->unique(['station_code', 'aoc_code'], 'pcc_station_aoc_unique');
            });

            $now = now();
            $defaults = [
                ['CGK', 'JT', 1, 'per_aoc', 1],
                ['CGK', 'ID', 1, 'per_aoc', 2],
                ['CGK', 'IU', 1, 'per_aoc', 3],
                ['CGK', 'IW', 1, 'per_aoc', 4],
                ['SUB', 'JT', 1, 'shared_station', 5],
                ['SUB', 'ID', 1, 'shared_station', 6],
                ['SUB', 'IU', 1, 'shared_station', 7],
                ['SUB', 'IW', 1, 'shared_station', 8],
                ['KUL', 'OD', 1, 'per_aoc', 9],
                ['DMK', 'OD', 1, 'per_aoc', 10],
            ];

            $rows = [];
            foreach ($defaults as [$sta, $aoc, $qty, $mode, $order]) {
                $rows[] = [
                    'station_code' => $sta,
                    'aoc_code' => $aoc,
                    'qty' => $qty,
                    'qty_mode' => $mode,
                    'sort_order' => $order,
                    'is_active' => true,
                    'notes' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('painting_capacity_configs')->insert($rows);
        }

        if (! Schema::hasTable('dcie_daily_remarks')) {
            Schema::create('dcie_daily_remarks', function (Blueprint $table): void {
                $table->id();
                $table->date('work_date')->index();
                $table->string('station', 10)->index();
                $table->string('remarks', 255)->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['work_date', 'station'], 'ddr_date_station_unique');
            });
        }

        if (Schema::hasTable('aiec_station_capacities')) {
            if (! Schema::hasColumn('aiec_station_capacities', 'sort_order')) {
                Schema::table('aiec_station_capacities', function (Blueprint $table): void {
                    $table->unsignedInteger('sort_order')->default(0)->after('remarks');
                });
            }
            if (! Schema::hasColumn('aiec_station_capacities', 'is_active')) {
                Schema::table('aiec_station_capacities', function (Blueprint $table): void {
                    $table->boolean('is_active')->default(true)->after('sort_order');
                });
            }

            $now = now();
            $aiecDefaults = [
                ['CGK', 4, 2, 10, 1],
                ['SUB', 1, 2, 6, 2],
                ['KNO', 1, 1, 4, 3],
                ['UPG', 1, 1, 4, 4],
                ['MDC', 1, 0, 2, 5],
                ['AMQ', 1, 1, 2, 6],
                ['HLP', 0, 0, 2, 7],
                ['BPN', 1, 0, 2, 8],
                ['KOE', 1, 1, 2, 9],
                ['CBN', 1, 1, 2, 10],
                ['DMK', 1, 1, 2, 11],
                ['BTH', 0, 0, 2, 12],
            ];

            foreach ($aiecDefaults as [$sta, $dci, $dce, $gc, $order]) {
                $existing = DB::table('aiec_station_capacities')->where('station', $sta)->first();
                if (! $existing) {
                    DB::table('aiec_station_capacities')->insert([
                        'station' => $sta,
                        'dci_capacity' => $dci,
                        'dce_capacity' => $dce,
                        'gc_capacity' => $gc,
                        'remarks' => null,
                        'sort_order' => $order,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } elseif ((int) ($existing->sort_order ?? 0) === 0) {
                    DB::table('aiec_station_capacities')->where('id', $existing->id)->update(['sort_order' => $order]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dcie_daily_remarks');
        Schema::dropIfExists('painting_capacity_configs');

        if (Schema::hasTable('aiec_station_capacities')) {
            if (Schema::hasColumn('aiec_station_capacities', 'is_active')) {
                Schema::table('aiec_station_capacities', function (Blueprint $table): void {
                    $table->dropColumn('is_active');
                });
            }
            if (Schema::hasColumn('aiec_station_capacities', 'sort_order')) {
                Schema::table('aiec_station_capacities', function (Blueprint $table): void {
                    $table->dropColumn('sort_order');
                });
            }
        }
    }
};
