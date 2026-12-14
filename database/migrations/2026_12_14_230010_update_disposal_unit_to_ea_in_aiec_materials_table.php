<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('aiec_materials')) {
            return;
        }

        DB::table('aiec_materials')
            ->where(function (Builder $query): void {
                $query->where('part_number', 'DISPSL-60X100CM-KG')
                    ->orWhereRaw("LOWER(TRIM(name)) = 'disposal 60x100 cm'");
            })
            ->whereRaw("UPPER(TRIM(unit)) = 'KG'")
            ->update([
                'unit' => 'EA',
                'updated_at' => now(),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('aiec_materials')) {
            return;
        }

        DB::table('aiec_materials')
            ->where(function (Builder $query): void {
                $query->where('part_number', 'DISPSL-60X100CM-KG')
                    ->orWhereRaw("LOWER(TRIM(name)) = 'disposal 60x100 cm'");
            })
            ->whereRaw("UPPER(TRIM(unit)) = 'EA'")
            ->update([
                'unit' => 'KG',
                'updated_at' => now(),
            ]);
    }
};
