<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aiec_daily_stock_logs')) {
            Schema::create('aiec_daily_stock_logs', function (Blueprint $table) {
                $table->id();
                $table->date('log_date')->index();
                $table->string('station', 12)->index();
                $table->foreignId('aiec_material_id')->constrained('aiec_materials')->cascadeOnDelete();
                $table->decimal('opening_qty', 10, 2)->default(0);
                $table->decimal('stock_in_qty', 10, 2)->default(0);
                $table->decimal('closing_qty', 10, 2)->nullable();
                $table->decimal('usage_qty', 10, 2)->default(0);
                $table->string('note', 255)->nullable();
                $table->foreignId('stock_in_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('stock_in_at')->nullable();
                $table->foreignId('closing_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('closing_at')->nullable();
                $table->timestamps();

                $table->unique(['log_date', 'station', 'aiec_material_id'], 'aiec_daily_log_unique');
                $table->index(['station', 'log_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('aiec_daily_stock_logs');
    }
};
