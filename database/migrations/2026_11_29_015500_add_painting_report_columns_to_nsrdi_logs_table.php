<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nsrdi_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('nsrdi_logs', 'external_row_id')) {
                $table->unsignedInteger('external_row_id')->nullable()->index()->after('id');
            }
            if (! Schema::hasColumn('nsrdi_logs', 'operator_name')) {
                $table->string('operator_name', 80)->nullable()->after('aoc');
            }
            if (! Schema::hasColumn('nsrdi_logs', 'ac_status')) {
                $table->string('ac_status', 30)->nullable()->after('type');
            }
            if (! Schema::hasColumn('nsrdi_logs', 'shift')) {
                $table->string('shift', 20)->nullable()->after('act_station');
            }
            if (! Schema::hasColumn('nsrdi_logs', 'task_type')) {
                $table->string('task_type', 30)->nullable()->after('shift');
            }
            if (! Schema::hasColumn('nsrdi_logs', 'doc_type')) {
                $table->string('doc_type', 30)->nullable()->after('task_type');
            }
            if (! Schema::hasColumn('nsrdi_logs', 'action_taken')) {
                $table->text('action_taken')->nullable()->after('description');
            }
            if (! Schema::hasColumn('nsrdi_logs', 'start_time')) {
                $table->string('start_time', 16)->nullable()->after('action_taken');
            }
            if (! Schema::hasColumn('nsrdi_logs', 'finish_time')) {
                $table->string('finish_time', 16)->nullable()->after('start_time');
            }
            foreach (['mp_1', 'mp_2', 'mp_3', 'mp_4', 'mp_5', 'mp_6'] as $mpCol) {
                if (! Schema::hasColumn('nsrdi_logs', $mpCol)) {
                    $table->string($mpCol, 40)->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('nsrdi_logs', function (Blueprint $table): void {
            $cols = array_values(array_filter([
                'external_row_id',
                'operator_name',
                'ac_status',
                'shift',
                'task_type',
                'doc_type',
                'action_taken',
                'start_time',
                'finish_time',
                'mp_1',
                'mp_2',
                'mp_3',
                'mp_4',
                'mp_5',
                'mp_6',
            ], fn (string $c): bool => Schema::hasColumn('nsrdi_logs', $c)));

            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
