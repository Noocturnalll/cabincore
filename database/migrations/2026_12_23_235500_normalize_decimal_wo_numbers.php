<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['fumigation_wos', 'wo_logs'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'wo_number')) {
                continue;
            }

            DB::table($table)
                ->select(['id', 'wo_number'])
                ->where('wo_number', 'like', '%.%')
                ->orderBy('id')
                ->chunkById(500, function ($rows) use ($table): void {
                    foreach ($rows as $row) {
                        $raw = trim((string) $row->wo_number);
                        if (preg_match('/^\d+\.0+$/', $raw) === 1) {
                            $clean = (string) preg_replace('/\.0+$/', '', $raw);
                            DB::table($table)->where('id', $row->id)->update(['wo_number' => $clean]);
                        }
                    }
                });
        }
    }

    public function down(): void
    {
        // Non-destructive data normalization.
    }
};
